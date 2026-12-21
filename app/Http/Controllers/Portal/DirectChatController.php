<?php

declare(strict_types=1);

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\DirectConversation;
use App\Models\DirectMessage;
use App\Models\User;
use App\Support\Security\PycRole;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

class DirectChatController extends Controller
{
    /**
     * @var list<string>
     */
    public const ALLOWED_REACTIONS = ['❤️', '🙏', '👍', '😂', '✝️'];

    public function index(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();
        $tablesReady = Schema::hasTable('direct_conversations') && Schema::hasTable('direct_messages');

        $conversations = collect();
        $activeConversation = null;
        $messages = collect();
        $hasOlderMessages = false;
        $priests = collect();
        $members = collect();
        $onlineUsersCount = 0;

        if ($tablesReady) {
            $conversations = DirectConversation::query()
                ->with(['userOne.roles', 'userTwo.roles', 'latestMessage'])
                ->where(function ($q) use ($user): void {
                    $q->where('user_one_id', $user->id)->orWhere('user_two_id', $user->id);
                })
                ->orderByRaw('COALESCE(last_message_at, created_at) DESC')
                ->get();

            $unreadByConv = DirectMessage::query()
                ->whereIn('conversation_id', $conversations->pluck('id')->all())
                ->where('sender_id', '!=', $user->id)
                ->whereNull('read_at')
                ->whereNull('deleted_at')
                ->selectRaw('conversation_id, COUNT(*) as total')
                ->groupBy('conversation_id')
                ->pluck('total', 'conversation_id');

            foreach ($conversations as $conv) {
                $conv->setAttribute('unread_count', (int) ($unreadByConv[$conv->id] ?? 0));
            }

            $requestedId = (int) $request->query('conversation', 0);
            if ($requestedId > 0) {
                $activeConversation = $conversations->firstWhere('id', $requestedId);
            } elseif ($conversations->isNotEmpty() && ! $request->boolean('new')) {
                $activeConversation = $conversations->first();
            }

            if ($activeConversation instanceof DirectConversation) {
                DirectMessage::query()
                    ->where('conversation_id', $activeConversation->id)
                    ->where('sender_id', '!=', $user->id)
                    ->whereNull('read_at')
                    ->update(['read_at' => now()]);

                $activeConversation->setAttribute('unread_count', 0);

                $totalCount = $activeConversation->messages()->count();
                $hasOlderMessages = $totalCount > 80;

                $messages = $activeConversation->messages()
                    ->with(['sender:id,name', 'replyTo.sender:id,name'])
                    ->orderByDesc('id')
                    ->limit(80)
                    ->get()
                    ->reverse()
                    ->values();
            }

            $priests = User::role(PycRole::Priest->value)
                ->where('status', 'active')
                ->where('id', '!=', $user->id)
                ->orderByRaw('CASE WHEN last_seen_at >= ? THEN 0 ELSE 1 END', [now()->subMinutes(2)])
                ->orderBy('name')
                ->get(['id', 'name', 'email', 'last_seen_at']);

            $priestIds = $priests->pluck('id')->all();
            $executiveRoles = PycRole::executiveRoleNames();

            $conversations = $conversations
                ->filter(static fn (DirectConversation $conv): bool => ! ($conv->otherParticipant($user)?->isExecutiveOfficer() ?? false))
                ->values();

            if ($activeConversation instanceof DirectConversation && ($activeConversation->otherParticipant($user)?->isExecutiveOfficer() ?? false)) {
                $activeConversation = null;
                $messages = collect();
                $hasOlderMessages = false;
            }

            $members = User::query()
                ->with('roles:id,name')
                ->where('status', 'active')
                ->where('id', '!=', $user->id)
                ->when($priestIds !== [], fn ($q) => $q->whereNotIn('id', $priestIds))
                ->whereDoesntHave('roles', static fn ($q) => $q->whereIn('name', $executiveRoles))
                ->orderByRaw('CASE WHEN last_seen_at >= ? THEN 0 ELSE 1 END', [now()->subMinutes(2)])
                ->orderBy('name')
                ->limit(150)
                ->get(['id', 'name', 'email', 'last_seen_at']);

            if (Schema::hasColumn('users', 'last_seen_at')) {
                $onlineUsersCount = User::query()
                    ->where('status', 'active')
                    ->where('id', '!=', $user->id)
                    ->where('last_seen_at', '>=', now()->subMinutes(2))
                    ->whereDoesntHave('roles', static fn ($q) => $q->whereIn('name', $executiveRoles))
                    ->count();
            }
        }

        $isPriestConversation = $activeConversation !== null && $this->isPriestConversation($activeConversation);
        $allowedReactions = $isPriestConversation
            ? ['🙏', '✝️', '👍', '❤️']
            : self::ALLOWED_REACTIONS;
        $accraHour = now('Africa/Accra')->hour;

        return view('portal.chat', [
            'user' => $user,
            'tablesReady' => $tablesReady,
            'conversations' => $conversations,
            'activeConversation' => $activeConversation,
            'isPriestConversation' => $isPriestConversation,
            'isPastoralQuietHours' => ($accraHour < 6 || $accraHour >= 21),
            'messages' => $messages,
            'hasOlderMessages' => $hasOlderMessages,
            'priests' => $priests,
            'members' => $members,
            'onlineUsersCount' => $onlineUsersCount,
            'allowedReactions' => $allowedReactions,
            'mobileShowThread' => $request->query('conversation') !== null && $activeConversation !== null,
        ]);
    }

