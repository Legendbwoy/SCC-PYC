<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Events\Services\LiturgicalCalendarService;
use App\Modules\Notifications\Models\GatewayCredential;
use App\Support\Liturgical\CatholicPrayersCatalog;
use App\Support\Liturgical\ScriptureTextService;
use App\Support\Shared\Models\SystemSetting;
use App\Support\Shared\PublicStorage;
use App\Support\Shared\SystemSettingService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;

class RosaryStudioController extends Controller
{
    public function __construct(
        private readonly SystemSettingService $settingService,
    ) {}

    public function index(): View
    {
        Gate::authorize('viewAny', SystemSetting::class);

        $hasRosaryOpenAiKey = GatewayCredential::hasSecret('rosary.openai_api_key')
            || ! empty(config('services.openai.key'))
            || ! empty(env('OPENAI_API_KEY'));

        $recordings = $this->parishRecordings();
        $voiceGroups = collect($recordings)
            ->pluck('voice_group')
            ->filter(static fn ($g): bool => is_string($g) && trim($g) !== '')
            ->unique()
            ->sort()
            ->values()
            ->all();

        $studioPrayers = CatholicPrayersCatalog::studioPrayers();
        try {
            $today = \Carbon\CarbonImmutable::now('Africa/Accra');
            $liturgical = app(LiturgicalCalendarService::class)->forDate($today);
            $resolvedReadings = app(ScriptureTextService::class)->resolveForDate($today, $liturgical['readings'] ?? []);
            foreach (['first', 'psalm', 'second', 'gospel'] as $rk) {
                if (! empty($resolvedReadings[$rk]['text'])) {
                    $key = 'bible_' . $rk;
                    $studioPrayers[$key]['english'] = $resolvedReadings[$rk]['citation'] . "\n\n" . $resolvedReadings[$rk]['text'];
                }
            }
        } catch (\Throwable) {
            // Keep default teleprompter labels if readings lookup fails
        }

        return view('admin.rosary-studio.index', [
            'rosaryCorePrayers' => CatholicPrayersCatalog::rosaryCorePrayers(),
            'studioPrayers' => $studioPrayers,
            'parishRecordings' => $recordings,
            'voiceGroups' => $voiceGroups,
            'hasRosaryOpenAiKey' => $hasRosaryOpenAiKey,
            'neuralEnabled' => app(\App\Http\Controllers\PublicRosaryAudioController::class)->isEdgeTtsAvailable(),
            'defaultLeaderVoice' => (string) ($this->settingService->get('rosary.default_leader_voice') ?? ''),
            'defaultResponseVoice' => (string) ($this->settingService->get('rosary.default_response_voice') ?? 'chorus:congregation'),
            'defaultBibleVoice' => (string) ($this->settingService->get('rosary.default_bible_voice') ?? 'neural:ryan'),
            'defaultAngelusVoice' => (string) ($this->settingService->get('rosary.default_angelus_voice') ?? 'neural:sonia'),
        ]);
    }

    public function updateSettings(Request $request): RedirectResponse
    {
        Gate::authorize('update', SystemSetting::class);

        $validated = $request->validate([
            'rosary_openai_api_key' => ['nullable', 'string', 'max:255'],
            'clear_rosary_openai_api_key' => ['nullable', 'boolean'],
            'default_leader_voice' => ['nullable', 'string', 'max:64'],
            'default_response_voice' => ['nullable', 'string', 'max:64'],
            'default_bible_voice' => ['nullable', 'string', 'max:64'],
            'default_angelus_voice' => ['nullable', 'string', 'max:64'],
        ]);

        /** @var User $actor */
        $actor = $request->user();

        if (array_key_exists('default_leader_voice', $validated)) {
            $this->settingService->set(
                key: 'rosary.default_leader_voice',
                value: (string) ($validated['default_leader_voice'] ?? ''),
                group: 'rosary',
                type: 'string',
                isPublic: true,
                actor: $actor,
            );
        }

        if (array_key_exists('default_response_voice', $validated)) {
            $this->settingService->set(
                key: 'rosary.default_response_voice',
                value: (string) ($validated['default_response_voice'] ?? 'chorus:congregation'),
                group: 'rosary',
                type: 'string',
                isPublic: true,
                actor: $actor,
            );
        }

        if (array_key_exists('default_bible_voice', $validated)) {
            $this->settingService->set(
                key: 'rosary.default_bible_voice',
                value: (string) ($validated['default_bible_voice'] ?? 'neural:ryan'),
                group: 'rosary',
                type: 'string',
                isPublic: true,
                actor: $actor,
            );
        }

        if (array_key_exists('default_angelus_voice', $validated)) {
            $this->settingService->set(
                key: 'rosary.default_angelus_voice',
                value: (string) ($validated['default_angelus_voice'] ?? 'neural:sonia'),
                group: 'rosary',
                type: 'string',
                isPublic: true,
                actor: $actor,
            );
        }

        if (! empty($validated['clear_rosary_openai_api_key'])) {
            GatewayCredential::setSecret('rosary.openai_api_key', '', $actor);
        } elseif (! empty($validated['rosary_openai_api_key'])) {
            GatewayCredential::setSecret('rosary.openai_api_key', trim((string) $validated['rosary_openai_api_key']), $actor);
        }

        return redirect()
            ->route('admin.rosary-studio.index')
            ->with('status', 'Rosary Studio voice settings updated.');
    }

