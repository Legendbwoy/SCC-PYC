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
            <div class="flex flex-wrap items-center gap-2 text-xs">
                <a href="{{ route('reports.comprehensive-pdf', ['from' => $snapshot['from_date'], 'to' => $snapshot['to_date']]) }}"
                   class="inline-flex items-center gap-1.5 rounded-xl bg-gradient-to-r from-[#0F2D59] to-[#1E549F] px-3.5 py-2 font-extrabold text-[#F5C542] hover:opacity-95 shadow-sm">
                    <x-pyc-icon name="download" />
                    <span>Full CYC Report (PDF)</span>
                </a>
                <a href="{{ route('reports.executive-summary') }}"
                   class="inline-flex items-center gap-1.5 rounded-xl bg-slate-900 px-3 py-2 font-bold text-white hover:bg-slate-800 shadow-2xs">
                    <x-pyc-icon name="download" />
                    <span>Governance Overview (PDF)</span>
                </a>
            </div>
        @endcan
    </div>

    <!-- Report Section Tabs (View Everything On-Screen First) -->
    <div class="flex flex-wrap items-center gap-1.5 rounded-2xl bg-white p-1.5 border border-slate-200 shadow-2xs text-xs font-extrabold">
        <button type="button" data-report-tab="overview" onclick="pycSwitchReportTab('overview')"
                class="pyc-rep-tab px-3.5 py-2 rounded-xl bg-[#0F2D59] text-white cursor-pointer">
            Overview &amp; Charts
        </button>
        <button type="button" data-report-tab="statements" onclick="pycSwitchReportTab('statements')"
                class="pyc-rep-tab px-3.5 py-2 rounded-xl text-slate-600 hover:text-[#0F2D59] cursor-pointer">
            Financial Statements
        </button>
        <button type="button" data-report-tab="costing" onclick="pycSwitchReportTab('costing')"
                class="pyc-rep-tab px-3.5 py-2 rounded-xl text-slate-600 hover:text-[#0F2D59] cursor-pointer">
            Cost Accounting
        </button>
        <button type="button" data-report-tab="budgets" onclick="pycSwitchReportTab('budgets')"
                class="pyc-rep-tab px-3.5 py-2 rounded-xl text-slate-600 hover:text-[#0F2D59] cursor-pointer">
            Budgets
        </button>
        <button type="button" data-report-tab="registers" onclick="pycSwitchReportTab('registers')"
                class="pyc-rep-tab px-3.5 py-2 rounded-xl text-slate-600 hover:text-[#0F2D59] cursor-pointer">
            Registers &amp; Arrears
        </button>
    </div>

    <div id="pycReportPanel-overview" class="pyc-rep-panel space-y-6">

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
    </div>{{-- End Overview Tab --}}

    <!-- Statement of Financial Position (Balance Sheet) & Income/Expenditure -->
    @php
        $bs = $snapshot['finance']['balance_sheet'];
        $ie = $snapshot['finance']['income_expenditure'];
        $tb = $snapshot['finance']['trial_balance'];
        $ca = $snapshot['finance']['cost_accounting'];
    @endphp
    <div id="pycReportPanel-statements" class="pyc-rep-panel hidden space-y-6">
        @can('reports.export')
            <div class="flex flex-wrap items-center justify-end gap-2 text-xs">
                @foreach(['balance_sheet' => 'Balance Sheet', 'income_expenditure' => 'Income & Expenditure', 'trial_balance' => 'Trial Balance'] as $ek => $el)
                    <div class="inline-flex rounded-xl border border-slate-200 overflow-hidden bg-white">
                        <span class="px-2.5 py-1.5 font-semibold text-slate-700">{{ $el }}:</span>
                        <a href="{{ route('reports.export', ['format' => 'pdf', 'report' => $ek, 'from' => $snapshot['from_date'], 'to' => $snapshot['to_date']]) }}" class="px-2.5 py-1.5 hover:bg-sky-50 font-bold text-[#0F2D59] border-l border-slate-200">PDF</a>
                        <a href="{{ route('reports.export', ['format' => 'csv', 'report' => $ek, 'from' => $snapshot['from_date'], 'to' => $snapshot['to_date']]) }}" class="px-2.5 py-1.5 hover:bg-emerald-50 font-bold text-emerald-700 border-l border-slate-200">CSV</a>
                    </div>
                @endforeach
            </div>
        @endcan
    <div class="grid grid-cols-1 lg:grid-cols-2 gap-6">
        <!-- Balance Sheet -->
        <div class="pyc-card overflow-hidden">
            <div class="pyc-card-header flex-wrap gap-2">
                <div>
                    <h2 class="text-base font-extrabold text-slate-900">Statement of Financial Position (Balance Sheet)</h2>
                    <p class="text-xs text-slate-500">As of {{ $bs['as_of'] }}</p>
                </div>
                <span class="px-2.5 py-1 rounded-full text-[11px] font-extrabold {{ $bs['is_balanced'] ? 'bg-emerald-50 text-emerald-700' : 'bg-rose-50 text-rose-700' }}">
                    {{ $bs['is_balanced'] ? 'Balanced' : 'Variance Detected' }}
                </span>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-xs">
                    <thead class="pyc-thead">
                        <tr>
                            <th class="px-4 py-2.5 text-left font-semibold">Code</th>
                            <th class="px-4 py-2.5 text-left font-semibold">Account</th>
                            <th class="px-4 py-2.5 text-right font-semibold">Balance</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr class="bg-slate-50/80"><td colspan="3" class="px-4 py-2 font-extrabold text-[#0F2D59] uppercase text-[10px]">Assets</td></tr>
                        @forelse($bs['assets'] as $a)
                            <tr>
                                <td class="px-4 py-2 font-mono text-slate-500">{{ $a['code'] }}</td>
                                <td class="px-4 py-2 font-semibold text-slate-800">{{ $a['name'] }}</td>
                                <td class="px-4 py-2 text-right font-mono font-bold text-slate-900">{{ $a['formatted_amount'] }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="px-4 py-2 text-slate-400">No asset balances recorded.</td></tr>
                        @endforelse
                        <tr class="bg-sky-50/70 font-extrabold">
                            <td colspan="2" class="px-4 py-2.5 text-[#0F2D59]">Total Assets</td>
                            <td class="px-4 py-2.5 text-right font-mono text-[#0F2D59]">{{ $bs['total_assets']['formatted_amount'] ?? 'GHS 0.00' }}</td>
                        </tr>

                        <tr class="bg-slate-50/80"><td colspan="3" class="px-4 py-2 font-extrabold text-[#0F2D59] uppercase text-[10px]">Liabilities &amp; Equity / Accumulated Funds</td></tr>
                        @foreach($bs['liabilities'] as $l)
                            <tr>
                                <td class="px-4 py-2 font-mono text-slate-500">{{ $l['code'] }}</td>
                                <td class="px-4 py-2 font-semibold text-slate-800">{{ $l['name'] }}</td>
                                <td class="px-4 py-2 text-right font-mono font-bold text-slate-900">{{ $l['formatted_amount'] }}</td>
                            </tr>
                        @endforeach
                        @foreach($bs['equity'] as $eq)
                            <tr>
                                <td class="px-4 py-2 font-mono text-slate-500">{{ $eq['code'] }}</td>
                                <td class="px-4 py-2 font-semibold text-slate-800">{{ $eq['name'] }}</td>
                                <td class="px-4 py-2 text-right font-mono font-bold text-slate-900">{{ $eq['formatted_amount'] }}</td>
                            </tr>
                        @endforeach
                        <tr>
                            <td class="px-4 py-2 font-mono text-slate-500">3900</td>
                            <td class="px-4 py-2 font-semibold text-slate-800">Accumulated Surplus / (Deficit)</td>
                            <td class="px-4 py-2 text-right font-mono font-bold text-slate-900">{{ $bs['accumulated_surplus']['formatted_amount'] ?? 'GHS 0.00' }}</td>
                        </tr>
                        <tr class="bg-emerald-50/70 font-extrabold">
                            <td colspan="2" class="px-4 py-2.5 text-emerald-900">Total Liabilities &amp; Funds</td>
                            <td class="px-4 py-2.5 text-right font-mono text-emerald-900">{{ $bs['total_liabilities_and_funds']['formatted_amount'] ?? 'GHS 0.00' }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>

        <!-- Income & Expenditure Statement -->
        <div class="pyc-card overflow-hidden">
            <div class="pyc-card-header flex-wrap gap-2">
                <div>
                    <h2 class="text-base font-extrabold text-slate-900">Income &amp; Expenditure Statement</h2>
                    <p class="text-xs text-slate-500">{{ $ie['from_date'] }} to {{ $ie['to_date'] }}</p>
                </div>
                <span class="px-2.5 py-1 rounded-full text-[11px] font-extrabold bg-sky-50 text-[#0F2D59]">
                    Net: {{ $ie['net_surplus']['formatted_amount'] ?? 'GHS 0.00' }}
                </span>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-xs">
                    <thead class="pyc-thead">
                        <tr>
                            <th class="px-4 py-2.5 text-left font-semibold">Code</th>
                            <th class="px-4 py-2.5 text-left font-semibold">Revenue / Expense Account</th>
                            <th class="px-4 py-2.5 text-right font-semibold">Amount</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        <tr class="bg-slate-50/80"><td colspan="3" class="px-4 py-2 font-extrabold text-emerald-800 uppercase text-[10px]">Recognized Income</td></tr>
                        @forelse($ie['income'] as $inc)
                            <tr>
                                <td class="px-4 py-2 font-mono text-slate-500">{{ $inc['code'] }}</td>
                                <td class="px-4 py-2 font-semibold text-slate-800">{{ $inc['name'] }}</td>
                                <td class="px-4 py-2 text-right font-mono font-bold text-emerald-700">{{ $inc['formatted_amount'] }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="px-4 py-2 text-slate-400">No income posted in period.</td></tr>
                        @endforelse
                        <tr class="bg-emerald-50/60 font-extrabold">
                            <td colspan="2" class="px-4 py-2 text-emerald-900">Total Income</td>
                            <td class="px-4 py-2 text-right font-mono text-emerald-900">{{ $ie['total_income']['formatted_amount'] ?? 'GHS 0.00' }}</td>
                        </tr>

                        <tr class="bg-slate-50/80"><td colspan="3" class="px-4 py-2 font-extrabold text-rose-800 uppercase text-[10px]">Expenditure</td></tr>
                        @forelse($ie['expenses'] as $exp)
                            <tr>
                                <td class="px-4 py-2 font-mono text-slate-500">{{ $exp['code'] }}</td>
                                <td class="px-4 py-2 font-semibold text-slate-800">{{ $exp['name'] }}</td>
                                <td class="px-4 py-2 text-right font-mono font-bold text-rose-700">{{ $exp['formatted_amount'] }}</td>
                            </tr>
                        @empty
                            <tr><td colspan="3" class="px-4 py-2 text-slate-400">No expenses posted in period.</td></tr>
                        @endforelse
                        <tr class="bg-rose-50/60 font-extrabold">
                            <td colspan="2" class="px-4 py-2 text-rose-900">Total Expenditure</td>
                            <td class="px-4 py-2 text-right font-mono text-rose-900">{{ $ie['total_expenses']['formatted_amount'] ?? 'GHS 0.00' }}</td>
                        </tr>
                    </tbody>
                </table>
            </div>
        </div>
    </div>

        <!-- On-Screen Trial Balance -->
        <div class="pyc-card overflow-hidden">
            <div class="pyc-card-header">
                <div>
                    <h2 class="text-base font-extrabold text-slate-900">Trial Balance</h2>
                    <p class="text-xs text-slate-500">{{ $trialBalanceDataset['period_label'] }}</p>
                </div>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-xs">
                    <thead class="pyc-thead">
                        <tr>
                            @foreach($trialBalanceDataset['headers'] as $th)
                                <th class="px-4 py-2.5 text-left font-semibold">{{ $th }}</th>
                            @endforeach
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($trialBalanceDataset['rows'] as $tr)
                            <tr>
                                @foreach($tr as $cell)
                                    <td class="px-4 py-2 font-mono text-slate-800">{{ $cell }}</td>
                                @endforeach
                            </tr>
                        @empty
                            <tr><td colspan="{{ count($trialBalanceDataset['headers']) }}" class="px-4 py-6 text-center text-slate-400">No ledger balances yet.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    </div>{{-- End Statements Tab --}}

    <!-- Cost Accounting & Cost-Center Profitability -->
    <div id="pycReportPanel-costing" class="pyc-rep-panel hidden space-y-4">
        @can('reports.export')
            <div class="flex justify-end gap-2 text-xs">
                <a href="{{ route('reports.export', ['format' => 'pdf', 'report' => 'cost_accounting', 'from' => $snapshot['from_date'], 'to' => $snapshot['to_date']]) }}" class="px-3 py-1.5 rounded-xl border border-slate-200 bg-white font-bold text-[#0F2D59] hover:bg-sky-50">Export Cost Accounting PDF</a>
                <a href="{{ route('reports.export', ['format' => 'csv', 'report' => 'cost_accounting', 'from' => $snapshot['from_date'], 'to' => $snapshot['to_date']]) }}" class="px-3 py-1.5 rounded-xl border border-slate-200 bg-white font-bold text-emerald-700 hover:bg-emerald-50">Export Excel CSV</a>
            </div>
        @endcan
    <div class="pyc-card overflow-hidden">
        <div class="pyc-card-header flex-wrap gap-3">
            <div>
                <h2 class="text-base font-extrabold text-slate-900">Cost Accounting &amp; Cost-Center Analysis</h2>
                <p class="text-xs text-slate-500">Unit economics, category cost pools, and event vs. operational cost-center profitability.</p>
            </div>
            <div class="flex flex-wrap items-center gap-2 text-xs">
                <span class="px-2.5 py-1 rounded-full bg-slate-100 font-bold text-slate-700">Cost / Member: {{ $ca['cost_per_member_formatted'] }}</span>
                <span class="px-2.5 py-1 rounded-full bg-emerald-50 font-bold text-emerald-800">Rev / Member: {{ $ca['revenue_per_member_formatted'] }}</span>
                <span class="px-2.5 py-1 rounded-full bg-sky-50 font-extrabold text-[#0F2D59]">Operating Ratio: {{ $ca['operating_ratio_pct'] }}%</span>
            </div>
        </div>
        <div class="grid grid-cols-1 lg:grid-cols-2 divide-y lg:divide-y-0 lg:divide-x divide-slate-200">
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-xs">
                    <thead class="pyc-thead">
                        <tr>
                            <th class="px-4 py-2.5 text-left font-semibold">Cost Pool (Category)</th>
                            <th class="px-4 py-2.5 text-right font-semibold">Vouchers</th>
                            <th class="px-4 py-2.5 text-right font-semibold">Avg Cost</th>
                            <th class="px-4 py-2.5 text-right font-semibold">Total &amp; Share</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($ca['by_category'] as $cat)
                            <tr>
                                <td class="px-4 py-2.5">
                                    <p class="font-bold text-slate-900">{{ $cat['category'] }}</p>
                                    <p class="font-mono text-[10px] text-slate-400">Acct {{ $cat['account_code'] }}</p>
                                </td>
                                <td class="px-4 py-2.5 text-right font-mono">{{ $cat['voucher_count'] }}</td>
                                <td class="px-4 py-2.5 text-right font-mono text-slate-600">{{ $cat['avg_formatted'] }}</td>
                                <td class="px-4 py-2.5 text-right font-mono">
                                    <span class="font-bold text-slate-900">{{ $cat['total_formatted'] }}</span>
                                    <span class="block text-[10px] text-slate-500">{{ $cat['share_pct'] }}%</span>
                                </td>
                            </tr>
                        @empty
                            <tr><td colspan="4" class="px-4 py-6 text-center text-slate-400">No approved/paid costs in this period.</td></tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200 text-xs">
                    <thead class="pyc-thead">
                        <tr>
                            <th class="px-4 py-2.5 text-left font-semibold">Cost Center</th>
                            <th class="px-4 py-2.5 text-right font-semibold">Revenue</th>
                            <th class="px-4 py-2.5 text-right font-semibold">Direct Cost</th>
                            <th class="px-4 py-2.5 text-right font-semibold">Net / Unit Cost</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @foreach($ca['cost_centers'] as $cc)
                            <tr>
                                <td class="px-4 py-2.5">
                                    <p class="font-bold text-slate-900">{{ $cc['name'] }}</p>
                                    <p class="text-[10px] text-slate-500">{{ $cc['type'] }}</p>
                                </td>
                                <td class="px-4 py-2.5 text-right font-mono text-emerald-700 font-semibold">{{ $cc['revenue_formatted'] }}</td>
                                <td class="px-4 py-2.5 text-right font-mono text-rose-700 font-semibold">{{ $cc['cost_formatted'] }}</td>
                                <td class="px-4 py-2.5 text-right font-mono">
                                    <span class="font-extrabold {{ $cc['net_pesewas'] >= 0 ? 'text-emerald-700' : 'text-rose-600' }}">{{ $cc['net_formatted'] }}</span>
                                    <span class="block text-[10px] text-slate-500">{{ $cc['cost_per_attendee_formatted'] }}</span>
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>
        </div>
    </div>
    </div>{{-- End Costing Tab --}}

    <!-- Budget Reconciliation & Balances Report -->
    <div id="pycReportPanel-budgets" class="pyc-rep-panel hidden space-y-4">
        @can('reports.export')
            <div class="flex justify-end gap-2 text-xs">
                <a href="{{ route('reports.export', ['format' => 'pdf', 'report' => 'budget_reconciliation', 'from' => $snapshot['from_date'], 'to' => $snapshot['to_date']]) }}" class="px-3 py-1.5 rounded-xl border border-slate-200 bg-white font-bold text-[#0F2D59] hover:bg-sky-50">Export Budgets PDF</a>
                <a href="{{ route('reports.export', ['format' => 'csv', 'report' => 'budget_reconciliation', 'from' => $snapshot['from_date'], 'to' => $snapshot['to_date']]) }}" class="px-3 py-1.5 rounded-xl border border-slate-200 bg-white font-bold text-emerald-700 hover:bg-emerald-50">Export Excel CSV</a>
            </div>
        @endcan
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
    </div>{{-- End Budgets Tab --}}

    <!-- Registers & Arrears Tab (Viewable On-Screen) -->
    <div id="pycReportPanel-registers" class="pyc-rep-panel hidden space-y-6">
        @foreach([
            ['key' => 'member_arrears', 'dataset' => $arrearsDataset],
            ['key' => 'expenses_register', 'dataset' => $expensesDataset],
            ['key' => 'membership_register', 'dataset' => $membershipDataset],
        ] as $regBlock)
            @php $ds = $regBlock['dataset']; @endphp
            <div class="pyc-card overflow-hidden">
                <div class="pyc-card-header flex-wrap gap-2">
                    <div>
                        <h2 class="text-base font-extrabold text-slate-900">{{ $ds['title'] }}</h2>
                        <p class="text-xs text-slate-500">{{ $ds['period_label'] }} &bull; {{ count($ds['rows']) }} record(s)</p>
                    </div>
                    @can('reports.export')
                        <div class="inline-flex rounded-xl border border-slate-200 overflow-hidden bg-white text-xs">
                            <a href="{{ route('reports.export', ['format' => 'pdf', 'report' => $regBlock['key'], 'from' => $snapshot['from_date'], 'to' => $snapshot['to_date']]) }}" class="px-3 py-1.5 hover:bg-sky-50 font-bold text-[#0F2D59]">PDF</a>
                            <a href="{{ route('reports.export', ['format' => 'csv', 'report' => $regBlock['key'], 'from' => $snapshot['from_date'], 'to' => $snapshot['to_date']]) }}" class="px-3 py-1.5 hover:bg-emerald-50 font-bold text-emerald-700 border-l border-slate-200">Excel CSV</a>
                        </div>
                    @endcan
                </div>
                <div class="overflow-x-auto max-h-96">
                    <table class="min-w-full divide-y divide-slate-200 text-xs">
                        <thead class="pyc-thead sticky top-0">
                            <tr>
                                @foreach($ds['headers'] as $h)
                                    <th class="px-4 py-2.5 text-left font-semibold">{{ $h }}</th>
                                @endforeach
                            </tr>
                        </thead>
                        <tbody class="divide-y divide-slate-100">
                            @forelse($ds['rows'] as $row)
                                <tr class="hover:bg-slate-50/70">
                                    @foreach($row as $cell)
                                        <td class="px-4 py-2 text-slate-700">{{ $cell }}</td>
                                    @endforeach
                                </tr>
                            @empty
                                <tr><td colspan="{{ count($ds['headers']) }}" class="px-4 py-6 text-center text-slate-400">No records found for this period.</td></tr>
                            @endforelse
                        </tbody>
                    </table>
                </div>
            </div>
        @endforeach
    </div>

    <script>
        window.pycSwitchReportTab = function (tab) {
            document.querySelectorAll('.pyc-rep-panel').forEach((p) => p.classList.add('hidden'));
            document.getElementById('pycReportPanel-' + tab)?.classList.remove('hidden');
            document.querySelectorAll('.pyc-rep-tab').forEach((b) => {
                const active = b.getAttribute('data-report-tab') === tab;
                b.className = active
                    ? 'pyc-rep-tab px-3.5 py-2 rounded-xl bg-[#0F2D59] text-white cursor-pointer'
                    : 'pyc-rep-tab px-3.5 py-2 rounded-xl text-slate-600 hover:text-[#0F2D59] cursor-pointer';
            });
        };
    </script>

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
