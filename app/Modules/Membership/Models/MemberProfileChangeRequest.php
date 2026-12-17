<?php

declare(strict_types=1);

namespace App\Modules\Membership\Models;

use App\Models\User;
use App\Support\Shared\PublicStorage;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MemberProfileChangeRequest extends Model
{
    protected $fillable = [
        'member_id',
        'submitted_by',
        'current_snapshot',
        'proposed_payload',
        'changed_fields',
        'member_note',
        'status',
        'reviewed_by',
        'reviewed_at',
        'review_notes',
    ];

    protected function casts(): array
    {
        return [
            'current_snapshot' => 'array',
            'proposed_payload' => 'array',
            'changed_fields' => 'array',
            'reviewed_at' => 'datetime',
        ];
    }

    public function proposedPhotoUrl(): ?string
    {
        $path = $this->proposed_payload['proposed_photo_path'] ?? null;
        if (is_string($path) && $path !== '') {
            return PublicStorage::url($path);
        }

        return null;
    }

    /**
     * @return BelongsTo<Member, $this>
     */
    public function member(): BelongsTo
    {
        return $this->belongsTo(Member::class);
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function submitter(): BelongsTo
    {
        return $this->belongsTo(User::class, 'submitted_by');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function reviewer(): BelongsTo
    {
        return $this->belongsTo(User::class, 'reviewed_by');
    }
}
