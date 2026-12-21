<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MemberFeedback extends Model
{
    protected $table = 'member_feedback';

    public const CATEGORIES = [
        'general' => 'General App Experience',
        'app_ux' => 'Mobile / UI & Navigation',
        'events' => 'Events & Attendance',
        'spiritual' => 'Prayers, Readings & Games',
        'finance' => 'Dues & Payments',
        'concern' => 'Concern / Issue Report',
    ];

    protected $fillable = [
        'user_id',
        'rating',
        'category',
        'subject',
        'comment',
        'concern_flag',
        'admin_status',
        'admin_response',
        'reviewed_by',
        'reviewed_at',
    ];

    protected function casts(): array
    {
        return [
            'rating' => 'integer',
            'concern_flag' => 'boolean',
            'reviewed_at' => 'datetime',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
