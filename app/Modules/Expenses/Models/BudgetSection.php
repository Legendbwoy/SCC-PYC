<?php

declare(strict_types=1);

namespace App\Modules\Expenses\Models;

use App\Support\Shared\Money;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class BudgetSection extends Model
{
    protected $table = 'budget_sections';

    protected $fillable = [
        'budget_id',
        'title',
        'sort_order',
    ];

    protected $casts = [
        'sort_order' => 'integer',
    ];

    public function budget(): BelongsTo
    {
        return $this->belongsTo(Budget::class, 'budget_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(BudgetItem::class, 'budget_section_id')->orderBy('sort_order')->orderBy('id');
    }

    public function expenses(): HasMany
    {
        return $this->hasMany(Expense::class, 'budget_section_id');
    }

    public function subtotalPesewas(): int
    {
        $items = $this->relationLoaded('items') ? $this->items : $this->items()->get(['id', 'total_pesewas']);

        return (int) $items->sum('total_pesewas');
    }

    public function subtotalFormatted(string $currency = 'GHS'): string
    {
        return Money::fromPesewas($this->subtotalPesewas(), $currency)->format();
    }
}
