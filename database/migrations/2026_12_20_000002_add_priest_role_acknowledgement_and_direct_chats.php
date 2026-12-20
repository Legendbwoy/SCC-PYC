<?php

use App\Support\Security\PycPermission;
use App\Support\Security\PycRole;
use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('prayer_intentions')) {
            Schema::table('prayer_intentions', function (Blueprint $table): void {
                if (! Schema::hasColumn('prayer_intentions', 'visibility')) {
                    $table->string('visibility', 20)->default('public')->after('category');
                }
                if (! Schema::hasColumn('prayer_intentions', 'acknowledged_by_user_id')) {
                    $table->foreignId('acknowledged_by_user_id')
                        ->nullable()
                        ->after('status')
                        ->constrained('users')
                        ->nullOnDelete();
                }
                if (! Schema::hasColumn('prayer_intentions', 'acknowledged_by_name')) {
                    $table->string('acknowledged_by_name', 120)->nullable()->after('acknowledged_by_user_id');
                }
                if (! Schema::hasColumn('prayer_intentions', 'acknowledged_at')) {
                    $table->timestamp('acknowledged_at')->nullable()->after('acknowledged_by_name');
                }
                if (! Schema::hasColumn('prayer_intentions', 'priest_note')) {
                    $table->text('priest_note')->nullable()->after('acknowledged_at');
                }
            });
        }

        if (! Schema::hasTable('direct_conversations')) {
            Schema::create('direct_conversations', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('user_one_id')->constrained('users')->cascadeOnDelete();
                $table->foreignId('user_two_id')->constrained('users')->cascadeOnDelete();
                $table->timestamp('last_message_at')->nullable();
                $table->timestamps();
                $table->unique(['user_one_id', 'user_two_id']);
                $table->index(['last_message_at']);
            });
        }

        if (! Schema::hasTable('direct_messages')) {
            Schema::create('direct_messages', function (Blueprint $table): void {
                $table->id();
                $table->foreignId('conversation_id')->constrained('direct_conversations')->cascadeOnDelete();
                $table->foreignId('sender_id')->constrained('users')->cascadeOnDelete();
                $table->text('body');
                $table->timestamp('read_at')->nullable();
                $table->timestamps();
                $table->index(['conversation_id', 'id']);
                $table->index(['sender_id', 'created_at']);
            });
        }

        if (Schema::hasTable('roles') && Schema::hasTable('permissions')) {
            app(PermissionRegistrar::class)->forgetCachedPermissions();

            $ackPermission = Permission::findOrCreate(PycPermission::PrayerIntentionsAcknowledge->value, 'web');
            $dashPermission = Permission::findOrCreate(PycPermission::DashboardView->value, 'web');

            $priestRole = Role::findOrCreate(PycRole::Priest->value, 'web');
            $priestRole->syncPermissions([$dashPermission, $ackPermission]);

            app(PermissionRegistrar::class)->forgetCachedPermissions();
        }
    }

    public function down(): void
    {
        Schema::dropIfExists('direct_messages');
        Schema::dropIfExists('direct_conversations');

        if (Schema::hasTable('prayer_intentions')) {
            Schema::table('prayer_intentions', function (Blueprint $table): void {
                if (Schema::hasColumn('prayer_intentions', 'acknowledged_by_user_id')) {
                    $table->dropConstrainedForeignId('acknowledged_by_user_id');
                }
                foreach (['visibility', 'acknowledged_by_name', 'acknowledged_at', 'priest_note'] as $col) {
                    if (Schema::hasColumn('prayer_intentions', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }
    }
};
