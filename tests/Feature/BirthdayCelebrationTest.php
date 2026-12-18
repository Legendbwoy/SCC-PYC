<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Membership\Enums\MemberStatus;
use App\Modules\Membership\Models\Member;
use App\Support\Security\PycRole;
use Database\Seeders\RolesAndPermissionsSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class BirthdayCelebrationTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(RolesAndPermissionsSeeder::class);
    }

    public function test_landing_page_displays_birthday_modal_for_todays_celebrants_and_portal_shows_wish_banner(): void
    {
        $today = now('Africa/Accra');

        $celebrant = Member::create([
            'member_number' => 'PYC-2026-0701',
            'first_name' => 'Abena',
            'last_name' => 'Mensah',
            'birth_month' => $today->month,
            'birth_day' => $today->day,
            'status' => MemberStatus::Active->value,
        ]);

        $celebrantUser = User::factory()->create(['status' => 'active']);
        $celebrantUser->assignRole(PycRole::Member->value);
        $celebrant->account()->create([
            'user_id' => $celebrantUser->id,
            'status' => 'active',
            'activated_at' => now(),
        ]);

        $otherMember = Member::create([
            'member_number' => 'PYC-2026-0702',
            'first_name' => 'Kofi',
            'last_name' => 'Addo',
            'birth_month' => $today->copy()->addDay()->month,
            'birth_day' => $today->copy()->addDay()->day,
            'status' => MemberStatus::Active->value,
        ]);

        $otherUser = User::factory()->create(['status' => 'active']);
        $otherUser->assignRole(PycRole::Member->value);
        $otherMember->account()->create([
            'user_id' => $otherUser->id,
            'status' => 'active',
            'activated_at' => now(),
        ]);

        // Public landing page shows modal with today's celebrant, not tomorrow's
        $this->get(route('home'))
            ->assertOk()
            ->assertSee('pycBirthdayModal')
            ->assertSee('Abena Mensah')
            ->assertDontSee('Kofi Addo');

        // Celebrant sees their personalized portal wish banner
        $this->actingAs($celebrantUser)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertSee('pycPortalBirthdayBanner')
            ->assertSee('Happy Birthday, Abena!');

        // Non-celebrant does not see the portal wish banner
        $this->actingAs($otherUser)
            ->get(route('dashboard'))
            ->assertOk()
            ->assertDontSee('pycPortalBirthdayBanner');
    }
}
