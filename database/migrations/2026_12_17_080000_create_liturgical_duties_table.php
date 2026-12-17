<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasTable('liturgical_duties')) {
            Schema::create('liturgical_duties', function (Blueprint $table): void {
                $table->id();
                $table->date('service_date')->index();
                $table->string('service_title', 160);
                $table->string('role_type', 48)->index();
                $table->foreignId('member_id')->constrained('members')->cascadeOnDelete();
                $table->string('notes', 255)->nullable();
                $table->timestamp('notified_at')->nullable();
                $table->foreignId('assigned_by')->constrained('users')->restrictOnDelete();
                $table->timestamps();
            });
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('liturgical_duties');
    }
};
