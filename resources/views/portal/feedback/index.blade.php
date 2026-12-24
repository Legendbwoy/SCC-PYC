@component('layouts.app', [
    'title' => $isAdminView ? 'Member Ratings & Concerns' : 'Rate & Review App',
    'heading' => $isAdminView ? 'Member Ratings, Reviews & Concerns' : 'Rate & Review CYC Portal',
    'subheading' => $isAdminView ? 'Review member satisfaction ratings, flagged concerns, and send official responses.' : 'Share your rating, feedback, or any concern with the CYC Admin team.',
])
    @if(! $tablesReady)
        <div class="pyc-card p-6 text-xs text-amber-800 bg-amber-50/80 border-amber-200">
            Feedback table is not migrated yet. Run <code>php artisan migrate</code> to activate.
        </div>
    @elseif($isAdminView)
        <!-- Admin Summary KPI Strip -->
        <div class="pyc-snap-grid grid-cols-2 lg:grid lg:grid-cols-4 gap-3 sm:gap-4">
            <div class="pyc-kpi-blue">
                <p class="text-[11px] font-bold uppercase text-slate-500">Average Rating</p>
                <p class="mt-1 text-2xl font-extrabold text-[#0B2545]">{{ number_format((float) $stats['avg'], 1) }} <span class="text-amber-500">&#9733;</span></p>
                <p class="mt-1 text-[11px] text-slate-500">Out of 5.0 stars</p>
            </div>
            <div class="pyc-kpi-green">
                <p class="text-[11px] font-bold uppercase text-slate-500">Total Reviews</p>
                <p class="mt-1 text-2xl font-extrabold text-emerald-800">{{ number_format((int) $stats['total']) }}</p>
                <p class="mt-1 text-[11px] text-emerald-700">{{ (int) $stats['five_stars'] }} five-star ratings</p>
            </div>
            <div class="pyc-kpi-amber">
                <p class="text-[11px] font-bold uppercase text-slate-500">Open Concerns</p>
                <p class="mt-1 text-2xl font-extrabold text-rose-700">{{ number_format((int) $stats['open_concerns']) }}</p>
                <p class="mt-1 text-[11px] text-amber-800">Low rating (&le;3&#9733;) or flagged</p>
            </div>
            <div class="pyc-kpi-purple">
                <p class="text-[11px] font-bold uppercase text-slate-500">Filter View</p>
                <div class="mt-2 flex flex-wrap gap-1 text-[11px] font-bold">
                    <a href="{{ route('feedback.index') }}" class="px-2 py-0.5 rounded-full {{ $filter === '' ? 'bg-[#0F2D59] text-white' : 'bg-slate-100 text-slate-700' }}">All</a>
                    <a href="{{ route('feedback.index', ['filter' => 'concerns']) }}" class="px-2 py-0.5 rounded-full {{ $filter === 'concerns' ? 'bg-rose-600 text-white' : 'bg-rose-50 text-rose-700' }}">Concerns</a>
                    <a href="{{ route('feedback.index', ['filter' => 'pending']) }}" class="px-2 py-0.5 rounded-full {{ $filter === 'pending' ? 'bg-amber-600 text-white' : 'bg-amber-50 text-amber-800' }}">New</a>
                    <a href="{{ route('feedback.index', ['filter' => 'resolved']) }}" class="px-2 py-0.5 rounded-full {{ $filter === 'resolved' ? 'bg-emerald-600 text-white' : 'bg-emerald-50 text-emerald-700' }}">Resolved</a>
                </div>
            </div>
        </div>

        <!-- Admin Feedback & Concerns List -->
        <div class="space-y-3">
            @forelse($items as $item)
                <div class="pyc-card p-4 sm:p-5 space-y-3 {{ $item->concern_flag && $item->admin_status !== 'resolved' ? 'border-l-4 border-l-rose-500' : '' }}">
                    <div class="flex flex-wrap items-start justify-between gap-2">
                        <div class="space-y-1">
                            <div class="flex flex-wrap items-center gap-2">
                                <span class="text-sm font-extrabold text-[#0B2545]">{{ $item->user?->name ?? 'Member' }}</span>
                                <span class="text-amber-500 text-sm tracking-tight">
                                    @for($i = 1; $i <= 5; $i++)
                                        {!! $i <= $item->rating ? '&#9733;' : '<span class="text-slate-300">&#9733;</span>' !!}
                                    @endfor
                                </span>
                                <span class="px-2 py-0.5 rounded-full bg-sky-50 text-[#0F2D59] text-[10px] font-bold">
                                    {{ $categories[$item->category] ?? $item->category }}
                                </span>
                                @if($item->concern_flag)
                                    <span class="px-2 py-0.5 rounded-full bg-rose-100 text-rose-700 text-[10px] font-extrabold uppercase">
                                        Concern
                                    </span>
                                @endif
                            </div>
                            @if($item->subject)
                                <p class="text-xs font-extrabold text-slate-800">{{ $item->subject }}</p>
                            @endif
                            @if($item->comment)
                                <p class="text-xs text-slate-600 leading-relaxed">{{ $item->comment }}</p>
                            @endif
                            <p class="text-[11px] text-slate-400">Submitted {{ $item->created_at?->diffForHumans() }}</p>
                        </div>

                        <span class="px-2.5 py-0.5 rounded-full text-[10px] font-extrabold uppercase {{ $item->admin_status === 'resolved' ? 'bg-emerald-100 text-emerald-800' : ($item->admin_status === 'reviewed' ? 'bg-sky-100 text-[#0F2D59]' : 'bg-amber-100 text-amber-800') }}">
                            {{ $item->admin_status }}
                        </span>
                    </div>

                    <form method="POST" action="{{ route('feedback.respond', $item) }}" class="pt-3 border-t border-slate-100 flex flex-col sm:flex-row sm:items-center gap-2 text-xs">
                        @csrf
                        @method('PATCH')
                        <select name="admin_status" class="pyc-input sm:w-36 py-1.5 text-xs bg-white">
                            <option value="new" @selected($item->admin_status === 'new')>New</option>
                            <option value="reviewed" @selected($item->admin_status === 'reviewed')>Reviewed</option>
                            <option value="resolved" @selected($item->admin_status === 'resolved')>Resolved</option>
                        </select>
                        <input type="text"
                               name="admin_response"
                               value="{{ $item->admin_response }}"
                               placeholder="Add optional response to member..."
                               class="pyc-input flex-1 py-1.5 text-xs">
                        <button type="submit" class="btn-pyc-primary py-1.5 px-4 text-xs shrink-0">
                            Save Update
                        </button>
                    </form>
                </div>
            @empty
                <div class="pyc-card p-8 text-center text-xs text-slate-400">No member ratings or concerns match this filter.</div>
            @endforelse
        </div>

        @if(method_exists($items, 'links'))
            <div>{{ $items->links() }}</div>
        @endif
    @else
        <!-- Member Rating & Review Form (Single Editable Review per Member) -->
        @php
            $savedRating = (int) old('rating', $existingFeedback->rating ?? 5);
            $savedCategory = old('category', $existingFeedback->category ?? array_key_first($categories));
            $savedSubject = old('subject', $existingFeedback->subject ?? '');
            $savedComment = old('comment', $existingFeedback->comment ?? '');
            $savedConcern = (bool) old('is_concern', $existingFeedback->concern_flag ?? false);
        @endphp
        <div class="pyc-card p-5 sm:p-6 space-y-4">
            <div class="flex flex-wrap items-start justify-between gap-2">
                <div>
                    <h2 class="text-base font-extrabold text-[#0B2545]">
                        {{ $existingFeedback ? 'Edit Your Rating & Review' : 'How is your experience with CYC Portal?' }}
                    </h2>
                    <p class="text-xs text-slate-500 mt-0.5">
                        {{ $existingFeedback ? 'You have already submitted a rating. You can update your stars, review, or concern anytime below.' : 'Tap a star rating below and let us know what you love or any concern we should fix.' }}
                    </p>
                </div>
                @if($existingFeedback)
                    <span class="px-2.5 py-1 rounded-full bg-emerald-50 text-emerald-800 border border-emerald-200 text-[10px] font-extrabold uppercase">
                        Rated {{ $existingFeedback->updated_at?->diffForHumans() }}
                    </span>
                @endif
            </div>

            <form method="POST" action="{{ route('feedback.store') }}" class="space-y-4">
                @csrf
                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-2">Your Rating *</label>
                    <input type="hidden" name="rating" id="pycFeedbackRatingInput" value="{{ $savedRating }}" required>
                    <div class="inline-flex items-center gap-1.5" id="pycStarPicker">
                        @for($star = 1; $star <= 5; $star++)
                            <button type="button"
                                    data-star="{{ $star }}"
                                    onclick="window.pycSetFeedbackStars({{ $star }})"
                                    class="pyc-tap text-3xl leading-none cursor-pointer {{ $star <= $savedRating ? 'text-amber-400' : 'text-slate-300' }} transition"
                                    aria-label="Rate {{ $star }} stars">&#9733;</button>
                        @endfor
                    </div>
                    <span id="pycStarLabel" class="ml-2 text-xs font-extrabold text-[#0F2D59]">{{ $savedRating }} / 5</span>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Category</label>
                        <select name="category" class="pyc-input bg-white text-xs">
                            @foreach($categories as $key => $label)
                                <option value="{{ $key }}" @selected($savedCategory === $key)>{{ $label }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block text-xs font-bold text-slate-700 mb-1">Subject / Topic (Optional)</label>
                        <input type="text" name="subject" maxlength="120" value="{{ $savedSubject }}" placeholder="e.g. Rosary audio, Mobile speed, Dues..." class="pyc-input text-xs">
                    </div>
                </div>

                <div>
                    <label class="block text-xs font-bold text-slate-700 mb-1">Review or Concern Details</label>
                    <textarea name="comment" rows="3" maxlength="1500" placeholder="Share suggestions, compliments, or concerns..." class="pyc-input text-xs">{{ $savedComment }}</textarea>
                </div>

                <div class="flex flex-wrap items-center justify-between gap-3">
                    <label class="inline-flex items-center gap-2 text-xs font-semibold text-rose-700 cursor-pointer">
                        <input type="checkbox" name="is_concern" value="1" @checked($savedConcern) class="rounded border-slate-300 text-rose-600">
                        <span>Flag as a concern for Admin follow-up</span>
                    </label>
                    <button type="submit" class="pyc-tap btn-pyc-primary py-2.5 px-6 text-xs">
                        {{ $existingFeedback ? 'Update Rating & Review' : 'Submit Rating & Review' }}
                    </button>
                </div>
            </form>
        </div>

        <!-- Member's Past Submissions -->
        <div class="space-y-3">
            <h2 class="text-sm font-extrabold text-[#0B2545]">Your Submitted Reviews ({{ $stats['total'] }})</h2>
            @forelse($items as $item)
                <div class="pyc-card p-4 space-y-2 text-xs">
                    <div class="flex items-center justify-between gap-2">
                        <div class="flex items-center gap-2">
                            <span class="text-amber-500 text-sm">
                                @for($i = 1; $i <= 5; $i++)
                                    {!! $i <= $item->rating ? '&#9733;' : '<span class="text-slate-300">&#9733;</span>' !!}
                                @endfor
                            </span>
                            <span class="font-bold text-slate-700">{{ $categories[$item->category] ?? $item->category }}</span>
                        </div>
                        <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold uppercase {{ $item->admin_status === 'resolved' ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-100 text-slate-700' }}">
                            {{ $item->admin_status }}
                        </span>
                    </div>
                    @if($item->subject)
                        <p class="font-bold text-slate-900">{{ $item->subject }}</p>
                    @endif
                    @if($item->comment)
                        <p class="text-slate-600">{{ $item->comment }}</p>
                    @endif
                    @if($item->admin_response)
                        <div class="rounded-xl bg-sky-50 border border-sky-200 px-3 py-2 text-[#0F2D59]">
                            <strong>Admin Response:</strong> {{ $item->admin_response }}
                        </div>
                    @endif
                </div>
            @empty
                <div class="pyc-card p-6 text-center text-xs text-slate-400">You haven&apos;t submitted any ratings or reviews yet.</div>
            @endforelse
        </div>

        <script>
            (function () {
                const labels = {
                    1: '1 / 5 — Needs Attention',
                    2: '2 / 5 — Fair',
                    3: '3 / 5 — Good',
                    4: '4 / 5 — Very Good',
                    5: '5 / 5 — Excellent'
                };
                window.pycSetFeedbackStars = function (val) {
                    const input = document.getElementById('pycFeedbackRatingInput');
                    const lbl = document.getElementById('pycStarLabel');
                    if (input) input.value = String(val);
                    if (lbl) lbl.textContent = labels[val] || `${val} / 5`;
                    document.querySelectorAll('#pycStarPicker [data-star]').forEach(function (btn) {
                        const s = Number(btn.getAttribute('data-star'));
                        btn.classList.toggle('text-amber-400', s <= val);
                        btn.classList.toggle('text-slate-300', s > val);
                    });
                };
                window.pycSetFeedbackStars({{ $savedRating }});
            })();
        </script>
    @endif
@endcomponent
