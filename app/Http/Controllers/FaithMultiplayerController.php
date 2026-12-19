<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\FaithGameMessage;
use App\Models\FaithGamePresence;
use App\Models\FaithGameRoom;
use App\Models\FaithGameRoomPlayer;
use App\Models\User;
use App\Support\Liturgical\FaithGamesCatalog;
use App\Support\Shared\SystemSettingService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

class FaithMultiplayerController extends Controller
{
    public function __construct(
        private readonly SystemSettingService $settingService,
    ) {}

    public function onlineUsers(Request $request): JsonResponse
    {
        /** @var User|null $actor */
        $actor = $request->user();
        abort_unless($actor !== null && $actor->isExecutiveOfficer(), 403);

        if (! $this->tablesReady()) {
            return response()->json([
                'count' => 0,
                'officers_count' => 0,
                'members_count' => 0,
                'users' => [],
            ]);
        }

        $rows = FaithGamePresence::query()
            ->with(['user:id,name', 'user.roles:id,name'])
            ->where('last_seen_at', '>=', now()->subSeconds(90))
            ->where('status', '!=', 'offline')
            ->orderByDesc('last_seen_at')
            ->limit(100)
            ->get();

        $officersCount = 0;
        $membersCount = 0;
        $users = $rows->map(function (FaithGamePresence $p) use (&$officersCount, &$membersCount): array {
            $role = $p->user?->primaryRoleName() ?? 'Member';
            if ($role === 'Member') {
                $membersCount++;
            } else {
                $officersCount++;
            }

            return [
                'user_id' => $p->user_id,
                'name' => $p->player_name,
                'role' => $role,
                'society_name' => $p->society_name,
                'status' => $p->status,
                'last_seen_ago' => $p->last_seen_at?->diffForHumans(short: true) ?? 'now',
            ];
        })->values()->all();

        return response()->json([
            'count' => count($users),
            'officers_count' => $officersCount,
            'members_count' => $membersCount,
            'users' => $users,
        ]);
    }

    public function presence(Request $request): JsonResponse
    {
        if (! $this->tablesReady()) {
            return response()->json([
                'ready' => false,
                'online_members' => [],
                'open_rooms' => [],
                'invites' => [],
            ]);
        }

        $validated = $request->validate([
            'status' => ['nullable', 'in:online,offline,in_game'],
        ]);

        /** @var User|null $user */
        $user = $request->user();
        $requestedStatus = $validated['status'] ?? null;

        if ($user !== null) {
            $user->loadMissing('memberAccount.member.groups:id,name');
            $society = $user->memberAccount?->member?->groups?->first()?->name;
            $existing = FaithGamePresence::query()->where('user_id', $user->id)->first();

            // Preserve explicit "offline" mode unless user explicitly switches back to online/in_game
            $nextStatus = $requestedStatus ?? ($existing?->status === 'offline' ? 'offline' : 'online');

            FaithGamePresence::query()->updateOrCreate(
                ['user_id' => $user->id],
                [
                    'player_name' => $user->name,
                    'society_name' => $society,
                    'status' => $nextStatus,
                    'last_seen_at' => now(),
                ]
            );
        }

        $onlineMembers = FaithGamePresence::query()
            ->where('last_seen_at', '>=', now()->subSeconds(60))
            ->where('status', '!=', 'offline')
            ->when($user !== null, fn ($q) => $q->where('user_id', '!=', $user->id))
            ->orderByDesc('last_seen_at')
            ->limit(25)
            ->get(['user_id', 'player_name', 'society_name', 'status']);

        $openRooms = FaithGameRoom::query()
            ->withCount(['players' => fn ($q) => $q->where('invite_status', 'joined')])
            ->where('status', 'waiting')
            ->where('created_at', '>=', now()->subHours(2))
            ->orderByDesc('id')
            ->limit(10)
            ->get(['id', 'code', 'title', 'category', 'host_name', 'status']);

        $invites = [];
        if ($user !== null) {
            $invites = FaithGameRoomPlayer::query()
                ->where('user_id', $user->id)
                ->where('invite_status', 'invited')
                ->where('created_at', '>=', now()->subHours(2))
                ->get()
                ->map(function (FaithGameRoomPlayer $p): ?array {
                    $room = FaithGameRoom::query()->find($p->room_id);
                    if (! $room || $room->status === 'finished') {
                        return null;
                    }

                    return [
                        'room_id' => $room->id,
                        'code' => $room->code,
                        'title' => $room->title,
                        'host_name' => $room->host_name,
                        'category' => $room->category,
                    ];
                })
                ->filter()
                ->values()
                ->all();
        }

        return response()->json([
            'ready' => true,
            'online_members' => $onlineMembers,
            'open_rooms' => $openRooms,
            'invites' => $invites,
        ]);
    }

