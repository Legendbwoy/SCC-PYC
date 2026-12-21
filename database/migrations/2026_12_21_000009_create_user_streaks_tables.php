<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('user_streaks', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->unsignedInteger('current_streak')->default(0);
            $table->unsignedInteger('longest_streak')->default(0);
            $table->date('last_activity_date')->nullable();
            $table->unsignedTinyInteger('streak_freezes_left')->default(1);
            $table->string('last_freeze_month', 7)->nullable();
            $table->unsignedInteger('total_streak_points')->default(0);
            $table->timestamps();
        });

        Schema::create('user_daily_checkins', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->date('activity_date')->index();
            $table->string('source', 32);
            $table->unsignedSmallInteger('points_awarded')->default(0);
            $table->timestamps();

            $table->unique(['user_id', 'activity_date', 'source'], 'user_daily_checkins_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('user_daily_checkins');
        Schema::dropIfExists('user_streaks');
    }
};
