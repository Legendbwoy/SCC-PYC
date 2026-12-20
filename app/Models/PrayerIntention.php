<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PrayerIntention extends Model
{
    protected $fillable = [
        'user_id',
        'author_name',
        'category',
        'visibility',
        'body',
        'is_anonymous',
        'prayers_count',
        'status',
        'acknowledged_by_user_id',
        'acknowledged_by_name',
        'acknowledged_at',
        'priest_note',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'is_anonymous' => 'boolean',
            'prayers_count' => 'integer',
            'acknowledged_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function acknowledgedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'acknowledged_by_user_id');
    }

    public function reactions(): HasMany
    {
        return $this->hasMany(PrayerIntentionReaction::class, 'intention_id');
    }
}
