<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateSystemSettingsRequest;
use App\Models\User;
use App\Modules\Notifications\Models\GatewayCredential;
use App\Support\Finance\PaymentLimitsResolver;
use App\Support\Liturgical\CatholicPrayersCatalog;
use App\Support\Liturgical\ScriptureTextService;
use App\Support\Shared\Models\SystemSetting;
use App\Support\Shared\Money;
use App\Support\Shared\PublicStorage;
use App\Support\Shared\SystemSettingService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;

class SystemSettingController extends Controller
{
    public function __construct(
        private readonly SystemSettingService $settingService,
    ) {}

    public function index(): View
    {
        Gate::authorize('viewAny', SystemSetting::class);

        $monthlyDues = Money::fromPesewas(
            (int) config('pyc.finance.monthly_dues_pesewas', 1000),
            (string) config('pyc.organization.currency', 'GHS')
        );

        $parishRecordings = $this->parishRecordings();
        $hasRosaryOpenAiKey = GatewayCredential::hasSecret('rosary.openai_api_key')
            || ! empty(config('services.openai.key'))
            || ! empty(env('OPENAI_API_KEY'));

        $hasGoogleSheetsServiceAccount = GatewayCredential::hasSecret('google_sheets.service_account_json')
            || ! empty(config('pyc.membership.google_sheets.service_account_json'))
            || (! empty(config('pyc.membership.google_sheets.service_account_json_path')) && is_file((string) config('pyc.membership.google_sheets.service_account_json_path')));

        return view('admin.settings.index', [
            'branding' => $this->settingService->branding(),
            'monthlyDues' => $monthlyDues,
            'rosaryCorePrayers' => CatholicPrayersCatalog::rosaryCorePrayers(),
            'parishRecordings' => $parishRecordings,
            'hasRosaryOpenAiKey' => $hasRosaryOpenAiKey,
            'hasGoogleSheetsServiceAccount' => $hasGoogleSheetsServiceAccount,
            'preEventCheckinMinutes' => (int) ($this->settingService->get('events.pre_event_checkin_minutes') ?? 60),
            'bibleVersions' => ScriptureTextService::availableVersions(),
            'paymentTierRules' => app(PaymentLimitsResolver::class)->configuredRules(),
            'operational' => [
                'monthly_dues_ghs' => round(((int) config('pyc.finance.monthly_dues_pesewas', 1000)) / 100, 2),
                'minimum_payment_ghs' => round(((int) ($this->settingService->get('finance.minimum_payment_pesewas') ?? 100)) / 100, 2),
                'max_single_cash_ghs' => round(((int) config('pyc.finance.max_single_cash_pesewas', 100000)) / 100, 2),
                'max_online_payment_ghs' => round(((int) ($this->settingService->get('finance.max_online_payment_pesewas') ?? 5000000)) / 100, 2),
                'allow_partial_payments' => (bool) config('pyc.finance.allow_partial_payments', true),
                'allow_advance_payments' => (bool) config('pyc.finance.allow_advance_payments', true),
                'invitation_ttl_hours' => (int) config('pyc.membership.invitation_ttl_hours', 72),
                'require_member_approval' => (bool) config('pyc.membership.require_approval', true),
                'reference_prefix' => (string) config('pyc.organization.reference_prefix', 'CYC'),
                'enforce_admin_2fa' => (bool) config('pyc.security.enforce_admin_2fa', true),
                'idle_timeout_minutes' => (int) config('pyc.security.idle_timeout_minutes', 14),
                'idle_countdown_seconds' => (int) config('pyc.security.idle_countdown_seconds', 60),
                'birthday_celebration_enabled' => (bool) config('pyc.events.birthday_celebration_enabled', true),
                'default_bible_translation' => (string) config('pyc.liturgical.default_bible_translation', 'dra'),
            ],
        ]);
    }

    public function update(UpdateSystemSettingsRequest $request): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $validated = $request->validated();

