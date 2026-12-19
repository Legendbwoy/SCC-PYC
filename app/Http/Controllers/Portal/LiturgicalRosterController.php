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
    private const KNOLTA_DELEGATES_SETTING_KEY = 'roster.knolta_delegate_member_ids';

    public function __construct(
        private readonly NotificationOrchestrator $orchestrator,
        private readonly SystemSettingService $settingService,
    ) {}

    public function index(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();
        $isFullManager = $this->isFullRosterManager($user);
        $canConfigure = $this->canConfigureRoster($user);
        $knoltaSociety = $this->knoltaSociety();
        $knoltaDelegateIds = $this->knoltaDelegateMemberIds();
        $isKnoltaDelegate = $this->isKnoltaDelegate($user, $knoltaSociety, $knoltaDelegateIds);
        $isKnoltaOnly = ! $isFullManager && $isKnoltaDelegate;
        $canManage = $isFullManager || $isKnoltaDelegate;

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

        $allActiveMembers = ($isFullManager || $canConfigure)
            ? Member::query()->with('groups:id,name')->where('status', 'active')->orderBy('first_name')->orderBy('last_name')->get()
            : collect();

        if ($isKnoltaOnly && $knoltaSociety !== null) {
            $members = Member::query()
                ->with('groups:id,name')
                ->where('status', 'active')
                ->whereHas('groups', fn ($q) => $q->where('member_groups.id', $knoltaSociety->id))
                ->orderBy('first_name')
                ->orderBy('last_name')
                ->get();
        } else {
            $members = $isFullManager ? $allActiveMembers : collect();
        }

        $linkedMemberId = $user->memberAccount?->member_id;
        $myUpcomingDuties = $linkedMemberId !== null
            ? LiturgicalDuty::query()
                ->with(['society:id,name', 'event:id,title'])
                ->where('member_id', $linkedMemberId)
                ->where('service_date', '>=', now('Africa/Accra')->toDateString())
                ->orderBy('service_date')
                ->limit(6)
                ->get()
            : collect();

        return view('portal.roster.index', [
            'duties' => $query->paginate(24)->withQueryString(),
            'myUpcomingDuties' => $myUpcomingDuties,
            'members' => $members,
            'allActiveMembers' => $allActiveMembers,
            'societies' => MemberGroup::query()->where('is_active', true)->orderBy('name')->get(['id', 'name']),
            'upcomingEvents' => PycEvent::query()->where('status', 'published')->orderBy('starts_at')->limit(20)->get(['id', 'title', 'starts_at', 'venue']),
            'positionCatalog' => LiturgicalDuty::configuredPositionCatalog($this->settingService),
            'canManage' => $canManage,
            'isFullManager' => $isFullManager,
            'canConfigure' => $canConfigure,
            'isKnoltaOnly' => $isKnoltaOnly,
            'knoltaSociety' => $knoltaSociety,
            'knoltaDelegateIds' => $knoltaDelegateIds,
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
        abort_unless($this->canManageRoster($actor), 403);

        $validated = $this->validateDuty($request);
        if ($this->isKnoltaOnlyManager($actor)) {
            $knolta = $this->knoltaSociety();
            abort_if($knolta === null, 403, 'KNOLTA society is not configured.');
            $validated['society_id'] = (int) $knolta->id;

            if (! $this->memberBelongsToSociety((int) $validated['member_id'], (int) $knolta->id)) {
                return back()
                    ->withErrors(['member_id' => 'KNOLTA Roster Coordinators can only select members belonging to the KNOLTA society.'])
                    ->withInput();
            }
        }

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
        abort_unless($this->canManageRoster($actor), 403);

        $validated = $this->validateDuty($request);
        if ($this->isKnoltaOnlyManager($actor)) {
            $knolta = $this->knoltaSociety();
            abort_unless($knolta !== null && (int) $duty->society_id === (int) $knolta->id, 403);
            $validated['society_id'] = (int) $knolta->id;

            if (! $this->memberBelongsToSociety((int) $validated['member_id'], (int) $knolta->id)) {
                return back()
                    ->withErrors(['member_id' => 'KNOLTA Roster Coordinators can only select members belonging to the KNOLTA society.'])
                    ->withInput();
            }
        }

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
        abort_unless($this->canManageRoster($actor), 403);

        if ($this->isKnoltaOnlyManager($actor)) {
            $knolta = $this->knoltaSociety();
            abort_unless($knolta !== null && (int) $duty->society_id === (int) $knolta->id, 403);
        }

        if (! $this->dispatchDutyNotification($duty, $actor)) {
            return back()->withErrors(['duty' => 'Member record not found for this assignment.']);
        }

        return back()->with('status', "Sent In-App, SMS & Email reminder to {$duty->member?->fullName()} for {$duty->roleLabel()}.");
    }

    public function notifyAll(Request $request): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        abort_unless($this->canManageRoster($actor), 403);

        $pendingQuery = LiturgicalDuty::query()
            ->whereNull('notified_at')
            ->where('service_date', '>=', now('Africa/Accra')->toDateString());

        if ($this->isKnoltaOnlyManager($actor)) {
            $knolta = $this->knoltaSociety();
            abort_if($knolta === null, 403);
            $pendingQuery->where('society_id', $knolta->id);
        }

        $pending = $pendingQuery->get();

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
        abort_unless($this->canConfigureRoster($actor), 403);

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

    public function saveKnoltaDelegates(Request $request): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        abort_unless($this->canConfigureRoster($actor), 403);

        $validated = $request->validate([
            'member_ids' => ['nullable', 'array'],
            'member_ids.*' => ['integer', 'exists:members,id'],
        ]);

        $ids = array_values(array_unique(array_filter(
            array_map('intval', $validated['member_ids'] ?? []),
            static fn (int $id): bool => $id > 0
        )));

        $this->settingService->set(
            key: self::KNOLTA_DELEGATES_SETTING_KEY,
            value: json_encode($ids, JSON_THROW_ON_ERROR),
            group: 'roster',
            type: 'json',
            isPublic: false,
            actor: $actor,
        );

        return redirect()
            ->route('roster.index')
            ->with('status', 'Updated KNOLTA Roster Coordinator rights ('.count($ids).' member(s) assigned).');
    }

    public function destroy(Request $request, LiturgicalDuty $duty): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        abort_unless($this->canManageRoster($actor), 403);

        if ($this->isKnoltaOnlyManager($actor)) {
            $knolta = $this->knoltaSociety();
            abort_unless($knolta !== null && (int) $duty->society_id === (int) $knolta->id, 403);
        }

        $duty->delete();

        return back()->with('status', 'Removed duty assignment from roster.');
    }

    private function isFullRosterManager(User $user): bool
    {
        return $user->isExecutiveOfficer()
            || $user->canAccessEventsAdmin()
            || $user->can(PycPermission::NotificationsSend->value);
    }

    private function canConfigureRoster(User $user): bool
    {
        return $user->isExecutiveOfficer()
            || $user->canAccessEventsAdmin()
            || $user->can(PycPermission::SettingsManage->value);
    }

    private function knoltaSociety(): ?MemberGroup
    {
        return MemberGroup::query()
            ->where('is_active', true)
            ->whereRaw('LOWER(name) like ?', ['%knolta%'])
            ->first();
    }

    /**
     * @return list<int>
     */
    private function knoltaDelegateMemberIds(): array
    {
        $raw = $this->settingService->get(self::KNOLTA_DELEGATES_SETTING_KEY, []);
        if (is_string($raw)) {
            $decoded = json_decode($raw, true);
            $raw = is_array($decoded) ? $decoded : [];
        }

        if (! is_array($raw)) {
            return [];
        }

        return array_values(array_unique(array_filter(array_map('intval', $raw), static fn (int $id): bool => $id > 0)));
    }

    /**
     * @param  list<int>|null  $delegateIds
     */
    private function isKnoltaDelegate(User $user, ?MemberGroup $knoltaSociety = null, ?array $delegateIds = null): bool
    {
        $knoltaSociety ??= $this->knoltaSociety();
        if ($knoltaSociety === null) {
            return false;
        }

        $memberId = $user->memberAccount?->member_id;
        if ($memberId === null) {
            return false;
        }

        $delegateIds ??= $this->knoltaDelegateMemberIds();

        return in_array((int) $memberId, $delegateIds, true);
    }

    private function canManageRoster(User $user): bool
    {
        return $this->isFullRosterManager($user) || $this->isKnoltaDelegate($user);
    }

    private function isKnoltaOnlyManager(User $user): bool
    {
        return ! $this->isFullRosterManager($user) && $this->isKnoltaDelegate($user);
    }

    private function memberBelongsToSociety(int $memberId, int $societyId): bool
    {
        return Member::query()
            ->whereKey($memberId)
            ->where('status', 'active')
            ->whereHas('groups', fn ($q) => $q->where('member_groups.id', $societyId))
            ->exists();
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
