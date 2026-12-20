<?php

declare(strict_types=1);

namespace App\Modules\Reporting\Services;

use App\Models\User;
use App\Modules\Accounting\Models\FinancialAccount;
use App\Modules\Accounting\Models\JournalLine;
use App\Modules\Accounting\Services\FinancialReportingService;
use App\Modules\Contributions\Services\OutstandingBalanceService;
use App\Modules\Events\Models\LiturgicalDuty;
use App\Modules\Events\Models\PycEvent;
use App\Modules\Expenses\Models\Budget;
use App\Modules\Expenses\Models\Expense;
use App\Modules\Membership\Models\Member;
use App\Modules\Membership\Models\MemberGroup;
use App\Modules\Membership\Models\MemberSubmission;
use App\Modules\Notifications\Models\NotificationDelivery;
use App\Support\Audit\AuditLogger;
use App\Support\Shared\Money;
use App\Support\Shared\SystemSettingService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Schema;
use Symfony\Component\HttpFoundation\StreamedResponse;

/**
 * Authoritative read-only reporting & PDF/Excel-CSV export service (Spec Section 3.5 & 14).
 */
class ReportingService
{
    public function __construct(
        private readonly FinancialReportingService $financialReporting,
        private readonly OutstandingBalanceService $balanceService,
        private readonly SystemSettingService $settingService,
        private readonly AuditLogger $auditLogger,
    ) {}

