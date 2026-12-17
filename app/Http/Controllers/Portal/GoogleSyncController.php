<?php

declare(strict_types=1);

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Integrations\Models\IntegrationConnection;
use App\Modules\Integrations\Models\SyncLog;
use App\Modules\Membership\Models\MemberSubmission;
use App\Modules\Membership\Services\MemberSyncService;
use App\Modules\Notifications\Models\GatewayCredential;
use App\Support\Audit\AuditLogger;
use App\Support\Security\PycPermission;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class GoogleSyncController extends Controller
{
    public function __construct(
        private readonly MemberSyncService $syncService,
        private readonly AuditLogger $auditLogger,
    ) {}

    public function index(Request $request): View
    {
        abort_unless($request->user()?->can(PycPermission::GoogleSyncView->value), 403);

        $defaultSpreadsheetId = (string) config('pyc.membership.google_sheets.spreadsheet_id', '');
        $defaultRange = (string) config('pyc.membership.google_sheets.sheet_range', 'Form Responses 1!A1:AZ5000');

        $connection = IntegrationConnection::query()->firstOrCreate(
            ['provider' => 'google_sheets'],
            [
                'name' => 'St. Cecilia PYC Google Form Spreadsheet',
                'spreadsheet_id' => $defaultSpreadsheetId,
                'sheet_range' => $defaultRange,
                'status' => 'configured',
            ]
        );

        if (empty($connection->spreadsheet_id) && $defaultSpreadsheetId !== '') {
            $connection->update([
                'spreadsheet_id' => $defaultSpreadsheetId,
                'sheet_range' => $defaultRange,
            ]);
        }

        return view('portal.membership.google-sync', [
            'connection' => $connection,
            'syncLogs' => SyncLog::query()
                ->with('initiator')
                ->whereIn('provider', ['google_sheets', 'google_sheets_csv'])
                ->latest('id')
                ->paginate(10),
            'failedSubmissions' => MemberSubmission::query()
                ->where('sync_status', 'validation_failed')
                ->latest('id')
                ->limit(15)
                ->get(),
            'hasGoogleApiKey' => trim((string) config('pyc.membership.google_sheets.api_key', '')) !== ''
                || GatewayCredential::hasSecret('google_sheets.api_key'),
            'hasServiceAccountJson' => trim((string) config('pyc.membership.google_sheets.service_account_json_path', '')) !== ''
                || GatewayCredential::hasSecret('google_sheets.service_account_json'),
            'credentialsConfigured' => trim((string) config('pyc.membership.google_sheets.service_account_json_path', '')) !== ''
                || trim((string) config('pyc.membership.google_sheets.api_key', '')) !== ''
                || GatewayCredential::hasSecret('google_sheets.api_key')
                || GatewayCredential::hasSecret('google_sheets.service_account_json'),
        ]);
    }

    public function updateConnection(Request $request): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        abort_unless($actor->can(PycPermission::GoogleSyncRun->value), 403);

        $validated = $request->validate([
            'spreadsheet_id' => ['required', 'string', 'max:160'],
            'sheet_range' => ['required', 'string', 'max:120'],
            'google_api_key' => ['nullable', 'string', 'max:255'],
            'google_service_account_json' => ['nullable', 'string', 'max:16000'],
            'clear_google_api_key' => ['nullable', 'boolean'],
            'clear_google_service_account_json' => ['nullable', 'boolean'],
        ]);

        if (! empty($validated['google_service_account_json'])) {
            $decoded = json_decode((string) $validated['google_service_account_json'], true);
            if (! is_array($decoded) || empty($decoded['client_email']) || empty($decoded['private_key'])) {
                return back()
                    ->withInput()
                    ->withErrors(['google_service_account_json' => 'Invalid Google Service Account JSON: must include client_email and private_key.']);
            }
            GatewayCredential::setSecret('google_sheets.service_account_json', (string) $validated['google_service_account_json'], $actor);
        } elseif ($request->boolean('clear_google_service_account_json')) {
            GatewayCredential::setSecret('google_sheets.service_account_json', '', $actor);
        }

        if (! empty($validated['google_api_key'])) {
            GatewayCredential::setSecret('google_sheets.api_key', (string) $validated['google_api_key'], $actor);
        } elseif ($request->boolean('clear_google_api_key')) {
            GatewayCredential::setSecret('google_sheets.api_key', '', $actor);
        }

        $connection = IntegrationConnection::query()->updateOrCreate(
            ['provider' => 'google_sheets'],
            [
                'name' => 'Google Forms Membership Spreadsheet',
                'spreadsheet_id' => trim($validated['spreadsheet_id']),
                'sheet_range' => trim($validated['sheet_range']),
                'updated_by' => $actor->id,
            ]
        );

        $this->auditLogger->log(
            event: 'google_sync.connection_updated',
            category: 'membership',
            description: 'Updated Google Sheets spreadsheet ID and range.',
            auditable: $connection,
            actor: $actor,
        );

        return redirect()
            ->route('membership.google-sync')
            ->with('status', 'Google Sheets connection settings saved.');
    }

    public function runSync(Request $request): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        abort_unless($actor->can(PycPermission::GoogleSyncRun->value), 403);

        $log = $this->syncService->sync($actor, 'manual');

        if ($log->status === 'failed') {
            return redirect()
                ->route('membership.google-sync')
                ->withErrors(['sync' => "Synchronization failed: {$log->error_summary}"]);
        }

        return redirect()
            ->route('membership.google-sync')
            ->with('status', "Sync {$log->status}: {$log->imported_count} imported ({$log->duplicate_flagged_count} duplicate-flagged), {$log->skipped_count} skipped, {$log->failed_count} failed.");
    }

    public function retrySync(Request $request, SyncLog $syncLog): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        abort_unless($actor->can(PycPermission::GoogleSyncRun->value), 403);

        $retryLog = $this->syncService->retryFailed((int) $syncLog->id, $actor);

        return redirect()
            ->route('membership.google-sync')
            ->with('status', "Reprocessed failed rows: {$retryLog->imported_count} imported, {$retryLog->failed_count} still failing.");
    }

    public function importCsv(Request $request): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        abort_unless($actor->can(PycPermission::GoogleSyncRun->value), 403);

        $request->validate([
            'csv_file' => ['required', 'file', 'mimes:csv,txt', 'max:5120'],
            'approve_with_youth_id' => ['nullable', 'boolean'],
        ]);

        $content = (string) file_get_contents((string) $request->file('csv_file')?->getRealPath());
        $result = $this->syncService->importCsvContent(
            csvContent: $content,
            actor: $actor,
            approveLegacyYouthRecords: $request->boolean('approve_with_youth_id'),
        );

        $log = $result['sync_log'];
        $bCount = $result['campaigns_imported'];

        return redirect()
            ->route('membership.google-sync')
            ->with(
                'status',
                "CSV Import ({$log->status}): {$log->imported_count} member(s) imported, {$log->skipped_count} already synced, {$log->failed_count} failed"
                .($bCount > 0 ? ", plus {$bCount} historical occasion broadcast(s) imported." : '.')
            );
    }
}
