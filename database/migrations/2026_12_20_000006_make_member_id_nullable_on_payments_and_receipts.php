<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('payments')) {
            Schema::table('payments', function (Blueprint $table): void {
                $table->unsignedBigInteger('member_id')->nullable()->change();
                if (! Schema::hasColumn('payments', 'is_anonymous')) {
                    $table->boolean('is_anonymous')->default(false)->after('member_id');
                }
            });
        }

        if (Schema::hasTable('receipts')) {
            Schema::table('receipts', function (Blueprint $table): void {
                $table->unsignedBigInteger('member_id')->nullable()->change();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('payments') && Schema::hasColumn('payments', 'is_anonymous')) {
            Schema::table('payments', function (Blueprint $table): void {
                $table->dropColumn('is_anonymous');
            });
        }
    }
};
