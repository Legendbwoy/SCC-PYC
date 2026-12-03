<?php

declare(strict_types=1);

namespace App\Modules\Accounting\Services;

use App\Models\User;
use App\Modules\Accounting\Models\BankReconciliation;
use App\Modules\Accounting\Models\FinancialAccount;
use App\Support\Audit\AuditLogger;
use App\Support\Security\PycPermission;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class BankReconciliationService
{
    public function __construct(private readonly AuditLogger $auditLogger) {}

    public function create(FinancialAccount $account, string $statementDate, int $statementBalancePesewas, ?string $notes, User $actor): BankReconciliation
    {
        if (! $actor->can(PycPermission::AccountingPost->value)) {
            throw new AuthorizationException('You are not authorized to reconcile bank accounts.');
        }
        if ($account->type !== 'asset' || ! $account->is_active || ! $account->is_postable
            || (! str_starts_with($account->code, '102') && ! str_contains(strtolower($account->name), 'bank'))) {
            throw new InvalidArgumentException('Select an active, postable bank account.');
        }

        return DB::transaction(function () use ($account, $statementDate, $statementBalancePesewas, $notes, $actor): BankReconciliation {
            $ledgerBalance = $this->ledgerBalance($account, $statementDate);
            $balanced = $ledgerBalance === $statementBalancePesewas;
            $reconciliation = BankReconciliation::query()->create([
                'financial_account_id' => $account->id,
                'statement_date' => $statementDate,
                'statement_balance_pesewas' => $statementBalancePesewas,
                'ledger_balance_pesewas' => $ledgerBalance,
                'status' => $balanced ? 'reconciled' : 'draft',
                'notes' => $notes,
                'reconciled_by' => $balanced ? $actor->id : null,
                'reconciled_at' => $balanced ? now() : null,
            ]);
            $this->auditLogger->log(
                event: $balanced ? 'accounting.bank_reconciled' : 'accounting.bank_reconciliation_variance',
                category: 'finance',
                description: "Bank reconciliation for {$account->code} on {$statementDate}: statement {$statementBalancePesewas}p, ledger {$ledgerBalance}p.",
                auditable: $reconciliation,
                actor: $actor,
            );

            return $reconciliation;
        });
    }

    public function refresh(BankReconciliation $reconciliation, User $actor): BankReconciliation
    {
        if (! $actor->can(PycPermission::AccountingPost->value)) {
            throw new AuthorizationException('You are not authorized to reconcile bank accounts.');
        }

        return DB::transaction(function () use ($reconciliation, $actor): BankReconciliation {
            $locked = BankReconciliation::query()->with('account')->lockForUpdate()->findOrFail($reconciliation->id);
            if ($locked->status === 'reconciled') {
                throw new InvalidArgumentException('Completed reconciliations are locked.');
            }
            $ledgerBalance = $this->ledgerBalance($locked->account, $locked->statement_date->toDateString());
            $balanced = $ledgerBalance === $locked->statement_balance_pesewas;
            $locked->update([
                'ledger_balance_pesewas' => $ledgerBalance,
                'status' => $balanced ? 'reconciled' : 'draft',
                'reconciled_by' => $balanced ? $actor->id : null,
                'reconciled_at' => $balanced ? now() : null,
            ]);
            $this->auditLogger->log(
                event: $balanced ? 'accounting.bank_reconciled' : 'accounting.bank_reconciliation_variance',
                category: 'finance',
                description: "Rechecked bank reconciliation {$locked->id}: statement {$locked->statement_balance_pesewas}p, ledger {$ledgerBalance}p.",
                auditable: $locked,
                actor: $actor,
            );

            return $locked->fresh('account');
        });
    }

    private function ledgerBalance(FinancialAccount $account, string $statementDate): int
    {
        $balances = DB::table('journal_lines')
            ->join('journal_entries', 'journal_entries.id', '=', 'journal_lines.journal_entry_id')
            ->where('journal_lines.financial_account_id', $account->id)
            ->whereDate('journal_entries.entry_date', '<=', $statementDate)
            ->selectRaw('COALESCE(SUM(journal_lines.debit_pesewas), 0) as debits, COALESCE(SUM(journal_lines.credit_pesewas), 0) as credits')
            ->first();

        return (int) $balances->debits - (int) $balances->credits;
    }
}
