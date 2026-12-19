<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FaithGameRoomPlayer extends Model
{
    protected $fillable = [
        'room_id',
        'user_id',
        'player_key',
        'player_name',
        'society_name',
        'invite_status',
        'is_moderator',
        'score',
        'current_question',
        'correct_count',
        'is_finished',
        'last_active_at',
    ];

    protected function casts(): array
    {
        return [
            'is_moderator' => 'boolean',
            'score' => 'integer',
            'current_question' => 'integer',
            'correct_count' => 'integer',
            'is_finished' => 'boolean',
            'last_active_at' => 'datetime',
        ];
    }
}
