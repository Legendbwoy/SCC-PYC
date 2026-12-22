<?php

declare(strict_types=1);

namespace App\Modules\Expenses\Models;

use App\Models\User;
use App\Modules\Events\Models\PycEvent;
use App\Support\Shared\Money;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Budget extends Model
{
    public const TYPE_EVENT = 'event';
    public const TYPE_NON_EVENT = 'non_event';

    protected $fillable = [
        'title',
        'theme',
        'budget_type',
        'event_id',
        'allocated_pesewas',
        'currency',
        'period_label',
        'status',
        'notes',
        'created_by',
    ];

    protected $casts = [
        'allocated_pesewas' => 'integer',
    ];

    public function event(): BelongsTo
    {
        return $this->belongsTo(PycEvent::class, 'event_id');
    }

    public function expenses(): HasMany
    {
        return $this->hasMany(Expense::class, 'budget_id');
    }

    public function sections(): HasMany
    {
        return $this->hasMany(BudgetSection::class, 'budget_id')->orderBy('sort_order')->orderBy('id');
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function allocatedMoney(): Money
    {
        return Money::fromPesewas((int) $this->allocated_pesewas, (string) ($this->currency ?: 'GHS'));
    }

    /**
     * Reconcile allocated budget against linked expenses.
     *
     * @return array{
     *   allocated_pesewas: int,
     *   spent_pesewas: int,
     *   pending_pesewas: int,
     *   remaining_pesewas: int,
     *   available_after_pending_pesewas: int,
     *   utilization_pct: float,
     *   is_over_budget: bool,
     *   allocated_formatted: string,
     *   spent_formatted: string,
     *   pending_formatted: string,
     *   remaining_formatted: string,
     *   expense_count: int
     * }
     */
    public function reconciliation(): array
    {
        $currency = (string) ($this->currency ?: 'GHS');
        $expenses = $this->relationLoaded('expenses')
            ? $this->expenses
            : $this->expenses()->get(['id', 'budget_id', 'amount_pesewas', 'status']);

        $spentPesewas = (int) $expenses
            ->whereIn('status', ['approved', 'paid'])
            ->sum('amount_pesewas');

        $pendingPesewas = (int) $expenses
            ->where('status', 'submitted')
            ->sum('amount_pesewas');

        $allocatedPesewas = (int) $this->allocated_pesewas;
        $remainingPesewas = $allocatedPesewas - $spentPesewas;
        $availableAfterPending = $remainingPesewas - $pendingPesewas;

        $utilizationPct = $allocatedPesewas > 0
            ? round(($spentPesewas / $allocatedPesewas) * 100, 1)
            : 0.0;

        return [
            'allocated_pesewas' => $allocatedPesewas,
            'spent_pesewas' => $spentPesewas,
            'pending_pesewas' => $pendingPesewas,
            'remaining_pesewas' => $remainingPesewas,
            'available_after_pending_pesewas' => $availableAfterPending,
            'utilization_pct' => $utilizationPct,
            'is_over_budget' => $remainingPesewas < 0,
            'allocated_formatted' => Money::fromPesewas($allocatedPesewas, $currency)->format(),
            'spent_formatted' => Money::fromPesewas($spentPesewas, $currency)->format(),
            'pending_formatted' => Money::fromPesewas($pendingPesewas, $currency)->format(),
            'remaining_formatted' => ($remainingPesewas < 0 ? '-' : '') . Money::fromPesewas(abs($remainingPesewas), $currency)->format(),
            'expense_count' => $expenses->whereNotIn('status', ['rejected'])->count(),
        ];
    }
}
