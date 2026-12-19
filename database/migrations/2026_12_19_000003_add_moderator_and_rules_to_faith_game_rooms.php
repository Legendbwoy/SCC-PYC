<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('faith_game_rooms', function (Blueprint $table): void {
            $table->string('game_mode', 20)->default('live')->after('status'); // live | turn_based
            $table->string('level', 20)->default('ALL')->after('category');
            $table->unsignedSmallInteger('seconds_per_question')->default(20)->after('game_mode');
            $table->unsignedTinyInteger('question_count')->default(8)->after('seconds_per_question');
            $table->unsignedTinyInteger('current_question_index')->default(0)->after('question_count');
            $table->string('current_turn_player_key', 64)->nullable()->after('current_question_index');
            $table->unsignedSmallInteger('round_number')->default(1)->after('current_turn_player_key');
        });

        Schema::table('faith_game_room_players', function (Blueprint $table): void {
            $table->boolean('is_moderator')->default(false)->after('invite_status');
        });
    }

    public function down(): void
    {
        Schema::table('faith_game_room_players', function (Blueprint $table): void {
            $table->dropColumn('is_moderator');
        });

        Schema::table('faith_game_rooms', function (Blueprint $table): void {
            $table->dropColumn([
                'game_mode',
                'level',
                'seconds_per_question',
                'question_count',
                'current_question_index',
                'current_turn_player_key',
                'round_number',
            ]);
        });
    }
};
