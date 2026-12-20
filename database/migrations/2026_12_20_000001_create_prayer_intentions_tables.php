<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('prayer_intentions')) {
            Schema::create('prayer_intentions', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('user_id')->nullable()->constrained()->nullOnDelete();
                $table->string('author_name', 120);
                $table->string('category', 60)->default('Spiritual Growth');
                $table->text('body');
                $table->boolean('is_anonymous')->default(false);
                $table->unsignedInteger('prayers_count')->default(0);
                $table->string('status', 20)->default('active');
                $table->timestamps();
                $table->index(['status', 'created_at']);
            });
        }

        if (! Schema::hasTable('prayer_intention_reactions')) {
            Schema::create('prayer_intention_reactions', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('intention_id')->constrained('prayer_intentions')->cascadeOnDelete();
                $table->foreignId('user_id')->constrained()->cascadeOnDelete();
                $table->timestamp('created_at')->nullable();
                $table->unique(['intention_id', 'user_id']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('prayer_intention_reactions');
        Schema::dropIfExists('prayer_intentions');
    }
};