    /**
     * Consolidated executive & auditor report dashboard snapshot (Spec Section 14.1–14.3).
     *
     * @return array<string, mixed>
     */
    public function executiveSnapshot(string $fromDate, string $toDate): array
    {
        $asOf = Carbon::parse($toDate)->endOfDay();

        $membershipByStatus = Member::query()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->all();

        $membershipByGroup = MemberGroup::query()
            ->withCount(['members' => static fn ($q) => $q->where('status', 'active')])
            ->orderBy('name')
            ->get();

        $syncErrorsCount = MemberSubmission::query()->where('sync_status', 'validation_failed')->count();
        $duplicatesCount = Member::query()->where('is_duplicate_flagged', true)->where('status', 'pending')->count();

        $duesTotals = $this->balanceService->totals();
        $trialBalance = $this->financialReporting->trialBalance($asOf);
        $incomeExpenditure = $this->financialReporting->incomeAndExpenditure($fromDate, $toDate);
        $balanceSheet = $this->financialReporting->balanceSheet($asOf);

        $commsByChannelAndStatus = NotificationDelivery::query()
            ->selectRaw('channel, status, count(*) as total, COALESCE(SUM(cost_pesewas), 0) as cost_pesewas')
            ->groupBy('channel', 'status')
            ->get();

        $eventSummaries = PycEvent::query()
            ->with('contributionCampaign')
            ->withCount([
                'registrations as registered_count' => static fn ($q) => $q->whereIn('status', ['registered', 'attended']),
                'registrations as attended_count' => static fn ($q) => $q->where('status', 'attended'),
            ])
            ->latest('starts_at')
            ->limit(10)
            ->get();

        $fromCarbon = Carbon::parse($fromDate)->startOfDay();
        $toCarbon = Carbon::parse($toDate)->endOfDay();
        $periodDays = max(1, (int) $fromCarbon->diffInDays($toCarbon) + 1);
        $prevTo = $fromCarbon->copy()->subDay()->endOfDay();
        $prevFrom = $prevTo->copy()->subDays($periodDays - 1)->startOfDay();

        $newMembersCurrent = Member::query()
            ->whereBetween('created_at', [$fromCarbon, $toCarbon])
            ->count();
        $newMembersPrev = Member::query()
            ->whereBetween('created_at', [$prevFrom, $prevTo])
            ->count();
        $membershipGrowthPct = $newMembersPrev > 0
            ? round((($newMembersCurrent - $newMembersPrev) / $newMembersPrev) * 100, 1)
            : ($newMembersCurrent > 0 ? 100.0 : 0.0);

        $prevIncomeExp = $this->financialReporting->incomeAndExpenditure(
            $prevFrom->toDateString(),
            $prevTo->toDateString(),
        );

        $incomeCurrent = (int) ($incomeExpenditure['total_income']['amount_pesewas'] ?? 0);
        $incomePrev = (int) ($prevIncomeExp['total_income']['amount_pesewas'] ?? 0);
        $incomeGrowthPct = $incomePrev > 0
            ? round((($incomeCurrent - $incomePrev) / $incomePrev) * 100, 1)
            : ($incomeCurrent > 0 ? 100.0 : 0.0);

        $expensesCurrent = (int) ($incomeExpenditure['total_expenses']['amount_pesewas'] ?? 0);
        $expensesPrev = (int) ($prevIncomeExp['total_expenses']['amount_pesewas'] ?? 0);
        $expenseGrowthPct = $expensesPrev > 0
            ? round((($expensesCurrent - $expensesPrev) / $expensesPrev) * 100, 1)
            : ($expensesCurrent > 0 ? 100.0 : 0.0);

        $surplusPesewas = $incomeCurrent - $expensesCurrent;
        $surplusMarginPct = $incomeCurrent > 0
            ? round(($surplusPesewas / $incomeCurrent) * 100, 1)
            : 0.0;

        $duesExpected = (int) ($duesTotals['expected']->pesewas ?? 0);
        $duesPaid = (int) ($duesTotals['collected']->pesewas ?? 0);
        $duesCollectionRatePct = $duesExpected > 0
            ? round(($duesPaid / $duesExpected) * 100, 1)
            : 0.0;

        $trendLabels = [];
        $trendIncome = [];
        $trendExpenses = [];
        $trendMembers = [];
        $anchorMonth = Carbon::parse($toDate)->startOfMonth();

        for ($i = 5; $i >= 0; $i--) {
            $mStart = $anchorMonth->copy()->subMonths($i)->startOfMonth();
            $mEnd = $mStart->copy()->endOfMonth();
            $trendLabels[] = $mStart->format('M Y');

            $mFin = $this->financialReporting->incomeAndExpenditure($mStart->toDateString(), $mEnd->toDateString());
            $trendIncome[] = round(((int) ($mFin['total_income']['amount_pesewas'] ?? 0)) / 100, 2);
            $trendExpenses[] = round(((int) ($mFin['total_expenses']['amount_pesewas'] ?? 0)) / 100, 2);
            $trendMembers[] = Member::query()->whereBetween('created_at', [$mStart, $mEnd])->count();
        }

        $rosterCount = Schema::hasTable('liturgical_duties')
            ? LiturgicalDuty::query()->whereBetween('service_date', [$fromDate, $toDate])->count()
            : 0;

        return [
            'from_date' => $fromDate,
            'to_date' => $toDate,
            'membership' => [
                'by_status' => $membershipByStatus,
                'by_group' => $membershipByGroup,
                'sync_errors' => $syncErrorsCount,
                'duplicate_candidates' => $duplicatesCount,
            ],
            'finance' => [
                'dues_totals' => $duesTotals,
                'trial_balance' => $trialBalance,
                'income_expenditure' => $incomeExpenditure,
                'balance_sheet' => $balanceSheet,
                'cash_book' => $this->accountLedger('1010', $fromDate, $toDate),
                'bank_book' => $this->accountLedger('1020', $fromDate, $toDate),
            ],
            'growth' => [
                'new_members_current' => $newMembersCurrent,
                'new_members_prev' => $newMembersPrev,
                'membership_growth_pct' => $membershipGrowthPct,
                'income_current' => Money::fromPesewas($incomeCurrent, 'GHS'),
                'income_growth_pct' => $incomeGrowthPct,
                'expenses_current' => Money::fromPesewas($expensesCurrent, 'GHS'),
                'expense_growth_pct' => $expenseGrowthPct,
                'surplus' => Money::fromPesewas($surplusPesewas, 'GHS'),
                'surplus_margin_pct' => $surplusMarginPct,
                'dues_collection_rate_pct' => $duesCollectionRatePct,
            ],
            'trends' => [
                'labels' => $trendLabels,
                'income' => $trendIncome,
                'expenses' => $trendExpenses,
                'members_joined' => $trendMembers,
            ],
            'events' => $eventSummaries,
            'communications' => $commsByChannelAndStatus,
            'roster_count' => $rosterCount,
        ];
    }