    public function storeAudio(Request $request): RedirectResponse
    {
        Gate::authorize('update', SystemSetting::class);

        $coreKeys = array_keys(CatholicPrayersCatalog::studioPrayers());
        $validated = $request->validate([
            'profile' => ['required', 'in:leader,response'],
            'lang' => ['required', 'in:en,la'],
            'prayer_key' => ['required', 'in:'.implode(',', $coreKeys)],
            'version_label' => ['nullable', 'string', 'max:80'],
            'voice_group' => ['nullable', 'string', 'max:80'],
            'make_active' => ['nullable', 'boolean'],
            'audio_file' => ['required', 'file', 'mimetypes:audio/*,video/webm,application/ogg,video/mp4', 'max:10240'],
        ]);

        /** @var User $actor */
        $actor = $request->user();
        /** @var UploadedFile $file */
        $file = $request->file('audio_file');
        $ext = strtolower($file->getClientOriginalExtension() ?: $file->guessExtension() ?: 'webm');
        if (! in_array($ext, ['mp3', 'wav', 'm4a', 'ogg', 'webm'], true)) {
            $ext = 'webm';
        }

        $recordingId = 'rec_'.Str::lower(Str::random(8));
        $path = "rosary-recordings/{$validated['profile']}/{$validated['lang']}/{$validated['prayer_key']}_{$recordingId}.{$ext}";

        PublicStorage::disk()->putFileAs(
            dirname($path),
            $file,
            basename($path),
        );

        $recordings = $this->parishRecordings();
        $slotBase = "{$validated['profile']}:{$validated['lang']}:{$validated['prayer_key']}";
        $makeActive = $request->has('make_active') ? $request->boolean('make_active') : true;

        if ($makeActive) {
            foreach ($recordings as $k => $existing) {
                $existingSlot = ($existing['profile'] ?? '').':'.($existing['lang'] ?? '').':'.($existing['prayer_key'] ?? '');
                if ($existingSlot === $slotBase) {
                    $recordings[$k]['is_active'] = false;
                }
            }
        }

        $existingCount = collect($recordings)->filter(
            static fn (array $r): bool => (($r['profile'] ?? '').':'.($r['lang'] ?? '').':'.($r['prayer_key'] ?? '')) === $slotBase
        )->count();

        $versionLabel = trim((string) ($validated['version_label'] ?? ''));
        if ($versionLabel === '') {
            $versionLabel = 'Take '.($existingCount + 1);
        }

        $voiceGroup = trim((string) ($validated['voice_group'] ?? ''));

        $recordings[$recordingId] = [
            'id' => $recordingId,
            'slot_key' => $slotBase,
            'profile' => $validated['profile'],
            'lang' => $validated['lang'],
            'prayer_key' => $validated['prayer_key'],
            'version_label' => $versionLabel,
            'voice_group' => $voiceGroup !== '' ? $voiceGroup : null,
            'is_active' => $makeActive,
            'path' => $path,
            'updated_at' => now()->toIso8601String(),
        ];

        $this->saveRecordings($recordings, $actor);

        return redirect()
            ->route('admin.rosary-studio.index')
            ->with('status', "Saved \"{$versionLabel}\" for {$validated['prayer_key']} ({$validated['profile']} • ".strtoupper($validated['lang']).').');
    }

