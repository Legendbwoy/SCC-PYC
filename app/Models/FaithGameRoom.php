<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class FaithGameRoom extends Model
{
    protected $fillable = [
        'code',
        'title',
        'category',
        'level',
        'host_user_id',
        'host_name',
        'status',
        'game_mode',
        'seconds_per_question',
        'question_count',
        'current_question_index',
        'current_turn_player_key',
        'round_number',
        'questions_json',
        'started_at',
    ];

    protected function casts(): array
    {
        return [
            'seconds_per_question' => 'integer',
            'question_count' => 'integer',
            'current_question_index' => 'integer',
            'round_number' => 'integer',
            'questions_json' => 'array',
            'started_at' => 'datetime',
        ];
    }

    public function players(): HasMany
    {
        return $this->hasMany(FaithGameRoomPlayer::class, 'room_id');
    }

    public function messages(): HasMany
    {
        return $this->hasMany(FaithGameMessage::class, 'room_id');
    }
}
