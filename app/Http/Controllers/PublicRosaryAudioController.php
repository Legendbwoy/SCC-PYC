<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Support\Shared\SystemSettingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;

/**
 * Serves uploaded parish human Rosary recordings, cached studio neural TTS MP3s,
 * and available voice metadata with graceful fallback.
 */
class PublicRosaryAudioController extends Controller
{
    /**
     * @var array<string, array{label: string, provider_voice: string, gender: string}>
     */
    private const STUDIO_VOICES = [
        'studio:onyx' => ['label' => 'Fr. Thomas / Onyx (Warm Male)', 'provider_voice' => 'onyx', 'gender' => 'male'],
        'studio:nova' => ['label' => 'Sr. Clara / Nova (Warm Female)', 'provider_voice' => 'nova', 'gender' => 'female'],
        'studio:echo' => ['label' => 'Daniel / Echo (Calm Male)', 'provider_voice' => 'echo', 'gender' => 'male'],
        'studio:shimmer' => ['label' => 'Mary / Shimmer (Gentle Female)', 'provider_voice' => 'shimmer', 'gender' => 'female'],
        'studio:fable' => ['label' => 'Cantor / Fable (Expressive)', 'provider_voice' => 'fable', 'gender' => 'neutral'],
    ];

    public function __construct(
        private readonly SystemSettingService $settingService,
    ) {}

    public function voices(): JsonResponse
    {
        $openAiKey = $this->resolveOpenAiKey();
        $studioEnabled = $openAiKey !== '';

        $parishRaw = (string) ($this->settingService->get('rosary.parish_recordings') ?? '');
        $parishDecoded = $parishRaw !== '' ? json_decode($parishRaw, true) : [];
        $parishMap = [];
        $hasLeader = false;
        $hasResponse = false;

        if (is_array($parishDecoded)) {
            foreach ($parishDecoded as $slotKey => $rec) {
                if (! empty($rec['path']) && Storage::disk('public')->exists($rec['path'])) {
                    $parishMap[$slotKey] = asset('storage/'.$rec['path']);
                    if (($rec['profile'] ?? '') === 'leader') {
                        $hasLeader = true;
                    }
                    if (($rec['profile'] ?? '') === 'response') {
                        $hasResponse = true;
                    }
                }
            }
        }

        $parishVoices = [];
        if ($hasLeader) {
            $parishVoices[] = ['id' => 'parish:leader', 'label' => 'Parish Leader Voice (Recorded)'];
        }
        if ($hasResponse) {
            $parishVoices[] = ['id' => 'parish:response', 'label' => 'Parish Response Voice (Recorded)'];
        }

        $voices = [];
        foreach (self::STUDIO_VOICES as $id => $meta) {
            $voices[] = [
                'id' => $id,
                'label' => $meta['label'],
                'gender' => $meta['gender'],
                'available' => $studioEnabled,
            ];
        }

        return response()->json([
            'studioEnabled' => $studioEnabled,
            'voices' => $voices,
            'parishVoices' => $parishVoices,
            'parishRecordings' => $parishMap,
        ]);
    }

    public function speak(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'text' => ['required', 'string', 'max:2000'],
            'voice' => ['required', 'string', 'max:64'],
            'speed' => ['nullable', 'numeric', 'min:0.5', 'max:1.5'],
        ]);

        $voiceKey = $validated['voice'];
        if (! isset(self::STUDIO_VOICES[$voiceKey])) {
            return response()->json(['available' => false, 'reason' => 'unknown_voice'], 422);
        }

        $voiceMeta = self::STUDIO_VOICES[$voiceKey];
        $speed = (float) ($validated['speed'] ?? 0.95);
        $hash = sha1($voiceKey.'|'.$speed.'|'.trim($validated['text']));
        $relativePath = "rosary-audio/{$voiceMeta['provider_voice']}/{$hash}.mp3";

        if (Storage::disk('public')->exists($relativePath)) {
            return response()->json([
                'available' => true,
                'url' => asset('storage/'.$relativePath),
                'cached' => true,
            ]);
        }

        $openAiKey = $this->resolveOpenAiKey();
        if ($openAiKey === '') {
            return response()->json([
                'available' => false,
                'reason' => 'studio_not_configured',
            ]);
        }

        try {
            $response = Http::withToken($openAiKey)
                ->timeout(20)
                ->post('https://api.openai.com/v1/audio/speech', [
                    'model' => 'tts-1-hd',
                    'voice' => $voiceMeta['provider_voice'],
                    'input' => trim($validated['text']),
                    'speed' => $speed,
                    'response_format' => 'mp3',
                ]);

            if (! $response->successful()) {
                return response()->json([
                    'available' => false,
                    'reason' => 'provider_error',
                ]);
            }

            Storage::disk('public')->put($relativePath, $response->body());

            return response()->json([
                'available' => true,
                'url' => asset('storage/'.$relativePath),
                'cached' => false,
            ]);
        } catch (\Throwable) {
            return response()->json([
                'available' => false,
                'reason' => 'network_error',
            ]);
        }
    }

    private function resolveOpenAiKey(): string
    {
        $dbKey = trim((string) ($this->settingService->get('rosary.openai_api_key') ?? ''));
        if ($dbKey !== '') {
            return $dbKey;
        }

        return trim((string) (config('services.openai.key') ?: env('OPENAI_API_KEY', '')));
    }
}
