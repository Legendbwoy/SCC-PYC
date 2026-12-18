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

    public function index(Request $request): View
    {
        abort_unless($request->user()?->canAccessEventsAdmin(), 403);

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

        $count = $this->eventService->publishAndAnnounce($event, $actor);

        return back()->with('status', "Published and announced event to {$count} consenting members.");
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
            if ($request->expectsJson()) {
                return response()->json(['ok' => false, 'message' => 'No active registration found for this pass or member number.'], 404);
            }

            return back()->withErrors(['code' => 'No active registration found for this pass or member number.']);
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
}
