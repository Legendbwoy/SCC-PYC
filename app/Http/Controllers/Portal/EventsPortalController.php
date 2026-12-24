<?php

declare(strict_types=1);

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Events\Models\EventRegistration;
use App\Modules\Events\Models\PycEvent;
use App\Modules\Events\Services\EventService;
use App\Support\Media\MediaManagementService;
use App\Support\Security\PycPermission;
use App\Support\Shared\Money;
use App\Support\Shared\SystemSettingService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Symfony\Component\HttpFoundation\StreamedResponse;

class EventsPortalController extends Controller
{
    public function __construct(
        private readonly EventService $eventService,
        private readonly MediaManagementService $mediaService,
    ) {}

    public function index(Request $request): View|RedirectResponse
    {
        if (! $request->user()?->canAccessEventsAdmin()) {
            return redirect()->route('member.events');
        }

        return view('portal.events.index', [
            'events' => PycEvent::query()
                ->with('contributionCampaign')
                ->withCount([
                    'registrations as registered_count' => static fn ($q) => $q->whereIn('status', ['registered', 'attended']),
                    'registrations as attended_count' => static fn ($q) => $q->where('status', 'attended'),
                    'galleryPhotos as gallery_photos_count',
                ])
                ->orderByDesc('starts_at')
                ->paginate(15),
        ]);
    }

    public function show(Request $request, PycEvent $event): View
    {
        abort_unless($request->user()?->canAccessEventsAdmin(), 403);

        $event->load(['contributionCampaign', 'registrations.member', 'registrations.obligation', 'galleryPhotos.uploader']);

        return view('portal.events.show', [
            'event' => $event,
        ]);
    }

