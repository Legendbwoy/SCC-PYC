@component('layouts.app', [
    'title' => 'Payments & Receipts',
    'heading' => 'Payments, Cash Approvals & Official Receipts',
    'subheading' => 'Paystack online payments, dual-authorized manual cash collection, settlement reconciliation, and official receipts.',
])
    <!-- Top Summary & Actions -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="pyc-kpi-green flex flex-col justify-between">
            <div>
                <div class="h-10 w-10 rounded-xl bg-emerald-100 text-emerald-600 flex items-center justify-center mb-3">
                    <svg class="h-5.5 w-5.5" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2"><path stroke-linecap="round" stroke-linejoin="round" d="M2.25 18.75a60.07 60.07 0 0 1 15.797 2.101c.727.198 1.453-.342 1.453-1.096V18.75M3.75 4.5v.75A.75.75 0 0 1 3 6h-.75m0 0v-.375c0-.621.504-1.125 1.125-1.125H20.25M2.25 6v9"/></svg>
                </div>
                <p class="text-xs font-medium text-slate-500">Total Posted Collections</p>
                <p class="mt-1 text-3xl font-extrabold text-emerald-800">{{ $postedTotal->format() }}</p>
            </div>
            <p class="mt-3 text-xs font-semibold text-emerald-700">
                {{ $awaitingApproval->count() }} cash payment(s) awaiting independent approval
            </p>
        </div>

        @can('payments.record_cash')
            <div class="pyc-card p-4 sm:p-6">
                <div class="flex flex-wrap items-center justify-between gap-2 sm:mb-3">
                    <div class="flex flex-wrap items-center gap-2">
                        <h2 class="text-sm font-extrabold text-slate-900">Record Manual Cash Payment</h2>
                        @isset($minimumPayment)
                            <span class="px-2.5 py-0.5 rounded-full bg-sky-50 border border-sky-200 text-[10px] font-extrabold text-[#0F2D59]">
                                Min: {{ $minimumPayment->format() }}
                            </span>
                        @endisset
                    </div>
                    <button type="button"
                            onclick="document.getElementById('pycRecordCashForm')?.classList.toggle('hidden')"
                            class="sm:hidden pyc-tap px-3 py-1.5 rounded-xl bg-[#0F2D59] text-white text-xs font-bold cursor-pointer">
                        + Record Cash
                    </button>
                </div>
                <form id="pycRecordCashForm"
                      method="POST"
                      action="{{ route('payments.cash.store') }}"
                      class="hidden sm:block space-y-3 mt-3 sm:mt-0"
                      data-swal-confirm="Record this manual cash payment and queue it for independent second-officer approval?"
                      data-swal-title="Record Manual Cash Payment"
                      data-swal-confirm-text="Yes, Record Cash"
                      data-swal-variant="primary">
                    @csrf
                    <label class="flex items-center gap-2 rounded-xl border border-slate-200 bg-slate-50/70 px-3 py-2 text-xs font-semibold text-slate-700 cursor-pointer">
                        <input type="checkbox" id="pycCashAnonymousToggle" name="is_anonymous" value="1"
                               onchange="const s = document.getElementById('pycCashMemberSelect'); s.disabled = this.checked; s.required = !this.checked; if(this.checked) s.value='';"
                               class="rounded border-slate-300 text-[#0F2D59]">
                        <span>Anonymous / Non-Member Payment</span>
                    </label>
                    <select id="pycCashMemberSelect" name="member_id" required class="pyc-input py-2 text-xs bg-white disabled:opacity-50">
                        <option value="">— Select Approved Member —</option>
                        @foreach($activeMembers as $m)
                            <option value="{{ $m->id }}">{{ $m->member_number }} — {{ $m->fullName() }}</option>
                        @endforeach
                    </select>
                    <div class="grid grid-cols-2 gap-2">
                        <input type="text" name="amount_ghs" required placeholder="Amount GHS (e.g. 10.00)"
                               class="pyc-input py-2 text-xs font-mono">
                        <input type="text" name="notes" placeholder="Cash book ref / note"
                               class="pyc-input py-2 text-xs">
                    </div>
                    <button type="submit" class="btn-pyc-primary w-full py-2 text-xs">
                        Record Cash (Awaits Independent Approval)
                    </button>
                </form>
            </div>
        @endcan

        @can('accounting.post')
            <div class="pyc-card p-6">
                <h2 class="text-sm font-extrabold text-slate-900 mb-3">Record Paystack Bank Settlement</h2>
                <form method="POST" action="{{ route('payments.settlements.store') }}" class="space-y-2.5">
                    @csrf
                    <div class="grid grid-cols-2 gap-2">
                        <input type="text" name="provider_settlement_reference" required placeholder="Settlement Ref"
                               class="pyc-input py-2 text-xs font-mono">
                        <input type="date" name="settlement_date" value="{{ now()->toDateString() }}" required
                               class="pyc-input py-2 text-xs">
                    </div>
                    <div class="grid grid-cols-2 gap-2">
                        <input type="text" name="gross_ghs" required placeholder="Gross GHS"
                               class="pyc-input py-2 text-xs font-mono">
                        <input type="text" name="fee_ghs" required value="0.00" placeholder="Fee GHS"
                               class="pyc-input py-2 text-xs font-mono">
                    </div>
                    <button type="submit" class="btn-pyc-outline w-full py-2 text-xs">
                        Post Settlement to Bank &amp; Clearing
                    </button>
                </form>
            </div>
        @endcan
    </div>

    <!-- Maker-Checker Cash Approval Queue -->
    @if($awaitingApproval->isNotEmpty())
        <div class="rounded-2xl bg-amber-50/90 border border-amber-200 p-5 space-y-3">
            <h2 class="text-sm font-extrabold text-amber-950">Cash Payments Awaiting Independent Approval (Maker-Checker)</h2>
            <div class="space-y-2">
                @foreach($awaitingApproval as $pendingCash)
                    @php
                        $canEditOrRetract = (int) auth()->id() === (int) $pendingCash->recorded_by
                            || auth()->user()?->can('settings.manage');
                    @endphp
                    <div class="p-4 rounded-xl bg-white border border-amber-200 space-y-3 text-xs">
                        <div class="flex flex-wrap items-center justify-between gap-3">
                            <div>
                                <p class="font-bold text-slate-900">{{ $pendingCash->reference }} &bull; {{ $pendingCash->amountMoney()->format() }}</p>
                                <p class="text-slate-600">Member: {{ $pendingCash->member?->fullName() ?? 'Anonymous Donor' }} ({{ $pendingCash->member?->member_number ?? 'ANONYMOUS' }}) &bull; Recorded by: <strong>{{ $pendingCash->recorder?->name }}</strong></p>
                                @if($pendingCash->notes)
                                    <p class="mt-0.5 text-[11px] text-slate-500">Notes: {{ $pendingCash->notes }}</p>
                                @endif
                            </div>
                            <div class="flex flex-wrap items-center gap-2">
                                @if(auth()->user()->can('payments.approve') && (int) auth()->id() !== (int) $pendingCash->recorded_by)
                                    <form method="POST"
                                          action="{{ route('payments.approve', $pendingCash) }}"
                                          data-swal-confirm="Approve and post cash payment {{ $pendingCash->reference }} ({{ $pendingCash->amountMoney()->format() }}) to the general ledger?"
                                          data-swal-title="Approve Cash Collection"
                                          data-swal-confirm-text="Yes, Approve & Post"
                                          data-swal-variant="approve">
                                        @csrf
                                        <button type="submit" class="inline-flex items-center gap-1 rounded-lg bg-emerald-600 px-3 py-1.5 font-bold text-white hover:bg-emerald-700 cursor-pointer"><x-pyc-icon name="check" /><span>Approve &amp; Post</span></button>
                                    </form>
                                    <form method="POST"
                                          action="{{ route('payments.reject', $pendingCash) }}"
                                          class="flex items-center gap-1"
                                          data-swal-reject="true"
                                          data-swal-title="Reject Cash Collection"
                                          data-swal-text="Provide a reason for rejecting cash payment {{ $pendingCash->reference }} ({{ $pendingCash->amountMoney()->format() }})."
                                          data-swal-confirm-text="Reject Payment">
                                        @csrf
                                        <input type="text" name="reason" placeholder="Reject reason (optional inline)" class="rounded-lg border border-slate-300 px-2.5 py-1 text-xs">
                                        <button type="submit" class="inline-flex items-center gap-1 rounded-lg bg-rose-600 px-3 py-1.5 font-bold text-white hover:bg-rose-700 cursor-pointer"><x-pyc-icon name="x" /><span>Reject</span></button>
                                    </form>
                                @elseif((int) auth()->id() === (int) $pendingCash->recorded_by)
                                    <span class="px-2.5 py-1 rounded-lg bg-slate-100 text-slate-600 font-semibold">Awaiting another officer (Self-approval blocked)</span>
                                @endif

                                @if($canEditOrRetract)
                                    <button type="button"
                                            onclick="document.getElementById('pycEditPendingCash{{ $pendingCash->id }}')?.classList.toggle('hidden')"
                                            class="inline-flex items-center gap-1 rounded-lg border border-slate-300 bg-white px-3 py-1.5 font-bold text-slate-700 hover:bg-slate-50 cursor-pointer">
                                        <span>Edit</span>
                                    </button>
                                    <form method="POST"
                                          action="{{ route('payments.retract', $pendingCash) }}"
                                          data-swal-confirm="Retract and cancel pending cash payment {{ $pendingCash->reference }} ({{ $pendingCash->amountMoney()->format() }}) before approval?"
                                          data-swal-title="Retract Pending Payment"
                                          data-swal-confirm-text="Yes, Retract & Cancel"
                                          data-swal-variant="danger">
                                        @csrf
                                        <button type="submit" class="inline-flex items-center gap-1 rounded-lg bg-slate-800 px-3 py-1.5 font-bold text-white hover:bg-slate-900 cursor-pointer">
                                            <span>Retract / Cancel</span>
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </div>

                        @if($canEditOrRetract)
                            <form id="pycEditPendingCash{{ $pendingCash->id }}"
                                  method="POST"
                                  action="{{ route('payments.cash.update', $pendingCash) }}"
                                  class="hidden pt-3 border-t border-amber-100 grid grid-cols-1 sm:grid-cols-4 gap-3">
                                @csrf
                                @method('PUT')
                                <div class="sm:col-span-4 flex items-center gap-2">
                                    <input type="checkbox"
                                           id="pycEditAnon{{ $pendingCash->id }}"
                                           name="is_anonymous"
                                           value="1"
                                           @checked($pendingCash->member_id === null)
                                           onchange="document.getElementById('pycEditMemberWrap{{ $pendingCash->id }}').classList.toggle('hidden', this.checked)"
                                           class="h-4 w-4 rounded border-slate-300 text-[#0F2D59]">
                                    <label for="pycEditAnon{{ $pendingCash->id }}" class="text-xs font-semibold text-slate-700">Anonymous Payment</label>
                                </div>
                                <div id="pycEditMemberWrap{{ $pendingCash->id }}" class="{{ $pendingCash->member_id === null ? 'hidden' : '' }} sm:col-span-2">
                                    <label class="block text-[11px] font-semibold text-slate-600">Member</label>
                                    <select name="member_id" class="mt-1 w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs bg-white">
                                        <option value="">Select Member...</option>
                                        @foreach($activeMembers as $m)
                                            <option value="{{ $m->id }}" @selected((int) $pendingCash->member_id === (int) $m->id)>
                                                {{ $m->fullName() }} ({{ $m->member_number }})
                                            </option>
                                        @endforeach
                                    </select>
                                </div>
                                <div>
                                    <label class="block text-[11px] font-semibold text-slate-600">Amount (GHS)</label>
                                    <input type="text"
                                           name="amount_ghs"
                                           value="{{ number_format($pendingCash->amount_pesewas / 100, 2, '.', '') }}"
                                           required
                                           class="mt-1 w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs font-mono">
                                </div>
                                <div>
                                    <label class="block text-[11px] font-semibold text-slate-600">Notes</label>
                                    <input type="text"
                                           name="notes"
                                           value="{{ $pendingCash->notes }}"
                                           class="mt-1 w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs">
                                </div>
                                <div class="sm:col-span-4 flex justify-end gap-2">
                                    <button type="button"
                                            onclick="document.getElementById('pycEditPendingCash{{ $pendingCash->id }}')?.classList.add('hidden')"
                                            class="rounded-lg border border-slate-300 bg-white px-3 py-1.5 font-semibold text-slate-700">
                                        Cancel
                                    </button>
                                    <button type="submit" class="rounded-lg bg-[#0F2D59] px-4 py-1.5 font-bold text-white cursor-pointer">
                                        Save Changes
                                    </button>
                                </div>
                            </form>
                        @endif
                    </div>
                @endforeach
            </div>
        </div>
    @endif

    <!-- Payments Register -->
    <div id="pycPaymentsRegister" class="pyc-card overflow-hidden">
        <div class="pyc-card-header">
            <h2 class="text-base font-extrabold text-slate-900">Payments &amp; Official Receipts Register</h2>
            <div class="flex flex-wrap items-center gap-2.5 w-full sm:w-auto">
                <input type="text"
                       data-pyc-filter="#pycPaymentsRegister"
                       placeholder="Live filter ref, member, method..."
                       class="pyc-input py-1.5 px-3 text-xs w-full sm:w-56">
                <a href="{{ route('payments.export-csv') }}" class="btn-pyc-outline py-1.5 px-3.5 text-xs shrink-0">
                    <x-pyc-icon name="download" />
                    <span>Export CSV</span>
                </a>
            </div>
        </div>

        <!-- Mobile Card List -->
        <div class="md:hidden divide-y divide-slate-100">
            @forelse($payments as $pay)
                <div data-pyc-filter-item class="p-4 space-y-2 text-xs">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <p class="font-bold text-slate-900 truncate">{{ $pay->member?->fullName() ?? 'Anonymous Donor' }}</p>
                            <p class="font-mono text-[11px] text-[#1E549F] truncate">{{ $pay->reference }}</p>
                        </div>
                        <span class="font-mono font-extrabold text-slate-900 shrink-0">{{ $pay->amountMoney()->format() }}</span>
                    </div>
                    <div class="flex flex-wrap items-center justify-between gap-2 pt-1">
                        <span class="px-2.5 py-0.5 rounded-full font-bold {{ $pay->payment_status === 'posted' ? 'bg-emerald-50 text-emerald-700' : ($pay->payment_status === 'failed' ? 'bg-rose-50 text-rose-700' : 'bg-amber-50 text-amber-800') }}">
                            {{ $pay->payment_status }} &bull; {{ strtoupper($pay->method) }}
                        </span>
                        @if($pay->receipt)
                            <div class="inline-flex items-center gap-2">
                                <a href="{{ route('payments.receipt.show', $pay) }}" class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-sky-50 border border-sky-200 font-bold text-[#0F2D59]"><x-pyc-icon name="eye" /><span>Preview</span></a>
                                <a href="{{ route('payments.receipt.pdf', $pay) }}" class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-[#0F2D59] font-bold text-white"><x-pyc-icon name="download" /><span>PDF</span></a>
                            </div>
                        @elseif($pay->method === 'paystack' && $pay->payment_status === 'pending')
                            <form method="POST" action="{{ route('payments.verify', $pay) }}" class="inline">
                                @csrf
                                <button type="submit" class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg border border-slate-300 font-semibold text-slate-700 cursor-pointer"><x-pyc-icon name="refresh" /><span>Verify</span></button>
                            </form>
                        @endif
                    </div>
                </div>
            @empty
                <div class="p-8 text-center text-sm text-slate-400">No payments recorded yet.</div>
            @endforelse
        </div>

        <!-- Desktop Table -->
        <div class="hidden md:block overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200/80 text-sm">
                <thead class="pyc-thead">
                    <tr>
                        <th class="px-5 py-3 text-left font-semibold">Reference</th>
                        <th class="px-5 py-3 text-left font-semibold">Member</th>
                        <th class="px-5 py-3 text-left font-semibold">Method</th>
                        <th class="px-5 py-3 text-right font-semibold">Amount</th>
                        <th class="px-5 py-3 text-left font-semibold">Lifecycle / Approval</th>
                        <th class="px-5 py-3 text-right font-semibold">Official Receipt</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($payments as $pay)
                        <tr data-pyc-filter-item class="hover:bg-slate-50/60">
                            <td class="px-5 py-3.5 font-mono text-xs font-bold text-[#1E549F]">{{ $pay->reference }}</td>
                            <td class="px-5 py-3.5 text-xs">
                                <p class="font-bold text-slate-900">{{ $pay->member?->fullName() ?? 'Anonymous Donor' }}</p>
                                <p class="font-mono text-slate-500">{{ $pay->member?->member_number ?? 'ANONYMOUS' }}</p>
                            </td>
                            <td class="px-5 py-3.5 uppercase text-xs font-bold text-slate-700">{{ $pay->method }}</td>
                            <td class="px-5 py-3.5 text-right font-mono text-xs font-bold text-slate-900">{{ $pay->amountMoney()->format() }}</td>
                            <td class="px-5 py-3.5 text-xs">
                                <span class="px-2.5 py-0.5 rounded-full font-bold {{ $pay->payment_status === 'posted' ? 'bg-emerald-50 text-emerald-700' : ($pay->payment_status === 'failed' ? 'bg-rose-50 text-rose-700' : 'bg-amber-50 text-amber-800') }}">
                                    {{ $pay->payment_status }}
                                </span>
                                @if($pay->approval_status !== 'not_required')
                                    <span class="ml-1 text-[11px] text-slate-500">({{ str_replace('_', ' ', $pay->approval_status) }})</span>
                                @endif
                            </td>
                            <td class="px-5 py-3.5 text-right text-xs">
                                @if($pay->receipt)
                                    <div class="inline-flex items-center justify-end gap-2">
                                        <a href="{{ route('payments.receipt.show', $pay) }}" class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-sky-50 border border-sky-200 font-mono font-bold text-[#0F2D59] hover:bg-sky-100">
                                            <x-pyc-icon name="eye" />
                                            <span>Preview {{ $pay->receipt->receipt_number }}</span>
                                        </a>
                                        <a href="{{ route('payments.receipt.pdf', $pay) }}" class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg bg-[#0F2D59] font-bold text-white hover:bg-[#1E549F]">
                                            <x-pyc-icon name="download" />
                                            <span>PDF</span>
                                        </a>
                                    </div>
                                @elseif($pay->method === 'paystack' && $pay->payment_status === 'pending')
                                    <form method="POST" action="{{ route('payments.verify', $pay) }}" class="inline">
                                        @csrf
                                        <button type="submit" class="inline-flex items-center gap-1 px-2.5 py-1 rounded-lg border border-slate-300 font-semibold text-slate-700 hover:bg-slate-50 cursor-pointer">
                                            <x-pyc-icon name="refresh" />
                                            <span>Verify Paystack</span>
                                        </button>
                                    </form>
                                @else
                                    <span class="text-slate-400">—</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="6" class="px-5 py-10 text-center text-sm text-slate-400">No payment records yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
        <div class="px-6 py-3 border-t border-slate-100">
            {{ $payments->links() }}
        </div>
    </div>
@endcomponent
