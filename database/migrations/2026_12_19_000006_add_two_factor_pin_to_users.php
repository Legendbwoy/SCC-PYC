<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            if (! Schema::hasColumn('users', 'two_factor_pin_hash')) {
                $table->string('two_factor_pin_hash')->nullable()->after('two_factor_method');
            }
            if (! Schema::hasColumn('users', 'two_factor_pin_length')) {
                $table->unsignedTinyInteger('two_factor_pin_length')->nullable()->after('two_factor_pin_hash');
            }
        });
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $cols = array_values(array_filter([
                Schema::hasColumn('users', 'two_factor_pin_hash') ? 'two_factor_pin_hash' : null,
                Schema::hasColumn('users', 'two_factor_pin_length') ? 'two_factor_pin_length' : null,
            ]));
            if ($cols !== []) {
                $table->dropColumn($cols);
            }
        });
    }
};
