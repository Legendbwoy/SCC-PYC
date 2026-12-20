<?php

declare(strict_types=1);

namespace App\Models;

use App\Modules\Membership\Models\MemberAccount;
use App\Support\Security\PycPermission;
use App\Support\Security\PycRole;
use App\Support\Shared\PublicStorage;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Fortify\TwoFactorAuthenticatable;
use Spatie\Permission\Traits\HasRoles;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory;

    use HasRoles;
    use Notifiable;
    use TwoFactorAuthenticatable;

    /**
     * @var list<string>
     */
    protected $fillable = [
        'name',
        'email',
        'phone',
        'avatar_path',
        'password',
        'status',
        'must_change_password',
        'sms_two_factor_enabled',
        'two_factor_method',
        'two_factor_pin_hash',
        'two_factor_pin_length',
        'last_login_at',
        'last_login_ip',
    ];

    /**
     * @var list<string>
     */
    protected $hidden = [
        'password',
        'remember_token',
        'two_factor_recovery_codes',
        'two_factor_secret',
        'two_factor_pin_hash',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'must_change_password' => 'boolean',
            'sms_two_factor_enabled' => 'boolean',
            'two_factor_pin_length' => 'integer',
            'last_login_at' => 'datetime',
            'last_seen_at' => 'datetime',
            'two_factor_confirmed_at' => 'datetime',
        ];
    }

    public function isActive(): bool
    {
        return $this->status === 'active';
    }

    public function isExecutiveOfficer(): bool
    {
        if ($this->hasAnyRole(PycRole::executiveRoleNames())) {
            return true;
        }

        return $this->roles()
            ->whereNotIn('name', [PycRole::Member->value, PycRole::Priest->value])
            ->exists();
    }

    public function isPriest(): bool
    {
        return $this->hasRole(PycRole::Priest->value);
    }

    public function isOnline(): bool
    {
        return $this->last_seen_at !== null && $this->last_seen_at->gte(now()->subMinutes(2));
    }

    public function presenceLabel(): string
    {
        if ($this->isOnline()) {
            return 'Online now';
        }

        if ($this->last_seen_at !== null) {
            return 'Last seen '.$this->last_seen_at->diffForHumans();
        }

        return 'Offline';
    }

    /**
     * Events administration is scoped to General Secretary and PYC President.
     */
    public function canAccessEventsAdmin(): bool
    {
        return $this->isExecutiveOfficer()
            && $this->can(PycPermission::NotificationsSendBulk->value);
    }

    /**
     * Media & Event Gallery management is scoped to Super Administrator (branding + media)
     * and General Secretary (event & church photo galleries).
     */
    public function canAccessMediaLibrary(): bool
    {
        return $this->isExecutiveOfficer() && (
            $this->can(PycPermission::SettingsManage->value)
            || $this->can(PycPermission::MembersUpdate->value)
        );
    }

    /**
     * Know Your Executives (KYE) management is scoped to Super Administrator,
     * PYC President, and General Secretary.
     */
    public function canAccessExecutivesKye(): bool
    {
        return $this->isExecutiveOfficer() && (
            $this->can(PycPermission::SettingsManage->value)
            || $this->can(PycPermission::MembersApprove->value)
        );
    }

    public function requiresTwoFactor(): bool
    {
        if (! (bool) config('pyc.security.enforce_admin_2fa', true)) {
            return false;
        }

        /** @var list<string> $requiredRoles */
        $requiredRoles = config('pyc.security.two_factor_required_roles', PycRole::executiveRoleNames());

        return $this->hasAnyRole($requiredRoles);
    }

    public function hasConfirmedAuthenticatorTwoFactor(): bool
    {
        return ! empty($this->two_factor_secret) && $this->two_factor_confirmed_at !== null;
    }

    public function resolvedTwoFactorPhone(): ?string
    {
        $phone = trim((string) ($this->phone ?? ''));
        if ($phone !== '') {
            return $phone;
        }

        $memberPhone = trim((string) ($this->memberAccount?->member?->phone ?? ''));

        return $memberPhone !== '' ? $memberPhone : null;
    }

    public function hasSmsTwoFactor(): bool
    {
        return (bool) ($this->sms_two_factor_enabled ?? false) && $this->resolvedTwoFactorPhone() !== null;
    }

    public function hasPinTwoFactor(): bool
    {
        return ! empty($this->two_factor_pin_hash)
            && in_array((int) ($this->two_factor_pin_length ?? 0), [4, 6], true);
    }

    public function hasConfirmedTwoFactorAuthentication(): bool
    {
        return $this->hasConfirmedAuthenticatorTwoFactor() || $this->hasPinTwoFactor();
    }

    public function primaryRoleName(): string
    {
        /** @var string|null $role */
        $role = $this->getRoleNames()->first();

        return $role ?? PycRole::Member->value;
    }

    public function avatarUrl(): ?string
    {
        if (! empty($this->avatar_path)) {
            return PublicStorage::url($this->avatar_path);
        }

        return null;
    }

    /**
     * @return HasOne<MemberAccount, $this>
     */
    public function memberAccount(): HasOne
    {
        return $this->hasOne(MemberAccount::class, 'user_id');
    }

    /** @return HasMany<PycApiToken, $this> */
    public function apiTokens(): HasMany
    {
        return $this->hasMany(PycApiToken::class);
    }
}
