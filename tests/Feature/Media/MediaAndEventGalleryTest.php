<?php

declare(strict_types=1);

namespace Tests\Feature\Media;

use App\Models\User;
use App\Modules\Events\Models\PycEvent;
use App\Modules\Membership\Enums\MemberStatus;
use App\Modules\Membership\Models\Member;
use App\Support\Media\Models\ExecutiveProfile;
use App\Support\Media\Models\MediaAsset;
use App\Support\Security\PycRole;
use Database\Seeders\DatabaseSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class MediaAndEventGalleryTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed(DatabaseSeeder::class);
    }

    public function test_executive_can_upload_edit_feature_and_delete_event_gallery_photos(): void
    {
        Storage::fake('public');

        $secretary = User::factory()->withConfirmedTwoFactor()->create();
        $secretary->assignRole(PycRole::GeneralSecretary->value);

        $event = PycEvent::query()->create([
            'reference' => 'PYC-EVT-2026-0009',
            'title' => 'Lenten Youth Retreat',
            'venue' => 'St. Cecilia Parish Hall',
            'starts_at' => now()->addWeek(),
            'status' => 'published',
            'created_by' => $secretary->id,
        ]);

        $this->actingAs($secretary)
            ->post(route('admin.media.gallery.store'), [
                'event_id' => $event->id,
                'title' => 'Retreat Worship',
                'caption' => 'Youth praise and worship session',
                'is_public' => '1',
                'is_featured' => '1',
                'images' => [
                    UploadedFile::fake()->image('worship-1.jpg', 800, 600),
                    UploadedFile::fake()->image('worship-2.png', 800, 600),
                ],
            ])
            ->assertRedirect();

        $this->assertDatabaseCount('media_assets', 2);

        /** @var MediaAsset $firstAsset */
        $firstAsset = MediaAsset::query()->firstOrFail();
        Storage::disk('public')->assertExists($firstAsset->file_path);

        // Public homepage renders the featured gallery photo
        $this->get('/')
            ->assertOk()
            ->assertSee('Church &amp; Event Media Gallery', false)
            ->assertSee('Retreat Worship');

        // Event banner upload & removal
        $this->actingAs($secretary)
            ->post(route('events.banner.update', $event), [
                'banner_image' => UploadedFile::fake()->image('flyer.jpg', 900, 600),
            ])
            ->assertRedirect();

        $event->refresh();
        $this->assertNotNull($event->banner_image_path);
        Storage::disk('public')->assertExists($event->banner_image_path);

        // Delete gallery photo removes file and database row
        $pathToDelete = $firstAsset->file_path;
        $this->actingAs($secretary)
            ->delete(route('admin.media.gallery.destroy', $firstAsset))
            ->assertRedirect();

        $this->assertDatabaseMissing('media_assets', ['id' => $firstAsset->id]);
        Storage::disk('public')->assertMissing($pathToDelete);
    }

    public function test_super_admin_manages_branding_images_while_auditor_and_member_are_blocked(): void
    {
        Storage::fake('public');

        $admin = User::factory()->withConfirmedTwoFactor()->create();
        $admin->assignRole(PycRole::SuperAdministrator->value);

        $auditor = User::factory()->withConfirmedTwoFactor()->create();
        $auditor->assignRole(PycRole::Auditor->value);

        $memberUser = User::factory()->create();
        $memberUser->assignRole(PycRole::Member->value);

        // Super Admin uploads custom hero image
        $this->actingAs($admin)
            ->post(route('admin.media.branding.update', 'hero_image'), [
                'image' => UploadedFile::fake()->image('pyc-hero.jpg', 1200, 800),
            ])
            ->assertRedirect();

        $this->get('/')
            ->assertOk()
            ->assertSee('storage/branding/hero/', false);

        // Auditor is strictly scoped to financial/audit records and blocked from media library
        $this->actingAs($auditor)
            ->get(route('admin.media.index'))
            ->assertForbidden();

        $this->actingAs($auditor)
            ->post(route('admin.media.gallery.store'), [
                'images' => [UploadedFile::fake()->image('blocked.jpg')],
            ])
            ->assertForbidden();

        $this->actingAs($auditor)
            ->post(route('admin.media.branding.update', 'logo'), [
                'image' => UploadedFile::fake()->image('logo.png'),
            ])
            ->assertForbidden();

        // Member is forbidden from admin media library, but can upload own profile avatar
        $this->actingAs($memberUser)
            ->get(route('admin.media.index'))
            ->assertForbidden();

        $this->actingAs($memberUser)
            ->post(route('profile.avatar.update'), [
                'avatar' => UploadedFile::fake()->image('avatar.jpg', 300, 300),
            ])
            ->assertRedirect();

        $this->assertNotNull($memberUser->fresh()?->avatar_path);

        // Secretary can upload member portrait photo
        $secretary = User::factory()->withConfirmedTwoFactor()->create();
        $secretary->assignRole(PycRole::GeneralSecretary->value);
        $member = Member::query()->create([
            'member_number' => 'PYC-2026-0099',
            'first_name' => 'Kojo',
            'last_name' => 'Owusu',
            'phone' => '+233241112233',
            'status' => MemberStatus::Active->value,
        ]);

        $this->actingAs($secretary)
            ->post(route('membership.photo', $member), [
                'photo' => UploadedFile::fake()->image('portrait.jpg', 400, 400),
            ])
            ->assertRedirect();

        $this->assertNotNull($member->fresh()?->photo_path);
    }

    public function test_know_your_executives_crud_displays_on_landing_page_and_enforces_permissions(): void
    {
        Storage::fake('public');

        $admin = User::factory()->withConfirmedTwoFactor()->create();
        $admin->assignRole(PycRole::SuperAdministrator->value);

        $auditor = User::factory()->withConfirmedTwoFactor()->create();
        $auditor->assignRole(PycRole::Auditor->value);

        $memberUser = User::factory()->create();
        $memberUser->assignRole(PycRole::Member->value);

        // Create executive with portrait photo
        $this->actingAs($admin)
            ->post(route('admin.executives.store'), [
                'full_name' => 'Rev. Fr. Anthony Mensah',
                'position' => 'Parish Youth Chaplain',
                'tenure' => '2026 – 2028',
                'bio' => 'Spiritual director of St. Cecilia PYC.',
                'sort_order' => 1,
                'is_active' => '1',
                'photo' => UploadedFile::fake()->image('chaplain.jpg', 500, 500),
            ])
            ->assertRedirect(route('admin.executives.index'));

        /** @var ExecutiveProfile $exec */
        $exec = ExecutiveProfile::query()->firstOrFail();
        $this->assertNotNull($exec->photo_path);
        Storage::disk('public')->assertExists($exec->photo_path);

        // Public landing page displays KYE executive name, position, and photo
        $this->get('/')
            ->assertOk()
            ->assertSee('Know Your Executives')
            ->assertSee('Rev. Fr. Anthony Mensah')
            ->assertSee('Parish Youth Chaplain')
            ->assertSee($exec->photo_path, false);

        // Auditor and Member are strictly forbidden from KYE management
        $this->actingAs($auditor)->get(route('admin.executives.index'))->assertForbidden();
        $this->actingAs($auditor)->post(route('admin.executives.store'), [
            'full_name' => 'Blocked Officer',
            'position' => 'Vice President',
        ])->assertForbidden();
        $this->actingAs($memberUser)->get(route('admin.executives.index'))->assertForbidden();

        // Update executive to inactive hides from public landing page
        $this->actingAs($admin)
            ->patch(route('admin.executives.update', $exec), [
                'full_name' => 'Rev. Fr. Anthony Mensah',
                'position' => 'Senior Youth Chaplain',
                'tenure' => '2026 – 2028',
                'sort_order' => 1,
            ])
            ->assertRedirect(route('admin.executives.index'));

        $this->get('/')
            ->assertOk()
            ->assertDontSee('Senior Youth Chaplain');

        // Delete removes photo from disk and row from database
        $photoPath = $exec->photo_path;
        $this->actingAs($admin)
            ->delete(route('admin.executives.destroy', $exec))
            ->assertRedirect(route('admin.executives.index'));

        $this->assertDatabaseMissing('executive_profiles', ['id' => $exec->id]);
        Storage::disk('public')->assertMissing($photoPath);
    }

    public function test_admin_can_upload_multiple_hero_banner_slides_for_automatic_slider_and_remove_slides(): void
    {
        Storage::fake('public');

        $admin = User::factory()->withConfirmedTwoFactor()->create(['status' => 'active']);
        $admin->assignRole(PycRole::SuperAdministrator->value);

        $this->actingAs($admin)
            ->post(route('admin.media.branding.update', 'hero_image'), [
                'images' => [
                    UploadedFile::fake()->image('banner1.jpg', 1200, 700),
                    UploadedFile::fake()->image('banner2.jpg', 1200, 700),
                ],
            ])
            ->assertRedirect();

        $branding = app(\App\Support\Shared\SystemSettingService::class)->branding();
        $this->assertCount(2, $branding['hero_slides']);
        $this->assertCount(2, $branding['hero_slide_urls']);

        $this->get(route('home'))
            ->assertOk()
            ->assertSee('pycHeroSlider')
            ->assertSee('pycGoToHeroSlide(1)', false);

        // Remove first slide cleanly
        $this->actingAs($admin)
            ->delete(route('admin.media.branding.hero-slide.destroy', 0))
            ->assertRedirect();

        $brandingAfter = app(\App\Support\Shared\SystemSettingService::class)->branding();
        $this->assertCount(1, $brandingAfter['hero_slides']);
    }

    public function test_public_and_admin_gallery_support_single_and_bulk_zip_downloads_for_photos_and_videos(): void
    {
        Storage::fake('public');

        $admin = User::factory()->withConfirmedTwoFactor()->create(['status' => 'active']);
        $admin->assignRole(PycRole::SuperAdministrator->value);

        Storage::disk('public')->put('gallery/photo-one.jpg', 'fake-jpg-bytes');
        Storage::disk('public')->put('gallery/clip-one.mp4', 'fake-mp4-bytes');
        Storage::disk('public')->put('gallery/internal-only.jpg', 'secret-bytes');

        $publicPhoto = MediaAsset::query()->create([
            'collection' => 'parish_gallery',
            'title' => 'Youth Choir',
            'disk' => 'public',
            'file_path' => 'gallery/photo-one.jpg',
            'mime_type' => 'image/jpeg',
            'file_size' => 14,
            'is_public' => true,
            'uploaded_by' => $admin->id,
        ]);

        $publicVideo = MediaAsset::query()->create([
            'collection' => 'parish_gallery',
            'title' => 'Procession Clip',
            'disk' => 'public',
            'file_path' => 'gallery/clip-one.mp4',
            'mime_type' => 'video/mp4',
            'file_size' => 14,
            'is_public' => true,
            'uploaded_by' => $admin->id,
        ]);

        $privatePhoto = MediaAsset::query()->create([
            'collection' => 'parish_gallery',
            'title' => 'Internal Draft',
            'disk' => 'public',
            'file_path' => 'gallery/internal-only.jpg',
            'mime_type' => 'image/jpeg',
            'file_size' => 12,
            'is_public' => false,
            'uploaded_by' => $admin->id,
        ]);

        // Public single download works for public photo & video, blocks internal photo
        $this->get(route('gallery.download', $publicPhoto))
            ->assertOk()
            ->assertHeader('content-disposition', 'attachment; filename=youth-choir-'.$publicPhoto->id.'.jpg');

        $this->get(route('gallery.download', $publicVideo))
            ->assertOk()
            ->assertHeader('content-disposition', 'attachment; filename=procession-clip-'.$publicVideo->id.'.mp4');

        $this->get(route('gallery.download', $privatePhoto))->assertNotFound();

        // Public bulk ZIP download succeeds
        $bulkRes = $this->post(route('gallery.download-bulk'), [
            'asset_ids' => [$publicPhoto->id, $publicVideo->id],
        ])->assertOk();
        $this->assertStringContainsString('.zip', (string) $bulkRes->headers->get('content-disposition'));

        // Admin can download internal photo & bulk ZIP
        $this->actingAs($admin)
            ->get(route('admin.media.download', $privatePhoto))
            ->assertOk();

        $this->actingAs($admin)
            ->post(route('admin.media.download-bulk'), [
                'asset_ids' => [$publicPhoto->id, $privatePhoto->id],
            ])
            ->assertOk();
    }
}
