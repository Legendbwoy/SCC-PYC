@component('layouts.app', [
    'title' => 'Priest & Youth Chat',
    'heading' => 'Priest & Youth Chat',
    'subheading' => '',
    'fullScreenApp' => true,
])
    @if(! $tablesReady)
        <div class="pyc-card p-6 text-xs text-amber-800 bg-amber-50/80 border-amber-200">
            Chat database tables are not migrated yet. Run <code>php artisan migrate</code> to activate this feature.
        </div>
    @else
        <div id="pycChatAppShell" class="bg-white overflow-hidden grid grid-cols-1 lg:grid-cols-12 h-[calc(100dvh-9.25rem)] lg:h-[calc(100dvh-6rem)] rounded-2xl shadow-lg border border-slate-200/80">
            <!-- Left Pane: Conversations + Priests + Members Directory -->
            <div class="lg:col-span-4 border-b lg:border-b-0 lg:border-r border-slate-200/80 flex flex-col bg-white min-h-0 {{ $mobileShowThread ? 'hidden lg:flex' : 'flex' }}">
                <div class="p-3 border-b border-slate-200/70 space-y-2.5 shrink-0">
                    <div class="flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2">
                            <span class="text-xs font-extrabold text-[#0B2545]">Messages</span>
                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-emerald-50 border border-emerald-200 text-[10px] font-extrabold text-emerald-700">
                                <span class="h-1.5 w-1.5 rounded-full bg-emerald-500 animate-pulse"></span>
                                <span id="pycChatOnlineCount">{{ $onlineUsersCount }}</span> online
                            </span>
                        </div>
                        <div class="flex items-center gap-1.5 text-[11px] font-bold">
                            <a href="{{ route('prayer-wall.index') }}" class="px-2 py-1 rounded-lg bg-slate-100 text-[#0F2D59] hover:bg-slate-200/70" title="Prayer Wall">Prayers</a>
                            <a href="{{ route('dashboard') }}" class="px-2 py-1 rounded-lg bg-slate-100 text-[#0F2D59] hover:bg-slate-200/70" title="Portal Home">Home</a>
                        </div>
                    </div>
                    <div class="grid grid-cols-3 gap-1 rounded-xl bg-slate-100/90 p-1 text-[11px] font-extrabold">
                        <button type="button" data-chat-tab="threads" onclick="pycSwitchChatTab('threads')"
                                class="pyc-chat-tab px-2 py-1.5 rounded-lg bg-[#0F2D59] text-[#F5C542] cursor-pointer">
                            Chats ({{ $conversations->count() }})
                        </button>
                        <button type="button" data-chat-tab="priests" onclick="pycSwitchChatTab('priests')"
                                class="pyc-chat-tab px-2 py-1.5 rounded-lg text-slate-600 hover:text-[#0B2545] cursor-pointer">
                            Priests ({{ $priests->count() }})
                        </button>
                        <button type="button" data-chat-tab="members" onclick="pycSwitchChatTab('members')"
                                class="pyc-chat-tab px-2 py-1.5 rounded-lg text-slate-600 hover:text-[#0B2545] cursor-pointer">
                            Members
                        </button>
                    </div>
                    <input type="search" id="pycChatDirectorySearch" oninput="pycFilterChatLists()"
                           placeholder="Search priest or member..."
                           class="pyc-input py-1.5 text-xs">
                </div>

                <!-- Tab 1: Active Conversations -->
                <div id="pycChatPanel-threads" class="pyc-chat-panel flex-1 overflow-y-auto divide-y divide-slate-100">
                    @forelse($conversations as $conv)
                        @php
                            $other = $conv->otherParticipant($user);
                            $isSelected = $activeConversation && (int) $activeConversation->id === (int) $conv->id;
                            $unread = (int) ($conv->unread_count ?? 0);
                            $otherIsPriest = $other && $other->isPriest();
                            $otherOnline = $other && $other->isOnline();
                            $latest = $conv->latestMessage;
                            $preview = $latest
                                ? ($latest->deleted_at ? 'Message deleted' : ($latest->audio_path ? '🎙️ Voice Note' : ($latest->attachment_name ? '📎 '.$latest->attachment_name : $latest->body)))
                                : 'Tap to send a message';
                        @endphp
                        @if($other)
                            <a href="{{ route('chat.index', ['conversation' => $conv->id]) }}"
                               data-chat-item="{{ strtolower($other->name) }}"
                               class="flex items-center justify-between gap-3 px-4 py-3 transition {{ $isSelected ? 'bg-[#0F2D59]/10 border-l-4 border-l-[#0F2D59]' : 'hover:bg-slate-50/90' }}">
                                <div class="min-w-0 flex-1">
                                    <div class="flex items-center gap-1.5">
                                        <span data-presence-dot="{{ $other->id }}"
                                              title="{{ $other->presenceLabel() }}"
                                              class="h-2 w-2 rounded-full shrink-0 {{ $otherOnline ? 'bg-emerald-500' : 'bg-slate-300' }}"></span>
                                        <p class="text-xs font-extrabold text-[#0B2545] truncate">{{ $other->name }}</p>
                                        @if($otherIsPriest)
                                            <span class="px-1.5 py-0.5 rounded-md bg-amber-100 text-amber-900 text-[9px] font-extrabold uppercase shrink-0">Priest</span>
                                        @endif
                                    </div>
                                    <p class="text-[11px] text-slate-500 truncate mt-0.5 pl-3.5">{{ $preview }}</p>
                                </div>
                                <div class="flex flex-col items-end gap-1 shrink-0">
                                    <span class="text-[10px] text-slate-400">
                                        {{ $conv->last_message_at?->diffForHumans(null, true) }}
                                    </span>
                                    @if($unread > 0)
                                        <span class="px-1.5 py-0.5 rounded-full bg-[#0F2D59] text-[#F5C542] text-[10px] font-extrabold leading-none">
                                            {{ $unread }}
                                        </span>
                                    @endif
                                </div>
                            </a>
                        @endif
                    @empty
                        <div class="p-6 text-center space-y-2">
                            <p class="text-xs text-slate-500">No conversations yet.</p>
                            <button type="button" onclick="pycSwitchChatTab('priests')"
                                    class="px-3 py-1.5 rounded-xl bg-[#0F2D59] text-[#F5C542] text-xs font-extrabold cursor-pointer">
                                Select a Priest to Chat
                            </button>
                        </div>
                    @endforelse
                </div>

                <!-- Tab 2: Priests Directory -->
                <div id="pycChatPanel-priests" class="pyc-chat-panel hidden flex-1 overflow-y-auto divide-y divide-slate-100">
                    @forelse($priests as $priest)
                        <form method="POST" action="{{ route('chat.start') }}" data-chat-item="{{ strtolower($priest->name) }}"
                              class="flex items-center justify-between gap-3 px-4 py-3 hover:bg-amber-50/40">
                            @csrf
                            <input type="hidden" name="recipient_id" value="{{ $priest->id }}">
                            <div class="min-w-0">
                                <div class="flex items-center gap-1.5">
                                    <span data-presence-dot="{{ $priest->id }}"
                                          class="h-2 w-2 rounded-full shrink-0 {{ $priest->isOnline() ? 'bg-emerald-500' : 'bg-slate-300' }}"></span>
                                    <p class="text-xs font-extrabold text-[#0B2545] truncate">{{ $priest->name }}</p>
                                    <span class="px-1.5 py-0.5 rounded-md bg-amber-100 text-amber-900 text-[9px] font-extrabold uppercase">Priest</span>
                                </div>
                                <p class="text-[11px] text-slate-500 truncate pl-3.5">{{ $priest->presenceLabel() }}</p>
                            </div>
                            <button type="submit"
                                    class="px-3 py-1.5 rounded-xl bg-[#0F2D59] text-[#F5C542] hover:bg-[#1E549F] text-[11px] font-extrabold shrink-0 cursor-pointer">
                                Chat
                            </button>
                        </form>
                    @empty
                        <div class="p-6 text-center text-xs text-slate-400">
                            No Priest accounts have been provisioned yet. Ask an Admin to assign the Priest role.
                        </div>
                    @endforelse
                </div>

                <!-- Tab 3: Members Directory -->
                <div id="pycChatPanel-members" class="pyc-chat-panel hidden flex-1 overflow-y-auto divide-y divide-slate-100">
                    @forelse($members as $memberUser)
                        <form method="POST" action="{{ route('chat.start') }}" data-chat-item="{{ strtolower($memberUser->name) }}"
                              class="flex items-center justify-between gap-3 px-4 py-3 hover:bg-slate-50">
                            @csrf
                            <input type="hidden" name="recipient_id" value="{{ $memberUser->id }}">
                            <div class="min-w-0">
                                <div class="flex items-center gap-1.5">
                                    <span data-presence-dot="{{ $memberUser->id }}"
                                          class="h-2 w-2 rounded-full shrink-0 {{ $memberUser->isOnline() ? 'bg-emerald-500' : 'bg-slate-300' }}"></span>
                                    <p class="text-xs font-extrabold text-[#0B2545] truncate">{{ $memberUser->name }}</p>
                                </div>
                                <p class="text-[11px] text-slate-500 truncate pl-3.5">
                                    {{ $memberUser->primaryRoleName() }} &bull; {{ $memberUser->presenceLabel() }}
                                </p>
                            </div>
                            <button type="submit"
                                    class="px-3 py-1.5 rounded-xl border border-slate-200 bg-white text-[#0F2D59] hover:bg-slate-50 text-[11px] font-extrabold shrink-0 cursor-pointer">
                                Message
                            </button>
                        </form>
                    @empty
                        <div class="p-6 text-center text-xs text-slate-400">No other active members found.</div>
                    @endforelse
                </div>
            </div>

            <!-- Right Pane: Active Thread -->
            <div class="lg:col-span-8 flex flex-col bg-slate-50/70 min-h-0 {{ $mobileShowThread ? 'fixed inset-x-0 top-[3.75rem] bottom-[4.75rem] z-30 lg:static lg:inset-auto flex bg-white' : 'hidden lg:flex' }}">
                @if($activeConversation)
                    @php
                        $activeOther = $activeConversation->otherParticipant($user);
                        $activeOtherIsPriest = $activeOther && $activeOther->isPriest();
                        $activeOtherOnline = $activeOther && $activeOther->isOnline();
                        $otherInitials = collect(preg_split('/\s+/', trim((string) ($activeOther?->name ?? 'C'))) ?: ['C'])
                            ->take(2)
                            ->map(static fn ($w): string => strtoupper(substr($w, 0, 1)))
                            ->implode('');
                    @endphp
                    <!-- Thread Header -->
                    <div class="px-3 sm:px-4 py-2.5 border-b border-slate-200/80 bg-white/90 backdrop-blur-md shrink-0 space-y-2">
                        <div class="flex items-center justify-between gap-2">
                            <div class="flex items-center gap-2.5 min-w-0">
                                <a href="{{ route('chat.index', ['new' => 1]) }}"
                                   class="lg:hidden p-1.5 rounded-xl border border-slate-200 bg-slate-50 text-slate-700 hover:bg-slate-100 shrink-0"
                                   aria-label="Back to Chats">
                                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2.2"><path stroke-linecap="round" stroke-linejoin="round" d="M15.75 19.5 8.25 12l7.5-7.5"/></svg>
                                </a>
                                <div class="relative h-9 w-9 rounded-full bg-gradient-to-br from-[#0F2D59] to-[#1E549F] text-white text-xs font-extrabold flex items-center justify-center shrink-0">
                                    {{ $otherInitials }}
                                    <span id="pycActiveOtherDot"
                                          class="absolute -bottom-0.5 -right-0.5 h-3 w-3 rounded-full ring-2 ring-white {{ $activeOtherOnline ? 'bg-emerald-500' : 'bg-slate-300' }}"></span>
                                </div>
                                <div class="min-w-0">
                                    <div class="flex items-center gap-1.5">
                                        <h3 class="text-xs sm:text-sm font-extrabold text-[#0B2545] truncate">{{ $activeOther?->name ?? 'Conversation' }}</h3>
                                        @if($activeOtherIsPriest)
                                            <span class="px-1.5 py-0.5 rounded-md bg-amber-100 text-amber-900 text-[9px] font-extrabold uppercase shrink-0">Priest</span>
                                        @endif
                                    </div>
                                    <p id="pycActiveOtherPresence" class="text-[10px] sm:text-[11px] font-semibold {{ $activeOtherOnline ? 'text-emerald-600' : 'text-slate-500' }}">
                                        {{ $activeOther?->presenceLabel() ?? 'Offline' }}
                                    </p>
                                </div>
                            </div>

                            <div class="flex items-center gap-1 shrink-0">
                                <button type="button" onclick="pycReportActiveChat()"
                                        title="Report / Flag Concern to Admin"
                                        class="p-2 rounded-xl border border-rose-200/80 bg-rose-50/70 text-rose-700 hover:bg-rose-100 cursor-pointer">
                                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3 3v1.5M3 21v-6m0 0 2.77-.693a9 9 0 0 1 6.208.682l.108.054a9 9 0 0 0 6.086.71l3.114-.732a48.524 48.524 0 0 1-.005-10.499l-3.11.732a9 9 0 0 1-6.085-.711l-.108-.054a9 9 0 0 0-6.208-.682L3 4.5M3 15V4.5"/></svg>
                                </button>
                                <button type="button" onclick="document.getElementById('pycThreadSearchWrap').classList.toggle('hidden'); document.getElementById('pycThreadSearchInput').focus();"
                                        title="Search chat history"
                                        class="p-2 rounded-xl border border-slate-200/80 bg-slate-50 text-slate-600 hover:text-[#0F2D59] hover:bg-slate-100 cursor-pointer">
                                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="m21 21-5.197-5.197m0 0A7.5 7.5 0 1 0 5.196 5.196a7.5 7.5 0 0 0 10.607 10.607Z"/></svg>
                                </button>
                                <button type="button" onclick="pycToggleChatFullscreen()"
                                        title="Toggle Fullscreen"
                                        class="p-2 rounded-xl border border-slate-200/80 bg-slate-50 text-slate-600 hover:text-[#0F2D59] hover:bg-slate-100 cursor-pointer">
                                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M3.75 3.75v4.5m0-4.5h4.5m-4.5 0L9 9M3.75 20.25v-4.5m0 4.5h4.5m-4.5 0L9 15M20.25 3.75h-4.5m4.5 0v4.5m0-4.5L15 9m5.25 11.25h-4.5m4.5 0v-4.5m0 4.5L15 15"/></svg>
                                </button>
                            </div>
                        </div>

                        <div id="pycThreadSearchWrap" class="hidden">
                            <input type="search" id="pycThreadSearchInput" oninput="pycFilterThreadMessages()"
                                   placeholder="Search chat history..."
                                   class="pyc-input py-1.5 text-xs w-full">
                        </div>

                        @if(!empty($isPriestConversation))
                            <div class="rounded-xl bg-amber-50/90 border border-amber-200/90 px-3 py-2 text-[11px] text-amber-950 flex flex-wrap items-center justify-between gap-2">
                                <span>
                                    <strong>Pastoral Guidance:</strong> Keep messages respectful &amp; formal. Records are preserved for safeguarding; Sacrament of Confession is in person only.
                                </span>
                                @if(!empty($isPastoralQuietHours))
                                    <span class="px-2 py-0.5 rounded-full bg-amber-200/80 text-amber-950 text-[10px] font-extrabold">
                                        Quiet Hours (9 PM – 6 AM)
                                    </span>
                                @endif
                            </div>
                        @endif
                    </div>

                    <!-- Messages Stream -->
                    <div id="pycDirectChatFeed"
                         data-conv-id="{{ $activeConversation->id }}"
                         data-first-id="{{ (int) ($messages->first()?->id ?? 0) }}"
                         data-last-id="{{ (int) ($messages->last()?->id ?? 0) }}"
                         class="flex-1 min-h-0 overflow-y-auto p-3 sm:p-4 space-y-2.5">
                        @if($hasOlderMessages)
                            <div id="pycLoadOlderWrap" class="text-center pb-2">
                                <button type="button" id="pycLoadOlderBtn" onclick="pycLoadOlderMessages()"
                                        class="px-3.5 py-1.5 rounded-full border border-slate-200 bg-white text-[11px] font-extrabold text-[#0F2D59] hover:bg-slate-50 cursor-pointer">
                                    Load Older Messages
                                </button>
                            </div>
                        @endif

                        @php $prevDate = ''; @endphp
                        @forelse($messages as $msg)
                            @php
                                $mine = (int) $msg->sender_id === (int) $user->id;
                                $isDeleted = $msg->deleted_at !== null;
                                $dateLabel = $msg->created_at?->format('M j, Y') ?? '';
                                $reply = $msg->replyTo;
                                $msgReactions = is_array($msg->reactions) ? $msg->reactions : [];
                            @endphp
                            @if($dateLabel !== '' && $dateLabel !== $prevDate)
                                @php $prevDate = $dateLabel; @endphp
                                <div class="text-center my-2">
                                    <span class="px-3 py-0.5 rounded-full bg-slate-200/70 text-[10px] font-bold text-slate-600">{{ $dateLabel }}</span>
                                </div>
                            @endif

                            <div id="pyc-msg-{{ $msg->id }}"
                                 tabindex="0"
                                 data-msg-row
                                 data-msg-id="{{ $msg->id }}"
                                 data-msg-text="{{ strtolower($isDeleted ? '' : $msg->body.' '.$msg->attachment_name) }}"
                                 class="group flex flex-col focus:outline-none {{ $mine ? 'items-end' : 'items-start' }}">
                                <div class="max-w-[85%] sm:max-w-[72%] rounded-2xl px-3.5 py-2.5 text-xs shadow-xs {{ $mine ? 'bg-[#0F2D59] text-white rounded-br-sm' : 'bg-white border border-slate-200/80 text-slate-800 rounded-bl-sm' }}">
                                    @if($reply)
                                        <div class="mb-2 rounded-xl px-2.5 py-1.5 text-[11px] border-l-2 {{ $mine ? 'bg-white/10 border-[#F5C542] text-blue-100' : 'bg-slate-100 border-[#0F2D59] text-slate-600' }}">
                                            <p class="font-extrabold text-[10px]">{{ $reply->sender?->name ?? 'Member' }}</p>
                                            <p class="truncate">
                                                {{ $reply->deleted_at ? 'Message deleted' : ($reply->audio_path ? '🎙️ Voice Note' : ($reply->attachment_name ?: $reply->body)) }}
                                            </p>
                                        </div>
                                    @endif

                                    @if($isDeleted)
                                        <p class="italic opacity-70">Message deleted</p>
                                    @else
                                        @if($msg->audio_path)
                                            <div class="space-y-1.5">
                                                <div class="flex items-center gap-1.5 text-[10px] font-bold {{ $mine ? 'text-[#F5C542]' : 'text-[#0F2D59]' }}">
                                                    <span>&#127897; Voice Note</span>
                                                    @if($msg->audio_duration_seconds)
                                                        <span>&bull; {{ gmdate('i:s', (int) $msg->audio_duration_seconds) }}</span>
                                                    @endif
                                                </div>
                                                <audio controls preload="metadata" src="{{ route('chat.media', $msg) }}" class="h-8 max-w-full"></audio>
                                            </div>
                                        @endif

                                        @if($msg->attachment_path)
                                            @if($msg->isImageAttachment())
                                                <a href="{{ route('chat.media', $msg) }}" target="_blank" class="block mb-1.5">
                                                    <img src="{{ route('chat.media', $msg) }}" alt="{{ $msg->attachment_name }}"
                                                         class="rounded-xl max-h-56 object-cover border border-black/10">
                                                </a>
                                            @else
                                                <a href="{{ route('chat.media', $msg) }}" target="_blank"
                                                   class="inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-xl mb-1 text-[11px] font-bold {{ $mine ? 'bg-white/15 text-white' : 'bg-slate-100 text-[#0F2D59]' }}">
                                                    <span>&#128206;</span>
                                                    <span class="truncate max-w-[180px]">{{ $msg->attachment_name }}</span>
                                                </a>
                                            @endif
                                        @endif

                                        @if($msg->body !== '')
                                            <p class="whitespace-pre-wrap leading-relaxed">{{ $msg->body }}</p>
                                        @endif
                                    @endif

                                    <div class="mt-1 flex items-center justify-end gap-1.5 text-[10px] {{ $mine ? 'text-blue-200' : 'text-slate-400' }}">
                                        <span>{{ $msg->created_at?->format('g:i A') }}</span>
                                        @if($mine && ! $isDeleted)
                                            <span data-read-receipt="{{ $msg->id }}" class="font-bold {{ $msg->read_at ? 'text-[#F5C542]' : '' }}">
                                                {{ $msg->read_at ? '✓✓' : '✓' }}
                                            </span>
                                        @endif
                                    </div>
                                </div>

                                @if(! $isDeleted)
                                    <!-- Reactions + Action Bar -->
                                    <div class="mt-1 flex flex-wrap items-center gap-1 text-[11px]">
                                        <div data-reactions-for="{{ $msg->id }}" class="flex flex-wrap items-center gap-1">
                                            @foreach($msgReactions as $emoji => $ids)
                                                @if(is_array($ids) && count($ids) > 0)
                                                    @php $reacted = in_array((int) $user->id, array_map('intval', $ids), true); @endphp
                                                    <button type="button" onclick="pycReactMessage({{ $msg->id }}, @js($emoji))"
                                                            class="px-1.5 py-0.5 rounded-full text-[10px] font-bold border cursor-pointer {{ $reacted ? 'bg-[#0F2D59]/10 border-[#0F2D59]/40 text-[#0F2D59]' : 'bg-white border-slate-200 text-slate-600' }}">
                                                        {{ $emoji }} {{ count($ids) }}
                                                    </button>
                                                @endif
                                            @endforeach
                                        </div>

                                        <div class="hidden group-hover:flex group-focus-within:flex items-center gap-1 bg-white/95 border border-slate-200 rounded-full px-1.5 py-0.5 shadow-xs">
                                            @foreach($allowedReactions as $emoji)
                                                <button type="button" onclick="pycReactMessage({{ $msg->id }}, @js($emoji))"
                                                        class="px-1 py-0.5 rounded hover:bg-slate-200/70 text-[11px] cursor-pointer">{{ $emoji }}</button>
                                            @endforeach
                                            @php
                                                $replySenderName = $msg->sender?->name ?? 'Member';
                                                $replySnippetText = $msg->audio_path
                                                    ? 'Voice Note'
                                                    : ($msg->attachment_name ?: mb_strimwidth((string) $msg->body, 0, 60, '...'));
                                            @endphp
                                            <button type="button"
                                                    data-reply-id="{{ $msg->id }}"
                                                    data-reply-sender="{{ $replySenderName }}"
                                                    data-reply-snippet="{{ $replySnippetText }}"
                                                    onclick="pycSetReply(this.dataset.replyId, this.dataset.replySender, this.dataset.replySnippet)"
                                                    class="px-1.5 py-0.5 rounded text-[10px] font-bold text-slate-500 hover:bg-slate-200/70 cursor-pointer">
                                                Reply
                                            </button>
                                            @if($mine && empty($isPriestConversation))
                                                <button type="button" onclick="pycDeleteMessage({{ $msg->id }})"
                                                        class="px-1.5 py-0.5 rounded text-[10px] font-bold text-rose-600 hover:bg-rose-50 cursor-pointer">
                                                    Delete
                                                </button>
                                            @endif
                                        </div>
                                    </div>
                                @endif
                            </div>
                        @empty
                            <div id="pycChatEmptyState" class="py-12 text-center text-xs text-slate-400">
                                Start the conversation below. Send a text, voice note, or attachment.
                            </div>
                        @endforelse
                    </div>

                    <!-- Reply Banner -->
                    @if(!empty($isPriestConversation) && !$user->isPriest())
                        <div class="px-3 py-1.5 border-t border-slate-100 bg-slate-50/70 flex items-center gap-1.5 overflow-x-auto no-scrollbar text-[11px]">
                            <span class="font-bold text-slate-400 shrink-0">Topics:</span>
                            @foreach([
                                'Spiritual Direction' => 'Good day Father, I would like to request spiritual direction regarding ',
                                'Confession Appointment' => 'Good day Father, may I book an in-person Confession appointment on ',
                                'Sacraments' => 'Good day Father, I would like to inquire about Sacramental preparation for ',
                                'Prayer Request' => 'Good day Father, please remember this intention in your Masses and prayers: ',
                            ] as $topicLabel => $starterText)
                                <button type="button"
                                        onclick="const b = document.getElementById('pycChatBody'); if (b) { b.value = @js($starterText); b.focus(); }"
                                        class="pyc-tap shrink-0 px-2.5 py-1 rounded-full bg-white border border-slate-200 font-bold text-[#0F2D59] hover:bg-sky-50 cursor-pointer">
                                    {{ $topicLabel }}
                                </button>
                            @endforeach
                        </div>
                    @endif
                    <div id="pycReplyBanner" class="hidden px-4 py-2 bg-amber-50/90 border-t border-amber-200 flex items-center justify-between gap-2 text-xs">
                        <div class="min-w-0">
                            <span class="font-extrabold text-[#0F2D59]">Replying to <span id="pycReplySender"></span>:</span>
                            <span id="pycReplySnippet" class="text-slate-600 truncate"></span>
                        </div>
                        <button type="button" onclick="pycClearReply()" class="text-xs font-extrabold text-slate-500 hover:text-slate-800 cursor-pointer">&times;</button>
                    </div>

                    <!-- Voice Recording Banner -->
                    <div id="pycVoiceRecordBar" class="hidden px-4 py-2.5 bg-rose-50 border-t border-rose-200 flex items-center justify-between gap-3 text-xs">
                        <div class="flex items-center gap-2 font-extrabold text-rose-700">
                            <span class="h-2.5 w-2.5 rounded-full bg-rose-600 animate-ping"></span>
                            <span>Recording Voice Note</span>
                            <span id="pycVoiceTimer" class="font-mono">00:00</span>
                        </div>
                        <div class="flex items-center gap-2">
                            <button type="button" onclick="pycCancelVoiceNote()"
                                    class="px-3 py-1 rounded-lg border border-slate-300 bg-white text-slate-700 font-bold cursor-pointer">
                                Cancel
                            </button>
                            <button type="button" onclick="pycSendVoiceNote()"
                                    class="px-3 py-1 rounded-lg bg-[#0F2D59] text-[#F5C542] font-extrabold cursor-pointer">
                                Send Voice Note
                            </button>
                        </div>
                    </div>

                    <!-- Composer -->
                    <form id="pycDirectChatForm" method="POST" action="{{ route('chat.send', $activeConversation) }}"
                          enctype="multipart/form-data"
                          class="p-3 border-t border-slate-200/80 bg-white/85 flex items-center gap-2">
                        @csrf
                        <input type="hidden" id="pycReplyToId" name="reply_to_id" value="">
                        <input type="file" id="pycAttachmentInput" name="attachment" class="hidden"
                               accept=".jpg,.jpeg,.png,.webp,.gif,.pdf,.doc,.docx" onchange="pycSendAttachment()">

                        <button type="button" onclick="document.getElementById('pycAttachmentInput').click()"
                                title="Attach image or document"
                                class="p-2 rounded-xl border border-slate-200 bg-slate-50 text-slate-600 hover:text-[#0F2D59] hover:bg-slate-100 cursor-pointer shrink-0">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="m18.375 12.739-7.693 7.693a4.5 4.5 0 0 1-6.364-6.364l10.94-10.94A3 3 0 1 1 19.5 7.372L8.552 18.32m.009-.01-.01.01m5.699-9.941-7.81 7.81a1.5 1.5 0 0 0 2.112 2.13"/></svg>
                        </button>

                        <button type="button" id="pycVoiceMicBtn" onclick="pycStartVoiceNote()"
                                title="Record Voice Note"
                                class="p-2 rounded-xl border border-slate-200 bg-slate-50 text-slate-600 hover:text-rose-600 hover:bg-rose-50 cursor-pointer shrink-0">
                            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M12 18.75a6 6 0 0 0 6-6v-1.5m-6 7.5a6 6 0 0 1-6-6v-1.5m6 7.5v3.75m-3.75 0h7.5M12 15.75a3 3 0 0 1-3-3V4.5a3 3 0 1 1 6 0v8.25a3 3 0 0 1-3 3Z"/></svg>
                        </button>

                        <input type="text" id="pycDirectChatInput" name="body" maxlength="2000"
                               autocomplete="off"
                               placeholder="Write a message..."
                               class="pyc-input py-2 text-xs flex-1">
                        <button type="submit" id="pycDirectChatSendBtn"
                                class="btn-pyc-primary py-2 px-4 text-xs shrink-0">
                            Send
                        </button>
                    </form>
                @else
                    <div class="flex-1 flex flex-col items-center justify-center p-8 text-center space-y-3">
                        <div class="h-12 w-12 rounded-2xl bg-[#0F2D59]/10 text-[#0F2D59] flex items-center justify-center">
                            <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8"><path stroke-linecap="round" stroke-linejoin="round" d="M8.625 12a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0H8.25m4.125 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0H12m4.125 0a.375.375 0 1 1-.75 0 .375.375 0 0 1 .75 0Zm0 0h-.375M21 12c0 4.556-4.03 8.25-9 8.25a9.764 9.764 0 0 1-2.555-.337A5.972 5.972 0 0 1 5.41 20.97a5.969 5.969 0 0 1-.474-.065 4.48 4.48 0 0 0 .978-2.025c.09-.457-.133-.901-.467-1.226C3.93 16.178 3 14.189 3 12c0-4.556 4.03-8.25 9-8.25s9 3.694 9 8.25Z"/></svg>
                        </div>
                        <div class="max-w-sm space-y-1">
                            <h3 class="text-sm font-extrabold text-[#0B2545]">Select a Priest or Member</h3>
                            <p class="text-xs text-slate-500">
                                Choose a Priest from the <strong>Priests</strong> tab for pastoral guidance, or pick any youth member from the <strong>Members</strong> tab.
                            </p>
                        </div>
                    </div>
                @endif
            </div>
        </div>
    @endif

    <script>
        (function () {
            const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            const allowedReactions = {!! json_encode($allowedReactions ?? ['❤️', '🙏', '👍', '😂', '✝️']) !!};
            const isPriestChat = @json(!empty($isPriestConversation));

            window.pycReportActiveChat = async function () {
                const feed = document.getElementById('pycDirectChatFeed');
                const convId = feed?.dataset.convId;
                if (!convId) return;
                let reason = '';
                if (window.Swal) {
                    const result = await window.Swal.fire({
                        title: 'Report / Flag Conversation',
                        input: 'textarea',
                        inputLabel: 'Describe the safeguarding or conduct concern for Admin review:',
                        inputPlaceholder: 'Please explain what happened...',
                        showCancelButton: true,
                        confirmButtonText: 'Submit Report',
                        confirmButtonColor: '#B91C1C',
                    });
                    if (!result.isConfirmed) return;
                    reason = (result.value || '').trim();
                } else {
                    reason = (window.prompt('Describe the safeguarding or conduct concern for Admin review:') || '').trim();
                }
                if (reason.length < 5) return;
                try {
                    const res = await fetch('/chat/' + convId + '/report', {
                        method: 'POST',
                        headers: { 'Content-Type': 'application/json', 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
                        body: JSON.stringify({ reason: reason }),
                    });
                    const data = await res.json();
                    if (res.ok && window.Swal) {
                        window.Swal.fire({ icon: 'success', title: 'Report Logged', text: data.message || 'Sent to CYC Admin.' });
                    }
                } catch (_) {}
            };

            window.pycToggleChatFullscreen = function () {
                const shell = document.getElementById('pycChatAppShell');
                if (!shell) return;
                const isExpanded = shell.classList.contains('fixed');
                shell.classList.toggle('fixed', !isExpanded);
                shell.classList.toggle('inset-0', !isExpanded);
                shell.classList.toggle('z-[65]', !isExpanded);
                shell.classList.toggle('!h-dvh', !isExpanded);
                shell.classList.toggle('!rounded-none', !isExpanded);
            };

            window.pycSwitchChatTab = function (tab) {
                document.querySelectorAll('.pyc-chat-panel').forEach(function (el) {
                    el.classList.add('hidden');
                });
                const panel = document.getElementById('pycChatPanel-' + tab);
                if (panel) panel.classList.remove('hidden');

                document.querySelectorAll('.pyc-chat-tab').forEach(function (btn) {
                    const active = btn.getAttribute('data-chat-tab') === tab;
                    btn.className = 'pyc-chat-tab px-2 py-1.5 rounded-lg cursor-pointer ' + (active
                        ? 'bg-[#0F2D59] text-[#F5C542]'
                        : 'text-slate-600 hover:text-[#0B2545]');
                });
            };

            window.pycFilterChatLists = function () {
                const q = (document.getElementById('pycChatDirectorySearch')?.value || '').trim().toLowerCase();
                document.querySelectorAll('[data-chat-item]').forEach(function (item) {
                    const name = item.getAttribute('data-chat-item') || '';
                    item.classList.toggle('hidden', q !== '' && !name.includes(q));
                });
            };

            window.pycFilterThreadMessages = function () {
                const q = (document.getElementById('pycThreadSearchInput')?.value || '').trim().toLowerCase();
                document.querySelectorAll('[data-msg-row]').forEach(function (row) {
                    const txt = row.getAttribute('data-msg-text') || '';
                    row.classList.toggle('hidden', q !== '' && !txt.includes(q));
                });
            };

            const refreshPresence = async function () {
                if (document.hidden) return;
                try {
                    const res = await fetch('/chat/presence', { headers: { 'Accept': 'application/json' } });
                    if (!res.ok) return;
                    const data = await res.json();
                    const onlineSet = new Set((data.online_ids || []).map(Number));
                    const countEl = document.getElementById('pycChatOnlineCount');
                    if (countEl && typeof data.online_count === 'number') countEl.textContent = String(data.online_count);

                    document.querySelectorAll('[data-presence-dot]').forEach(function (dot) {
                        const uid = Number(dot.getAttribute('data-presence-dot'));
                        const on = onlineSet.has(uid);
                        dot.classList.toggle('bg-emerald-500', on);
                        dot.classList.toggle('bg-slate-300', !on);
                    });
                } catch (_) {}
            };
            setInterval(refreshPresence, 25000);

            const feed = document.getElementById('pycDirectChatFeed');
            const form = document.getElementById('pycDirectChatForm');
            const input = document.getElementById('pycDirectChatInput');
            if (!feed || !form || !input) return;

            const convId = feed.getAttribute('data-conv-id');
            let firstId = parseInt(feed.getAttribute('data-first-id') || '0', 10) || 0;
            let lastId = parseInt(feed.getAttribute('data-last-id') || '0', 10) || 0;

            const scrollToBottom = function () {
                feed.scrollTop = feed.scrollHeight;
            };
            scrollToBottom();

            window.pycSetReply = function (id, sender, snippet) {
                document.getElementById('pycReplyToId').value = String(id);
                document.getElementById('pycReplySender').textContent = sender;
                document.getElementById('pycReplySnippet').textContent = snippet;
                document.getElementById('pycReplyBanner').classList.remove('hidden');
                input.focus();
            };

            window.pycClearReply = function () {
                document.getElementById('pycReplyToId').value = '';
                document.getElementById('pycReplyBanner').classList.add('hidden');
            };

            const renderReactions = function (container, msgId, reactions) {
                container.innerHTML = '';
                (reactions || []).forEach(function (r) {
                    const btn = document.createElement('button');
                    btn.type = 'button';
                    btn.className = 'px-1.5 py-0.5 rounded-full text-[10px] font-bold border cursor-pointer ' + (r.reacted
                        ? 'bg-[#0F2D59]/10 border-[#0F2D59]/40 text-[#0F2D59]'
                        : 'bg-white border-slate-200 text-slate-600');
                    btn.textContent = r.emoji + ' ' + r.count;
                    btn.onclick = function () { window.pycReactMessage(msgId, r.emoji); };
                    container.appendChild(btn);
                });
            };

            window.pycReactMessage = async function (msgId, emoji) {
                try {
                    const res = await fetch('/chat/' + convId + '/messages/' + msgId + '/react', {
                        method: 'POST',
                        headers: {
                            'Content-Type': 'application/json',
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrf,
                        },
                        body: JSON.stringify({ emoji: emoji }),
                    });
                    if (!res.ok) return;
                    const data = await res.json();
                    const container = document.querySelector('[data-reactions-for="' + msgId + '"]');
                    if (container) renderReactions(container, msgId, data.reactions || []);
                } catch (_) {}
            };

            window.pycDeleteMessage = async function (msgId) {
                try {
                    const res = await fetch('/chat/' + convId + '/messages/' + msgId, {
                        method: 'DELETE',
                        headers: {
                            'Accept': 'application/json',
                            'X-CSRF-TOKEN': csrf,
                        },
                    });
                    if (!res.ok) return;
                    const row = document.getElementById('pyc-msg-' + msgId);
                    if (row) {
                        row.innerHTML = '<div class="max-w-[85%] rounded-2xl px-3.5 py-2.5 text-xs bg-slate-200/70 text-slate-500 italic">Message deleted</div>';
                    }
                } catch (_) {}
            };

            const buildMessageNode = function (msg) {
                const row = document.createElement('div');
                row.id = 'pyc-msg-' + msg.id;
                row.setAttribute('data-msg-row', '');
                row.setAttribute('data-msg-id', String(msg.id));
                row.setAttribute('data-msg-text', ((msg.body || '') + ' ' + (msg.attachment_name || '')).toLowerCase());
                row.className = 'group flex flex-col ' + (msg.is_mine ? 'items-end' : 'items-start');

                const bubble = document.createElement('div');
                bubble.className = 'max-w-[85%] sm:max-w-[72%] rounded-2xl px-3.5 py-2.5 text-xs shadow-xs ' + (msg.is_mine
                    ? 'bg-[#0F2D59] text-white rounded-br-sm'
                    : 'bg-white border border-slate-200/80 text-slate-800 rounded-bl-sm');

                if (msg.reply_to) {
                    const rep = document.createElement('div');
                    rep.className = 'mb-2 rounded-xl px-2.5 py-1.5 text-[11px] border-l-2 ' + (msg.is_mine
                        ? 'bg-white/10 border-[#F5C542] text-blue-100'
                        : 'bg-slate-100 border-[#0F2D59] text-slate-600');
                    const repSender = document.createElement('p');
                    repSender.className = 'font-extrabold text-[10px]';
                    repSender.textContent = msg.reply_to.sender_name;
                    const repSnip = document.createElement('p');
                    repSnip.className = 'truncate';
                    repSnip.textContent = msg.reply_to.snippet;
                    rep.appendChild(repSender);
                    rep.appendChild(repSnip);
                    bubble.appendChild(rep);
                }

                if (msg.deleted) {
                    const del = document.createElement('p');
                    del.className = 'italic opacity-70';
                    del.textContent = 'Message deleted';
                    bubble.appendChild(del);
                } else {
                    if (msg.has_audio && msg.media_url) {
                        const vWrap = document.createElement('div');
                        vWrap.className = 'space-y-1.5';
                        const vLabel = document.createElement('div');
                        vLabel.className = 'text-[10px] font-bold ' + (msg.is_mine ? 'text-[#F5C542]' : 'text-[#0F2D59]');
                        vLabel.textContent = '🎙️ Voice Note';
                        const audio = document.createElement('audio');
                        audio.controls = true;
                        audio.preload = 'metadata';
                        audio.src = msg.media_url;
                        audio.className = 'h-8 max-w-full';
                        vWrap.appendChild(vLabel);
                        vWrap.appendChild(audio);
                        bubble.appendChild(vWrap);
                    }
                    if (msg.has_attachment && msg.media_url) {
                        const link = document.createElement('a');
                        link.href = msg.media_url;
                        link.target = '_blank';
                        if (msg.is_image) {
                            link.className = 'block mb-1.5';
                            const img = document.createElement('img');
                            img.src = msg.media_url;
                            img.alt = msg.attachment_name || 'Attachment';
                            img.className = 'rounded-xl max-h-56 object-cover border border-black/10';
                            link.appendChild(img);
                        } else {
                            link.className = 'inline-flex items-center gap-1.5 px-2.5 py-1.5 rounded-xl mb-1 text-[11px] font-bold ' + (msg.is_mine ? 'bg-white/15 text-white' : 'bg-slate-100 text-[#0F2D59]');
                            link.textContent = '📎 ' + (msg.attachment_name || 'File');
                        }
                        bubble.appendChild(link);
                    }
                    if (msg.body) {
                        const pBody = document.createElement('p');
                        pBody.className = 'whitespace-pre-wrap leading-relaxed';
                        pBody.textContent = msg.body;
                        bubble.appendChild(pBody);
                    }
                }

                const meta = document.createElement('div');
                meta.className = 'mt-1 flex items-center justify-end gap-1.5 text-[10px] ' + (msg.is_mine ? 'text-blue-200' : 'text-slate-400');
                const tSpan = document.createElement('span');
                tSpan.textContent = msg.time || '';
                meta.appendChild(tSpan);
                if (msg.is_mine && !msg.deleted) {
                    const rSpan = document.createElement('span');
                    rSpan.setAttribute('data-read-receipt', String(msg.id));
                    rSpan.className = 'font-bold ' + (msg.is_read ? 'text-[#F5C542]' : '');
                    rSpan.textContent = msg.is_read ? '✓✓' : '✓';
                    meta.appendChild(rSpan);
                }
                bubble.appendChild(meta);
                row.appendChild(bubble);

                if (!msg.deleted) {
                    const bar = document.createElement('div');
                    bar.className = 'mt-1 flex flex-wrap items-center gap-1 text-[11px]';
                    const reactBox = document.createElement('div');
                    reactBox.setAttribute('data-reactions-for', String(msg.id));
                    reactBox.className = 'flex flex-wrap items-center gap-1';
                    renderReactions(reactBox, msg.id, msg.reactions || []);
                    bar.appendChild(reactBox);

                    const actions = document.createElement('div');
                    actions.className = 'hidden group-hover:flex group-focus-within:flex items-center gap-1 bg-white/95 border border-slate-200 rounded-full px-1.5 py-0.5 shadow-xs';
                    allowedReactions.forEach(function (em) {
                        const eb = document.createElement('button');
                        eb.type = 'button';
                        eb.className = 'px-1 py-0.5 rounded hover:bg-slate-200/70 text-[11px] cursor-pointer';
                        eb.textContent = em;
                        eb.onclick = function () { window.pycReactMessage(msg.id, em); };
                        actions.appendChild(eb);
                    });
                    const repBtn = document.createElement('button');
                    repBtn.type = 'button';
                    repBtn.className = 'px-1.5 py-0.5 rounded text-[10px] font-bold text-slate-500 hover:bg-slate-200/70 cursor-pointer';
                    repBtn.textContent = 'Reply';
                    repBtn.onclick = function () {
                        window.pycSetReply(msg.id, msg.sender_name, msg.has_audio ? 'Voice Note' : (msg.attachment_name || msg.body));
                    };
                    actions.appendChild(repBtn);

                    if (msg.is_mine && !isPriestChat) {
                        const delBtn = document.createElement('button');
                        delBtn.type = 'button';
                        delBtn.className = 'px-1.5 py-0.5 rounded text-[10px] font-bold text-rose-600 hover:bg-rose-50 cursor-pointer';
                        delBtn.textContent = 'Delete';
                        delBtn.onclick = function () { window.pycDeleteMessage(msg.id); };
                        actions.appendChild(delBtn);
                    }
                    bar.appendChild(actions);
                    row.appendChild(bar);
                }

                return row;
            };

            const appendMessage = function (msg) {
                if (!msg || !msg.id || msg.id <= lastId) return;
                lastId = msg.id;
                if (firstId === 0) firstId = msg.id;
                document.getElementById('pycChatEmptyState')?.remove();
                feed.appendChild(buildMessageNode(msg));
                scrollToBottom();
            };

            window.pycLoadOlderMessages = async function () {
                if (!firstId) return;
                const btn = document.getElementById('pycLoadOlderBtn');
                if (btn) btn.textContent = 'Loading...';
                try {
                    const res = await fetch('/chat/' + convId + '/messages?before_id=' + firstId, {
                        headers: { 'Accept': 'application/json' },
                    });
                    if (!res.ok) return;
                    const data = await res.json();
                    const msgs = data.messages || [];
                    const wrap = document.getElementById('pycLoadOlderWrap');
                    if (msgs.length > 0) {
                        firstId = msgs[0].id;
                        const anchor = wrap ? wrap.nextSibling : feed.firstChild;
                        msgs.forEach(function (m) {
                            if (!document.getElementById('pyc-msg-' + m.id)) {
                                feed.insertBefore(buildMessageNode(m), anchor);
                            }
                        });
                    }
                    if (!data.has_more && wrap) wrap.remove();
                    else if (btn) btn.textContent = 'Load Older Messages';
                } catch (_) {
                    if (btn) btn.textContent = 'Load Older Messages';
                }
            };

            const submitFormData = async function (fd) {
                const res = await fetch('/chat/' + convId + '/messages', {
                    method: 'POST',
                    headers: {
                        'Accept': 'application/json',
                        'X-CSRF-TOKEN': csrf,
                    },
                    body: fd,
                });
                if (res.ok) {
                    const data = await res.json();
                    if (data.message) appendMessage(data.message);
                    window.pycClearReply();
                }
            };

            form.addEventListener('submit', async function (e) {
                e.preventDefault();
                const text = input.value.trim();
                if (!text) return;
                const fd = new FormData();
                fd.append('body', text);
                const replyId = document.getElementById('pycReplyToId').value;
                if (replyId) fd.append('reply_to_id', replyId);
                input.value = '';
                await submitFormData(fd);
            });

            window.pycSendAttachment = async function () {
                const fileInput = document.getElementById('pycAttachmentInput');
                const file = fileInput?.files?.[0];
                if (!file) return;
                const fd = new FormData();
                fd.append('attachment', file);
                const caption = input.value.trim();
                if (caption) {
                    fd.append('body', caption);
                    input.value = '';
                }
                const replyId = document.getElementById('pycReplyToId').value;
                if (replyId) fd.append('reply_to_id', replyId);
                fileInput.value = '';
                await submitFormData(fd);
            };

            // Voice Note Recording via MediaRecorder
            let mediaRecorder = null;
            let audioChunks = [];
            let voiceTimerInterval = null;
            let voiceSeconds = 0;

            window.pycStartVoiceNote = async function () {
                if (!navigator.mediaDevices?.getUserMedia || typeof MediaRecorder === 'undefined') {
                    if (window.pycToast) window.pycToast('warning', 'Voice recording is not supported in this browser.');
                    return;
                }
                try {
                    const stream = await navigator.mediaDevices.getUserMedia({ audio: true });
                    audioChunks = [];
                    voiceSeconds = 0;
                    mediaRecorder = new MediaRecorder(stream);
                    mediaRecorder.ondataavailable = function (ev) {
                        if (ev.data && ev.data.size > 0) audioChunks.push(ev.data);
                    };
                    mediaRecorder.start();
                    document.getElementById('pycVoiceTimer').textContent = '00:00';
                    document.getElementById('pycVoiceRecordBar').classList.remove('hidden');
                    voiceTimerInterval = setInterval(function () {
                        voiceSeconds++;
                        const m = String(Math.floor(voiceSeconds / 60)).padStart(2, '0');
                        const s = String(voiceSeconds % 60).padStart(2, '0');
                        document.getElementById('pycVoiceTimer').textContent = m + ':' + s;
                    }, 1000);
                } catch (_) {
                    if (window.pycToast) window.pycToast('warning', 'Microphone permission is required to record a voice note.');
                }
            };

            const stopStream = function () {
                clearInterval(voiceTimerInterval);
                document.getElementById('pycVoiceRecordBar').classList.add('hidden');
                if (mediaRecorder && mediaRecorder.stream) {
                    mediaRecorder.stream.getTracks().forEach(function (t) { t.stop(); });
                }
            };

            window.pycCancelVoiceNote = function () {
                if (mediaRecorder && mediaRecorder.state !== 'inactive') {
                    mediaRecorder.onstop = null;
                    mediaRecorder.stop();
                }
                stopStream();
                audioChunks = [];
            };

            window.pycSendVoiceNote = function () {
                if (!mediaRecorder || mediaRecorder.state === 'inactive') return;
                const duration = voiceSeconds;
                mediaRecorder.onstop = async function () {
                    const mime = mediaRecorder.mimeType || 'audio/webm';
                    const ext = mime.includes('ogg') ? 'ogg' : (mime.includes('mp4') ? 'm4a' : 'webm');
                    const blob = new Blob(audioChunks, { type: mime });
                    const fd = new FormData();
                    fd.append('audio', blob, 'voice-note.' + ext);
                    fd.append('audio_duration_seconds', String(duration));
                    const replyId = document.getElementById('pycReplyToId').value;
                    if (replyId) fd.append('reply_to_id', replyId);
                    await submitFormData(fd);
                };
                mediaRecorder.stop();
                stopStream();
            };

            setInterval(async function () {
                if (document.hidden) return;
                try {
                    const res = await fetch('/chat/' + convId + '/messages?after_id=' + lastId, {
                        headers: { 'Accept': 'application/json' },
                    });
                    if (!res.ok) return;
                    const data = await res.json();
                    (data.messages || []).forEach(appendMessage);

                    (data.read_ids || []).forEach(function (rid) {
                        const el = document.querySelector('[data-read-receipt="' + rid + '"]');
                        if (el) {
                            el.textContent = '✓✓';
                            el.classList.add('text-[#F5C542]');
                        }
                    });

                    const dot = document.getElementById('pycActiveOtherDot');
                    const pres = document.getElementById('pycActiveOtherPresence');
                    if (dot) {
                        dot.classList.toggle('bg-emerald-500', !!data.other_online);
                        dot.classList.toggle('bg-slate-300', !data.other_online);
                    }
                    if (pres && data.other_presence) {
                        pres.textContent = data.other_presence;
                        pres.classList.toggle('text-emerald-600', !!data.other_online);
                        pres.classList.toggle('text-slate-500', !data.other_online);
                    }
                } catch (_) {}
            }, 4000);
        })();
    </script>
@endcomponent
