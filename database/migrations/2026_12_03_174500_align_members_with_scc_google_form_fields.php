<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Aligns the members table with the actual 28-column St. Cecilia Catholic Church (Fafraha)
     * PYC Google Form spreadsheet (1stbgkded9TQGHdLtLw2Qf7FB3QHCaSti0vRsCAvJtOU).
     */
    public function up(): void
    {
        Schema::table('members', function (Blueprint $table): void {
            $table->string('legacy_youth_id', 40)->nullable()->index()->after('member_number');
            $table->string('preferred_name', 100)->nullable()->after('last_name');
            $table->string('whatsapp_phone', 32)->nullable()->after('phone');
            $table->unsignedTinyInteger('birth_month')->nullable()->index()->after('date_of_birth');
            $table->unsignedTinyInteger('birth_day')->nullable()->index()->after('birth_month');
            $table->string('marital_status', 32)->nullable()->after('gender');
            $table->string('employment_status', 190)->nullable()->after('address');
            $table->string('institution_or_workplace', 190)->nullable()->after('employment_status');
            $table->string('occupation', 220)->nullable()->change();

            // Catholic parish life & sacraments
            $table->string('parish_tenure', 80)->nullable()->after('emergency_contact_phone');
            $table->boolean('is_baptized')->nullable()->after('parish_tenure');
            $table->boolean('is_first_communion')->nullable()->after('is_baptized');
            $table->boolean('is_confirmed')->nullable()->after('is_first_communion');

            // Ministries, talents, engagement & communication preferences
            $table->string('skills_talents', 500)->nullable()->after('is_confirmed');
            $table->string('service_interests', 255)->nullable()->after('skills_talents');
            $table->string('participation_frequency', 80)->nullable()->after('service_interests');
            $table->string('participation_barriers', 500)->nullable()->after('participation_frequency');
            $table->string('preferred_activities', 500)->nullable()->after('participation_barriers');
            $table->string('preferred_channels', 255)->nullable()->after('preferred_activities');
            $table->string('in_whatsapp_group', 32)->nullable()->after('preferred_channels');
            $table->text('leadership_feedback')->nullable()->after('in_whatsapp_group');

            // Occasion / Birthday messaging state aligned with sheet columns AA & AB
            $table->date('last_birthday_email_sent_at')->nullable()->after('leadership_feedback');
            $table->date('last_birthday_sms_sent_at')->nullable()->after('last_birthday_email_sent_at');

            $table->index(['birth_month', 'birth_day'], 'members_birthday_month_day_idx');
        });
    }

    public function down(): void
    {
        Schema::table('members', function (Blueprint $table): void {
            $table->dropIndex('members_birthday_month_day_idx');
            $table->dropColumn([
                'legacy_youth_id',
                'preferred_name',
                'whatsapp_phone',
                'birth_month',
                'birth_day',
                'marital_status',
                'employment_status',
                'institution_or_workplace',
                'parish_tenure',
                'is_baptized',
                'is_first_communion',
                'is_confirmed',
                'skills_talents',
                'service_interests',
                'participation_frequency',
                'participation_barriers',
                'preferred_activities',
                'preferred_channels',
                'in_whatsapp_group',
                'leadership_feedback',
                'last_birthday_email_sent_at',
                'last_birthday_sms_sent_at',
            ]);
        });
    }
};