    /**
     * @return array<string, mixed>
     */
    public function accountLedger(string $accountCode, string $fromDate, string $toDate): array
    {
        $account = FinancialAccount::query()->where('code', $accountCode)->first();
        if ($account === null) {
            return ['lines' => collect(), 'net_pesewas' => 0, 'net_formatted' => 'GHS 0.00'];
        }

        $lines = JournalLine::query()
            ->with('entry')
            ->where('financial_account_id', $account->id)
            ->whereHas('entry', static fn ($q) => $q->whereBetween('entry_date', [$fromDate, $toDate]))
            ->orderBy('id')
            ->get();

        $net = (int) $lines->sum('debit_pesewas') - (int) $lines->sum('credit_pesewas');

        return [
            'account' => $account,
            'lines' => $lines,
            'net_pesewas' => $net,
            'net_formatted' => Money::fromPesewas($net)->format(),
        ];
    }

    /**
     * Builds tabular export dataset (title, headers, rows) for PDF or Excel-compatible CSV (Spec Section 14.4).
     *
     * @return array{title: string, period_label: string, headers: list<string>, rows: list<list<string>>}
     */
    public function buildExportDataset(string $reportType, string $fromDate, string $toDate): array
    {
        $periodLabel = "{$fromDate} to {$toDate}";

        return match ($reportType) {
            'membership_register' => [
                'title' => 'Approved & Pending Membership Register',
                'period_label' => 'As of '.now('Africa/Accra')->format('d M Y'),
                'headers' => ['Member Number', 'Full Name', 'Status', 'Phone', 'Email', 'Joined Date'],
                'rows' => Member::query()->orderBy('status')->orderBy('member_number')->get()->map(static fn (Member $m): array => [
                    $m->member_number ?? 'PENDING',
                    $m->fullName(),
                    strtoupper($m->status),
                    $m->phone ?? '',
                    $m->email ?? '',
                    $m->joined_at?->format('Y-m-d') ?? '',
                ])->all(),
            ],

            'member_arrears' => [
                'title' => 'Member Operational Dues Arrears Statement',
                'period_label' => 'As of '.now('Africa/Accra')->format('d M Y'),
                'headers' => ['Member Number', 'Member Name', 'Open Obligations', 'Outstanding (Pesewas)', 'Outstanding (GHS)'],
                'rows' => $this->balanceService->arrearsSummary()->map(static fn (array $r): array => [
                    (string) ($r['member']->member_number ?? ''),
                    $r['member']->fullName(),
                    (string) $r['obligations_count'],
                    (string) $r['outstanding_pesewas'],
                    $r['outstanding_money']->format(),
                ])->all(),
            ],

            'trial_balance' => (function () use ($toDate): array {
                $tb = $this->financialReporting->trialBalance(Carbon::parse($toDate));
                $rows = array_map(static fn (array $acc): array => [
                    $acc['code'],
                    $acc['name'],
                    strtoupper($acc['type']),
                    $acc['debit_formatted'],
                    $acc['credit_formatted'],
                ], $tb['accounts']);

                $rows[] = ['TOTAL', 'Trial Balance Totals', '', $tb['total_debit_formatted'], $tb['total_credit_formatted']];

                return [
                    'title' => 'Ledger-Reconciled Trial Balance',
                    'period_label' => "As of {$toDate}",
                    'headers' => ['Account Code', 'Account Name', 'Type', 'Debit (GHS)', 'Credit (GHS)'],
                    'rows' => $rows,
                ];
            })(),

            'income_expenditure' => (function () use ($fromDate, $toDate, $periodLabel): array {
                $ie = $this->financialReporting->incomeAndExpenditure($fromDate, $toDate);
                $rows = [];
                foreach ($ie['income'] as $inc) {
                    $rows[] = ['INCOME', $inc['code'], $inc['name'], $inc['formatted_amount']];
                }
                foreach ($ie['expenses'] as $exp) {
                    $rows[] = ['EXPENSE', $exp['code'], $exp['name'], $exp['formatted_amount']];
                }
                $rows[] = ['SUMMARY', '', 'Total Income', 'GHS '.$ie['total_income']['formatted_amount']];
                $rows[] = ['SUMMARY', '', 'Total Expenditure', 'GHS '.$ie['total_expenses']['formatted_amount']];
                $rows[] = ['SUMMARY', '', 'Net Surplus / (Deficit)', 'GHS '.$ie['net_surplus']['formatted_amount']];

                return [
                    'title' => 'Income and Expenditure Statement',
                    'period_label' => $periodLabel,
                    'headers' => ['Section', 'Account Code', 'Account Name', 'Amount (GHS)'],
                    'rows' => $rows,
                ];
            })(),

            'expenses_register' => [
                'title' => 'Expenses & Dual-Authorization Register',
                'period_label' => $periodLabel,
                'headers' => ['Reference', 'Date', 'Category', 'Payee', 'Channel', 'Status', 'Journal', 'Amount (GHS)'],
                'rows' => Expense::query()
                    ->with(['category', 'journalEntry'])
                    ->whereBetween('expense_date', [$fromDate, $toDate])
                    ->orderBy('expense_date')
                    ->get()
                    ->map(static fn (Expense $e): array => [
                        $e->reference,
                        $e->expense_date->format('Y-m-d'),
                        $e->category?->name ?? '',
                        $e->payee_name,
                        strtoupper($e->payment_channel),
                        strtoupper($e->status),
                        $e->journalEntry?->journal_number ?? '',
                        $e->amountMoney()->format(),
                    ])->all(),
            ],

            'budget_reconciliation' => [
                'title' => 'Budget Reconciliation & Balances',
                'period_label' => $periodLabel,
                'headers' => ['Budget Title', 'Type', 'Event / Period', 'Status', 'Allocated (GHS)', 'Spent (GHS)', 'Pending (GHS)', 'Remaining Balance (GHS)', 'Utilization (%)'],
                'rows' => Budget::query()
                    ->with(['event', 'expenses'])
                    ->orderByRaw("CASE WHEN status = 'active' THEN 0 ELSE 1 END")
                    ->latest('id')
                    ->get()
                    ->map(static function (Budget $b): array {
                        $r = $b->reconciliation();

                        return [
                            $b->title,
                            $b->budget_type === Budget::TYPE_EVENT ? 'Event Budget' : 'Non-Event Budget',
                            $b->event?->title ?? ($b->period_label ?: 'General / Operational'),
                            strtoupper($b->status),
                            $r['allocated_formatted'],
                            $r['spent_formatted'],
                            $r['pending_formatted'],
                            $r['remaining_formatted'],
                            $r['utilization_pct'].'%',
                        ];
                    })->all(),
            ],

            default => throw new \InvalidArgumentException("Unsupported report type [{$reportType}]."),
        };
    }