        $mappings = [
            'organization.name' => ['group' => 'organization', 'value' => $validated['organization_name'], 'public' => true],
            'organization.short_name' => ['group' => 'organization', 'value' => $validated['short_name'], 'public' => true],
            'organization.parish_name' => ['group' => 'organization', 'value' => $validated['parish_name'], 'public' => true],
            'branding.tagline' => ['group' => 'branding', 'value' => $validated['tagline'] ?? '', 'public' => true],
            'branding.contact_email' => ['group' => 'branding', 'value' => $validated['contact_email'] ?? '', 'public' => true],
            'branding.contact_phone' => [
                'group' => 'branding',
                'value' => ! empty($validated['contact_phones'])
                    ? implode(', ', array_values(array_filter(array_map('trim', (array) $validated['contact_phones']))))
                    : ($validated['contact_phone'] ?? ''),
                'public' => true,
            ],
            'branding.address' => ['group' => 'branding', 'value' => $validated['address'] ?? '', 'public' => true],
            'branding.meeting_time' => ['group' => 'branding', 'value' => $validated['meeting_time'] ?? '', 'public' => true],
            'branding.facebook_url' => ['group' => 'branding', 'value' => $validated['facebook_url'] ?? '', 'public' => true],
            'branding.instagram_url' => ['group' => 'branding', 'value' => $validated['instagram_url'] ?? '', 'public' => true],
            'branding.youtube_url' => ['group' => 'branding', 'value' => $validated['youtube_url'] ?? '', 'public' => true],
            'branding.tiktok_url' => ['group' => 'branding', 'value' => $validated['tiktok_url'] ?? '', 'public' => true],
            'branding.x_url' => ['group' => 'branding', 'value' => $validated['x_url'] ?? '', 'public' => true],
            'branding.primary_color' => ['group' => 'branding', 'value' => $validated['primary_color'], 'public' => true],
            'branding.accent_color' => ['group' => 'branding', 'value' => $validated['accent_color'], 'public' => true],
            'letterhead.diocese' => ['group' => 'branding', 'value' => $validated['letterhead_diocese'] ?? '', 'public' => true],
            'letterhead.subtitle' => ['group' => 'branding', 'value' => $validated['letterhead_subtitle'] ?? '', 'public' => true],
            'letterhead.header_line1' => ['group' => 'branding', 'value' => $validated['letterhead_header_line1'] ?? '', 'public' => true],
            'letterhead.header_line2' => ['group' => 'branding', 'value' => $validated['letterhead_header_line2'] ?? '', 'public' => true],
            'letterhead.location_tag' => ['group' => 'branding', 'value' => $validated['letterhead_location_tag'] ?? '', 'public' => true],
            'letterhead.motto' => ['group' => 'branding', 'value' => $validated['letterhead_motto'] ?? '', 'public' => true],
            'letterhead.email' => ['group' => 'branding', 'value' => $validated['letterhead_email'] ?? '', 'public' => true],
            'letterhead.location' => ['group' => 'branding', 'value' => $validated['letterhead_location'] ?? '', 'public' => true],
            'letterhead.footer' => ['group' => 'branding', 'value' => $validated['letterhead_footer'] ?? '', 'public' => true],
            'letterhead.signatory' => ['group' => 'branding', 'value' => $validated['letterhead_signatory'] ?? '', 'public' => true],
            'letterhead.layout_mode' => ['group' => 'branding', 'value' => $validated['letterhead_layout_mode'] ?? 'first_last', 'public' => true],
        ];

        $this->settingService->set(
            key: 'letterhead.watermark_enabled',
            value: $request->boolean('letterhead_watermark_enabled') ? '1' : '0',
            group: 'branding',
            type: 'boolean',
            isPublic: true,
            actor: $actor,
        );

