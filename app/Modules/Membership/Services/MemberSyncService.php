<?php

declare(strict_types=1);

namespace App\Modules\Membership\Services;

use App\Models\User;
use App\Modules\Integrations\Models\IntegrationConnection;
use App\Modules\Integrations\Models\SyncLog;
use App\Modules\Membership\Contracts\GoogleSheetsClientInterface;
use App\Modules\Membership\Models\Member;
use App\Modules\Membership\Models\MemberSubmission;
use App\Modules\Notifications\Models\NotificationCampaign;
use App\Support\Audit\AuditLogger;
use Illuminate\Support\Carbon;
use Illuminate\Validation\ValidationException;
use RuntimeException;

/**
 * Idempotent Google Forms / Sheets & CSV response synchronization service (Spec Section 5.1–5.4 & 12.1).
 */
class MemberSyncService
{
    public function __construct(
        private readonly GoogleSheetsClientInterface $sheetsClient,
        private readonly GoogleSheetsService $googleSheetsParser,
        private readonly MemberValidationService $validationService,
        private readonly MemberRegistrationService $registrationService,
        private readonly AuditLogger $auditLogger,
    ) {}

    public function sync(?User $actor = null, string $triggerType = 'manual'): SyncLog
    {
        $connection = IntegrationConnection::query()->firstOrCreate(
            ['provider' => 'google_sheets'],
            [
                'name' => 'St. Cecilia PYC Google Form Spreadsheet',
                'spreadsheet_id' => (string) config('pyc.membership.google_sheets.spreadsheet_id', ''),
                'sheet_range' => (string) config('pyc.membership.google_sheets.sheet_range', 'Form Responses 1!A1:AZ5000'),
                'status' => 'configured',
            ]
        );

        $syncLog = SyncLog::query()->create([
            'provider' => 'google_sheets',
            'trigger_type' => $triggerType,
            'status' => 'running',
            'started_at' => now(),
            'initiated_by' => $actor?->id,
        ]);

        try {
            $rows = $this->sheetsClient->fetchResponses();
        } catch (\Throwable $exception) {
            $syncLog->update([
                'status' => 'failed',
                'error_summary' => $exception->getMessage(),
                'finished_at' => now(),
            ]);

            $this->auditLogger->log(
                event: 'google_sync.failed',
                category: 'membership',
                description: 'Google Forms synchronization failed: '.$exception->getMessage(),
                auditable: $syncLog,
                actor: $actor,
            );

            return $syncLog->fresh() ?? $syncLog;
        }

        $summary = $this->processRows(
            rows: $rows,
            syncLog: $syncLog,
            customMapping: (array) ($connection->field_mapping ?? []),
            actor: $actor,
            approveLegacyYouthRecords: false,
            suppressNotifications: false,
        );

        $connection->update([
            'last_cursor' => $summary['max_cursor'] ?? $connection->last_cursor,
            'last_synced_at' => now(),
            'status' => 'active',
            'updated_by' => $actor?->id,
        ]);

        $this->auditLogger->log(
            event: 'google_sync.completed',
            category: 'membership',
            description: "Google Forms sync completed: {$summary['imported']} imported ({$summary['duplicates']} duplicate-flagged), {$summary['skipped']} skipped, {$summary['failed']} failed.",
            auditable: $syncLog,
            actor: $actor,
        );

        return $syncLog->fresh() ?? $syncLog;
    }

    /**
     * Imports a downloaded Google Form CSV export (supporting both the 28-column member responses
     * and any embedded TITLE/MESSAGE/DATE occasion broadcast log rows).
     *
     * @return array{sync_log: SyncLog, campaigns_imported: int}
     */
    public function importCsvContent(
        string $csvContent,
        ?User $actor = null,
        bool $approveLegacyYouthRecords = false,
        bool $suppressNotifications = false,
    ): array {
        $spreadsheetId = (string) config('pyc.membership.google_sheets.spreadsheet_id', 'scc-pyc-csv');

        $syncLog = SyncLog::query()->create([
            'provider' => 'google_sheets_csv',
            'trigger_type' => 'csv_import',
            'status' => 'running',
            'started_at' => now(),
            'initiated_by' => $actor?->id,
        ]);

        $matrix = $this->googleSheetsParser->parseCsvStringToMatrix($csvContent);
        $parsed = $this->googleSheetsParser->parseMatrixRows($spreadsheetId, $matrix);

        $summary = $this->processRows(
            rows: $parsed['member_rows'],
            syncLog: $syncLog,
            customMapping: [],
            actor: $actor,
            approveLegacyYouthRecords: $approveLegacyYouthRecords,
            suppressNotifications: $suppressNotifications,
        );

        $campaignsImported = $this->importHistoricalBroadcastRows($parsed['broadcast_rows'], $actor);

        $this->auditLogger->log(
            event: 'google_sync.csv_imported',
            category: 'membership',
            description: "Imported Google Form CSV: {$summary['imported']} members imported, {$summary['skipped']} skipped, {$campaignsImported} historical broadcast(s) recorded.",
            auditable: $syncLog,
            actor: $actor,
        );

        return [
            'sync_log' => $syncLog->fresh() ?? $syncLog,
            'campaigns_imported' => $campaignsImported,
        ];
    }