    public function exportAttendanceCsv(Request $request, PycEvent $event): StreamedResponse
    {
        abort_unless($request->user()?->canAccessEventsAdmin(), 403);

        $event->load(['registrations.member']);
        $filename = 'attendance-'.strtolower((string) $event->reference).'.csv';

        return response()->streamDownload(function () use ($event): void {
            $out = fopen('php://output', 'w');
            if ($out === false) {
                return;
            }
            fputcsv($out, ['Member Number', 'Full Name', 'Phone', 'Email', 'Pass Code', 'Status', 'Checked In At']);
            foreach ($event->registrations as $reg) {
                fputcsv($out, [
                    $reg->member?->member_number ?? '',
                    $reg->member?->fullName() ?? '',
                    $reg->member?->phone ?? '',
                    $reg->member?->email ?? '',
                    $reg->pass_code ?? '',
                    $reg->status,
                    $reg->checked_in_at?->timezone('Africa/Accra')->format('Y-m-d H:i:s') ?? '',
                ]);
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function store(Request $request): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        abort_unless($actor->canAccessEventsAdmin() && $actor->can(PycPermission::NotificationsSend->value), 403);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'event_type' => ['nullable', 'in:activity,celebration,liturgy,sacrament'],
            'description' => ['nullable', 'string', 'max:2000'],
            'venue' => ['required', 'string', 'max:180'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'capacity' => ['nullable', 'integer', 'min:1'],
            'contribution_ghs' => ['nullable', 'string', 'regex:/^\d+(?:\.\d{1,2})?$/'],
            'banner_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);

        $pesewas = ! empty($validated['contribution_ghs'])
            ? Money::fromMajorString($validated['contribution_ghs'], 'GHS')->pesewas
            : 0;

        $event = $this->eventService->createEvent($validated, $actor, $pesewas);

        if ($request->hasFile('banner_image')) {
            /** @var UploadedFile $bannerFile */
            $bannerFile = $request->file('banner_image');
            $this->mediaService->updateEventBanner($event, $bannerFile, $actor);
        }

        return redirect()
            ->route('events.show', $event)
            ->with('status', "Created event {$event->reference} ({$event->title}).");
    }

    public function update(Request $request, PycEvent $event): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        abort_unless($actor->canAccessEventsAdmin() && $actor->can(PycPermission::NotificationsSend->value), 403);

        $validated = $request->validate([
            'title' => ['required', 'string', 'max:180'],
            'event_type' => ['required', 'in:activity,celebration,liturgy,sacrament'],
            'description' => ['nullable', 'string', 'max:2000'],
            'venue' => ['required', 'string', 'max:180'],
            'starts_at' => ['required', 'date'],
            'ends_at' => ['nullable', 'date', 'after_or_equal:starts_at'],
            'capacity' => ['nullable', 'integer', 'min:1'],
            'status' => ['required', 'in:published,draft'],
            'banner_image' => ['nullable', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);

        $this->eventService->updateEvent($event, $validated, $actor);

        if ($request->hasFile('banner_image')) {
            /** @var UploadedFile $bannerFile */
            $bannerFile = $request->file('banner_image');
            $this->mediaService->updateEventBanner($event, $bannerFile, $actor);
        }

        return redirect()
            ->route('events.show', $event)
            ->with('status', "Updated event {$event->reference} ({$event->title}).");
    }

    public function updateBanner(Request $request, PycEvent $event): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        abort_unless($actor->canAccessEventsAdmin() || $actor->can(PycPermission::SettingsManage->value), 403);

        $request->validate([
            'banner_image' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);

        /** @var UploadedFile $file */
        $file = $request->file('banner_image');
        $this->mediaService->updateEventBanner($event, $file, $actor);

        return back()->with('status', "Updated cover flyer for {$event->title}.");
    }

    public function removeBanner(Request $request, PycEvent $event): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        abort_unless($actor->canAccessEventsAdmin() || $actor->can(PycPermission::SettingsManage->value), 403);

        $this->mediaService->removeEventBanner($event, $actor);

        return back()->with('status', "Removed custom cover flyer for {$event->title}.");
    }

    public function announce(Request $request, PycEvent $event): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        abort_unless($actor->can(PycPermission::NotificationsSendBulk->value) || $actor->can(PycPermission::NotificationsSend->value), 403);

        $sendSms = $request->boolean('send_sms');
        $count = $this->eventService->publishAndAnnounce($event, $actor, $sendSms);
        $channelLabel = $sendSms ? 'In-App, Email & SMS' : 'In-App & Email';

        return back()->with('status', "Published and announced event ({$channelLabel}) to {$count} consenting members.");
    }

    public function remind(Request $request, PycEvent $event): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        abort_unless($actor->can(PycPermission::NotificationsSend->value), 403);

        $count = $this->eventService->sendReminder($event, $actor);

        return back()->with('status', "Queued event reminder for {$count} registered participants.");
    }

    public function cancel(Request $request, PycEvent $event): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        abort_unless($actor->isExecutiveOfficer() && $actor->can(PycPermission::NotificationsSend->value), 403);

        $validated = $request->validate(['reason' => ['required', 'string', 'max:500']]);
        $this->eventService->cancelEvent($event, $validated['reason'], $actor);

        return back()->with('status', 'Event cancelled and registered participants notified.');
    }

    public function destroy(Request $request, PycEvent $event): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        abort_unless($actor->canAccessEventsAdmin() && $actor->can(PycPermission::NotificationsSend->value), 403);

        try {
            $this->eventService->deleteEvent($event, $actor);
        } catch (\InvalidArgumentException $e) {
            return back()->withErrors(['event' => $e->getMessage()]);
        }

        return redirect()->route('events.index')->with('status', 'Event deleted.');
    }

    public function markAttendance(Request $request, EventRegistration $registration): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        abort_unless($actor->can(PycPermission::MembersUpdate->value), 403);

        $this->eventService->markAttendance($registration, $request->boolean('attended', true), $actor);

