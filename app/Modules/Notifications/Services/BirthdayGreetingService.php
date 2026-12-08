<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Services;

use App\Modules\Membership\Enums\MemberStatus;
use App\Modules\Membership\Models\Member;
use App\Modules\Notifications\DTOs\DispatchNotificationData;
use App\Modules\Notifications\DTOs\NotificationRecipient;
use App\Modules\Notifications\Models\NotificationTemplate;
use Illuminate\Support\Carbon;

/**
 * Automated daily birthday SMS & Email occasion greetings aligned with the St. Cecilia PYC
 * Google Sheet's BIRTHDAY SENT & BIRTHDAY SMS SENT tracking columns.
 */
class BirthdayGreetingService
{
    public const TEMPLATE_CODE = 'birthday_wish';

    public function __construct(
        private readonly NotificationTemplateService $templateService,
        private readonly NotificationOrchestrator $orchestrator,
    ) {}

    /**
     * @return array{matched: int, sms_queued: int, email_queued: int, skipped: int}
     */
    public function sendForDate(?Carbon $date = null): array
    {
        $today = ($date ?? now('Africa/Accra'))->copy()->timezone('Africa/Accra');
        $year = (int) $today->year;
        $month = (int) $today->month;
        $day = (int) $today->day;

        $this->ensureBirthdayTemplatesExist();

        $celebrants = Member::query()
            ->with('account')
            ->where('status', MemberStatus::Active->value)
            ->where('birth_month', $month)
            ->where('birth_day', $day)
            ->get();

        $smsQueued = 0;
        $emailQueued = 0;
        $skipped = 0;

        foreach ($celebrants as $member) {
            $channels = [];

            $smsAlreadySentThisYear = $member->last_birthday_sms_sent_at !== null
                && (int) $member->last_birthday_sms_sent_at->year === $year;
            $emailAlreadySentThisYear = $member->last_birthday_email_sent_at !== null
                && (int) $member->last_birthday_email_sent_at->year === $year;

            if (! $smsAlreadySentThisYear && ! empty($member->phone)) {
                $channels[] = 'sms';
            }

            if (! $emailAlreadySentThisYear && ! empty($member->email)) {
                $channels[] = 'email';
            }

            if ($channels === []) {
                $skipped++;

                continue;
            }

            $log = $this->orchestrator->dispatch(new DispatchNotificationData(
                idempotencyKey: "birthday_wish:{$year}:member:{$member->id}",
                templateCode: self::TEMPLATE_CODE,
                recipient: new NotificationRecipient(
                    userId: $member->account?->user_id,
                    memberId: (int) $member->id,
                    name: $member->fullName(),
                    email: $member->email,
                    phone: $member->phone,
                ),
                variables: [
                    'preferred_name' => $member->displayName(),
                ],
                channels: $channels,
                eventName: 'membership.birthday_wish',
                relatedType: $member->getMorphClass(),
                relatedId: (int) $member->id,
                failSafely: true,
            ));

            if ($log !== null && $log->status !== 'suppressed') {
                $updates = [];
                if (in_array('sms', $channels, true)) {
                    $updates['last_birthday_sms_sent_at'] = $today->toDateString();
                    $smsQueued++;
                }
                if (in_array('email', $channels, true)) {
                    $updates['last_birthday_email_sent_at'] = $today->toDateString();
                    $emailQueued++;
                }
                if ($updates !== []) {
                    $member->update($updates);
                }
            } else {
                $skipped++;
            }
        }

        return [
            'matched' => $celebrants->count(),
            'sms_queued' => $smsQueued,
            'email_queued' => $emailQueued,
            'skipped' => $skipped,
        ];
    }

    public function ensureBirthdayTemplatesExist(): void
    {
        if (! NotificationTemplate::query()->where('code', self::TEMPLATE_CODE)->where('channel', 'sms')->exists()) {
            $this->templateService->saveTemplateVersion(
                code: self::TEMPLATE_CODE,
                name: 'Member Birthday Greeting',
                category: 'general',
                channel: 'sms',
                body: 'Happy Birthday, {{preferred_name}}! Wishing you God\'s abundant blessings, good health, and joy from St. Cecilia CYC, Fafraha. Catholic Youth — Action in Christ!',
                subject: null,
                requiredVariables: ['preferred_name'],
                isTransactional: false,
                isActive: true,
                changeNotes: 'Default St. Cecilia CYC birthday SMS wish',
            );
        }

        if (! NotificationTemplate::query()->where('code', self::TEMPLATE_CODE)->where('channel', 'email')->exists()) {
            $this->templateService->saveTemplateVersion(
                code: self::TEMPLATE_CODE,
                name: 'Member Birthday Greeting',
                category: 'general',
                channel: 'email',
                body: "Dear {{preferred_name}},\n\nHappy Birthday from the entire St. Cecilia Catholic Church Church Youth Council (Fafraha)!\n\nMay the Lord bless your new age with wisdom, grace, good health, and joy as you continue to grow in faith and service.\n\nCatholic Youth! Action in Christ!\nSt. Cecilia Church Youth Council",
                subject: 'Happy Birthday, {{preferred_name}}! — St. Cecilia PYC',
                requiredVariables: ['preferred_name'],
                isTransactional: false,
                isActive: true,
                changeNotes: 'Default St. Cecilia CYC birthday Email wish',
            );
        }
    }
}