    public function exportCsv(string $reportType, string $fromDate, string $toDate, User $actor): StreamedResponse
    {
        $dataset = $this->buildExportDataset($reportType, $fromDate, $toDate);
        $branding = $this->settingService->branding();
        $generatedAt = now('Africa/Accra')->format('Y-m-d H:i:s T');

        $this->auditLogger->log(
            event: 'reports.exported_excel_csv',
            category: 'finance',
            description: "Exported [{$dataset['title']}] as Excel-compatible CSV ({$dataset['period_label']}).",
            actor: $actor,
        );

        $filename = "SCC-PYC-{$reportType}-".now('Africa/Accra')->format('Ymd-His').'.csv';

        return response()->streamDownload(static function () use ($dataset, $branding, $generatedAt, $actor): void {
            $handle = fopen('php://output', 'wb');
            if ($handle === false) {
                return;
            }

            // UTF-8 BOM for clean Excel opening
            fwrite($handle, "\xEF\xBB\xBF");
            fputcsv($handle, self::sanitizeCsvRow([$branding['organization_name']]));
            fputcsv($handle, self::sanitizeCsvRow([$dataset['title']]));
            fputcsv($handle, self::sanitizeCsvRow(['Reporting Period:', $dataset['period_label'], 'Currency:', 'GHS']));
            fputcsv($handle, self::sanitizeCsvRow(['Generated At:', $generatedAt, 'Generated By:', $actor->name.' ('.$actor->primaryRoleName().')']));
            fputcsv($handle, []);
            fputcsv($handle, self::sanitizeCsvRow($dataset['headers']));

            foreach ($dataset['rows'] as $row) {
                fputcsv($handle, self::sanitizeCsvRow($row));
            }

            fclose($handle);
        }, $filename, [
            'Content-Type' => 'text/csv; charset=UTF-8',
        ]);
    }

