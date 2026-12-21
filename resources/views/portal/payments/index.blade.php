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
                               onchange="window.pycToggleCashAnonymous(this.checked)"
                               class="rounded border-slate-300 text-[#0F2D59]">
                        <span>Anonymous / Non-Member Payment</span>
                    </label>
                    <div id="pycCashMemberPickerWrap" class="relative">
                        <input type="hidden" id="pycCashMemberId" name="member_id" value="">
                        <div class="relative">
                            <input type="text"
                                   id="pycCashMemberSearch"
                                   autocomplete="off"
                                   placeholder="Type member name or CYC ID to filter..."
                                   onfocus="window.pycFilterCashMembers()"
                                   oninput="window.pycFilterCashMembers()"
                                   class="pyc-input py-2 pr-8 text-xs bg-white disabled:opacity-50">
                            <button type="button"
                                    id="pycCashMemberClearBtn"
                                    onclick="window.pycClearCashMember()"
                                    class="hidden absolute inset-y-0 right-2 text-slate-400 hover:text-slate-700 text-sm font-bold cursor-pointer"
                                    title="Clear selection">&times;</button>
                        </div>
                        <div id="pycCashMemberDropdown"
                             class="hidden absolute left-0 right-0 mt-1 max-h-52 overflow-y-auto rounded-xl border border-slate-200 bg-white shadow-xl z-40 divide-y divide-slate-100 text-xs">
                        </div>
                    </div>
                    <div id="pycCashDonorNameWrap" class="hidden grid grid-cols-1 sm:grid-cols-2 gap-2">
                        <input type="text"
                               id="pycCashDonorName"
                               name="donor_name"
                               maxlength="160"
                               placeholder="Non-member name (blank = Anonymous)"
                               class="pyc-input py-2 text-xs bg-white">
                        <input type="tel"
                               id="pycCashDonorPhone"
                               name="donor_phone"
                               maxlength="32"
                               placeholder="Phone (optional, for SMS receipt)"
                               class="pyc-input py-2 text-xs bg-white font-mono">
                    </div>
                    @php
                        $memberPickerOptions = $activeMembers->map(static function ($m): array {
                            $fullName = (string) $m->fullName();
                            $preferred = trim((string) ($m->preferred_name ?? ''));
                            $phone = trim((string) ($m->phone ?? ''));
                            $search = strtolower(trim(implode(' ', array_filter([
                                $fullName,
                                $preferred,
                                (string) $m->member_number,
                                (string) ($m->legacy_youth_id ?? ''),
                                $phone,
                                (string) ($m->email ?? ''),
                            ]))));

                            return [
                                'id' => (int) $m->id,
                                'number' => (string) $m->member_number,
                                'name' => $fullName,
                                'search' => $search,
                            ];
                        })->values();
                    @endphp
                    <script>
                        (function () {
                            const members = @json($memberPickerOptions);

                            const searchEl = document.getElementById('pycCashMemberSearch');
                            const idEl = document.getElementById('pycCashMemberId');
                            const ddEl = document.getElementById('pycCashMemberDropdown');
                            const clearBtn = document.getElementById('pycCashMemberClearBtn');
                            const anonEl = document.getElementById('pycCashAnonymousToggle');
                            const formEl = document.getElementById('pycRecordCashForm');

                            window.pycSelectCashMember = function (m) {
                                if (idEl) idEl.value = String(m.id);
                                if (searchEl) searchEl.value = m.number + ' — ' + m.name;
                                if (clearBtn) clearBtn.classList.remove('hidden');
                                if (ddEl) ddEl.classList.add('hidden');
                            };

                            window.pycClearCashMember = function () {
                                if (idEl) idEl.value = '';
                                if (searchEl) {
                                    searchEl.value = '';
                                    searchEl.focus();
                                }
                                if (clearBtn) clearBtn.classList.add('hidden');
                                window.pycFilterCashMembers();
                            };

                            window.pycToggleCashAnonymous = function (isAnon) {
                                const donorWrap = document.getElementById('pycCashDonorNameWrap');
                                const donorInput = document.getElementById('pycCashDonorName');
                                const donorPhone = document.getElementById('pycCashDonorPhone');
                                if (idEl) {
                                    idEl.disabled = !!isAnon;
                                    if (isAnon) idEl.value = '';
                                }
                                if (searchEl) {
                                    searchEl.disabled = !!isAnon;
                                    if (isAnon) searchEl.value = '';
                                }
                                if (donorWrap) donorWrap.classList.toggle('hidden', !isAnon);
                                if (donorInput && !isAnon) donorInput.value = '';
                                if (donorPhone && !isAnon) donorPhone.value = '';
                                if (clearBtn) clearBtn.classList.add('hidden');
                                if (ddEl) ddEl.classList.add('hidden');
                            };

                            window.pycFilterCashMembers = function () {
                                if (!ddEl || !searchEl || (anonEl && anonEl.checked)) return;
                                const q = (searchEl.value || '').trim().toLowerCase();
                                if (idEl && q === '') idEl.value = '';

                                const tokens = q.split(/\s+/).filter(Boolean);
                                const matches = tokens.length === 0
                                    ? members.slice(0, 30)
                                    : members.filter(function (m) {
                                        const hay = m.search || (m.name + ' ' + m.number).toLowerCase();
                                        return tokens.every(function (tok) { return hay.includes(tok); });
                                    }).slice(0, 50);

                                ddEl.innerHTML = '';
                                if (matches.length === 0) {
                                    const empty = document.createElement('div');
                                    empty.className = 'px-3 py-2.5 text-slate-400 italic';
                                    empty.textContent = 'No matching member found.';
                                    ddEl.appendChild(empty);
                                } else {
                                    matches.forEach(function (m) {
                                        const btn = document.createElement('button');
                                        btn.type = 'button';
                                        btn.className = 'w-full text-left px-3 py-2 hover:bg-sky-50 flex items-center justify-between gap-2 cursor-pointer';
                                        btn.innerHTML = '<span class="font-semibold text-slate-900 truncate"></span><span class="font-mono text-[11px] font-bold text-[#1E549F] shrink-0"></span>';
                                        btn.children[0].textContent = m.name;
                                        btn.children[1].textContent = m.number;
                                        btn.onclick = function () { window.pycSelectCashMember(m); };
                                        ddEl.appendChild(btn);
                                    });
                                }
                                ddEl.classList.remove('hidden');
                            };

                            document.addEventListener('click', function (e) {
                                const wrap = document.getElementById('pycCashMemberPickerWrap');
                                if (wrap && ddEl && !wrap.contains(e.target)) {
                                    ddEl.classList.add('hidden');
                                }
                            });

                            formEl?.addEventListener('submit', function (e) {
                                if (anonEl && anonEl.checked) return;
                                if (!idEl || !idEl.value) {
                                    e.preventDefault();
                                    searchEl?.focus();
                                    window.pycFilterCashMembers();
                                }
                            });
                        })();
                    </script>
                    <div class="grid grid-cols-2 gap-2">
                        <div>
                            <select name="payment_type"
                                    id="pycCashPaymentType"
                                    onchange="document.getElementById('pycCashEventWrap').classList.toggle('hidden', this.value !== 'event'); document.getElementById('pycCashEventSelect').required = (this.value === 'event');"
                                    class="pyc-input py-2 text-xs bg-white font-semibold">
                                <option value="dues" @selected(old('payment_type', 'dues') === 'dues')>Monthly Dues / General</option>
                                <option value="event" @selected(old('payment_type') === 'event')>Event Payment</option>
                            </select>
                        </div>
                        <div id="pycCashEventWrap" class="{{ old('payment_type') === 'event' ? '' : 'hidden' }}">
                            <select name="event_id" id="pycCashEventSelect" class="pyc-input py-2 text-xs bg-white">
                                <option value="">— Select Event —</option>
                                @foreach($payableEvents as $ev)
                                    <option value="{{ $ev->id }}" @selected((int) old('event_id') === (int) $ev->id)>
                                        {{ $ev->title }}
                                        @if($ev->contributionCampaign)
                                            ({{ $ev->contributionCampaign->amountMoney()->format() }})
                                        @endif
                                    </option>
                                @endforeach
                            </select>
                        </div>
                    </div>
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
                                <div class="flex flex-wrap items-center gap-1.5">
                                    <p class="font-bold text-slate-900">{{ $pendingCash->reference }} &bull; {{ $pendingCash->amountMoney()->format() }}</p>
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase {{ ($pendingCash->payment_type ?? 'dues') === 'event' ? 'bg-sky-100 text-[#0F2D59]' : 'bg-slate-100 text-slate-700' }}">
                                        {{ ($pendingCash->payment_type ?? 'dues') === 'event' ? 'Event: ' . ($pendingCash->event?->title ?? 'CYC Event') : 'Dues' }}
                                    </span>
                                </div>
                                <p class="text-slate-600">Payer: {{ $pendingCash->payerDisplayName() }} ({{ $pendingCash->payerIdentifier() }}) &bull; Recorded by: <strong>{{ $pendingCash->recorder?->name }}</strong></p>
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
                                           onchange="document.getElementById('pycEditMemberWrap{{ $pendingCash->id }}').classList.toggle('hidden', this.checked); document.getElementById('pycEditDonorWrap{{ $pendingCash->id }}').classList.toggle('hidden', !this.checked);"
                                           class="h-4 w-4 rounded border-slate-300 text-[#0F2D59]">
                                    <label for="pycEditAnon{{ $pendingCash->id }}" class="text-xs font-semibold text-slate-700">Anonymous / Non-Member Payment</label>
                                </div>
                                <div id="pycEditDonorWrap{{ $pendingCash->id }}" class="{{ $pendingCash->member_id === null ? '' : 'hidden' }} sm:col-span-2 grid grid-cols-1 sm:grid-cols-2 gap-2">
                                    <div>
                                        <label class="block text-[11px] font-semibold text-slate-600">Donor Name (blank = Anonymous)</label>
                                        <input type="text" name="donor_name" value="{{ $pendingCash->donor_name }}" maxlength="160" placeholder="Non-member donor name" class="mt-1 w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs">
                                    </div>
                                    <div>
                                        <label class="block text-[11px] font-semibold text-slate-600">Donor Phone (SMS receipt)</label>
                                        <input type="tel" name="donor_phone" value="{{ $pendingCash->donor_phone }}" maxlength="32" placeholder="Optional phone" class="mt-1 w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs font-mono">
                                    </div>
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
        <div class="pyc-card-header flex-wrap gap-3">
            <div>
                <h2 class="text-base font-extrabold text-slate-900">Payments &amp; Official Receipts Register</h2>
                @if(($filters['payment_type'] ?? '') !== '' || ($filters['campaign_id'] ?? '') !== '' || ($filters['event_id'] ?? '') !== '')
                    <p class="text-[11px] font-bold text-emerald-700 mt-0.5">
                        Filtered Posted Total: {{ $filteredTotal->format() }}
                    </p>
                @endif
            </div>
            <div class="flex flex-wrap items-center gap-2 w-full lg:w-auto">
                <form method="GET" action="{{ route('payments.index') }}" class="flex flex-wrap items-center gap-2 text-xs">
                    <select name="payment_type" onchange="this.form.submit()" class="pyc-input py-1.5 px-2.5 text-xs bg-white w-auto font-semibold">
                        <option value="">All Payment Types</option>
                        <option value="dues" @selected(($filters['payment_type'] ?? '') === 'dues')>Monthly Dues / General</option>
                        <option value="event" @selected(($filters['payment_type'] ?? '') === 'event')>Event Payments</option>
                    </select>
                    <select name="campaign_id" onchange="this.form.submit()" class="pyc-input py-1.5 px-2.5 text-xs bg-white w-auto">
                        <option value="">All Campaigns</option>
                        @foreach($payableCampaigns as $camp)
                            <option value="{{ $camp->id }}" @selected((int) ($filters['campaign_id'] ?? 0) === (int) $camp->id)>{{ $camp->title }}</option>
                        @endforeach
                    </select>
                    <select name="event_id" onchange="this.form.submit()" class="pyc-input py-1.5 px-2.5 text-xs bg-white w-auto">
                        <option value="">All Events</option>
                        @foreach($payableEvents as $ev)
                            <option value="{{ $ev->id }}" @selected((int) ($filters['event_id'] ?? 0) === (int) $ev->id)>{{ $ev->title }}</option>
                        @endforeach
                    </select>
                    @if(($filters['payment_type'] ?? '') !== '' || ($filters['campaign_id'] ?? '') !== '' || ($filters['event_id'] ?? '') !== '')
                        <a href="{{ route('payments.index') }}" class="text-xs font-bold text-rose-600 hover:underline">Reset</a>
                    @endif
                </form>
                <input type="text"
                       data-pyc-filter="#pycPaymentsRegister"
                       placeholder="Live filter ref, member..."
                       class="pyc-input py-1.5 px-3 text-xs w-full sm:w-44">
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
                            <p class="font-bold text-slate-900 truncate">{{ $pay->payerDisplayName() }}</p>
                            <p class="font-mono text-[11px] text-[#1E549F] truncate">
                                {{ $pay->reference }}
                                @if(($pay->payment_type ?? 'dues') === 'event' && $pay->event)
                                    &bull; Event: {{ $pay->event->title }}
                                @endif
                            </p>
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
                                        @if($pay->payment_status === 'posted' && auth()->user()->can('accounting.post'))
                                            <details class="inline-block text-left relative">
                                                <summary class="list-none inline-flex items-center gap-1 px-2.5 py-1 rounded-lg border border-amber-300 bg-amber-50 font-bold text-amber-900 hover:bg-amber-100 cursor-pointer">
                                                    <span>Resolve Type</span>
                                                </summary>
                                                <form method="POST" action="{{ route('payments.resolve-type', $pay) }}" class="absolute right-0 mt-1 w-72 rounded-xl bg-white p-3.5 shadow-xl border border-slate-200 z-40 space-y-2.5">
                                                    @csrf
                                                    <p class="text-[11px] font-extrabold text-slate-800">Reassign {{ $pay->reference }} &amp; Update Receipt:</p>
                                                    <select name="target_type"
                                                            onchange="const f = this.form; f.querySelector('[data-res-ev]').classList.toggle('hidden', this.value !== 'event'); f.querySelector('[data-res-camp]').classList.toggle('hidden', this.value !== 'campaign');"
                                                            class="pyc-input py-1.5 text-xs bg-white w-full font-semibold">
                                                        <option value="dues" @selected(($pay->payment_type ?? 'dues') === 'dues')>Monthly Dues / General</option>
                                                        <option value="event" @selected(($pay->payment_type ?? 'dues') === 'event')>Event Payment</option>
                                                        <option value="campaign">Specific Campaign</option>
                                                    </select>
                                                    <div data-res-ev class="{{ ($pay->payment_type ?? 'dues') === 'event' ? '' : 'hidden' }}">
                                                        <select name="event_id" class="pyc-input py-1.5 text-xs bg-white w-full">
                                                            <option value="">— Select Event —</option>
                                                            @foreach($payableEvents as $ev)
                                                                <option value="{{ $ev->id }}" @selected((int) $pay->event_id === (int) $ev->id)>{{ $ev->title }}</option>
                                                            @endforeach
                                                        </select>
                                                    </div>
                                                    <div data-res-camp class="hidden">
                                                        <select name="campaign_id" class="pyc-input py-1.5 text-xs bg-white w-full">
                                                            <option value="">— Select Campaign —</option>
                                                            @foreach($payableCampaigns as $camp)
                                                                <option value="{{ $camp->id }}">{{ $camp->title }}</option>
                                                            @endforeach
                                                        </select>
                                                    </div>
                                                    <button type="submit" class="btn-pyc-primary w-full py-1.5 text-[11px]">Confirm &amp; Correct Receipt</button>
                                                </form>
                                            </details>
                                        @endif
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
