<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        if (Schema::hasTable('users') && ! Schema::hasColumn('users', 'last_seen_at')) {
            Schema::table('users', function (Blueprint $table): void {
                $table->timestamp('last_seen_at')->nullable()->after('last_login_at');
                $table->index(['last_seen_at']);
            });
        }

        if (Schema::hasTable('direct_messages')) {
            Schema::table('direct_messages', function (Blueprint $table): void {
                if (! Schema::hasColumn('direct_messages', 'message_type')) {
                    $table->string('message_type', 20)->default('text')->after('sender_id');
                }
                if (! Schema::hasColumn('direct_messages', 'audio_path')) {
                    $table->string('audio_path', 255)->nullable()->after('body');
                }
                if (! Schema::hasColumn('direct_messages', 'audio_duration_seconds')) {
                    $table->unsignedSmallInteger('audio_duration_seconds')->nullable()->after('audio_path');
                }
                if (! Schema::hasColumn('direct_messages', 'attachment_path')) {
                    $table->string('attachment_path', 255)->nullable()->after('audio_duration_seconds');
                }
                if (! Schema::hasColumn('direct_messages', 'attachment_name')) {
                    $table->string('attachment_name', 180)->nullable()->after('attachment_path');
                }
                if (! Schema::hasColumn('direct_messages', 'reply_to_id')) {
                    $table->foreignId('reply_to_id')
                        ->nullable()
                        ->after('attachment_name')
                        ->constrained('direct_messages')
                        ->nullOnDelete();
                }
                if (! Schema::hasColumn('direct_messages', 'reactions')) {
                    $table->json('reactions')->nullable()->after('reply_to_id');
                }
                if (! Schema::hasColumn('direct_messages', 'deleted_at')) {
                    $table->timestamp('deleted_at')->nullable()->after('read_at');
                }
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasTable('direct_messages')) {
            Schema::table('direct_messages', function (Blueprint $table): void {
                if (Schema::hasColumn('direct_messages', 'reply_to_id')) {
                    $table->dropConstrainedForeignId('reply_to_id');
                }
                foreach ([
                    'message_type',
                    'audio_path',
                    'audio_duration_seconds',
                    'attachment_path',
                    'attachment_name',
                    'reactions',
                    'deleted_at',
                ] as $col) {
                    if (Schema::hasColumn('direct_messages', $col)) {
                        $table->dropColumn($col);
                    }
                }
            });
        }

        if (Schema::hasTable('users') && Schema::hasColumn('users', 'last_seen_at')) {
            Schema::table('users', function (Blueprint $table): void {
                $table->dropIndex(['last_seen_at']);
                $table->dropColumn('last_seen_at');
            });
        }
    }
};
