<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Models\FaithGameMessage;
use App\Models\FaithGamePresence;
use App\Models\FaithGameRoom;
use App\Models\FaithGameRoomPlayer;
use App\Models\User;
use App\Modules\Notifications\Notifications\PortalAlertNotification;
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

        [$myPlayerKey] = $this->resolvePlayer($request);
        $isExecutive = $user !== null && $user->isExecutiveOfficer();

        $openRooms = FaithGameRoom::query()
            ->withCount(['players' => fn ($q) => $q->where('invite_status', 'joined')])
            ->where('status', 'waiting')
            ->where('created_at', '>=', now()->subHours(2))
            ->orderByDesc('id')
            ->limit(10)
            ->get()
            ->map(fn (FaithGameRoom $room): array => $this->serializeLobbyRoom($room, $myPlayerKey, $isExecutive))
            ->values()
            ->all();

        $manageRooms = FaithGameRoom::query()
            ->withCount(['players' => fn ($q) => $q->where('invite_status', 'joined')])
            ->where('created_at', '>=', now()->subHours(24))
            ->when(! $isExecutive, function ($q) use ($user, $myPlayerKey): void {
                $q->where(function ($sub) use ($user, $myPlayerKey): void {
                    if ($user !== null) {
                        $sub->where('host_user_id', $user->id);
                    }
                    $sub->orWhereHas('players', function ($pq) use ($myPlayerKey): void {
                        $pq->where('player_key', $myPlayerKey)->where('invite_status', 'joined');
                    });
                });
            })
            ->orderByDesc('id')
            ->limit(15)
            ->get()
            ->map(fn (FaithGameRoom $room): array => $this->serializeLobbyRoom($room, $myPlayerKey, $isExecutive))
            ->values()
            ->all();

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
            'manage_rooms' => $manageRooms,
            'invites' => $invites,
        ]);
    }

    public function listRooms(Request $request): JsonResponse
    {
        if (! $this->tablesReady()) {
            return response()->json(['rooms' => []]);
        }

        [$myPlayerKey, , , $user] = $this->resolvePlayer($request, $request->query('guest_name'));
        $isExecutive = $user !== null && $user->isExecutiveOfficer();

        $rooms = FaithGameRoom::query()
            ->withCount(['players' => fn ($q) => $q->where('invite_status', 'joined')])
            ->where('created_at', '>=', now()->subHours(24))
            ->orderByDesc('id')
            ->limit(25)
            ->get()
            ->map(fn (FaithGameRoom $room): array => $this->serializeLobbyRoom($room, $myPlayerKey, $isExecutive))
            ->values()
            ->all();

        return response()->json(['rooms' => $rooms]);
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
            'game_mode' => ['nullable', 'in:live,turn_based'],
            'seconds_per_question' => ['nullable', 'integer', 'min:10', 'max:60'],
            'question_count' => ['nullable', 'integer', 'min:5', 'max:20'],
            'guest_name' => ['nullable', 'string', 'max:80'],
        ]);

        [$playerKey, $playerName, $societyName, $user] = $this->resolvePlayer($request, $validated['guest_name'] ?? null);
        $category = trim((string) ($validated['category'] ?? 'ALL')) ?: 'ALL';
        $level = trim((string) ($validated['level'] ?? 'ALL')) ?: 'ALL';
        $gameMode = (string) ($validated['game_mode'] ?? 'live');
        $secondsPerQuestion = (int) ($validated['seconds_per_question'] ?? 20);
        $questionCount = (int) ($validated['question_count'] ?? 8);

        $selectedQuestions = $this->pickNonRepeatingQuestions($category, $level, $questionCount);

        $code = 'CYC-'.strtoupper(Str::random(4));
        $room = FaithGameRoom::query()->create([
            'code' => $code,
            'title' => trim((string) ($validated['title'] ?? '')) ?: "{$playerName}'s Faith Quiz Room",
            'category' => $category,
            'level' => $level,
            'game_mode' => $gameMode,
            'seconds_per_question' => $secondsPerQuestion,
            'question_count' => count($selectedQuestions),
            'current_question_index' => 0,
            'round_number' => 1,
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

        if ($user !== null) {
            $this->markRoomNotificationsRead($user, $room->id);
        }

        return response()->json($this->serializeRoom($room, $playerKey));
    }

    public function declineInvite(Request $request, FaithGameRoom $room): JsonResponse
    {
        [$playerKey, $playerName, , $user] = $this->resolvePlayer($request, $request->input('guest_name'));

        FaithGameRoomPlayer::query()
            ->where('room_id', $room->id)
            ->where('player_key', $playerKey)
            ->where('invite_status', 'invited')
            ->update(['invite_status' => 'declined']);

        if ($user !== null) {
            $this->markRoomNotificationsRead($user, $room->id);
        }

        return response()->json([
            'declined' => true,
            'room_id' => $room->id,
        ]);
    }

    public function inviteMember(Request $request, FaithGameRoom $room): JsonResponse
    {
        [$playerKey, $inviterName] = $this->resolvePlayer($request);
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

        FaithGameRoomPlayer::query()->updateOrCreate(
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

        try {
            $target->notify(new PortalAlertNotification(
                title: "Quiz Room Invite: {$room->title}",
                message: "{$inviterName} invited you to join {$room->title} (Code: {$room->code}).",
                category: 'games',
                templateCode: 'game_invite',
                extra: [
                    'type' => 'game_invite',
                    'room_id' => $room->id,
                    'room_code' => $room->code,
                    'inviter_name' => $inviterName,
                    'action_url' => route('games.index', ['room' => $room->code]),
                ],
            ));
        } catch (\Throwable) {
            // Never block room invite if notification table write fails
        }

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
        [$playerKey, $playerName] = $this->resolvePlayer($request, $request->input('guest_name'));
        $serialized = $this->serializeRoom($room, $playerKey);
        abort_unless((bool) ($serialized['room']['is_manager'] ?? false), 403, 'Only the room creator or an assigned moderator can start the match.');

        if ($room->status === 'waiting') {
            $firstPlayerKey = FaithGameRoomPlayer::query()
                ->where('room_id', $room->id)
                ->where('invite_status', 'joined')
                ->orderBy('id')
                ->value('player_key');

            $isTurnBased = ($room->game_mode ?? 'live') === 'turn_based';

            $room->update([
                'status' => 'active',
                'started_at' => now(),
                'current_question_index' => 0,
                'current_turn_player_key' => $isTurnBased ? $firstPlayerKey : null,
            ]);

            FaithGameMessage::query()->create([
                'room_id' => $room->id,
                'sender_name' => 'System',
                'body' => "{$playerName} started the quiz (".($isTurnBased ? 'Turn-Based' : 'Live Race').")! Good luck everyone!",
            ]);

            if ($isTurnBased) {
                $this->notifyTurnPlayer($room->fresh(), $firstPlayerKey, 1);
            }
        }

        return response()->json($this->serializeRoom($room->fresh(), $playerKey));
    }

    public function assignModerator(Request $request, FaithGameRoom $room): JsonResponse
    {
        $validated = $request->validate([
            'player_key' => ['required', 'string', 'max:60'],
            'is_moderator' => ['required', 'boolean'],
            'guest_name' => ['nullable', 'string', 'max:80'],
        ]);

        [$playerKey, $playerName] = $this->resolvePlayer($request, $validated['guest_name'] ?? null);
        $serialized = $this->serializeRoom($room, $playerKey);
        abort_unless((bool) ($serialized['room']['is_host'] ?? false), 403, 'Only the room creator can assign or remove moderators.');

        $target = FaithGameRoomPlayer::query()
            ->where('room_id', $room->id)
            ->where('player_key', $validated['player_key'])
            ->where('invite_status', 'joined')
            ->first();

        if (! $target) {
            return response()->json(['message' => 'Player not found in this room.'], 404);
        }

        $target->update(['is_moderator' => (bool) $validated['is_moderator']]);

        FaithGameMessage::query()->create([
            'room_id' => $room->id,
            'sender_name' => 'System',
            'body' => $validated['is_moderator']
                ? "{$target->player_name} was assigned as Room Moderator by {$playerName}."
                : "Moderator role was removed from {$target->player_name} by {$playerName}.",
        ]);

        return response()->json($this->serializeRoom($room->fresh(), $playerKey));
    }

    public function updateRules(Request $request, FaithGameRoom $room): JsonResponse
    {
        $validated = $request->validate([
            'game_mode' => ['required', 'in:live,turn_based'],
            'seconds_per_question' => ['required', 'integer', 'min:10', 'max:60'],
            'question_count' => ['required', 'integer', 'min:5', 'max:20'],
            'category' => ['required', 'string', 'max:60'],
            'level' => ['required', 'in:ALL,Beginner,Intermediate,Scholar'],
            'guest_name' => ['nullable', 'string', 'max:80'],
        ]);

        [$playerKey, $playerName] = $this->resolvePlayer($request, $validated['guest_name'] ?? null);
        $serialized = $this->serializeRoom($room, $playerKey);
        abort_unless((bool) ($serialized['room']['is_manager'] ?? false), 403, 'Only the room creator or an assigned moderator can update game rules.');

        if ($room->status === 'active') {
            return response()->json(['message' => 'Restart or finish the current match before changing rules, or use New Game to apply rules immediately.'], 422);
        }

        $selectedQuestions = $this->selectQuestions(
            $validated['category'],
            $validated['level'],
            (int) $validated['question_count']
        );

        $room->update([
            'game_mode' => $validated['game_mode'],
            'seconds_per_question' => (int) $validated['seconds_per_question'],
            'question_count' => count($selectedQuestions),
            'category' => $validated['category'],
            'level' => $validated['level'],
            'questions_json' => $selectedQuestions,
        ]);

        $modeLabel = $validated['game_mode'] === 'turn_based' ? 'Turn-Based' : 'Live Race';
        FaithGameMessage::query()->create([
            'room_id' => $room->id,
            'sender_name' => 'System',
            'body' => "{$playerName} updated room rules: {$modeLabel}, {$validated['seconds_per_question']}s/Q, ".count($selectedQuestions)." Qs ({$validated['category']} / {$validated['level']}).",
        ]);

        return response()->json($this->serializeRoom($room->fresh(), $playerKey));
    }

    public function updateRoom(Request $request, FaithGameRoom $room): JsonResponse
    {
        $validated = $request->validate([
            'title' => ['required', 'string', 'max:100'],
            'category' => ['nullable', 'string', 'max:60'],
            'level' => ['nullable', 'in:ALL,Beginner,Intermediate,Scholar'],
            'game_mode' => ['nullable', 'in:live,turn_based'],
            'seconds_per_question' => ['nullable', 'integer', 'min:10', 'max:60'],
            'question_count' => ['nullable', 'integer', 'min:5', 'max:20'],
            'guest_name' => ['nullable', 'string', 'max:80'],
        ]);

        [$playerKey, $playerName, , $user] = $this->resolvePlayer($request, $validated['guest_name'] ?? null);
        $isExecutive = $user !== null && $user->isExecutiveOfficer();
        $serialized = $this->serializeRoom($room, $playerKey);
        $canEdit = $isExecutive || (bool) ($serialized['room']['is_manager'] ?? false);
        abort_unless($canEdit, 403, 'Only the room creator, an assigned moderator, or an officer can edit this room.');

        $newTitle = trim((string) $validated['title']);
        $updates = ['title' => $newTitle];

        $wantsRuleChange = isset($validated['category']) || isset($validated['level']) || isset($validated['game_mode']) || isset($validated['seconds_per_question']) || isset($validated['question_count']);
        if ($wantsRuleChange) {
            $nextCategory = $validated['category'] ?? ($room->category ?? 'ALL');
            $nextLevel = $validated['level'] ?? ($room->level ?? 'ALL');
            $nextMode = $validated['game_mode'] ?? ($room->game_mode ?? 'live');
            $nextSeconds = (int) ($validated['seconds_per_question'] ?? ($room->seconds_per_question ?? 20));
            $nextCount = (int) ($validated['question_count'] ?? ($room->question_count ?? 8));

            $rulesActuallyChanged = $nextCategory !== ($room->category ?? 'ALL')
                || $nextLevel !== ($room->level ?? 'ALL')
                || $nextMode !== ($room->game_mode ?? 'live')
                || $nextSeconds !== (int) ($room->seconds_per_question ?? 20)
                || $nextCount !== (int) ($room->question_count ?? 8);

            if ($rulesActuallyChanged && $room->status === 'active') {
                return response()->json(['message' => 'Room title can be edited anytime, but match rules can only be changed while waiting or finished (or via New Game).'], 422);
            }

            if ($rulesActuallyChanged) {
                $selectedQuestions = $this->selectQuestions($nextCategory, $nextLevel, $nextCount);
                $updates['category'] = $nextCategory;
                $updates['level'] = $nextLevel;
                $updates['game_mode'] = $nextMode;
                $updates['seconds_per_question'] = $nextSeconds;
                $updates['question_count'] = count($selectedQuestions);
                $updates['questions_json'] = $selectedQuestions;
            }
        }

        $room->update($updates);

        FaithGameMessage::query()->create([
            'room_id' => $room->id,
            'sender_name' => 'System',
            'body' => "{$playerName} updated room \"{$newTitle}\".",
        ]);

        return response()->json($this->serializeRoom($room->fresh(), $playerKey));
    }

    public function destroyRoom(Request $request, FaithGameRoom $room): JsonResponse
    {
        [$playerKey, , , $user] = $this->resolvePlayer($request, $request->input('guest_name'));
        $isExecutive = $user !== null && $user->isExecutiveOfficer();
        $serialized = $this->serializeRoom($room, $playerKey);
        $canDelete = $isExecutive || (bool) ($serialized['room']['is_host'] ?? false);
        abort_unless($canDelete, 403, 'Only the room creator or an officer can delete this room.');

        $roomId = $room->id;
        FaithGameRoomPlayer::query()->where('room_id', $roomId)->delete();
        FaithGameMessage::query()->where('room_id', $roomId)->delete();
        $room->delete();

        return response()->json([
            'deleted' => true,
            'room_id' => $roomId,
        ]);
    }

    public function restartRoom(Request $request, FaithGameRoom $room): JsonResponse
    {
        [$playerKey, $playerName] = $this->resolvePlayer($request, $request->input('guest_name'));
        $serialized = $this->serializeRoom($room, $playerKey);
        abort_unless((bool) ($serialized['room']['is_manager'] ?? false), 403, 'Only the room creator or an assigned moderator can restart the game.');

        FaithGameRoomPlayer::query()
            ->where('room_id', $room->id)
            ->where('invite_status', 'joined')
            ->update([
                'score' => 0,
                'current_question' => 0,
                'correct_count' => 0,
                'is_finished' => false,
                'last_active_at' => now(),
            ]);

        $firstPlayerKey = FaithGameRoomPlayer::query()
            ->where('room_id', $room->id)
            ->where('invite_status', 'joined')
            ->orderBy('id')
            ->value('player_key');

        $isTurnBased = ($room->game_mode ?? 'live') === 'turn_based';
        $nextRound = (int) ($room->round_number ?? 1) + 1;

        $questionCount = (int) ($room->question_count ?: 8);
        $selectedQuestions = $this->pickNonRepeatingQuestions(
            (string) ($room->category ?? 'ALL'),
            (string) ($room->level ?? 'ALL'),
            $questionCount,
            $room
        );

        $room->update([
            'status' => 'active',
            'started_at' => now(),
            'question_count' => count($selectedQuestions),
            'questions_json' => $selectedQuestions,
            'current_question_index' => 0,
            'current_turn_player_key' => $isTurnBased ? $firstPlayerKey : null,
            'round_number' => $nextRound,
        ]);

        FaithGameMessage::query()->create([
            'room_id' => $room->id,
            'sender_name' => 'System',
            'body' => "{$playerName} restarted the match (Round {$nextRound})!",
        ]);

        return response()->json($this->serializeRoom($room->fresh(), $playerKey));
    }

    public function newGameRoom(Request $request, FaithGameRoom $room): JsonResponse
    {
        $validated = $request->validate([
            'game_mode' => ['nullable', 'in:live,turn_based'],
            'seconds_per_question' => ['nullable', 'integer', 'min:10', 'max:60'],
            'question_count' => ['nullable', 'integer', 'min:5', 'max:20'],
            'category' => ['nullable', 'string', 'max:60'],
            'level' => ['nullable', 'in:ALL,Beginner,Intermediate,Scholar'],
            'guest_name' => ['nullable', 'string', 'max:80'],
        ]);

        [$playerKey, $playerName] = $this->resolvePlayer($request, $validated['guest_name'] ?? null);
        $serialized = $this->serializeRoom($room, $playerKey);
        abort_unless((bool) ($serialized['room']['is_manager'] ?? false), 403, 'Only the room creator or an assigned moderator can start a new game.');

        $gameMode = $validated['game_mode'] ?? ($room->game_mode ?? 'live');
        $secondsPerQuestion = (int) ($validated['seconds_per_question'] ?? ($room->seconds_per_question ?? 20));
        $questionCount = (int) ($validated['question_count'] ?? ($room->question_count ?? 8));
        $category = $validated['category'] ?? ($room->category ?? 'ALL');
        $level = $validated['level'] ?? ($room->level ?? 'ALL');

        $selectedQuestions = $this->pickNonRepeatingQuestions($category, $level, $questionCount, $room);

        FaithGameRoomPlayer::query()
            ->where('room_id', $room->id)
            ->where('invite_status', 'joined')
            ->update([
                'score' => 0,
                'current_question' => 0,
                'correct_count' => 0,
                'is_finished' => false,
                'last_active_at' => now(),
            ]);

        $firstPlayerKey = FaithGameRoomPlayer::query()
            ->where('room_id', $room->id)
            ->where('invite_status', 'joined')
            ->orderBy('id')
            ->value('player_key');

        $isTurnBased = $gameMode === 'turn_based';
        $nextRound = (int) ($room->round_number ?? 1) + 1;

        $room->update([
            'game_mode' => $gameMode,
            'seconds_per_question' => $secondsPerQuestion,
            'question_count' => count($selectedQuestions),
            'category' => $category,
            'level' => $level,
            'questions_json' => $selectedQuestions,
            'status' => 'active',
            'started_at' => now(),
            'current_question_index' => 0,
            'current_turn_player_key' => $isTurnBased ? $firstPlayerKey : null,
            'round_number' => $nextRound,
        ]);

        $modeLabel = $isTurnBased ? 'Turn-Based' : 'Live Race';
        FaithGameMessage::query()->create([
            'room_id' => $room->id,
            'sender_name' => 'System',
            'body' => "{$playerName} launched a NEW GAME (Round {$nextRound} • {$modeLabel} • ".count($selectedQuestions)." fresh questions)!",
        ]);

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

        $isTurnBased = ($room->game_mode ?? 'live') === 'turn_based';
        if ($isTurnBased && $room->status === 'active' && $room->current_turn_player_key && $room->current_turn_player_key !== $playerKey) {
            return response()->json(['message' => 'Please wait for the active player to finish their turn.'], 409);
        }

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
            ->orderBy('id')
            ->get();

        if ($isTurnBased && $room->status === 'active') {
            $totalQuestions = is_array($room->questions_json) ? count($room->questions_json) : 0;
            $nextIndex = (int) ($room->current_question_index ?? 0) + 1;

            if ($nextIndex >= $totalQuestions) {
                FaithGameRoomPlayer::query()
                    ->where('room_id', $room->id)
                    ->where('invite_status', 'joined')
                    ->update(['is_finished' => true]);

                $room->update([
                    'status' => 'finished',
                    'current_question_index' => $totalQuestions,
                    'current_turn_player_key' => null,
                ]);
            } else {
                $keys = $joinedPlayers->pluck('player_key')->values()->all();
                $curIdx = array_search($playerKey, $keys, true);
                $nextKey = $keys !== []
                    ? $keys[(($curIdx === false ? 0 : $curIdx) + 1) % count($keys)]
                    : null;

                $room->update([
                    'current_question_index' => $nextIndex,
                    'current_turn_player_key' => $nextKey,
                ]);

                $this->notifyTurnPlayer($room->fresh(), $nextKey, $nextIndex + 1);
            }
        } elseif ($joinedPlayers->isNotEmpty() && $joinedPlayers->every(fn ($p) => $p->is_finished)) {
            $room->update(['status' => 'finished']);
        }

        return response()->json($this->serializeRoom($room->fresh(), $playerKey));
    }

    public function sendChat(Request $request, FaithGameRoom $room): JsonResponse
    {
        $validated = $request->validate([
            'body' => ['required', 'string', 'max:300'],
            'parent_id' => ['nullable', 'integer'],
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

        $parentId = null;
        if (! empty($validated['parent_id'])) {
            $parentExists = FaithGameMessage::query()
                ->where('room_id', $room->id)
                ->where('id', (int) $validated['parent_id'])
                ->exists();
            if ($parentExists) {
                $parentId = (int) $validated['parent_id'];
            }
        }

        $msg = FaithGameMessage::query()->create([
            'room_id' => $room->id,
            'parent_id' => $parentId,
            'user_id' => $user?->id,
            'player_key' => $playerKey,
            'sender_name' => $playerName,
            'society_name' => $societyName,
            'body' => $cleanBody,
        ]);

        $this->notifyMentionedPlayers($room, $cleanBody, $playerKey, $playerName);

        return response()->json($this->serializeRoom($room, $playerKey));
    }

    public function reactChat(Request $request, FaithGameRoom $room, FaithGameMessage $message): JsonResponse
    {
        abort_unless($message->room_id === $room->id, 404);

        $validated = $request->validate([
            'emoji' => ['required', 'in:🙏,❤️,🔥,👏,😂,✝️'],
            'guest_name' => ['nullable', 'string', 'max:80'],
        ]);

        [$playerKey] = $this->resolvePlayer($request, $validated['guest_name'] ?? null);
        $isJoined = FaithGameRoomPlayer::query()
            ->where('room_id', $room->id)
            ->where('player_key', $playerKey)
            ->where('invite_status', 'joined')
            ->exists();
        abort_unless($isJoined, 403, 'You must join this room to react.');

        $emoji = $validated['emoji'];
        $reactions = is_array($message->reactions_json) ? $message->reactions_json : [];
        $list = array_values(array_unique(array_map('strval', (array) ($reactions[$emoji] ?? []))));

        if (in_array($playerKey, $list, true)) {
            $list = array_values(array_filter($list, static fn (string $k): bool => $k !== $playerKey));
        } else {
            $list[] = $playerKey;
        }

        if ($list === []) {
            unset($reactions[$emoji]);
        } else {
            $reactions[$emoji] = $list;
        }

        $message->update(['reactions_json' => $reactions]);

        return response()->json($this->serializeRoom($room, $playerKey));
    }

    public function pinChat(Request $request, FaithGameRoom $room, FaithGameMessage $message): JsonResponse
    {
        abort_unless($message->room_id === $room->id, 404);

        [$playerKey] = $this->resolvePlayer($request, $request->input('guest_name'));
        $serialized = $this->serializeRoom($room, $playerKey);
        abort_unless((bool) ($serialized['room']['is_manager'] ?? false), 403, 'Only the room creator or moderator can pin messages.');

        $nextPinned = ! (bool) $message->is_pinned;
        if ($nextPinned) {
            FaithGameMessage::query()
                ->where('room_id', $room->id)
                ->where('id', '!=', $message->id)
                ->update(['is_pinned' => false]);
        }
        $message->update(['is_pinned' => $nextPinned]);

        return response()->json($this->serializeRoom($room, $playerKey));
    }

    public function deleteChat(Request $request, FaithGameRoom $room, FaithGameMessage $message): JsonResponse
    {
        abort_unless($message->room_id === $room->id, 404);

        [$playerKey] = $this->resolvePlayer($request, $request->input('guest_name'));
        $serialized = $this->serializeRoom($room, $playerKey);
        $isManager = (bool) ($serialized['room']['is_manager'] ?? false);
        $isMine = $message->player_key !== null && $message->player_key === $playerKey;
        abort_unless($isManager || $isMine, 403, 'You can only delete your own messages.');

        FaithGameMessage::query()->where('parent_id', $message->id)->update(['parent_id' => null]);
        $message->delete();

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
        $name = trim((string) ($guestName ?? '')) ?: 'Church Guest';

        return ['g_'.substr(sha1($sid), 0, 12), $name, null, null];
    }

    /**
     * Picks fresh, randomized questions while excluding previously seen IDs across the room and user session.
     *
     * @return list<array{id: string, category: string, level: string, question: string, options: list<string>, answer: int, note: string}>
     */
    private function pickNonRepeatingQuestions(string $category, string $level, int $count, ?FaithGameRoom $room = null): array
    {
        $globalKey = 'mp_global_seen_q';
        $globalSeen = (array) session()->get($globalKey, []);
        $roomSeen = $room ? (array) session()->get("mp_seen_q_{$room->id}", []) : [];
        $previousIds = $room ? collect($room->questions_json ?? [])->pluck('id')->filter()->all() : [];

        $excludeIds = array_values(array_unique(array_merge($globalSeen, $roomSeen, $previousIds)));
        $selected = $this->selectQuestions($category, $level, $count, $excludeIds);
        $newIds = collect($selected)->pluck('id')->filter()->all();

        $nextGlobal = array_slice(array_values(array_unique(array_merge($globalSeen, $newIds))), -500);
        session()->put($globalKey, $nextGlobal);

        if ($room !== null) {
            $nextRoom = array_slice(array_values(array_unique(array_merge($roomSeen, $previousIds, $newIds))), -200);
            session()->put("mp_seen_q_{$room->id}", $nextRoom);
        }

        return $selected;
    }

    /**
     * @param  list<string>  $excludeIds
     * @return list<array{id: string, category: string, level: string, question: string, options: list<string>, answer: int, note: string}>
     */
    private function selectQuestions(string $category, string $level, int $count, array $excludeIds = []): array
    {
        $allQuestions = FaithGamesCatalog::allTriviaQuestions($this->settingService);
        $pool = array_values(array_filter($allQuestions, static function (array $q) use ($category, $level): bool {
            $catOk = $category === 'ALL' || $q['category'] === $category;
            $lvlOk = $level === 'ALL' || ($q['level'] ?? 'Beginner') === $level;

            return $catOk && $lvlOk;
        }));

        if ($pool === []) {
            $pool = $allQuestions;
        }

        $targetCount = max(5, min(20, $count));

        return FaithGamesCatalog::pickDiverseQuestions($pool, $targetCount, $excludeIds);
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeRoom(FaithGameRoom $room, string $myPlayerKey): array
    {
        $hostKey = $room->host_user_id !== null ? 'u_'.$room->host_user_id : null;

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
                'is_host' => $hostKey !== null && $p->player_key === $hostKey,
                'is_moderator' => (bool) ($p->is_moderator ?? false),
                'player_name' => $p->player_name,
                'society_name' => $p->society_name ?: 'Church / Guest',
                'score' => (int) $p->score,
                'current_question' => (int) $p->current_question,
                'correct_count' => (int) $p->correct_count,
                'is_finished' => (bool) $p->is_finished,
            ])
            ->values()
            ->all();

        $messages = FaithGameMessage::query()
            ->with('parent:id,sender_name,body')
            ->withCount('replies')
            ->where('room_id', $room->id)
            ->orderBy('id')
            ->limit(80)
            ->get()
            ->map(static function (FaithGameMessage $m) use ($myPlayerKey): array {
                $reactions = [];
                foreach ((array) ($m->reactions_json ?? []) as $emoji => $keys) {
                    $keyList = (array) $keys;
                    if ($keyList !== []) {
                        $reactions[$emoji] = [
                            'count' => count($keyList),
                            'reacted' => in_array($myPlayerKey, $keyList, true),
                        ];
                    }
                }

                return [
                    'id' => $m->id,
                    'parent_id' => $m->parent_id,
                    'reply_to' => $m->parent ? [
                        'id' => $m->parent->id,
                        'sender_name' => $m->parent->sender_name,
                        'body' => Str::limit($m->parent->body, 70),
                    ] : null,
                    'replies_count' => (int) ($m->replies_count ?? 0),
                    'sender_name' => $m->sender_name,
                    'society_name' => $m->society_name,
                    'body' => $m->body,
                    'is_system' => $m->sender_name === 'System',
                    'is_mine' => $m->player_key !== null && $m->player_key === $myPlayerKey,
                    'is_pinned' => (bool) ($m->is_pinned ?? false),
                    'reactions' => $reactions,
                    'time' => $m->created_at?->timezone('Africa/Accra')->format('H:i') ?? '',
                ];
            })
            ->all();

        $firstJoinedKey = $players[0]['player_key'] ?? null;
        $isHost = ($room->host_user_id !== null && $myPlayerKey === 'u_'.$room->host_user_id)
            || ($room->host_user_id === null && $firstJoinedKey === $myPlayerKey);
        $myRecord = collect($players)->firstWhere('player_key', $myPlayerKey);
        $isModerator = (bool) ($myRecord['is_moderator'] ?? false);

        return [
            'room' => [
                'id' => $room->id,
                'code' => $room->code,
                'title' => $room->title,
                'category' => $room->category,
                'level' => $room->level ?? 'ALL',
                'game_mode' => $room->game_mode ?? 'live',
                'seconds_per_question' => (int) ($room->seconds_per_question ?? 20),
                'configured_question_count' => (int) ($room->question_count ?? 8),
                'current_question_index' => (int) ($room->current_question_index ?? 0),
                'current_turn_player_key' => $room->current_turn_player_key,
                'round_number' => (int) ($room->round_number ?? 1),
                'host_name' => $room->host_name,
                'status' => $room->status,
                'is_host' => $isHost,
                'is_moderator' => $isModerator,
                'is_manager' => $isHost || $isModerator,
                'can_delete' => $isHost || (auth()->user()?->isExecutiveOfficer() ?? false),
                'question_count' => is_array($room->questions_json) ? count($room->questions_json) : 0,
                'questions' => $room->status === 'waiting' ? [] : ($room->questions_json ?? []),
            ],
            'players' => $players,
            'messages' => $messages,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeLobbyRoom(FaithGameRoom $room, string $myPlayerKey, bool $isExecutive): array
    {
        $isHost = $room->host_user_id !== null && $myPlayerKey === 'u_'.$room->host_user_id;
        if ($room->host_user_id === null) {
            $firstJoinedKey = FaithGameRoomPlayer::query()
                ->where('room_id', $room->id)
                ->where('invite_status', 'joined')
                ->orderBy('id')
                ->value('player_key');
            $isHost = $firstJoinedKey === $myPlayerKey;
        }

        $isMod = FaithGameRoomPlayer::query()
            ->where('room_id', $room->id)
            ->where('player_key', $myPlayerKey)
            ->where('invite_status', 'joined')
            ->where('is_moderator', true)
            ->exists();

        return [
            'id' => $room->id,
            'code' => $room->code,
            'title' => $room->title,
            'category' => $room->category,
            'level' => $room->level ?? 'ALL',
            'game_mode' => $room->game_mode ?? 'live',
            'seconds_per_question' => (int) ($room->seconds_per_question ?? 20),
            'question_count' => (int) ($room->question_count ?? 8),
            'round_number' => (int) ($room->round_number ?? 1),
            'host_name' => $room->host_name,
            'status' => $room->status,
            'players_count' => (int) ($room->players_count ?? 1),
            'created_ago' => $room->created_at?->diffForHumans(short: true) ?? 'now',
            'can_edit' => $isHost || $isMod || $isExecutive,
            'can_delete' => $isHost || $isExecutive,
        ];
    }

    private function notifyMentionedPlayers(FaithGameRoom $room, string $body, string $senderKey, string $senderName): void
    {
        if (! str_contains($body, '@')) {
            return;
        }

        try {
            $joined = FaithGameRoomPlayer::query()
                ->where('room_id', $room->id)
                ->where('invite_status', 'joined')
                ->whereNotNull('user_id')
                ->get();

            $lowerBody = mb_strtolower($body);
            foreach ($joined as $p) {
                if ($p->player_key === $senderKey || ! $p->user_id) {
                    continue;
                }
                $full = mb_strtolower(trim((string) $p->player_name));
                $first = mb_strtolower(explode(' ', trim((string) $p->player_name))[0] ?? '');
                $handle = '@'.preg_replace('/\s+/', '', $full);
                $matched = ($full !== '' && str_contains($lowerBody, '@'.$full))
                    || ($first !== '' && str_contains($lowerBody, '@'.$first))
                    || ($handle !== '@' && str_contains($lowerBody, $handle));

                if (! $matched) {
                    continue;
                }

                $target = User::query()->find((int) $p->user_id);
                if (! $target) {
                    continue;
                }

                $target->notify(new PortalAlertNotification(
                    title: "{$senderName} mentioned you in {$room->title}",
                    message: Str::limit($body, 120),
                    category: 'games',
                    templateCode: 'game_mention',
                    extra: [
                        'type' => 'game_mention',
                        'room_id' => $room->id,
                        'room_code' => $room->code,
                        'action_url' => route('games.index', ['room' => $room->code]),
                    ],
                ));
            }
        } catch (\Throwable) {
            // Safe fallback
        }
    }

    private function markRoomNotificationsRead(User $user, int $roomId): void
    {
        try {
            $user->unreadNotifications()
                ->where('data->room_id', $roomId)
                ->update(['read_at' => now()]);
        } catch (\Throwable) {
            // Safe fallback
        }
    }

    private function notifyTurnPlayer(?FaithGameRoom $room, ?string $playerKey, int $questionNumber): void
    {
        if (! $room || ! $playerKey || ! str_starts_with($playerKey, 'u_')) {
            return;
        }

        $userId = (int) substr($playerKey, 2);
        if ($userId <= 0) {
            return;
        }

        $target = User::query()->find($userId);
        if (! $target) {
            return;
        }

        try {
            $alreadyNotified = $target->unreadNotifications()
                ->where('data->type', 'game_turn')
                ->where('data->room_id', $room->id)
                ->where('data->question_number', $questionNumber)
                ->exists();

            if ($alreadyNotified) {
                return;
            }

            $target->notify(new PortalAlertNotification(
                title: "Your Turn in {$room->title}!",
                message: "It is your turn to answer Question #{$questionNumber} in room {$room->code}.",
                category: 'games',
                templateCode: 'game_turn',
                extra: [
                    'type' => 'game_turn',
                    'room_id' => $room->id,
                    'room_code' => $room->code,
                    'question_number' => $questionNumber,
                    'action_url' => route('games.index', ['room' => $room->code]),
                ],
            ));
        } catch (\Throwable) {
            // Safe fallback
        }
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
