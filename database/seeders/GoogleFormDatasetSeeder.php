<?php

declare(strict_types=1);

namespace Database\Seeders;

use App\Models\User;
use App\Modules\Integrations\Models\IntegrationConnection;
use App\Modules\Membership\Services\MemberSyncService;
use Illuminate\Database\Seeder;

/**
 * Seeds the real St. Cecilia Catholic Church (Fafraha) Google Form responses dataset
 * (40 registered youth members + 2 historical CYC occasion broadcasts) idempotently.
 */
class GoogleFormDatasetSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->isProduction()) {
            return;
        }

        $csvPath = database_path('seeders/data/scc_pyc_google_form_responses.csv');
        if (! is_file($csvPath)) {
            $this->command?->warn("Google Form CSV dataset not found at [{$csvPath}].");

            return;
        }

        $secretary = User::query()->where('email', 'secretary@stceciliapyc.org')->first()
            ?? User::query()->first();

        IntegrationConnection::query()->updateOrCreate(
            ['provider' => 'google_sheets'],
            [
                'name' => 'St. Cecilia PYC Google Form Spreadsheet',
                'spreadsheet_id' => (string) config('pyc.membership.google_sheets.spreadsheet_id', '1stbgkded9TQGHdLtLw2Qf7FB3QHCaSti0vRsCAvJtOU'),
                'sheet_range' => (string) config('pyc.membership.google_sheets.sheet_range', 'Form Responses 1!A1:AZ5000'),
                'status' => 'active',
                'last_synced_at' => now(),
                'updated_by' => $secretary?->id,
            ]
        );

        /** @var MemberSyncService $syncService */
        $syncService = app(MemberSyncService::class);
        $csvContent = (string) file_get_contents($csvPath);

        $syncService->importCsvContent(
            csvContent: $csvContent,
            actor: $secretary,
            approveLegacyYouthRecords: true,
            suppressNotifications: true,
        );
    }
}
