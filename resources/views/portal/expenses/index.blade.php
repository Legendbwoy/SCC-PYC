@component('layouts.app', [
    'title' => 'Expenses & Budgets',
    'heading' => 'Church Youth Council Budgets, Expenses & Dual Authorization',
    'subheading' => 'Manage event and non-event budgets, submit expenditure vouchers against budgets, and reconcile balances.',
])
    @php
        $canManageBudgets = auth()->user()?->can('expenses.create') || auth()->user()?->can('accounting.post');
    @endphp

    <!-- Budget Management & Reconciliation -->
    <div class="pyc-card p-6 space-y-5">
        <div class="flex flex-wrap items-center justify-between gap-3">
            <div>
                <h2 class="text-base font-extrabold text-slate-900">Budget Management &amp; Expense Reconciliation</h2>
                <p class="text-xs text-slate-500">Create Event or Non-Event budgets and track real-time balances against approved &amp; paid expenses.</p>
            </div>
            @if($canManageBudgets)
                <button type="button"
                        onclick="document.getElementById('pycCreateBudgetForm')?.classList.toggle('hidden')"
                        class="btn-pyc-primary py-2 px-4 text-xs">
                    + New Budget
                </button>
            @endif
        </div>

        @if($canManageBudgets)
            <form id="pycCreateBudgetForm"
                  method="POST"
                  action="{{ route('expenses.budgets.store') }}"
                  class="{{ $errors->has('event_id') || $errors->has('allocated_ghs') || $errors->has('title') ? '' : 'hidden' }} rounded-2xl border border-slate-200 bg-slate-50/70 p-4 grid grid-cols-1 sm:grid-cols-3 gap-4">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-slate-700">Budget Type</label>
                    <select name="budget_type"
                            id="pycBudgetTypeSelect"
                            onchange="document.getElementById('pycBudgetEventWrap').classList.toggle('hidden', this.value !== 'event')"
                            class="mt-1 block w-full rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
                        <option value="event" @selected(old('budget_type') === 'event')>Event Budget</option>
                        <option value="non_event" @selected(old('budget_type', 'non_event') === 'non_event')>Non-Event / Operational Budget</option>
                    </select>
                </div>
                <div id="pycBudgetEventWrap" class="{{ old('budget_type') === 'event' ? '' : 'hidden' }}">
                    <label class="block text-xs font-semibold text-slate-700">Linked Event</label>
                    <select name="event_id" class="mt-1 block w-full rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
                        <option value="">Select Event...</option>
                        @foreach($events as $ev)
                            <option value="{{ $ev->id }}" @selected((int) old('event_id') === (int) $ev->id)>
                                {{ $ev->title }} ({{ $ev->starts_at?->format('d M Y') }})
                            </option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700">Budget Title</label>
                    <input type="text" name="title" value="{{ old('title') }}" required placeholder="e.g. Boxing Day Celebration" class="mt-1 block w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700">Theme (Optional)</label>
                    <input type="text" name="theme" value="{{ old('theme') }}" placeholder="e.g. GRILLS AND VIBES" class="mt-1 block w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700">Allocated Amount (GHS)</label>
                    <input type="text" name="allocated_ghs" value="{{ old('allocated_ghs') }}" required placeholder="1500.00" class="mt-1 block w-full rounded-xl border border-slate-300 px-3 py-2 text-sm font-mono">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700">Period / Label (Optional)</label>
                    <input type="text" name="period_label" value="{{ old('period_label') }}" placeholder="e.g. Dec 2026 / Q4" class="mt-1 block w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700">Notes (Optional)</label>
                    <input type="text" name="notes" value="{{ old('notes') }}" placeholder="Scope or approval notes" class="mt-1 block w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div class="sm:col-span-3 flex justify-end gap-2">
                    <button type="button"
                            onclick="document.getElementById('pycCreateBudgetForm')?.classList.add('hidden')"
                            class="rounded-xl border border-slate-300 bg-white px-4 py-2 text-xs font-semibold text-slate-700">
                        Cancel
                    </button>
                    <button type="submit" class="btn-pyc-primary py-2 px-5 text-xs">
                        Save Budget
                    </button>
                </div>
            </form>
        @endif

        @if($budgets->isNotEmpty())
            <div class="grid grid-cols-1 md:grid-cols-2 xl:grid-cols-3 gap-4">
                @foreach($budgets as $budget)
                    @php
                        $rec = $budget->reconciliation();
                        $pct = min(100, max(0, (float) $rec['utilization_pct']));
                        $barColor = $rec['is_over_budget'] ? 'bg-rose-600' : ($pct >= 80 ? 'bg-amber-500' : 'bg-emerald-600');
                    @endphp
                    <div class="rounded-2xl border border-slate-200 bg-white/80 p-4 space-y-3">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <div class="flex flex-wrap items-center gap-1.5 mb-1">
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase {{ $budget->budget_type === 'event' ? 'bg-sky-100 text-[#0F2D59]' : 'bg-indigo-100 text-indigo-800' }}">
                                        {{ $budget->budget_type === 'event' ? 'Event' : 'Non-Event' }}
                                    </span>
                                    <span class="px-2 py-0.5 rounded-full text-[10px] font-bold uppercase {{ $budget->status === 'active' ? 'bg-emerald-100 text-emerald-800' : 'bg-slate-200 text-slate-700' }}">
                                        {{ $budget->status }}
                                    </span>
                                    @if($budget->period_label)
                                        <span class="text-[11px] font-semibold text-slate-500">{{ $budget->period_label }}</span>
                                    @endif
                                </div>
                                <h3 class="text-sm font-extrabold text-slate-900 truncate">{{ $budget->title }}</h3>
                                @if($budget->event)
                                    <p class="text-[11px] text-[#1E549F] font-semibold truncate">{{ $budget->event->title }}</p>
                                @endif
                            </div>
                            <div class="flex items-center gap-2 shrink-0">
                                <a href="{{ route('expenses.budgets.show', $budget) }}" title="Open Itemized Budget Sheet" class="inline-flex items-center gap-1 px-2 py-1 rounded-lg border border-sky-200 bg-sky-50 text-[11px] font-bold text-[#0F2D59] hover:bg-sky-100">
                                    <x-pyc-icon name="eye" class="h-3 w-3" />
                                    <span>Sheet</span>
                                </a>
                                <a href="{{ route('expenses.budgets.pdf', $budget) }}" title="Download Budget Sheet PDF" class="inline-flex items-center gap-1 px-2 py-1 rounded-lg bg-[#0F2D59] text-[11px] font-bold text-white hover:bg-[#1E549F]">
                                    <x-pyc-icon name="download" class="h-3 w-3" />
                                    <span>PDF</span>
                                </a>
                                @if($canManageBudgets)
                                    <button type="button"
                                            onclick="document.getElementById('pycEditBudget{{ $budget->id }}')?.classList.toggle('hidden')"
                                            class="inline-flex items-center gap-1 text-[11px] font-bold text-[#1E549F] hover:underline">
                                        <x-pyc-icon name="edit" class="h-3 w-3" />
                                        <span>Edit</span>
                                    </button>
                                @endif
                            </div>
                        </div>

                        <div class="grid grid-cols-3 gap-2 text-xs pt-1">
                            <div>
                                <p class="text-[10px] uppercase font-semibold text-slate-400">Allocated</p>
                                <p class="font-mono font-bold text-slate-900">{{ $rec['allocated_formatted'] }}</p>
                            </div>
                            <div>
                                <p class="text-[10px] uppercase font-semibold text-slate-400">Spent</p>
                                <p class="font-mono font-bold text-slate-800">{{ $rec['spent_formatted'] }}</p>
                            </div>
                            <div class="text-right">
                                <p class="text-[10px] uppercase font-semibold text-slate-400">Balance</p>
                                <p class="font-mono font-extrabold {{ $rec['is_over_budget'] ? 'text-rose-600' : 'text-emerald-700' }}">{{ $rec['remaining_formatted'] }}</p>
                            </div>
                        </div>

                        <div class="space-y-1">
                            <div class="h-2 w-full rounded-full bg-slate-100 overflow-hidden">
                                <div class="h-full rounded-full {{ $barColor }}" style="width: {{ $pct }}%"></div>
                            </div>
                            <div class="flex items-center justify-between text-[11px] text-slate-500">
                                <span>{{ $rec['utilization_pct'] }}% utilized ({{ $rec['expense_count'] }} voucher{{ $rec['expense_count'] === 1 ? '' : 's' }})</span>
                                @if($rec['pending_pesewas'] > 0)
                                    <span class="text-amber-700 font-semibold">Pending: {{ $rec['pending_formatted'] }}</span>
                                @endif
                            </div>
                        </div>

                        @if($canManageBudgets)
                            <form id="pycEditBudget{{ $budget->id }}"
                                  method="POST"
                                  action="{{ route('expenses.budgets.update', $budget) }}"
                                  class="hidden pt-3 border-t border-slate-100 space-y-2 text-xs">
                                @csrf
                                @method('PUT')
                                <input type="hidden" name="budget_type" value="{{ $budget->budget_type }}">
                                <input type="hidden" name="event_id" value="{{ $budget->event_id }}">
                                <div>
                                    <label class="block text-[11px] font-semibold text-slate-600">Title</label>
                                    <input type="text" name="title" value="{{ $budget->title }}" required class="mt-0.5 w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs">
                                </div>
                                <div class="grid grid-cols-2 gap-2">
                                    <div>
                                        <label class="block text-[11px] font-semibold text-slate-600">Allocated (GHS)</label>
                                        <input type="text" name="allocated_ghs" value="{{ number_format($budget->allocated_pesewas / 100, 2, '.', '') }}" required class="mt-0.5 w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs font-mono">
                                    </div>
                                    <div>
                                        <label class="block text-[11px] font-semibold text-slate-600">Status</label>
                                        <select name="status" class="mt-0.5 w-full rounded-lg border border-slate-300 px-2 py-1.5 text-xs bg-white">
                                            <option value="active" @selected($budget->status === 'active')>Active</option>
                                            <option value="closed" @selected($budget->status === 'closed')>Closed</option>
                                        </select>
                                    </div>
                                </div>
                                <div>
                                    <label class="block text-[11px] font-semibold text-slate-600">Period Label</label>
                                    <input type="text" name="period_label" value="{{ $budget->period_label }}" class="mt-0.5 w-full rounded-lg border border-slate-300 px-2.5 py-1.5 text-xs">
                                </div>
                                <div class="flex justify-end gap-2 pt-1">
                                    <button type="submit" class="rounded-lg bg-[#0F2D59] px-3 py-1.5 font-semibold text-white">Update</button>
                                </div>
                            </form>
                        @endif
                    </div>
                @endforeach
            </div>
        @else
            <p class="text-xs text-slate-500">No budgets created yet. Click <strong>+ New Budget</strong> to allocate an Event or Non-Event budget.</p>
        @endif
    </div>

    @can('expenses.create')
        <div class="pyc-card p-4 sm:p-6">
            <div class="flex items-center justify-between gap-2 sm:mb-4">
                <h2 class="text-base font-extrabold text-slate-900">Record &amp; Submit Expense Voucher</h2>
                <button type="button"
                        onclick="document.getElementById('pycExpenseVoucherForm')?.classList.toggle('hidden')"
                        class="sm:hidden pyc-tap px-3 py-1.5 rounded-xl bg-[#0F2D59] text-white text-xs font-bold cursor-pointer">
                    + Submit Expense
                </button>
            </div>
            <form id="pycExpenseVoucherForm" method="POST" action="{{ route('expenses.store') }}" enctype="multipart/form-data" class="hidden sm:grid grid-cols-1 sm:grid-cols-3 gap-4 mt-3 sm:mt-0">
                @csrf
                <div>
                    <label class="block text-xs font-semibold text-slate-700">Expense Category</label>
                    <select name="expense_category_id" required class="mt-1 block w-full rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
                        @foreach($categories as $cat)
                            <option value="{{ $cat->id }}">{{ $cat->account?->code }} — {{ $cat->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700">Budget Allocation (Optional)</label>
                    <select name="budget_id" onchange="pycFilterBudgetSections(this.value)" class="mt-1 block w-full rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
                        <option value="">Unassigned / General Expense</option>
                        @foreach($activeBudgets as $b)
                            @php $bRec = $b->reconciliation(); @endphp
                            <option value="{{ $b->id }}">
                                [{{ $b->budget_type === 'event' ? 'Event' : 'Non-Event' }}] {{ $b->title }} (Bal: {{ $bRec['remaining_formatted'] }})
                            </option>
                        @endforeach
                    </select>
                </div>
                <div id="pycExpenseSectionWrap" class="hidden">
                    <label class="block text-xs font-semibold text-slate-700">Budget Section (Optional)</label>
                    <select name="budget_section_id" id="pycExpenseSectionSelect" class="mt-1 block w-full rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
                        <option value="">— Whole Budget —</option>
                        @foreach($activeBudgets as $b)
                            @foreach($b->sections as $sec)
                                <option value="{{ $sec->id }}" data-budget-id="{{ $b->id }}">{{ $sec->title }}</option>
                            @endforeach
                        @endforeach
                    </select>
                </div>
                <script>
                    window.pycFilterBudgetSections = function (budgetId) {
                        const wrap = document.getElementById('pycExpenseSectionWrap');
                        const sel = document.getElementById('pycExpenseSectionSelect');
                        if (!wrap || !sel) return;
                        let matches = 0;
                        Array.from(sel.options).forEach((opt, idx) => {
                            if (idx === 0) return;
                            const show = budgetId && opt.dataset.budgetId === String(budgetId);
                            opt.hidden = !show;
                            if (show) matches++;
                        });
                        sel.value = '';
                        wrap.classList.toggle('hidden', matches === 0);
                    };
                </script>
                <div>
                    <label class="block text-xs font-semibold text-slate-700">Payee / Vendor Name</label>
                    <input type="text" name="payee_name" required class="mt-1 block w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700">Amount (GHS)</label>
                    <input type="text" name="amount_ghs" required placeholder="50.00" class="mt-1 block w-full rounded-xl border border-slate-300 px-3 py-2 text-sm font-mono">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700">Expense Date</label>
                    <input type="date" name="expense_date" value="{{ now()->toDateString() }}" required class="mt-1 block w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700">Disbursement Channel</label>
                    <select name="payment_channel" class="mt-1 block w-full rounded-xl border border-slate-300 px-3 py-2 text-sm bg-white">
                        <option value="cash">Cash in Hand (1010)</option>
                        <option value="bank">CYC Bank Account (1020)</option>
                    </select>
                </div>
                <div>
                    <label class="block text-xs font-semibold text-slate-700">Purpose / Narration</label>
                    <input type="text" name="description" required placeholder="Transport for deanery youth rally" class="mt-1 block w-full rounded-xl border border-slate-300 px-3 py-2 text-sm">
                </div>
                <div class="sm:col-span-2">
                    <label class="block text-xs font-semibold text-slate-700">Vendor Receipt / Invoice (Optional, JPG/PNG/PDF max 5MB)</label>
                    <input type="file" name="attachment" accept=".jpg,.jpeg,.png,.webp,.pdf" class="mt-1 block w-full rounded-xl border border-slate-300 bg-white px-3 py-1.5 text-xs">
                </div>
                <div class="flex items-end justify-end">
                    <button type="submit" class="btn-pyc-primary py-2.5 px-5 text-xs">
                        Submit Expense for Independent Approval
                    </button>
                </div>
            </form>
        </div>
    @endcan

    <div id="pycExpensesRegister" class="pyc-card overflow-hidden">
        <div class="pyc-card-header">
            <h2 class="text-base font-extrabold text-slate-900">Expense Register &amp; Approval Queue</h2>
            <input type="text"
                   data-pyc-filter="#pycExpensesRegister"
                   placeholder="Live filter ref, payee, status..."
                   class="pyc-input py-1.5 px-3 text-xs w-full sm:w-60">
        </div>

        <!-- Mobile Card List -->
        <div class="md:hidden divide-y divide-slate-100">
            @forelse($expenses as $exp)
                @php
                    $bRecExp = $exp->budget ? $exp->budget->reconciliation() : null;
                    $wouldExceed = $bRecExp && in_array($exp->status, ['draft', 'submitted'], true) && (($bRecExp['remaining_pesewas'] - (int) $exp->amount_pesewas) < 0);
                @endphp
                <div data-pyc-filter-item class="p-4 space-y-2.5 text-xs">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0">
                            <p class="font-bold text-slate-900 truncate">{{ $exp->payee_name }} ({{ $exp->category?->name }})</p>
                            <p class="font-mono text-[11px] text-[#1E549F]">{{ $exp->reference }} &bull; {{ $exp->expense_date->format('d M Y') }}</p>
                        </div>
                        <span class="font-mono font-extrabold text-slate-900 shrink-0">{{ $exp->amountMoney()->format() }}</span>
                    </div>
                    <p class="text-slate-600">{{ $exp->description }}</p>
                    <div class="flex flex-wrap items-center gap-2">
                        @if($exp->budget)
                            <span class="text-[11px] font-semibold text-[#1E549F]">
                                Budget: {{ $exp->budget->title }} ({{ $exp->budget->budget_type === 'event' ? 'Event' : 'Non-Event' }})
                            </span>
                        @endif
                        @if($wouldExceed)
                            <span class="px-2 py-0.5 rounded-full bg-rose-100 text-rose-700 text-[10px] font-extrabold">
                                Budget Overrun Warning
                            </span>
                        @endif
                        @if($exp->attachment_path)
                            <a href="{{ route('expenses.attachment', $exp) }}" target="_blank" class="text-[11px] font-bold text-emerald-700 hover:underline">
                                View Receipt
                            </a>
                        @endif
                    </div>
                    <div class="flex flex-wrap items-center justify-between gap-2 pt-1">
                        <span class="px-2 py-0.5 rounded-full font-semibold capitalize {{ $exp->status === 'paid' ? 'bg-emerald-50 text-emerald-700' : ($exp->status === 'rejected' ? 'bg-rose-50 text-rose-700' : 'bg-amber-50 text-amber-800') }}">
                            {{ $exp->status }}
                        </span>
                        @if($exp->status === 'submitted' && auth()->user()->can('expenses.approve') && (int) auth()->id() !== (int) ($exp->submitted_by ?? $exp->created_by))
                            <div class="inline-flex items-center gap-1.5">
                                <form method="POST" action="{{ route('expenses.approve', $exp) }}"
                                      data-swal-confirm="Approve expense {{ $exp->reference }} ({{ $exp->amountMoney()->format() }})?{{ $wouldExceed ? ' WARNING: This exceeds the remaining budget balance!' : '' }}"
                                      data-swal-title="Approve Expense Voucher"
                                      data-swal-confirm-text="Yes, Approve"
                                      data-swal-variant="approve">
                                    @csrf
                                    <button type="submit" class="inline-flex items-center gap-1 rounded-lg bg-emerald-700 px-3 py-1 font-semibold text-white cursor-pointer"><x-pyc-icon name="check" /><span>Approve</span></button>
                                </form>
                                <form method="POST" action="{{ route('expenses.reject', $exp) }}"
                                      data-swal-reject="true"
                                      data-swal-title="Reject Expense Voucher"
                                      data-swal-text="Provide a reason for rejecting {{ $exp->reference }}."
                                      data-swal-confirm-text="Reject">
                                    @csrf
                                    <button type="submit" class="inline-flex items-center gap-1 rounded-lg bg-rose-600 px-2.5 py-1 font-semibold text-white cursor-pointer"><x-pyc-icon name="x" /><span>Reject</span></button>
                                </form>
                            </div>
                        @elseif($exp->status === 'approved' && auth()->user()->can('accounting.post'))
                            <form method="POST" action="{{ route('expenses.pay', $exp) }}"
                                  data-swal-confirm="Disburse {{ $exp->amountMoney()->format() }} for {{ $exp->reference }}?"
                                  data-swal-title="Confirm Expense Disbursement"
                                  data-swal-confirm-text="Disburse & Post"
                                  data-swal-variant="primary">
                                @csrf
                                <button type="submit" class="inline-flex items-center gap-1 rounded-lg bg-slate-900 px-3 py-1 font-semibold text-white cursor-pointer"><x-pyc-icon name="banknotes" /><span>Disburse &amp; Post</span></button>
                            </form>
                        @endif
                    </div>
                </div>
            @empty
                <div class="p-8 text-center text-sm text-slate-400">No expenses recorded yet.</div>
            @endforelse
        </div>

        <!-- Desktop Table -->
        <div class="hidden md:block overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-sm">
                <thead class="pyc-thead">
                    <tr>
                        <th class="px-5 py-3 text-left font-semibold">Reference</th>
                        <th class="px-5 py-3 text-left font-semibold">Payee &amp; Description</th>
                        <th class="px-5 py-3 text-right font-semibold">Amount</th>
                        <th class="px-5 py-3 text-left font-semibold">Status &amp; Officers</th>
                        <th class="px-5 py-3 text-right font-semibold">Workflow Action</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($expenses as $exp)
                        @php
                            $bRecExp = $exp->budget ? $exp->budget->reconciliation() : null;
                            $wouldExceed = $bRecExp && in_array($exp->status, ['draft', 'submitted'], true) && (($bRecExp['remaining_pesewas'] - (int) $exp->amount_pesewas) < 0);
                        @endphp
                        <tr data-pyc-filter-item>
                            <td class="px-5 py-3.5 font-mono text-xs font-bold text-[#1E549F]">
                                {{ $exp->reference }}
                                <span class="block text-[11px] text-slate-400">{{ $exp->expense_date->format('d M Y') }}</span>
                            </td>
                            <td class="px-5 py-3.5 text-xs">
                                <p class="font-semibold text-slate-900">{{ $exp->payee_name }} ({{ $exp->category?->name }})</p>
                                <p class="text-slate-600">{{ $exp->description }}</p>
                                <div class="mt-1 flex flex-wrap items-center gap-1.5">
                                    @if($exp->budget)
                                        <span class="inline-flex items-center gap-1 rounded-full bg-sky-50 px-2 py-0.5 text-[10px] font-bold text-[#0F2D59]">
                                            {{ $exp->budget->budget_type === 'event' ? 'Event' : 'Non-Event' }}: {{ $exp->budget->title }}
                                        </span>
                                    @endif
                                    @if($wouldExceed)
                                        <span class="inline-flex items-center rounded-full bg-rose-100 px-2 py-0.5 text-[10px] font-extrabold text-rose-700">
                                            Exceeds Budget
                                        </span>
                                    @endif
                                    @if($exp->attachment_path)
                                        <a href="{{ route('expenses.attachment', $exp) }}" target="_blank" class="inline-flex items-center rounded-full bg-emerald-50 px-2 py-0.5 text-[10px] font-bold text-emerald-700 hover:underline">
                                            Receipt Attached
                                        </a>
                                    @endif
                                </div>
                            </td>
                            <td class="px-5 py-3.5 text-right font-mono text-xs font-bold text-slate-900">{{ $exp->amountMoney()->format() }}</td>
                            <td class="px-5 py-3.5 text-xs">
                                <span class="px-2 py-0.5 rounded-full font-semibold capitalize {{ $exp->status === 'paid' ? 'bg-emerald-50 text-emerald-700' : ($exp->status === 'rejected' ? 'bg-rose-50 text-rose-700' : 'bg-amber-50 text-amber-800') }}">
                                    {{ $exp->status }}
                                </span>
                                <p class="mt-1 text-[11px] text-slate-500">By: {{ $exp->submitter?->name ?? '—' }}</p>
                            </td>
                            <td class="px-5 py-3.5 text-right text-xs">
                                @if($exp->status === 'submitted')
                                    @if(auth()->user()->can('expenses.approve') && (int) auth()->id() !== (int) ($exp->submitted_by ?? $exp->created_by))
                                        <div class="inline-flex items-center gap-1.5">
                                            <form method="POST"
                                                  action="{{ route('expenses.approve', $exp) }}"
                                                  data-swal-confirm="Approve expense {{ $exp->reference }} ({{ $exp->amountMoney()->format() }}) for {{ $exp->payee_name }}?{{ $wouldExceed ? ' WARNING: This expense exceeds the remaining budget balance!' : '' }}"
                                                  data-swal-title="Approve Expense Voucher"
                                                  data-swal-confirm-text="Yes, Approve"
                                                  data-swal-variant="approve">
                                                @csrf
                                                <button type="submit" class="inline-flex items-center gap-1 rounded-lg bg-emerald-700 px-3 py-1.5 font-semibold text-white cursor-pointer"><x-pyc-icon name="check" /><span>Approve</span></button>
                                            </form>
                                            <form method="POST"
                                                  action="{{ route('expenses.reject', $exp) }}"
                                                  class="inline-flex gap-1"
                                                  data-swal-reject="true"
                                                  data-swal-title="Reject Expense Voucher"
                                                  data-swal-text="Provide a reason for rejecting expense {{ $exp->reference }} ({{ $exp->amountMoney()->format() }})."
                                                  data-swal-confirm-text="Reject Expense">
                                                @csrf
                                                <input type="text" name="reason" placeholder="Reason" class="w-28 rounded-lg border border-slate-300 px-2 py-1 text-xs">
                                                <button type="submit" class="inline-flex items-center gap-1 rounded-lg bg-rose-600 px-2.5 py-1.5 font-semibold text-white cursor-pointer"><x-pyc-icon name="x" /><span>Reject</span></button>
                                            </form>
                                        </div>
                                    @elseif((int) auth()->id() === (int) ($exp->submitted_by ?? $exp->created_by))
                                        <span class="text-slate-400">Awaiting independent officer</span>
                                    @endif
                                @elseif($exp->status === 'approved' && auth()->user()->can('accounting.post'))
                                    <form method="POST"
                                          action="{{ route('expenses.pay', $exp) }}"
                                          data-swal-confirm="Disburse {{ $exp->amountMoney()->format() }} for {{ $exp->reference }} and post to the general ledger?"
                                          data-swal-title="Confirm Expense Disbursement"
                                          data-swal-confirm-text="Yes, Disburse & Post"
                                          data-swal-variant="primary">
                                        @csrf
                                        <button type="submit" class="inline-flex items-center gap-1 rounded-lg bg-slate-900 px-3 py-1.5 font-semibold text-white cursor-pointer"><x-pyc-icon name="banknotes" /><span>Disburse &amp; Post</span></button>
                                    </form>
                                @elseif($exp->journalEntry)
                                    <span class="font-mono text-emerald-700">{{ $exp->journalEntry->journal_number }}</span>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="5" class="px-5 py-10 text-center text-sm text-slate-400">No expenses recorded yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>
@endcomponent
