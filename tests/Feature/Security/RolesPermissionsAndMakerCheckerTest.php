<?php

declare(strict_types=1);

namespace Tests\Feature\Security;

use App\Models\User;
use App\Support\Security\Exceptions\MakerCheckerViolationException;
use App\Support\Security\MakerCheckerGuard;
use App\Support\Security\PycPermission;
use App\Support\Security\PycRole;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class RolesPermissionsAndMakerCheckerTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_all_eight_roles_and_forty_four_permissions_are_seeded(): void
    {
        $this->assertSame(8, count(PycRole::cases()));
        $this->assertSame(8, Role::query()->count());
        $this->assertSame(44, count(PycPermission::cases()));
        $this->assertSame(44, Permission::query()->count());
    }

    public function test_organizer_role_has_event_roster_media_and_comms_permissions_without_finance_or_admin_approvals(): void
    {
        $organizer = User::factory()->create();
        $organizer->assignRole(PycRole::Organizer->value);

        $this->assertTrue($organizer->isExecutiveOfficer());
        $this->assertTrue($organizer->canAccessEventsAdmin());
        $this->assertTrue($organizer->canAccessMediaLibrary());
        $this->assertFalse($organizer->canAccessExecutivesKye());

        $this->assertTrue($organizer->can(PycPermission::MembersView->value));
        $this->assertTrue($organizer->can(PycPermission::MembersUpdate->value));
        $this->assertTrue($organizer->can(PycPermission::NotificationsSendBulk->value));
        $this->assertTrue($organizer->can(PycPermission::ExpensesCreate->value));
        $this->assertTrue($organizer->can(PycPermission::ExpensesSubmit->value));

        $this->assertFalse($organizer->can(PycPermission::MembersApprove->value));
        $this->assertFalse($organizer->can(PycPermission::PaymentsApprove->value));
        $this->assertFalse($organizer->can(PycPermission::ExpensesApprove->value));
        $this->assertFalse($organizer->can(PycPermission::SettingsManage->value));
        $this->assertFalse($organizer->can(PycPermission::UsersManage->value));
    }

    public function test_logged_in_member_can_enable_two_factor_otp_for_login(): void
    {
        $member = User::factory()->create(['status' => 'active']);
        $member->assignRole(PycRole::Member->value);

        $this->actingAs($member)
            ->get(route('profile.security'))
            ->assertOk()
            ->assertSee('Two-Factor Authentication (Login OTP / Authenticator App)')
            ->assertSee('Enable Two-Factor Authentication');

        $this->actingAs($member)
            ->post('/user/two-factor-authentication')
            ->assertRedirect();

        $member->refresh();
        $this->assertNotEmpty($member->two_factor_secret);
    }

    public function test_super_administrator_and_auditor_cannot_bypass_financial_controls(): void
    {
        $superAdmin = User::factory()->create();
        $superAdmin->assignRole(PycRole::SuperAdministrator->value);

        $auditor = User::factory()->create();
        $auditor->assignRole(PycRole::Auditor->value);

        $this->assertTrue($superAdmin->can(PycPermission::UsersManage->value));
        $this->assertTrue($superAdmin->can(PycPermission::SettingsManage->value));
        $this->assertFalse($superAdmin->can(PycPermission::PaymentsApprove->value));
        $this->assertFalse($superAdmin->can(PycPermission::AccountingPost->value));

        $this->assertTrue($auditor->can(PycPermission::AccountingView->value));
        $this->assertTrue($auditor->can(PycPermission::AuditLogsView->value));
        $this->assertFalse($auditor->can(PycPermission::PaymentsRecordCash->value));
        $this->assertFalse($auditor->can(PycPermission::PaymentsApprove->value));
        $this->assertFalse($auditor->can(PycPermission::ExpensesApprove->value));
    }

    public function test_maker_checker_guard_blocks_self_approval_and_allows_independent_officer_approval(): void
    {
        $guard = app(MakerCheckerGuard::class);

        $treasurer = User::factory()->create();
        $treasurer->assignRole(PycRole::Treasurer->value);

        $president = User::factory()->create();
        $president->assignRole(PycRole::President->value);

        try {
            $guard->assertCanApprove(
                approver: $treasurer,
                initiatorUserId: (int) $treasurer->id,
                requiredPermission: PycPermission::PaymentsApprove,
                contextLabel: 'cash payment',
            );
            $this->fail('Expected MakerCheckerViolationException on self-approval.');
        } catch (MakerCheckerViolationException) {
            $this->assertDatabaseHas('audit_logs', [
                'event' => 'security.maker_checker_blocked',
                'actor_id' => $treasurer->id,
            ]);
        }

        // Independent approval by PYC President succeeds cleanly
        $guard->assertCanApprove(
            approver: $president,
            initiatorUserId: (int) $treasurer->id,
            requiredPermission: PycPermission::PaymentsApprove,
            contextLabel: 'cash payment',
        );

        $this->assertTrue(true);
    }

    public function test_each_role_is_strictly_demarcated_across_portal_routes(): void
    {
        $makeOfficer = function (PycRole $role): User {
            $user = User::factory()->withConfirmedTwoFactor()->create();
            $user->assignRole($role->value);

            return $user;
        };

        $superAdmin = $makeOfficer(PycRole::SuperAdministrator);
        $president = $makeOfficer(PycRole::President);
        $treasurer = $makeOfficer(PycRole::Treasurer);
        $finSec = $makeOfficer(PycRole::FinancialSecretary);
        $secretary = $makeOfficer(PycRole::GeneralSecretary);
        $auditor = $makeOfficer(PycRole::Auditor);

        // Super Admin: Technical/Admin/Branding/Sync/Audit allowed; Membership & Finance blocked (403)
        $this->actingAs($superAdmin)->get(route('admin.users.index'))->assertOk();
        $this->actingAs($superAdmin)->get(route('admin.settings.index'))->assertOk();
        $this->actingAs($superAdmin)->get(route('admin.media.index'))->assertOk();
        $this->actingAs($superAdmin)->get(route('admin.executives.index'))->assertOk();
        $this->actingAs($superAdmin)->get(route('membership.google-sync'))->assertOk();
        $this->actingAs($superAdmin)->get(route('admin.audit-logs.index'))->assertOk();
        $this->actingAs($superAdmin)->get(route('membership.index'))->assertForbidden();
        $this->actingAs($superAdmin)->get(route('events.index'))->assertForbidden();
        $this->actingAs($superAdmin)->get(route('payments.index'))->assertForbidden();
        $this->actingAs($superAdmin)->get(route('contributions.index'))->assertForbidden();
        $this->actingAs($superAdmin)->get(route('accounting.index'))->assertForbidden();
        $this->actingAs($superAdmin)->get(route('expenses.index'))->assertForbidden();

        // Treasurer: Finance, Ledger, Dues, Expenses & Reports allowed; Membership, Events, Media, KYE, Comms & Audit Logs blocked
        $this->actingAs($treasurer)->get(route('payments.index'))->assertOk();
        $this->actingAs($treasurer)->get(route('contributions.index'))->assertOk();
        $this->actingAs($treasurer)->get(route('accounting.index'))->assertOk();
        $this->actingAs($treasurer)->get(route('expenses.index'))->assertOk();
        $this->actingAs($treasurer)->get(route('reports.index'))->assertOk();
        $this->actingAs($treasurer)->get(route('membership.index'))->assertForbidden();
        $this->actingAs($treasurer)->get(route('events.index'))->assertForbidden();
        $this->actingAs($treasurer)->get(route('admin.media.index'))->assertForbidden();
        $this->actingAs($treasurer)->get(route('admin.executives.index'))->assertForbidden();
        $this->actingAs($treasurer)->get(route('communications.index'))->assertForbidden();
        $this->actingAs($treasurer)->get(route('admin.audit-logs.index'))->assertForbidden();

        // Financial Secretary: Dues, Payments, Expenses & Reports allowed; Accounting Ledger, Membership, Events & Audit Logs blocked
        $this->actingAs($finSec)->get(route('payments.index'))->assertOk();
        $this->actingAs($finSec)->get(route('contributions.index'))->assertOk();
        $this->actingAs($finSec)->get(route('expenses.index'))->assertOk();
        $this->actingAs($finSec)->get(route('reports.index'))->assertOk();
        $this->actingAs($finSec)->get(route('accounting.index'))->assertForbidden();
        $this->actingAs($finSec)->get(route('membership.index'))->assertForbidden();
        $this->actingAs($finSec)->get(route('events.index'))->assertForbidden();
        $this->actingAs($finSec)->get(route('admin.audit-logs.index'))->assertForbidden();

        // General Secretary: Membership, Sync, Events, Media, KYE, Comms, Expenses & Reports allowed; Payments, Dues & Ledger blocked
        $this->actingAs($secretary)->get(route('membership.index'))->assertOk();
        $this->actingAs($secretary)->get(route('membership.google-sync'))->assertOk();
        $this->actingAs($secretary)->get(route('events.index'))->assertOk();
        $this->actingAs($secretary)->get(route('admin.media.index'))->assertOk();
        $this->actingAs($secretary)->get(route('admin.executives.index'))->assertOk();
        $this->actingAs($secretary)->get(route('communications.index'))->assertOk();
        $this->actingAs($secretary)->get(route('payments.index'))->assertForbidden();
        $this->actingAs($secretary)->get(route('contributions.index'))->assertForbidden();
        $this->actingAs($secretary)->get(route('accounting.index'))->assertForbidden();
        $this->actingAs($secretary)->get(route('admin.audit-logs.index'))->assertForbidden();

        // President: Oversight across Membership, Events, KYE, Finance & Broadcasts; blocked from Users, Branding, Media & Audit Logs
        $this->actingAs($president)->get(route('membership.index'))->assertOk();
        $this->actingAs($president)->get(route('events.index'))->assertOk();
        $this->actingAs($president)->get(route('admin.executives.index'))->assertOk();
        $this->actingAs($president)->get(route('payments.index'))->assertOk();
        $this->actingAs($president)->get(route('accounting.index'))->assertOk();
        $this->actingAs($president)->get(route('admin.users.index'))->assertForbidden();
        $this->actingAs($president)->get(route('admin.settings.index'))->assertForbidden();
        $this->actingAs($president)->get(route('admin.media.index'))->assertForbidden();
        $this->actingAs($president)->get(route('admin.audit-logs.index'))->assertForbidden();

        // Auditor: Read-only access to Finance, Membership, Reports & Audit Logs; blocked from Events, Media, KYE & Comms Hub
        $this->actingAs($auditor)->get(route('accounting.index'))->assertOk();
        $this->actingAs($auditor)->get(route('payments.index'))->assertOk();
        $this->actingAs($auditor)->get(route('reports.index'))->assertOk();
        $this->actingAs($auditor)->get(route('admin.audit-logs.index'))->assertOk();
        $this->actingAs($auditor)->get(route('events.index'))->assertForbidden();
        $this->actingAs($auditor)->get(route('admin.media.index'))->assertForbidden();
        $this->actingAs($auditor)->get(route('admin.executives.index'))->assertForbidden();
        $this->actingAs($auditor)->get(route('communications.index'))->assertForbidden();
    }
}
