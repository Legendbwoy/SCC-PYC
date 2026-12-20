<?php

declare(strict_types=1);

namespace App\Modules\Membership\Models;

use App\Modules\Contributions\Models\MemberObligation;
use App\Modules\Payments\Models\Payment;
use App\Modules\Payments\Models\Receipt;
use App\Support\Security\PycRole;
use App\Support\Shared\PublicStorage;
use Illuminate\Database\Eloquent\Collection as EloquentCollection;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\SoftDeletes;

class Member extends Model
{
    use HasFactory;
    use SoftDeletes;

    protected $fillable = [
        'member_number',
        'legacy_youth_id',
        'first_name',
        'middle_name',
        'last_name',
        'preferred_name',
        'phone',
        'whatsapp_phone',
        'email',
        'photo_path',
        'date_of_birth',
        'birth_month',
        'birth_day',
        'gender',
        'marital_status',
        'address',
        'employment_status',
        'institution_or_workplace',
        'occupation',
        'emergency_contact_name',
        'emergency_contact_phone',
        'parish_tenure',
        'is_baptized',
        'is_first_communion',
        'is_confirmed',
        'skills_talents',
        'service_interests',
        'participation_frequency',
        'participation_barriers',
        'preferred_activities',
        'preferred_channels',
        'in_whatsapp_group',
        'leadership_feedback',
        'last_birthday_email_sent_at',
        'last_birthday_sms_sent_at',
        'joined_at',
        'approved_at',
        'status',
        'is_duplicate_flagged',
        'duplicate_candidate_ids',
        'notes',
    ];

    protected function casts(): array
    {
        return [
            'date_of_birth' => 'date',
            'birth_month' => 'integer',
            'birth_day' => 'integer',
            'is_baptized' => 'boolean',
            'is_first_communion' => 'boolean',
            'is_confirmed' => 'boolean',
            'last_birthday_email_sent_at' => 'date',
            'last_birthday_sms_sent_at' => 'date',
            'joined_at' => 'date',
            'approved_at' => 'datetime',
            'is_duplicate_flagged' => 'boolean',
            'duplicate_candidate_ids' => 'array',
        ];
    }

    public function scopeWithoutOfficerOrPriestAccounts($query)
    {
        $excludedRoles = array_merge(PycRole::executiveRoleNames(), [PycRole::Priest->value]);

        return $query->whereDoesntHave('account.user.roles', static function ($q) use ($excludedRoles): void {
            $q->whereIn('name', $excludedRoles);
        });
    }

    public function displayName(): string
    {
        return $this->preferred_name ?: $this->first_name;
    }

    public function formattedBirthday(): ?string
    {
        if ($this->date_of_birth !== null) {
            return $this->date_of_birth->format('d M Y');
        }

        if ($this->birth_month !== null && $this->birth_day !== null) {
            return sprintf('%02d %s', $this->birth_day, date('M', mktime(0, 0, 0, $this->birth_month, 1)));
        }

        return null;
    }

    public function photoUrl(): ?string
    {
        if (! empty($this->photo_path)) {
            return PublicStorage::url($this->photo_path);
        }

        return null;
    }

    public function resolvedProfilePhotoUrl(): ?string
    {
        return $this->photoUrl() ?? $this->account?->user?->avatarUrl();
    }

    public function isBirthdayToday(): bool
    {
        $today = now('Africa/Accra');

        if ($this->birth_month !== null && $this->birth_day !== null) {
            return $this->birth_month === $today->month && $this->birth_day === $today->day;
        }

        if ($this->date_of_birth !== null) {
            return $this->date_of_birth->month === $today->month && $this->date_of_birth->day === $today->day;
        }

        return false;
    }

    /**
     * @return EloquentCollection<int, self>
     */
    public static function birthdayCelebrantsToday(): EloquentCollection
    {
        $today = now('Africa/Accra');
        $month = $today->month;
        $day = $today->day;

        return self::query()
            ->with(['groups', 'account.user'])
            ->where('status', 'active')
            ->where(static function ($query) use ($month, $day): void {
                $query->where(static function ($q) use ($month, $day): void {
                    $q->where('birth_month', $month)
                        ->where('birth_day', $day);
                })->orWhere(static function ($q) use ($month, $day): void {
                    $q->whereNotNull('date_of_birth')
                        ->whereMonth('date_of_birth', $month)
                        ->whereDay('date_of_birth', $day);
                });
            })
            ->orderBy('first_name')
            ->orderBy('last_name')
            ->get();
    }

    public function fullName(): string
    {
        return trim(implode(' ', array_filter([
            $this->first_name,
            $this->middle_name,
            $this->last_name,
        ])));
    }

    /**
     * @return HasMany<MemberSubmission, $this>
     */
    public function submissions(): HasMany
    {
        return $this->hasMany(MemberSubmission::class);
    }

    /**
     * @return HasMany<MemberApproval, $this>
     */
    public function approvals(): HasMany
    {
        return $this->hasMany(MemberApproval::class)->latest('id');
    }

    /**
     * @return HasOne<MemberAccount, $this>
     */
    public function account(): HasOne
    {
        return $this->hasOne(MemberAccount::class);
    }

    /**
     * @return HasMany<MemberInvitation, $this>
     */
    public function invitations(): HasMany
    {
        return $this->hasMany(MemberInvitation::class)->latest('id');
    }

    /**
     * @return HasMany<MembershipStatusHistory, $this>
     */
    public function statusHistories(): HasMany
    {
        return $this->hasMany(MembershipStatusHistory::class)->latest('id');
    }

    /**
     * @return BelongsToMany<MemberGroup, $this>
     */
    public function groups(): BelongsToMany
    {
        return $this->belongsToMany(MemberGroup::class, 'member_group_assignments')
            ->withPivot(['role_title', 'assigned_at', 'ended_at'])
            ->wherePivotNull('ended_at')
            ->withTimestamps();
    }

    /**
     * @return HasMany<MemberObligation, $this>
     */
    public function obligations(): HasMany
    {
        return $this->hasMany(MemberObligation::class)->orderBy('period_key');
    }

    /**
     * @return HasMany<Payment, $this>
     */
    public function payments(): HasMany
    {
        return $this->hasMany(Payment::class)->latest('id');
    }

    /**
     * @return HasMany<Receipt, $this>
     */
    public function receipts(): HasMany
    {
        return $this->hasMany(Receipt::class)->latest('id');
    }

    /**
     * @return HasMany<MemberProfileChangeRequest, $this>
     */
    public function profileChangeRequests(): HasMany
    {
        return $this->hasMany(MemberProfileChangeRequest::class)->latest('id');
    }
}
