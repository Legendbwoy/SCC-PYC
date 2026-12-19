<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('faith_game_messages')) {
            return;
        }

        Schema::table('faith_game_messages', function (Blueprint $table): void {
            if (! Schema::hasColumn('faith_game_messages', 'parent_id')) {
                $table->unsignedBigInteger('parent_id')->nullable()->after('room_id')->index();
            }
            if (! Schema::hasColumn('faith_game_messages', 'player_key')) {
                $table->string('player_key', 60)->nullable()->after('user_id');
            }
            if (! Schema::hasColumn('faith_game_messages', 'reactions_json')) {
                $table->json('reactions_json')->nullable()->after('body');
            }
            if (! Schema::hasColumn('faith_game_messages', 'is_pinned')) {
                $table->boolean('is_pinned')->default(false)->after('reactions_json');
            }
        });
    }

    public function down(): void
    {
        if (! Schema::hasTable('faith_game_messages')) {
            return;
        }

        Schema::table('faith_game_messages', function (Blueprint $table): void {
            $cols = array_values(array_filter([
                Schema::hasColumn('faith_game_messages', 'parent_id') ? 'parent_id' : null,
                Schema::hasColumn('faith_game_messages', 'player_key') ? 'player_key' : null,
                Schema::hasColumn('faith_game_messages', 'reactions_json') ? 'reactions_json' : null,
                Schema::hasColumn('faith_game_messages', 'is_pinned') ? 'is_pinned' : null,
            ]));
            if ($cols !== []) {
                $table->dropColumn($cols);
            }
        });
    }
};
