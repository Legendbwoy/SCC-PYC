<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            if (! Schema::hasColumn('users', 'sms_two_factor_enabled')) {
                $table->boolean('sms_two_factor_enabled')->default(false)->after('two_factor_confirmed_at');
            }
            if (! Schema::hasColumn('users', 'two_factor_method')) {
                $table->string('two_factor_method', 20)->default('sms')->after('sms_two_factor_enabled');
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $cols = array_values(array_filter([
                Schema::hasColumn('users', 'sms_two_factor_enabled') ? 'sms_two_factor_enabled' : null,
                Schema::hasColumn('users', 'two_factor_method') ? 'two_factor_method' : null,
            ]));
            if ($cols !== []) {
                $table->dropColumn($cols);
            }
        });
    }
};
