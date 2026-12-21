@component('layouts.app', [
    'title' => 'Accounting Ledger',
    'heading' => 'Double-Entry Accounting Ledger & Trial Balance',
    'subheading' => 'Immutable integer-pesewas journals governed solely by AccountingPostingService.',
])
    <!-- Ledger Summary Cards -->
    <div class="pyc-snap-grid grid-cols-1 sm:grid sm:grid-cols-2 xl:grid-cols-4 gap-4">
        <div class="pyc-kpi-blue">
            <p class="text-xs font-medium text-slate-500">Trial Balance Debits</p>
            <p class="mt-1.5 text-2xl font-extrabold text-slate-900">{{ $trialBalance['total_debit_formatted'] }}</p>
            <p class="mt-1 text-xs text-emerald-700 font-bold">
                {{ $trialBalance['is_balanced'] ? 'Balanced (Debits == Credits)' : 'Imbalance Detected' }}
            </p>
        </div>

        <div class="pyc-kpi-green">
            <p class="text-xs font-medium text-slate-500">YTD Recognized Income</p>
            <p class="mt-1.5 text-2xl font-extrabold text-emerald-700">GHS {{ $incomeStatement['total_income']['formatted_amount'] }}</p>
            <p class="mt-1 text-xs font-semibold text-emerald-700">Cash-basis posted income</p>
        </div>

        <div class="pyc-kpi-amber">
            <p class="text-xs font-medium text-slate-500">YTD Posted Expenses</p>
            <p class="mt-1.5 text-2xl font-extrabold text-rose-700">GHS {{ $incomeStatement['total_expenses']['formatted_amount'] }}</p>
            <p class="mt-1 text-xs font-semibold text-amber-700">Dual-authorized disbursements</p>
        </div>

        <div class="pyc-kpi-purple">
            <p class="text-xs font-medium text-slate-500">Net YTD Surplus / Deficit</p>
            <p class="mt-1.5 text-2xl font-extrabold text-slate-900">GHS {{ $incomeStatement['net_surplus']['formatted_amount'] }}</p>
            <p class="mt-1 text-xs font-semibold text-violet-700">Derived strictly from journal lines</p>
        </div>
    </div>

    @can('accounting.post')
        <div class="pyc-card p-4 sm:p-6">
            <div class="flex flex-wrap items-center justify-between gap-2 sm:mb-4">
                <div>
                    <h2 class="text-base font-extrabold text-slate-900">Cash-to-Bank Deposit Transfer (1010 &rarr; 1020)</h2>
                    <p class="hidden sm:block text-xs text-slate-500">Record physical cash banked into the CYC Bank Account to keep Cash in Hand &amp; Bank Book reconciled.</p>
                </div>
                <button type="button"
                        onclick="document.getElementById('pycCashDepositForm')?.classList.toggle('hidden')"
                        class="sm:hidden pyc-tap px-3 py-1.5 rounded-xl bg-[#0F2D59] text-white text-xs font-bold cursor-pointer">
                    + Deposit
                </button>
            </div>
            <form id="pycCashDepositForm" method="POST" action="{{ route('accounting.cash-deposit') }}" class="hidden sm:grid grid-cols-1 sm:grid-cols-4 gap-4 mt-3 sm:mt-0">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-slate-700">Deposit Amount (GHS)</label>
                    <input type="text" name="amount_ghs" required placeholder="500.00" class="mt-1 block w-full rounded-xl border border-slate-300 px-3 py-2 text-sm font-mono">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700">Deposit Date</label>
                    <input type="date" name="deposit_date" value="{{ now()->toDateString() }}" max="{{ now()->toDateString() }}" required class="mt-1 block w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700">Bank Slip / Ref (Optional)</label>
                    <input type="text" name="slip_reference" placeholder="DEP-2026-001" class="mt-1 block w-full rounded-xl border border-slate-300 px-3 py-2 text-sm font-mono">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700">Notes (Optional)</label>
                    <input type="text" name="notes" placeholder="Weekly cash banking" class="mt-1 block w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div class="sm:col-span-4 flex justify-end">
                    <button type="submit" class="btn-pyc-primary py-2 px-5 text-xs">
                        Post Cash Deposit to Ledger
                    </button>
                </div>
            </form>
        </div>
    @endcan

    <!-- Trial Balance + Calendar Financial Periods -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="pyc-card overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-100">
                <h2 class="text-base font-extrabold text-slate-900">Live Trial Balance (as of {{ $trialBalance['as_of'] }})</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200/80 text-xs">
                    <thead class="bg-slate-50/80 uppercase text-slate-500">
                        <tr>
                            <th class="px-5 py-3 text-left font-semibold">Code / Account</th>
                            <th class="px-5 py-3 text-right font-semibold">Debit</th>
                            <th class="px-5 py-3 text-right font-semibold">Credit</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($trialBalance['accounts'] as $row)
                            <tr class="hover:bg-slate-50/60">
                                <td class="px-5 py-2.5">
                                    <span class="font-mono font-bold text-[#1E549F]">{{ $row['code'] }}</span> — {{ $row['name'] }}
                                </td>
                                <td class="px-5 py-2.5 text-right font-mono">{{ $row['debit_pesewas'] > 0 ? $row['debit_formatted'] : '—' }}</td>
                                <td class="px-5 py-2.5 text-right font-mono">{{ $row['credit_pesewas'] > 0 ? $row['credit_formatted'] : '—' }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="3" class="px-5 py-8 text-center text-slate-400">No posted journal lines yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>

        <div class="pyc-card overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-100">
                <h2 class="text-base font-extrabold text-slate-900">Calendar Financial Periods</h2>
            </div>
            <div class="max-h-80 overflow-y-auto divide-y divide-slate-100 text-xs">
                @foreach($periods as $period)
                    <div class="px-5 py-3 flex items-center justify-between hover:bg-slate-50/60">
                        <div>
                            <span class="font-mono font-bold text-slate-900">{{ $period->period_key }}</span>
                            <span class="ml-2 text-slate-500 capitalize">({{ $period->period_type }})</span>
                        </div>
                        <div class="flex items-center gap-2">
                            <span class="px-2.5 py-0.5 rounded-full font-bold {{ $period->status === 'open' ? 'bg-emerald-50 text-emerald-700' : 'bg-slate-200 text-slate-700' }}">
                                {{ $period->status }}
                            </span>
                            @if($period->status === 'open' && auth()->user()->can('accounting.close_period'))
                                <form method="POST"
                                      action="{{ route('accounting.periods.close', $period) }}"
                                      data-swal-confirm="Close financial period {{ $period->period_key }}? No new journals can be posted to a closed period."
                                      data-swal-title="Close Financial Period"
                                      data-swal-confirm-text="Yes, Close Period"
                                      data-swal-variant="danger">
                                    @csrf
                                    <button type="submit" class="inline-flex items-center gap-1 text-[11px] font-bold text-rose-700 hover:underline cursor-pointer"><x-pyc-icon name="lock" class="h-3 w-3" /><span>Close</span></button>
                                </form>
                            @endif
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>

    <div class="pyc-card p-6 space-y-5">
        <div>
            <h2 class="text-base font-extrabold text-slate-900">Bank account reconciliation</h2>
            <p class="mt-1 text-xs text-slate-600">Compare a statement closing balance with posted ledger activity through that date. A variance stays open until corrected ledger entries make the balances agree.</p>
        </div>
        <form method="POST" action="{{ route('accounting.reconciliations.store') }}" class="grid grid-cols-1 md:grid-cols-5 gap-3 items-end">
            @csrf
            <label class="text-xs font-semibold text-slate-700">Ledger account
                <select name="financial_account_id" required class="pyc-input mt-1">
                    @foreach($bankAccounts as $account)
                        <option value="{{ $account->id }}">{{ $account->code }} — {{ $account->name }}</option>
                    @endforeach
                </select>
            </label>
            <label class="text-xs font-semibold text-slate-700">Statement date
                <input type="date" name="statement_date" required max="{{ now()->toDateString() }}" value="{{ now()->toDateString() }}" class="pyc-input mt-1">
            </label>
            <label class="text-xs font-semibold text-slate-700">Statement balance (GHS)
                <input name="statement_balance_ghs" inputmode="decimal" pattern="\d+(\.\d{1,2})?" required class="pyc-input mt-1" placeholder="0.00">
            </label>
            <label class="text-xs font-semibold text-slate-700">Notes
                <input name="notes" maxlength="2000" class="pyc-input mt-1" placeholder="Statement reference">
            </label>
            <button class="btn-pyc-primary">Reconcile</button>
        </form>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-xs">
                <thead><tr class="text-left text-slate-500"><th class="py-2 pr-4">Date / account</th><th class="py-2 pr-4">Statement</th><th class="py-2 pr-4">Ledger</th><th class="py-2 pr-4">Variance</th><th class="py-2 pr-4">Status</th><th class="py-2">Action</th></tr></thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($reconciliations as $reconciliation)
                        <tr>
                            <td class="py-2 pr-4">{{ $reconciliation->statement_date->toDateString() }} · {{ $reconciliation->account->code }} {{ $reconciliation->account->name }}</td>
                            <td class="py-2 pr-4">{{ \App\Support\Shared\Money::fromPesewas($reconciliation->statement_balance_pesewas)->format() }}</td>
                            <td class="py-2 pr-4">{{ \App\Support\Shared\Money::fromPesewas($reconciliation->ledger_balance_pesewas)->format() }}</td>
                            <td class="py-2 pr-4">{{ \App\Support\Shared\Money::fromPesewas($reconciliation->statement_balance_pesewas - $reconciliation->ledger_balance_pesewas)->format() }}</td>
                            <td class="py-2 pr-4 font-bold {{ $reconciliation->status === 'reconciled' ? 'text-emerald-700' : 'text-amber-700' }}">{{ ucfirst($reconciliation->status) }}</td>
                            <td class="py-2">
                                @if($reconciliation->status !== 'reconciled' && auth()->user()->can('accounting.post'))
                                    <form method="POST" action="{{ route('accounting.reconciliations.refresh', $reconciliation) }}">@csrf<button class="inline-flex items-center gap-1 font-bold text-[#1E549F] hover:underline cursor-pointer"><x-pyc-icon name="refresh" class="h-3 w-3" /><span>Recheck</span></button></form>
                                @else
                                    <span class="text-slate-400">Locked</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="py-5 text-center text-slate-400">No reconciliation records yet.</td></tr>
                    @endforelse
                </tbody>
            </table>
            <div class="mt-3">{{ $reconciliations->links() }}</div>
        </div>
    </div>

    <!-- Immutable Posted Journals -->
    <div class="pyc-card overflow-hidden">
        <div class="px-6 py-4 border-b border-slate-100">
            <h2 class="text-base font-extrabold text-slate-900">Immutable Posted Journal Entries</h2>
        </div>
        <div class="divide-y divide-slate-200/80">
            @forelse($journals as $jrn)
                <div class="p-5 space-y-3 text-xs">
                    <div class="flex flex-wrap items-center justify-between gap-2">
                        <div>
                            <span class="font-mono font-bold text-[#1E549F]">{{ $jrn->journal_number }}</span>
                            <span class="ml-2 text-slate-500">{{ $jrn->entry_date->format('d M Y') }}</span>
                            <p class="font-semibold text-slate-900 mt-0.5">{{ $jrn->narration }}</p>
                        </div>
                        <div>
                            @if($jrn->reversingEntry)
                                <span class="px-2.5 py-1 rounded-lg bg-rose-50 text-rose-700 font-bold">Reversed by {{ $jrn->reversingEntry->journal_number }}</span>
                            @elseif($jrn->reversal_of_journal_id)
                                <span class="px-2.5 py-1 rounded-lg bg-amber-50 text-amber-800 font-bold">Reversing Entry</span>
                            @elseif(auth()->user()->can('accounting.reverse'))
                                <form method="POST"
                                      action="{{ route('accounting.journals.reverse', $jrn) }}"
                                      class="flex items-center gap-1.5"
                                      data-swal-reject="true"
                                      data-swal-title="Reverse Journal {{ $jrn->journal_number }}"
                                      data-swal-text="This will post an immutable contra-entry reversing {{ $jrn->journal_number }}. Please state the reason."
                                      data-swal-confirm-text="Post Reversal Entry">
                                    @csrf
                                    <input type="text" name="reason" placeholder="Reversal reason..." class="rounded-lg border border-slate-300 px-2.5 py-1 text-xs">
                                    <button type="submit" class="inline-flex items-center gap-1 rounded-lg bg-rose-600 px-3 py-1 font-bold text-white hover:bg-rose-700 cursor-pointer"><x-pyc-icon name="reverse" class="h-3 w-3" /><span>Reverse</span></button>
                                </form>
                            @endif
                        </div>
                    </div>

                    <div class="grid grid-cols-1 sm:grid-cols-2 gap-2 bg-slate-50/80 p-3.5 rounded-xl border border-slate-100">
                        @foreach($jrn->lines as $line)
                            <div class="flex justify-between font-mono">
                                <span>{{ $line->account?->code }} {{ $line->account?->name }}</span>
                                <span class="font-semibold">
                                    @if($line->debit_pesewas > 0)
                                        Dr {{ \App\Support\Shared\Money::fromPesewas($line->debit_pesewas)->format() }}
                                    @else
                                        Cr {{ \App\Support\Shared\Money::fromPesewas($line->credit_pesewas)->format() }}
                                    @endif
                                </span>
                            </div>
                        @endforeach
                    </div>
                </div>
            @empty
                <div class="p-10 text-center text-sm text-slate-400">No journals posted yet.</div>
            @endforelse
        </div>
        <div class="px-6 py-3 border-t border-slate-100">
            {{ $journals->links() }}
        </div>
    </div>
@endcomponent
