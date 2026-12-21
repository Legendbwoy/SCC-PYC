<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            if (! Schema::hasColumn('users', 'seen_rollout_version')) {
                $table->string('seen_rollout_version', 40)->nullable()->after('two_factor_pin_length');
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            if (Schema::hasColumn('users', 'seen_rollout_version')) {
                $table->dropColumn('seen_rollout_version');
            }
        });
    }
};
