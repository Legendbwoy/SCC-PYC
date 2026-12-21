<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\FaithGameScore;
use App\Models\User;
use App\Support\Liturgical\FaithGamesCatalog;
use App\Support\Shared\SystemSettingService;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class PublicGamesController extends Controller
{
    public function __construct(
        private readonly SystemSettingService $settingService,
    ) {}

    public function index(Request $request): View
    {
        $verses = FaithGamesCatalog::dailyScriptureVerses();
        $today = CarbonImmutable::now('Africa/Accra');
        $dailyVerse = $verses[$today->dayOfYear % count($verses)];

        /** @var User|null $user */
        $user = $request->user();
        $userSociety = null;
        $dailyVerseCompletedToday = false;
        if ($user !== null) {
            $user->loadMissing('memberAccount.member.groups:id,name');
            $userSociety = $user->memberAccount?->member?->groups?->first()?->name;
            if ($this->scoresTableReady()) {
                $dailyVerseCompletedToday = FaithGameScore::query()
                    ->where('user_id', $user->id)
                    ->where('game_type', 'daily_verse')
                    ->where('played_at', '>=', $today->startOfDay())
                    ->exists();
            }
        }

        return view('games', [
            'triviaQuestions' => FaithGamesCatalog::sampledTriviaQuestions($this->settingService, 40),
            'triviaBankTotal' => FaithGamesCatalog::totalTriviaBankCount($this->settingService),
            'customTriviaQuestions' => FaithGamesCatalog::customTriviaQuestions($this->settingService),
            'whoAmIChallenges' => FaithGamesCatalog::allWhoAmIChallenges($this->settingService),
            'customWhoAmIChallenges' => FaithGamesCatalog::customWhoAmIChallenges($this->settingService),
            'liturgicalMatches' => FaithGamesCatalog::liturgicalColorMatches(),
            'massSequences' => FaithGamesCatalog::massOrderSequences(),
            'dailyVerse' => $dailyVerse,
            'dailyDateLabel' => $today->format('D, M j, Y'),
            'dailyDateKey' => $today->toDateString(),
            'dailyVerseCompletedToday' => $dailyVerseCompletedToday,
            'userSociety' => $userSociety,
            'canManageQuestions' => $user?->isExecutiveOfficer() ?? false,
            'leaderboard' => $this->leaderboardData(),
        ]);
    }

    public function triviaBank(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'category' => ['nullable', 'string', 'max:60'],
            'level' => ['nullable', 'in:ALL,Beginner,Intermediate,Scholar'],
        ]);

        $cat = trim((string) ($validated['category'] ?? 'ALL')) ?: 'ALL';
        $lvl = trim((string) ($validated['level'] ?? 'ALL')) ?: 'ALL';

        $all = FaithGamesCatalog::allTriviaQuestions($this->settingService);
        $filtered = array_values(array_filter($all, static function (array $q) use ($cat, $lvl): bool {
            $catOk = $cat === 'ALL' || $q['category'] === $cat;
            $lvlOk = $lvl === 'ALL' || ($q['level'] ?? 'Beginner') === $lvl;

            return $catOk && $lvlOk;
        }));

        shuffle($filtered);

        return response()->json([
            'questions' => array_slice($filtered, 0, 80),
            'total_bank' => count($all),
        ]);
    }

    public function storeQuestion(Request $request): RedirectResponse
    {
        /** @var User|null $actor */
        $actor = $request->user();
        abort_unless($actor !== null && $actor->isExecutiveOfficer(), 403);

        $validated = $request->validate([
            'category' => ['required', 'string', 'max:60'],
            'level' => ['nullable', 'in:Beginner,Intermediate,Scholar'],
            'question' => ['required', 'string', 'max:280'],
            'option_a' => ['required', 'string', 'max:140'],
            'option_b' => ['required', 'string', 'max:140'],
            'option_c' => ['required', 'string', 'max:140'],
            'option_d' => ['required', 'string', 'max:140'],
            'correct_index' => ['required', 'integer', 'min:0', 'max:3'],
            'note' => ['nullable', 'string', 'max:300'],
        ]);

        $custom = FaithGamesCatalog::customTriviaQuestions($this->settingService);
        array_unshift($custom, [
            'id' => 'custom_'.Str::random(8),
            'category' => trim($validated['category']),
            'level' => $validated['level'] ?? 'Beginner',
            'question' => trim($validated['question']),
            'options' => [
                trim($validated['option_a']),
                trim($validated['option_b']),
                trim($validated['option_c']),
                trim($validated['option_d']),
            ],
            'answer' => (int) $validated['correct_index'],
            'note' => trim((string) ($validated['note'] ?? '')),
            'custom' => true,
        ]);

        $this->settingService->set(
            key: FaithGamesCatalog::CUSTOM_TRIVIA_SETTING_KEY,
            value: json_encode(array_values($custom), JSON_THROW_ON_ERROR),
            group: 'games',
            type: 'json',
            description: 'Custom parish & CYC trivia questions.',
            isPublic: true,
            actor: $actor,
        );

        return back()->with('status', 'Added custom trivia question to Faith Games & Quizzes.');
    }

    public function destroyQuestion(Request $request, string $id): RedirectResponse
    {
        /** @var User|null $actor */
        $actor = $request->user();
        abort_unless($actor !== null && $actor->isExecutiveOfficer(), 403);

        $custom = array_values(array_filter(
            FaithGamesCatalog::customTriviaQuestions($this->settingService),
            static fn (array $q): bool => $q['id'] !== $id
        ));

        $this->settingService->set(
            key: FaithGamesCatalog::CUSTOM_TRIVIA_SETTING_KEY,
            value: json_encode($custom, JSON_THROW_ON_ERROR),
            group: 'games',
            type: 'json',
            isPublic: true,
            actor: $actor,
        );

        return back()->with('status', 'Removed custom trivia question.');
    }

    public function storeWhoAmI(Request $request): RedirectResponse
    {
        /** @var User|null $actor */
        $actor = $request->user();
        abort_unless($actor !== null && $actor->isExecutiveOfficer(), 403);

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'clue_1' => ['required', 'string', 'max:220'],
            'clue_2' => ['required', 'string', 'max:220'],
            'clue_3' => ['required', 'string', 'max:220'],
            'bio' => ['nullable', 'string', 'max:260'],
        ]);

        $custom = FaithGamesCatalog::customWhoAmIChallenges($this->settingService);
        array_unshift($custom, [
            'id' => 'who_'.Str::random(8),
            'name' => trim($validated['name']),
            'clues' => [
                trim($validated['clue_1']),
                trim($validated['clue_2']),
                trim($validated['clue_3']),
            ],
            'bio' => trim((string) ($validated['bio'] ?? '')),
            'custom' => true,
        ]);

        $this->settingService->set(
            key: FaithGamesCatalog::CUSTOM_WHO_AM_I_SETTING_KEY,
            value: json_encode(array_values($custom), JSON_THROW_ON_ERROR),
            group: 'games',
            type: 'json',
            description: 'Custom Who Am I Saints & Bible Heroes challenges.',
            isPublic: true,
            actor: $actor,
        );

        return back()->with('status', 'Added custom "Who Am I?" challenge to game bank.');
    }

    public function destroyWhoAmI(Request $request, string $id): RedirectResponse
    {
        /** @var User|null $actor */
        $actor = $request->user();
        abort_unless($actor !== null && $actor->isExecutiveOfficer(), 403);

        $custom = array_values(array_filter(
            FaithGamesCatalog::customWhoAmIChallenges($this->settingService),
            static fn (array $item): bool => $item['id'] !== $id
        ));

        $this->settingService->set(
            key: FaithGamesCatalog::CUSTOM_WHO_AM_I_SETTING_KEY,
            value: json_encode($custom, JSON_THROW_ON_ERROR),
            group: 'games',
            type: 'json',
            description: 'Custom Who Am I Saints & Bible Heroes challenges.',
            isPublic: true,
            actor: $actor,
        );

        return back()->with('status', 'Removed custom "Who Am I?" challenge.');
    }

    public function storeScore(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'game_type' => ['required', 'string', 'in:trivia,who_am_i,liturgical_match,daily_verse,mass_order'],
            'score' => ['required', 'integer', 'min:0', 'max:5000'],
            'max_score' => ['required', 'integer', 'min:1', 'max:5000'],
            'accuracy' => ['required', 'integer', 'min:0', 'max:100'],
            'guest_name' => ['nullable', 'string', 'max:80'],
        ]);

        if (! $this->scoresTableReady()) {
            return response()->json([
                'saved' => false,
                'leaderboard' => ['members' => [], 'societies' => []],
            ]);
        }

        /** @var User|null $user */
        $user = $request->user();
        $memberId = null;
        $societyName = null;
        $playerName = trim((string) ($validated['guest_name'] ?? '')) ?: 'Church Guest';

        if ($user !== null) {
            $user->loadMissing('memberAccount.member.groups:id,name');
            $member = $user->memberAccount?->member;
            $memberId = $member?->id;
            $societyName = $member?->groups?->first()?->name;
            $playerName = $user->name;

            if ($validated['game_type'] === 'daily_verse') {
                $todayStart = CarbonImmutable::now('Africa/Accra')->startOfDay();
                $alreadyDone = FaithGameScore::query()
                    ->where('user_id', $user->id)
                    ->where('game_type', 'daily_verse')
                    ->where('played_at', '>=', $todayStart)
                    ->exists();
                if ($alreadyDone) {
                    return response()->json([
                        'saved' => false,
                        'already_completed' => true,
                        'leaderboard' => $this->leaderboardData(),
                    ]);
                }
            }
        }

        FaithGameScore::query()->create([
            'user_id' => $user?->id,
            'member_id' => $memberId,
            'player_name' => $playerName,
            'society_name' => $societyName,
            'game_type' => $validated['game_type'],
            'score' => (int) $validated['score'],
            'max_score' => (int) $validated['max_score'],
            'accuracy' => (int) $validated['accuracy'],
            'played_at' => now('Africa/Accra'),
        ]);

        $streak = $user !== null
            ? app(\App\Services\DailyStreakService::class)->recordActivity($user, 'game')
            : null;

        return response()->json([
            'saved' => true,
            'streak' => $streak,
            'leaderboard' => $this->leaderboardData(),
        ]);
    }

    /**
     * @return array{members: list<array<string, mixed>>, societies: list<array<string, mixed>>}
     */
    private function leaderboardData(): array
    {
        if (! $this->scoresTableReady()) {
            return ['members' => [], 'societies' => []];
        }

        $members = FaithGameScore::query()
            ->select([
                DB::raw('MAX(player_name) as player_name'),
                DB::raw('MAX(society_name) as society_name'),
                DB::raw('SUM(score) as total_points'),
                DB::raw('COUNT(*) as games_played'),
                DB::raw('ROUND(AVG(accuracy)) as avg_accuracy'),
            ])
            ->groupBy(DB::raw("COALESCE(CONCAT('u_', user_id), LOWER(TRIM(player_name)))"))
            ->orderByDesc('total_points')
            ->limit(10)
            ->get()
            ->map(static fn ($row): array => [
                'player_name' => (string) $row->player_name,
                'society_name' => $row->society_name ? (string) $row->society_name : 'Church / Guest',
                'total_points' => (int) $row->total_points,
                'games_played' => (int) $row->games_played,
                'avg_accuracy' => (int) $row->avg_accuracy,
            ])
            ->all();

        $societies = FaithGameScore::query()
            ->whereNotNull('society_name')
            ->where('society_name', '!=', '')
            ->select([
                'society_name',
                DB::raw('SUM(score) as total_points'),
                DB::raw('COUNT(*) as games_played'),
            ])
            ->groupBy('society_name')
            ->orderByDesc('total_points')
            ->limit(8)
            ->get()
            ->map(static fn ($row): array => [
                'society_name' => (string) $row->society_name,
                'total_points' => (int) $row->total_points,
                'games_played' => (int) $row->games_played,
            ])
            ->all();

        return [
            'members' => $members,
            'societies' => $societies,
        ];
    }

    private function scoresTableReady(): bool
    {
        try {
            return Schema::hasTable('faith_game_scores');
        } catch (\Throwable) {
            return false;
        }
    }
}
