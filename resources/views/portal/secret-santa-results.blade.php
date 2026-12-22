@component('layouts.app', [
    'title' => 'Secret Santa Results',
    'heading' => 'CYC Secret Santa Pairings',
    'subheading' => 'Complete officer & admin overview of who is gifting who.',
])
    <!-- Admin / Officer Schedule & End Controls -->
    <div class="pyc-card p-5 space-y-4">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <div class="flex items-center gap-2">
                    <h2 class="text-sm font-extrabold text-[#0B2545]">Secret Santa Schedule &amp; Availability</h2>
                    @if(!$santaEnabled)
                        <span class="px-2.5 py-0.5 rounded-full bg-rose-100 text-rose-700 text-[10px] font-extrabold uppercase">Ended &amp; Hidden</span>
                    @elseif($isVotingOpen)
                        <span class="px-2.5 py-0.5 rounded-full bg-emerald-100 text-emerald-800 text-[10px] font-extrabold uppercase">Active &bull; Draws Open</span>
                    @else
                        <span class="px-2.5 py-0.5 rounded-full bg-amber-100 text-amber-800 text-[10px] font-extrabold uppercase">Draws Closed &bull; Receipt Mode</span>
                    @endif
                </div>
                <p class="text-[11px] text-slate-500 mt-0.5">Configure draw closing &amp; receipt dates, close draws early, or end Secret Santa completely so it no longer appears for draws.</p>
            </div>

            <div class="flex flex-wrap items-center gap-2">
                @if($santaEnabled)
                    <form method="POST" action="{{ route('secret-santa.config') }}"
                          data-swal-confirm="End Secret Santa now? The floating Santa button, draws, and dashboard banner will be hidden from all members and guests."
                          data-swal-title="End Secret Santa"
                          data-swal-confirm-text="Yes, End & Hide"
                          data-swal-variant="danger">
                        @csrf
                        <input type="hidden" name="config_action" value="end_completely">
                        <button type="submit" class="px-3.5 py-2 rounded-xl bg-rose-600 hover:bg-rose-700 text-white text-xs font-extrabold cursor-pointer">
                            End &amp; Hide Secret Santa
                        </button>
                    </form>
                @else
                    <form method="POST" action="{{ route('secret-santa.config') }}">
                        @csrf
                        <input type="hidden" name="config_action" value="reopen">
                        <button type="submit" class="px-3.5 py-2 rounded-xl bg-emerald-600 hover:bg-emerald-700 text-white text-xs font-extrabold cursor-pointer">
                            Re-enable Secret Santa
                        </button>
                    </form>
                @endif
            </div>
        </div>

        <form method="POST" action="{{ route('secret-santa.config') }}" class="grid grid-cols-1 sm:grid-cols-4 gap-3 pt-3 border-t border-slate-100 text-xs items-end">
            @csrf
            <input type="hidden" name="config_action" value="save">
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Draws Close At</label>
                <input type="datetime-local" name="voting_closes_at" value="{{ $votingClosesAt->format('Y-m-d\TH:i') }}" required class="pyc-input py-2 w-full">
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Receipts &amp; Scan Open At</label>
                <input type="datetime-local" name="receipt_opens_at" value="{{ $receiptOpensAt->format('Y-m-d\TH:i') }}" required class="pyc-input py-2 w-full">
            </div>
            <div class="space-y-1.5 pb-1">
                <label class="flex items-center gap-2 font-semibold text-slate-700 cursor-pointer">
                    <input type="checkbox" name="santa_enabled" value="1" @checked($santaEnabled) class="rounded border-slate-300 text-[#0F2D59]">
                    <span>Show Secret Santa</span>
                </label>
                <label class="flex items-center gap-2 font-semibold text-slate-700 cursor-pointer">
                    <input type="checkbox" name="draws_closed" value="1" @checked($drawsManuallyClosed) class="rounded border-slate-300 text-rose-600">
                    <span>Close Draws Now</span>
                </label>
            </div>
            <div class="flex justify-end">
                <button type="submit" class="btn-pyc-primary py-2.5 px-5 text-xs w-full sm:w-auto">
                    Save Schedule
                </button>
            </div>
        </form>
    </div>

    <!-- Officer Testing / Demo Controls (Bypasses Timeline) -->
    <div class="pyc-card p-4 sm:p-5 border-l-4 border-l-[#0F2D59] flex flex-wrap items-center justify-between gap-3">
        <div>
            <p class="text-xs font-extrabold text-[#0B2545]">Officer Sandbox Demo (No Real Data Affected)</p>
            <p class="text-[11px] text-slate-500">Test the Draw flow and Receipt &amp; Camera Scanner using fictional sample data — zero real users shown and nothing is saved.</p>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            <button type="button" onclick="window.pycOpenSecretSantaDemo && window.pycOpenSecretSantaDemo('draw')"
                    class="px-3.5 py-2 rounded-xl bg-[#0F2D59] text-white text-xs font-extrabold hover:bg-[#1E549F] cursor-pointer">
                Test Draw Flow
            </button>
            <button type="button" onclick="window.pycOpenSecretSantaDemo && window.pycOpenSecretSantaDemo('receipt')"
                    class="px-3.5 py-2 rounded-xl bg-gradient-to-r from-[#991B1B] to-[#14532D] text-[#F5C542] text-xs font-extrabold cursor-pointer">
                Test Receipt &amp; Camera Scan
            </button>
        </div>
    </div>

    <!-- Summary KPIs -->
    <div class="grid grid-cols-1 sm:grid-cols-3 gap-4">
        <div class="pyc-card p-4 border-t-4 border-t-[#991B1B]">
            <p class="text-[10px] font-extrabold uppercase tracking-wider text-slate-500">Total Participants</p>
            <p class="mt-1 text-2xl font-extrabold text-[#0B2545]">{{ number_format($totalCount) }}</p>
        </div>
        <div class="pyc-card p-4 border-t-4 border-t-emerald-600">
            <p class="text-[10px] font-extrabold uppercase tracking-wider text-slate-500">Completed Draws</p>
            <p class="mt-1 text-2xl font-extrabold text-emerald-700">{{ number_format($drawnCount) }}</p>
        </div>
        <div class="pyc-card p-4 border-t-4 border-t-amber-500">
            <p class="text-[10px] font-extrabold uppercase tracking-wider text-slate-500">Awaiting Draw</p>
            <p class="mt-1 text-2xl font-extrabold text-amber-700">{{ number_format($pendingCount) }}</p>
        </div>
    </div>

    <!-- Search & Pairings Table -->
    <div class="pyc-card overflow-hidden">
        <div class="p-4 sm:p-5 border-b border-slate-100 flex flex-wrap items-center justify-between gap-3">
            <h2 class="text-sm sm:text-base font-extrabold text-[#0B2545]">All Secret Santa Matches ({{ $totalCount }})</h2>
            <input type="search" id="pycSantaResultsSearch" oninput="pycFilterSantaResults()"
                   placeholder="Search gifter, recipient, phone, or #number..."
                   class="pyc-input py-1.5 text-xs w-full sm:w-72">
        </div>

        <div class="overflow-x-auto">
            <table class="min-w-full text-xs">
                <thead class="pyc-thead">
                    <tr>
                        <th class="px-4 py-3 text-left font-bold">#</th>
                        <th class="px-4 py-3 text-left font-bold">QR Receipt</th>
                        <th class="px-4 py-3 text-left font-bold">Gifter (Secret Santa)</th>
                        <th class="px-4 py-3 text-left font-bold">Phone</th>
                        <th class="px-4 py-3 text-left font-bold">Gifting To (Recipient)</th>
                        <th class="px-4 py-3 text-left font-bold">Status</th>
                        <th class="px-4 py-3 text-left font-bold">Drawn At</th>
                        <th class="px-4 py-3 text-right font-bold">Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($entries as $entry)
                        @php
                            $recipient = $entry->assignedEntry;
                            $searchStr = strtolower(
                                $entry->full_name.' '.$entry->phone_display.' #'.$entry->chosen_number.' '
                                .($recipient ? $recipient->full_name.' #'.$recipient->chosen_number : 'pending')
                            );
                        @endphp
                        <tr data-santa-row="{{ $searchStr }}" class="hover:bg-slate-50/70">
                            <td class="px-4 py-3 font-mono font-extrabold text-[#991B1B]">#{{ $entry->chosen_number }}</td>
                            <td class="px-4 py-3 font-mono text-[11px] font-bold text-[#0F2D59]">{{ $entry->qr_code }}</td>
                            <td class="px-4 py-3 font-bold text-[#0B2545]">{{ $entry->full_name }}</td>
                            <td class="px-4 py-3 font-mono text-slate-600">{{ $entry->phone_display }}</td>
                            <td class="px-4 py-3">
                                @if($recipient)
                                    <span class="font-extrabold text-emerald-700">{{ $recipient->full_name }}</span>
                                    <span class="ml-1 font-mono text-[10px] px-1.5 py-0.5 rounded bg-emerald-50 border border-emerald-200 text-emerald-800">#{{ $recipient->chosen_number }}</span>
                                @else
                                    <span class="text-slate-400 italic">Not drawn yet</span>
                                @endif
                            </td>
                            <td class="px-4 py-3">
                                @if($recipient)
                                    <span class="px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-800 text-[10px] font-extrabold uppercase">Matched</span>
                                @else
                                    <span class="px-2 py-0.5 rounded-full bg-amber-100 text-amber-800 text-[10px] font-extrabold uppercase">Pending</span>
                                @endif
                            </td>
                            <td class="px-4 py-3 text-slate-500">
                                {{ $entry->drawn_at?->timezone('Africa/Accra')->format('d M Y, g:i A') ?? '—' }}
                            </td>
                            <td class="px-4 py-3 text-right">
                                <form method="POST" action="{{ route('secret-santa.results.destroy', $entry) }}"
                                      data-swal-confirm="Remove {{ $entry->full_name }} (#{{ $entry->chosen_number }}) from Secret Santa? Their number and any matched card will become available again."
                                      data-swal-title="Revert & Remove Entry"
                                      data-swal-variant="danger">
                                    @csrf
                                    @method('DELETE')
                                    <button type="submit"
                                            class="px-2.5 py-1 rounded-lg border border-rose-200 bg-rose-50 text-rose-700 text-[11px] font-bold hover:bg-rose-100 cursor-pointer">
                                        Revert / Remove
                                    </button>
                                </form>
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-10 text-center text-xs text-slate-400">
                                No Secret Santa participants yet.
                            </td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <script>
        window.pycFilterSantaResults = function () {
            const q = (document.getElementById('pycSantaResultsSearch')?.value || '').trim().toLowerCase();
            document.querySelectorAll('[data-santa-row]').forEach(function (row) {
                const hay = row.getAttribute('data-santa-row') || '';
                row.classList.toggle('hidden', q !== '' && !hay.includes(q));
            });
        };
    </script>
@endcomponent
