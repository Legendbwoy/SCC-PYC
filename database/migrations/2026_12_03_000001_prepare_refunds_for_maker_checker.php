<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('refunds', function (Blueprint $table): void {
            $table->foreignId('approved_by')->nullable()->change();
            $table->timestamp('approved_at')->nullable()->change();
        });

        Schema::create('refund_allocations', function (Blueprint $table): void {
            $table->id();
            $table->foreignId('refund_id')->constrained('refunds')->restrictOnDelete();
            $table->foreignId('member_obligation_id')->constrained('member_obligations')->restrictOnDelete();
            $table->unsignedBigInteger('amount_pesewas');
            $table->timestamp('created_at')->useCurrent();
            $table->index(['refund_id', 'member_obligation_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('refund_allocations');
    }
};
