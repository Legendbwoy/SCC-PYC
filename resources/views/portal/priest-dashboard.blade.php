@component('layouts.app', [
    'title' => 'Priest Portal',
    'heading' => 'Priest Pastoral Portal',
    'subheading' => 'Acknowledge youth prayer intentions, offer pastoral blessings, and connect in spiritual direction.',
])
    <!-- Top KPI Strip -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-3 sm:gap-4">
        <div class="pyc-card p-4 sm:p-5 border-t-4 border-t-amber-500">
            <p class="text-[10px] font-extrabold uppercase tracking-wider text-slate-500">Awaiting Acknowledgement</p>
            <p class="mt-1 text-2xl font-extrabold text-[#0B2545]">{{ number_format($pendingIntentionsCount) }}</p>
            <p class="mt-1 text-[11px] text-amber-700 font-semibold">Prayer intentions pending</p>
        </div>

        <div class="pyc-card p-4 sm:p-5 border-t-4 border-t-purple-600">
            <p class="text-[10px] font-extrabold uppercase tracking-wider text-slate-500">Private Pastoral</p>
            <p class="mt-1 text-2xl font-extrabold text-[#0B2545]">{{ number_format($privateIntentionsCount) }}</p>
            <p class="mt-1 text-[11px] text-purple-700 font-semibold">Visible to Priests only</p>
        </div>

        <div class="pyc-card p-4 sm:p-5 border-t-4 border-t-emerald-600">
            <p class="text-[10px] font-extrabold uppercase tracking-wider text-slate-500">Acknowledged</p>
            <p class="mt-1 text-2xl font-extrabold text-[#0B2545]">{{ number_format($acknowledgedIntentionsCount) }}</p>
            <p class="mt-1 text-[11px] text-emerald-700 font-semibold">Prayed for &amp; blessed</p>
        </div>

        <div class="pyc-card p-4 sm:p-5 border-t-4 border-t-[#1E549F]">
            <p class="text-[10px] font-extrabold uppercase tracking-wider text-slate-500">Unread Chats</p>
            <p class="mt-1 text-2xl font-extrabold text-[#0B2545]">{{ number_format($unreadDirectChatsCount) }}</p>
            <a href="{{ route('chat.index') }}" class="mt-1 inline-block text-[11px] text-[#1E549F] font-extrabold hover:underline">
                Open Pastoral Chat &rarr;
            </a>
        </div>
    </div>

    <div class="grid grid-cols-1 lg:grid-cols-3 gap-5">
        <!-- Pending Prayer Intentions Queue -->
        <div class="lg:col-span-2 pyc-card p-5 sm:p-6 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <p class="text-[11px] font-extrabold uppercase tracking-wider text-[#1E549F]">Pastoral Prayer Queue</p>
                    <h2 class="text-base font-extrabold text-[#0B2545]">Intentions Awaiting Acknowledgement</h2>
                </div>
                <a href="{{ route('prayer-wall.index', ['ack' => 'pending']) }}"
                   class="px-3 py-1.5 rounded-xl bg-[#0F2D59] text-[#F5C542] text-xs font-extrabold hover:bg-[#1E549F] transition">
                    View All Intentions &rarr;
                </a>
            </div>

            @forelse($pendingIntentions as $item)
                <div class="rounded-2xl border border-slate-200/80 bg-white/80 p-4 space-y-3">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div class="flex flex-wrap items-center gap-1.5">
                            <span class="px-2.5 py-0.5 rounded-full bg-sky-50 border border-sky-200 text-[10px] font-extrabold text-[#0F2D59]">
                                {{ $item->category }}
                            </span>
                            @if(($item->visibility ?? 'public') === 'priest_only')
                                <span class="px-2.5 py-0.5 rounded-full bg-purple-50 border border-purple-200 text-[10px] font-extrabold text-purple-800">
                                    Private to Priests
                                </span>
                            @endif
                            <span class="text-[11px] font-bold text-slate-600">
                                &mdash; {{ $item->is_anonymous ? 'Anonymous Youth' : $item->author_name }}
                            </span>
                        </div>
                        <span class="text-[10px] text-slate-400">{{ $item->created_at?->diffForHumans() }}</span>
                    </div>

                    <p class="text-xs sm:text-sm text-slate-800 leading-relaxed">{{ $item->body }}</p>

                    <form method="POST" action="{{ route('prayer-wall.acknowledge', $item) }}" class="flex flex-col sm:flex-row items-stretch sm:items-center gap-2">
                        @csrf
                        <input type="text" name="priest_note" maxlength="500"
                               placeholder="Add a short pastoral blessing or reassurance (optional)..."
                               class="pyc-input py-1.5 text-xs flex-1">
                        <button type="submit"
                                class="px-4 py-2 rounded-xl bg-[#0F2D59] text-[#F5C542] hover:bg-[#1E549F] text-xs font-extrabold whitespace-nowrap cursor-pointer">
                            Acknowledge &amp; Pray
                        </button>
                    </form>
                </div>
            @empty
                <div class="rounded-2xl border border-emerald-200 bg-emerald-50/70 p-8 text-center text-xs font-semibold text-emerald-800">
                    All submitted prayer intentions have been acknowledged. Praise God!
                </div>
            @endforelse
        </div>

        <!-- Right Column: Quick Pastoral Chat & Upcoming Events -->
        <div class="space-y-5">
            <div class="pyc-card p-5 space-y-3">
                <div class="flex items-center justify-between gap-2">
                    <h3 class="text-sm font-extrabold text-[#0B2545]">Recent Member Chats</h3>
                    <a href="{{ route('chat.index') }}" class="text-[11px] font-extrabold text-[#1E549F] hover:underline">
                        Open Chat &rarr;
                    </a>
                </div>
                <div class="space-y-2">
                    @forelse($recentConversations as $conv)
                        @php
                            $other = $conv->otherParticipant($user);
                        @endphp
                        @if($other)
                            <a href="{{ route('chat.index', ['conversation' => $conv->id]) }}"
                               class="flex items-center justify-between gap-2 rounded-xl border border-slate-200/80 bg-white/80 px-3 py-2.5 hover:bg-slate-50 transition">
                                <div class="min-w-0">
                                    <p class="text-xs font-extrabold text-[#0B2545] truncate">{{ $other->name }}</p>
                                    <p class="text-[11px] text-slate-500 truncate">
                                        {{ $conv->latestMessage?->body ?? 'Conversation started' }}
                                    </p>
                                </div>
                                <span class="text-[10px] text-slate-400 shrink-0">
                                    {{ $conv->last_message_at?->diffForHumans(null, true) }}
                                </span>
                            </a>
                        @endif
                    @empty
                        <p class="text-xs text-slate-400 py-4 text-center">No direct chats yet.</p>
                    @endforelse
                </div>
            </div>

            <div class="pyc-card p-5 space-y-3">
                <h3 class="text-sm font-extrabold text-[#0B2545]">Upcoming Youth Events</h3>
                <div class="space-y-2">
                    @forelse($upcomingEvents as $evt)
                        <div class="rounded-xl border border-slate-200/80 bg-white/80 px-3 py-2.5">
                            <p class="text-xs font-extrabold text-[#0B2545]">{{ $evt->title }}</p>
                            <p class="text-[11px] text-slate-500">
                                {{ $evt->starts_at?->format('D, M j • g:i A') }}
                                @if(!empty($evt->venue))
                                    &bull; {{ $evt->venue }}
                                @endif
                            </p>
                        </div>
                    @empty
                        <p class="text-xs text-slate-400 py-2">No upcoming events scheduled.</p>
                    @endforelse
                </div>
            </div>
        </div>
    </div>
@endcomponent