    public function createRoom(Request $request): JsonResponse
    {
        if (! $this->tablesReady()) {
            return response()->json(['message' => 'Multiplayer tables are not migrated yet.'], 503);
        }

        $validated = $request->validate([
            'title' => ['nullable', 'string', 'max:100'],
            'category' => ['nullable', 'string', 'max:60'],
            'level' => ['nullable', 'in:ALL,Beginner,Intermediate,Scholar'],
            'guest_name' => ['nullable', 'string', 'max:80'],
        ]);

        [$playerKey, $playerName, $societyName, $user] = $this->resolvePlayer($request, $validated['guest_name'] ?? null);
        $category = trim((string) ($validated['category'] ?? 'ALL')) ?: 'ALL';
        $level = trim((string) ($validated['level'] ?? 'ALL')) ?: 'ALL';

        $allQuestions = FaithGamesCatalog::allTriviaQuestions($this->settingService);
        $pool = array_values(array_filter($allQuestions, static function (array $q) use ($category, $level): bool {
            $catOk = $category === 'ALL' || $q['category'] === $category;
            $lvlOk = $level === 'ALL' || ($q['level'] ?? 'Beginner') === $level;

            return $catOk && $lvlOk;
        }));

        if ($pool === []) {
            $pool = $allQuestions;
        }
        shuffle($pool);
        $selectedQuestions = array_slice($pool, 0, 8);

        $code = 'CYC-'.strtoupper(Str::random(4));
        $room = FaithGameRoom::query()->create([
            'code' => $code,
            'title' => trim((string) ($validated['title'] ?? '')) ?: "{$playerName}'s Faith Quiz Room",
            'category' => $category,
            'host_user_id' => $user?->id,
            'host_name' => $playerName,
            'status' => 'waiting',
            'questions_json' => $selectedQuestions,
        ]);

        FaithGameRoomPlayer::query()->create([
            'room_id' => $room->id,
            'user_id' => $user?->id,
            'player_key' => $playerKey,
            'player_name' => $playerName,
            'society_name' => $societyName,
            'invite_status' => 'joined',
            'last_active_at' => now(),
        ]);

        FaithGameMessage::query()->create([
            'room_id' => $room->id,
            'user_id' => $user?->id,
            'sender_name' => 'System',
            'society_name' => null,
            'body' => "{$playerName} created room {$code}.",
        ]);

        return response()->json($this->serializeRoom($room, $playerKey));
    }

