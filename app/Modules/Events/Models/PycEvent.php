<?php

declare(strict_types=1);

namespace App\Modules\Events\Models;

use App\Models\User;
use App\Modules\Contributions\Models\ContributionCampaign;
use App\Support\Media\Models\MediaAsset;
use App\Support\Shared\PublicStorage;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PycEvent extends Model
{
    protected $table = 'events';

    protected $fillable = [
        'reference',
        'title',
        'event_type',
        'description',
        'venue',
        'banner_image_path',
        'starts_at',
        'ends_at',
        'registration_deadline',
        'capacity',
        'allow_registration',
        'allow_cancellation',
        'contribution_campaign_id',
        'status',
        'cancellation_reason',
        'announced_at',
        'created_by',
    ];

    protected function casts(): array
    {
        return [
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'registration_deadline' => 'datetime',
            'capacity' => 'integer',
            'allow_registration' => 'boolean',
            'allow_cancellation' => 'boolean',
            'announced_at' => 'datetime',
        ];
    }

    /**
     * @return BelongsTo<ContributionCampaign, $this>
     */
    public function contributionCampaign(): BelongsTo
    {
        return $this->belongsTo(ContributionCampaign::class, 'contribution_campaign_id');
    }

    /**
     * @return HasMany<EventRegistration, $this>
     */
    public function registrations(): HasMany
    {
        return $this->hasMany(EventRegistration::class, 'event_id');
    }

    public function bannerUrl(): ?string
    {
        if (! empty($this->banner_image_path)) {
            return PublicStorage::url($this->banner_image_path);
        }

        return null;
    }

    /**
     * @return HasMany<MediaAsset, $this>
     */
    public function galleryPhotos(): HasMany
    {
        return $this->hasMany(MediaAsset::class, 'event_id')
            ->orderByDesc('is_featured')
            ->orderBy('sort_order')
            ->latest('id');
    }

    /**
     * @return BelongsTo<User, $this>
     */
    public function creator(): BelongsTo
    {
        return $this->belongsTo(User::class, 'created_by');
    }

    /**
     * Scope events visible to members and public landing page:
     * non-cancelled events that have not ended more than 3 days ago.
     *
     * @param  Builder<self>  $query
     * @return Builder<self>
     */
    public function scopeVisibleToMembersAndPublic(Builder $query): Builder
    {
        $cutoff = now('Africa/Accra')->subDays(3);

        return $query
            ->where('status', '!=', 'cancelled')
            ->whereRaw('COALESCE(ends_at, starts_at) >= ?', [$cutoff]);
    }

    /**
     * @return array{key: string, label: string, badge_class: string}
     */
    public function lifecycleStatus(): array
    {
        if ($this->status === 'cancelled') {
            return [
                'key' => 'cancelled',
                'label' => 'Cancelled',
                'badge_class' => 'bg-rose-100 text-rose-700',
            ];
        }

        $now = now('Africa/Accra');
        $start = $this->starts_at?->copy()->timezone('Africa/Accra');
        $end = ($this->ends_at ?? $this->starts_at?->copy()->endOfDay())?->copy()->timezone('Africa/Accra');

        if ($start === null || $end === null) {
            return [
                'key' => 'upcoming',
                'label' => 'Upcoming',
                'badge_class' => 'bg-sky-100 text-[#0F2D59]',
            ];
        }

        if ($now->gt($end)) {
            return [
                'key' => 'ended',
                'label' => 'Ended',
                'badge_class' => 'bg-slate-200 text-slate-700',
            ];
        }

        if ($now->betweenIncluded($start, $end)) {
            return [
                'key' => 'ongoing',
                'label' => 'Ongoing',
                'badge_class' => 'bg-emerald-100 text-emerald-800',
            ];
        }

        if ($start->isSameDay($now)) {
            return [
                'key' => 'today',
                'label' => 'Today',
                'badge_class' => 'bg-amber-100 text-amber-800',
            ];
        }

        return [
            'key' => 'upcoming',
            'label' => 'Upcoming',
            'badge_class' => 'bg-sky-100 text-[#0F2D59]',
        ];
    }

    public function eventTypeLabel(): string
    {
        return match ($this->event_type ?? 'activity') {
            'celebration' => 'Church Celebration / Feast',
            'liturgy' => 'Liturgical / Retreat',
            'sacrament' => 'Sacramental Celebration',
            default => 'Youth Activity',
        };
    }
}