        foreach ([
            'letterhead_header_image' => ['setting' => 'letterhead.header_image_path', 'clear' => 'clear_letterhead_header_image'],
            'letterhead_watermark_image' => ['setting' => 'letterhead.watermark_image_path', 'clear' => 'clear_letterhead_watermark_image'],
            'letterhead_footer_image' => ['setting' => 'letterhead.footer_image_path', 'clear' => 'clear_letterhead_footer_image'],
        ] as $inputName => $meta) {
            if ($request->boolean($meta['clear'])) {
                $oldPath = (string) ($this->settingService->get($meta['setting']) ?? '');
                if ($oldPath !== '' && \Illuminate\Support\Facades\Storage::disk('public')->exists($oldPath)) {
                    \Illuminate\Support\Facades\Storage::disk('public')->delete($oldPath);
                }
                $this->settingService->set($meta['setting'], '', 'branding', 'string', true, $actor);
            } elseif ($request->hasFile($inputName)) {
                $oldPath = (string) ($this->settingService->get($meta['setting']) ?? '');
                if ($oldPath !== '' && \Illuminate\Support\Facades\Storage::disk('public')->exists($oldPath)) {
                    \Illuminate\Support\Facades\Storage::disk('public')->delete($oldPath);
                }
                $storedPath = $request->file($inputName)->store('letterheads', 'public');
                $this->settingService->set($meta['setting'], $storedPath ?: '', 'branding', 'string', true, $actor);
            }
        }

        foreach ($mappings as $key => $meta) {
            $this->settingService->set(
                key: $key,
                value: $meta['value'],
                group: $meta['group'],
                type: 'string',
                isPublic: $meta['public'],
                actor: $actor,
            );
        }

        if (array_key_exists('pre_event_checkin_minutes', $validated) && $validated['pre_event_checkin_minutes'] !== null) {
            $this->settingService->set(
                key: 'events.pre_event_checkin_minutes',
                value: (string) ((int) $validated['pre_event_checkin_minutes']),
                group: 'events',
                type: 'integer',
                isPublic: false,
                actor: $actor,
            );
        }

        if (array_key_exists('monthly_dues_ghs', $validated) && $validated['monthly_dues_ghs'] !== null) {
            $this->settingService->set(
                key: 'finance.monthly_dues_pesewas',
                value: (string) ((int) round(((float) $validated['monthly_dues_ghs']) * 100)),
                group: 'finance',
                type: 'integer',
                isPublic: false,
                actor: $actor,
            );
        }

        if (array_key_exists('minimum_payment_ghs', $validated) && $validated['minimum_payment_ghs'] !== null) {
            $this->settingService->set(
                key: 'finance.minimum_payment_pesewas',
                value: (string) ((int) round(((float) $validated['minimum_payment_ghs']) * 100)),
                group: 'finance',
                type: 'integer',
                isPublic: false,
                actor: $actor,
            );
        }

        if (array_key_exists('max_single_cash_ghs', $validated) && $validated['max_single_cash_ghs'] !== null) {
            $this->settingService->set(
                key: 'finance.max_single_cash_pesewas',
                value: (string) ((int) round(((float) $validated['max_single_cash_ghs']) * 100)),
                group: 'finance',
                type: 'integer',
                isPublic: false,
                actor: $actor,
            );
        }

        if (array_key_exists('max_online_payment_ghs', $validated) && $validated['max_online_payment_ghs'] !== null) {
            $this->settingService->set(
                key: 'finance.max_online_payment_pesewas',
                value: (string) ((int) round(((float) $validated['max_online_payment_ghs']) * 100)),
                group: 'finance',
                type: 'integer',
                isPublic: false,
                actor: $actor,
            );
        }

