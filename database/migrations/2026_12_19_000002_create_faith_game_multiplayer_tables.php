<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('faith_game_presences', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->unique()->constrained('users')->cascadeOnDelete();
            $table->string('player_name', 120);
            $table->string('society_name', 120)->nullable();
            $table->string('status', 20)->default('online'); // online | offline | in_game
            $table->timestamp('last_seen_at')->useCurrent()->index();
            $table->timestamps();
        });

        Schema::create('faith_game_rooms', function (Blueprint $table): void {
            $table->id();
            $table->string('code', 16)->unique();
            $table->string('title', 120);
            $table->string('category', 60)->default('ALL');
            $table->foreignId('host_user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('host_name', 120);
            $table->string('status', 20)->default('waiting')->index(); // waiting | active | finished
            $table->json('questions_json');
            $table->timestamp('started_at')->nullable();
            $table->timestamps();
        });

        Schema::create('faith_game_room_players', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('room_id')->constrained('faith_game_rooms')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('player_key', 64)->index();
            $table->string('player_name', 120);
            $table->string('society_name', 120)->nullable();
            $table->string('invite_status', 20)->default('joined'); // invited | joined
            $table->unsignedInteger('score')->default(0);
            $table->unsignedTinyInteger('current_question')->default(0);
            $table->unsignedTinyInteger('correct_count')->default(0);
            $table->boolean('is_finished')->default(false);
            $table->timestamp('last_active_at')->useCurrent();
            $table->timestamps();

            $table->unique(['room_id', 'player_key']);
        });

        Schema::create('faith_game_messages', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('room_id')->constrained('faith_game_rooms')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('sender_name', 120);
            $table->string('society_name', 120)->nullable();
            $table->string('body', 400);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('faith_game_messages');
        Schema::dropIfExists('faith_game_room_players');
        Schema::dropIfExists('faith_game_rooms');
        Schema::dropIfExists('faith_game_presences');
    }
};
