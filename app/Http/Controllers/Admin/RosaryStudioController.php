<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Notifications\Models\GatewayCredential;
use App\Support\Liturgical\CatholicPrayersCatalog;
use App\Support\Shared\Models\SystemSetting;
use App\Support\Shared\PublicStorage;
use App\Support\Shared\SystemSettingService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;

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

        return view('admin.rosary-studio.index', [
            'rosaryCorePrayers' => CatholicPrayersCatalog::rosaryCorePrayers(),
            'parishRecordings' => $this->parishRecordings(),
            'hasRosaryOpenAiKey' => $hasRosaryOpenAiKey,
            'defaultLeaderVoice' => (string) ($this->settingService->get('rosary.default_leader_voice') ?? ''),
            'defaultResponseVoice' => (string) ($this->settingService->get('rosary.default_response_voice') ?? 'chorus:congregation'),
            'defaultBibleVoice' => (string) ($this->settingService->get('rosary.default_bible_voice') ?? 'neural:ryan'),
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

        $coreKeys = array_keys(CatholicPrayersCatalog::rosaryCorePrayers());
        $validated = $request->validate([
            'profile' => ['required', 'in:leader,response'],
            'lang' => ['required', 'in:en,la'],
            'prayer_key' => ['required', 'in:'.implode(',', $coreKeys)],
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
            ->route('admin.rosary-studio.index')
            ->with('status', 'Saved church Rosary voice recording.');
    }

    public function destroyAudio(Request $request): RedirectResponse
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
            ->route('admin.rosary-studio.index')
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