    public function start(Request $request): RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();

        $validated = $request->validate([
            'recipient_id' => ['required', 'integer', 'exists:users,id'],
        ]);

        $recipientId = (int) $validated['recipient_id'];
        if ($recipientId === (int) $user->id) {
            return back()->withErrors(['chat' => 'You cannot start a direct chat with yourself.']);
        }

        $recipient = User::query()
            ->where('id', $recipientId)
            ->where('status', 'active')
            ->firstOrFail();

        if ($recipient->isExecutiveOfficer()) {
            return back()->withErrors(['chat' => 'Executive officer accounts are not available in chat.']);
        }

        $conversation = DirectConversation::findOrCreateBetween((int) $user->id, (int) $recipient->id);

        return redirect()->route('chat.index', ['conversation' => $conversation->id]);
    }

    public function presence(Request $request): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();

        if (Schema::hasColumn('users', 'last_seen_at')) {
            DB::table('users')
                ->where('id', $user->id)
                ->update(['last_seen_at' => now()]);

            $executiveRoles = PycRole::executiveRoleNames();
            $onlineIds = User::query()
                ->where('status', 'active')
                ->where('id', '!=', $user->id)
                ->where('last_seen_at', '>=', now()->subMinutes(2))
                ->whereDoesntHave('roles', static fn ($q) => $q->whereIn('name', $executiveRoles))
                ->pluck('id')
                ->map(static fn ($id): int => (int) $id)
                ->all();
        } else {
            $onlineIds = [];
        }

        return response()->json([
            'online_ids' => $onlineIds,
            'online_count' => count($onlineIds),
        ]);
    }

    public function messages(Request $request, DirectConversation $conversation): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($conversation->involves($user), 403);

        $afterId = max(0, (int) $request->query('after_id', 0));
        $beforeId = max(0, (int) $request->query('before_id', 0));

        DirectMessage::query()
            ->where('conversation_id', $conversation->id)
            ->where('sender_id', '!=', $user->id)
            ->whereNull('read_at')
            ->update(['read_at' => now()]);

        $hasMore = false;

        if ($beforeId > 0) {
            $batch = $conversation->messages()
                ->with(['sender:id,name', 'replyTo.sender:id,name'])
                ->where('id', '<', $beforeId)
                ->orderByDesc('id')
                ->limit(41)
                ->get();

            $hasMore = $batch->count() > 40;
            $items = $batch->take(40)
                ->reverse()
                ->values()
                ->map(fn (DirectMessage $msg): array => $this->serializeMessage($msg, $user))
                ->all();
        } else {
            $items = $conversation->messages()
                ->with(['sender:id,name', 'replyTo.sender:id,name'])
                ->when($afterId > 0, fn ($q) => $q->where('id', '>', $afterId))
                ->orderBy('id')
                ->limit(100)
                ->get()
                ->map(fn (DirectMessage $msg): array => $this->serializeMessage($msg, $user))
                ->values()
                ->all();
        }

        $other = $conversation->otherParticipant($user);
        $readIds = $conversation->messages()
            ->where('sender_id', $user->id)
            ->whereNotNull('read_at')
            ->orderByDesc('id')
            ->limit(100)
            ->pluck('id')
            ->map(static fn ($id): int => (int) $id)
            ->all();

        return response()->json([
            'messages' => $items,
            'has_more' => $hasMore,
            'read_ids' => $readIds,
            'other_online' => $other?->isOnline() ?? false,
            'other_presence' => $other?->presenceLabel() ?? 'Offline',
        ]);
    }

    public function send(Request $request, DirectConversation $conversation): JsonResponse|RedirectResponse
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($conversation->involves($user), 403);

        $validated = $request->validate([
            'body' => ['nullable', 'string', 'max:2000'],
            'audio' => ['nullable', 'file', 'max:10240', 'mimetypes:audio/webm,audio/ogg,audio/mpeg,audio/mp3,audio/wav,audio/x-wav,audio/mp4,audio/aac,video/webm'],
            'audio_duration_seconds' => ['nullable', 'integer', 'min:0', 'max:600'],
            'attachment' => ['nullable', 'file', 'max:10240', 'mimes:jpg,jpeg,png,webp,gif,pdf,doc,docx'],
            'reply_to_id' => ['nullable', 'integer'],
        ]);

        $cleanBody = trim(strip_tags((string) ($validated['body'] ?? '')));
        $audioFile = $request->file('audio');
        $attachmentFile = $request->file('attachment');

        if ($cleanBody === '' && $audioFile === null && $attachmentFile === null) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'Please enter a message, record a voice note, or attach a file.'], 422);
            }

            return back()->withErrors(['body' => 'Please enter a message, record a voice note, or attach a file.']);
        }

        $replyToId = null;
        if (! empty($validated['reply_to_id'])) {
            $replyExists = DirectMessage::query()
                ->where('id', (int) $validated['reply_to_id'])
                ->where('conversation_id', $conversation->id)
                ->exists();
            if ($replyExists) {
                $replyToId = (int) $validated['reply_to_id'];
            }
        }

        $messageType = 'text';
        $audioPath = null;
        $audioDuration = null;
        $attachmentPath = null;
        $attachmentName = null;

        if ($audioFile !== null) {
            $messageType = 'voice';
            $audioPath = $audioFile->store("direct-chat/{$conversation->id}/voice", 'local');
            $audioDuration = isset($validated['audio_duration_seconds']) ? (int) $validated['audio_duration_seconds'] : null;
        } elseif ($attachmentFile !== null) {
            $messageType = 'attachment';
            $attachmentPath = $attachmentFile->store("direct-chat/{$conversation->id}/files", 'local');
            $attachmentName = substr((string) $attachmentFile->getClientOriginalName(), 0, 180);
        }

        $message = DirectMessage::query()->create([
            'conversation_id' => $conversation->id,
            'sender_id' => $user->id,
            'message_type' => $messageType,
            'body' => $cleanBody,
            'audio_path' => $audioPath,
            'audio_duration_seconds' => $audioDuration,
            'attachment_path' => $attachmentPath,
            'attachment_name' => $attachmentName,
            'reply_to_id' => $replyToId,
        ]);

        $conversation->update([
            'last_message_at' => now(),
        ]);

        $message->load(['sender:id,name', 'replyTo.sender:id,name']);

        if ($request->expectsJson()) {
            return response()->json([
                'message' => $this->serializeMessage($message, $user),
            ]);
        }

        return redirect()->route('chat.index', ['conversation' => $conversation->id]);
    }

    public function media(Request $request, DirectMessage $message): StreamedResponse
    {
        /** @var User $user */
        $user = $request->user();
        $conversation = $message->conversation;
        abort_unless($conversation !== null && $conversation->involves($user), 403);
        abort_if($message->deleted_at !== null, 404);

        $path = $message->audio_path ?: $message->attachment_path;
        abort_if(! $path || ! Storage::disk('local')->exists($path), 404);

        return Storage::disk('local')->response($path, $message->attachment_name ?: basename($path));
    }

    public function react(Request $request, DirectConversation $conversation, DirectMessage $message): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($conversation->involves($user) && (int) $message->conversation_id === (int) $conversation->id, 403);
        abort_if($message->deleted_at !== null, 404);

        $allowed = $this->isPriestConversation($conversation)
            ? ['🙏', '✝️', '👍', '❤️']
            : self::ALLOWED_REACTIONS;

        $validated = $request->validate([
            'emoji' => ['required', 'string', 'in:'.implode(',', $allowed)],
        ]);

        $emoji = (string) $validated['emoji'];
        $reactions = is_array($message->reactions) ? $message->reactions : [];
        $users = array_map('intval', is_array($reactions[$emoji] ?? null) ? $reactions[$emoji] : []);

        if (in_array((int) $user->id, $users, true)) {
            $users = array_values(array_filter($users, static fn (int $id): bool => $id !== (int) $user->id));
        } else {
            $users[] = (int) $user->id;
        }

        if ($users === []) {
            unset($reactions[$emoji]);
        } else {
            $reactions[$emoji] = $users;
        }

        $message->update(['reactions' => $reactions === [] ? null : $reactions]);

        return response()->json([
            'reactions' => $this->formatReactions($message->reactions, $user),
        ]);
    }

    public function destroyMessage(Request $request, DirectConversation $conversation, DirectMessage $message): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless(
            $conversation->involves($user)
                && (int) $message->conversation_id === (int) $conversation->id
                && (int) $message->sender_id === (int) $user->id,
            403
        );

        if ($this->isPriestConversation($conversation)) {
            return response()->json([
                'message' => 'Messages in Priest / Pastoral conversations are preserved for safeguarding and cannot be deleted.',
            ], 422);
        }

        foreach ([$message->audio_path, $message->attachment_path] as $path) {
            if ($path && Storage::disk('local')->exists($path)) {
                Storage::disk('local')->delete($path);
            }
        }

        $message->update([
            'body' => '',
            'audio_path' => null,
            'attachment_path' => null,
            'attachment_name' => null,
            'deleted_at' => now(),
        ]);

        return response()->json([
            'deleted' => true,
            'id' => (int) $message->id,
        ]);
    }

    /**
     * @return array<string, mixed>
     */
    private function serializeMessage(DirectMessage $msg, User $viewer): array
    {
        $isDeleted = $msg->deleted_at !== null;
        $reply = $msg->replyTo;

        return [
            'id' => (int) $msg->id,
            'sender_id' => (int) $msg->sender_id,
            'sender_name' => (string) ($msg->sender?->name ?? 'Member'),
            'is_mine' => (int) $msg->sender_id === (int) $viewer->id,
            'message_type' => (string) ($msg->message_type ?? 'text'),
            'body' => $isDeleted ? '' : (string) $msg->body,
            'deleted' => $isDeleted,
            'has_audio' => ! $isDeleted && ! empty($msg->audio_path),
            'audio_duration' => $msg->audio_duration_seconds,
            'has_attachment' => ! $isDeleted && ! empty($msg->attachment_path),
            'attachment_name' => $msg->attachment_name,
            'is_image' => ! $isDeleted && $msg->isImageAttachment(),
            'media_url' => (! $isDeleted && ($msg->audio_path || $msg->attachment_path))
                ? route('chat.media', $msg)
                : null,
            'reply_to' => $reply ? [
                'id' => (int) $reply->id,
                'sender_name' => (string) ($reply->sender?->name ?? 'Member'),
                'snippet' => $reply->deleted_at !== null
                    ? 'Message deleted'
                    : ($reply->audio_path ? 'Voice Note' : ($reply->attachment_name ?: mb_strimwidth((string) $reply->body, 0, 70, '...'))),
            ] : null,
            'reactions' => $this->formatReactions($msg->reactions, $viewer),
            'is_read' => $msg->read_at !== null,
            'date_label' => $msg->created_at?->format('M j, Y') ?? '',
            'time' => $msg->created_at?->format('g:i A') ?? '',
        ];
    }

    /**
     * @param  array<string, mixed>|null  $reactions
     * @return list<array{emoji: string, count: int, reacted: bool}>
     */
    private function formatReactions(?array $reactions, User $viewer): array
    {
        if (! is_array($reactions) || $reactions === []) {
            return [];
        }

        $out = [];
        foreach ($reactions as $emoji => $ids) {
            if (! is_array($ids) || $ids === []) {
                continue;
            }
            $intIds = array_map('intval', $ids);
            $out[] = [
                'emoji' => (string) $emoji,
                'count' => count($intIds),
                'reacted' => in_array((int) $viewer->id, $intIds, true),
            ];
        }

        return $out;
    }

    public function reportConversation(Request $request, DirectConversation $conversation): JsonResponse
    {
        /** @var User $user */
        $user = $request->user();
        abort_unless($conversation->involves($user), 403);

        $validated = $request->validate([
            'reason' => ['required', 'string', 'min:5', 'max:1000'],
        ]);

        $other = $conversation->otherParticipant($user);
        $label = $other ? "{$other->name} (ID #{$other->id})" : "Conversation #{$conversation->id}";

        if (Schema::hasTable('member_feedback')) {
            \App\Models\MemberFeedback::query()->create([
                'user_id' => $user->id,
                'rating' => 1,
                'category' => 'concern',
                'subject' => "Chat Safeguarding Report — {$label}",
                'comment' => trim(strip_tags((string) $validated['reason'])),
                'concern_flag' => true,
                'admin_status' => 'new',
            ]);
        }

        return response()->json([
            'ok' => true,
            'message' => 'Your safeguarding report has been sent confidentially to the CYC Admin team.',
        ]);
    }

    private function isPriestConversation(DirectConversation $conversation): bool
    {
        $conversation->loadMissing(['userOne.roles', 'userTwo.roles']);

        return (bool) ($conversation->userOne?->isPriest() || $conversation->userTwo?->isPriest());
    }
}
