<?php

declare(strict_types=1);

namespace App\Modules\Expenses\Models;

use App\Support\Shared\Money;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class BudgetItem extends Model
{
    protected $table = 'budget_items';

    protected $fillable = [
        'budget_section_id',
        'item_name',
        'quantity_label',
        'unit_price_label',
        'unit_price_pesewas',
        'total_pesewas',
        'sort_order',
    ];

    protected $casts = [
        'unit_price_pesewas' => 'integer',
        'total_pesewas' => 'integer',
        'sort_order' => 'integer',
    ];

    public function section(): BelongsTo
    {
        return $this->belongsTo(BudgetSection::class, 'budget_section_id');
    }

    public function totalFormatted(string $currency = 'GHS'): string
    {
        return Money::fromPesewas((int) $this->total_pesewas, $currency)->format();
    }
}
