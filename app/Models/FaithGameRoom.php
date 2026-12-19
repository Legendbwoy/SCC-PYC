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
        'host_user_id',
        'host_name',
        'status',
        'questions_json',
        'started_at',
    ];

    protected function casts(): array
    {
        return [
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
