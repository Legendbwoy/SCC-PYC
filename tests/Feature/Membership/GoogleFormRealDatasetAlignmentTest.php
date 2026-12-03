<?php

declare(strict_types=1);

namespace Tests\Feature\Membership;

use App\Models\User;
use App\Modules\Membership\Models\Member;
use App\Modules\Membership\Services\MemberSyncService;
use App\Modules\Notifications\Models\NotificationCampaign;
use App\Modules\Notifications\Models\NotificationDelivery;
use App\Modules\Notifications\Models\NotificationLog;
use App\Support\Security\PycRole;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Queue;
use Tests\TestCase;

class GoogleFormRealDatasetAlignmentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_imports_all_40_st_cecilia_google_form_members_and_2_broadcasts_with_zero_failures(): void
    {
        $secretary = User::factory()->create(['status' => 'active']);
        $secretary->assignRole(PycRole::GeneralSecretary->value);

        $csvPath = database_path('seeders/data/scc_pyc_google_form_responses.csv');
        $this->assertFileExists($csvPath);

        /** @var MemberSyncService $syncService */
        $syncService = app(MemberSyncService::class);
        $result = $syncService->importCsvContent(
            csvContent: (string) file_get_contents($csvPath),
            actor: $secretary,
            approveLegacyYouthRecords: true,
            suppressNotifications: true,
        );

        $log = $result['sync_log'];
        $this->assertSame('completed', $log->status);
        $this->assertSame(40, $log->fetched_count);
        $this->assertSame(40, $log->imported_count);
        $this->assertSame(0, $log->failed_count);
        $this->assertSame(2, $result['campaigns_imported']);
        $this->assertSame(40, Member::query()->count());
        $this->assertSame(2, NotificationCampaign::query()->count());

        // 1. ALL-CAPS normalization & sacraments (Row 1: SCCPYC-26-001)
        $senanu = Member::query()->where('legacy_youth_id', 'SCCPYC-26-001')->firstOrFail();
        $this->assertSame('Kwadzode', $senanu->first_name);
        $this->assertSame('Justice', $senanu->middle_name);
        $this->assertSame('Senanu', $senanu->last_name);
        $this->assertSame('Senanu', $senanu->preferred_name);
        $this->assertSame('+233505689607', $senanu->phone);
        $this->assertTrue((bool) $senanu->is_baptized);
        $this->assertTrue((bool) $senanu->is_first_communion);
        $this->assertFalse((bool) $senanu->is_confirmed);
        $this->assertSame('active', $senanu->status);
        $this->assertNotNull($senanu->member_number);

        // 2. Multi-ministry assignment + birthday sent timestamps (Row 5: SCCPYC-26-005)
        $evonlah = Member::query()->where('legacy_youth_id', 'SCCPYC-26-005')->with('groups')->firstOrFail();
        $this->assertSame('Qhobhie', $evonlah->preferred_name);
        $this->assertCount(2, $evonlah->groups);
        $this->assertEqualsCanonicalizing(
            ['Media & Communications', 'Youth Choir & Liturgical Music'],
            $evonlah->groups->pluck('name')->all()
        );
        $this->assertSame('2026-10-15', $evonlah->last_birthday_email_sent_at?->toDateString());
        $this->assertSame('2026-10-15', $evonlah->last_birthday_sms_sent_at?->toDateString());

        // 3. 9-digit stripped leading zero Ghana phone normalization (Row 27: 208672337 -> +233208672337)
        $eyram = Member::query()->where('legacy_youth_id', 'SCCPYC-26-027')->with('groups')->firstOrFail();
        $this->assertSame('+233208672337', $eyram->phone);
        $this->assertSame('+233208672337', $eyram->whatsapp_phone);
        $this->assertSame(['KNOLTA — Knights & Ladies of the Altar'], $eyram->groups->pluck('name')->all());

        // 4. Implausible birth year "3/17/0090" & "2026-04-19" preserve birth_month and birth_day cleanly
        $vera = Member::query()->where('legacy_youth_id', 'SCCCYC-26-032')->firstOrFail();
        $this->assertNull($vera->date_of_birth);
        $this->assertSame(3, $vera->birth_month);
        $this->assertSame(17, $vera->birth_day);
        $this->assertSame('17 Mar', $vera->formattedBirthday());

        $samuelAdortsu = Member::query()->where('legacy_youth_id', 'SCCCYC-26-034')->firstOrFail();
        $this->assertNull($samuelAdortsu->date_of_birth);
        $this->assertSame(4, $samuelAdortsu->birth_month);
        $this->assertSame(19, $samuelAdortsu->birth_day);

        // 5. Idempotency: re-importing the same CSV skips all 40 and creates 0 duplicates
        $secondRun = $syncService->importCsvContent(
            csvContent: (string) file_get_contents($csvPath),
            actor: $secretary,
            approveLegacyYouthRecords: true,
            suppressNotifications: true,
        );
        $this->assertSame(0, $secondRun['sync_log']->imported_count);
        $this->assertSame(40, $secondRun['sync_log']->skipped_count);
        $this->assertSame(0, $secondRun['campaigns_imported']);
        $this->assertSame(40, Member::query()->count());
    }

    public function test_birthday_wishes_command_respects_sheet_sent_dates_and_dispatches_to_celebrants(): void
    {
        Queue::fake();

        $secretary = User::factory()->create(['status' => 'active']);
        $secretary->assignRole(PycRole::GeneralSecretary->value);

        /** @var MemberSyncService $syncService */
        $syncService = app(MemberSyncService::class);
        $syncService->importCsvContent(
            csvContent: (string) file_get_contents(database_path('seeders/data/scc_pyc_google_form_responses.csv')),
            actor: $secretary,
            approveLegacyYouthRecords: true,
            suppressNotifications: true,
        );

        // Oct 15, 2026: SCCPYC-26-005 already has BIRTHDAY SENT & BIRTHDAY SMS SENT = 2026-10-15 -> must skip!
        $this->artisan('pyc:send-birthday-wishes', ['--date' => '2026-10-15'])
            ->assertSuccessful();
        $this->assertSame(0, NotificationLog::query()->where('event_name', 'membership.birthday_wish')->count());

        // May 13, 2026: SCCPYC-26-001 (Senanu) & SCCPYC-26-018 (Anita Delight) celebrate birthdays -> 2 logs & 4 deliveries (2 SMS + 2 Email)!
        $this->artisan('pyc:send-birthday-wishes', ['--date' => '2026-05-13'])
            ->assertSuccessful();

        $this->assertSame(2, NotificationLog::query()->where('event_name', 'membership.birthday_wish')->count());
        $this->assertSame(4, NotificationDelivery::query()->whereHas('log', static fn ($q) => $q->where('event_name', 'membership.birthday_wish'))->count());

        $senanu = Member::query()->where('legacy_youth_id', 'SCCPYC-26-001')->firstOrFail();
        $this->assertSame('2026-05-13', $senanu->last_birthday_sms_sent_at?->toDateString());
        $this->assertSame('2026-05-13', $senanu->last_birthday_email_sent_at?->toDateString());

        // Running again on the same day skips both!
        $this->artisan('pyc:send-birthday-wishes', ['--date' => '2026-05-13'])
            ->assertSuccessful();
        $this->assertSame(2, NotificationLog::query()->where('event_name', 'membership.birthday_wish')->count());

        // Next year (May 13, 2027) dispatches fresh wishes!
        Carbon::setTestNow('2027-05-13 07:00:00');
        $this->artisan('pyc:send-birthday-wishes', ['--date' => '2027-05-13'])
            ->assertSuccessful();
        $this->assertSame(4, NotificationLog::query()->where('event_name', 'membership.birthday_wish')->count());
        $this->assertSame(8, NotificationDelivery::query()->whereHas('log', static fn ($q) => $q->where('event_name', 'membership.birthday_wish'))->count());
        Carbon::setTestNow();
    }

    public function test_secretary_can_upload_google_form_csv_via_portal_and_treasurer_is_forbidden(): void
    {
        $secretary = User::factory()->withConfirmedTwoFactor()->create(['status' => 'active']);
        $secretary->assignRole(PycRole::GeneralSecretary->value);

        $treasurer = User::factory()->withConfirmedTwoFactor()->create(['status' => 'active']);
        $treasurer->assignRole(PycRole::Treasurer->value);

        $csvBytes = (string) file_get_contents(database_path('seeders/data/scc_pyc_google_form_responses.csv'));
        $upload = UploadedFile::fake()->createWithContent('scc_responses.csv', $csvBytes);

        $this->actingAs($treasurer)
            ->post(route('membership.google-sync.import-csv'), [
                'csv_file' => $upload,
                'approve_with_youth_id' => '1',
            ])
            ->assertForbidden();

        $uploadForSecretary = UploadedFile::fake()->createWithContent('scc_responses.csv', $csvBytes);

        $this->actingAs($secretary)
            ->post(route('membership.google-sync.import-csv'), [
                'csv_file' => $uploadForSecretary,
                'approve_with_youth_id' => '1',
            ])
            ->assertRedirect(route('membership.google-sync'));

        $this->assertSame(40, Member::query()->count());

        // Verify detailed member profile view renders Google Form fields without lazy-loading errors
        $member = Member::query()->where('legacy_youth_id', 'SCCPYC-26-005')->firstOrFail();
        $this->actingAs($secretary)
            ->get(route('membership.show', $member))
            ->assertOk()
            ->assertSee('SCCPYC-26-005')
            ->assertSee('Qhobhie')
            ->assertSee('AYKON INFORMATION SYSTEMS')
            ->assertSee('Media &amp; Communications', false);
    }
}
