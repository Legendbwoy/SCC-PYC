<?php

declare(strict_types=1);

namespace App\Modules\Payments\Models;

use App\Modules\Contributions\Models\MemberObligation;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RefundAllocation extends Model
{
    public const UPDATED_AT = null;

    protected $fillable = ['refund_id', 'member_obligation_id', 'amount_pesewas', 'created_at'];

    protected function casts(): array
    {
        return ['amount_pesewas' => 'integer', 'created_at' => 'datetime'];
    }

    /** @return BelongsTo<Refund, $this> */
    public function refund(): BelongsTo
    {
        return $this->belongsTo(Refund::class);
    }

    /** @return BelongsTo<MemberObligation, $this> */
    public function obligation(): BelongsTo
    {
        return $this->belongsTo(MemberObligation::class, 'member_obligation_id');
    }
}
