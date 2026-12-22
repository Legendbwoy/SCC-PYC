<?php

declare(strict_types=1);

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Expenses\Models\Budget;
use App\Modules\Reporting\Services\ReportingService;
use App\Support\Security\PycPermission;
use App\Support\Shared\Money;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpFoundation\StreamedResponse;

class ReportsPortalController extends Controller
{
    public function __construct(
        private readonly ReportingService $reportingService,
    ) {}

    public function index(Request $request): View
    {
        abort_unless($request->user()?->can(PycPermission::ReportsView->value), 403);

        $year = now('Africa/Accra')->year;
        $fromDate = $request->string('from', "{$year}-01-01")->toString();
        $toDate = $request->string('to', "{$year}-12-31")->toString();

        $budgets = Budget::query()
            ->with(['event', 'expenses'])
            ->orderByRaw("CASE WHEN status = 'active' THEN 0 ELSE 1 END")
            ->latest('id')
            ->get();

        $budgetRows = $budgets->map(function (Budget $budget): array {
            return [
                'budget' => $budget,
                'reconciliation' => $budget->reconciliation(),
            ];
        });

        $totalAllocated = (int) $budgetRows->sum(fn (array $r): int => $r['reconciliation']['allocated_pesewas']);
        $totalSpent = (int) $budgetRows->sum(fn (array $r): int => $r['reconciliation']['spent_pesewas']);
        $totalPending = (int) $budgetRows->sum(fn (array $r): int => $r['reconciliation']['pending_pesewas']);
        $totalRemaining = $totalAllocated - $totalSpent;

        return view('portal.reports.index', [
            'snapshot' => $this->reportingService->executiveSnapshot($fromDate, $toDate),
            'trialBalanceDataset' => $this->reportingService->buildExportDataset('trial_balance', $fromDate, $toDate),
            'arrearsDataset' => $this->reportingService->buildExportDataset('member_arrears', $fromDate, $toDate),
            'membershipDataset' => $this->reportingService->buildExportDataset('membership_register', $fromDate, $toDate),
            'expensesDataset' => $this->reportingService->buildExportDataset('expenses_register', $fromDate, $toDate),
            'budgetReport' => [
                'rows' => $budgetRows,
                'allocated_formatted' => Money::fromPesewas($totalAllocated, 'GHS')->format(),
                'spent_formatted' => Money::fromPesewas($totalSpent, 'GHS')->format(),
                'pending_formatted' => Money::fromPesewas($totalPending, 'GHS')->format(),
                'remaining_formatted' => ($totalRemaining < 0 ? '-' : '') . Money::fromPesewas(abs($totalRemaining), 'GHS')->format(),
                'is_over_budget' => $totalRemaining < 0,
            ],
        ]);
    }

    public function export(Request $request, string $format): Response|StreamedResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        abort_unless($actor->can(PycPermission::ReportsExport->value), 403);

        $validated = $request->validate([
            'report' => ['required', 'string', Rule::in([
                'membership_register',
                'member_arrears',
                'trial_balance',
                'income_expenditure',
                'balance_sheet',
                'cost_accounting',
                'expenses_register',
                'budget_reconciliation',
            ])],
            'from' => ['nullable', 'date'],
            'to' => ['nullable', 'date'],
        ]);

        $year = now('Africa/Accra')->year;
        $fromDate = (string) ($validated['from'] ?? "{$year}-01-01");
        $toDate = (string) ($validated['to'] ?? "{$year}-12-31");

        if ($format === 'csv') {
            return $this->reportingService->exportCsv($validated['report'], $fromDate, $toDate, $actor);
        }

        if ($format === 'pdf') {
            return $this->reportingService->exportPdf($validated['report'], $fromDate, $toDate, $actor);
        }

        abort(404);
    }

    public function executiveSummary(Request $request): Response
    {
        /** @var User $actor */
        $actor = $request->user();
        abort_unless(
            $actor->can(PycPermission::ReportsExport->value)
            || $actor->can(PycPermission::SettingsManage->value),
            403
        );

        return $this->reportingService->exportExecutiveSummaryPdf($actor, $request->boolean('inline'));
    }

    public function comprehensivePdf(Request $request): Response
    {
        /** @var User $actor */
        $actor = $request->user();
        abort_unless(
            $actor->can(PycPermission::ReportsExport->value)
            || $actor->can(PycPermission::SettingsManage->value),
            403
        );

        $year = now('Africa/Accra')->year;
        $fromDate = $request->string('from', "{$year}-01-01")->toString();
        $toDate = $request->string('to', "{$year}-12-31")->toString();

        return $this->reportingService->exportComprehensivePdf($fromDate, $toDate, $actor);
    }
}
