<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('events') && ! Schema::hasColumn('events', 'event_type')) {
            Schema::table('events', function (Blueprint $table): void {
                $table->string('event_type', 32)->default('activity')->after('title')->index();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('events') && Schema::hasColumn('events', 'event_type')) {
            Schema::table('events', function (Blueprint $table): void {
                $table->dropColumn('event_type');
            });
        }
    }
};
