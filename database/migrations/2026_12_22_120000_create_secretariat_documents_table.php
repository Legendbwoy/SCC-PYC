<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('secretariat_documents', function (Blueprint $table): void {
            $table->id();
            $table->string('reference', 40)->unique();
            $table->string('doc_type', 20)->default('minutes'); // minutes | letter
            $table->string('title', 200);
            $table->date('document_date')->nullable();
            $table->string('venue', 180)->nullable();
            $table->text('attendees_summary')->nullable();
            $table->string('recipient_label', 180)->nullable();
            $table->longText('body_html');
            $table->string('status', 20)->default('draft'); // draft | published
            $table->string('target_audience', 30)->default('all_members'); // all_members | executives | priests | society
            $table->foreignId('target_group_id')->nullable()->constrained('member_groups')->nullOnDelete();
            $table->timestamp('published_at')->nullable();
            $table->foreignId('published_by')->nullable()->constrained('users')->nullOnDelete();
            $table->foreignId('created_by')->constrained('users')->cascadeOnDelete();
            $table->foreignId('updated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->unsignedInteger('recipients_notified_count')->default(0);
            $table->timestamps();

            $table->index(['status', 'doc_type']);
            $table->index(['target_audience', 'target_group_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('secretariat_documents');
    }
};
