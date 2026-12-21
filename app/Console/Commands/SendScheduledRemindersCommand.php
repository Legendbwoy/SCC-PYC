<?php

declare(strict_types=1);

namespace App\Console\Commands;

use App\Modules\Contributions\Enums\ObligationStatus;
use App\Modules\Contributions\Models\MemberObligation;
use App\Modules\Events\Models\EventRegistration;
use App\Modules\Events\Models\LiturgicalDuty;
use App\Modules\Events\Models\PycEvent;
use App\Modules\Notifications\DTOs\DispatchNotificationData;
use App\Modules\Notifications\DTOs\NotificationRecipient;
use App\Modules\Notifications\Services\NotificationOrchestrator;
use App\Support\Shared\Money;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Schema;

class SendScheduledRemindersCommand extends Command
{
    protected $signature = 'pyc:send-reminders {--hours=48 : Lookahead hours for upcoming event reminders}';

    protected $description = 'Sends automated idempotent reminders for upcoming church events and outstanding monthly dues';

    public function handle(NotificationOrchestrator $orchestrator): int
    {
        $hours = max(1, min(168, (int) $this->option('hours')));
        $now = now('Africa/Accra');
        $eventCount = 0;
        $duesCount = 0;

        if (Schema::hasTable('events') && Schema::hasTable('event_registrations')) {
            $upcomingEvents = PycEvent::query()
                ->where('status', 'published')
                ->whereBetween('starts_at', [$now, $now->copy()->addHours($hours)])
                ->get();

            foreach ($upcomingEvents as $event) {
                $registrations = EventRegistration::query()
                    ->with('member.account')
                    ->where('event_id', $event->id)
                    ->where('status', 'registered')
                    ->get();

                $dateFormatted = $event->starts_at->timezone('Africa/Accra')->format('d M Y, H:i');

                foreach ($registrations as $reg) {
                    if ($reg->member === null) {
                        continue;
                    }

                    $orchestrator->dispatch(new DispatchNotificationData(
                        idempotencyKey: "event_reminder:auto:{$event->id}:reg:{$reg->id}:{$event->starts_at->format('Ymd')}",
                        templateCode: 'event_reminder',
                        recipient: new NotificationRecipient(
                            userId: $reg->member->account?->user_id,
                            memberId: (int) $reg->member->id,
                            name: $reg->member->fullName(),
                            email: $reg->member->email,
                            phone: $reg->member->phone,
                        ),
                        variables: [
                            'event_title' => $event->title,
                            'event_date' => $dateFormatted,
                            'venue' => $event->venue,
                        ],
                        channels: ['in_app', 'email'],
                        relatedType: 'event',
                        relatedId: (int) $event->id,
                    ));

                    $eventCount++;
                }
            }
        }

        if (Schema::hasTable('member_obligations')) {
            $periodKey = $now->format('Y-m');
            $unpaidByMember = MemberObligation::query()
                ->with('member.account')
                ->whereIn('status', [ObligationStatus::Unpaid->value, ObligationStatus::PartiallyPaid->value])
                ->whereDate('due_date', '<=', $now->toDateString())
                ->get()
                ->groupBy('member_id');

            foreach ($unpaidByMember as $memberId => $obligations) {
                $member = $obligations->first()?->member;
                if ($member === null) {
                    continue;
                }

                $outstandingPesewas = $obligations->sum(static fn (MemberObligation $ob): int => $ob->outstandingPesewas());
                if ($outstandingPesewas <= 0) {
                    continue;
                }

                $orchestrator->dispatch(new DispatchNotificationData(
                    idempotencyKey: "dues_reminder:auto:{$memberId}:{$periodKey}",
                    templateCode: 'dues_reminder',
                    recipient: new NotificationRecipient(
                        userId: $member->account?->user_id,
                        memberId: (int) $member->id,
                        name: $member->fullName(),
                        email: $member->email,
                        phone: $member->phone,
                    ),
                    variables: [
                        'period' => $periodKey,
                        'amount_due' => Money::fromPesewas((int) $outstandingPesewas, 'GHS')->format(),
                    ],
                    channels: ['in_app', 'email'],
                    relatedType: 'member',
                    relatedId: (int) $member->id,
                ));

                $duesCount++;
            }
        }

        $rosterCount = 0;
        if (Schema::hasTable('liturgical_duties')) {
            $upcomingDuties = LiturgicalDuty::query()
                ->with(['member.account', 'society', 'event'])
                ->whereNull('notified_at')
                ->whereBetween('service_date', [$now->toDateString(), $now->copy()->addHours($hours)->toDateString()])
                ->get();

            foreach ($upcomingDuties as $duty) {
                $member = $duty->member;
                if ($member === null) {
                    continue;
                }

                $societyPrefix = $duty->society ? "{$duty->society->name}: " : '';
                $orchestrator->dispatch(new DispatchNotificationData(
                    idempotencyKey: "roster_duty:auto:{$duty->id}:{$duty->service_date->format('Ymd')}",
                    templateCode: 'event_reminder',
                    recipient: new NotificationRecipient(
                        userId: $member->account?->user_id,
                        memberId: (int) $member->id,
                        name: $member->fullName(),
                        email: $member->email,
                        phone: $member->phone,
                    ),
                    variables: [
                        'event_title' => "{$societyPrefix}{$duty->roleLabel()} — {$duty->service_title}",
                        'event_date' => $duty->service_date->format('D, M j, Y'),
                        'venue' => $duty->event?->venue ?: ($duty->notes ?: 'St. Cecilia Catholic Church'),
                    ],
                    channels: ['in_app', 'email'],
                    relatedType: 'liturgical_duty',
                    relatedId: (int) $duty->id,
                ));

                $duty->update(['notified_at' => now()]);
                $rosterCount++;
            }
        }

        $this->info("Scheduled reminders queued: {$eventCount} event reminder(s), {$duesCount} dues reminder(s), {$rosterCount} roster duty reminder(s).");

        return self::SUCCESS;
    }
}
