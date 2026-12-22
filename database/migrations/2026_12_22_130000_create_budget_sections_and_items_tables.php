<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('budgets', function (Blueprint $table): void {
            $table->string('theme', 180)->nullable()->after('title');
        });

        Schema::create('budget_sections', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('budget_id')->constrained('budgets')->cascadeOnDelete();
            $table->string('title', 180);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::create('budget_items', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('budget_section_id')->constrained('budget_sections')->cascadeOnDelete();
            $table->string('item_name', 200);
            $table->string('quantity_label', 60)->nullable();
            $table->string('unit_price_label', 60)->nullable();
            $table->unsignedBigInteger('unit_price_pesewas')->nullable();
            $table->unsignedBigInteger('total_pesewas')->default(0);
            $table->unsignedInteger('sort_order')->default(0);
            $table->timestamps();
        });

        Schema::table('expenses', function (Blueprint $table): void {
            $table->foreignId('budget_section_id')->nullable()->after('budget_id')->constrained('budget_sections')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('expenses', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('budget_section_id');
        });

        Schema::dropIfExists('budget_items');
        Schema::dropIfExists('budget_sections');

        Schema::table('budgets', function (Blueprint $table): void {
            $table->dropColumn('theme');
        });
    }
};
