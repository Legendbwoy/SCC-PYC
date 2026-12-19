<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class FaithGameScore extends Model
{
    protected $fillable = [
        'user_id',
        'member_id',
        'player_name',
        'society_name',
        'game_type',
        'score',
        'max_score',
        'accuracy',
        'played_at',
    ];

    protected function casts(): array
    {
        return [
            'score' => 'integer',
            'max_score' => 'integer',
            'accuracy' => 'integer',
            'played_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
