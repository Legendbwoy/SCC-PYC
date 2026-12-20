<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class PrayerIntentionReaction extends Model
{
    public $timestamps = false;

    protected $fillable = [
        'intention_id',
        'user_id',
        'created_at',
    ];
}
