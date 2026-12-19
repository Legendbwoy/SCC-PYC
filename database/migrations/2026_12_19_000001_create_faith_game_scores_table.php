<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('faith_game_scores', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedBigInteger('member_id')->nullable()->index();
            $table->string('player_name', 120);
            $table->string('society_name', 120)->nullable()->index();
            $table->string('game_type', 40)->index();
            $table->unsignedInteger('score');
            $table->unsignedInteger('max_score')->default(100);
            $table->unsignedTinyInteger('accuracy')->default(0);
            $table->timestamp('played_at')->useCurrent()->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('faith_game_scores');
    }
};
