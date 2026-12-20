<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('secret_santa_entries')) {
            Schema::table('secret_santa_entries', function (Blueprint $table): void {
                if (! Schema::hasColumn('secret_santa_entries', 'qr_code')) {
                    $table->string('qr_code', 40)->nullable()->unique()->after('chosen_number');
                }
                if (! Schema::hasColumn('secret_santa_entries', 'gift_received_at')) {
                    $table->timestamp('gift_received_at')->nullable()->after('drawn_at');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('secret_santa_entries')) {
            Schema::table('secret_santa_entries', function (Blueprint $table): void {
                foreach (['qr_code', 'gift_received_at'] as $col) {
                    if (Schema::hasColumn('secret_santa_entries', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
    }
};
