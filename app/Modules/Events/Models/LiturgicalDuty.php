<?php

declare(strict_types=1);

namespace App\Modules\Events\Models;

use App\Models\User;
use App\Modules\Membership\Models\Member;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class LiturgicalDuty extends Model
{
    protected $fillable = [
        'service_date',
        'service_title',
        'role_type',
        'member_id',
        'notes',
        'notified_at',
        'assigned_by',
    ];

    protected function casts(): array
    {
        return [
            'service_date' => 'date',
            'notified_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<Member, $this>
     */
    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function assignedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_by');
    }

    public function roleLabel(): string
    {
        return match ($this->role_type) {
            'first_reading' => 'First Reading (Lector)',
            'second_reading' => 'Second Reading (Lector)',
            'psalm_cantor' => 'Responsorial Psalm (Cantor)',
            'knolta_server' => 'Altar Service (KNOLTA)',
            'choir' => 'Choir & Liturgical Music',
            'usher' => 'Ushers & Hospitality',
            default => ucfirst(str_replace('_', ' ', $this->role_type)),
        };
    }
}