    public function syncResponse(string $responseId, ?User $actor = null): MemberSubmission
    {
        $submission = MemberSubmission::query()
            ->where('source', 'google_forms')
            ->where('external_response_id', $responseId)
            ->first();

        if ($submission === null) {
            $rows = $this->sheetsClient->fetchResponses();
            $matched = collect($rows)->firstWhere('external_response_id', $responseId);

            if ($matched === null) {
                throw new RuntimeException("External response [{$responseId}] not found in Google Sheet.");
            }

            $submission = MemberSubmission::query()->create([
                'source' => 'google_forms',
                'external_response_id' => $responseId,
                'raw_payload' => (array) $matched['payload'],
                'sync_status' => 'imported',
            ]);
        }

        if ($submission->member_id !== null) {
            return $submission;
        }

        $connection = IntegrationConnection::query()->where('provider', 'google_sheets')->first();
        $validated = $this->validationService->validate(
            (array) $submission->raw_payload,
            (array) ($connection?->field_mapping ?? [])
        );

        $this->registrationService->createPending($validated, $submission, $actor);

        return $submission->fresh(['member']) ?? $submission;
    }

    public function retryFailed(int $syncLogId, ?User $actor = null): SyncLog
    {
        $failedSubmissions = MemberSubmission::query()
            ->where('sync_log_id', $syncLogId)
            ->where('sync_status', 'validation_failed')
            ->whereNull('member_id')
            ->get();

        $connection = IntegrationConnection::query()->where('provider', 'google_sheets')->first();
        $customMapping = (array) ($connection?->field_mapping ?? []);

        $retryLog = SyncLog::query()->create([
            'provider' => 'google_sheets',
            'trigger_type' => 'retry',
            'status' => 'running',
            'fetched_count' => $failedSubmissions->count(),
            'started_at' => now(),
            'initiated_by' => $actor?->id,
        ]);

        $imported = 0;
        $duplicates = 0;
        $stillFailed = 0;
        $errors = [];

        foreach ($failedSubmissions as $submission) {
            try {
                $validated = $this->validationService->validate((array) $submission->raw_payload, $customMapping);
                $member = $this->registrationService->createPending($validated, $submission, $actor);
                $imported++;
                if ($member->is_duplicate_flagged) {
                    $duplicates++;
                }
            } catch (ValidationException $e) {
                $stillFailed++;
                $submission->update([
                    'validation_errors' => $e->errors(),
                    'processed_at' => now(),
                ]);
                $errors[$submission->external_response_id] = $e->errors();
            }
        }

        $retryLog->update([
            'status' => $stillFailed > 0 ? 'completed_with_errors' : 'completed',
            'imported_count' => $imported,
            'duplicate_flagged_count' => $duplicates,
            'failed_count' => $stillFailed,
            'error_details' => $errors !== [] ? $errors : null,
            'finished_at' => now(),
        ]);

        return $retryLog;
    }

