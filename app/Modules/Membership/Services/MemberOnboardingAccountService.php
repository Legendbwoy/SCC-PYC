<?php

declare(strict_types=1);

namespace App\Modules\Membership\Services;

use App\Models\User;
use App\Modules\Membership\Enums\MemberStatus;
use App\Modules\Membership\Models\Member;
use App\Modules\Membership\Models\MemberAccount;
use App\Modules\Notifications\DTOs\DispatchNotificationData;
use App\Modules\Notifications\DTOs\NotificationRecipient;
use App\Modules\Notifications\Models\NotificationPreference;
use App\Modules\Notifications\Models\NotificationTemplate;
use App\Modules\Notifications\Services\NotificationOrchestrator;
use App\Modules\Notifications\Services\NotificationTemplateService;
use App\Support\Audit\AuditLogger;
use App\Support\Security\PycRole;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

/**
 * Automatically provisions a linked Member Portal User account on member onboarding/approval
 * with a cryptographically generated temporary password (mandatory change on first login)
 * and dispatches login credentials via SMS and/or Email whenever available.
 */
class MemberOnboardingAccountService
{
    public const TEMPLATE_CODE = 'member_onboarding_credentials';

    public function __construct(
        private readonly NotificationTemplateService $templateService,
        private readonly NotificationOrchestrator $notificationOrchestrator,
        private readonly AuditLogger $auditLogger,
    ) {}

