@php
    $primaryRole = $user->primaryRoleName();
    $isSuperAdmin = $primaryRole === 'Super Administrator';
    $isSecretaryView = $primaryRole === 'General Secretary';
    $isFinanceView = in_array($primaryRole, ['Treasurer', 'Financial Secretary'], true);
    $isAuditorView = $primaryRole === 'Auditor';

    $dashboardHeading = match ($primaryRole) {
        'Super Administrator' => 'System Administration Dashboard',
        'General Secretary' => 'Secretary Dashboard',
        'Treasurer' => 'Treasurer Dashboard',
        'Financial Secretary' => 'Financial Secretary Dashboard',
        'PYC President' => 'President Dashboard',
        'Auditor' => 'Auditor Dashboard',
        default => 'Executive Dashboard',
    };

    $dashboardFocus = match ($primaryRole) {
        'Super Administrator' => 'Technical Configuration, Users, Branding & Gateways',
        'General Secretary' => 'Manage membership, events, and parish communications',
        'Treasurer' => 'Ledger Custody, Settlements, Approvals & Disbursements',
        'Financial Secretary' => 'Dues Generation, Collections, Receipts & Vouchers',
        'PYC President' => 'Council Governance, Approvals & Official Broadcasts',
        'Auditor' => 'Read-Only Financial Ledger & Compliance Audit',
        default => 'Council Administration',
    };
@endphp

