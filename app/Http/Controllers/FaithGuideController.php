<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\User;
use App\Modules\Notifications\Models\GatewayCredential;
use App\Support\Liturgical\CatholicApologeticsCatalog;
use App\Support\Shared\SystemSettingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class FaithGuideController extends Controller
{
    public function __construct(
        private readonly SystemSettingService $settingService,
    ) {}

    public function faqs(): JsonResponse
    {
        return response()->json([
            'faqs' => CatholicApologeticsCatalog::all($this->settingService),
        ]);
    }

    public function ask(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'question' => ['required', 'string', 'max:500'],
        ]);

        $question = trim(strip_tags((string) $validated['question']));
        $lower = strtolower(trim((string) preg_replace('/[^\p{L}\p{N}\s]+/u', ' ', $question)));

        if (in_array($lower, ['hi', 'hello', 'hey', 'good morning', 'good afternoon', 'good evening', 'peace', 'peace be with you', 'shalom', 'yo', 'hola'], true)) {
            return response()->json([
                'title' => 'Peace be with you!',
                'category' => 'CYC Faith Guide',
                'answer' => 'Hello and welcome! I am your St. Cecilia CYC Faith Guide. Ask me anything about Catholic teachings (Mary, Confession, the Eucharist, Saints, the 73-Book Bible, Purgatory, Faith & Works) or share how you are doing spiritually if you need prayerful encouragement!',
                'scripture' => '1 Peter 3:15',
                'ccc' => 'CCC 1-3',
                'related' => array_map(
                    static fn (array $item): array => [
                        'id' => $item['id'],
                        'question' => $item['question'],
                        'category' => $item['category'],
                    ],
                    array_slice(CatholicApologeticsCatalog::all($this->settingService), 0, 3)
                ),
                'ai_assisted' => false,
            ]);
        }

        if (in_array($lower, ['thanks', 'thank you', 'amen', 'god bless', 'god bless you', 'ok', 'okay'], true)) {
            return response()->json([
                'title' => 'God bless you!',
                'category' => 'CYC Faith Guide',
                'answer' => 'Amen! May St. Cecilia pray for you and keep your heart joyful in Christ. Feel free to ask another question anytime.',
                'scripture' => 'Numbers 6:24-26',
                'ccc' => '',
                'related' => [],
                'ai_assisted' => false,
            ]);
        }

        $search = CatholicApologeticsCatalog::search($question, $this->settingService);
        $best = $search['best'];
        $related = array_map(
            static fn (array $item): array => [
                'id' => $item['id'],
                'question' => $item['question'],
                'category' => $item['category'],
            ],
            $search['related']
        );

        // Optional AI synthesis when an OpenAI key is configured in Admin Settings or .env
        $apiKey = trim((string) (GatewayCredential::getSecret('rosary.openai_api_key')
            ?: config('services.openai.key')
            ?: env('OPENAI_API_KEY', '')));

        if ($apiKey !== '') {
            $aiAnswer = $this->askOpenAiCatholicGuide($apiKey, $question, $best);
            if ($aiAnswer !== null) {
                return response()->json([
                    'title' => $best['question'] ?? 'Catholic Faith Guide',
                    'category' => $best['category'] ?? 'Catholic Faith & Revival',
                    'answer' => $aiAnswer,
                    'scripture' => $best['scripture'] ?? '',
                    'ccc' => $best['ccc'] ?? '',
                    'related' => $related,
                    'ai_assisted' => true,
                ]);
            }
        }

        if ($best !== null) {
            return response()->json([
                'title' => $best['question'],
                'category' => $best['category'],
                'answer' => $best['answer'],
                'scripture' => $best['scripture'],
                'ccc' => $best['ccc'],
                'related' => $related,
                'ai_assisted' => false,
            ]);
        }

        return response()->json([
            'title' => 'Catholic Faith & Revival Guide',
            'category' => 'Guidance',
            'answer' => 'Peace be with you! I can help answer Catholic apologetics questions (Mary, Saints, Confession, Eucharist, 73-Book Bible, Purgatory, Pope, Faith & Works) as well as faith-revival encouragement (dryness in prayer, overcoming temptation, daily prayer habits, and youth ministry). Try tapping one of the suggested topics below or rephrasing your question with keywords like "Mary", "Confession", "Eucharist", or "revive".',
            'scripture' => '1 Peter 3:15 ("Always be ready to give an explanation for the hope that is in you")',
            'ccc' => 'CCC 1-3',
            'related' => $related,
            'ai_assisted' => false,
        ]);
    }

    public function storeFaq(Request $request): JsonResponse
    {
        /** @var User|null $actor */
        $actor = $request->user();
        abort_unless($actor !== null && $actor->isExecutiveOfficer(), 403);

        $validated = $request->validate([
            'category' => ['required', 'string', 'max:60'],
            'question' => ['required', 'string', 'max:220'],
            'answer' => ['required', 'string', 'max:1500'],
            'scripture' => ['nullable', 'string', 'max:160'],
            'ccc' => ['nullable', 'string', 'max:80'],
            'keywords_csv' => ['nullable', 'string', 'max:240'],
        ]);

        $keywords = array_values(array_unique(array_filter(array_map(
            static fn (string $k): string => strtolower(trim($k)),
            explode(',', (string) ($validated['keywords_csv'] ?? ''))
        ))));

        $custom = CatholicApologeticsCatalog::customFaqs($this->settingService);
        array_unshift($custom, [
            'id' => 'faq_'.Str::random(8),
            'category' => trim($validated['category']),
            'question' => trim($validated['question']),
            'keywords' => $keywords,
            'answer' => trim($validated['answer']),
            'scripture' => trim((string) ($validated['scripture'] ?? '')),
            'ccc' => trim((string) ($validated['ccc'] ?? '')),
            'custom' => true,
        ]);

        $this->settingService->set(
            key: CatholicApologeticsCatalog::CUSTOM_FAQS_SETTING_KEY,
            value: json_encode(array_values($custom), JSON_THROW_ON_ERROR),
            group: 'apologetics',
            type: 'json',
            description: 'Custom parish Catholic apologetics and faith-revival FAQs.',
            isPublic: true,
            actor: $actor,
        );

        return response()->json([
            'saved' => true,
            'faqs' => CatholicApologeticsCatalog::all($this->settingService),
        ]);
    }

    /**
     * @param  array<string, mixed>|null  $matchedFaq
     */
    private function askOpenAiCatholicGuide(string $apiKey, string $question, ?array $matchedFaq): ?string
    {
        try {
            $context = $matchedFaq !== null
                ? "Reference teaching ({$matchedFaq['question']}): {$matchedFaq['answer']} [Scripture: {$matchedFaq['scripture']}; {$matchedFaq['ccc']}]"
                : 'Ground every answer in Sacred Scripture (Catholic 73-book canon) and the Catechism of the Catholic Church.';

            $resp = Http::withToken($apiKey)
                ->timeout(8)
                ->post('https://api.openai.com/v1/chat/completions', [
                    'model' => 'gpt-4o-mini',
                    'temperature' => 0.4,
                    'max_tokens' => 320,
                    'messages' => [
                        [
                            'role' => 'system',
                            'content' => 'You are the St. Cecilia Catholic Church Youth Council (CYC) Faith Guide. Answer questions about Catholic apologetics (criticisms of Catholic teaching) and spiritual revival warmly, respectfully, concisely (3-5 sentences), and faithfully to the Catechism of the Catholic Church and Sacred Scripture. '.$context,
                        ],
                        [
                            'role' => 'user',
                            'content' => $question,
                        ],
                    ],
                ]);

            if (! $resp->successful()) {
                return null;
            }

            $content = trim((string) data_get($resp->json(), 'choices.0.message.content', ''));

            return $content !== '' ? $content : null;
        } catch (\Throwable) {
            return null;
        }
    }
}
