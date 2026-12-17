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
                    <select name="member_id" required class="pyc-input py-2 text-xs bg-white w-full">
                        <option value="">Select member...</option>
                        @foreach($members as $m)
                            <option value="{{ $m->id }}">{{ $m->fullName() }} ({{ $m->member_number }})</option>
                        @endforeach
                    </select>
                </div>
                <div class="md:col-span-1">
                    <button type="submit" class="btn-pyc-primary w-full py-2 text-xs">Assign</button>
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
                                    <div class="inline-flex items-center gap-2">
                                        <form method="POST" action="{{ route('roster.notify', $duty) }}" class="inline">
                                            @csrf
                                            <button type="submit" class="px-2.5 py-1 rounded-lg bg-emerald-50 border border-emerald-200 font-bold text-emerald-800 hover:bg-emerald-100 cursor-pointer">
                                                {{ $duty->notified_at ? 'Re-Notify' : 'Notify' }}
                                            </button>
                                        </form>
                                        <form method="POST" action="{{ route('roster.destroy', $duty) }}" class="inline">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="px-2.5 py-1 rounded-lg bg-rose-50 border border-rose-200 font-bold text-rose-700 hover:bg-rose-100 cursor-pointer">
                                                Remove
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
@endcomponent
