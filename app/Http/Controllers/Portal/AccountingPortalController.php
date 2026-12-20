<?php

declare(strict_types=1);

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Accounting\Contracts\AccountingPostingServiceInterface;
use App\Modules\Accounting\DTOs\JournalLineData;
use App\Modules\Accounting\Models\BankReconciliation;
use App\Modules\Accounting\Models\FinancialAccount;
use App\Modules\Accounting\Models\FinancialPeriod;
use App\Modules\Accounting\Models\JournalEntry;
use App\Modules\Accounting\Services\BankReconciliationService;
use App\Modules\Accounting\Services\FinancialReportingService;
use App\Modules\Accounting\Services\PeriodClosingService;
use App\Support\Security\PycPermission;
use App\Support\Shared\Money;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class AccountingPortalController extends Controller
{
    public function __construct(
        private readonly AccountingPostingServiceInterface $postingService,
        private readonly PeriodClosingService $periodService,
        private readonly FinancialReportingService $reportingService,
        private readonly BankReconciliationService $reconciliationService,
    ) {}

    public function index(Request $request): View
    {
        abort_unless($request->user()?->can(PycPermission::AccountingView->value), 403);

        $year = now()->year;

        return view('portal.accounting.index', [
            'accounts' => FinancialAccount::query()->orderBy('code')->get(),
            'periods' => FinancialPeriod::query()->where('year', $year)->orderBy('period_key')->get(),
            'journals' => JournalEntry::query()
                ->with(['lines.account', 'poster', 'reversingEntry'])
                ->latest('id')
                ->paginate(15),
            'trialBalance' => $this->reportingService->trialBalance(now()),
            'incomeStatement' => $this->reportingService->incomeAndExpenditure("{$year}-01-01", "{$year}-12-31"),
            'bankAccounts' => FinancialAccount::query()->where('type', 'asset')->where('is_active', true)->where('is_postable', true)
                ->where(static fn ($query) => $query->where('code', 'like', '102%')->orWhere('name', 'like', '%bank%'))
                ->orderBy('code')->get(),
            'reconciliations' => BankReconciliation::query()->with('account')->latest('statement_date')->latest('id')->paginate(10, ['*'], 'reconciliations_page'),
        ]);
    }

    public function reconcile(Request $request): RedirectResponse
    {
        $validated = $request->validate([
            'financial_account_id' => ['required', 'integer', 'exists:financial_accounts,id'],
            'statement_date' => ['required', 'date', 'before_or_equal:today'],
            'statement_balance_ghs' => ['required', 'regex:/^\d{1,12}(\.\d{1,2})?$/'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ]);
        $pesewas = Money::fromMajorString($validated['statement_balance_ghs'])->pesewas;
        $record = $this->reconciliationService->create(
            FinancialAccount::query()->findOrFail($validated['financial_account_id']),
            $validated['statement_date'],
            $pesewas,
            $validated['notes'] ?? null,
            $request->user(),
        );

        return back()->with('status', $record->status === 'reconciled'
            ? 'Bank account reconciled successfully.'
            : 'Statement saved with a variance. Post any missing ledger items, then recheck this reconciliation.');
    }

    public function refreshReconciliation(Request $request, BankReconciliation $reconciliation): RedirectResponse
    {
        $record = $this->reconciliationService->refresh($reconciliation, $request->user());

        return back()->with('status', $record->status === 'reconciled'
            ? 'Bank reconciliation now balances and is locked.'
            : 'Variance remains; reconciliation is still open.');
    }

    public function reverseJournal(Request $request, JournalEntry $journal): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:500'],
        ]);

        $reversing = $this->postingService->reverse((int) $journal->id, $validated['reason'], $actor);

        return redirect()
            ->route('accounting.index')
            ->with('status', "Posted reversing journal {$reversing->journal_number} for {$journal->journal_number}.");
    }

    public function closePeriod(Request $request, FinancialPeriod $period): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();

        $this->periodService->closePeriod($period, $actor, $request->string('notes')->toString() ?: null);

        return redirect()
            ->route('accounting.index')
            ->with('status', "Closed financial period {$period->period_key}.");
    }

    public function depositCashToBank(Request $request): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        abort_unless($actor->can(PycPermission::AccountingPost->value), 403);

        $validated = $request->validate([
            'amount_ghs' => ['required', 'string', 'regex:/^\d+(?:\.\d{1,2})?$/'],
            'deposit_date' => ['required', 'date', 'before_or_equal:today'],
            'slip_reference' => ['nullable', 'string', 'max:80'],
            'notes' => ['nullable', 'string', 'max:250'],
        ]);

        $money = Money::fromMajorString($validated['amount_ghs'], 'GHS');
        if ($money->pesewas <= 0) {
            return back()->withInput()->withErrors(['amount_ghs' => 'Deposit amount must be greater than GHS 0.00.']);
        }

        $slip = trim((string) ($validated['slip_reference'] ?? ''));
        $notes = trim((string) ($validated['notes'] ?? ''));
        $narration = 'Cash-to-Bank Deposit'
            . ($slip !== '' ? " (Slip: {$slip})" : '')
            . ($notes !== '' ? " — {$notes}" : '');

        $journal = $this->postingService->post(
            sourceType: 'cash_deposit',
            sourceId: (int) now()->format('YmdHis'),
            entryDate: \Illuminate\Support\Carbon::parse($validated['deposit_date']),
            narration: $narration,
            lines: [
                new JournalLineData(accountCode: '1020', debitPesewas: $money->pesewas, description: $narration),
                new JournalLineData(accountCode: '1010', creditPesewas: $money->pesewas, description: $narration),
            ],
            actor: $actor,
        );

        return redirect()
            ->route('accounting.index')
            ->with('status', "Deposited {$money->format()} from Cash in Hand (1010) to Bank (1020) — Journal {$journal->journal_number}.");
    }
}
