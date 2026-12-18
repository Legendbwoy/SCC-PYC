<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\UpdateSystemSettingsRequest;
use App\Models\User;
use App\Support\Liturgical\CatholicPrayersCatalog;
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
        $hasRosaryOpenAiKey = ! empty($this->settingService->get('rosary.openai_api_key'))
            || ! empty(config('services.openai.key'))
            || ! empty(env('OPENAI_API_KEY'));

        return view('admin.settings.index', [
            'branding' => $this->settingService->branding(),
            'monthlyDues' => $monthlyDues,
            'rosaryCorePrayers' => CatholicPrayersCatalog::rosaryCorePrayers(),
            'parishRecordings' => $parishRecordings,
            'hasRosaryOpenAiKey' => $hasRosaryOpenAiKey,
            'preEventCheckinMinutes' => (int) ($this->settingService->get('events.pre_event_checkin_minutes') ?? 60),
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
        ];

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

        if (! empty($validated['clear_rosary_openai_api_key'])) {
            $this->settingService->set(
                key: 'rosary.openai_api_key',
                value: '',
                group: 'rosary',
                type: 'string',
                isPublic: false,
                actor: $actor,
            );
        } elseif (! empty($validated['rosary_openai_api_key'])) {
            $this->settingService->set(
                key: 'rosary.openai_api_key',
                value: trim((string) $validated['rosary_openai_api_key']),
                group: 'rosary',
                type: 'string',
                isPublic: false,
                actor: $actor,
            );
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
