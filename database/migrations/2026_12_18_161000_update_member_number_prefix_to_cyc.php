<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('members')) {
            DB::table('members')
                ->where('member_number', 'like', 'PYC-%')
                ->get(['id', 'member_number'])
                ->each(static function (object $row): void {
                    DB::table('members')
                        ->where('id', $row->id)
                        ->update([
                            'member_number' => preg_replace('/^PYC-/', 'CYC-', (string) $row->member_number),
                        ]);
                });
        }

        if (Schema::hasTable('notification_template_versions')) {
            DB::table('notification_template_versions')
                ->get(['id', 'subject', 'body'])
                ->each(static function (object $row): void {
                    $replace = static fn (?string $val): ?string => $val === null ? null : str_replace(
                        ['SCC-PYC', 'St. Cecilia PYC', 'Parish Youth Council', 'PYC Member Portal', 'supporting PYC', 'Upcoming PYC Event', 'Official PYC Payment Receipt'],
                        ['SCC-CYC', 'St. Cecilia CYC', 'Church Youth Council', 'CYC Member Portal', 'supporting CYC', 'Upcoming CYC Event', 'Official CYC Payment Receipt'],
                        $val
                    );

                    DB::table('notification_template_versions')
                        ->where('id', $row->id)
                        ->update([
                            'subject' => $replace($row->subject),
                            'body' => $replace($row->body) ?? $row->body,
                        ]);
                });
        }
    }

    public function down(): void
    {
        // Non-destructive data normalization
    }
};