    public function joinRoom(Request $request): JsonResponse
    {
        if (! $this->tablesReady()) {
            return response()->json(['message' => 'Multiplayer tables are not migrated yet.'], 503);
        }

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:20'],
            'guest_name' => ['nullable', 'string', 'max:80'],
        ]);

        $code = strtoupper(trim($validated['code']));
        $room = FaithGameRoom::query()->where('code', $code)->first();
        if (! $room) {
            return response()->json(['message' => "Room {$code} was not found."], 404);
        }

        [$playerKey, $playerName, $societyName, $user] = $this->resolvePlayer($request, $validated['guest_name'] ?? null);

        $player = FaithGameRoomPlayer::query()->updateOrCreate(
            ['room_id' => $room->id, 'player_key' => $playerKey],
            [
                'user_id' => $user?->id,
                'player_name' => $playerName,
                'society_name' => $societyName,
                'invite_status' => 'joined',
                'last_active_at' => now(),
            ]
        );

        if ($player->wasRecentlyCreated) {
            FaithGameMessage::query()->create([
                'room_id' => $room->id,
                'user_id' => $user?->id,
                'sender_name' => 'System',
                'body' => "{$playerName} joined the match!",
            ]);
        }

        return response()->json($this->serializeRoom($room, $playerKey));
    }

    public function inviteMember(Request $request, FaithGameRoom $room): JsonResponse
    {
        [$playerKey] = $this->resolvePlayer($request);
        $isJoined = FaithGameRoomPlayer::query()
            ->where('room_id', $room->id)
            ->where('player_key', $playerKey)
            ->where('invite_status', 'joined')
            ->exists();
        abort_unless($isJoined, 403, 'You must join this room before inviting others.');

        $validated = $request->validate([
            'user_id' => ['required', 'integer', 'exists:users,id'],
        ]);

        /** @var User $target */
        $target = User::query()->with('memberAccount.member.groups:id,name')->findOrFail((int) $validated['user_id']);
        $targetSociety = $target->memberAccount?->member?->groups?->first()?->name;
        $targetKey = 'u_'.$target->id;

        FaithGameRoomPlayer::query()->firstOrCreate(
            ['room_id' => $room->id, 'player_key' => $targetKey],
            [
                'user_id' => $target->id,
                'player_name' => $target->name,
                'society_name' => $targetSociety,
                'invite_status' => 'invited',
                'last_active_at' => now(),
            ]
        );

        FaithGameMessage::query()->create([
            'room_id' => $room->id,
            'sender_name' => 'System',
            'body' => "Invited {$target->name} to join the match.",
        ]);

        return response()->json(['invited' => true]);
    }

    public function roomState(Request $request, FaithGameRoom $room): JsonResponse
    {
        [$playerKey] = $this->resolvePlayer($request);
        $isJoined = FaithGameRoomPlayer::query()
            ->where('room_id', $room->id)
            ->where('player_key', $playerKey)
            ->where('invite_status', 'joined')
            ->exists();
        abort_unless($isJoined, 403, 'Join the room to view live match state.');

        return response()->json($this->serializeRoom($room, $playerKey));
    }

    public function startRoom(Request $request, FaithGameRoom $room): JsonResponse
    {
        [$playerKey, $playerName] = $this->resolvePlayer($request);
        $serialized = $this->serializeRoom($room, $playerKey);
        abort_unless((bool) ($serialized['room']['is_host'] ?? false), 403, 'Only the room host can start the match.');

        if ($room->status === 'waiting') {
            $room->update([
                'status' => 'active',
                'started_at' => now(),
            ]);

            FaithGameMessage::query()->create([
                'room_id' => $room->id,
                'sender_name' => 'System',
                'body' => "{$playerName} started the quiz! Good luck everyone!",
            ]);
        }

        return response()->json($this->serializeRoom($room->fresh(), $playerKey));
    }

    public function updateProgress(Request $request, FaithGameRoom $room): JsonResponse
    {
        $validated = $request->validate([
            'score' => ['required', 'integer', 'min:0', 'max:5000'],
            'current_question' => ['required', 'integer', 'min:0', 'max:50'],
            'correct_count' => ['required', 'integer', 'min:0', 'max:50'],
            'is_finished' => ['required', 'boolean'],
            'guest_name' => ['nullable', 'string', 'max:80'],
        ]);

        [$playerKey, $playerName, $societyName, $user] = $this->resolvePlayer($request, $validated['guest_name'] ?? null);

        FaithGameRoomPlayer::query()->updateOrCreate(
            ['room_id' => $room->id, 'player_key' => $playerKey],
            [
                'user_id' => $user?->id,
                'player_name' => $playerName,
                'society_name' => $societyName,
                'invite_status' => 'joined',
                'score' => (int) $validated['score'],
                'current_question' => (int) $validated['current_question'],
                'correct_count' => (int) $validated['correct_count'],
                'is_finished' => (bool) $validated['is_finished'],
                'last_active_at' => now(),
            ]
        );

        $joinedPlayers = FaithGameRoomPlayer::query()
            ->where('room_id', $room->id)
            ->where('invite_status', 'joined')
            ->get();

        if ($joinedPlayers->isNotEmpty() && $joinedPlayers->every(fn ($p) => $p->is_finished)) {
            $room->update(['status' => 'finished']);
        }

        return response()->json($this->serializeRoom($room->fresh(), $playerKey));
    }

    public function sendChat(Request $request, FaithGameRoom $room): JsonResponse
    {
        $validated = $request->validate([
            'body' => ['required', 'string', 'max:300'],
            'guest_name' => ['nullable', 'string', 'max:80'],
        ]);

        [$playerKey, $playerName, $societyName, $user] = $this->resolvePlayer($request, $validated['guest_name'] ?? null);
        $isJoined = FaithGameRoomPlayer::query()
            ->where('room_id', $room->id)
            ->where('player_key', $playerKey)
            ->where('invite_status', 'joined')
            ->exists();
        abort_unless($isJoined, 403, 'You must join this room to send messages.');

        $cleanBody = trim(strip_tags((string) $validated['body']));
        if ($cleanBody === '') {
            return response()->json(['message' => 'Message cannot be empty.'], 422);
        }

        FaithGameMessage::query()->create([
            'room_id' => $room->id,
            'user_id' => $user?->id,
            'sender_name' => $playerName,
            'society_name' => $societyName,
            'body' => $cleanBody,
        ]);

        return response()->json($this->serializeRoom($room, $playerKey));
    }

    /**
     * @return array{0: string, 1: string, 2: string|null, 3: User|null}
     */
    private function resolvePlayer(Request $request, ?string $guestName = null): array
    {
        /** @var User|null $user */
        $user = $request->user();
        if ($user !== null) {
            $user->loadMissing('memberAccount.member.groups:id,name');

            return [
                'u_'.$user->id,
                $user->name,
                $user->memberAccount?->member?->groups?->first()?->name,
                $user,
            ];
        }

        $sid = $request->session()->getId() ?: 'guest';
        $name = trim((string) ($guestName ?? '')) ?: 'Parish Guest';

        return ['g_'.substr(sha1($sid), 0, 12), $name, null, null];
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeRoom(FaithGameRoom $room, string $myPlayerKey): array
    {
        $players = FaithGameRoomPlayer::query()
            ->where('room_id', $room->id)
            ->where('invite_status', 'joined')
            ->orderByDesc('score')
            ->orderByDesc('correct_count')
            ->orderBy('id')
            ->get()
            ->map(static fn (FaithGameRoomPlayer $p, int $idx): array => [
                'rank' => $idx + 1,
                'player_key' => $p->player_key,
                'is_me' => $p->player_key === $myPlayerKey,
                'player_name' => $p->player_name,
                'society_name' => $p->society_name ?: 'Parish / Guest',
                'score' => (int) $p->score,
                'current_question' => (int) $p->current_question,
                'correct_count' => (int) $p->correct_count,
                'is_finished' => (bool) $p->is_finished,
            ])
            ->values()
            ->all();

        $messages = FaithGameMessage::query()
            ->where('room_id', $room->id)
            ->orderBy('id')
            ->limit(60)
            ->get()
            ->map(static fn (FaithGameMessage $m): array => [
                'id' => $m->id,
                'sender_name' => $m->sender_name,
                'society_name' => $m->society_name,
                'body' => $m->body,
                'is_system' => $m->sender_name === 'System',
                'time' => $m->created_at?->timezone('Africa/Accra')->format('H:i') ?? '',
            ])
            ->all();

        $firstJoinedKey = $players[0]['player_key'] ?? null;
        $isHost = ($room->host_user_id !== null && $myPlayerKey === 'u_'.$room->host_user_id)
            || ($room->host_user_id === null && $firstJoinedKey === $myPlayerKey);

        return [
            'room' => [
                'id' => $room->id,
                'code' => $room->code,
                'title' => $room->title,
                'category' => $room->category,
                'host_name' => $room->host_name,
                'status' => $room->status,
                'is_host' => $isHost,
                'question_count' => is_array($room->questions_json) ? count($room->questions_json) : 0,
                'questions' => $room->status === 'waiting' ? [] : ($room->questions_json ?? []),
            ],
            'players' => $players,
            'messages' => $messages,
        ];
    }

    private function tablesReady(): bool
    {
        try {
            return Schema::hasTable('faith_game_rooms')
                && Schema::hasTable('faith_game_room_players')
                && Schema::hasTable('faith_game_messages')
                && Schema::hasTable('faith_game_presences');
        } catch (\Throwable) {
            return false;
        }
    }
}
