<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\User;
use App\Modules\Events\Models\PycEvent;
use App\Modules\Membership\Enums\MemberStatus;
use App\Modules\Membership\Models\Member;
use App\Modules\Membership\Models\MemberAccount;
use App\Modules\Membership\Services\MemberNumberService;
use App\Support\Media\Models\ExecutiveProfile;
use App\Support\Security\PycRole;
use Illuminate\Database\Seeder;

/**
 * Seeds default officer and member accounts for local/staging environments using password: password123.
 * Never runs automatically in production.
 */
class DefaultUsersSeeder extends Seeder
{
    public const DEFAULT_PASSWORD = 'password123';

    public function run(): void
    {
        if (app()->isProduction()) {
            $this->command?->warn('Skipping DefaultUsersSeeder in production environment.');

            return;
        }

        $accounts = [
            [
                'name' => 'PYC Super Administrator',
                'email' => 'admin@stceciliapyc.org',
                'phone' => '+233240000001',
                'role' => PycRole::SuperAdministrator,
            ],
            [
                'name' => 'PYC President',
                'email' => 'president@stceciliapyc.org',
                'phone' => '+233240000002',
                'role' => PycRole::President,
            ],
            [
                'name' => 'PYC Treasurer',
                'email' => 'treasurer@stceciliapyc.org',
                'phone' => '+233240000003',
                'role' => PycRole::Treasurer,
            ],
            [
                'name' => 'PYC Financial Secretary',
                'email' => 'finsec@stceciliapyc.org',
                'phone' => '+233240000004',
                'role' => PycRole::FinancialSecretary,
            ],
            [
                'name' => 'PYC General Secretary',
                'email' => 'secretary@stceciliapyc.org',
                'phone' => '+233240000005',
                'role' => PycRole::GeneralSecretary,
            ],
            [
                'name' => 'PYC Organizer',
                'email' => 'organizer@stceciliapyc.org',
                'phone' => '+233240000008',
                'role' => PycRole::Organizer,
            ],
            [
                'name' => 'PYC Auditor',
                'email' => 'auditor@stceciliapyc.org',
                'phone' => '+233240000006',
                'role' => PycRole::Auditor,
            ],
            [
                'name' => 'Ama Mensah (PYC Member)',
                'email' => 'member@stceciliapyc.org',
                'phone' => '+233240000007',
                'role' => PycRole::Member,
            ],
        ];

        foreach ($accounts as $item) {
            $user = User::query()->where('email', $item['email'])->first();

            if ($user === null) {
                $user = new User([
                    'name' => $item['name'],
                    'email' => $item['email'],
                    'phone' => $item['phone'],
                    'password' => self::DEFAULT_PASSWORD,
                    'status' => 'active',
                    'must_change_password' => false,
                ]);
                $user->email_verified_at = now();
                $user->save();
            } else {
                $user->update([
                    'name' => $item['name'],
                    'phone' => $item['phone'],
                    'password' => self::DEFAULT_PASSWORD,
                    'status' => 'active',
                    'must_change_password' => false,
                ]);
            }

            $user->syncRoles([$item['role']->value]);

            if ($item['role'] === PycRole::Member) {
                $member = Member::query()->where('email', $item['email'])->first();

                if ($member === null) {
                    $member = Member::query()->create([
                        'member_number' => app(MemberNumberService::class)->generate(),
                        'first_name' => 'Ama',
                        'last_name' => 'Mensah',
                        'preferred_name' => 'Ama',
                        'phone' => $item['phone'],
                        'whatsapp_phone' => $item['phone'],
                        'email' => $item['email'],
                        'gender' => 'female',
                        'marital_status' => 'single',
                        'address' => 'Fafraha, Adenta',
                        'employment_status' => 'Tertiary student',
                        'institution_or_workplace' => 'University of Ghana',
                        'occupation' => 'BSc. Administration',
                        'parish_tenure' => 'more than 10 years',
                        'is_baptized' => true,
                        'is_first_communion' => true,
                        'is_confirmed' => true,
                        'joined_at' => now()->startOfYear()->toDateString(),
                        'approved_at' => now(),
                        'status' => MemberStatus::Active->value,
                    ]);
                }

                MemberAccount::query()->updateOrCreate(
                    ['member_id' => $member->id],
                    [
                        'user_id' => $user->id,
                        'status' => 'active',
                        'activated_at' => now(),
                    ]
                );
            }
        }

        $secretary = User::query()->where('email', 'secretary@stceciliapyc.org')->first();

        PycEvent::query()->firstOrCreate(
            ['reference' => 'PYC-EVT-'.now()->year.'-0001'],
            [
                'title' => 'Youth Retreat '.now()->year,
                'description' => 'Spiritual Renewal & Parish Youth Fellowship.',
                'venue' => 'St. Cecilia Parish Hall',
                'starts_at' => now()->addDays(14)->setTime(9, 0),
                'ends_at' => now()->addDays(14)->setTime(15, 0),
                'allow_registration' => true,
                'allow_cancellation' => true,
                'status' => 'published',
                'announced_at' => now(),
                'created_by' => $secretary?->id,
            ]
        );

        PycEvent::query()->firstOrCreate(
            ['reference' => 'PYC-EVT-'.now()->year.'-0002'],
            [
                'title' => 'Youth Bible Study & General Meeting',
                'description' => 'Monthly Scripture sharing and council updates after Sunday Mass.',
                'venue' => 'Parish Youth Center',
                'starts_at' => now()->addDays(28)->setTime(11, 30),
                'ends_at' => now()->addDays(28)->setTime(13, 30),
                'allow_registration' => true,
                'allow_cancellation' => true,
                'status' => 'published',
                'announced_at' => now(),
                'created_by' => $secretary?->id,
            ]
        );

        $tenure = now()->year.' – '.(now()->year + 2).' Executive Council';
        $defaultExecutives = [
            [
                'full_name' => 'Rev. Fr. Anthony Mensah',
                'position' => 'Parish Youth Chaplain',
                'bio' => 'Spiritual director guiding St. Cecilia youth in faith formation, liturgy, and Catholic leadership.',
                'sort_order' => 1,
            ],
            [
                'full_name' => 'Michael Osei',
                'position' => 'PYC President',
                'bio' => 'Presiding over council governance, parish youth ministries, and deanery representation.',
                'sort_order' => 2,
            ],
            [
                'full_name' => 'Grace Boateng',
                'position' => 'Vice President',
                'bio' => 'Coordinating youth societies, committees, and spiritual renewal initiatives.',
                'sort_order' => 3,
            ],
            [
                'full_name' => 'Sarah Mensah',
                'position' => 'General Secretary',
                'bio' => 'Managing official membership records, council correspondence, and parish communications.',
                'sort_order' => 4,
            ],
            [
                'full_name' => 'David Adjei',
                'position' => 'Treasurer',
                'bio' => 'Custodian of council funds, disbursements, and transparent financial stewardship.',
                'sort_order' => 5,
            ],
            [
                'full_name' => 'Kwame Asante',
                'position' => 'Financial Secretary',
                'bio' => 'Overseeing monthly youth dues, parish contribution campaigns, and official member receipts.',
                'sort_order' => 6,
            ],
        ];

        foreach ($defaultExecutives as $execItem) {
            ExecutiveProfile::query()->firstOrCreate(
                ['position' => $execItem['position']],
                [
                    'full_name' => $execItem['full_name'],
                    'tenure' => $tenure,
                    'bio' => $execItem['bio'],
                    'sort_order' => $execItem['sort_order'],
                    'is_active' => true,
                    'updated_by' => $secretary?->id,
                ]
            );
        }
    }
}
