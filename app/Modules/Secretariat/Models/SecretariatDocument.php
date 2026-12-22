<?php

declare(strict_types=1);

namespace App\Modules\Secretariat\Models;

use App\Models\User;
use App\Modules\Membership\Models\MemberGroup;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class SecretariatDocument extends Model
{
    protected $table = 'secretariat_documents';

    protected $fillable = [
        'reference',
        'doc_type',
        'title',
        'document_date',
        'venue',
        'attendees_summary',
        'recipient_label',
        'body_html',
        'status',
        'target_audience',
        'target_group_id',
        'published_at',
        'published_by',
        'created_by',
        'updated_by',
        'recipients_notified_count',
    ];

    protected function casts(): array
    {
        return [
            'document_date' => 'date',
            'published_at' => 'datetime',
            'recipients_notified_count' => 'integer',
        ];
    }

    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    public function publisher(): BelongsTo
    {
        return $this->belongsTo(User::class, 'published_by');
    }

    public function targetGroup(): BelongsTo
    {
        return $this->belongsTo(MemberGroup::class, 'target_group_id');
    }

    public function typeLabel(): string
    {
        return $this->doc_type === 'letter' ? 'Official Letter' : 'Meeting Minutes';
    }

    public function audienceLabel(): string
    {
        return match ($this->target_audience) {
            'executives' => 'Executive Officers Only',
            'priests' => 'Parish Priests / Chaplaincy',
            'society' => 'Society: ' . ($this->targetGroup?->name ?? 'Selected Group'),
            default => 'All Active CYC Members',
        };
    }
}
