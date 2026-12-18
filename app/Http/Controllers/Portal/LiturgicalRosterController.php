<?php

declare(strict_types=1);

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Events\Models\LiturgicalDuty;
use App\Modules\Events\Models\PycEvent;
use App\Modules\Membership\Models\Member;
use App\Modules\Membership\Models\MemberGroup;
use App\Modules\Notifications\DTOs\DispatchNotificationData;
use App\Modules\Notifications\DTOs\NotificationRecipient;
use App\Modules\Notifications\Services\NotificationOrchestrator;
use App\Support\Security\PycPermission;
use App\Support\Shared\SystemSettingService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class LiturgicalRosterController extends Controller
{
    public function __construct(
        private readonly NotificationOrchestrator $orchestrator,
        private readonly SystemSettingService $settingService,
    ) {}

    public function index(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();
        $canManage = $user->canAccessEventsAdmin() || $user->can(PycPermission::NotificationsSend->value);

        $societyId = $request->integer('society_id');
        $serviceCategory = $request->string('service_category')->trim()->toString();

        $query = LiturgicalDuty::query()
            ->with(['member', 'society', 'event'])
            ->where('service_date', '>=', now('Africa/Accra')->subWeek()->toDateString())
            ->orderBy('service_date')
            ->orderBy('society_id')
            ->orderBy('duty_position');

        if ($societyId > 0) {
            $query->where('society_id', $societyId);
        }
        if ($serviceCategory !== '') {
            $query->where('service_category', $serviceCategory);
        }

        $members = $canManage
            ? Member::query()->with('groups:id,name')->where('status', 'active')->orderBy('first_name')->orderBy('last_name')->get()
            : collect();

        return view('portal.roster.index', [
            'duties' => $query->paginate(24)->withQueryString(),
            'members' => $members,
            'societies' => MemberGroup::query()->where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'upcomingEvents' => PycEvent::query()->where('status', 'published')->orderBy('starts_at')->limit(20)->get(['id', 'title', 'starts_at', 'venue']),
            'positionCatalog' => LiturgicalDuty::configuredPositionCatalog($this->settingService),
            'canManage' => $canManage,
            'filters' => [
                'society_id' => $societyId,
                'service_category' => $serviceCategory,
            ],
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        abort_unless($actor->canAccessEventsAdmin() || $actor->can(PycPermission::NotificationsSend->value), 403);

        $validated = $this->validateDuty($request);

        $duty = LiturgicalDuty::query()->create([
            ...$validated,
            'role_type' => $this->inferRoleType($validated['duty_position'] ?? ''),
            'assigned_by' => $actor->id,
        ]);

        return redirect()
            ->route('roster.index')
            ->with('status', "Assigned {$duty->roleLabel()} for {$duty->service_title}.");
    }

    public function update(Request $request, LiturgicalDuty $duty): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        abort_unless($actor->canAccessEventsAdmin() || $actor->can(PycPermission::NotificationsSend->value), 403);

        $validated = $this->validateDuty($request);

        $duty->update([
            ...$validated,
            'role_type' => $this->inferRoleType($validated['duty_position'] ?? ''),
        ]);

        return redirect()
            ->route('roster.index')
            ->with('status', "Updated {$duty->roleLabel()} assignment for {$duty->service_title}.");
    }

    public function notify(Request $request, LiturgicalDuty $duty): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        abort_unless($actor->canAccessEventsAdmin() || $actor->can(PycPermission::NotificationsSend->value), 403);

        if (! $this->dispatchDutyNotification($duty, $actor)) {
            return back()->withErrors(['duty' => 'Member record not found for this assignment.']);
        }

        return back()->with('status', "Sent In-App, SMS & Email reminder to {$duty->member?->fullName()} for {$duty->roleLabel()}.");
    }

    public function notifyAll(Request $request): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        abort_unless($actor->canAccessEventsAdmin() || $actor->can(PycPermission::NotificationsSend->value), 403);

        $pending = LiturgicalDuty::query()
            ->whereNull('notified_at')
            ->where('service_date', '>=', now('Africa/Accra')->toDateString())
            ->get();

        $sent = 0;
        foreach ($pending as $duty) {
            if ($this->dispatchDutyNotification($duty, $actor)) {
                $sent++;
            }
        }

        return back()->with('status', "Dispatched In-App, SMS & Email reminders for {$sent} pending duty assignment(s).");
    }

    public function savePositions(Request $request): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        abort_unless($actor->canAccessEventsAdmin() || $actor->can(PycPermission::SettingsManage->value), 403);

        $validated = $request->validate([
            'groups' => ['required', 'array', 'min:1', 'max:30'],
            'groups.*.name' => ['required', 'string', 'max:80'],
            'groups.*.positions_csv' => ['required', 'string', 'max:2000'],
        ]);

        $catalog = [];
        foreach ($validated['groups'] as $row) {
            $groupName = trim((string) $row['name']);
            $positions = array_values(array_unique(array_filter(array_map(
                static fn (string $item) => trim($item),
                preg_split('/[\r\n,]+/', (string) $row['positions_csv']) ?: []
            ))));

            if ($groupName !== '' && $positions !== []) {
                $catalog[$groupName] = $positions;
            }
        }

        if ($catalog === []) {
            return back()->withErrors(['groups' => 'Please provide at least one society group and one position.']);
        }

        $this->settingService->set(
            key: 'roster.position_catalog',
            value: json_encode($catalog, JSON_THROW_ON_ERROR),
            group: 'roster',
            type: 'json',
            isPublic: false,
            actor: $actor,
        );

        return redirect()
            ->route('roster.index')
            ->with('status', 'Saved configurable societal duties & positions catalog.');
    }

    public function destroy(Request $request, LiturgicalDuty $duty): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        abort_unless($actor->canAccessEventsAdmin() || $actor->can(PycPermission::NotificationsSend->value), 403);

        $duty->delete();

        return back()->with('status', 'Removed duty assignment from roster.');
    }

    /**
     * @return array<string, mixed>
     */
    private function validateDuty(Request $request): array
    {
        return $request->validate([
            'society_id' => ['nullable', 'exists:member_groups,id'],
            'event_id' => ['nullable', 'exists:events,id'],
            'service_date' => ['required', 'date'],
            'service_category' => ['required', 'in:sunday_mass,weekday_mass,special_event,feast_solemnity'],
            'service_title' => ['required', 'string', 'max:160'],
            'duty_position' => ['required', 'string', 'max:80'],
            'member_id' => ['required', 'exists:members,id'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);
    }

    private function inferRoleType(string $position): string
    {
        $lower = strtolower($position);

        return match (true) {
            str_contains($lower, 'first reading') => 'first_reading',
            str_contains($lower, 'second reading') => 'second_reading',
            str_contains($lower, 'psalm') || str_contains($lower, 'cantor') => 'psalm_cantor',
            str_contains($lower, 'choir') || str_contains($lower, 'organ') => 'choir',
            str_contains($lower, 'usher') || str_contains($lower, 'host') || str_contains($lower, 'offertory') => 'usher',
            default => 'knolta_server',
        };
    }

    private function dispatchDutyNotification(LiturgicalDuty $duty, User $actor): bool
    {
        $duty->loadMissing(['member.account', 'society', 'event']);
        $member = $duty->member;
        if ($member === null) {
            return false;
        }

        $societyPrefix = $duty->society ? "{$duty->society->name}: " : '';
        $venue = $duty->event?->venue ?: ($duty->notes ?: 'St. Cecilia Catholic Church');

        $this->orchestrator->dispatch(new DispatchNotificationData(
            idempotencyKey: "roster_duty:{$duty->id}:".now()->format('YmdH'),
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
                'venue' => $venue,
            ],
            channels: ['in_app', 'sms', 'email'],
            relatedType: 'liturgical_duty',
            relatedId: (int) $duty->id,
            initiatedByUserId: (int) $actor->id,
        ));

        $duty->update(['notified_at' => now()]);

        return true;
    }
}
