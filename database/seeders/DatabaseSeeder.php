<?php

declare(strict_types=1);

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            RolesAndPermissionsSeeder::class,
            SystemSettingsSeeder::class,
            NotificationTemplatesSeeder::class,
            MemberGroupsSeeder::class,
            ContributionsSeeder::class,
            AccountingSeeder::class,
        ]);

        if (! app()->runningUnitTests() && ! app()->isProduction()) {
            $this->call([
                DefaultUsersSeeder::class,
                GoogleFormDatasetSeeder::class,
            ]);
        }
    }
}
