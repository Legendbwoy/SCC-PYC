@component('layouts.app', [
    'title' => 'Liturgical Duty Roster',
    'heading' => 'Liturgical & Ministry Duty Roster',
    'subheading' => 'Assign Lectors, KNOLTA Altar Servers, Choir Cantors, and Ushers for Sunday Masses, Feast Days, and Youth Events.',
])
    @if($canManage)
        <div class="pyc-card p-6 space-y-4">
            <h2 class="text-base font-extrabold text-slate-900">Assign Ministry Duty</h2>
            <form method="POST" action="{{ route('roster.store') }}" class="grid grid-cols-1 md:grid-cols-12 gap-3.5 items-end">
                @csrf
                <div class="md:col-span-2">
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Service Date *</label>
                    <input type="date" name="service_date" required value="{{ now('Africa/Accra')->next('Sunday')->format('Y-m-d') }}" class="pyc-input py-2 text-xs w-full">
                </div>
                <div class="md:col-span-3">
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Mass / Celebration *</label>
                    <input type="text" name="service_title" required placeholder="Sunday 9:00 AM Youth Mass" class="pyc-input py-2 text-xs w-full">
                </div>
                <div class="md:col-span-3">
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Ministry Role *</label>
                    <select name="role_type" class="pyc-input py-2 text-xs bg-white w-full">
                        <option value="first_reading">First Reading (Lector)</option>
                        <option value="second_reading">Second Reading (Lector)</option>
                        <option value="psalm_cantor">Responsorial Psalm (Cantor)</option>
                        <option value="knolta_server">Altar Service (KNOLTA)</option>
                        <option value="choir">Choir &amp; Liturgical Music</option>
                        <option value="usher">Ushers &amp; Hospitality</option>
                    </select>
                </div>
                <div class="md:col-span-3">
                    <label class="block text-xs font-semibold text-slate-700 mb-1">Member *</label>
                    <select name="member_id" required data-searchable data-search-placeholder="Filter member..." class="pyc-input py-2 text-xs bg-white w-full">
                        <option value="">Select member...</option>
                        @foreach($members as $m)
                            <option value="{{ $m->id }}">{{ $m->fullName() }} ({{ $m->member_number }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="md:col-span-1">
                    <button type="submit" class="btn-pyc-primary w-full py-2 text-xs">
                        <x-pyc-icon name="plus" class="h-3.5 w-3.5" />
                        <span>Assign</span>
                    </button>
                </div>
                <div class="md:col-span-12">
                    <input type="text" name="notes" placeholder="Optional note (e.g. Arrive 30 mins early for rehearsal)" class="pyc-input py-2 text-xs w-full">
                </div>
            </form>
        </div>
    @endif

    <div class="pyc-card overflow-hidden">
        <div class="pyc-card-header flex items-center justify-between">
            <h2 class="text-base font-extrabold text-slate-900">Upcoming Roster Schedule</h2>
            <a href="{{ route('readings') }}" class="text-xs font-bold text-[#1E549F] hover:underline">View Daily Readings &rarr;</a>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200/80 text-xs">
                <thead class="pyc-thead">
                    <tr>
                        <th class="px-5 py-3 text-left">Date</th>
                        <th class="px-5 py-3 text-left">Mass / Event</th>
                        <th class="px-5 py-3 text-left">Ministry Role</th>
                        <th class="px-5 py-3 text-left">Assigned Member</th>
                        <th class="px-5 py-3 text-right">Actions</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($duties as $duty)
                        <tr class="hover:bg-slate-50/70">
                            <td class="px-5 py-3 font-mono font-bold text-[#0F2D59] whitespace-nowrap">
                                {{ $duty->service_date->format('D, M j, Y') }}
                            </td>
                            <td class="px-5 py-3">
                                <p class="font-bold text-slate-900">{{ $duty->service_title }}</p>
                                @if($duty->notes)
                                    <p class="text-[11px] text-slate-500">{{ $duty->notes }}</p>
                                @endif
                            </td>
                            <td class="px-5 py-3">
                                <span class="px-2.5 py-0.5 rounded-full bg-sky-50 border border-sky-200 font-bold text-[#0F2D59]">
                                    {{ $duty->roleLabel() }}
                                </span>
                            </td>
                            <td class="px-5 py-3">
                                <p class="font-bold text-slate-900">{{ $duty->member?->fullName() }}</p>
                                <p class="font-mono text-[10px] text-[#1E549F]">{{ $duty->member?->member_number }}</p>
                            </td>
                            <td class="px-5 py-3 text-right whitespace-nowrap">
                                @if($canManage)
                                    <div class="inline-flex items-center gap-1.5">
                                        <button type="button"
                                                onclick="pycOpenEditDuty(@js(route('roster.update', $duty)), @js($duty->service_date->format('Y-m-d')), @js($duty->service_title), @js($duty->role_type), @js($duty->member_id), @js($duty->notes ?? ''))"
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
                            <td colspan="5" class="px-5 py-10 text-center text-slate-400">No upcoming liturgical duties assigned yet.</td>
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
                            <label class="block font-semibold text-slate-700 mb-1">Service Date</label>
                            <input type="date" id="pycEditDutyDate" name="service_date" required class="pyc-input py-2">
                        </div>
                        <div>
                            <label class="block font-semibold text-slate-700 mb-1">Ministry Role</label>
                            <select id="pycEditDutyRole" name="role_type" required class="pyc-input py-2 bg-white">
                                <option value="first_reading">First Reading (Lector)</option>
                                <option value="second_reading">Second Reading (Lector)</option>
                                <option value="psalm_cantor">Responsorial Psalm / Cantor</option>
                                <option value="knolta_server">KNOLTA Altar Server</option>
                                <option value="choir">Choir &amp; Liturgical Music</option>
                                <option value="usher">Youth Usher / Host</option>
                            </select>
                        </div>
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
            window.pycOpenEditDuty = function (action, date, title, role, memberId, notes) {
                document.getElementById('pycEditDutyForm').action = action;
                document.getElementById('pycEditDutyDate').value = date;
                document.getElementById('pycEditDutyTitle').value = title;
                document.getElementById('pycEditDutyRole').value = role;
                document.getElementById('pycEditDutyMember').value = String(memberId);
                document.getElementById('pycEditDutyNotes').value = notes || '';
                document.getElementById('pycEditDutyModal').classList.remove('hidden');
            };
        </script>
    @endif
@endcomponent
