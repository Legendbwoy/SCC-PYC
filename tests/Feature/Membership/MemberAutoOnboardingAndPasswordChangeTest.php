<?php

declare(strict_types=1);

namespace Tests\Feature\Membership;

use App\Models\User;
use App\Modules\Membership\Models\Member;
use App\Modules\Membership\Models\MemberGroup;
use App\Modules\Membership\Models\MemberProfileChangeRequest;
use App\Modules\Membership\Services\MemberOnboardingAccountService;
use App\Modules\Notifications\Models\NotificationDelivery;
use App\Support\Audit\Models\AuditLog;
use App\Support\Security\PycRole;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class MemberAutoOnboardingAndPasswordChangeTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);

        config()->set('notifications.sms.generic_http.endpoint', 'https://sms-sandbox.example/api/send');
        config()->set('notifications.sms.generic_http.api_token', 'sandbox-token');
        config()->set('notifications.email.mailer', 'array');
    }

    public function test_member_onboarding_auto_creates_user_sends_sms_and_email_and_enforces_mandatory_first_login_password_change(): void
    {
        Http::fake([
            'https://sms-sandbox.example/*' => Http::response(['message_id' => 'SMS-ONB-1', 'status' => 'accepted'], 200),
        ]);

        $secretary = User::factory()->withConfirmedTwoFactor()->create();
        $secretary->assignRole(PycRole::GeneralSecretary->value);

        // Secretary onboards a new member directly from /membership with onboard_immediately=1
        $this->actingAs($secretary)
            ->post(route('membership.store'), [
                'first_name' => 'Gifty',
                'last_name' => 'Sraku',
                'phone' => '0541204270',
                'email' => 'gifty.sraku@example.org',
                'gender' => 'female',
                'address' => 'Ashiyie, Adenta',
                'onboard_immediately' => '1',
            ])
            ->assertRedirect();

        $member = Member::query()->where('email', 'gifty.sraku@example.org')->with('account.user')->firstOrFail();
        $this->assertSame('active', $member->status);
        $this->assertNotNull($member->member_number);
        $this->assertNotNull($member->account);

        $provisionedUser = $member->account->user;
        $this->assertNotNull($provisionedUser);
        $this->assertTrue((bool) $provisionedUser->must_change_password);
        $this->assertTrue($provisionedUser->hasRole(PycRole::Member->value));

        // Both SMS and Email credential deliveries were created
        $deliveries = NotificationDelivery::query()
            ->whereHas('log', static fn ($q) => $q->where('template_code', MemberOnboardingAccountService::TEMPLATE_CODE)->where('member_id', $member->id))
            ->get()
            ->keyBy('channel');

        $this->assertTrue($deliveries->has('sms'));
        $this->assertTrue($deliveries->has('email'));

        // Extract temporary password from rendered SMS to simulate real member first login
        $smsBody = (string) $deliveries->get('sms')?->rendered_body;
        $this->assertMatchesRegularExpression('/Temp Password:\s*([^\s(]+)/', $smsBody);
        preg_match('/Temp Password:\s*([^\s(]+)/', $smsBody, $matches);
        $tempPassword = $matches[1];

        // Plaintext temporary password must NEVER appear in audit_logs
        $auditDump = json_encode(AuditLog::query()->get()->toArray());
        $this->assertStringNotContainsString($tempPassword, (string) $auditDump);

        // Log out Secretary and sign in as the newly onboarded member using their temporary password
        auth()->logout();

        $this->post('/login', [
            'email' => 'gifty.sraku@example.org',
            'password' => $tempPassword,
        ])->assertRedirect('/dashboard');

        $this->assertAuthenticatedAs($provisionedUser);

        // Accessing /dashboard or /my/payments is blocked and redirected to /profile/security until password is changed!
        $this->get('/dashboard')->assertRedirect(route('profile.security'));
        $this->get(route('member.payments'))->assertRedirect(route('profile.security'));
        $this->getJson('/api/v1/notifications')->assertForbidden();

        // /profile/security renders the Mandatory First-Login Password Change banner
        $this->get(route('profile.security'))
            ->assertOk()
            ->assertSee('Mandatory First-Login Password Change');

        // Reusing the exact same temporary password is rejected
        $this->from(route('profile.security'))
            ->put(route('user-password.update'), [
                'current_password' => $tempPassword,
                'password' => $tempPassword,
                'password_confirmation' => $tempPassword,
            ])
            ->assertRedirect(route('profile.security'));

        $this->assertTrue((bool) $provisionedUser->fresh()?->must_change_password);

        // Setting a strong new personal password clears must_change_password and unlocks /dashboard!
        $this->put(route('user-password.update'), [
            'current_password' => $tempPassword,
            'password' => 'NewPersonalPass2026',
            'password_confirmation' => 'NewPersonalPass2026',
        ])->assertSessionHasNoErrors();

        $this->assertFalse((bool) $provisionedUser->fresh()?->must_change_password);
        $this->get('/dashboard')->assertOk()->assertSee('Member Dashboard');
    }

    public function test_phone_only_and_email_only_members_receive_available_channel_and_can_login_by_phone_or_member_number(): void
    {
        Http::fake([
            'https://sms-sandbox.example/*' => Http::response(['message_id' => 'SMS-PHONE-ONLY', 'status' => 'accepted'], 200),
        ]);

        $secretary = User::factory()->withConfirmedTwoFactor()->create();
        $secretary->assignRole(PycRole::GeneralSecretary->value);

        // 1) Phone-only member (no email) -> sends SMS only, allows login via Phone OR Member Number!
        $this->actingAs($secretary)
            ->post(route('membership.store'), [
                'first_name' => 'Jerome',
                'last_name' => 'Ntim',
                'phone' => '0202156757',
                'onboard_immediately' => '1',
            ])
            ->assertRedirect();

        $phoneMember = Member::query()->where('phone', '+233202156757')->with('account.user')->firstOrFail();
        $phoneDeliveries = NotificationDelivery::query()
            ->whereHas('log', static fn ($q) => $q->where('template_code', MemberOnboardingAccountService::TEMPLATE_CODE)->where('member_id', $phoneMember->id))
            ->get();

        $this->assertCount(1, $phoneDeliveries);
        $this->assertSame('sms', $phoneDeliveries->first()?->channel);

        preg_match('/Temp Password:\s*([^\s(]+)/', (string) $phoneDeliveries->first()?->rendered_body, $m1);
        $phoneTempPass = $m1[1];

        // Sign in using raw local Ghana phone number ("0202156757")!
        auth()->logout();
        $this->post('/login', [
            'email' => '0202156757',
            'password' => $phoneTempPass,
        ])->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($phoneMember->account->user);

        // Sign in using Official Member Number ("PYC-...")!
        auth()->logout();
        $this->post('/login', [
            'email' => (string) $phoneMember->member_number,
            'password' => $phoneTempPass,
        ])->assertRedirect('/dashboard');
        $this->assertAuthenticatedAs($phoneMember->account->user);

        // 2) Email-only member (no phone) -> sends Email only!
        auth()->logout();
        $this->actingAs($secretary)
            ->post(route('membership.store'), [
                'first_name' => 'Portia',
                'last_name' => 'Quampah',
                'email' => 'portia.only@example.org',
                'onboard_immediately' => '1',
            ])
            ->assertRedirect();

        $emailMember = Member::query()->where('email', 'portia.only@example.org')->firstOrFail();
        $emailDeliveries = NotificationDelivery::query()
            ->whereHas('log', static fn ($q) => $q->where('template_code', MemberOnboardingAccountService::TEMPLATE_CODE)->where('member_id', $emailMember->id))
            ->get();

        $this->assertCount(1, $emailDeliveries);
        $this->assertSame('email', $emailDeliveries->first()?->channel);
    }

    public function test_member_updates_across_all_onboarding_fields_require_admin_approval_before_taking_effect(): void
    {
        Http::fake([
            'https://sms-sandbox.example/*' => Http::response(['message_id' => 'SMS-UPD', 'status' => 'accepted'], 200),
        ]);

        $secretary = User::factory()->withConfirmedTwoFactor()->create();
        $secretary->assignRole(PycRole::GeneralSecretary->value);

        $superAdmin = User::factory()->withConfirmedTwoFactor()->create();
        $superAdmin->assignRole(PycRole::SuperAdministrator->value);

        $treasurer = User::factory()->withConfirmedTwoFactor()->create();
        $treasurer->assignRole(PycRole::Treasurer->value);

        // Onboard member
        $this->actingAs($secretary)
            ->post(route('membership.store'), [
                'first_name' => 'Senanu',
                'last_name' => 'Kwadzode',
                'phone' => '0505689607',
                'email' => 'senanu.orig@example.org',
                'onboard_immediately' => '1',
            ])
            ->assertRedirect();

        $member = Member::query()->where('email', 'senanu.orig@example.org')->with('account.user')->firstOrFail();
        $memberUser = $member->account->user;
        $memberUser->update(['must_change_password' => false]);

        $mediaGroup = MemberGroup::query()->where('name', 'Media & Communications')->firstOrFail();
        $choirGroup = MemberGroup::query()->where('name', 'Youth Choir & Liturgical Music')->firstOrFail();

        // Member submits comprehensive update across identity, sacraments, school, ministries, talents & contact
        $this->actingAs($memberUser)
            ->patch(route('member.profile.update'), [
                'first_name' => 'Justice',
                'middle_name' => 'Senanu',
                'last_name' => 'Kwadzode',
                'preferred_name' => 'Jay',
                'date_of_birth' => '2002-05-13',
                'gender' => 'male',
                'marital_status' => 'married',
                'phone' => '0241112233',
                'whatsapp_phone' => '0241112233',
                'email' => 'justice.updated@example.org',
                'address' => 'Fafraha Foster Home',
                'employment_status' => 'Employed',
                'institution_or_workplace' => 'UPSA / Glorious Arm',
                'occupation' => 'Chartered Accountant',
                'parish_tenure' => 'more than 10 years',
                'is_baptized' => '1',
                'is_first_communion' => '1',
                'is_confirmed' => '1',
                'skills_talents' => 'Photography, Videography, Accounting',
                'participation_frequency' => 'Very often',
                'preferred_activities' => 'Retreats, Capacity building',
                'preferred_channels' => 'WhatsApp, SMS',
                'in_whatsapp_group' => 'Yes',
                'leadership_feedback' => 'Keep up the transparency!',
                'group_ids' => [$mediaGroup->id, $choirGroup->id],
                'groups_submitted' => '1',
                'member_note' => 'Completed Confirmation and started full-time role.',
            ])
            ->assertRedirect(route('member.profile'));

        // Live Member & User records MUST remain unchanged before approval!
        $member->refresh();
        $this->assertSame('Senanu', $member->first_name);
        $this->assertSame('+233505689607', $member->phone);
        $this->assertNull($member->is_confirmed);
        $this->assertCount(0, $member->groups);

        $pendingReq = MemberProfileChangeRequest::query()
            ->where('member_id', $member->id)
            ->where('status', 'pending')
            ->firstOrFail();

        // Unauthorized role (Treasurer) cannot view or approve member profile change requests (403)
        $this->actingAs($treasurer)->get(route('membership.change-requests'))->assertForbidden();
        $this->actingAs($treasurer)->post(route('membership.change-requests.approve', $pendingReq))->assertForbidden();

        // Super Administrator (or General Secretary) reviews the diff queue and approves!
        $this->actingAs($superAdmin)
            ->get(route('membership.change-requests'))
            ->assertOk()
            ->assertSee('Chartered Accountant')
            ->assertSee('Completed Confirmation');

        $this->actingAs($superAdmin)
            ->post(route('membership.change-requests.approve', $pendingReq), [
                'notes' => 'Verified Confirmation certificate and employment details.',
            ])
            ->assertRedirect();

        // Now all onboarding fields, birth_month/day, ministries, and User login email/phone are effected!
        $member->refresh();
        $this->assertSame('Justice', $member->first_name);
        $this->assertSame('Senanu', $member->middle_name);
        $this->assertSame('Jay', $member->preferred_name);
        $this->assertSame('married', $member->marital_status);
        $this->assertSame('+233241112233', $member->phone);
        $this->assertSame('justice.updated@example.org', $member->email);
        $this->assertSame('Chartered Accountant', $member->occupation);
        $this->assertTrue((bool) $member->is_confirmed);
        $this->assertSame(5, $member->birth_month);
        $this->assertSame(13, $member->birth_day);
        $this->assertCount(2, $member->groups()->get());
        $this->assertSame('justice.updated@example.org', $memberUser->fresh()?->email);
        $this->assertSame('+233241112233', $memberUser->fresh()?->phone);
    }
}