    /**
     * @param  list<array<string, mixed>>  $rows
     * @param  array<string, mixed>  $customMapping
     * @return array{imported: int, skipped: int, duplicates: int, failed: int, max_cursor: ?string}
     */
    private function processRows(
        array $rows,
        SyncLog $syncLog,
        array $customMapping,
        ?User $actor,
        bool $approveLegacyYouthRecords,
        bool $suppressNotifications,
    ): array {
        $imported = 0;
        $skipped = 0;
        $duplicates = 0;
        $failed = 0;
        $errors = [];
        $maxRowCursor = null;

        foreach ($rows as $row) {
            $externalId = (string) $row['external_response_id'];
            /** @var array<string, mixed> $rawPayload */
            $rawPayload = (array) $row['payload'];
            $maxRowCursor = isset($row['row_number']) ? (string) $row['row_number'] : $maxRowCursor;

            $existing = MemberSubmission::query()
                ->where('source', 'google_forms')
                ->where('external_response_id', $externalId)
                ->first();

            if ($existing !== null && $existing->member_id !== null) {
                $skipped++;

                continue;
            }

            $submission = $existing ?? MemberSubmission::query()->create([
                'sync_log_id' => $syncLog->id,
                'source' => 'google_forms',
                'external_response_id' => $externalId,
                'raw_payload' => $rawPayload,
                'sync_status' => 'imported',
            ]);

            try {
                $validated = $this->validationService->validate($rawPayload, $customMapping);

                $exactMatch = app(MemberDuplicateService::class)->findExactImportMatch($validated);
                if ($exactMatch !== null) {
                    $submission->update([
                        'member_id' => $exactMatch->id,
                        'sync_status' => 'skipped_duplicate',
                        'processed_at' => now(),
                    ]);
                    $skipped++;

                    continue;
                }

                $member = $this->registrationService->createPending(
                    validatedData: $validated,
                    submission: $submission,
                    actor: $actor,
                    approveLegacyYouthRecord: $approveLegacyYouthRecords,
                    suppressNotification: $suppressNotifications,
                );

                $imported++;
                if ($member->is_duplicate_flagged) {
                    $duplicates++;
                }
            } catch (ValidationException $validationException) {
                $failed++;
                $submission->update([
                    'sync_log_id' => $syncLog->id,
                    'sync_status' => 'validation_failed',
                    'validation_errors' => $validationException->errors(),
                    'processed_at' => now(),
                ]);
                $errors[$externalId] = $validationException->errors();
            }
        }

        $finalStatus = $failed > 0 ? 'completed_with_errors' : 'completed';

        $syncLog->update([
            'status' => $finalStatus,
            'fetched_count' => count($rows),
            'imported_count' => $imported,
            'skipped_count' => $skipped,
            'duplicate_flagged_count' => $duplicates,
            'failed_count' => $failed,
            'error_summary' => $failed > 0 ? "{$failed} row(s) failed field validation." : null,
            'error_details' => $errors !== [] ? $errors : null,
            'finished_at' => now(),
        ]);

        return [
            'imported' => $imported,
            'skipped' => $skipped,
            'duplicates' => $duplicates,
            'failed' => $failed,
            'max_cursor' => $maxRowCursor,
        ];
    }

    /**
     * Imports historical occasion/announcement broadcast rows from the spreadsheet's second section
     * (TITLE, MESSAGE, DATE, SEND EMAIL, SEND SMS, STATUS, SENT TIMESTAMP).
     *
     * @param  list<array<string, string>>  $broadcastRows
     */
    private function importHistoricalBroadcastRows(array $broadcastRows, ?User $actor): int
    {
        if ($broadcastRows === []) {
            return 0;
        }

        $creatorId = $actor?->id ?? User::query()->value('id');
        if ($creatorId === null) {
            return 0;
        }

        $count = 0;
        foreach ($broadcastRows as $idx => $bRow) {
            $title = trim((string) ($bRow['TITLE'] ?? ''));
            $message = trim((string) ($bRow['MESSAGE'] ?? ''));
            if ($title === '' || $message === '') {
                continue;
            }

            $dateStr = trim((string) ($bRow['DATE'] ?? ''));
            $sentStr = trim((string) ($bRow['SENT TIMESTAMP'] ?? $dateStr));
            $refHash = strtoupper(substr(hash('sha256', "{$title}|{$dateStr}|{$idx}"), 0, 8));
            $reference = "PYC-GSHT-{$refHash}";

            $channels = [];
            if (strtoupper(trim((string) ($bRow['SEND SMS'] ?? ''))) === 'YES') {
                $channels[] = 'sms';
            }
            if (strtoupper(trim((string) ($bRow['SEND EMAIL'] ?? ''))) === 'YES') {
                $channels[] = 'email';
            }
            if ($channels === []) {
                $channels = ['sms', 'email'];
            }

            $sentAt = null;
            if ($sentStr !== '') {
                try {
                    $sentAt = Carbon::parse($sentStr);
                } catch (\Throwable) {
                    $sentAt = null;
                }
            }

            $activeRecipients = Member::query()->where('status', 'active')->count();

            $campaign = NotificationCampaign::query()->firstOrCreate(
                ['reference' => $reference],
                [
                    'title' => mb_substr($title, 0, 180),
                    'category' => 'announcements',
                    'channels' => $channels,
                    'subject' => mb_substr($title, 0, 255),
                    'sms_body' => mb_substr(preg_replace('/\s+/', ' ', $message) ?? $message, 0, 640),
                    'email_body' => $message,
                    'status' => 'completed',
                    'scheduled_at' => $sentAt,
                    'dispatched_at' => $sentAt,
                    'total_recipients' => $activeRecipients,
                    'created_by' => $creatorId,
                ]
            );

            if ($campaign->wasRecentlyCreated) {
                $count++;
            }
        }

        return $count;
    }
}
