<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Modules\Notifications\Models\GatewayCredential;
use App\Support\Liturgical\EdgeTtsClient;
use App\Support\Shared\PublicStorage;
use App\Support\Shared\SystemSettingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Process;

/**
 * Serves uploaded church human Rosary recordings, free Edge Neural multi-voice
 * MP3s (including 3-voice Congregation/Choir chorus), and optional OpenAI Studio TTS.
 */
class PublicRosaryAudioController extends Controller
{
    /**
     * @var array<string, array{label: string, en_voice: string, la_voice: string, gender: string}>
     */
    private const NEURAL_VOICES = [
        'neural:ryan' => ['label' => 'Fr. Ryan (Natural Male)', 'en_voice' => 'en-GB-RyanNeural', 'la_voice' => 'it-IT-DiegoNeural', 'gender' => 'male'],
        'neural:sonia' => ['label' => 'Sr. Sonia (Natural Female)', 'en_voice' => 'en-GB-SoniaNeural', 'la_voice' => 'it-IT-ElsaNeural', 'gender' => 'female'],
        'neural:guy' => ['label' => 'Brother Guy (Calm Male)', 'en_voice' => 'en-US-GuyNeural', 'la_voice' => 'it-IT-DiegoNeural', 'gender' => 'male'],
        'neural:aria' => ['label' => 'Aria (Warm Female)', 'en_voice' => 'en-US-AriaNeural', 'la_voice' => 'it-IT-IsabellaNeural', 'gender' => 'female'],
    ];

    /**
     * @var array<string, array<int, string>>
     */
    private const CHORUS_ENSEMBLE = [
        'en' => ['en-GB-SoniaNeural', 'en-GB-RyanNeural', 'en-US-AriaNeural'],
        'la' => ['it-IT-ElsaNeural', 'it-IT-DiegoNeural', 'it-IT-IsabellaNeural'],
    ];

    /**
     * @var array<string, array{label: string, provider_voice: string, gender: string}>
     */
    private const STUDIO_VOICES = [
        'studio:onyx' => ['label' => 'Fr. Thomas / Onyx (Warm Male Leader)', 'provider_voice' => 'onyx', 'gender' => 'male'],
        'studio:nova' => ['label' => 'Sr. Clara / Nova (Warm Female Leader)', 'provider_voice' => 'nova', 'gender' => 'female'],
        'studio:echo' => ['label' => 'Daniel / Echo (Calm Male)', 'provider_voice' => 'echo', 'gender' => 'male'],
        'studio:shimmer' => ['label' => 'Mary / Shimmer (Gentle Female)', 'provider_voice' => 'shimmer', 'gender' => 'female'],
        'studio:alloy' => ['label' => 'Choir / Congregation Blend (Alloy)', 'provider_voice' => 'alloy', 'gender' => 'neutral'],
        'studio:fable' => ['label' => 'Cantor / Fable (Expressive)', 'provider_voice' => 'fable', 'gender' => 'neutral'],
    ];

    public function __construct(
        private readonly SystemSettingService $settingService,
    ) {}

