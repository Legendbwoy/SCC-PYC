<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('budgets', function (Blueprint $table): void {
            $table->id();
            $table->string('title', 160);
            $table->string('budget_type', 20)->default('non_event')->index();
            $table->foreignId('event_id')->nullable()->constrained('events')->nullOnDelete();
            $table->unsignedBigInteger('allocated_pesewas');
            $table->string('currency', 3)->default('GHS');
            $table->string('period_label', 80)->nullable();
            $table->string('status', 20)->default('active')->index();
            $table->text('notes')->nullable();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamps();
        });

        Schema::table('expenses', function (Blueprint $table): void {
            $table->foreignId('budget_id')
                ->nullable()
                ->after('expense_category_id')
                ->constrained('budgets')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('expenses', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('budget_id');
        });

        Schema::dropIfExists('budgets');
    }
};