        if (array_key_exists('payment_tiers', $validated)) {
            $cleanTiers = [];
            foreach (($validated['payment_tiers'] ?? []) as $row) {
                if (! is_array($row)) {
                    continue;
                }
                $label = trim((string) ($row['label'] ?? ''));
                if ($label === '') {
                    continue;
                }
                $cleanTiers[] = [
                    'label' => $label,
                    'employment_match' => (string) ($row['employment_match'] ?? 'any'),
                    'min_age' => isset($row['min_age']) && $row['min_age'] !== '' ? (int) $row['min_age'] : null,
                    'max_age' => isset($row['max_age']) && $row['max_age'] !== '' ? (int) $row['max_age'] : null,
                    'min_payment_ghs' => round((float) ($row['min_payment_ghs'] ?? 1), 2),
                    'max_cash_ghs' => round((float) ($row['max_cash_ghs'] ?? 1000), 2),
                    'max_online_ghs' => round((float) ($row['max_online_ghs'] ?? 50000), 2),
                ];
            }
            $this->settingService->set(
                key: PaymentLimitsResolver::SETTING_KEY,
                value: json_encode($cleanTiers, JSON_THROW_ON_ERROR),
                group: 'finance',
                type: 'json',
                isPublic: false,
                actor: $actor,
            );
        }

        foreach ([
            'allow_partial_payments' => ['key' => 'finance.allow_partial_payments', 'group' => 'finance'],
            'allow_advance_payments' => ['key' => 'finance.allow_advance_payments', 'group' => 'finance'],
            'require_member_approval' => ['key' => 'membership.require_approval', 'group' => 'membership'],
            'enforce_admin_2fa' => ['key' => 'security.enforce_admin_2fa', 'group' => 'security'],
            'birthday_celebration_enabled' => ['key' => 'events.birthday_celebration_enabled', 'group' => 'events'],
        ] as $field => $meta) {
            $this->settingService->set(
                key: $meta['key'],
                value: $request->boolean($field) ? '1' : '0',
                group: $meta['group'],
                type: 'boolean',
                isPublic: false,
                actor: $actor,
            );
        }

        foreach ([
            'invitation_ttl_hours' => ['key' => 'membership.invitation_ttl_hours', 'group' => 'membership'],
            'idle_timeout_minutes' => ['key' => 'security.idle_timeout_minutes', 'group' => 'security'],
            'idle_countdown_seconds' => ['key' => 'security.idle_countdown_seconds', 'group' => 'security'],
        ] as $field => $meta) {
            if (array_key_exists($field, $validated) && $validated[$field] !== null) {
                $this->settingService->set(
                    key: $meta['key'],
                    value: (string) ((int) $validated[$field]),
                    group: $meta['group'],
                    type: 'integer',
                    isPublic: false,
                    actor: $actor,
                );
            }
        }

        if (! empty($validated['reference_prefix'])) {
            $this->settingService->set(
                key: 'organization.reference_prefix',
                value: strtoupper(trim((string) $validated['reference_prefix'])),
                group: 'organization',
                type: 'string',
                isPublic: false,
                actor: $actor,
            );
        }

        if (! empty($validated['default_bible_translation'])) {
            $this->settingService->set(
                key: 'liturgical.default_bible_translation',
                value: strtolower(trim((string) $validated['default_bible_translation'])),
                group: 'liturgical',
                type: 'string',
                isPublic: true,
                actor: $actor,
            );
        }

        $this->settingService->applyRuntimeConfig();

        if (! empty($validated['clear_rosary_openai_api_key'])) {
            GatewayCredential::setSecret('rosary.openai_api_key', '', $actor);
        } elseif (! empty($validated['rosary_openai_api_key'])) {
            GatewayCredential::setSecret('rosary.openai_api_key', trim((string) $validated['rosary_openai_api_key']), $actor);
        }

