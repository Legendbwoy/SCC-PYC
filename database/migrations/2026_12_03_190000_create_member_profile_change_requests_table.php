<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('member_profile_change_requests', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('member_id')->constrained('members')->cascadeOnDelete();
            $table->foreignId('submitted_by')->nullable()->constrained('users')->nullOnDelete();
            $table->json('current_snapshot');
            $table->json('proposed_payload');
            $table->json('changed_fields');
            $table->string('member_note', 500)->nullable();
            $table->string('status', 24)->default('pending')->index(); // pending | approved | rejected | cancelled
            $table->foreignId('reviewed_by')->nullable()->constrained('users')->nullOnDelete();
            $table->dateTime('reviewed_at')->nullable();
            $table->string('review_notes', 500)->nullable();
            $table->timestamps();

            $table->index(['member_id', 'status'], 'member_profile_changes_member_status_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('member_profile_change_requests');
    }
};
