<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class FaithGameMessage extends Model
{
    protected $fillable = [
        'room_id',
        'user_id',
        'sender_name',
        'society_name',
        'body',
    ];
}