@component('layouts.app', [
    'title' => $dashboardHeading,
    'heading' => $dashboardHeading,
    'subheading' => "{$dashboardFocus} — Executive & Administrative Overview",
])
    <!-- Role-Demarcated Pastel KPI Cards -->
    @if($isSuperAdmin)
        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
            <div class="pyc-kpi-blue">
                <p class="text-xs font-medium text-slate-500">Portal Accounts</p>
                <p class="mt-1.5 text-2xl font-extrabold text-slate-900">{{ number_format($stats['total_users']) }}</p>
                <p class="mt-1 text-xs font-semibold text-blue-700">{{ number_format($stats['active_officers']) }} active officers</p>
            </div>
            <div class="pyc-kpi-green">
                <p class="text-xs font-medium text-slate-500">Security Controls</p>
                <p class="mt-1.5 text-2xl font-extrabold text-emerald-700">RBAC + 2FA</p>
                <p class="mt-1 text-xs font-semibold text-emerald-700">Financial self-approval blocked</p>
            </div>
            <div class="pyc-kpi-purple">
                <p class="text-xs font-medium text-slate-500">Notification Engine</p>
                <p class="mt-1.5 text-2xl font-extrabold text-slate-900">18 Triggers</p>
                <p class="mt-1 text-xs font-semibold text-violet-700">HTTP SMS + SMTP Mail</p>
            </div>
            <div class="pyc-kpi-amber">
                <p class="text-xs font-medium text-slate-500">Recent Audit Logs</p>
                <p class="mt-1.5 text-2xl font-extrabold text-slate-900">{{ number_format($recentAuditLogs->count()) }} Latest</p>
                <p class="mt-1 text-xs font-semibold text-amber-700">Append-only audit trail</p>
            </div>
        </div>
    @elseif($isFinanceView)
        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
            <div class="pyc-kpi-green">
                <p class="text-xs font-medium text-slate-500">Total Posted Receipts</p>
                <p class="mt-1.5 text-2xl font-extrabold text-slate-900">{{ $totalReceipts->format() }}</p>
                <p class="mt-1 text-xs font-semibold text-emerald-700">&uarr; Cash &amp; Paystack</p>
            </div>
            <div class="pyc-kpi-blue">
                <p class="text-xs font-medium text-slate-500">Monthly Dues Collected</p>
                <p class="mt-1.5 text-2xl font-extrabold text-slate-900">{{ $duesTotals['collected']->format() }}</p>
                <p class="mt-1 text-xs font-semibold text-blue-700">Rate: {{ $monthlyDues->format() }} / month</p>
            </div>
            <div class="pyc-kpi-purple">
                <p class="text-xs font-medium text-slate-500">Outstanding Arrears</p>
                <p class="mt-1.5 text-2xl font-extrabold text-slate-900">{{ $duesTotals['outstanding']->format() }}</p>
                <p class="mt-1 text-xs font-semibold text-rose-600">Operational receivables</p>
            </div>
            <div class="pyc-kpi-amber">
                <p class="text-xs font-medium text-slate-500">Awaiting Cash Approval</p>
                <p class="mt-1.5 text-2xl font-extrabold text-slate-900">{{ number_format($stats['pending_cash_approvals']) }}</p>
                <p class="mt-1 text-xs font-semibold text-amber-700">Maker-checker queue</p>
            </div>
        </div>
    @elseif($isSecretaryView)
        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
            <div class="pyc-kpi-blue">
                <p class="text-xs font-medium text-slate-500">Approved Members</p>
                <p class="mt-1.5 text-2xl font-extrabold text-slate-900">{{ number_format($stats['active_members']) }}</p>
                <p class="mt-1 text-xs font-semibold text-blue-700">Official PYC register</p>
            </div>
            <div class="pyc-kpi-amber">
                <p class="text-xs font-medium text-slate-500">Pending Applications</p>
                <p class="mt-1.5 text-2xl font-extrabold text-slate-900">{{ number_format($stats['pending_members']) }}</p>
                <p class="mt-1 text-xs font-semibold text-amber-700">Awaiting Secretary review</p>
            </div>
            <div class="pyc-kpi-green">
                <p class="text-xs font-medium text-slate-500">Upcoming Events</p>
                <p class="mt-1.5 text-2xl font-extrabold text-slate-900">{{ number_format($stats['upcoming_events_count']) }}</p>
                <p class="mt-1 text-xs font-semibold text-emerald-700">{{ number_format($stats['events_this_year']) }} total this year</p>
            </div>
            <div class="pyc-kpi-purple">
                <p class="text-xs font-medium text-slate-500">Active Youth Groups</p>
                <p class="mt-1.5 text-2xl font-extrabold text-slate-900">{{ number_format($stats['active_groups']) }}</p>
                <p class="mt-1 text-xs font-semibold text-violet-700">Societies &amp; ministries</p>
            </div>
        </div>
    @else
        <!-- PYC President & Auditor KPI Row -->
        <div class="grid grid-cols-1 sm:grid-cols-2 xl:grid-cols-4 gap-4">
            <div class="pyc-kpi-blue">
                <p class="text-xs font-medium text-slate-500">Total Members</p>
                <p class="mt-1.5 text-2xl font-extrabold text-slate-900">{{ number_format($stats['active_members']) }}</p>
                <p class="mt-1 text-xs font-semibold text-blue-700">{{ number_format($stats['pending_members']) }} pending applications</p>
            </div>
            <div class="pyc-kpi-green">
                <p class="text-xs font-medium text-slate-500">{{ $isAuditorView ? 'Dues Collected' : 'Events This Year' }}</p>
                <p class="mt-1.5 text-2xl font-extrabold text-slate-900">
                    {{ $isAuditorView ? $duesTotals['collected']->format() : number_format($stats['events_this_year']) }}
                </p>
                <p class="mt-1 text-xs font-semibold text-emerald-700">
                    {{ $isAuditorView ? 'Operational arrears: '.$duesTotals['outstanding']->format() : number_format($stats['upcoming_events_count']).' upcoming' }}
                </p>
            </div>
            <div class="pyc-kpi-purple">
                <p class="text-xs font-medium text-slate-500">Total Posted Income</p>
                <p class="mt-1.5 text-2xl font-extrabold text-slate-900">{{ $totalReceipts->format() }}</p>
                <p class="mt-1 text-xs font-semibold text-violet-700">Cash-basis posted receipts</p>
            </div>
            <div class="pyc-kpi-amber">
                <p class="text-xs font-medium text-slate-500">{{ $isAuditorView ? 'Control Posture' : 'Pending Cash Queue' }}</p>
                <p class="mt-1.5 text-2xl font-extrabold text-slate-900">
                    {{ $isAuditorView ? 'Read-Only' : number_format($stats['pending_cash_approvals']) }}
                </p>
                <p class="mt-1 text-xs font-semibold text-amber-700">
                    {{ $isAuditorView ? 'Zero write permissions' : 'Independent approval required' }}
                </p>
            </div>
        </div>
    @endif

    <!-- Primary Workspace Row: Role-Scoped Main Panel + Strictly Scoped Quick Actions -->
    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        @if($isSecretaryView && $user->can('members.view'))
            <!-- Secretary: Membership Applications Review Queue -->
            <div class="lg:col-span-7 pyc-card p-6 space-y-4">
                <div class="flex items-center justify-between">
                    <h2 class="text-lg font-extrabold text-slate-900">Membership Applications</h2>
                    <a href="{{ route('membership.index') }}" class="text-xs font-bold text-[#1E549F] hover:underline">
                        View All &rarr;
                    </a>
                </div>

                <div class="divide-y divide-slate-100">
                    @forelse($recentApplications as $appMember)
                        <a href="{{ route('membership.show', $appMember) }}" class="py-3 flex items-center justify-between gap-3 hover:bg-slate-50/80 rounded-xl px-2 -mx-2 transition">
                            <div class="flex items-center gap-3 min-w-0">
                                <div class="h-9 w-9 rounded-full bg-sky-100 text-[#0F2D59] font-bold text-xs flex items-center justify-center shrink-0">
                                    {{ strtoupper(substr($appMember->first_name, 0, 1) . substr($appMember->last_name, 0, 1)) }}
                                </div>
                                <div class="min-w-0">
                                    <p class="text-sm font-bold text-slate-900 truncate">{{ $appMember->fullName() }}</p>
                                    <p class="text-xs text-slate-500 font-mono">{{ $appMember->member_number ?? ($appMember->phone ?? 'Pending Verification') }}</p>
                                </div>
                            </div>
                            <div class="flex items-center gap-3 shrink-0">
                                <span class="hidden sm:inline text-xs text-slate-400">{{ $appMember->created_at?->format('M j, Y') }}</span>
                                <span class="px-2.5 py-1 rounded-full text-xs font-bold capitalize {{ $appMember->status === 'active' ? 'bg-emerald-100 text-emerald-700' : ($appMember->status === 'pending' ? 'bg-amber-100 text-amber-800' : 'bg-slate-100 text-slate-600') }}">
                                    {{ $appMember->status === 'active' ? 'Approved' : $appMember->status }}
                                </span>
                            </div>
                        </a>
                    @empty
                        <p class="py-8 text-center text-xs text-slate-400">No membership applications recorded yet.</p>
                    @endforelse
                </div>
            </div>
        @elseif($isSuperAdmin)
            <!-- Super Administrator: Technical & Security Governance Boundaries -->
            <div class="lg:col-span-7 pyc-card p-6 space-y-4">
                <div class="flex items-center justify-between">
                    <h2 class="text-lg font-extrabold text-slate-900">Technical &amp; RBAC Separation Controls</h2>
                    <span class="px-2.5 py-1 rounded-full bg-sky-50 text-[#0F2D59] text-xs font-bold">Spec Section 4.1 Enforced</span>
                </div>
                <div class="divide-y divide-slate-100 text-sm">
                    <div class="py-3 flex items-center gap-3">
                        <span class="h-6 w-6 rounded-full bg-emerald-100 text-emerald-600 flex items-center justify-center text-xs font-bold shrink-0">&check;</span>
                        <span class="text-slate-700"><strong class="text-slate-900">No Financial Bypass:</strong> Super Administrator is isolated from Payments, Dues, Expenses, and Ledger posting.</span>
                    </div>
                    <div class="py-3 flex items-center gap-3">
                        <span class="h-6 w-6 rounded-full bg-emerald-100 text-emerald-600 flex items-center justify-center text-xs font-bold shrink-0">&check;</span>
                        <span class="text-slate-700"><strong class="text-slate-900">Role Provisioning:</strong> Manage officer accounts, 2FA status, and parish branding settings safely.</span>
                    </div>
                    <div class="py-3 flex items-center gap-3">
                        <span class="h-6 w-6 rounded-full bg-emerald-100 text-emerald-600 flex items-center justify-center text-xs font-bold shrink-0">&check;</span>
                        <span class="text-slate-700"><strong class="text-slate-900">Integrations &amp; Gateways:</strong> Configure Google Sheets sync, SMS/SMTP templates, and site media slots.</span>
                    </div>
                </div>
            </div>
        @else
            <!-- President / Finance / Auditor Highlights -->
            <div class="lg:col-span-7 pyc-card p-6 space-y-4">
                <div class="flex items-center justify-between">
                    <h2 class="text-lg font-extrabold text-slate-900">{{ $isFinanceView ? 'Financial Control Summary' : 'Council & Governance Highlights' }}</h2>
                    <span class="px-2.5 py-1 rounded-full bg-emerald-50 text-emerald-700 text-xs font-bold">
                        {{ ucfirst((string) config('pyc.finance.accounting_basis')) }} Basis &bull; Maker-Checker Active
                    </span>
                </div>

                <div class="divide-y divide-slate-100 text-sm">
                    @can('dues.view')
                        <div class="py-3 flex items-center gap-3">
                            <span class="h-6 w-6 rounded-full bg-emerald-100 text-emerald-600 flex items-center justify-center text-xs font-bold shrink-0">&check;</span>
                            <span class="text-slate-700">
                                Monthly dues at <strong class="text-slate-900">{{ $monthlyDues->format() }}</strong> &bull; Collected: <strong class="text-emerald-700">{{ $duesTotals['collected']->format() }}</strong> &bull; Arrears: <strong class="text-amber-700">{{ $duesTotals['outstanding']->format() }}</strong>
                            </span>
                        </div>
                    @endcan
                    @can('members.view')
                        <div class="py-3 flex items-center gap-3">
                            <span class="h-6 w-6 rounded-full bg-emerald-100 text-emerald-600 flex items-center justify-center text-xs font-bold shrink-0">&check;</span>
                            <span class="text-slate-700">
                                <strong class="text-slate-900">{{ number_format($stats['active_members']) }}</strong> approved youth members on the parish register
                            </span>
                        </div>
                    @endcan
                    <div class="py-3 flex items-center gap-3">
                        <span class="h-6 w-6 rounded-full bg-sky-100 text-[#0F2D59] flex items-center justify-center text-xs font-bold shrink-0">&check;</span>
                        <span class="text-slate-700">
                            Dual authorization enforced: no officer can approve a cash collection or expense voucher they recorded or submitted.
                        </span>
                    </div>
                </div>
            </div>
        @endif

        <!-- Strictly Permission-Scoped Quick Actions -->
        <div class="lg:col-span-5 pyc-card p-6 flex flex-col justify-between space-y-4">
            <div class="space-y-3">
                <h2 class="text-lg font-extrabold text-slate-900">Your Role Actions ({{ $primaryRole }})</h2>

                <div class="space-y-2.5 pt-1">
                    @can('users.manage')
                        <a href="{{ route('admin.users.index') }}" class="btn-pyc-primary w-full justify-start px-4 py-2.5 text-xs">
                            <span>Manage Officer Accounts &amp; Roles</span>
                        </a>
                    @endcan

                    @can('settings.manage')
                        <a href="{{ route('admin.settings.index') }}" class="btn-pyc-outline w-full justify-start px-4 py-2.5 text-xs">
                            <span>Organization &amp; Parish Branding</span>
                        </a>
                    @endcan

                    @if($user->canAccessMediaLibrary())
                        <a href="{{ route('admin.media.index') }}" class="btn-pyc-outline w-full justify-start px-4 py-2.5 text-xs">
                            <span>Media Library &amp; Event Gallery</span>
                        </a>
                    @endif

                    @if($user->canAccessExecutivesKye())
                        <a href="{{ route('admin.executives.index') }}" class="btn-pyc-outline w-full justify-start px-4 py-2.5 text-xs">
                            <span>Know Your Executives (KYE)</span>
                        </a>
                    @endif

                    @can('members.view')
                        <a href="{{ route('membership.index') }}" class="btn-pyc-primary w-full justify-start px-4 py-2.5 text-xs">
                            <span>{{ $user->can('members.approve') ? 'Review & Manage Membership' : 'Inspect Membership Register' }}</span>
                        </a>
                    @endcan

                    @if($user->canAccessEventsAdmin())
                        <a href="{{ route('events.index') }}" class="btn-pyc-outline w-full justify-start px-4 py-2.5 text-xs">
                            <span>Manage Parish Youth Events</span>
                        </a>
                    @endif

                    @can('notifications.send_bulk')
                        <a href="{{ route('communications.campaigns') }}" class="btn-pyc-outline w-full justify-start px-4 py-2.5 text-xs">
                            <span>Broadcast Council Announcement</span>
                        </a>
                    @endcan

                    @can('payments.view')
                        <a href="{{ route('payments.index') }}" class="btn-pyc-primary w-full justify-start px-4 py-2.5 text-xs">
                            <span>{{ $stats['pending_cash_approvals'] > 0 && $user->can('payments.approve') ? "Payments & Cash Approvals ({$stats['pending_cash_approvals']})" : 'Payments & Official Receipts' }}</span>
                        </a>
                    @endcan

                    @can('dues.generate')
                        <a href="{{ route('contributions.index') }}" class="btn-pyc-outline w-full justify-start px-4 py-2.5 text-xs">
                            <span>Generate Dues &amp; Campaigns</span>
                        </a>
                    @endcan

                    @can('accounting.view')
                        <a href="{{ route('accounting.index') }}" class="btn-pyc-outline w-full justify-start px-4 py-2.5 text-xs">
                            <span>{{ $user->can('accounting.post') || $user->can('accounting.close_period') ? 'Accounting Ledger & Period Controls' : 'Inspect Trial Balance & Journals' }}</span>
                        </a>
                    @endcan

                    @can('reports.view')
                        <a href="{{ route('reports.index') }}" class="btn-pyc-outline w-full justify-start px-4 py-2.5 text-xs">
                            <span>Reports &amp; PDF / Excel Exports</span>
                        </a>
                    @endcan

                    @can('audit_logs.view')
                        <a href="{{ route('admin.audit-logs.index') }}" class="btn-pyc-outline w-full justify-start px-4 py-2.5 text-xs">
                            <span>Inspect System Audit Trail</span>
                        </a>
                    @endcan
                </div>
            </div>

            <div class="pt-3 border-t border-slate-100 flex items-center justify-between text-xs text-slate-500">
                <span>2FA: <strong class="{{ $user->hasConfirmedTwoFactorAuthentication() ? 'text-emerald-700' : 'text-amber-700' }}">{{ $user->hasConfirmedTwoFactorAuthentication() ? 'Confirmed' : 'Pending' }}</strong></span>
                <a href="{{ route('profile.security') }}" class="font-bold text-[#1E549F] hover:underline">Security Settings &rarr;</a>
            </div>
        </div>
    </div>

    <!-- Financial Trend Chart & Recent Transactions (ONLY for roles with payments.view: President, Treasurer, Financial Secretary, Auditor) -->
    @can('payments.view')
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            <div class="lg:col-span-7 pyc-card p-6">
                <div class="flex items-center justify-between mb-4">
                    <div>
                        <h2 class="text-lg font-extrabold text-slate-900">Payment Trend (Last 6 Months)</h2>
                        <p class="text-xs text-slate-500">Posted Receipts vs Monthly Dues Billed (GHS)</p>
                    </div>
                </div>
                <canvas id="pycExecutiveTrendChart" height="130"></canvas>
            </div>

            <div class="lg:col-span-5 pyc-card p-6 space-y-4">
                <div class="flex items-center justify-between">
                    <h2 class="text-lg font-extrabold text-slate-900">Recent Transactions</h2>
                    <a href="{{ route('payments.index') }}" class="text-xs font-bold text-[#1E549F] hover:underline">View All &rarr;</a>
                </div>

                <div class="divide-y divide-slate-100">
                    @forelse($recentTransactions as $tx)
                        <div class="py-3 flex items-center justify-between gap-3">
                            <div class="flex items-center gap-3 min-w-0">
                                <span class="h-8 w-8 rounded-full bg-emerald-100 text-emerald-600 flex items-center justify-center font-bold text-xs shrink-0">&check;</span>
                                <div class="min-w-0">
                                    <p class="text-sm font-bold text-slate-900 capitalize">{{ $tx->method }} Payment</p>
                                    <p class="text-xs text-slate-500 truncate">
                                        {{ $tx->member?->fullName() ?? $tx->reference }} &bull; {{ ($tx->posted_at ?? $tx->created_at)?->timezone('Africa/Accra')->format('M j, Y') }}
                                    </p>
                                </div>
                            </div>
                            <span class="font-mono text-xs font-bold text-slate-900 shrink-0">{{ $tx->amountMoney()->format() }}</span>
                        </div>
                    @empty
                        <p class="py-10 text-center text-xs text-slate-400">No posted payment transactions yet.</p>
                    @endforelse
                </div>
            </div>
        </div>

        <script>
            document.addEventListener('DOMContentLoaded', function () {
                const ctx = document.getElementById('pycExecutiveTrendChart');
                if (!ctx || !window.Chart) return;

                new window.Chart(ctx, {
                    type: 'bar',
                    data: {
                        labels: @json($paymentTrend['labels']),
                        datasets: [
                            {
                                label: 'Payments',
                                data: @json($paymentTrend['payments']),
                                backgroundColor: '#16407B',
                                borderRadius: 6,
                            },
                            {
                                label: 'Dues Billed',
                                data: @json($paymentTrend['dues']),
                                backgroundColor: '#22C55E',
                                borderRadius: 6,
                            }
                        ]
                    },
                    options: {
                        responsive: true,
                        plugins: { legend: { position: 'bottom' } },
                        scales: { y: { beginAtZero: true } }
                    }
                });
            });
        </script>
    @endcan

    <!-- Recent Append-Only Audit Trail (ONLY Super Administrator & Auditor) -->
    @can('audit_logs.view')
        <div class="pyc-card overflow-hidden">
            <div class="px-6 py-4 border-b border-slate-100 flex items-center justify-between">
                <div>
                    <h2 class="text-base font-extrabold text-slate-900">Recent Append-Only Audit Activity</h2>
                    <p class="text-xs text-slate-500">Immutable security and administrative event log</p>
                </div>
                <a href="{{ route('admin.audit-logs.index') }}" class="text-xs font-bold text-[#1E549F] hover:underline">
                    View full audit trail &rarr;
                </a>
            </div>
            <div class="overflow-x-auto">
                <table class="min-w-full divide-y divide-slate-200/80 text-sm">
                    <thead class="bg-slate-50/80 text-xs uppercase text-slate-500">
                        <tr>
                            <th class="px-6 py-3 text-left font-semibold">Timestamp (Africa/Accra)</th>
                            <th class="px-6 py-3 text-left font-semibold">Category</th>
                            <th class="px-6 py-3 text-left font-semibold">Event</th>
                            <th class="px-6 py-3 text-left font-semibold">Actor</th>
                            <th class="px-6 py-3 text-left font-semibold">Description</th>
                        </tr>
                    </thead>
                    <tbody class="divide-y divide-slate-100">
                        @forelse($recentAuditLogs as $log)
                            <tr class="hover:bg-slate-50/60">
                                <td class="px-6 py-3 whitespace-nowrap text-xs text-slate-500">
                                    {{ $log->created_at?->timezone('Africa/Accra')->format('d M Y H:i:s') }}
                                </td>
                                <td class="px-6 py-3 whitespace-nowrap">
                                    <span class="px-2.5 py-0.5 rounded-full text-xs font-semibold bg-sky-50 text-[#0F2D59]">
                                        {{ $log->category }}
                                    </span>
                                </td>
                                <td class="px-6 py-3 whitespace-nowrap font-mono text-xs font-semibold text-[#1E549F]">{{ $log->event }}</td>
                                <td class="px-6 py-3 whitespace-nowrap text-xs font-medium text-slate-700">{{ $log->actor?->name ?? 'System' }}</td>
                                <td class="px-6 py-3 text-xs text-slate-600">{{ $log->description }}</td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="5" class="px-6 py-8 text-center text-sm text-slate-400">No audit entries recorded yet.</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>
        </div>
    @endcan
@endcomponent
