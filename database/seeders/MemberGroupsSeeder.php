<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Modules\Membership\Models\MemberGroup;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class MemberGroupsSeeder extends Seeder
{
    public function run(): void
    {
        $groups = [
            ['name' => 'Media & Communications', 'description' => 'Parish Youth Media, Photography, Videography & Design ministry'],
            ['name' => 'Youth Choir & Liturgical Music', 'description' => 'Parish Youth Choir and instrumentalists'],
            ['name' => 'Lectors & Lay Readers', 'description' => 'Liturgical Scripture readers and lectors ministry'],
            ['name' => 'Youth Ushers & Hospitality', 'description' => 'Hospitality and liturgical ushering ministry'],
            ['name' => 'KNOLTA — Knights & Ladies of the Altar', 'description' => 'Mass servers and Knights & Ladies of the Altar'],
            ['name' => 'Church Marshals', 'description' => 'Parish order, security, and marshals ministry'],
            ['name' => 'CPC — Parish Council / Committees', 'description' => 'Church Pastoral Council & youth representation'],
            ['name' => 'PYC Sports & Soccer Team', 'description' => 'Parish youth football and sports fellowship'],
            ['name' => 'Sunday School Teaching', 'description' => 'Children liturgy and catechism teaching support'],
            ['name' => 'CYO — Catholic Youth Organization', 'description' => 'Catholic Youth Organization parish unit'],
        ];

        foreach ($groups as $group) {
            MemberGroup::query()->firstOrCreate(
                ['slug' => Str::slug($group['name'])],
                [
                    'name' => $group['name'],
                    'description' => $group['description'],
                    'is_active' => true,
                ]
            );
        }
    }
}
