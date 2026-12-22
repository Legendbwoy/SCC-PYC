<?php

declare(strict_types=1);

namespace App\Modules\Secretariat\Services;

use App\Mail\SecretariatDocumentMail;
use App\Models\User;
use App\Modules\Membership\Models\Member;
use App\Modules\Notifications\Notifications\PortalAlertNotification;
use App\Modules\Secretariat\Models\SecretariatDocument;
use App\Support\Audit\AuditLogger;
use App\Support\Security\PycRole;
use App\Support\Shared\SystemSettingService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Mail;

class SecretariatService
{
    public function __construct(
        private readonly SystemSettingService $settingService,
        private readonly AuditLogger $auditLogger,
    ) {}

    /**
     * Official CYC letterhead maintained by Admin in System Settings.
     *
     * @return array<string, mixed>
     */
    public function letterhead(): array
    {
        $toDataUri = static function (?string $absolutePath): string {
            if ($absolutePath === null || $absolutePath === '' || ! is_file($absolutePath)) {
                return '';
            }
            $ext = strtolower(pathinfo($absolutePath, PATHINFO_EXTENSION));
            $mime = match ($ext) {
                'png' => 'image/png',
                'webp' => 'image/webp',
                'gif' => 'image/gif',
                default => 'image/jpeg',
            };

            return 'data:' . $mime . ';base64,' . base64_encode((string) file_get_contents($absolutePath));
        };

        $logoPath = public_path('images/cyc-logo.png');
        if (! is_file($logoPath)) {
            $logoPath = public_path('images/cyc-logo.jpg');
        }
        $logoDataUri = $toDataUri($logoPath);

        $publicPathFor = function (string $key): string {
            $rel = trim((string) ($this->settingService->get($key) ?? ''));
            if ($rel === '') {
                return '';
            }
            $full = storage_path('app/public/' . ltrim($rel, '/'));

            return is_file($full) ? $full : '';
        };

        $headerImgUri = $toDataUri($publicPathFor('letterhead.header_image_path'));
        $watermarkImgUri = $toDataUri($publicPathFor('letterhead.watermark_image_path')) ?: $logoDataUri;
        $footerImgUri = $toDataUri($publicPathFor('letterhead.footer_image_path'));

        $watermarkRaw = $this->settingService->get('letterhead.watermark_enabled');
        $watermarkEnabled = $watermarkRaw === null ? true : filter_var($watermarkRaw, FILTER_VALIDATE_BOOLEAN);

        return [
            'organization_name' => (string) ($this->settingService->get('organization.name') ?: 'St. Cecilia Catholic Church Youth Council'),
            'parish_name' => (string) ($this->settingService->get('organization.parish_name') ?: 'St. Cecilia Catholic Church'),
            'diocese' => (string) ($this->settingService->get('letterhead.diocese') ?: 'Catholic Archdiocese of Accra'),
            'subtitle' => (string) ($this->settingService->get('letterhead.subtitle') ?: 'Office of the General Secretary — Youth Council Secretariat'),
            'header_line1' => (string) ($this->settingService->get('letterhead.header_line1') ?: 'ST. CECILIA CATHOLIC CHURCH'),
            'header_line2' => (string) ($this->settingService->get('letterhead.header_line2') ?: 'YOUTH COUNCIL'),
            'location_tag' => (string) ($this->settingService->get('letterhead.location_tag') ?: 'FAFAHA'),
            'motto' => (string) ($this->settingService->get('letterhead.motto') ?: 'YOUTH! ACTION!'),
            'email' => (string) ($this->settingService->get('letterhead.email') ?: ($this->settingService->get('branding.contact_email') ?: 'stceciliayouthcouncil@gmail.com')),
            'location' => (string) ($this->settingService->get('letterhead.location') ?: ($this->settingService->get('branding.address') ?: 'Fafaha, Adenta')),
            'address' => (string) ($this->settingService->get('branding.address') ?: ''),
            'contact_email' => (string) ($this->settingService->get('branding.contact_email') ?: ''),
            'contact_phone' => (string) ($this->settingService->get('branding.contact_phone') ?: ''),
            'footer' => (string) ($this->settingService->get('letterhead.footer') ?: 'Official Secretariat Correspondence • St. Cecilia Catholic Church Youth Council'),
            'signatory' => (string) ($this->settingService->get('letterhead.signatory') ?: 'General Secretary, St. Cecilia CYC'),
            'layout_mode' => (string) ($this->settingService->get('letterhead.layout_mode') ?: 'first_last'),
            'watermark_enabled' => $watermarkEnabled,
            'logo_data_uri' => $logoDataUri,
            'header_image_data_uri' => $headerImgUri,
            'watermark_image_data_uri' => $watermarkImgUri,
            'footer_image_data_uri' => $footerImgUri,
        ];
    }

