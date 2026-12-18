<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('liturgical_duties', function (Blueprint $table): void {
            $table->foreignId('society_id')->nullable()->after('id')->constrained('member_groups')->nullOnDelete();
            $table->foreignId('event_id')->nullable()->after('society_id')->constrained('events')->nullOnDelete();
            $table->string('service_category', 40)->default('sunday_mass')->after('service_date');
            $table->string('duty_position', 80)->nullable()->after('role_type');
        });
    }

    public function down(): void
    {
        Schema::table('liturgical_duties', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('event_id');
            $table->dropConstrainedForeignId('society_id');
            $table->dropColumn(['service_category', 'duty_position']);
        });
    }
};