    public function voices(): JsonResponse
    {
        $openAiKey = $this->resolveOpenAiKey();
        $studioEnabled = $openAiKey !== '';
        $neuralEnabled = $this->hasEdgeTts();

        $parishRaw = (string) ($this->settingService->get('rosary.parish_recordings') ?? '');
        $parishDecoded = $parishRaw !== '' ? json_decode($parishRaw, true) : [];
        $parishMap = [];
        $hasLeader = false;
        $hasResponse = false;

        if (is_array($parishDecoded)) {
            foreach ($parishDecoded as $rawKey => $rec) {
                if (! is_array($rec) || empty($rec['path']) || ! PublicStorage::disk()->exists($rec['path'])) {
                    continue;
                }

                $profile = (string) ($rec['profile'] ?? '');
                $lang = (string) ($rec['lang'] ?? 'en');
                $prayerKey = (string) ($rec['prayer_key'] ?? '');
                $slotKey = "{$profile}:{$lang}:{$prayerKey}";
                $isActive = array_key_exists('is_active', $rec) ? (bool) $rec['is_active'] : true;

                if ($isActive || ! isset($parishMap[$slotKey])) {
                    $parishMap[$slotKey] = PublicStorage::url($rec['path']);
                }

                if ($profile === 'leader') {
                    $hasLeader = true;
                }
                if ($profile === 'response') {
                    $hasResponse = true;
                }
            }
        }

        $parishVoices = [];
        if ($hasLeader) {
            $parishVoices[] = ['id' => 'church:leader', 'label' => 'Church Leader Voice (Recorded)'];
        }
        if ($hasResponse) {
            $parishVoices[] = ['id' => 'church:response', 'label' => 'Church Choir / Congregation (Recorded)'];
        }

        $neuralVoices = [];
        foreach (self::NEURAL_VOICES as $id => $meta) {
            $neuralVoices[] = [
                'id' => $id,
                'label' => $meta['label'],
                'gender' => $meta['gender'],
                'available' => $neuralEnabled,
            ];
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
            'neuralEnabled' => $neuralEnabled,
            'neuralVoices' => $neuralVoices,
            'studioEnabled' => $studioEnabled,
            'voices' => $voices,
            'parishVoices' => $parishVoices,
            'parishRecordings' => $parishMap,
            'defaultLeaderVoice' => (string) ($this->settingService->get('rosary.default_leader_voice') ?? ''),
            'defaultResponseVoice' => (string) ($this->settingService->get('rosary.default_response_voice') ?? 'chorus:congregation'),
            'defaultBibleVoice' => (string) ($this->settingService->get('rosary.default_bible_voice') ?? 'neural:ryan'),
            'defaultAngelusVoice' => (string) ($this->settingService->get('rosary.default_angelus_voice') ?? 'neural:sonia'),
        ]);
    }

    public function speak(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'text' => ['required', 'string', 'max:6000'],
            'voice' => ['required', 'string', 'max:64'],
            'lang' => ['nullable', 'in:en,la'],
            'speed' => ['nullable', 'numeric', 'min:0.5', 'max:1.5'],
        ]);

        $voiceKey = $validated['voice'];
        $lang = $validated['lang'] ?? 'en';
        $speed = (float) ($validated['speed'] ?? 0.95);
        $text = trim($validated['text']);

        // True 3-voice Congregation / Choir Chorus using distinct neural voices
        if ($voiceKey === 'chorus:congregation') {
            $ensemble = self::CHORUS_ENSEMBLE[$lang] ?? self::CHORUS_ENSEMBLE['en'];
            $urls = [];

            foreach ($ensemble as $edgeVoice) {
                $url = $this->synthesizeEdgeVoice($text, $edgeVoice, $speed);
                if ($url !== null) {
                    $urls[] = $url;
                }
            }

            if (count($urls) > 0) {
                return response()->json([
                    'available' => true,
                    'urls' => $urls,
                    'url' => $urls[0],
                ]);
            }

            return response()->json(['available' => false, 'reason' => 'chorus_unavailable']);
        }

        // Single Neural Voice (Edge TTS)
        if (isset(self::NEURAL_VOICES[$voiceKey])) {
            $meta = self::NEURAL_VOICES[$voiceKey];
            $edgeVoice = $lang === 'la' ? $meta['la_voice'] : $meta['en_voice'];
            $url = $this->synthesizeEdgeVoice($text, $edgeVoice, $speed);

            if ($url !== null) {
                return response()->json([
                    'available' => true,
                    'url' => $url,
                ]);
            }

            return response()->json(['available' => false, 'reason' => 'neural_unavailable']);
        }

        if (! isset(self::STUDIO_VOICES[$voiceKey])) {
            return response()->json(['available' => false, 'reason' => 'unknown_voice'], 422);
        }

        $voiceMeta = self::STUDIO_VOICES[$voiceKey];
        $hash = sha1($voiceKey.'|'.$speed.'|'.$text);
        $relativePath = "rosary-audio/{$voiceMeta['provider_voice']}/{$hash}.mp3";

        if (PublicStorage::disk()->exists($relativePath)) {
            return response()->json([
                'available' => true,
                'url' => PublicStorage::url($relativePath),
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
                    'input' => $text,
                    'speed' => $speed,
                    'response_format' => 'mp3',
                ]);

            if (! $response->successful()) {
                return response()->json([
                    'available' => false,
                    'reason' => 'provider_error',
                ]);
            }

            PublicStorage::disk()->put($relativePath, $response->body());

            return response()->json([
                'available' => true,
                'url' => PublicStorage::url($relativePath),
                'cached' => false,
            ]);
        } catch (\Throwable) {
            return response()->json([
                'available' => false,
                'reason' => 'network_error',
            ]);
        }
    }

    private function synthesizeEdgeVoice(string $text, string $edgeVoice, float $speed): ?string
    {
        $pct = (int) round(($speed - 1.0) * 100);
        $rateStr = ($pct >= 0 ? '+' : '').$pct.'%';
        $hash = sha1("edge|{$edgeVoice}|{$rateStr}|{$text}");
        $relativePath = "rosary-audio/neural/{$edgeVoice}/{$hash}.mp3";

        if (PublicStorage::disk()->exists($relativePath)) {
            return PublicStorage::url($relativePath);
        }

        try {
            $bytes = app(EdgeTtsClient::class)->synthesize($text, $edgeVoice, $rateStr);
            if (is_string($bytes) && $bytes !== '') {
                PublicStorage::disk()->put($relativePath, $bytes);

                return PublicStorage::url($relativePath);
            }
        } catch (\Throwable) {
        }

        $tmpFile = tempnam(sys_get_temp_dir(), 'pyc_tts_');
        if ($tmpFile === false) {
            return null;
        }
        $mp3Tmp = $tmpFile.'.mp3';
        @unlink($tmpFile);

        try {
            $cmd = $this->resolveEdgeTtsCommand();
            if ($cmd === null) {
                return null;
            }

            $result = Process::timeout(15)->run(array_merge($cmd, [
                '--voice',
                $edgeVoice,
                '--rate='.$rateStr,
                '--text',
                $text,
                '--write-media',
                $mp3Tmp,
            ]));

            if ($result->successful() && is_file($mp3Tmp) && filesize($mp3Tmp) > 0) {
                $bytes = @file_get_contents($mp3Tmp);
                @unlink($mp3Tmp);
                if (is_string($bytes) && $bytes !== '') {
                    PublicStorage::disk()->put($relativePath, $bytes);

                    return PublicStorage::url($relativePath);
                }
            }
        } catch (\Throwable) {
        } finally {
            if (is_file($mp3Tmp)) {
                @unlink($mp3Tmp);
            }
        }

        return null;
    }

    private ?array $resolvedEdgeCmd = null;
    private bool $edgeCmdChecked = false;

    /**
     * @return array<int, string>|null
     */
    private function resolveEdgeTtsCommand(): ?array
    {
        if ($this->edgeCmdChecked) {
            return $this->resolvedEdgeCmd;
        }
        $this->edgeCmdChecked = true;

        $candidates = [
            ['python3', '-m', 'edge_tts'],
            ['python', '-m', 'edge_tts'],
            ['edge-tts'],
            ['py', '-m', 'edge_tts'],
        ];

        foreach ($candidates as $cmd) {
            try {
                $result = Process::timeout(4)->run(array_merge($cmd, ['--version']));
                if ($result->successful()) {
                    $this->resolvedEdgeCmd = $cmd;

                    return $cmd;
                }
            } catch (\Throwable) {
            }
        }

        return null;
    }

    public function isEdgeTtsAvailable(): bool
    {
        return extension_loaded('openssl') || $this->resolveEdgeTtsCommand() !== null;
    }

    private function hasEdgeTts(): bool
    {
        return $this->isEdgeTtsAvailable();
    }

    private function resolveOpenAiKey(): string
    {
        $dbKey = trim((string) GatewayCredential::getSecret('rosary.openai_api_key'));
        if ($dbKey !== '') {
            return $dbKey;
        }

        return trim((string) (config('services.openai.key') ?: env('OPENAI_API_KEY', '')));
    }
}