    public function sanitizeHtml(string $html): string
    {
        $allowed = '<p><br><b><strong><i><em><u><s><ul><ol><li><h1><h2><h3><h4><blockquote><hr><table><thead><tbody><tr><th><td><div><span>';
        $clean = strip_tags($html, $allowed);
        $clean = preg_replace('/\son\w+\s*=\s*(?:"[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $clean) ?? $clean;
        $clean = preg_replace('/javascript\s*:/i', '', $clean) ?? $clean;

        return trim($clean);
    }

    public function generateReference(string $docType): string
    {
        $prefix = $docType === 'letter' ? 'LTR' : 'MIN';
        $year = now('Africa/Accra')->year;
        $count = SecretariatDocument::query()
            ->where('doc_type', $docType)
            ->whereYear('created_at', $year)
            ->count() + 1;

        do {
            $ref = sprintf('%s-%d-%03d', $prefix, $year, $count);
            $count++;
        } while (SecretariatDocument::query()->where('reference', $ref)->exists());

        return $ref;
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function saveDraft(array $data, User $actor, ?SecretariatDocument $existing = null): SecretariatDocument
    {
        $docType = (string) ($data['doc_type'] ?? $existing?->doc_type ?? 'minutes');
        $bodyHtml = $this->sanitizeHtml((string) ($data['body_html'] ?? ''));

        if ($existing !== null) {
            $existing->update([
                'doc_type' => $docType,
                'title' => trim((string) $data['title']),
                'document_date' => $data['document_date'] ?? null,
                'venue' => isset($data['venue']) ? trim((string) $data['venue']) : null,
                'attendees_summary' => isset($data['attendees_summary']) ? trim((string) $data['attendees_summary']) : null,
                'recipient_label' => isset($data['recipient_label']) ? trim((string) $data['recipient_label']) : null,
                'body_html' => $bodyHtml,
                'target_audience' => (string) ($data['target_audience'] ?? 'all_members'),
                'target_group_id' => ($data['target_audience'] ?? '') === 'society' && ! empty($data['target_group_id'])
                    ? (int) $data['target_group_id']
                    : null,
                'updated_by' => $actor->id,
            ]);

            $this->auditLogger->log(
                event: 'secretariat.document_updated',
                category: 'secretariat',
                description: "Updated {$existing->typeLabel()} [{$existing->reference}]: {$existing->title}.",
                auditable: $existing,
                actor: $actor,
            );

            return $existing->fresh() ?? $existing;
        }

        $doc = SecretariatDocument::query()->create([
            'reference' => $this->generateReference($docType),
            'doc_type' => $docType,
            'title' => trim((string) $data['title']),
            'document_date' => $data['document_date'] ?? now('Africa/Accra')->toDateString(),
            'venue' => isset($data['venue']) ? trim((string) $data['venue']) : null,
            'attendees_summary' => isset($data['attendees_summary']) ? trim((string) $data['attendees_summary']) : null,
            'recipient_label' => isset($data['recipient_label']) ? trim((string) $data['recipient_label']) : null,
            'body_html' => $bodyHtml,
            'status' => 'draft',
            'target_audience' => (string) ($data['target_audience'] ?? 'all_members'),
            'target_group_id' => ($data['target_audience'] ?? '') === 'society' && ! empty($data['target_group_id'])
                ? (int) $data['target_group_id']
                : null,
            'created_by' => $actor->id,
            'updated_by' => $actor->id,
        ]);

        $this->auditLogger->log(
            event: 'secretariat.document_created',
            category: 'secretariat',
            description: "Drafted {$doc->typeLabel()} [{$doc->reference}]: {$doc->title}.",
            auditable: $doc,
            actor: $actor,
        );

        return $doc;
    }

    public function renderPdfBytes(SecretariatDocument $document): string
    {
        $document->loadMissing(['creator', 'publisher', 'targetGroup']);

        return Pdf::loadView('pdf.secretariat-document', [
            'document' => $document,
            'letterhead' => $this->letterhead(),
        ])->setPaper('a4', 'portrait')->output();
    }

    /**
     * Publishes final minutes or official letter and delivers via In-App + Email (no SMS).
     */
    public function publish(SecretariatDocument $document, User $actor): int
    {
        $document->loadMissing('targetGroup');
        $recipients = $this->resolveAudienceUsers($document);
        $letterhead = $this->letterhead();
        $pdfBase64 = base64_encode($this->renderPdfBytes($document));

        $notified = 0;
        $actionUrl = route('secretariat.show', $document);
        $excerpt = mb_substr(trim(strip_tags($document->body_html)), 0, 140);

        DB::transaction(function () use ($document, $actor, $recipients): void {
            $document->update([
                'status' => 'published',
                'published_at' => now(),
                'published_by' => $actor->id,
                'updated_by' => $actor->id,
                'recipients_notified_count' => $recipients->count(),
            ]);
        });

        $emails = [];
        foreach ($recipients as $user) {
            try {
                $user->notify(new PortalAlertNotification(
                    title: "{$document->typeLabel()}: {$document->title}",
                    message: ($excerpt !== '' ? $excerpt . '...' : 'Official document published from the CYC Secretariat.') . " (Ref: {$document->reference})",
                    category: 'secretariat',
                    templateCode: 'secretariat_' . $document->doc_type,
                    extra: ['action_url' => $actionUrl],
                ));
                $notified++;
            } catch (\Throwable) {
                // Keep publishing even if one user notification fails
            }

            if (! empty($user->email)) {
                $emails[] = $user->email;
            }
        }

        if ($emails !== []) {
            $immediateEmails = array_slice($emails, 0, 20);
            $queuedEmails = array_slice($emails, 20);

            dispatch(static function () use ($immediateEmails, $document, $letterhead, $pdfBase64): void {
                foreach ($immediateEmails as $email) {
                    try {
                        Mail::to($email)->send(new SecretariatDocumentMail($document, $letterhead, $pdfBase64));
                    } catch (\Throwable) {
                        // Fail safely per recipient
                    }
                }
            })->afterResponse();

            foreach ($queuedEmails as $email) {
                try {
                    Mail::to($email)->queue(new SecretariatDocumentMail($document, $letterhead, $pdfBase64));
                } catch (\Throwable) {
                    // Fail safely if mail queue/transport throws
                }
            }
        }

        $this->auditLogger->log(
            event: 'secretariat.document_published',
            category: 'secretariat',
            description: "Published {$document->typeLabel()} [{$document->reference}] to {$document->audienceLabel()} ({$notified} notified in-app & email).",
            auditable: $document,
            actor: $actor,
        );

        return $notified;
    }

    /**
     * @return Collection<int, User>
     */
    public function resolveAudienceUsers(SecretariatDocument $document): Collection
    {
        $base = User::query()->where('status', 'active');

        return match ($document->target_audience) {
            'executives' => $base->whereHas('roles', static fn ($q) => $q->whereIn('name', [
                PycRole::President->value,
                PycRole::Treasurer->value,
                PycRole::FinancialSecretary->value,
                PycRole::GeneralSecretary->value,
                PycRole::Organizer->value,
                PycRole::Auditor->value,
            ]))->get(),
            'priests' => $base->whereHas('roles', static fn ($q) => $q->where('name', PycRole::Priest->value))->get(),
            'society' => $document->target_group_id
                ? $base->whereHas('memberAccount.member.groups', static fn ($q) => $q->where('member_groups.id', $document->target_group_id))->get()
                : new Collection(),
            default => $base->whereHas('roles', static fn ($q) => $q->whereIn('name', [
                PycRole::Member->value,
                PycRole::President->value,
                PycRole::Treasurer->value,
                PycRole::FinancialSecretary->value,
                PycRole::GeneralSecretary->value,
                PycRole::Organizer->value,
                PycRole::Auditor->value,
                PycRole::Priest->value,
            ]))->get(),
        };
    }
}
