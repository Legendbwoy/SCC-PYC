@component('layouts.app', [
    'title' => 'Reports & Exports',
    'heading' => 'Executive & Auditor Reports',
    'subheading' => 'Comprehensive membership, financial ledger, events, and communications analytics with growth margins and branded CYC PDF/CSV exports.',
])
    <!-- Date Filter & Export Actions -->
    <div class="pyc-card p-5 flex flex-wrap items-end justify-between gap-4">
        <form method="GET" action="{{ route('reports.index') }}" class="flex flex-wrap items-end gap-3">
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">From Date</label>
                <input type="date" name="from" value="{{ $snapshot['from_date'] }}" class="pyc-input py-2">
            </div>
            <div>
                <label class="block text-xs font-semibold text-slate-700 mb-1">To Date</label>
                <input type="date" name="to" value="{{ $snapshot['to_date'] }}" class="pyc-input py-2">
            </div>
            <button type="submit" class="btn-pyc-primary py-2 px-4 text-xs">
                <x-pyc-icon name="funnel" class="h-3.5 w-3.5" />
                <span>Apply Period</span>
            </button>
        </form>

        @can('reports.export')
            <div class="flex flex-wrap gap-2 text-xs">
                <a href="{{ route('reports.comprehensive-pdf', ['from' => $snapshot['from_date'], 'to' => $snapshot['to_date']]) }}"
                   class="inline-flex items-center gap-1.5 rounded-xl bg-gradient-to-r from-[#0F2D59] to-[#1E549F] px-3.5 py-2 font-extrabold text-[#F5C542] hover:opacity-95 shadow-sm">
                    <x-pyc-icon name="download" />
                    <span>Export Full CYC Report (PDF)</span>
                </a>
                <a href="{{ route('reports.executive-summary') }}"
                   class="inline-flex items-center gap-1.5 rounded-xl bg-slate-900 px-3 py-2 font-bold text-white hover:bg-slate-800 shadow-2xs">
                    <x-pyc-icon name="download" />
                    <span>Governance Overview (PDF)</span>
                </a>
                @foreach([
                    'trial_balance' => 'Trial Balance',
                    'income_expenditure' => 'Income & Expenditure',
                    'member_arrears' => 'Member Arrears',
                    'membership_register' => 'Membership Register',
                    'expenses_register' => 'Expenses Register',
                    'budget_reconciliation' => 'Budget Reconciliation',
                ] as $key => $label)
                    <div class="inline-flex rounded-xl border border-slate-200 overflow-hidden bg-slate-50/80">
                        <span class="px-2.5 py-1.5 font-semibold text-slate-700">{{ $label }}:</span>
                        <a href="{{ route('reports.export', ['format' => 'pdf', 'report' => $key, 'from' => $snapshot['from_date'], 'to' => $snapshot['to_date']]) }}"
                           class="inline-flex items-center gap-1 px-2.5 py-1.5 bg-white hover:bg-sky-50 font-bold text-[#0F2D59] border-l border-slate-200"><x-pyc-icon name="download" class="h-3 w-3" /><span>PDF</span></a>
                        <a href="{{ route('reports.export', ['format' => 'csv', 'report' => $key, 'from' => $snapshot['from_date'], 'to' => $snapshot['to_date']]) }}"
                           class="inline-flex items-center gap-1 px-2.5 py-1.5 bg-white hover:bg-emerald-50 font-bold text-emerald-700 border-l border-slate-200"><x-pyc-icon name="download" class="h-3 w-3" /><span>Excel CSV</span></a>
                    </div>
                @endforeach
            </div>
        @endcan
    </div>

    <!-- 4 Growth Margin & Executive KPI Cards -->
    <div class="pyc-snap-grid grid-cols-1 sm:grid sm:grid-cols-2 xl:grid-cols-4 gap-4">
        @php $g = $snapshot['growth']; @endphp
        <div class="pyc-kpi-blue">
            <div class="flex items-center justify-between gap-2">
                <p class="text-xs font-semibold text-slate-500">Active Membership</p>
                <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold {{ $g['membership_growth_pct'] >= 0 ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-700' }}">
                    {{ $g['membership_growth_pct'] >= 0 ? '+' : '' }}{{ $g['membership_growth_pct'] }}% growth
                </span>
            </div>
            <p class="mt-1.5 text-2xl font-extrabold text-slate-900">{{ number_format($snapshot['membership']['by_status']['active'] ?? 0) }}</p>
            <p class="mt-1 text-xs font-semibold text-[#1E549F]">+{{ $g['new_members_current'] }} joined in period (vs {{ $g['new_members_prev'] }} prior)</p>
        </div>

        <div class="pyc-kpi-green">
            <div class="flex items-center justify-between gap-2">
                <p class="text-xs font-semibold text-slate-500">Recognized Income</p>
                <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold {{ $g['income_growth_pct'] >= 0 ? 'bg-emerald-100 text-emerald-800' : 'bg-rose-100 text-rose-700' }}">
                    {{ $g['income_growth_pct'] >= 0 ? '+' : '' }}{{ $g['income_growth_pct'] }}% margin
                </span>
            </div>
            <p class="mt-1.5 text-2xl font-extrabold text-emerald-800">{{ $g['income_current']->format() }}</p>
            <p class="mt-1 text-xs font-semibold text-emerald-700">Period-over-period revenue trend</p>
        </div>

        <div class="pyc-kpi-amber">
            <div class="flex items-center justify-between gap-2">
                <p class="text-xs font-semibold text-slate-500">Expenses &amp; Net Surplus</p>
                <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold {{ $g['surplus_margin_pct'] >= 0 ? 'bg-sky-100 text-[#0F2D59]' : 'bg-rose-100 text-rose-700' }}">
                    {{ $g['surplus_margin_pct'] }}% surplus
                </span>
            </div>
            <p class="mt-1.5 text-2xl font-extrabold text-slate-900">{{ $g['expenses_current']->format() }}</p>
            <p class="mt-1 text-xs font-semibold text-amber-800">Net Surplus: {{ $g['surplus']->format() }}</p>
        </div>

        <div class="pyc-kpi-purple">
            <div class="flex items-center justify-between gap-2">
                <p class="text-xs font-semibold text-slate-500">Dues Collection Rate</p>
                <span class="px-2 py-0.5 rounded-full text-[10px] font-extrabold bg-violet-100 text-violet-800">
                    {{ number_format($snapshot['roster_count'] ?? 0) }} roster duties
                </span>
            </div>
            <p class="mt-1.5 text-2xl font-extrabold text-slate-900">{{ $g['dues_collection_rate_pct'] }}%</p>
            <p class="mt-1 text-xs font-semibold text-violet-700">
                {{ $snapshot['finance']['dues_totals']['collected']->format() }} / {{ $snapshot['finance']['dues_totals']['expected']->format() }}
            </p>
        </div>
    </div>

    <!-- Visual Charts Row 1: Financial Trend & Membership Onboarding Growth -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="pyc-card p-6">
            <h2 class="text-base font-extrabold text-slate-900 mb-1">6-Month Income vs. Expenses Trend (GHS)</h2>
            <p class="text-xs text-slate-500 mb-4">Monthly recognized revenue compared against posted expenses.</p>
            <canvas id="pycFinanceTrendChart" height="150"></canvas>
        </div>

        <div class="pyc-card p-6">
            <h2 class="text-base font-extrabold text-slate-900 mb-1">6-Month Membership Growth</h2>
            <p class="text-xs text-slate-500 mb-4">New youth applications &amp; registrations recorded per month.</p>
            <canvas id="pycMemberGrowthChart" height="150"></canvas>
        </div>
    </div>

    <!-- Visual Charts Row 2: Society Distribution & Status / Events -->
    <div class="grid grid-cols-1 lg:grid-cols-3 gap-6">
        <div class="pyc-card p-6">
            <h2 class="text-base font-extrabold text-slate-900 mb-4">Membership by Status</h2>
            <canvas id="pycMembershipChart" height="175"></canvas>
        </div>

        <div class="pyc-card p-6">
            <h2 class="text-base font-extrabold text-slate-900 mb-4">Active Members by Society</h2>
            <canvas id="pycSocietyChart" height="175"></canvas>
        </div>

        <div class="pyc-card p-6">
            <h2 class="text-base font-extrabold text-slate-900 mb-4">Recent Event Turnout</h2>
            <canvas id="pycEventTurnoutChart" height="175"></canvas>
        </div>
    </div>

    <!-- Cash Book & Bank Book Summary -->
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <div class="pyc-kpi-blue">
            <div class="flex justify-between items-center mb-2">
                <h2 class="text-base font-extrabold text-slate-900">Cash Book (1010 — Cash in Hand)</h2>
                <span class="font-mono text-sm font-extrabold text-[#0F2D59]">{{ $snapshot['finance']['cash_book']['net_formatted'] }}</span>
            </div>
            <p class="text-xs text-slate-600">{{ count($snapshot['finance']['cash_book']['lines']) }} posted journal line(s) in period.</p>
        </div>

        <div class="pyc-kpi-green">
            <div class="flex justify-between items-center mb-2">
                <h2 class="text-base font-extrabold text-slate-900">Bank Book (1020 — CYC Bank Account)</h2>
                <span class="font-mono text-sm font-extrabold text-emerald-800">{{ $snapshot['finance']['bank_book']['net_formatted'] }}</span>
            </div>
            <p class="text-xs text-slate-600">{{ count($snapshot['finance']['bank_book']['lines']) }} posted journal line(s) in period.</p>
        </div>
    </div>

    <!-- Budget Reconciliation & Balances Report -->
    <div class="pyc-card overflow-hidden">
        <div class="pyc-card-header flex-wrap gap-3">
            <div>
                <h2 class="text-base font-extrabold text-slate-900">Budget Reconciliation &amp; Remaining Balances</h2>
                <p class="text-xs text-slate-500">Event &amp; Non-Event budget allocations reconciled against approved and paid expenses.</p>
            </div>
            <div class="flex flex-wrap items-center gap-3 text-xs">
                <span class="px-2.5 py-1 rounded-full bg-slate-100 font-bold text-slate-700">Allocated: {{ $budgetReport['allocated_formatted'] }}</span>
                <span class="px-2.5 py-1 rounded-full bg-amber-50 font-bold text-amber-800">Spent: {{ $budgetReport['spent_formatted'] }}</span>
                <span class="px-2.5 py-1 rounded-full font-extrabold {{ $budgetReport['is_over_budget'] ? 'bg-rose-50 text-rose-700' : 'bg-emerald-50 text-emerald-700' }}">
                    Balance: {{ $budgetReport['remaining_formatted'] }}
                </span>
            </div>
        </div>
        <div class="overflow-x-auto">
            <table class="min-w-full divide-y divide-slate-200 text-xs">
                <thead class="pyc-thead">
                    <tr>
                        <th class="px-4 py-3 text-left font-semibold">Budget &amp; Type</th>
                        <th class="px-4 py-3 text-left font-semibold">Event / Period</th>
                        <th class="px-4 py-3 text-right font-semibold">Allocated</th>
                        <th class="px-4 py-3 text-right font-semibold">Spent (Approved/Paid)</th>
                        <th class="px-4 py-3 text-right font-semibold">Pending</th>
                        <th class="px-4 py-3 text-right font-semibold">Remaining Balance</th>
                        <th class="px-4 py-3 text-right font-semibold">Utilization</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse($budgetReport['rows'] as $row)
                        @php
                            $b = $row['budget'];
                            $r = $row['reconciliation'];
                        @endphp
                        <tr>
                            <td class="px-4 py-3">
                                <p class="font-bold text-slate-900">{{ $b->title }}</p>
                                <span class="inline-block mt-0.5 px-2 py-0.5 rounded-full text-[10px] font-bold uppercase {{ $b->budget_type === 'event' ? 'bg-sky-100 text-[#0F2D59]' : 'bg-indigo-100 text-indigo-800' }}">
                                    {{ $b->budget_type === 'event' ? 'Event Budget' : 'Non-Event Budget' }}
                                </span>
                            </td>
                            <td class="px-4 py-3 text-slate-600">
                                {{ $b->event?->title ?? ($b->period_label ?: 'General / Operational') }}
                            </td>
                            <td class="px-4 py-3 text-right font-mono font-semibold text-slate-900">{{ $r['allocated_formatted'] }}</td>
                            <td class="px-4 py-3 text-right font-mono font-semibold text-slate-800">{{ $r['spent_formatted'] }}</td>
                            <td class="px-4 py-3 text-right font-mono text-amber-700">{{ $r['pending_formatted'] }}</td>
                            <td class="px-4 py-3 text-right font-mono font-extrabold {{ $r['is_over_budget'] ? 'text-rose-600' : 'text-emerald-700' }}">
                                {{ $r['remaining_formatted'] }}
                            </td>
                            <td class="px-4 py-3 text-right font-mono font-bold text-slate-700">{{ $r['utilization_pct'] }}%</td>
                        </tr>
                    @empty
                        <tr>
                            <td colspan="7" class="px-4 py-8 text-center text-slate-400">No budgets created yet.</td>
                        </tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    <script>
        document.addEventListener('DOMContentLoaded', function () {
            if (!window.Chart) return;

            const finTrendEl = document.getElementById('pycFinanceTrendChart');
            if (finTrendEl) {
                new window.Chart(finTrendEl, {
                    type: 'bar',
                    data: {
                        labels: @json($snapshot['trends']['labels']),
                        datasets: [
                            {
                                label: 'Income (GHS)',
                                data: @json($snapshot['trends']['income']),
                                backgroundColor: '#16A34A',
                                borderRadius: 6
                            },
                            {
                                label: 'Expenses (GHS)',
                                data: @json($snapshot['trends']['expenses']),
                                backgroundColor: '#E11D48',
                                borderRadius: 6
                            }
                        ]
                    },
                    options: { responsive: true }
                });
            }

            const memGrowthEl = document.getElementById('pycMemberGrowthChart');
            if (memGrowthEl) {
                new window.Chart(memGrowthEl, {
                    type: 'line',
                    data: {
                        labels: @json($snapshot['trends']['labels']),
                        datasets: [{
                            label: 'New Members',
                            data: @json($snapshot['trends']['members_joined']),
                            borderColor: '#0F2D59',
                            backgroundColor: 'rgba(30, 84, 159, 0.14)',
                            fill: true,
                            tension: 0.35
                        }]
                    },
                    options: { responsive: true, plugins: { legend: { display: false } } }
                });
            }

            const memCtx = document.getElementById('pycMembershipChart');
            if (memCtx) {
                new window.Chart(memCtx, {
                    type: 'doughnut',
                    data: {
                        labels: ['Active', 'Pending', 'Rejected', 'Archived'],
                        datasets: [{
                            data: [
                                {{ (int) ($snapshot['membership']['by_status']['active'] ?? 0) }},
                                {{ (int) ($snapshot['membership']['by_status']['pending'] ?? 0) }},
                                {{ (int) ($snapshot['membership']['by_status']['rejected'] ?? 0) }},
                                {{ (int) ($snapshot['membership']['by_status']['archived'] ?? 0) }}
                            ],
                            backgroundColor: ['#22C55E', '#F59E0B', '#E11D48', '#64748B']
                        }]
                    },
                    options: { responsive: true }
                });
            }

            const socEl = document.getElementById('pycSocietyChart');
            if (socEl) {
                new window.Chart(socEl, {
                    type: 'bar',
                    data: {
                        labels: @json($snapshot['membership']['by_group']->pluck('name')->values()),
                        datasets: [{
                            label: 'Active Members',
                            data: @json($snapshot['membership']['by_group']->pluck('members_count')->values()),
                            backgroundColor: '#1E549F',
                            borderRadius: 6
                        }]
                    },
                    options: { indexAxis: 'y', responsive: true, plugins: { legend: { display: false } } }
                });
            }

            const evEl = document.getElementById('pycEventTurnoutChart');
            if (evEl) {
                new window.Chart(evEl, {
                    type: 'bar',
                    data: {
                        labels: @json($snapshot['events']->take(5)->pluck('title')->values()),
                        datasets: [
                            {
                                label: 'Registered',
                                data: @json($snapshot['events']->take(5)->pluck('registered_count')->values()),
                                backgroundColor: '#93C5FD',
                                borderRadius: 5
                            },
                            {
                                label: 'Attended',
                                data: @json($snapshot['events']->take(5)->pluck('attended_count')->values()),
                                backgroundColor: '#0F2D59',
                                borderRadius: 5
                            }
                        ]
                    },
                    options: { responsive: true }
                });
            }
        });
    </script>
@endcomponent
