<?php

declare(strict_types=1);

namespace Tests\Feature\Security;

use App\Models\User;
use App\Support\Security\PycPermission;
use App\Support\Security\PycRole;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class RolePermissionManagementTest extends TestCase
{
    use RefreshDatabase;

    public function test_super_admin_can_create_update_and_delete_custom_roles_and_assign_permissions(): void
    {
        $this->seed(RolesAndPermissionsSeeder::class);

        $admin = User::factory()->create([
            'status' => 'active',
            'two_factor_secret' => encrypt('TESTSECRET2FA'),
            'two_factor_confirmed_at' => now(),
        ]);
        $admin->assignRole(PycRole::SuperAdministrator->value);

        $member = User::factory()->create(['status' => 'active']);
        $member->assignRole(PycRole::Member->value);

        // Non-admin cannot access roles matrix
        $this->actingAs($member)->get(route('admin.roles.index'))->assertForbidden();

        // Super Admin views roles matrix
        $this->actingAs($admin)->get(route('admin.roles.index'))
            ->assertOk()
            ->assertSee('Roles & Permissions Matrix');

        // Create custom role with permissions
        $this->actingAs($admin)
            ->post(route('admin.roles.store'), [
                'name' => 'Welfare Coordinator',
                'permissions' => [
                    PycPermission::DashboardView->value,
                    PycPermission::MembersView->value,
                ],
            ])
            ->assertRedirect(route('admin.roles.index'));

        /** @var Role $customRole */
        $customRole = Role::query()->where('name', 'Welfare Coordinator')->firstOrFail();
        $this->assertTrue($customRole->hasPermissionTo(PycPermission::MembersView->value));

        // Update permissions on custom role
        $this->actingAs($admin)
            ->patch(route('admin.roles.update', $customRole), [
                'permissions' => [
                    PycPermission::DashboardView->value,
                    PycPermission::MembersView->value,
                    PycPermission::NotificationsView->value,
                ],
            ])
            ->assertRedirect(route('admin.roles.index'));

        $customRole->refresh();
        $this->assertTrue($customRole->hasPermissionTo(PycPermission::NotificationsView->value));

        // System role cannot be deleted
        $treasurerRole = Role::query()->where('name', PycRole::Treasurer->value)->firstOrFail();
        $this->actingAs($admin)
            ->delete(route('admin.roles.destroy', $treasurerRole))
            ->assertSessionHasErrors('role');
        $this->assertDatabaseHas('roles', ['id' => $treasurerRole->id]);

        // Custom role can be deleted when no users are assigned
        $this->actingAs($admin)
            ->delete(route('admin.roles.destroy', $customRole))
            ->assertRedirect(route('admin.roles.index'));
        $this->assertDatabaseMissing('roles', ['id' => $customRole->id]);
    }
}
