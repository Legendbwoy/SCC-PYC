@component('layouts.app', [
    'title' => 'Youth Prayer Wall',
    'heading' => 'Youth Prayer Wall',
    'subheading' => 'Share your prayer intentions and stand in faith with fellow St. Cecilia youth.',
])
    @if(! $tablesReady)
        <div class="pyc-card p-6 text-xs text-amber-800 bg-amber-50/80 border-amber-200">
            Prayer Wall database tables are not migrated yet. Run <code>php artisan migrate</code> to activate this feature.
        </div>
    @else
        <!-- Submit Prayer Intention Card -->
        <div class="pyc-card p-5 sm:p-6 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <p class="text-[11px] font-extrabold uppercase tracking-wider text-[#1E549F]">Praying Together</p>
                    <h2 class="text-base font-extrabold text-[#0B2545]">Post a Prayer Intention</h2>
                </div>
                <span class="px-3 py-1 rounded-full bg-amber-50 border border-amber-200 text-[11px] font-bold text-amber-900">
                    &ldquo;Where two or three are gathered...&rdquo;
                </span>
            </div>

            <form method="POST" action="{{ route('prayer-wall.store') }}" class="space-y-3">
                @csrf
                <div class="grid grid-cols-1 sm:grid-cols-3 gap-3">
                    <select name="category" required class="pyc-input bg-white text-xs">
                        @foreach($categories as $cat)
                            <option value="{{ $cat }}">{{ $cat }}</option>
                        @endforeach
                    </select>
                    <label class="sm:col-span-2 flex items-center gap-2.5 rounded-xl border border-slate-200 bg-slate-50/70 px-3.5 py-2 text-xs font-semibold text-slate-700 cursor-pointer">
                        <input type="checkbox" name="is_anonymous" value="1" class="rounded border-slate-300 text-[#0F2D59]">
                        <span>Post anonymously (hide my name from other members)</span>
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

        <!-- Category Filter Pills -->
        <div class="flex items-center gap-2 overflow-x-auto pb-1 text-xs font-bold">
            <a href="{{ route('prayer-wall.index') }}"
               class="px-3.5 py-1.5 rounded-full whitespace-nowrap transition {{ $selectedCategory === '' ? 'bg-[#0F2D59] text-[#F5C542]' : 'bg-white/80 border border-slate-200 text-slate-600 hover:bg-slate-50' }}">
                All Intentions
            </a>
            @foreach($categories as $cat)
                <a href="{{ route('prayer-wall.index', ['category' => $cat]) }}"
                   class="px-3.5 py-1.5 rounded-full whitespace-nowrap transition {{ $selectedCategory === $cat ? 'bg-[#0F2D59] text-[#F5C542]' : 'bg-white/80 border border-slate-200 text-slate-600 hover:bg-slate-50' }}">
                    {{ $cat }}
                </a>
            @endforeach
        </div>

        <!-- Prayer Intentions Grid -->
        <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
            @forelse($intentions as $item)
                @php
                    $isPrayed = in_array((int) $item->id, $prayedIds, true);
                    $isOwnerOrOfficer = (int) $item->user_id === (int) $user->id || $user->isExecutiveOfficer();
                @endphp
                <div class="pyc-card-interactive p-5 flex flex-col justify-between gap-4 {{ $item->status === 'answered' ? 'ring-1 ring-emerald-300/80' : '' }}">
                    <div class="space-y-2.5">
                        <div class="flex items-center justify-between gap-2">
                            <span class="px-2.5 py-0.5 rounded-full bg-sky-50 border border-sky-200 text-[10px] font-extrabold text-[#0F2D59]">
                                {{ $item->category }}
                            </span>
                            @if($item->status === 'answered')
                                <span class="px-2.5 py-0.5 rounded-full bg-emerald-100 text-emerald-800 text-[10px] font-extrabold uppercase">
                                    Answered Prayer
                                </span>
                            @else
                                <span class="text-[10px] text-slate-400">{{ $item->created_at?->diffForHumans() }}</span>
                            @endif
                        </div>

                        <p class="text-xs sm:text-sm text-slate-800 leading-relaxed">{{ $item->body }}</p>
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
