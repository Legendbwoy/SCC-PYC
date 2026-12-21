@component('layouts.app', [
    'title' => 'Youth Prayer Wall',
    'heading' => 'Youth Prayer Wall',
    'subheading' => 'Prayer intentions & Priest blessings.',
])
    @if(! $tablesReady)
        <div class="pyc-card p-6 text-xs text-amber-800 bg-amber-50/80 border-amber-200">
            Prayer Wall database tables are not migrated yet. Run <code>php artisan migrate</code> to activate this feature.
        </div>
    @else
        <!-- Submit Prayer Intention Card (Collapsible on Mobile) -->
        <div class="pyc-card p-4 sm:p-6 space-y-3 sm:space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <p class="text-[11px] font-extrabold uppercase tracking-wider text-[#1E549F]">Praying Together</p>
                    <h2 class="text-base font-extrabold text-[#0B2545]">Post a Prayer Intention</h2>
                </div>
                <div class="flex flex-wrap items-center gap-2">
                    <button type="button"
                            onclick="document.getElementById('pycPrayerCreateForm')?.classList.toggle('hidden')"
                            class="sm:hidden pyc-tap px-3 py-1.5 rounded-xl bg-[#0F2D59] text-white text-[11px] font-extrabold cursor-pointer">
                        + Share Prayer
                    </button>
                    <a href="{{ route('chat.index') }}"
                       class="pyc-tap px-3 py-1.5 rounded-full bg-[#0F2D59] text-[#F5C542] text-[11px] font-extrabold hover:bg-[#1E549F] transition">
                        Chat with a Priest &rarr;
                    </a>
                    <span class="hidden sm:inline px-3 py-1 rounded-full bg-amber-50 border border-amber-200 text-[11px] font-bold text-amber-900">
                        &ldquo;Where two or three are gathered...&rdquo;
                    </span>
                </div>
            </div>

            <form id="pycPrayerCreateForm" method="POST" action="{{ route('prayer-wall.store') }}" class="hidden sm:block space-y-3">
                @csrf
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <select name="category" required class="pyc-input bg-white text-xs">
                        @foreach($categories as $cat)
                            <option value="{{ $cat }}">{{ $cat }}</option>
                        @endforeach
                    </select>
                    <select name="visibility" class="pyc-input bg-white text-xs">
                        <option value="public">Public (Youth Prayer Wall &amp; Priests)</option>
                        <option value="priest_only">Private to Priests Only (Pastoral Care)</option>
                    </select>
                    <label class="flex items-center gap-2.5 rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2 text-xs font-semibold text-slate-700 cursor-pointer">
                        <input type="checkbox" name="is_anonymous" value="1" class="rounded border-slate-300 text-[#0F2D59]">
                        <span>Post anonymously</span>
                    </label>
                </div>
                <textarea name="body" rows="3" required minlength="5" maxlength="600"
                          placeholder="Share your prayer request, thanksgiving, or petition..."
                          class="pyc-input text-xs"></textarea>
                <div class="flex justify-end">
                    <button type="submit" class="btn-pyc-primary py-2 px-5 text-xs">
                        Share Prayer Intention
                    </button>
                </div>
            </form>
        </div>

        <!-- Status & Category Filter Dropdowns -->
        @php
            $currentStatusFilter = $mineOnly ? 'mine' : ($visFilter === 'priest_only' ? 'priest_only' : $ackFilter);
        @endphp
        <form method="GET" action="{{ route('prayer-wall.index') }}" class="pyc-card p-3 sm:p-4 grid grid-cols-1 sm:grid-cols-2 gap-2.5 text-xs">
            <div>
                <label class="block text-[10px] font-extrabold uppercase tracking-wider text-slate-400 mb-1">Status</label>
                <select onchange="const v = this.value; const form = this.form; form.querySelector('[name=ack]').value = (v === 'pending' || v === 'acknowledged') ? v : ''; form.querySelector('[name=mine]').value = v === 'mine' ? '1' : ''; form.querySelector('[name=visibility]').value = v === 'priest_only' ? 'priest_only' : ''; form.submit();"
                        class="pyc-input py-2 text-xs bg-white font-semibold">
                    <option value="" @selected($currentStatusFilter === '')>All Statuses</option>
                    <option value="pending" @selected($currentStatusFilter === 'pending')>Awaiting Priest</option>
                    <option value="acknowledged" @selected($currentStatusFilter === 'acknowledged')>Priest Acknowledged</option>
                    <option value="mine" @selected($currentStatusFilter === 'mine')>My Intentions</option>
                    @if(!empty($isPriest))
                        <option value="priest_only" @selected($currentStatusFilter === 'priest_only')>Private to Priests</option>
                    @endif
                </select>
                <input type="hidden" name="ack" value="{{ $ackFilter }}">
                <input type="hidden" name="mine" value="{{ $mineOnly ? '1' : '' }}">
                <input type="hidden" name="visibility" value="{{ $visFilter }}">
            </div>
            <div>
                <label class="block text-[10px] font-extrabold uppercase tracking-wider text-slate-400 mb-1">Category</label>
                <select name="category" onchange="this.form.submit()" class="pyc-input py-2 text-xs bg-white font-semibold">
                    <option value="" @selected($selectedCategory === '')>All Categories</option>
                    @foreach($categories as $cat)
                        <option value="{{ $cat }}" @selected($selectedCategory === $cat)>{{ $cat }}</option>
                    @endforeach
                </select>
            </div>
        </form>

        <!-- Prayer Intentions Grid -->
        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
            @forelse($intentions as $item)
                @php
                    $isPrayed = in_array((int) $item->id, $prayedIds, true);
                    $isOwnerOrOfficer = (int) $item->user_id === (int) $user->id || $user->isExecutiveOfficer();
                @endphp
                <div class="pyc-card-interactive p-5 flex flex-col justify-between gap-4 {{ $item->status === 'answered' ? 'ring-1 ring-emerald-300/80' : '' }}">
                    <div class="space-y-2.5">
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
                            </div>
                            @if($item->status === 'answered')
                                <span class="px-2.5 py-0.5 rounded-full bg-emerald-100 text-emerald-800 text-[10px] font-extrabold uppercase">
                                    Answered Prayer
                                </span>
                            @else
                                <span class="text-[10px] text-slate-400">{{ $item->created_at?->diffForHumans() }}</span>
                            @endif
                        </div>

                        <p class="text-xs sm:text-sm text-slate-800 leading-relaxed">{{ $item->body }}</p>

                        <!-- Priest Acknowledgement Status -->
                        @if($item->acknowledged_at)
                            <div class="rounded-xl border border-emerald-200 bg-emerald-50/70 px-3 py-2 space-y-1">
                                <div class="flex items-center justify-between gap-2 text-[10px] font-extrabold text-emerald-800">
                                    <span>&#10003; Acknowledged by {{ $item->acknowledged_by_name ?? 'Priest' }}</span>
                                    <span class="font-medium text-emerald-700">{{ $item->acknowledged_at->diffForHumans() }}</span>
                                </div>
                                @if(!empty($item->priest_note))
                                    <p class="text-[11px] text-emerald-900 italic">&ldquo;{{ $item->priest_note }}&rdquo;</p>
                                @endif
                            </div>
                        @else
                            <div class="inline-flex items-center gap-1.5 px-2.5 py-1 rounded-lg bg-amber-50/80 border border-amber-200/80 text-[10px] font-bold text-amber-800">
                                <span class="h-1.5 w-1.5 rounded-full bg-amber-500"></span>
                                <span>Awaiting Priest Acknowledgement</span>
                            </div>
                        @endif

                        @if(!empty($isPriest))
                            <form method="POST" action="{{ route('prayer-wall.acknowledge', $item) }}" class="pt-1 space-y-2">
                                @csrf
                                <div class="flex items-center gap-1.5">
                                    <input type="text" name="priest_note" value="{{ $item->priest_note }}"
                                           placeholder="Optional pastoral blessing or note..."
                                           maxlength="500"
                                           class="pyc-input py-1.5 text-[11px] flex-1">
                                    <button type="submit"
                                            class="px-3 py-1.5 rounded-xl bg-[#0F2D59] text-[#F5C542] hover:bg-[#1E549F] text-[11px] font-extrabold whitespace-nowrap cursor-pointer">
                                        {{ $item->acknowledged_at ? 'Update Ack' : 'Acknowledge' }}
                                    </button>
                                </div>
                            </form>
                        @endif
                    </div>

                    <div class="pt-3 border-t border-slate-100 flex flex-wrap items-center justify-between gap-2">
                        <span class="text-[11px] font-bold text-slate-500">
                            &mdash; {{ $item->is_anonymous ? 'Anonymous Youth' : $item->author_name }}
                        </span>

                        <div class="flex items-center gap-1.5">
                            <button type="button"
                                    onclick="pycTogglePray({{ $item->id }}, this)"
                                    data-prayed="{{ $isPrayed ? '1' : '0' }}"
                                    class="inline-flex items-center gap-1.5 rounded-full px-3 py-1.5 text-[11px] font-extrabold transition cursor-pointer {{ $isPrayed ? 'bg-[#0F2D59] text-[#F5C542]' : 'bg-amber-50 border border-amber-200 text-amber-900 hover:bg-amber-100' }}">
                                <span>&#128591;</span>
                                <span>{{ $isPrayed ? 'Prayed' : 'I Prayed' }}</span>
                                <span class="font-mono" data-pray-count>({{ number_format($item->prayers_count) }})</span>
                            </button>

                            @if($isOwnerOrOfficer)
                                <form method="POST" action="{{ route('prayer-wall.answered', $item) }}">
                                    @csrf
                                    <button type="submit" title="{{ $item->status === 'answered' ? 'Re-open' : 'Mark Answered' }}"
                                            class="p-1.5 rounded-lg border border-emerald-200 bg-emerald-50 text-emerald-700 hover:bg-emerald-100 cursor-pointer">
                                        <x-pyc-icon name="check" class="h-3.5 w-3.5" />
                                    </button>
                                </form>
                                <form method="POST" action="{{ route('prayer-wall.destroy', $item) }}"
                                      data-swal-confirm="Remove this prayer intention?"
                                      data-swal-title="Remove Intention"
                                      data-swal-variant="danger">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit" title="Delete"
                                            class="p-1.5 rounded-lg border border-rose-200 bg-rose-50 text-rose-700 hover:bg-rose-100 cursor-pointer">
                                        <x-pyc-icon name="trash" class="h-3.5 w-3.5" />
                                    </button>
                                </form>
                            @endif
                        </div>
                    </div>
                </div>
            @empty
                <div class="col-span-full pyc-card p-10 text-center text-xs text-slate-400">
                    No prayer intentions yet. Be the first to share a prayer request or thanksgiving!
                </div>
            @endforelse
        </div>

        @if($intentions instanceof \Illuminate\Pagination\LengthAwarePaginator && $intentions->hasPages())
            <div>{{ $intentions->links() }}</div>
        @endif
    @endif

    <script>
        window.pycTogglePray = async function (id, btn) {
            try {
                const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
                const res = await fetch(`/prayer-wall/${id}/pray`, {
                    method: 'POST',
                    headers: { 'Accept': 'application/json', 'X-CSRF-TOKEN': csrf },
                });
                if (!res.ok) return;
                const data = await res.json();
                const countEl = btn.querySelector('[data-pray-count]');
                if (countEl) countEl.textContent = `(${Number(data.prayers_count || 0).toLocaleString()})`;
                if (data.prayed) {
                    btn.className = 'inline-flex items-center gap-1.5 rounded-full px-3 py-1.5 text-[11px] font-extrabold transition cursor-pointer bg-[#0F2D59] text-[#F5C542]';
                    btn.children[1].textContent = 'Prayed';
                } else {
                    btn.className = 'inline-flex items-center gap-1.5 rounded-full px-3 py-1.5 text-[11px] font-extrabold transition cursor-pointer bg-amber-50 border border-amber-200 text-amber-900 hover:bg-amber-100';
                    btn.children[1].textContent = 'I Prayed';
                }
            } catch (_) {}
        };
    </script>
@endcomponent
