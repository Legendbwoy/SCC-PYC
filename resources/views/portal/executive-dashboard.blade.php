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
        'General Secretary' => 'Manage membership, events, and church communications',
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
        <div class="pyc-snap-grid grid-cols-1 sm:grid sm:grid-cols-2 xl:grid-cols-4 gap-4">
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
            <div class="pyc-card p-5 flex items-end justify-between gap-3">
                <div>
                    <p class="text-xs font-bold text-slate-500">1) Total Collections</p>
                    <p class="mt-1.5 text-2xl font-extrabold text-slate-900">{{ $totalReceipts->format() }}</p>
                    <p class="mt-1 text-xs font-semibold text-emerald-700">&uarr; Cash &amp; Paystack</p>
                </div>
                <svg class="h-10 w-20 text-emerald-500 shrink-0" viewBox="0 0 80 36" fill="none"><path d="M2 30 C14 26, 20 18, 30 22 C40 26, 48 10, 58 14 C66 17, 72 6, 78 4" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"/></svg>
            </div>
            <div class="pyc-card p-5 flex items-end justify-between gap-3">
                <div>
                    <p class="text-xs font-bold text-slate-500">2) Monthly Dues Collected</p>
                    <p class="mt-1.5 text-2xl font-extrabold text-slate-900">{{ ($monthlyDuesCollected ?? $duesTotals['collected'])->format() }}</p>
                    <p class="mt-1 text-xs font-semibold text-blue-700">Rate: {{ $monthlyDues->format() }} / mo</p>
                </div>
                <svg class="h-10 w-20 text-[#1E549F] shrink-0" viewBox="0 0 80 36" fill="none"><path d="M2 28 C16 24, 24 26, 36 18 C46 12, 56 16, 66 8 C72 5, 75 6, 78 4" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"/></svg>
            </div>
            <div class="pyc-card p-5 flex items-end justify-between gap-3">
                <div>
                    <p class="text-xs font-bold text-slate-500">3) Paystack Net Settlements</p>
                    <p class="mt-1.5 text-2xl font-extrabold text-slate-900">{{ $paystackNetReceipts->format() }}</p>
                    <p class="mt-1 text-xs font-semibold text-emerald-700">&uarr; Online MoMo &amp; Card</p>
                </div>
                <svg class="h-10 w-20 text-emerald-500 shrink-0" viewBox="0 0 80 36" fill="none"><path d="M2 30 C12 28, 22 20, 32 22 C42 24, 52 12, 62 14 C70 15, 74 8, 78 5" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"/></svg>
            </div>
            <div class="pyc-card p-5 flex items-end justify-between gap-3">
                <div>
                    <p class="text-xs font-bold text-slate-500">4) Outstanding Arrears</p>
                    <p class="mt-1.5 text-2xl font-extrabold text-slate-900">{{ $duesTotals['outstanding']->format() }}</p>
                    <p class="mt-1 text-xs font-semibold {{ $stats['pending_cash_approvals'] > 0 ? 'text-amber-700' : 'text-rose-600' }}">
                        {{ $stats['pending_cash_approvals'] > 0 ? number_format($stats['pending_cash_approvals']) . ' cash awaiting approval' : 'Operational receivables' }}
                    </p>
                </div>
                <svg class="h-10 w-20 text-amber-500 shrink-0" viewBox="0 0 80 36" fill="none"><path d="M2 10 C14 14, 24 12, 34 20 C44 26, 56 18, 66 24 C72 27, 75 28, 78 29" stroke="currentColor" stroke-width="2.5" stroke-linecap="round"/></svg>
            </div>
        </div>
    @elseif($isSecretaryView)
        <div class="pyc-snap-grid grid-cols-1 sm:grid sm:grid-cols-2 xl:grid-cols-4 gap-4">
            <div class="pyc-kpi-blue">
                <p class="text-xs font-medium text-slate-500">Approved Members</p>
                <p class="mt-1.5 text-2xl font-extrabold text-slate-900">{{ number_format($stats['active_members']) }}</p>
                <p class="mt-1 text-xs font-semibold text-blue-700">Official CYC register</p>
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
        <div class="pyc-snap-grid grid-cols-1 sm:grid sm:grid-cols-2 xl:grid-cols-4 gap-4">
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

    <!-- Primary Workspace Row: Role-Scoped Main Panel + Maker-Checker / Quick Actions -->
    @can('payments.view')
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            <!-- 1) Paystack Settlement & Bank Reconciliation / Recent Ledger Table -->
            <div class="lg:col-span-6 pyc-card overflow-hidden flex flex-col justify-between">
                <div>
                    <div class="px-5 py-4 border-b border-slate-100 flex items-center justify-between gap-2">
                        <h2 class="text-sm sm:text-base font-extrabold text-slate-900">1) Paystack Settlement &amp; Bank Reconciliation</h2>
                        <a href="{{ route('payments.index') }}" class="text-xs font-bold text-[#1E549F] hover:underline shrink-0">Open Register &rarr;</a>
                    </div>
                    <div class="overflow-x-auto">
                        <table class="min-w-full divide-y divide-slate-100 text-xs">
                            <thead class="bg-slate-50/80 text-slate-500 uppercase">
                                <tr>
                                    <th class="px-4 py-2.5 text-left font-semibold">Ref / ID</th>
                                    <th class="px-4 py-2.5 text-left font-semibold">Date</th>
                                    <th class="px-4 py-2.5 text-left font-semibold">Member / Method</th>
                                    <th class="px-4 py-2.5 text-left font-semibold">Status</th>
                                    <th class="px-4 py-2.5 text-right font-semibold">Amount</th>
                                </tr>
                            </thead>
                            <tbody class="divide-y divide-slate-100">
                                @forelse($recentTransactions as $tx)
                                    <tr class="hover:bg-slate-50/60">
                                        <td class="px-4 py-2.5 font-mono font-bold text-[#0F2D59]">{{ $tx->reference }}</td>
                                        <td class="px-4 py-2.5 text-slate-500 whitespace-nowrap">
                                            {{ ($tx->posted_at ?? $tx->created_at)?->timezone('Africa/Accra')->format('d.m.Y') }}
                                        </td>
                                        <td class="px-4 py-2.5 truncate max-w-[140px]">
                                            <span class="font-semibold text-slate-800">{{ $tx->member?->fullName() ?? ucfirst($tx->method) }}</span>
                                        </td>
                                        <td class="px-4 py-2.5">
                                            <span class="inline-flex items-center gap-1 px-2 py-0.5 rounded-full bg-emerald-100 text-emerald-700 font-bold text-[10px]">
                                                &check; Verified
                                            </span>
                                        </td>
                                        <td class="px-4 py-2.5 text-right font-mono font-bold text-slate-900">{{ $tx->amountMoney()->format() }}</td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="5" class="px-4 py-8 text-center text-slate-400">No posted transactions yet.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                </div>
                <div class="px-5 py-3 bg-slate-50/90 border-t border-slate-100 flex items-center justify-between text-xs">
                    <span class="font-bold text-emerald-700">Balanced Ledger</span>
                    <span class="font-mono font-extrabold text-slate-900">Total Posted: {{ $totalReceipts->format() }}</span>
                </div>
            </div>

            <!-- 2) Dual-Authorized Council Expenses & Cash Maker-Checker Queue -->
            <div class="lg:col-span-6 pyc-card p-5 space-y-4">
                <div class="flex items-center justify-between gap-2">
                    <h2 class="text-sm sm:text-base font-extrabold text-slate-900">2) Dual-Authorized Expenses &amp; Cash Maker-Checker Queue</h2>
                    <a href="{{ route('expenses.index') }}" class="text-xs font-bold text-[#1E549F] hover:underline shrink-0">Expenses &rarr;</a>
                </div>

                <div class="grid grid-cols-1 sm:grid-cols-2 gap-3.5">
                    <!-- Pending Cash Collections -->
                    <div class="rounded-xl border border-slate-200/80 bg-slate-50/60 p-3.5 space-y-2.5">
                        <p class="text-xs font-extrabold text-slate-800">Pending Cash Collections for Checker Verification</p>
                        @forelse($pendingCashItems as $cash)
                            @php $isSelfCash = (int) auth()->id() === (int) $cash->recorded_by; @endphp
                            <div class="rounded-xl bg-white border {{ $isSelfCash ? 'border-l-4 border-l-rose-500 border-slate-200' : 'border-l-4 border-l-amber-400 border-slate-200' }} p-3 space-y-2 text-xs">
                                <div class="flex items-start justify-between gap-2">
                                    <div class="min-w-0">
                                        <p class="font-bold text-slate-900 truncate">{{ $cash->member?->fullName() ?? $cash->reference }}</p>
                                        <p class="text-[11px] text-slate-500">Recorder: {{ $cash->recorder?->name ?? 'Officer' }}</p>
                                    </div>
                                    <span class="font-mono font-extrabold text-slate-900 shrink-0">{{ $cash->amountMoney()->format() }}</span>
                                </div>
                                @if($isSelfCash)
                                    <p class="text-[11px] font-bold text-rose-600">Self-Approval Blocked — awaiting independent checker</p>
                                @elseif(auth()->user()->can('payments.approve'))
                                    <div class="flex items-center gap-1.5 pt-1">
                                        <form method="POST" action="{{ route('payments.approve', $cash) }}"
                                              data-swal-confirm="Approve & post cash payment {{ $cash->reference }} ({{ $cash->amountMoney()->format() }})?"
                                              data-swal-title="Approve Cash Collection"
                                              data-swal-confirm-text="Approve"
                                              data-swal-variant="approve">
                                            @csrf
                                            <button type="submit" class="inline-flex items-center gap-1 rounded-lg bg-emerald-600 px-2.5 py-1 text-[11px] font-bold text-white hover:bg-emerald-700 cursor-pointer"><x-pyc-icon name="check" class="h-3 w-3" /><span>Approve</span></button>
                                        </form>
                                        <form method="POST" action="{{ route('payments.reject', $cash) }}"
                                              data-swal-reject="true"
                                              data-swal-title="Reject Cash Collection"
                                              data-swal-text="Provide a reason for rejecting {{ $cash->reference }}."
                                              data-swal-confirm-text="Reject">
                                            @csrf
                                            <button type="submit" class="inline-flex items-center gap-1 rounded-lg bg-rose-600 px-2.5 py-1 text-[11px] font-bold text-white hover:bg-rose-700 cursor-pointer"><x-pyc-icon name="x" class="h-3 w-3" /><span>Reject</span></button>
                                        </form>
                                    </div>
                                @else
                                    <p class="text-[11px] text-amber-700 font-semibold">Awaiting Treasurer / FinSec verification</p>
                                @endif
                            </div>
                        @empty
                            <div class="rounded-xl bg-white border border-slate-200/80 p-4 text-center text-[11px] text-slate-400">
                                [No cash collections currently pending]
                            </div>
                        @endforelse
                    </div>

                    <!-- Pending Expense Disbursements -->
                    <div class="rounded-xl border border-slate-200/80 bg-slate-50/60 p-3.5 space-y-2.5">
                        <p class="text-xs font-extrabold text-slate-800">Pending Expense Disbursements for Second-Officer Approval</p>
                        @forelse($pendingExpenseItems as $expItem)
                            @php $isSelfExp = (int) auth()->id() === (int) ($expItem->submitted_by ?? $expItem->created_by); @endphp
                            <div class="rounded-xl bg-white border border-l-4 border-l-[#0F2D59] border-slate-200 p-3 space-y-2 text-xs">
                                <div class="flex items-start justify-between gap-2">
                                    <div class="min-w-0">
                                        <p class="font-bold text-slate-900 truncate">{{ $expItem->payee_name }}</p>
                                        <p class="text-[11px] text-slate-500 truncate">{{ $expItem->reference }} &bull; {{ ucfirst($expItem->status) }}</p>
                                    </div>
                                    <span class="font-mono font-extrabold text-slate-900 shrink-0">{{ $expItem->amountMoney()->format() }}</span>
                                </div>
                                @if($expItem->status === 'submitted' && !$isSelfExp && auth()->user()->can('expenses.approve'))
                                    <div class="flex items-center gap-1.5 pt-1">
                                        <form method="POST" action="{{ route('expenses.approve', $expItem) }}"
                                              data-swal-confirm="Approve expense {{ $expItem->reference }} ({{ $expItem->amountMoney()->format() }})?"
                                              data-swal-title="Approve Expense"
                                              data-swal-confirm-text="Approve"
                                              data-swal-variant="approve">
                                            @csrf
                                            <button type="submit" class="inline-flex items-center gap-1 rounded-lg bg-emerald-600 px-2.5 py-1 text-[11px] font-bold text-white hover:bg-emerald-700 cursor-pointer"><x-pyc-icon name="check" class="h-3 w-3" /><span>Approve</span></button>
                                        </form>
                                        <form method="POST" action="{{ route('expenses.reject', $expItem) }}"
                                              data-swal-reject="true"
                                              data-swal-title="Reject Expense"
                                              data-swal-text="Provide a reason for rejecting {{ $expItem->reference }}."
                                              data-swal-confirm-text="Reject">
                                            @csrf
                                            <button type="submit" class="inline-flex items-center gap-1 rounded-lg bg-rose-600 px-2.5 py-1 text-[11px] font-bold text-white hover:bg-rose-700 cursor-pointer"><x-pyc-icon name="x" class="h-3 w-3" /><span>Reject</span></button>
                                        </form>
                                    </div>
                                @elseif($expItem->status === 'approved' && auth()->user()->can('accounting.post'))
                                    <form method="POST" action="{{ route('expenses.pay', $expItem) }}"
                                          data-swal-confirm="Disburse {{ $expItem->amountMoney()->format() }} for {{ $expItem->reference }}?"
                                          data-swal-title="Disburse Expense"
                                          data-swal-confirm-text="Disburse & Post"
                                          data-swal-variant="primary">
                                        @csrf
                                        <button type="submit" class="inline-flex items-center gap-1 rounded-lg bg-[#0F2D59] px-2.5 py-1 text-[11px] font-bold text-white hover:bg-[#16407B] cursor-pointer"><x-pyc-icon name="banknotes" class="h-3 w-3" /><span>Disburse &amp; Post</span></button>
                                    </form>
                                @elseif($isSelfExp)
                                    <p class="text-[11px] font-bold text-rose-600">Self-Approval Blocked</p>
                                @endif
                            </div>
                        @empty
                            <div class="rounded-xl bg-white border border-slate-200/80 p-4 text-center text-[11px] text-slate-400">
                                [No entries currently pending]
                            </div>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>
    @endcan

    <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
        @if($isSecretaryView && $user->can('members.view'))
            <!-- Secretary: Membership Applications Review Queue -->
            <div class="lg:col-span-7 pyc-card p-6 space-y-4">
                <div class="flex items-center justify-between">
                    <h2 class="text-lg font-extrabold text-slate-900">Membership Applications</h2>
                    <a href="{{ route('membership.index') }}" class="inline-flex items-center gap-1 text-xs font-bold text-[#1E549F] hover:underline">
                        <x-pyc-icon name="eye" class="h-3.5 w-3.5" />
                        <span>View All</span>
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
                        <span class="text-slate-700"><strong class="text-slate-900">Role Provisioning:</strong> Manage officer accounts, 2FA status, and church branding settings safely.</span>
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
                        {{ ucfirst((string) config('CYC.finance.accounting_basis')) }} Basis &bull; Maker-Checker Active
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
                                <strong class="text-slate-900">{{ number_format($stats['active_members']) }}</strong> approved youth members on the church register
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
                            <span>Organization &amp; Church Branding</span>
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
                            <span>Manage Church Youth Events</span>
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

                    <!-- Telemetry Charts: 6-Month Financial Trend & Event Attendance -->
    @if(!empty($paymentTrend['labels']))
        @php
            $maxVal = max(1, max(array_merge($paymentTrend['payments'] ?? [0], $paymentTrend['dues'] ?? [0], $paymentTrend['expenses'] ?? [0])));
        @endphp
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            <div class="lg:col-span-7 pyc-card p-6 space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h2 class="text-base font-extrabold text-slate-900">6-Month Financial Telemetry</h2>
                        <p class="text-xs text-slate-500">Collected Receipts vs. Monthly Dues Target &amp; Posted Expenses (GHS)</p>
                    </div>
                    <div class="flex items-center gap-3 text-[10px] font-bold">
                        <span class="inline-flex items-center gap-1"><span class="h-2 w-2 rounded-full bg-[#0F2D59]"></span>Receipts</span>
                        <span class="inline-flex items-center gap-1"><span class="h-2 w-2 rounded-full bg-[#F5C542]"></span>Dues</span>
                        <span class="inline-flex items-center gap-1"><span class="h-2 w-2 rounded-full bg-rose-500"></span>Expenses</span>
                    </div>
                </div>

                <div class="grid grid-cols-6 gap-2 items-end h-40 pt-4 border-b border-slate-100 pb-2">
                    @foreach($paymentTrend['labels'] as $idx => $lbl)
                        @php
                            $pH = max(4, (int) round((($paymentTrend['payments'][$idx] ?? 0) / $maxVal) * 115));
                            $dH = max(4, (int) round((($paymentTrend['dues'][$idx] ?? 0) / $maxVal) * 115));
                            $eH = max(4, (int) round((($paymentTrend['expenses'][$idx] ?? 0) / $maxVal) * 115));
                        @endphp
                        <div class="flex flex-col items-center gap-1.5">
                            <div class="flex items-end gap-1 h-28">
                                <div class="w-2.5 rounded-t bg-[#0F2D59]" style="height: {{ $pH }}px" title="Receipts: GHS {{ $paymentTrend['payments'][$idx] ?? 0 }}"></div>
                                <div class="w-2.5 rounded-t bg-[#F5C542]" style="height: {{ $dH }}px" title="Dues: GHS {{ $paymentTrend['dues'][$idx] ?? 0 }}"></div>
                                <div class="w-2.5 rounded-t bg-rose-500" style="height: {{ $eH }}px" title="Expenses: GHS {{ $paymentTrend['expenses'][$idx] ?? 0 }}"></div>
                            </div>
                            <span class="text-[10px] font-bold text-slate-500">{{ $lbl }}</span>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="lg:col-span-5 pyc-card p-6 space-y-4">
                <div>
                    <h2 class="text-base font-extrabold text-slate-900">Event Attendance Turnout</h2>
                    <p class="text-xs text-slate-500">Checked-in attendees vs. total registrations across recent events</p>
                </div>
                <div class="space-y-3">
                    @forelse(($eventAttendanceStats ?? []) as $evStat)
                        @php
                            $pct = $evStat['registered'] > 0 ? min(100, (int) round(($evStat['attended'] / $evStat['registered']) * 100)) : 0;
                        @endphp
                        <div class="space-y-1 text-xs">
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-bold text-slate-800 truncate">{{ $evStat['title'] }} ({{ $evStat['date'] }})</span>
                                <span class="font-mono font-bold text-[#1E549F] shrink-0">{{ $evStat['attended'] }} / {{ $evStat['registered'] }} ({{ $pct }}%)</span>
                            </div>
                            <div class="h-2 w-full rounded-full bg-slate-100 overflow-hidden">
                                <div class="h-full rounded-full bg-gradient-to-r from-[#0F2D59] to-emerald-500" style="width: {{ $pct }}%"></div>
                            </div>
                        </div>
                    @empty
                        <p class="text-xs text-slate-400 py-6 text-center">No event attendance records yet.</p>
                    @endforelse
                </div>
            </div>
        </div>
    @endif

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
                    <a href="{{ route('payments.index') }}" class="inline-flex items-center gap-1 text-xs font-bold text-[#1E549F] hover:underline"><x-pyc-icon name="eye" class="h-3.5 w-3.5" /><span>View All</span></a>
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

    <!-- Executive & Auditor Financial Reports Export Console (Matching Reference Mockup) -->
    @can('reports.view')
        <div class="rounded-2xl bg-gradient-to-r from-[#081F3F] via-[#0F2D59] to-[#0B2545] p-5 sm:p-6 text-white shadow-lg border border-white/10 space-y-4">
            <div class="flex flex-wrap items-center justify-between gap-3">
                <div>
                    <h2 class="text-base font-extrabold text-white">Executive &amp; Auditor Financial Reports Export Console</h2>
                    <p class="text-xs text-sky-200/80">One-click Trial Balance, Income &amp; Expenditure, Cash Book, Bank Book, and Member Arrears Statements.</p>
                </div>
                <a href="{{ route('reports.index') }}" class="text-xs font-bold text-[#F5C542] hover:underline">
                    Open Full Reports Hub &rarr;
                </a>
            </div>

            <div class="grid grid-cols-2 sm:grid-cols-3 lg:grid-cols-6 gap-2.5">
                @foreach([
                    ['label' => 'One-Click Trial Balance', 'type' => 'trial_balance'],
                    ['label' => 'One-Click Income & Expenditure', 'type' => 'income_expenditure'],
                    ['label' => 'One-Click Balance Sheet', 'type' => 'balance_sheet'],
                    ['label' => 'One-Click Cash Book', 'type' => 'cash_book'],
                    ['label' => 'One-Click Bank Book', 'type' => 'bank_book'],
                    ['label' => 'One-Click Member Arrears', 'type' => 'arrears'],
                ] as $rpt)
                    <div class="rounded-xl bg-[#0F2D59] border border-white/15 p-2.5 flex flex-col justify-between gap-2">
                        <span class="inline-block rounded-lg bg-gradient-to-r from-[#F5C542] to-[#E2AF24] px-2.5 py-1.5 text-[11px] font-extrabold text-[#081F3F] leading-tight text-center shadow-xs">
                            {{ $rpt['label'] }}
                        </span>
                        <div class="flex items-center justify-center gap-2 text-[10px] font-bold">
                            <a href="{{ route('reports.export', ['format' => 'pdf', 'report' => $rpt['type']]) }}"
                               class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded bg-rose-500/25 text-rose-200 hover:bg-rose-500/40 transition"><x-pyc-icon name="download" class="h-3 w-3" /><span>PDF</span></a>
                            <a href="{{ route('reports.export', ['format' => 'csv', 'report' => $rpt['type']]) }}"
                               class="inline-flex items-center gap-1 px-2.5 py-0.5 rounded bg-emerald-500/25 text-emerald-200 hover:bg-emerald-500/40 transition"><x-pyc-icon name="download" class="h-3 w-3" /><span>CSV</span></a>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    @endcan

    <!-- Recent Append-Only Audit Trail (ONLY Super Administrator & Auditor) -->
    <!-- Telemetry Charts: 6-Month Financial Trend & Event Attendance -->
    @if(!empty($paymentTrend['labels']))
        @php
            $maxVal = max(1, max(array_merge($paymentTrend['payments'] ?? [0], $paymentTrend['dues'] ?? [0], $paymentTrend['expenses'] ?? [0])));
        @endphp
        <div class="grid grid-cols-1 lg:grid-cols-12 gap-6">
            <div class="lg:col-span-7 pyc-card p-6 space-y-4">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <div>
                        <h2 class="text-base font-extrabold text-slate-900">6-Month Financial Telemetry</h2>
                        <p class="text-xs text-slate-500">Collected Receipts vs. Monthly Dues Target &amp; Posted Expenses (GHS)</p>
                    </div>
                    <div class="flex items-center gap-3 text-[10px] font-bold">
                        <span class="inline-flex items-center gap-1"><span class="h-2 w-2 rounded-full bg-[#0F2D59]"></span>Receipts</span>
                        <span class="inline-flex items-center gap-1"><span class="h-2 w-2 rounded-full bg-[#F5C542]"></span>Dues</span>
                        <span class="inline-flex items-center gap-1"><span class="h-2 w-2 rounded-full bg-rose-500"></span>Expenses</span>
                    </div>
                </div>

                <div class="grid grid-cols-6 gap-2 items-end h-40 pt-4 border-b border-slate-100 pb-2">
                    @foreach($paymentTrend['labels'] as $idx => $lbl)
                        @php
                            $pH = max(4, (int) round((($paymentTrend['payments'][$idx] ?? 0) / $maxVal) * 115));
                            $dH = max(4, (int) round((($paymentTrend['dues'][$idx] ?? 0) / $maxVal) * 115));
                            $eH = max(4, (int) round((($paymentTrend['expenses'][$idx] ?? 0) / $maxVal) * 115));
                        @endphp
                        <div class="flex flex-col items-center gap-1.5">
                            <div class="flex items-end gap-1 h-28">
                                <div class="w-2.5 rounded-t bg-[#0F2D59]" style="height: {{ $pH }}px" title="Receipts: GHS {{ $paymentTrend['payments'][$idx] ?? 0 }}"></div>
                                <div class="w-2.5 rounded-t bg-[#F5C542]" style="height: {{ $dH }}px" title="Dues: GHS {{ $paymentTrend['dues'][$idx] ?? 0 }}"></div>
                                <div class="w-2.5 rounded-t bg-rose-500" style="height: {{ $eH }}px" title="Expenses: GHS {{ $paymentTrend['expenses'][$idx] ?? 0 }}"></div>
                            </div>
                            <span class="text-[10px] font-bold text-slate-500">{{ $lbl }}</span>
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="lg:col-span-5 pyc-card p-6 space-y-4">
                <div>
                    <h2 class="text-base font-extrabold text-slate-900">Event Attendance Turnout</h2>
                    <p class="text-xs text-slate-500">Checked-in attendees vs. total registrations across recent events</p>
                </div>
                <div class="space-y-3">
                    @forelse(($eventAttendanceStats ?? []) as $evStat)
                        @php
                            $pct = $evStat['registered'] > 0 ? min(100, (int) round(($evStat['attended'] / $evStat['registered']) * 100)) : 0;
                        @endphp
                        <div class="space-y-1 text-xs">
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-bold text-slate-800 truncate">{{ $evStat['title'] }} ({{ $evStat['date'] }})</span>
                                <span class="font-mono font-bold text-[#1E549F] shrink-0">{{ $evStat['attended'] }} / {{ $evStat['registered'] }} ({{ $pct }}%)</span>
                            </div>
                            <div class="h-2 w-full rounded-full bg-slate-100 overflow-hidden">
                                <div class="h-full rounded-full bg-gradient-to-r from-[#0F2D59] to-emerald-500" style="width: {{ $pct }}%"></div>
                            </div>
                        </div>
                    @empty
                        <p class="text-xs text-slate-400 py-6 text-center">No event attendance records yet.</p>
                    @endforelse
                </div>
            </div>
        </div>
    @endif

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
