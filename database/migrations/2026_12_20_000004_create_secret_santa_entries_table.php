<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('secret_santa_entries')) {
            Schema::create('secret_santa_entries', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
                $table->string('phone_normalized', 32)->unique();
                $table->string('phone_display', 40);
                $table->string('full_name', 120);
                $table->unsignedInteger('chosen_number')->unique();
                $table->foreignId('assigned_entry_id')
                    ->nullable()
                    ->constrained('secret_santa_entries')
                    ->nullOnDelete();
                $table->timestamp('drawn_at')->nullable();
                $table->timestamps();
                $table->index(['user_id']);
                $table->index(['assigned_entry_id']);
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('secret_santa_entries');
    }
};