    public function activateAudio(Request $request): RedirectResponse
    {
        Gate::authorize('update', SystemSetting::class);

        $validated = $request->validate([
            'recording_key' => ['required', 'string', 'max:120'],
        ]);

        /** @var User $actor */
        $actor = $request->user();
        $recordings = $this->parishRecordings();
        $key = $validated['recording_key'];

        if (! isset($recordings[$key])) {
            return back()->withErrors(['recording_key' => 'Recording not found.']);
        }

        $targetSlot = ($recordings[$key]['profile'] ?? '').':'.($recordings[$key]['lang'] ?? '').':'.($recordings[$key]['prayer_key'] ?? '');
        foreach ($recordings as $k => $rec) {
            $recSlot = ($rec['profile'] ?? '').':'.($rec['lang'] ?? '').':'.($rec['prayer_key'] ?? '');
            if ($recSlot === $targetSlot) {
                $recordings[$k]['is_active'] = ($k === $key);
            }
        }

        $this->saveRecordings($recordings, $actor);

        return redirect()
            ->route('admin.rosary-studio.index')
            ->with('status', 'Activated version "'.($recordings[$key]['version_label'] ?? $key).'" for playback.');
    }

    public function activateGroup(Request $request): RedirectResponse
    {
        Gate::authorize('update', SystemSetting::class);

        $validated = $request->validate([
            'voice_group' => ['required', 'string', 'max:80'],
        ]);

        /** @var User $actor */
        $actor = $request->user();
        $groupName = trim($validated['voice_group']);
        $recordings = $this->parishRecordings();

        $slotsInGroup = [];
        foreach ($recordings as $k => $rec) {
            if (strcasecmp((string) ($rec['voice_group'] ?? ''), $groupName) === 0) {
                $slot = ($rec['profile'] ?? '').':'.($rec['lang'] ?? '').':'.($rec['prayer_key'] ?? '');
                $slotsInGroup[$slot] = $k;
            }
        }

        if ($slotsInGroup === []) {
            return back()->withErrors(['voice_group' => "No recordings found in group '{$groupName}'."]);
        }

        foreach ($recordings as $k => $rec) {
            $slot = ($rec['profile'] ?? '').':'.($rec['lang'] ?? '').':'.($rec['prayer_key'] ?? '');
            if (isset($slotsInGroup[$slot])) {
                $recordings[$k]['is_active'] = ($slotsInGroup[$slot] === $k);
            }
        }

        $this->saveRecordings($recordings, $actor);

        return redirect()
            ->route('admin.rosary-studio.index')
            ->with('status', "Activated Voice Group \"{$groupName}\" across ".count($slotsInGroup).' prayer slot(s).');
    }

    public function destroyAudio(Request $request): RedirectResponse
    {
        Gate::authorize('update', SystemSetting::class);

        $validated = $request->validate([
            'slot_key' => ['required', 'string', 'max:120'],
        ]);

        /** @var User $actor */
        $actor = $request->user();
        $recordings = $this->parishRecordings();
        $slotKey = $validated['slot_key'];

        if (isset($recordings[$slotKey]['path'])) {
            $deletedSlot = ($recordings[$slotKey]['profile'] ?? '').':'.($recordings[$slotKey]['lang'] ?? '').':'.($recordings[$slotKey]['prayer_key'] ?? '');
            $wasActive = (bool) ($recordings[$slotKey]['is_active'] ?? true);

            PublicStorage::disk()->delete($recordings[$slotKey]['path']);
            unset($recordings[$slotKey]);

            // If we deleted the active version, promote the newest remaining take for that slot
            if ($wasActive) {
                foreach ($recordings as $k => $rec) {
                    $recSlot = ($rec['profile'] ?? '').':'.($rec['lang'] ?? '').':'.($rec['prayer_key'] ?? '');
                    if ($recSlot === $deletedSlot) {
                        $recordings[$k]['is_active'] = true;
                        break;
                    }
                }
            }

            $this->saveRecordings($recordings, $actor);
        }

        return redirect()
            ->route('admin.rosary-studio.index')
            ->with('status', 'Removed church Rosary voice recording.');
    }

    /**
     * @param  array<string, array<string, mixed>>  $recordings
     */
    private function saveRecordings(array $recordings, User $actor): void
    {
        $this->settingService->set(
            key: 'rosary.parish_recordings',
            value: json_encode($recordings, JSON_THROW_ON_ERROR),
            group: 'rosary',
            type: 'json',
            isPublic: false,
            actor: $actor,
        );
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