    /**
     * Provisions a portal User + MemberAccount for an approved active member (or resets temporary credentials
     * when $forceResetPassword is true) and sends login details via available SMS and/or Email channels.
     *
     * @return array{user: User, account: MemberAccount, temporary_password: ?string, channels_dispatched: list<string>}
     */
    public function provisionForMember(
        Member $member,
        ?User $actor = null,
        bool $sendCredentials = true,
        bool $forceResetPassword = false,
    ): array {
        if ($member->status !== MemberStatus::Active->value || empty($member->member_number)) {
            throw new InvalidArgumentException('Portal accounts can only be provisioned for approved active members.');
        }

        $existingAccount = MemberAccount::query()->with('user')->where('member_id', $member->id)->first();
        if ($existingAccount !== null && $existingAccount->user !== null && ! $forceResetPassword) {
            return [
                'user' => $existingAccount->user,
                'account' => $existingAccount,
                'temporary_password' => null,
                'channels_dispatched' => [],
            ];
        }

        $plainPassword = $this->generateTemporaryPassword();

        [$user, $account] = DB::transaction(function () use ($member, $existingAccount, $plainPassword, $actor, $forceResetPassword): array {
            $lockedMember = Member::query()->lockForUpdate()->findOrFail($member->id);

            if ($existingAccount !== null && $existingAccount->user !== null) {
                $targetUser = $existingAccount->user;
                $targetUser->forceFill([
                    'name' => $lockedMember->fullName(),
                    'phone' => $lockedMember->phone ?? $targetUser->phone,
                    'password' => $plainPassword,
                    'status' => 'active',
                    'must_change_password' => true,
                ])->save();

                $existingAccount->update(['status' => 'active']);

                $this->auditLogger->log(
                    event: 'members.credentials_regenerated',
                    category: 'membership',
                    description: "Regenerated temporary login credentials for member [{$lockedMember->member_number}].",
                    auditable: $lockedMember,
                    metadata: [
                        'user_id' => $targetUser->id,
                        'must_change_password' => true,
                    ],
                    actor: $actor,
                );

                return [$targetUser, $existingAccount];
            }

            $loginEmail = $this->resolveUniqueLoginEmail($lockedMember);
            $reusableUser = ! empty($lockedMember->email)
                ? User::query()->where('email', strtolower(trim($lockedMember->email)))->first()
                : null;

            if ($reusableUser !== null && ! $reusableUser->isExecutiveOfficer() && ! $reusableUser->memberAccount()->exists()) {
                $user = $reusableUser;
                $user->forceFill([
                    'name' => $lockedMember->fullName(),
                    'phone' => $lockedMember->phone ?? $user->phone,
                    'password' => $plainPassword,
                    'status' => 'active',
                    'must_change_password' => true,
                    'email_verified_at' => $user->email_verified_at ?? now(),
                ])->save();
            } else {
                if ($reusableUser !== null) {
                    $loginEmail = $this->syntheticMemberEmail($lockedMember);
                }

                $user = new User([
                    'name' => $lockedMember->fullName(),
                    'email' => $loginEmail,
                    'phone' => $lockedMember->phone,
                    'password' => $plainPassword,
                    'status' => 'active',
                    'must_change_password' => true,
                ]);
                $user->email_verified_at = now();
                $user->save();
            }

            if (! $user->isExecutiveOfficer()) {
                $user->syncRoles([PycRole::Member->value]);
            }

            $account = MemberAccount::query()->updateOrCreate(
                ['member_id' => $lockedMember->id],
                [
                    'user_id' => $user->id,
                    'status' => 'active',
                    'activated_at' => now(),
                ]
            );

            NotificationPreference::query()->firstOrCreate(
                ['user_id' => $user->id],
                [
                    'sms_enabled' => true,
                    'email_enabled' => true,
                    'in_app_enabled' => true,
                    'category_preferences' => ['events' => true, 'announcements' => true],
                ]
            );

            $this->auditLogger->log(
                event: $forceResetPassword ? 'members.credentials_regenerated' : 'members.account_auto_provisioned',
                category: 'membership',
                description: "Automatically provisioned portal user account for member [{$lockedMember->member_number}] ({$lockedMember->fullName()}) with mandatory first-login password change.",
                auditable: $lockedMember,
                newValues: [
                    'user_id' => $user->id,
                    'member_number' => $lockedMember->member_number,
                    'must_change_password' => true,
                ],
                actor: $actor,
            );

            return [$user, $account];
        });

        $channels = [];
        if ($sendCredentials) {
            if (! empty($member->phone)) {
                $channels[] = 'sms';
            }
            if (! empty($member->email)) {
                $channels[] = 'email';
            }
        }

        if ($channels !== []) {
            $this->ensureOnboardingTemplatesExist();

            $loginIdentifier = ! empty($member->email)
                ? $member->email
                : ($member->member_number ?: (string) $member->phone);

            $idempotencySuffix = $forceResetPassword ? Str::uuid()->toString() : 'initial';

            $this->notificationOrchestrator->dispatch(new DispatchNotificationData(
                idempotencyKey: "member_onboarding_credentials:{$member->id}:{$idempotencySuffix}",
                templateCode: self::TEMPLATE_CODE,
                recipient: new NotificationRecipient(
                    userId: (int) $user->id,
                    memberId: (int) $member->id,
                    name: $member->fullName(),
                    email: ! empty($member->email) ? $member->email : null,
                    phone: $member->phone,
                ),
                variables: [
                    'member_name' => $member->displayName(),
                    'member_number' => (string) $member->member_number,
                    'login_id' => (string) $loginIdentifier,
                    'temp_password' => $plainPassword,
                    'login_url' => route('login'),
                ],
                channels: $channels,
                priorityQueue: (string) config('notifications.queues.high_priority', 'high_priority'),
                eventName: 'membership.credentials_dispatched',
                relatedType: $member->getMorphClass(),
                relatedId: (int) $member->id,
                initiatedByUserId: $actor?->id,
                failSafely: true,
            ));
        }

        return [
            'user' => $user,
            'account' => $account,
            'temporary_password' => $plainPassword,
            'channels_dispatched' => $channels,
        ];
    }

    /**
     * Dispatches onboarding login credentials (SMS & Email) for an account created
     * directly in Admin -> Users & Roles without Google Forms.
     *
     * @return list<string>
     */
    public function sendCredentialsForUser(User $user, Member $member, string $plainPassword, ?User $actor = null): array
    {
        $channels = [];
        if (! empty($user->phone)) {
            $channels[] = 'sms';
        }
        if (! empty($user->email)) {
            $channels[] = 'email';
        }

        if ($channels === []) {
            return [];
        }

        $this->ensureOnboardingTemplatesExist();

        $loginIdentifier = ! empty($user->email)
            ? $user->email
            : ($member->member_number ?: (string) $user->phone);

        $this->notificationOrchestrator->dispatch(new DispatchNotificationData(
            idempotencyKey: "member_onboarding_credentials:{$member->id}:user_created:".Str::uuid()->toString(),
            templateCode: self::TEMPLATE_CODE,
            recipient: new NotificationRecipient(
                userId: (int) $user->id,
                memberId: (int) $member->id,
                name: $user->name,
                email: ! empty($user->email) ? $user->email : null,
                phone: $user->phone,
            ),
            variables: [
                'member_name' => $member->displayName(),
                'member_number' => (string) $member->member_number,
                'login_id' => (string) $loginIdentifier,
                'temp_password' => $plainPassword,
                'login_url' => route('login'),
            ],
            channels: $channels,
            priorityQueue: (string) config('notifications.queues.high_priority', 'high_priority'),
            eventName: 'membership.credentials_dispatched',
            relatedType: $member->getMorphClass(),
            relatedId: (int) $member->id,
            initiatedByUserId: $actor?->id,
            failSafely: true,
        ));

        return $channels;
    }

