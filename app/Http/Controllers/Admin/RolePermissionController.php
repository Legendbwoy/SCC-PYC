<?php

declare(strict_types=1);

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Support\Audit\AuditLogger;
use App\Support\Security\PycPermission;
use App\Support\Security\PycRole;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\Rule;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RolePermissionController extends Controller
{
    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    public function index(): View
    {
        Gate::authorize('viewAny', User::class);

        $roles = Role::query()
            ->with('permissions')
            ->withCount('users')
            ->orderBy('name')
            ->get();

        $permissionsByDomain = Permission::query()
            ->orderBy('name')
            ->get()
            ->groupBy(static fn (Permission $perm): string => explode('.', $perm->name)[0]);

        $systemRoleNames = array_map(
            static fn (PycRole $r): string => $r->value,
            PycRole::cases()
        );

        return view('admin.roles.index', [
            'roles' => $roles,
            'permissionsByDomain' => $permissionsByDomain,
            'systemRoleNames' => $systemRoleNames,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', User::class);

        /** @var User $actor */
        $actor = $request->user();

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:80', Rule::unique('roles', 'name')],
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['required', 'string', Rule::exists('permissions', 'name')],
        ]);

        $roleName = trim((string) $validated['name']);
        /** @var list<string> $permissionNames */
        $permissionNames = array_values(array_unique($validated['permissions'] ?? []));

        $role = DB::transaction(function () use ($roleName, $permissionNames, $actor): Role {
            /** @var Role $role */
            $role = Role::query()->create([
                'name' => $roleName,
                'guard_name' => 'web',
            ]);

            $role->syncPermissions($permissionNames);

            $this->auditLogger->log(
                event: 'roles.created',
                category: 'security',
                description: "Created custom role [{$role->name}] with ".count($permissionNames).' permission(s).',
                auditable: $role,
                newValues: ['name' => $role->name, 'permissions' => $permissionNames],
                actor: $actor,
            );

            return $role;
        });

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return redirect()
            ->route('admin.roles.index')
            ->with('status', "Role [{$role->name}] created with ".count($permissionNames).' permission(s).');
    }

    public function update(Request $request, Role $role): RedirectResponse
    {
        Gate::authorize('viewAny', User::class);

        /** @var User $actor */
        $actor = $request->user();

        $validated = $request->validate([
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['required', 'string', Rule::exists('permissions', 'name')],
        ]);

        /** @var list<string> $permissionNames */
        $permissionNames = array_values(array_unique($validated['permissions'] ?? []));

        if ($role->name === PycRole::SuperAdministrator->value) {
            foreach ([PycPermission::UsersManage->value, PycPermission::AuditLogsView->value] as $lockedPerm) {
                if (! in_array($lockedPerm, $permissionNames, true)) {
                    $permissionNames[] = $lockedPerm;
                }
            }
        }

        $oldPermissions = $role->permissions()->pluck('name')->sort()->values()->all();

        DB::transaction(function () use ($role, $permissionNames, $oldPermissions, $actor): void {
            $role->syncPermissions($permissionNames);

            $this->auditLogger->log(
                event: 'roles.permissions_updated',
                category: 'security',
                description: "Updated permissions for role [{$role->name}].",
                auditable: $role,
                oldValues: ['permissions' => $oldPermissions],
                newValues: ['permissions' => $permissionNames],
                actor: $actor,
            );
        });

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return redirect()
            ->route('admin.roles.index')
            ->with('status', "Updated permissions for role [{$role->name}].");
    }

    public function destroy(Request $request, Role $role): RedirectResponse
    {
        Gate::authorize('viewAny', User::class);

        /** @var User $actor */
        $actor = $request->user();

        $systemRoleNames = array_map(
            static fn (PycRole $r): string => $r->value,
            PycRole::cases()
        );

        if (in_array($role->name, $systemRoleNames, true)) {
            return back()->withErrors([
                'role' => "System role [{$role->name}] cannot be deleted.",
            ]);
        }

        if ($role->users()->exists()) {
            return back()->withErrors([
                'role' => "Role [{$role->name}] still has assigned users. Reassign them before deleting.",
            ]);
        }

        $roleName = $role->name;
        $roleId = $role->id;
        $oldPermissions = $role->permissions()->pluck('name')->all();

        DB::transaction(function () use ($role, $roleId, $roleName, $oldPermissions, $actor): void {
            $role->syncPermissions([]);
            $role->delete();

            $this->auditLogger->log(
                event: 'roles.deleted',
                category: 'security',
                description: "Deleted custom role [{$roleName}] (#{$roleId}).",
                oldValues: ['name' => $roleName, 'permissions' => $oldPermissions],
                actor: $actor,
            );
        });

        app(PermissionRegistrar::class)->forgetCachedPermissions();

        return redirect()
            ->route('admin.roles.index')
            ->with('status', "Deleted custom role [{$roleName}].");
    }
}