        if (! empty($validated['clear_google_sheets_service_account_json'])) {
            GatewayCredential::setSecret('google_sheets.service_account_json', '', $actor);
            \Illuminate\Support\Facades\Cache::forget('pyc.integrations.google_sheets.access_token');
        } elseif (! empty($validated['google_sheets_service_account_json'])) {
            $rawJson = trim((string) $validated['google_sheets_service_account_json']);
            $decoded = json_decode($rawJson, true);
            if (! is_array($decoded) || empty($decoded['client_email']) || empty($decoded['private_key'])) {
                return back()->withInput()->withErrors(['google_sheets_service_account_json' => 'Invalid Google Service Account JSON. Please paste the full JSON downloaded from Google Cloud Console.']);
            }
            GatewayCredential::setSecret('google_sheets.service_account_json', $rawJson, $actor);
            \Illuminate\Support\Facades\Cache::forget('pyc.integrations.google_sheets.access_token');
        }

        return redirect()
            ->route('admin.settings.index')
            ->with('status', 'Organization and branding configuration saved.');
    }

    public function storeRosaryAudio(Request $request): RedirectResponse
    {
        Gate::authorize('update', SystemSetting::class);

        $coreKeys = array_keys(CatholicPrayersCatalog::rosaryCorePrayers());
        $validated = $request->validate([
            'profile' => ['required', 'in:leader,response'],
            'lang' => ['required', 'in:en,la'],
            'prayer_key' => ['required', 'in:'.implode(',', $coreKeys)],
            'audio_file' => ['required', 'file', 'mimes:mp3,wav,m4a,ogg,webm', 'max:10240'],
        ]);

        /** @var User $actor */
        $actor = $request->user();
        /** @var UploadedFile $file */
        $file = $request->file('audio_file');
        $ext = strtolower($file->getClientOriginalExtension() ?: 'mp3');
        $path = "rosary-recordings/{$validated['profile']}/{$validated['lang']}/{$validated['prayer_key']}.{$ext}";

        $recordings = $this->parishRecordings();
        $slotKey = "{$validated['profile']}:{$validated['lang']}:{$validated['prayer_key']}";
        if (! empty($recordings[$slotKey]['path']) && $recordings[$slotKey]['path'] !== $path) {
            PublicStorage::disk()->delete($recordings[$slotKey]['path']);
        }

        PublicStorage::disk()->putFileAs(
            dirname($path),
            $file,
            basename($path),
        );

        $recordings[$slotKey] = [
            'profile' => $validated['profile'],
            'lang' => $validated['lang'],
            'prayer_key' => $validated['prayer_key'],
            'path' => $path,
            'updated_at' => now()->toIso8601String(),
        ];

        $this->settingService->set(
            key: 'rosary.parish_recordings',
            value: json_encode($recordings, JSON_THROW_ON_ERROR),
            group: 'rosary',
            type: 'json',
            isPublic: false,
            actor: $actor,
        );

        return redirect()
            ->route('admin.settings.index')
            ->with('status', 'Saved church Rosary voice recording.');
    }

    public function destroyRosaryAudio(Request $request): RedirectResponse
    {
        Gate::authorize('update', SystemSetting::class);

        $validated = $request->validate([
            'slot_key' => ['required', 'string', 'max:100'],
        ]);

        /** @var User $actor */
        $actor = $request->user();
        $recordings = $this->parishRecordings();
        $slotKey = $validated['slot_key'];

        if (isset($recordings[$slotKey]['path'])) {
            PublicStorage::disk()->delete($recordings[$slotKey]['path']);
            unset($recordings[$slotKey]);

            $this->settingService->set(
                key: 'rosary.parish_recordings',
                value: json_encode($recordings, JSON_THROW_ON_ERROR),
                group: 'rosary',
                type: 'json',
                isPublic: false,
                actor: $actor,
            );
        }

        return redirect()
            ->route('admin.settings.index')
            ->with('status', 'Removed church Rosary voice recording.');
    }

    /**
     * @return array<string, array<string, mixed>>
     */
    private function parishRecordings(): array
    {
        $raw = (string) ($this->settingService->get('rosary.parish_recordings') ?? '');
        if ($raw === '') {
            return [];
        }

        $decoded = json_decode($raw, true);

        return is_array($decoded) ? $decoded : [];
    }
}
