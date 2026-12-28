<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreUserRequest;
use App\Http\Requests\Admin\UpdateUserRequest;
use App\Models\User;
use App\Modules\Membership\Models\MemberGroup;
use App\Support\Audit\AuditLogger;
use App\Support\Media\MediaManagementService;
use App\Support\Security\PycRole;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\Role;

class UserManagementController extends Controller
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', User::class);

        $search = $request->string('q')->trim()->toString();
        $roleFilter = $request->string('role')->trim()->toString();
        $statusFilter = $request->string('status')->trim()->toString();
        $passwordFilter = $request->string('password_status')->trim()->toString();
        $societyFilter = $request->integer('society');
        $loginFilter = $request->string('login_status')->trim()->toString();

        $query = User::query()
            ->with(['roles', 'memberAccount.member.groups'])
            ->orderBy('name');

        if ($search !== '') {
            $escaped = addcslashes($search, '%_\\');
            $query->where(static function ($q) use ($escaped): void {
                $q->where('name', 'like', "%{$escaped}%")
                    ->orWhere('email', 'like', "%{$escaped}%")
                    ->orWhere('phone', 'like', "%{$escaped}%");
            });
        }

        if ($roleFilter !== '') {
            $query->whereHas('roles', static fn ($q) => $q->where('name', $roleFilter));
        }

        if ($societyFilter > 0) {
            $query->whereHas('memberAccount.member.groups', static fn ($q) => $q->where('member_groups.id', $societyFilter));
        }

        if ($statusFilter !== '') {
            $query->where('status', $statusFilter);
        }

        if ($passwordFilter === 'temp') {
            $query->where('must_change_password', true);
        } elseif ($passwordFilter === 'personalized') {
            $query->where('must_change_password', false);
        }

        if ($loginFilter === 'logged_in') {
            $query->whereNotNull('last_login_at');
        } elseif ($loginFilter === 'never') {
            $query->whereNull('last_login_at');
        }

        return view('admin.users.index', [
            'users' => $query->paginate(15)->withQueryString(),
            'roles' => Role::query()->orderBy('name')->get(),
            'societies' => MemberGroup::query()->orderBy('name')->get(['id', 'name']),
            'loggedInCount' => User::query()->whereNotNull('last_login_at')->count(),
            'filters' => [
                'q' => $search,
                'role' => $roleFilter,
                'society' => $societyFilter > 0 ? (string) $societyFilter : '',
                'status' => $statusFilter,
                'password_status' => $passwordFilter,
                'login_status' => $loginFilter,
            ],
        ]);
    }

    public function store(StoreUserRequest $request): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $validated = $request->validated();

        $created = DB::transaction(function () use ($validated, $actor): array {
            $user = User::query()->create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'phone' => $validated['phone'] ?? null,
                'password' => $validated['password'],
                'status' => 'active',
                'must_change_password' => true,
            ]);

            $user->syncRoles([$validated['role']]);
            $member = app(\App\Modules\Membership\Services\MemberProfileChangeService::class)->ensureMemberForUser($user);

            $this->auditLogger->log(
                event: 'users.created',
                category: 'users',
                description: "Created user [{$user->email}] with role [{$validated['role']}].",
                auditable: $user,
                newValues: [
                    'name' => $user->name,
                    'email' => $user->email,
                    'phone' => $user->phone,
                    'role' => $validated['role'],
                    'status' => $user->status,
                ],
                actor: $actor,
            );

            return ['user' => $user, 'member' => $member];
        });

        /** @var User $createdUser */
        $createdUser = $created['user'];
        $createdMember = $created['member'];
        $channels = app(\App\Modules\Membership\Services\MemberOnboardingAccountService::class)
            ->sendCredentialsForUser($createdUser, $createdMember, (string) $validated['password'], $actor);

        $channelNote = $channels !== [] ? ' Onboarding credentials sent via '.strtoupper(implode(' & ', $channels)).'.' : '';

        return redirect()
            ->route('admin.users.index')
            ->with('status', "Account created for {$createdUser->name} ({$validated['role']} • {$createdMember->member_number}).{$channelNote}");
    }

    public function update(UpdateUserRequest $request, User $user): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        $validated = $request->validated();

        if ((int) $actor->getKey() === (int) $user->getKey() && $validated['status'] !== 'active') {
            return back()->withErrors([
                'status' => 'You cannot suspend your own active administrator account.',
            ]);
        }

        if ((int) $actor->getKey() === (int) $user->getKey() && $validated['role'] !== PycRole::SuperAdministrator->value) {
            return back()->withErrors([
                'role' => 'You cannot remove your own Super Administrator role.',
            ]);
        }

        $oldRole = $user->primaryRoleName();
        $oldStatus = $user->status;

        DB::transaction(function () use ($user, $validated, $oldRole, $oldStatus, $actor): void {
            $user->update(['status' => $validated['status']]);
            $user->syncRoles([$validated['role']]);
            app(\App\Modules\Membership\Services\MemberProfileChangeService::class)->ensureMemberForUser($user);

            $this->auditLogger->log(
                event: 'users.updated',
                category: 'users',
                description: "Updated role/status for user [{$user->email}].",
                auditable: $user,
                oldValues: ['role' => $oldRole, 'status' => $oldStatus],
                newValues: ['role' => $validated['role'], 'status' => $validated['status']],
                actor: $actor,
            );
        });

        return redirect()
            ->route('admin.users.index')
            ->with('status', "Updated {$user->name}'s role and status.");
    }

    public function resetPassword(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('update', $user);

        /** @var User $actor */
        $actor = $request->user();

        $validated = $request->validate([
            'new_password' => ['nullable', 'string', 'min:10', 'max:120'],
        ]);

        $tempPassword = ! empty($validated['new_password'])
            ? (string) $validated['new_password']
            : 'Cyc@'.Str::upper(Str::random(4)).random_int(10, 99).Str::lower(Str::random(3)).'!';

        $user->update([
            'password' => $tempPassword,
            'must_change_password' => true,
        ]);

        $this->auditLogger->log(
            event: 'users.password_reset',
            category: 'users',
            description: "Administrator issued temporary password reset for [{$user->email}].",
            auditable: $user,
            actor: $actor,
        );

        return back()
            ->with('status', "Temporary password reset for {$user->name} ({$user->email}). User will be prompted to change it on next sign-in.")
            ->with('temp_password_flash', [
                'name' => $user->name,
                'email' => $user->email,
                'password' => $tempPassword,
            ]);
    }

    public function resetTwoFactor(Request $request, User $user): RedirectResponse
    {
        Gate::authorize('update', $user);

        /** @var User $actor */
        $actor = $request->user();

        $user->forceFill([
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
            'sms_two_factor_enabled' => false,
            'two_factor_method' => 'sms',
            'two_factor_pin_hash' => null,
            'two_factor_pin_length' => null,
        ])->save();

        $this->auditLogger->log(
            event: 'users.two_factor_reset',
            category: 'users',
            description: "Administrator nullified/reset 2FA (Authenticator, PIN & SMS) for [{$user->email}].",
            auditable: $user,
            actor: $actor,
        );

        return back()->with('status', "Nullified & reset 2FA for {$user->name} ({$user->email}).");
    }

    public function show(User $user): View
    {
        Gate::authorize('viewAny', User::class);

        $user->loadMissing(['roles', 'memberAccount.member.groups']);

        return view('admin.users.show', [
            'managedUser' => $user,
            'member' => $user->memberAccount?->member,
            'roles' => Role::query()->orderBy('name')->get(),
        ]);
    }

    public function updateDetails(Request $request, User $user, MediaManagementService $mediaService): RedirectResponse
    {
        Gate::authorize('update', $user);

        /** @var User $actor */
        $actor = $request->user();
        $user->loadMissing('memberAccount.member');
        $member = $user->memberAccount?->member;

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'email' => ['required', 'email', 'max:190', Rule::unique('users', 'email')->ignore($user->id)],
            'phone' => ['nullable', 'string', 'max:32'],
            'role' => ['required', 'string', 'exists:roles,name'],
            'status' => ['required', 'in:active,suspended'],
            'photo' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
            'first_name' => ['nullable', 'string', 'max:100'],
            'middle_name' => ['nullable', 'string', 'max:100'],
            'last_name' => ['nullable', 'string', 'max:100'],
            'preferred_name' => ['nullable', 'string', 'max:100'],
            'gender' => ['nullable', 'string', 'max:24'],
            'marital_status' => ['nullable', 'string', 'max:32'],
            'employment_status' => ['nullable', 'string', 'max:190'],
            'occupation' => ['nullable', 'string', 'max:220'],
            'institution_or_workplace' => ['nullable', 'string', 'max:190'],
            'parish_tenure' => ['nullable', 'string', 'max:80'],
            'address' => ['nullable', 'string', 'max:255'],
            'whatsapp_phone' => ['nullable', 'string', 'max:32'],
            'emergency_contact_name' => ['nullable', 'string', 'max:150'],
            'emergency_contact_phone' => ['nullable', 'string', 'max:32'],
        ]);

        if ((int) $actor->getKey() === (int) $user->getKey() && $validated['status'] !== 'active') {
            return back()->withErrors(['status' => 'You cannot suspend your own active administrator account.']);
        }
        if ((int) $actor->getKey() === (int) $user->getKey() && $validated['role'] !== PycRole::SuperAdministrator->value) {
            return back()->withErrors(['role' => 'You cannot remove your own Super Administrator role.']);
        }

        /** @var UploadedFile|null $photo */
        $photo = $request->file('photo');
        $newAvatarPath = null;
        if ($photo !== null) {
            $mediaService->updateUserAvatar($user, $photo, $actor);
            $newAvatarPath = $user->fresh()?->avatar_path;
        }

        DB::transaction(function () use ($user, $member, $validated, $newAvatarPath, $actor): void {
            $user->update([
                'name' => trim((string) $validated['name']),
                'email' => strtolower(trim((string) $validated['email'])),
                'phone' => $validated['phone'] ?: null,
                'status' => $validated['status'],
            ]);
            $user->syncRoles([$validated['role']]);
            app(\App\Modules\Membership\Services\MemberProfileChangeService::class)->ensureMemberForUser($user);

            if ($member !== null) {
                $memberUpdates = array_filter([
                    'first_name' => $validated['first_name'] ?? null,
                    'middle_name' => $validated['middle_name'] ?? null,
                    'last_name' => $validated['last_name'] ?? null,
                    'preferred_name' => $validated['preferred_name'] ?? null,
                    'gender' => $validated['gender'] ?? null,
                    'marital_status' => $validated['marital_status'] ?? null,
                    'employment_status' => $validated['employment_status'] ?? null,
                    'occupation' => $validated['occupation'] ?? null,
                    'institution_or_workplace' => $validated['institution_or_workplace'] ?? null,
                    'parish_tenure' => $validated['parish_tenure'] ?? null,
                    'address' => $validated['address'] ?? null,
                    'phone' => $validated['phone'] ?? null,
                    'whatsapp_phone' => $validated['whatsapp_phone'] ?? null,
                    'email' => strtolower(trim((string) $validated['email'])),
                    'emergency_contact_name' => $validated['emergency_contact_name'] ?? null,
                    'emergency_contact_phone' => $validated['emergency_contact_phone'] ?? null,
                ], static fn ($v) => $v !== null);

                if ($newAvatarPath !== null) {
                    $memberUpdates['photo_path'] = $newAvatarPath;
                }

                if ($memberUpdates !== []) {
                    $member->update($memberUpdates);
                }
            }

            $this->auditLogger->log(
                event: 'users.details_updated_by_admin',
                category: 'users',
                description: "Administrator updated user & member details on behalf of [{$user->email}].",
                auditable: $user,
                actor: $actor,
            );
        });

        return redirect()
            ->route('admin.users.show', $user)
            ->with('status', "Updated account and profile details for {$user->name}.");
    }
}
