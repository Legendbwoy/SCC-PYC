<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class UserDailyCheckin extends Model
{
    protected $fillable = [
        'user_id',
        'activity_date',
        'source',
        'points_awarded',
    ];

    protected function casts(): array
    {
        return [
            'activity_date' => 'date',
            'points_awarded' => 'integer',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
