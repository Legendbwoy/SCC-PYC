<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('payments', function (Blueprint $table): void {
            if (! Schema::hasColumn('payments', 'payment_type')) {
                $table->string('payment_type', 20)->default('dues')->after('method')->index();
            }
            if (! Schema::hasColumn('payments', 'event_id')) {
                $table->foreignId('event_id')->nullable()->after('payment_type')->constrained('events')->nullOnDelete();
            }
        });
    }

    public function down(): void
    {
        Schema::table('payments', function (Blueprint $table): void {
            if (Schema::hasColumn('payments', 'event_id')) {
                $table->dropConstrainedForeignId('event_id');
            }
            if (Schema::hasColumn('payments', 'payment_type')) {
                $table->dropColumn('payment_type');
            }
        });
    }
};