    public function exportPdf(string $reportType, string $fromDate, string $toDate, User $actor): Response
    {
        $dataset = $this->buildExportDataset($reportType, $fromDate, $toDate);
        $branding = $this->settingService->branding();
        $generatedAt = now('Africa/Accra')->format('d M Y, H:i:s T');

        $this->auditLogger->log(
            event: 'reports.exported_pdf',
            category: 'finance',
            description: "Exported [{$dataset['title']}] as PDF ({$dataset['period_label']}).",
            actor: $actor,
        );

        $pdf = Pdf::loadView('pdf.report', [
            'dataset' => $dataset,
            'branding' => $branding,
            'generatedAt' => $generatedAt,
            'generatedBy' => $actor->name.' ('.$actor->primaryRoleName().')',
        ])
            ->setPaper('a4', 'portrait')
            ->setOption([
                'isRemoteEnabled' => false,
                'isPhpEnabled' => false,
                'chroot' => [public_path(), storage_path('app/public')],
            ]);

        $filename = "SCC-PYC-{$reportType}-".now('Africa/Accra')->format('Ymd-His').'.pdf';

        return $pdf->download($filename);
    }

    public function exportExecutiveSummaryPdf(?User $actor = null, bool $inline = false): Response
    {
        $branding = $this->settingService->branding();
        $preparedDate = now('Africa/Accra')->format('F Y');

        if ($actor !== null) {
            $this->auditLogger->log(
                event: 'reports.exported_executive_summary_pdf',
                category: 'governance',
                description: 'Exported branded SCC-PYC Executive Summary & Governance Overview PDF.',
                actor: $actor,
            );
        }

        $pdf = Pdf::loadView('pdf.executive-summary', [
            'branding' => $branding,
            'preparedDate' => $preparedDate,
        ])
            ->setPaper('a4', 'portrait')
            ->setOption([
                'isRemoteEnabled' => false,
                'isPhpEnabled' => false,
                'chroot' => [public_path(), storage_path('app/public')],
            ]);

        $filename = 'SCC-PYC_Executive_Summary_and_Governance_Overview.pdf';

        return $inline ? $pdf->stream($filename) : $pdf->download($filename);
    }

    public function exportComprehensivePdf(string $fromDate, string $toDate, User $actor): Response
    {
        $snapshot = $this->executiveSnapshot($fromDate, $toDate);
        $branding = $this->settingService->branding();
        $generatedAt = now('Africa/Accra')->format('d M Y H:i');

        $this->auditLogger->log(
            event: 'reports.exported_comprehensive_pdf',
            category: 'finance',
            description: "Exported Comprehensive CYC Multi-Module Report PDF ({$fromDate} to {$toDate}).",
            actor: $actor,
        );

        $pdf = Pdf::loadView('pdf.comprehensive-report', [
            'snapshot' => $snapshot,
            'branding' => $branding,
            'generatedAt' => $generatedAt,
            'generatedBy' => $actor->name.' ('.$actor->primaryRoleName().')',
        ])
            ->setPaper('a4', 'portrait')
            ->setOption([
                'isRemoteEnabled' => false,
                'isPhpEnabled' => false,
                'chroot' => [public_path(), storage_path('app/public')],
            ]);

        $filename = 'SCC-PYC-Comprehensive-Report-'.now('Africa/Accra')->format('Ymd-His').'.pdf';

        return $pdf->download($filename);
    }

    /**
     * Neutralizes CSV Formula Injection (OWASP A03) so spreadsheet apps never execute
     * cells starting with =, +, -, @, tab, or carriage return as formulas.
     *
     * @param  array<int, scalar|null>  $row
     * @return list<string>
     */
    public static function sanitizeCsvRow(array $row): array
    {
        $clean = [];
        foreach ($row as $cell) {
            $val = (string) ($cell ?? '');
            if ($val !== '' && in_array($val[0], ['=', '+', '-', '@', "\t", "\r"], true)) {
                if (! preg_match('/^-\d+(?:\.\d+)?$/', $val)) {
                    $val = "'".$val;
                }
            }
            $clean[] = $val;
        }

        return $clean;
    }
}
