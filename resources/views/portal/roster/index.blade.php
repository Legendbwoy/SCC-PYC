@component('layouts.app', [
    'title' => 'Liturgical & Society Duty Roster',
    'heading' => 'Liturgical & Society Duty Roster',
    'subheading' => 'Schedule KNOLTA altar servers (Thurifer, Cross Bearer, Candle Bearers), Lectors, Choir, and Ushers for Sunday/Weekday Masses and Events, with In-App, SMS & Email alerts.',
])
    @if(!empty($myUpcomingDuties) && $myUpcomingDuties->isNotEmpty())
        <div class="pyc-card border-t-[3px] border-t-[#F5C542] p-5 space-y-3">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div>
                    <p class="text-[11px] font-extrabold uppercase tracking-wider text-amber-700">Personal Schedule</p>
                    <h2 class="text-sm font-extrabold text-[#0B2545]">My Upcoming Duties ({{ $myUpcomingDuties->count() }})</h2>
                </div>
            </div>
            <div class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-3">
                @foreach($myUpcomingDuties as $myDuty)
                    <div class="rounded-xl border border-slate-200 bg-slate-50/70 p-3.5 space-y-1">
                        <div class="flex items-center justify-between gap-2">
                            <span class="font-mono text-[11px] font-bold text-[#0F2D59]">{{ $myDuty->service_date->format('D, M j, Y') }}</span>
                            @if($myDuty->society)
                                <span class="px-2 py-0.5 rounded-full bg-amber-50 border border-amber-200 text-[10px] font-bold text-amber-800">{{ $myDuty->society->name }}</span>
                            @endif
                        </div>
                        <p class="text-xs font-extrabold text-slate-900">{{ $myDuty->roleLabel() }}</p>
                        <p class="text-[11px] text-slate-600">{{ $myDuty->service_title }}</p>
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    @if($canManage)
        <div class="pyc-card p-5 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <div class="flex flex-wrap items-center gap-2">
                        <h2 class="text-sm font-extrabold text-[#0B2545]">Assign Ministry / Society Duty</h2>
                        @if($isKnoltaOnly && $knoltaSociety)
                            <span class="px-2.5 py-0.5 rounded-full bg-amber-50 border border-amber-200 text-amber-800 text-[10px] font-extrabold uppercase tracking-wider">
                                KNOLTA Roster Coordinator
                            </span>
                        @endif
                    </div>
                    <p class="text-[11px] text-slate-500">
                        @if($isKnoltaOnly && $knoltaSociety)
                            You have delegated rights to select {{ $knoltaSociety->name }} members and assign them to Masses or Church Events.
                        @else
                            Assign youth members to Sunday Masses, Weekday Masses, or Church Events.
                        @endif
                    </p>
                </div>
                <form method="POST" action="{{ route('roster.notify-all') }}">
                    @csrf
                    <button type="submit" class="inline-flex items-center gap-1.5 px-3.5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-bold shadow-xs cursor-pointer transition">
                        <x-pyc-icon name="send" class="h-3.5 w-3.5" />
                        <span>Notify All Pending (In-App + SMS + Email)</span>
                    </button>
                </form>
            </div>

            <form method="POST" action="{{ route('roster.store') }}" class="grid grid-cols-1 md:grid-cols-12 gap-3 items-end">
                @csrf
                <div class="md:col-span-3">
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Society / Ministry</label>
                    @if($isKnoltaOnly && $knoltaSociety)
                        <input type="hidden" name="society_id" value="{{ $knoltaSociety->id }}">
                        <input type="text" value="{{ $knoltaSociety->name }}" readonly class="pyc-input py-2 text-xs bg-slate-50 text-slate-700 font-semibold cursor-not-allowed">
                    @else
                        <select name="society_id" class="pyc-input py-2 text-xs bg-white">
                            <option value="">Any / General</option>
                            @foreach($societies as $soc)
                                <option value="{{ $soc->id }}">{{ $soc->name }}</option>
                            @endforeach
                        </select>
                    @endif
                </div>
                <div class="md:col-span-2">
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Schedule Type *</label>
                    <select name="service_category" required class="pyc-input py-2 text-xs bg-white">
                        <option value="sunday_mass">Sunday Mass</option>
                        <option value="weekday_mass">Weekday Mass</option>
                        <option value="special_event">Church Event</option>
                        <option value="feast_solemnity">Feast / Solemnity</option>
                    </select>
                </div>
                <div class="md:col-span-2">
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Service Date *</label>
                    <input type="date" name="service_date" required value="{{ now('Africa/Accra')->next('Sunday')->toDateString() }}" class="pyc-input py-2 text-xs">
                </div>
                <div class="md:col-span-3">
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Mass / Service Title *</label>
                    <input type="text" name="service_title" required placeholder="e.g. 9:00 AM Youth Mass" class="pyc-input py-2 text-xs">
                </div>
                <div class="md:col-span-2">
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Link Event (optional)</label>
                    <select name="event_id" class="pyc-input py-2 text-xs bg-white">
                        <option value="">None (Regular Mass)</option>
                        @foreach($upcomingEvents as $ev)
                            <option value="{{ $ev->id }}">{{ $ev->title }} ({{ $ev->starts_at->format('M d') }})</option>
                        @endforeach
                    </select>
                </div>

                <div class="md:col-span-4">
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Duty / Serving Position *</label>
                    <select name="duty_position" required class="pyc-input py-2 text-xs bg-white">
                        @foreach($positionCatalog as $groupLabel => $positions)
                            <optgroup label="{{ $groupLabel }}">
                                @foreach($positions as $pos)
                                    <option value="{{ $pos }}">{{ $pos }}</option>
                                @endforeach
                            </optgroup>
                        @endforeach
                    </select>
                </div>
                <div class="md:col-span-4">
                    <label class="block text-xs font-semibold text-slate-700 mb-1">{{ $isKnoltaOnly ? 'Assigned KNOLTA Member *' : 'Assigned Youth Member *' }}</label>
                    <select name="member_id" required data-searchable data-search-placeholder="{{ $isKnoltaOnly ? 'Filter KNOLTA member by name or CYC ID...' : 'Filter member by name or CYC ID...' }}" class="pyc-input py-2 text-xs bg-white w-full">
                        <option value="">{{ $isKnoltaOnly ? 'Select KNOLTA member...' : 'Select member...' }}</option>
                        @foreach($members as $m)
                            <option value="{{ $m->id }}">{{ $m->fullName() }} ({{ $m->member_number }})@if($m->groups->isNotEmpty()) — {{ $m->groups->pluck('name')->implode(', ') }}@endif</option>
                        @endforeach
                    </select>
                </div>
                <div class="md:col-span-3">
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Notes (optional)</label>
                    <input type="text" name="notes" placeholder="e.g. Vesting 30 mins before Mass" class="pyc-input py-2 text-xs w-full">
                </div>
                <div class="md:col-span-1">
                    <button type="submit" class="btn-pyc-primary w-full py-2 text-xs">
                        <x-pyc-icon name="plus" class="h-3.5 w-3.5" />
                        <span>Assign</span>
                    </button>
                </div>
            </form>

            @if($canConfigure)
                <!-- Admin Configurable Societal Duties & Positions -->
                <details class="pt-3 border-t border-slate-100">
                <summary class="cursor-pointer inline-flex items-center gap-1.5 text-xs font-extrabold text-[#1E549F] hover:underline">
                    <x-pyc-icon name="edit" class="h-3.5 w-3.5" />
                    <span>Configure Societal Duties &amp; Positions ({{ count($positionCatalog) }} groups)</span>
                </summary>
                <form method="POST" action="{{ route('roster.positions.save') }}" class="mt-3 space-y-3">
                    @csrf
                    <div id="pycCatalogRows" class="space-y-2.5">
                        @foreach($positionCatalog as $grpName => $grpPositions)
                            <div class="pyc-cat-row grid grid-cols-1 md:grid-cols-12 gap-2.5 items-start rounded-xl bg-slate-50 border border-slate-200 p-3">
                                <div class="md:col-span-4">
                                    <label class="block text-[11px] font-bold text-slate-600 mb-1">Society / Group Name</label>
                                    <input type="text" name="groups[{{ $loop->index }}][name]" value="{{ $grpName }}" required class="pyc-input py-1.5 text-xs bg-white">
                                </div>
                                <div class="md:col-span-7">
                                    <label class="block text-[11px] font-bold text-slate-600 mb-1">Positions (comma or new-line separated)</label>
                                    <input type="text" name="groups[{{ $loop->index }}][positions_csv]" value="{{ implode(', ', $grpPositions) }}" required class="pyc-input py-1.5 text-xs bg-white">
                                </div>
                                <div class="md:col-span-1 pt-5">
                                    <button type="button" onclick="this.closest('.pyc-cat-row').remove()" class="w-full inline-flex items-center justify-center px-2 py-1.5 rounded-lg bg-rose-50 border border-rose-200 text-rose-700 text-xs font-bold hover:bg-rose-100 cursor-pointer" title="Remove group">
                                        <x-pyc-icon name="trash" class="h-3.5 w-3.5" />
                                    </button>
                                </div>
                            </div>
                        @endforeach
                    </div>
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <button type="button" onclick="pycAddCatalogRow()" class="btn-pyc-outline py-1.5 px-3 text-xs">
                            <x-pyc-icon name="plus" class="h-3.5 w-3.5" />
                            <span>Add Society / Position Group</span>
                        </button>
                        <button type="submit" class="btn-pyc-primary py-1.5 px-4 text-xs">
                            <x-pyc-icon name="check" class="h-3.5 w-3.5" />
                            <span>Save Duties &amp; Positions</span>
                        </button>
                    </div>
                </form>
                <script>
                    (function () {
                        let idx = {{ count($positionCatalog) }};
                        window.pycAddCatalogRow = function () {
                            const wrap = document.getElementById('pycCatalogRows');
                            const row = document.createElement('div');
                            row.className = 'pyc-cat-row grid grid-cols-1 md:grid-cols-12 gap-2.5 items-start rounded-xl bg-slate-50 border border-slate-200 p-3';
                            row.innerHTML =
                                `<div class="md:col-span-4"><label class="block text-[11px] font-bold text-slate-600 mb-1">Society / Group Name</label><input type="text" name="groups[${idx}][name]" required placeholder="e.g. CYO / St. Cecilia Choir" class="pyc-input py-1.5 text-xs bg-white"></div>` +
                                `<div class="md:col-span-7"><label class="block text-[11px] font-bold text-slate-600 mb-1">Positions (comma or new-line separated)</label><input type="text" name="groups[${idx}][positions_csv]" required placeholder="Position 1, Position 2, Position 3" class="pyc-input py-1.5 text-xs bg-white"></div>` +
                                `<div class="md:col-span-1 pt-5"><button type="button" onclick="this.closest('.pyc-cat-row').remove()" class="w-full inline-flex items-center justify-center px-2 py-1.5 rounded-lg bg-rose-50 border border-rose-200 text-rose-700 text-xs font-bold hover:bg-rose-100 cursor-pointer">Remove</button></div>`;
                            wrap.appendChild(row);
                            idx++;
                        };
                    })();
                </script>
            </details>

                <!-- Admin Delegation: KNOLTA Roster Coordinator Rights -->
                <details class="pt-3 border-t border-slate-100">
                    <summary class="cursor-pointer inline-flex items-center gap-1.5 text-xs font-extrabold text-[#1E549F] hover:underline">
                        <x-pyc-icon name="users" class="h-3.5 w-3.5" />
                        <span>Delegate KNOLTA Roster Rights ({{ count($knoltaDelegateIds) }} assigned)</span>
                    </summary>
                    <form method="POST" action="{{ route('roster.delegates.save') }}" class="mt-3 space-y-3">
                        @csrf
                        @if($knoltaSociety === null)
                            <div class="rounded-xl bg-amber-50 border border-amber-200 px-3.5 py-2.5 text-xs text-amber-800 font-semibold">
                                No active society with "KNOLTA" in its name was found. Create or activate the KNOLTA society in Membership Groups to enable KNOLTA-scoped delegation.
                            </div>
                        @else
                            <div class="flex flex-wrap items-center justify-between gap-2">
                                <p class="text-[11px] text-slate-600">
                                    Select member(s) who can access the Liturgical &amp; Society Duty Roster to pick <strong>{{ $knoltaSociety->name }}</strong> members and manage KNOLTA duty assignments.
                                </p>
                                <input type="search" id="pycKnoltaDelegateSearch" placeholder="Search member by name or CYC ID..." oninput="pycFilterKnoltaDelegates(this.value)" class="pyc-input py-1.5 text-xs w-full sm:w-64 bg-white">
                            </div>
                            <div id="pycKnoltaDelegateList" class="grid grid-cols-1 sm:grid-cols-2 lg:grid-cols-3 gap-2 max-h-64 overflow-y-auto pr-1">
                                @foreach($allActiveMembers as $delegateCandidate)
                                    @php
                                        $isChecked = in_array((int) $delegateCandidate->id, $knoltaDelegateIds, true);
                                        $isKnoltaMember = $delegateCandidate->groups->contains('id', $knoltaSociety->id);
                                        $searchText = strtolower($delegateCandidate->fullName().' '.$delegateCandidate->member_number.' '.$delegateCandidate->groups->pluck('name')->implode(' '));
                                    @endphp
                                    <label data-delegate-search="{{ $searchText }}" class="pyc-delegate-item flex items-start gap-2.5 rounded-xl border {{ $isChecked ? 'border-[#1E549F] bg-sky-50/70' : 'border-slate-200 bg-slate-50/60' }} p-2.5 cursor-pointer hover:border-sky-300 transition text-xs">
                                        <input type="checkbox" name="member_ids[]" value="{{ $delegateCandidate->id }}" @checked($isChecked) class="mt-0.5 rounded border-slate-300 text-[#1E549F] focus:ring-[#1E549F]">
                                        <div class="min-w-0 flex-1">
                                            <p class="font-bold text-slate-900 truncate">{{ $delegateCandidate->fullName() }}</p>
                                            <p class="text-[10px] font-mono text-[#1E549F]">
                                                {{ $delegateCandidate->member_number }}
                                                @if($isKnoltaMember)
                                                    <span class="ml-1 px-1.5 py-0.5 rounded bg-amber-100 text-amber-800 font-sans font-bold">KNOLTA</span>
                                                @endif
                                            </p>
                                            @if($delegateCandidate->groups->isNotEmpty())
                                                <p class="text-[10px] text-slate-500 truncate">{{ $delegateCandidate->groups->pluck('name')->implode(', ') }}</p>
                                            @endif
                                        </div>
                                    </label>
                                @endforeach
                            </div>
                            <div class="flex justify-end">
                                <button type="submit" class="btn-pyc-primary py-1.5 px-4 text-xs">
                                    <x-pyc-icon name="check" class="h-3.5 w-3.5" />
                                    <span>Save KNOLTA Roster Rights</span>
                                </button>
                            </div>
                        @endif
                    </form>
                    <script>
                        window.pycFilterKnoltaDelegates = function (term) {
                            const needle = (term || '').trim().toLowerCase();
                            document.querySelectorAll('#pycKnoltaDelegateList .pyc-delegate-item').forEach(function (el) {
                                const hay = el.getAttribute('data-delegate-search') || '';
                                el.classList.toggle('hidden', needle !== '' && !hay.includes(needle));
                            });
                        };
                    </script>
                </details>
            @endif
        </div>
    @endif

    <!-- Filter Bar -->
    <div class="pyc-card p-4">
        <form method="GET" action="{{ route('roster.index') }}" class="flex flex-wrap items-center gap-3 text-xs">
            <select name="society_id" class="pyc-input w-auto py-1.5 text-xs bg-white">
                <option value="">All Societies / Ministries</option>
                @foreach($societies as $soc)
                    <option value="{{ $soc->id }}" @selected(($filters['society_id'] ?? 0) === $soc->id)>{{ $soc->name }}</option>
                @endforeach
            </select>
            <select name="service_category" class="pyc-input w-auto py-1.5 text-xs bg-white">
                <option value="">All Schedule Types</option>
                <option value="sunday_mass" @selected(($filters['service_category'] ?? '') === 'sunday_mass')>Sunday Mass</option>
                <option value="weekday_mass" @selected(($filters['service_category'] ?? '') === 'weekday_mass')>Weekday Mass</option>
                <option value="special_event" @selected(($filters['service_category'] ?? '') === 'special_event')>Church Event</option>
                <option value="feast_solemnity" @selected(($filters['service_category'] ?? '') === 'feast_solemnity')>Feast / Solemnity</option>
            </select>
            <button type="submit" class="btn-pyc-primary py-1.5 px-4 text-xs">
                <x-pyc-icon name="funnel" class="h-3.5 w-3.5" />
                <span>Filter Roster</span>
            </button>
            @if(($filters['society_id'] ?? 0) > 0 || ($filters['service_category'] ?? '') !== '')
                <a href="{{ route('roster.index') }}" class="font-semibold text-slate-500 hover:text-slate-800">Reset</a>
            @endif
        </form>
    </div>

    <div class="pyc-card overflow-hidden">
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-xs">
                <thead class="bg-slate-50 text-[11px] uppercase tracking-wider text-slate-500 font-bold">
                    <tr>
                        <th class="px-5 py-3 text-left">Date &amp; Type</th>
                        <th class="px-5 py-3 text-left">Mass / Event</th>
                        <th class="px-5 py-3 text-left">Society &amp; Position</th>
                        <th class="px-5 py-3 text-left">Assigned Member</th>
                        <th class="px-5 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($duties as $duty)
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-5 py-3 whitespace-nowrap">
                                <p class="font-mono font-bold text-[#0F2D59]">{{ $duty->service_date->format('D, M j, Y') }}</p>
                                <span class="inline-block mt-0.5 px-2 py-0.5 rounded-full bg-slate-100 text-slate-700 text-[10px] font-bold">
                                    {{ $duty->serviceCategoryLabel() }}
                                </span>
                            </td>
                            <td class="px-5 py-3">
                                <p class="font-bold text-slate-900">{{ $duty->service_title }}</p>
                                @if($duty->event)
                                    <p class="text-[11px] font-semibold text-[#1E549F]">Event: {{ $duty->event->title }}</p>
                                @endif
                                @if($duty->notes)
                                    <p class="text-[11px] text-slate-500">{{ $duty->notes }}</p>
                                @endif
                            </td>
                            <td class="px-5 py-3">
                                @if($duty->society)
                                    <p class="text-[10px] font-extrabold uppercase tracking-wider text-amber-700 mb-0.5">{{ $duty->society->name }}</p>
                                @endif
                                <span class="px-2.5 py-0.5 rounded-full bg-sky-50 border border-sky-200 font-bold text-[#0F2D59]">
                                    {{ $duty->roleLabel() }}
                                </span>
                            </td>
                            <td class="px-5 py-3">
                                <p class="font-bold text-slate-900">{{ $duty->member?->fullName() }}</p>
                                <p class="font-mono text-[10px] text-[#1E549F]">{{ $duty->member?->member_number }}</p>
                            </td>
                            <td class="px-5 py-3 text-right whitespace-nowrap">
                                @php
                                    $canManageRow = $isFullManager || ($isKnoltaOnly && $knoltaSociety && (int) $duty->society_id === (int) $knoltaSociety->id);
                                @endphp
                                @if($canManageRow)
                                    <div class="inline-flex items-center gap-1.5">
                                        <button type="button"
                                                onclick="pycOpenEditDuty(@js(route('roster.update', $duty)), @js($duty->society_id ?? ''), @js($duty->event_id ?? ''), @js($duty->service_date->format('Y-m-d')), @js($duty->service_category ?? 'sunday_mass'), @js($duty->service_title), @js($duty->duty_position ?: $duty->roleLabel()), @js($duty->member_id), @js($duty->notes ?? ''))"
                                                class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-sky-50 border border-sky-200 font-bold text-[#0F2D59] hover:bg-sky-100 cursor-pointer">
                                            <x-pyc-icon name="edit" class="h-3.5 w-3.5" />
                                            <span>Edit</span>
                                        </button>
                                        <form method="POST" action="{{ route('roster.notify', $duty) }}" class="inline">
                                            @csrf
                                            <button type="submit" class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-emerald-50 border border-emerald-200 font-bold text-emerald-800 hover:bg-emerald-100 cursor-pointer">
                                                <x-pyc-icon name="send" class="h-3.5 w-3.5" />
                                                <span>{{ $duty->notified_at ? 'Re-Notify' : 'Notify' }}</span>
                                            </button>
                                        </form>
                                        <form method="POST" action="{{ route('roster.destroy', $duty) }}" class="inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-rose-50 border border-rose-200 font-bold text-rose-700 hover:bg-rose-100 cursor-pointer">
                                                <x-pyc-icon name="trash" class="h-3.5 w-3.5" />
                                                <span>Remove</span>
                                            </button>
                                        </form>
                                    </div>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-10 text-center text-slate-400">No upcoming liturgical or society duties assigned yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        @if($duties->hasPages())
            <div class="px-5 py-3 border-t border-slate-100">{{ $duties->links() }}</div>
        @endif
    </div>

    @if($canManage)
        <div id="pycEditDutyModal"
             onclick="if (event.target === this) this.classList.add('hidden');"
             class="hidden fixed inset-0 z-50 bg-slate-950/60 backdrop-blur-xs p-4 flex items-center justify-center">
            <div class="max-w-lg w-full bg-white rounded-3xl shadow-2xl overflow-hidden">
                <div class="bg-[#0B2545] text-white px-6 py-4 flex items-center justify-between border-b-2 border-[#F5C542]">
                    <h3 class="text-sm font-extrabold">Edit Liturgical Duty Assignment</h3>
                    <button type="button" onclick="document.getElementById('pycEditDutyModal').classList.add('hidden');" class="text-sky-200 hover:text-white cursor-pointer">&times;</button>
                </div>
                <form id="pycEditDutyForm" method="POST" action="" class="p-6 space-y-4 text-xs">
                    @csrf
                    @method('PUT')
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Society / Ministry</label>
                            @if($isKnoltaOnly && $knoltaSociety)
                                <input type="hidden" id="pycEditDutySociety" name="society_id" value="{{ $knoltaSociety->id }}">
                                <input type="text" value="{{ $knoltaSociety->name }}" readonly class="pyc-input py-2 bg-slate-50 text-slate-700 font-semibold cursor-not-allowed">
                            @else
                                <select id="pycEditDutySociety" name="society_id" class="pyc-input py-2 bg-white">
                                    <option value="">Any / General</option>
                                    @foreach($societies as $soc)
                                        <option value="{{ $soc->id }}">{{ $soc->name }}</option>
                                    @endforeach
                                </select>
                            @endif
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Schedule Type</label>
                            <select id="pycEditDutyCat" name="service_category" required class="pyc-input py-2 bg-white">
                                <option value="sunday_mass">Sunday Mass</option>
                                <option value="weekday_mass">Weekday Mass</option>
                                <option value="special_event">Church Event</option>
                                <option value="feast_solemnity">Feast / Solemnity</option>
                            </select>
                        </div>
                    </div>
                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-3">
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Service Date</label>
                            <input type="date" id="pycEditDutyDate" name="service_date" required class="pyc-input py-2">
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Link Event (optional)</label>
                            <select id="pycEditDutyEvent" name="event_id" class="pyc-input py-2 bg-white">
                                <option value="">None</option>
                                @foreach($upcomingEvents as $ev)
                                    <option value="{{ $ev->id }}">{{ $ev->title }}</option>
                                @endforeach
                            </select>
                        </div>
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Duty / Serving Position</label>
                        <select id="pycEditDutyPosition" name="duty_position" required class="pyc-input py-2 bg-white">
                            @foreach($positionCatalog as $groupLabel => $positions)
                                <optgroup label="{{ $groupLabel }}">
                                    @foreach($positions as $pos)
                                        <option value="{{ $pos }}">{{ $pos }}</option>
                                    @endforeach
                                </optgroup>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Mass / Service Title</label>
                        <input type="text" id="pycEditDutyTitle" name="service_title" required class="pyc-input py-2">
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Assigned Youth Member</label>
                        <select id="pycEditDutyMember" name="member_id" required class="pyc-input py-2 bg-white">
                            @foreach($members as $m)
                                <option value="{{ $m->id }}">{{ $m->fullName() }} ({{ $m->member_number }})</option>
                            @endforeach
                        </select>
                    </div>
                    <div>
                        <label class="block font-semibold text-slate-700 mb-1">Notes (optional)</label>
                        <input type="text" id="pycEditDutyNotes" name="notes" class="pyc-input py-2">
                    </div>
                    <div class="flex justify-end gap-2 pt-2 border-t border-slate-100">
                        <button type="button" onclick="document.getElementById('pycEditDutyModal').classList.add('hidden');" class="px-4 py-2 rounded-xl border border-slate-200 font-semibold text-slate-600 cursor-pointer">Cancel</button>
                        <button type="submit" class="btn-pyc-primary py-2 px-5 text-xs">Save Changes</button>
                    </div>
                </form>
            </div>
        </div>
        <script>
            window.pycOpenEditDuty = function (action, societyId, eventId, date, category, title, position, memberId, notes) {
                document.getElementById('pycEditDutyForm').action = action;
                document.getElementById('pycEditDutySociety').value = societyId ? String(societyId) : '';
                document.getElementById('pycEditDutyEvent').value = eventId ? String(eventId) : '';
                document.getElementById('pycEditDutyDate').value = date;
                document.getElementById('pycEditDutyCat').value = category || 'sunday_mass';
                document.getElementById('pycEditDutyTitle').value = title;
                document.getElementById('pycEditDutyPosition').value = position;
                document.getElementById('pycEditDutyMember').value = String(memberId);
                document.getElementById('pycEditDutyNotes').value = notes || '';
                document.getElementById('pycEditDutyModal').classList.remove('hidden');
            };
        </script>
    @endif
@endcomponent
