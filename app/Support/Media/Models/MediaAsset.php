<?php

declare(strict_types=1);

namespace App\Support\Media\Models;

use App\Models\User;
use App\Modules\Events\Models\PycEvent;
use App\Support\Shared\PublicStorage;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class MediaAsset extends Model
{
    protected $fillable = [
        'collection',
        'event_id',
        'title',
        'caption',
        'disk',
        'file_path',
        'external_url',
        'mime_type',
        'file_size',
        'is_public',
        'is_featured',
        'sort_order',
        'uploaded_by',
    ];

    protected function casts(): array
    {
        return [
            'file_size' => 'integer',
            'is_public' => 'boolean',
            'is_featured' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function url(): string
    {
        if ($this->isExternalVideo()) {
            return (string) $this->external_url;
        }

        return (string) PublicStorage::url((string) $this->file_path);
    }

    public function isExternalVideo(): bool
    {
        return ! empty($this->external_url);
    }

    public function isVideo(): bool
    {
        return $this->isExternalVideo() || str_starts_with((string) $this->mime_type, 'video/');
    }

    public function embedUrl(): ?string
    {
        $url = trim((string) $this->external_url);
        if ($url === '') {
            return null;
        }

        if (preg_match('~(?:youtube\.com/(?:watch\?v=|embed/|shorts/)|youtu\.be/)([A-Za-z0-9_-]{6,})~i', $url, $m)) {
            return 'https://www.youtube.com/embed/'.$m[1].'?rel=0';
        }

        if (preg_match('~vimeo\.com/(?:video/)?(\d+)~i', $url, $m)) {
            return 'https://player.vimeo.com/video/'.$m[1];
        }

        return null;
    }

    public function thumbnailUrl(): ?string
    {
        $url = trim((string) $this->external_url);
        if ($url !== '' && preg_match('~(?:youtube\.com/(?:watch\?v=|embed/|shorts/)|youtu\.be/)([A-Za-z0-9_-]{6,})~i', $url, $m)) {
            return 'https://img.youtube.com/vi/'.$m[1].'/hqdefault.jpg';
        }

        return $this->isExternalVideo() ? null : $this->url();
    }

    public function formattedSize(): string
    {
        if ($this->file_size < 1024) {
            return $this->file_size.' B';
        }

        if ($this->file_size < 1048576) {
            return number_format($this->file_size / 1024, 1).' KB';
        }

        return number_format($this->file_size / 1048576, 2).' MB';
    }

    /**
     * @return BelongsTo<PycEvent, $this>
     */
    public function event(): BelongsTo
    {
        return $this->belongsTo(PycEvent::class, 'event_id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
