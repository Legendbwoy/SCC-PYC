<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\StoreUserRequest;
use App\Http\Requests\Admin\UpdateUserRequest;
use App\Models\User;
use App\Modules\Membership\Models\MemberGroup;
use App\Support\Audit\AuditLogger;
use App\Support\Security\PycRole;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Str;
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

        $created = DB::transaction(function () use ($validated, $actor): User {
            $user = User::query()->create([
                'name' => $validated['name'],
                'email' => $validated['email'],
                'phone' => $validated['phone'] ?? null,
                'password' => $validated['password'],
                'status' => 'active',
                'must_change_password' => true,
            ]);

            $user->syncRoles([$validated['role']]);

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

            return $user;
        });

        return redirect()
            ->route('admin.users.index')
            ->with('status', "Account created for {$created->name} ({$validated['role']}).");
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

        return redirect()
            ->route('admin.users.index')
            ->with('status', "Temporary password reset for {$user->name} ({$user->email}). User will be prompted to change it on next sign-in.")
            ->with('temp_password_flash', [
                'name' => $user->name,
                'email' => $user->email,
                'password' => $tempPassword,
            ]);
    }
}