        return back()->with('status', 'Participant attendance recorded.');
    }

    public function checkInByPass(Request $request, PycEvent $event): RedirectResponse|JsonResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        abort_unless($actor->can(PycPermission::MembersUpdate->value), 403);

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:100'],
        ]);

        $rawCode = strtoupper(trim($validated['code']));
        $event->load('registrations.member');

        $registration = $event->registrations->first(function (EventRegistration $reg) use ($rawCode): bool {
            if ($reg->status === 'cancelled') {
                return false;
            }

            if ($reg->verifyPassCode($rawCode)) {
                return true;
            }

            return strtoupper((string) ($reg->member?->member_number ?? '')) === $rawCode;
        });

        if (! $registration) {
            if (($windowError = $this->checkInWindowError($event)) !== null) {
                return $this->backOrJsonError($request, $windowError, 422);
            }

            $registration = $this->findOrCreateWalkInRegistration($event, $rawCode);
        }

        if (! $registration) {
            if ($request->expectsJson()) {
                return response()->json(['ok' => false, 'message' => 'No active registration or CYC member found for this pass or member number.'], 404);
            }

            return back()->withErrors(['code' => 'No active registration or CYC member found for this pass or member number.']);
        }

        if (($windowError = $this->checkInWindowError($event)) !== null) {
            if ($request->expectsJson()) {
                return response()->json(['ok' => false, 'message' => $windowError], 422);
            }

            return back()->withErrors(['code' => $windowError]);
        }

        $this->eventService->markAttendance($registration, true, $actor);
        $memberName = $registration->member?->fullName() ?? 'Participant';

        if ($request->expectsJson()) {
            return response()->json([
                'ok' => true,
                'message' => "Checked in {$memberName} ({$registration->passCode()}).",
                'member' => $memberName,
            ]);
        }

        return back()->with('status', "Checked in {$memberName} via QR/Pass.");
    }

    public function scanner(Request $request): View
    {
        /** @var User $actor */
        $actor = $request->user();
        abort_unless($actor->isExecutiveOfficer(), 403);

        $events = PycEvent::query()
            ->whereIn('status', ['published', 'completed', 'draft'])
            ->withCount([
                'registrations as registered_count' => static fn ($q) => $q->whereIn('status', ['registered', 'attended']),
                'registrations as attended_count' => static fn ($q) => $q->where('status', 'attended'),
            ])
            ->orderByDesc('starts_at')
            ->get();

        $selectedEventId = $request->integer('event_id') ?: null;
        $selectedEvent = $selectedEventId
            ? $events->firstWhere('id', $selectedEventId)
            : ($events->firstWhere('status', 'published') ?? $events->first());

        $recentCheckInsQuery = EventRegistration::query()
            ->with(['member', 'event', 'recorder'])
            ->where('status', 'attended')
            ->whereNotNull('attended_at')
            ->orderByDesc('attended_at');

        if ($selectedEvent && $request->filled('event_id')) {
            $recentCheckInsQuery->where('event_id', $selectedEvent->id);
        }

        return view('portal.events.scanner', [
            'events' => $events,
            'selectedEvent' => $selectedEvent,
            'recentCheckIns' => $recentCheckInsQuery->limit(25)->get(),
            'preEventCheckinMinutes' => $this->preEventCheckInMinutes(),
        ]);
    }

    public function scannerExport(Request $request): StreamedResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        abort_unless($actor->isExecutiveOfficer(), 403);

        $eventId = $request->integer('event_id') ?: null;

        $query = EventRegistration::query()
            ->with(['member', 'event', 'recorder'])
            ->where('status', 'attended')
            ->whereNotNull('attended_at')
            ->orderByDesc('attended_at');

        if ($eventId !== null) {
            $query->where('event_id', $eventId);
        }

        $rows = $query->get();
        $filename = 'event-checkins-'.now()->timezone('Africa/Accra')->format('Ymd-Hi').'.csv';

        return response()->streamDownload(function () use ($rows): void {
            $out = fopen('php://output', 'w');
            if ($out === false) {
                return;
            }
            fputcsv($out, ['Member Number', 'Attendee Name', 'Society', 'Event', 'Pass Code', 'Checked In At', 'Logged By']);
            foreach ($rows as $reg) {
                fputcsv($out, [
                    $reg->member?->member_number ?? '',
                    $reg->member?->fullName() ?? 'Participant',
                    $reg->member?->society ?? 'General',
                    $reg->event?->title ?? 'Event',
                    $reg->passCode(),
                    $reg->attended_at?->timezone('Africa/Accra')->format('Y-m-d H:i:s') ?? '',
                    $reg->recorder?->name ?? 'Officer',
                ]);
            }
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function scannerCheckIn(Request $request): RedirectResponse|JsonResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        abort_unless($actor->isExecutiveOfficer(), 403);

        $validated = $request->validate([
            'code' => ['required', 'string', 'max:120'],
            'event_id' => ['nullable', 'integer', 'exists:events,id'],
        ]);

        $rawCode = strtoupper(trim($validated['code']));
        $selectedEventId = isset($validated['event_id']) ? (int) $validated['event_id'] : null;

        $registration = null;

        if (preg_match('/^PASS-(\d+)-(\d+)-[A-Z0-9]+$/', $rawCode, $matches) === 1) {
            $passEventId = (int) $matches[1];
            $passRegId = (int) $matches[2];

            $candidate = EventRegistration::query()
                ->with(['member', 'event', 'recorder'])
                ->find($passRegId);

            if ($candidate && $candidate->event_id === $passEventId && $candidate->verifyPassCode($rawCode)) {
                if ($selectedEventId !== null && $candidate->event_id !== $selectedEventId) {
                    $eventTitle = $candidate->event?->title ?? 'another event';

                    return $this->scannerResponse($request, false, "Pass belongs to \"{$eventTitle}\", not the selected event.", 422);
                }

                $registration = $candidate;
            }
        }

        if (! $registration) {
            if ($selectedEventId === null) {
                $todayAccra = now('Africa/Accra');
                $autoEvent = PycEvent::query()
                    ->where('status', 'published')
                    ->whereDate('starts_at', $todayAccra->toDateString())
                    ->orderBy('starts_at')
                    ->first();

                if (! $autoEvent && PycEvent::query()->where('status', 'published')->count() === 1) {
                    $autoEvent = PycEvent::query()->where('status', 'published')->first();
                }

                if ($autoEvent) {
                    $selectedEventId = $autoEvent->id;
                } else {
                    return $this->scannerResponse($request, false, 'Select an event first when checking in by Member Number or non-standard code.', 422);
                }
            }

            $event = PycEvent::query()->with(['registrations.member', 'registrations.event', 'registrations.recorder'])->findOrFail($selectedEventId);

            $registration = $event->registrations->first(function (EventRegistration $reg) use ($rawCode): bool {
                if ($reg->status === 'cancelled') {
                    return false;
                }

                if ($reg->verifyPassCode($rawCode)) {
                    return true;
                }

                return strtoupper((string) ($reg->member?->member_number ?? '')) === $rawCode;
            });

            if (! $registration) {
                if (($windowError = $this->checkInWindowError($event)) !== null) {
                    return $this->scannerResponse($request, false, $windowError, 422);
                }

                $registration = $this->findOrCreateWalkInRegistration($event, $rawCode);
            }
        }

        if (! $registration) {
            return $this->scannerResponse($request, false, 'No active registration or CYC member found for this QR pass or member number.', 404);
        }

        if ($registration->status === 'cancelled') {
            return $this->scannerResponse($request, false, 'This event registration was cancelled.', 422);
        }

        $targetEvent = $registration->event;
        if ($targetEvent !== null && ($windowError = $this->checkInWindowError($targetEvent)) !== null) {
            return $this->scannerResponse($request, false, $windowError, 422);
        }

        $memberName = $registration->member?->fullName() ?? 'Participant';
        $memberNumber = $registration->member?->member_number ?? '—';
        $society = $registration->member?->society ?? 'General';
        $eventTitle = $registration->event?->title ?? 'Event';
        $passCode = $registration->passCode();

        if ($registration->status === 'attended' && $registration->attended_at !== null) {
            return $this->scannerResponse($request, true, "{$memberName} is already checked in.", 200, [
                'already_checked_in' => true,
                'member' => $memberName,
                'member_number' => $memberNumber,
                'society' => $society,
                'event_id' => $registration->event_id,
                'event_title' => $eventTitle,
                'pass_code' => $passCode,
                'attended_at' => $registration->attended_at->timezone('Africa/Accra')->format('d M Y, H:i'),
                'recorded_by' => $registration->recorder?->name ?? 'Officer',
            ]);
        }

        $this->eventService->markAttendance($registration, true, $actor);
        $registration->refresh();

        return $this->scannerResponse($request, true, "Checked in {$memberName} ({$passCode}).", 200, [
            'already_checked_in' => false,
            'member' => $memberName,
            'member_number' => $memberNumber,
            'society' => $society,
            'event_id' => $registration->event_id,
            'event_title' => $eventTitle,
            'pass_code' => $passCode,
            'attended_at' => $registration->attended_at?->timezone('Africa/Accra')->format('d M Y, H:i') ?? now()->timezone('Africa/Accra')->format('d M Y, H:i'),
            'recorded_by' => $actor->name,
        ]);
    }

    /**
     * @param array<string, mixed> $extra
     */
    private function scannerResponse(Request $request, bool $ok, string $message, int $status = 200, array $extra = []): RedirectResponse|JsonResponse
    {
        if ($request->expectsJson()) {
            return response()->json(array_merge([
                'ok' => $ok,
                'message' => $message,
            ], $extra), $status);
        }

        if (! $ok) {
            return back()->withErrors(['code' => $message]);
        }

        return back()->with('status', $message);
    }

    private function preEventCheckInMinutes(): int
    {
        $raw = app(SystemSettingService::class)->get('events.pre_event_checkin_minutes');

        return $raw !== null && is_numeric($raw) ? max(0, (int) $raw) : 60;
    }

    private function checkInWindowError(PycEvent $event): ?string
    {
        if (! $event->starts_at) {
            return null;
        }

        $minutesBefore = $this->preEventCheckInMinutes();
        $opensAt = $event->starts_at->copy()->subMinutes($minutesBefore);

        if (now()->lt($opensAt)) {
            $opensFormatted = $opensAt->timezone('Africa/Accra')->format('d M Y, H:i');

            return "Check-in is not open yet for \"{$event->title}\". Scanning opens {$minutesBefore} minute(s) before start ({$opensFormatted}).";
        }

        return null;
    }

    private function findOrCreateWalkInRegistration(PycEvent $event, string $rawCode): ?EventRegistration
    {
        $candidates = [$rawCode];
        if (str_starts_with($rawCode, 'CYC-')) {
            $candidates[] = 'PYC-'.substr($rawCode, 4);
        } elseif (str_starts_with($rawCode, 'PYC-')) {
            $candidates[] = 'CYC-'.substr($rawCode, 4);
        }

        $member = \App\Modules\Membership\Models\Member::query()
            ->whereIn('member_number', $candidates)
            ->where('status', 'active')
            ->first();

        if (! $member) {
            return null;
        }

        $registration = EventRegistration::query()->updateOrCreate(
            [
                'event_id' => $event->id,
                'member_id' => $member->id,
            ],
            [
                'status' => 'registered',
                'registered_at' => now(),
                'cancelled_at' => null,
                'cancellation_reason' => null,
            ]
        );

        return $registration->load(['member', 'event', 'recorder']);
    }

    private function backOrJsonError(Request $request, string $message, int $status = 422): RedirectResponse|JsonResponse
    {
        if ($request->expectsJson()) {
            return response()->json(['ok' => false, 'message' => $message], $status);
        }

        return back()->withErrors(['code' => $message]);
    }
}