    /**
     * Generates a 12-character CSPRNG password satisfying uppercase, lowercase, digits, and symbol rules.
     */
    public function generateTemporaryPassword(): string
    {
        $upper = chr(random_int(65, 90)).chr(random_int(65, 90));
        $lower = chr(random_int(97, 122)).chr(random_int(97, 122)).chr(random_int(97, 122));
        $digits = (string) random_int(1000, 9999);
        $symbols = ['@', '#', '!'];
        $symbol = $symbols[random_int(0, count($symbols) - 1)];

        return 'Py'.$upper.$symbol.$digits.$lower;
    }

    public function ensureOnboardingTemplatesExist(): void
    {
        $requiredVars = ['member_name', 'member_number', 'login_id', 'temp_password', 'login_url'];

        if (! NotificationTemplate::query()->where('code', self::TEMPLATE_CODE)->where('channel', 'sms')->exists()) {
            $this->templateService->saveTemplateVersion(
                code: self::TEMPLATE_CODE,
                name: 'Member Onboarding Portal Login Credentials',
                category: 'security',
                channel: 'sms',
                body: 'Welcome to St. Cecilia CYC, {{member_name}} ({{member_number}})! Sign in at {{login_url}} | Login ID: {{login_id}} | Temp Password: {{temp_password}} (change required on first login).',
                subject: null,
                requiredVariables: $requiredVars,
                isTransactional: true,
                isActive: true,
                changeNotes: 'Initial onboarding temporary credentials SMS template',
            );
        }

        if (! NotificationTemplate::query()->where('code', self::TEMPLATE_CODE)->where('channel', 'email')->exists()) {
            $this->templateService->saveTemplateVersion(
                code: self::TEMPLATE_CODE,
                name: 'Member Onboarding Portal Login Credentials',
                category: 'security',
                channel: 'email',
                body: '<p>Dear {{member_name}},</p>'
                    .'<p>Welcome to the <strong>St. Cecilia Catholic Church — Church Youth Council (SCC-PYC)</strong>! Your membership ({{member_number}}) has been onboarded and your Member Portal account is ready.</p>'
                    .'<ul>'
                    .'<li><strong>Official Member Number:</strong> {{member_number}}</li>'
                    .'<li><strong>Portal Sign-In URL:</strong> <a href="{{login_url}}">{{login_url}}</a></li>'
                    .'<li><strong>Login ID (Email / Phone / Member No.):</strong> {{login_id}}</li>'
                    .'<li><strong>Temporary Password:</strong> <code>{{temp_password}}</code></li>'
                    .'</ul>'
                    .'<p><strong>Security Notice:</strong> You will be required to change this temporary password to a personal password immediately upon your first sign-in.</p>',
                subject: 'Your St. Cecilia PYC Portal Login Details – {{member_number}}',
                requiredVariables: $requiredVars,
                isTransactional: true,
                isActive: true,
                changeNotes: 'Initial onboarding temporary credentials Email template',
            );
        }
    }

    private function resolveUniqueLoginEmail(Member $member): string
    {
        if (! empty($member->email)) {
            $candidate = strtolower(trim($member->email));
            if (! User::query()->where('email', $candidate)->exists()) {
                return $candidate;
            }
        }

        return $this->syntheticMemberEmail($member);
    }

    private function syntheticMemberEmail(Member $member): string
    {
        $slug = strtolower(preg_replace('/[^a-zA-Z0-9\-]/', '', (string) ($member->member_number ?: 'member-'.$member->id)) ?: 'member-'.$member->id);
        $base = "{$slug}@members.stceciliapyc.local";

        if (! User::query()->where('email', $base)->exists()) {
            return $base;
        }

        return "{$slug}-{$member->id}@members.stceciliapyc.local";
    }
}
