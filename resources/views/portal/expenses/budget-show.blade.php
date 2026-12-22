@component('layouts.app', [
    'title' => $budget->title . ' — Itemized Budget Sheet',
    'heading' => $budget->title,
    'subheading' => ($budget->theme ? "Theme: {$budget->theme} • " : '') . ($budget->event?->title ?? ($budget->period_label ?: 'Operational Budget')),
])
    <div class="flex flex-wrap items-center justify-between gap-3">
        <a href="{{ route('expenses.index') }}" class="px-4 py-2 rounded-xl border border-slate-200 bg-white text-xs font-bold text-slate-700 hover:bg-slate-50">
            &larr; Back to Expenses &amp; Budgets
        </a>
        <div class="flex flex-wrap items-center gap-2">
            <a href="{{ route('expenses.budgets.pdf', $budget) }}" class="btn-pyc-primary py-2 px-4 text-xs">
                <x-pyc-icon name="download" />
                <span>Export Budget Sheet (PDF)</span>
            </a>
        </div>
    </div>

    <!-- Summary KPI Strip -->
    <div class="grid grid-cols-2 lg:grid-cols-4 gap-4">
        <div class="pyc-kpi-blue">
            <p class="text-xs font-semibold text-slate-500">Grand Total Budget</p>
            <p class="mt-1 text-xl font-extrabold text-[#0F2D59] font-mono">{{ $reconciliation['allocated_formatted'] }}</p>
        </div>
        <div class="pyc-kpi-amber">
            <p class="text-xs font-semibold text-slate-500">Approved &amp; Paid</p>
            <p class="mt-1 text-xl font-extrabold text-slate-900 font-mono">{{ $reconciliation['spent_formatted'] }}</p>
        </div>
        <div class="pyc-kpi-green">
            <p class="text-xs font-semibold text-slate-500">Remaining Balance</p>
            <p class="mt-1 text-xl font-extrabold {{ $reconciliation['is_over_budget'] ? 'text-rose-600' : 'text-emerald-700' }} font-mono">{{ $reconciliation['remaining_formatted'] }}</p>
        </div>
        <div class="pyc-kpi-purple">
            <p class="text-xs font-semibold text-slate-500">Utilization</p>
            <p class="mt-1 text-xl font-extrabold text-slate-900 font-mono">{{ $reconciliation['utilization_pct'] }}%</p>
        </div>
    </div>

    <!-- Section-by-Section Reconciliation -->
    @if($sectionStats->isNotEmpty())
        <div class="pyc-card overflow-hidden">
            <div class="pyc-card-header">
                <h2 class="text-base font-extrabold text-slate-900">Section Reconciliation (Estimated vs. Spent)</h2>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-xs">
                    <thead class="pyc-thead">
                        <tr>
                            <th class="px-4 py-2.5 text-left font-semibold">Section</th>
                            <th class="px-4 py-2.5 text-right font-semibold">Estimated</th>
                            <th class="px-4 py-2.5 text-right font-semibold">Spent</th>
                            <th class="px-4 py-2.5 text-right font-semibold">Remaining</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($sectionStats as $idx => $stat)
                            <tr>
                                <td class="px-4 py-2.5 font-bold text-[#0F2D59]">{{ $idx + 1 }}. {{ $stat['section']->title }}</td>
                                <td class="px-4 py-2.5 text-right font-mono font-semibold">{{ $stat['estimated_formatted'] }}</td>
                                <td class="px-4 py-2.5 text-right font-mono">{{ $stat['spent_formatted'] }}</td>
                                <td class="px-4 py-2.5 text-right font-mono font-extrabold {{ $stat['is_over'] ? 'text-rose-600' : 'text-emerald-700' }}">{{ $stat['remaining_formatted'] }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    @endif

    <!-- Itemized Budget Builder -->
    <form id="pycBudgetBuilderForm" method="POST" action="{{ route('expenses.budgets.update', $budget) }}" class="pyc-card p-6 space-y-5">
        @csrf
        @method('PUT')
        <input type="hidden" name="redirect_to" value="show">

        <div class="flex flex-wrap items-center justify-between gap-3 border-b border-slate-100 pb-4">
            <div>
                <h2 class="text-base font-extrabold text-slate-900">Itemized Budget Sheet Builder</h2>
                <p class="text-xs text-slate-500">Add numbered sections (e.g. Food, Drinks, Popcorn) and line items with Qty, Unit Price, and Total. Grand Total updates automatically.</p>
            </div>
            @if($canManageBudgets)
                <button type="button" onclick="pycAddBudgetSection()" class="inline-flex items-center gap-1 rounded-xl border border-[#0F2D59] bg-white px-3.5 py-2 text-xs font-extrabold text-[#0F2D59] hover:bg-sky-50 cursor-pointer">
                    <x-pyc-icon name="plus" />
                    <span>Add Section</span>
                </button>
            @endif
        </div>

        <div class="grid grid-cols-1 sm:grid-cols-3 gap-4 text-xs">
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Budget Title *</label>
                <input type="text" name="title" value="{{ $budget->title }}" required class="pyc-input py-2 w-full">
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Theme (Optional)</label>
                <input type="text" name="theme" value="{{ $budget->theme }}" placeholder="e.g. GRILLS AND VIBES" class="pyc-input py-2 w-full">
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Status</label>
                <select name="status" class="pyc-input py-2 bg-white w-full">
                    <option value="active" @selected($budget->status === 'active')>Active</option>
                    <option value="closed" @selected($budget->status === 'closed')>Closed</option>
                </select>
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Budget Type</label>
                <select name="budget_type" class="pyc-input py-2 bg-white w-full">
                    <option value="event" @selected($budget->budget_type === 'event')>Event Budget</option>
                    <option value="non_event" @selected($budget->budget_type === 'non_event')>Non-Event / Operational</option>
                </select>
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Linked Event</label>
                <select name="event_id" class="pyc-input py-2 bg-white w-full">
                    <option value="">— None —</option>
                    @foreach($events as $ev)
                        <option value="{{ $ev->id }}" @selected((int) $budget->event_id === (int) $ev->id)>{{ $ev->title }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label class="block font-semibold text-slate-700 mb-1">Period / Notes</label>
                <input type="text" name="period_label" value="{{ $budget->period_label }}" placeholder="e.g. 26th Dec 2026" class="pyc-input py-2 w-full">
            </div>
        </div>

        <div id="pycBudgetSectionsWrap" class="space-y-5">
            @forelse($budget->sections as $sIdx => $section)
                <div class="pyc-budget-section rounded-2xl border border-slate-200 bg-slate-50/60 overflow-hidden" data-section-index="{{ $sIdx }}">
                    <div class="px-4 py-3 bg-white border-b border-slate-200 flex flex-wrap items-center justify-between gap-2">
                        <div class="flex items-center gap-2 flex-1 min-w-[200px]">
                            <span class="font-extrabold text-[#0F2D59] text-sm" data-sec-num>{{ $sIdx + 1 }}.</span>
                            <input type="text" name="sections[{{ $sIdx }}][title]" value="{{ $section->title }}" required placeholder="Section Title (e.g. BARBECUE AND FOOD BUDGET)" class="pyc-input py-1.5 text-xs font-extrabold uppercase w-full">
                        </div>
                        <div class="flex items-center gap-2 text-xs">
                            <span class="font-mono font-extrabold text-[#0F2D59]" data-sec-subtotal>{{ $section->subtotalFormatted() }}</span>
                            @if($canManageBudgets)
                                <button type="button" onclick="pycAddBudgetItem(this)" class="px-2.5 py-1 rounded-lg border border-sky-200 bg-sky-50 text-[#0F2D59] font-bold hover:bg-sky-100 cursor-pointer">+ Item</button>
                                <button type="button" onclick="this.closest('.pyc-budget-section').remove(); pycRecalcBudgetTotals();" class="px-2 py-1 rounded-lg border border-rose-200 bg-rose-50 text-rose-700 font-bold hover:bg-rose-100 cursor-pointer">Remove</button>
                            @endif
                        </div>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-200 text-xs bg-white">
                            <thead class="pyc-thead">
                                <tr>
                                    <th class="px-3 py-2 text-left font-semibold w-[36%]">Item</th>
                                    <th class="px-3 py-2 text-left font-semibold w-[18%]">Qty</th>
                                    <th class="px-3 py-2 text-left font-semibold w-[22%]">Unit Price</th>
                                    <th class="px-3 py-2 text-right font-semibold w-[18%]">Total (GHS)</th>
                                    <th class="px-3 py-2 w-[6%]"></th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100" data-items-body>
                                @foreach($section->items as $iIdx => $item)
                                    <tr class="pyc-budget-item-row">
                                        <td class="p-2"><input type="text" name="sections[{{ $sIdx }}][items][{{ $iIdx }}][item_name]" value="{{ $item->item_name }}" placeholder="Item description" class="pyc-input py-1.5 w-full text-xs"></td>
                                        <td class="p-2"><input type="text" name="sections[{{ $sIdx }}][items][{{ $iIdx }}][quantity_label]" value="{{ $item->quantity_label }}" placeholder="e.g. 3kg / Allowance" oninput="pycAutoCalcRow(this)" class="pyc-input py-1.5 w-full text-xs" data-qty-input></td>
                                        <td class="p-2"><input type="text" name="sections[{{ $sIdx }}][items][{{ $iIdx }}][unit_price_label]" value="{{ $item->unit_price_label }}" placeholder="e.g. 45/kg or -" oninput="pycAutoCalcRow(this)" class="pyc-input py-1.5 w-full text-xs" data-unit-input></td>
                                        <td class="p-2"><input type="text" name="sections[{{ $sIdx }}][items][{{ $iIdx }}][total_ghs]" value="{{ number_format($item->total_pesewas / 100, 2, '.', '') }}" oninput="pycRecalcBudgetTotals()" class="pyc-input py-1.5 w-full text-xs text-right font-mono font-bold" data-total-input></td>
                                        <td class="p-2 text-center"><button type="button" onclick="this.closest('tr').remove(); pycRecalcBudgetTotals();" class="text-rose-600 font-bold hover:text-rose-800 cursor-pointer">&times;</button></td>
                                    </tr>
                                @endforeach
                            </tbody>
                        </table>
                    </div>
                </div>
            @empty
                <div id="pycEmptySectionsHint" class="rounded-2xl border border-dashed border-slate-300 p-6 text-center text-xs text-slate-500">
                    No itemized sections yet. Click <strong>+ Add Section</strong> above to build a structured budget like Food, Drinks, or Logistics.
                </div>
            @endforelse
        </div>

        <div class="rounded-2xl bg-sky-50 border border-sky-200 px-5 py-4 flex flex-wrap items-center justify-between gap-3">
            <div>
                <p class="text-xs font-extrabold uppercase tracking-wider text-[#0F2D59]">Grand Total Budget</p>
                <p class="text-[11px] text-slate-600" id="pycGrandFormula">Sum of all section subtotals</p>
            </div>
            <p class="text-xl font-extrabold font-mono text-[#0F2D59]" id="pycGrandTotalLabel">{{ $budget->allocatedMoney()->format() }}</p>
            <input type="hidden" id="pycAllocatedGhsHidden" name="allocated_ghs" value="{{ number_format($budget->allocated_pesewas / 100, 2, '.', '') }}">
        </div>

        @if($canManageBudgets)
            <div class="flex justify-end">
                <button type="submit" class="btn-pyc-primary px-6 py-2.5 text-xs">
                    Save Itemized Budget Sheet
                </button>
            </div>
        @endif
    </form>

    <script>
        let pycNextSecIdx = {{ $budget->sections->count() }};

        window.pycAddBudgetSection = function () {
            document.getElementById('pycEmptySectionsHint')?.remove();
            const wrap = document.getElementById('pycBudgetSectionsWrap');
            const sIdx = pycNextSecIdx++;
            const div = document.createElement('div');
            div.className = 'pyc-budget-section rounded-2xl border border-slate-200 bg-slate-50/60 overflow-hidden';
            div.dataset.sectionIndex = sIdx;
            div.innerHTML = `
                <div class="px-4 py-3 bg-white border-b border-slate-200 flex flex-wrap items-center justify-between gap-2">
                    <div class="flex items-center gap-2 flex-1 min-w-[200px]">
                        <span class="font-extrabold text-[#0F2D59] text-sm" data-sec-num>${wrap.querySelectorAll('.pyc-budget-section').length + 1}.</span>
                        <input type="text" name="sections[${sIdx}][title]" required placeholder="Section Title (e.g. BARBECUE AND FOOD BUDGET)" class="pyc-input py-1.5 text-xs font-extrabold uppercase w-full">
                    </div>
                    <div class="flex items-center gap-2 text-xs">
                        <span class="font-mono font-extrabold text-[#0F2D59]" data-sec-subtotal>GHS 0.00</span>
                        <button type="button" onclick="pycAddBudgetItem(this)" class="px-2.5 py-1 rounded-lg border border-sky-200 bg-sky-50 text-[#0F2D59] font-bold hover:bg-sky-100 cursor-pointer">+ Item</button>
                        <button type="button" onclick="this.closest('.pyc-budget-section').remove(); pycRecalcBudgetTotals();" class="px-2 py-1 rounded-lg border border-rose-200 bg-rose-50 text-rose-700 font-bold hover:bg-rose-100 cursor-pointer">Remove</button>
                    </div>
                </div>
                <div class="overflow-x-auto">
                    <table class="min-w-full divide-y divide-slate-200 text-xs bg-white">
                        <thead class="pyc-thead">
                            <tr>
                                <th class="px-3 py-2 text-left font-semibold w-[36%]">Item</th>
                                <th class="px-3 py-2 text-left font-semibold w-[18%]">Qty</th>
                                <th class="px-3 py-2 text-left font-semibold w-[22%]">Unit Price</th>
                                <th class="px-3 py-2 text-right font-semibold w-[18%]">Total (GHS)</th>
                                <th class="px-3 py-2 w-[6%]"></th>
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100" data-items-body></tbody>
                    </table>
                </div>`;
            wrap.appendChild(div);
            window.pycAddBudgetItem(div.querySelector('button[onclick*="pycAddBudgetItem"]'));
            window.pycRecalcBudgetTotals();
        };

        window.pycAddBudgetItem = function (btn) {
            const sec = btn.closest('.pyc-budget-section');
            const sIdx = sec.dataset.sectionIndex;
            const tbody = sec.querySelector('[data-items-body]');
            const iIdx = tbody.querySelectorAll('tr').length + '_' + Date.now();
            const tr = document.createElement('tr');
            tr.className = 'pyc-budget-item-row';
            tr.innerHTML = `
                <td class="p-2"><input type="text" name="sections[${sIdx}][items][${iIdx}][item_name]" placeholder="Item description" class="pyc-input py-1.5 w-full text-xs"></td>
                <td class="p-2"><input type="text" name="sections[${sIdx}][items][${iIdx}][quantity_label]" placeholder="e.g. 3kg / Allowance" oninput="pycAutoCalcRow(this)" class="pyc-input py-1.5 w-full text-xs" data-qty-input></td>
                <td class="p-2"><input type="text" name="sections[${sIdx}][items][${iIdx}][unit_price_label]" placeholder="e.g. 45/kg or -" oninput="pycAutoCalcRow(this)" class="pyc-input py-1.5 w-full text-xs" data-unit-input></td>
                <td class="p-2"><input type="text" name="sections[${sIdx}][items][${iIdx}][total_ghs]" value="0.00" oninput="pycRecalcBudgetTotals()" class="pyc-input py-1.5 w-full text-xs text-right font-mono font-bold" data-total-input></td>
                <td class="p-2 text-center"><button type="button" onclick="this.closest('tr').remove(); pycRecalcBudgetTotals();" class="text-rose-600 font-bold hover:text-rose-800 cursor-pointer">&times;</button></td>`;
            tbody.appendChild(tr);
        };

        window.pycAutoCalcRow = function (el) {
            const tr = el.closest('tr');
            const qStr = (tr.querySelector('[data-qty-input]')?.value || '').trim();
            const uStr = (tr.querySelector('[data-unit-input]')?.value || '').trim();
            const qMatch = qStr.match(/^(\d+(?:\.\d+)?)/);
            const uMatch = uStr.match(/^(\d+(?:\.\d+)?)/);
            if (qMatch && uMatch) {
                const total = parseFloat(qMatch[1]) * parseFloat(uMatch[1]);
                const totalInput = tr.querySelector('[data-total-input]');
                if (totalInput && !isNaN(total)) {
                    totalInput.value = total.toFixed(2);
                    window.pycRecalcBudgetTotals();
                }
            }
        };

        window.pycRecalcBudgetTotals = function () {
            const sections = document.querySelectorAll('.pyc-budget-section');
            let grand = 0;
            const parts = [];
            sections.forEach((sec, idx) => {
                const numEl = sec.querySelector('[data-sec-num]');
                if (numEl) numEl.textContent = (idx + 1) + '.';
                let secSum = 0;
                sec.querySelectorAll('[data-total-input]').forEach((inp) => {
                    const v = parseFloat(inp.value);
                    if (!isNaN(v) && v >= 0) secSum += v;
                });
                grand += secSum;
                const subEl = sec.querySelector('[data-sec-subtotal]');
                if (subEl) subEl.textContent = 'GHS ' + secSum.toFixed(2);
                const titleInp = sec.querySelector('input[name*="[title]"]');
                if (titleInp && titleInp.value.trim()) {
                    parts.push(titleInp.value.trim() + ' (' + secSum.toFixed(2) + ')');
                }
            });
            const grandEl = document.getElementById('pycGrandTotalLabel');
            const hiddenEl = document.getElementById('pycAllocatedGhsHidden');
            const formulaEl = document.getElementById('pycGrandFormula');
            if (grandEl) grandEl.textContent = 'GHS ' + grand.toFixed(2);
            if (hiddenEl && sections.length > 0) hiddenEl.value = grand.toFixed(2);
            if (formulaEl) formulaEl.textContent = parts.length ? ('GRAND TOTAL = ' + parts.join(' + ')) : 'Sum of all section subtotals';
        };
    </script>
@endcomponent
