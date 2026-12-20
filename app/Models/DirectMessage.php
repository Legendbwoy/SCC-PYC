<?php

declare(strict_types=1);

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class DirectMessage extends Model
{
    protected $fillable = [
        'conversation_id',
        'sender_id',
        'message_type',
        'body',
        'audio_path',
        'audio_duration_seconds',
        'attachment_path',
        'attachment_name',
        'reply_to_id',
        'reactions',
        'read_at',
        'deleted_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'audio_duration_seconds' => 'integer',
            'reactions' => 'array',
            'read_at' => 'datetime',
            'deleted_at' => 'datetime',
        ];
    }

    public function conversation(): BelongsTo
    {
        return $this->belongsTo(DirectConversation::class, 'conversation_id');
    }

    public function sender(): BelongsTo
    {
        return $this->belongsTo(User::class, 'sender_id');
    }

    public function replyTo(): BelongsTo
    {
        return $this->belongsTo(self::class, 'reply_to_id');
    }

    public function isImageAttachment(): bool
    {
        if (! $this->attachment_name) {
            return false;
        }

        $ext = strtolower(pathinfo($this->attachment_name, PATHINFO_EXTENSION));

        return in_array($ext, ['jpg', 'jpeg', 'png', 'webp', 'gif'], true);
    }
}
