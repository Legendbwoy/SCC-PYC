<?php

declare(strict_types=1);

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Events\Models\LiturgicalDuty;
use App\Modules\Membership\Models\Member;
use App\Modules\Notifications\DTOs\DispatchNotificationData;
use App\Modules\Notifications\DTOs\NotificationRecipient;
use App\Modules\Notifications\Services\NotificationOrchestrator;
use App\Support\Security\PycPermission;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

class LiturgicalRosterController extends Controller
{
    public function __construct(
        private readonly NotificationOrchestrator $orchestrator,
    ) {}

    public function index(Request $request): View
    {
        /** @var User $user */
        $user = $request->user();
        $canManage = $user->canAccessEventsAdmin() || $user->can(PycPermission::NotificationsSend->value);

        $duties = LiturgicalDuty::query()
            ->with('member')
            ->where('service_date', '>=', now('Africa/Accra')->subWeek()->toDateString())
            ->orderBy('service_date')
            ->orderBy('role_type')
            ->paginate(24);

        $members = $canManage
            ? Member::query()->where('status', 'active')->orderBy('first_name')->orderBy('last_name')->get()
            : collect();

        return view('portal.roster.index', [
            'duties' => $duties,
            'members' => $members,
            'canManage' => $canManage,
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        abort_unless($actor->canAccessEventsAdmin() || $actor->can(PycPermission::NotificationsSend->value), 403);

        $validated = $request->validate([
            'service_date' => ['required', 'date'],
            'service_title' => ['required', 'string', 'max:160'],
            'role_type' => ['required', 'in:first_reading,second_reading,psalm_cantor,knolta_server,choir,usher'],
            'member_id' => ['required', 'exists:members,id'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        $duty = LiturgicalDuty::query()->create([
            ...$validated,
            'assigned_by' => $actor->id,
        ]);

        return redirect()
            ->route('roster.index')
            ->with('status', "Assigned {$duty->roleLabel()} for {$duty->service_title}.");
    }

    public function notify(Request $request, LiturgicalDuty $duty): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        abort_unless($actor->canAccessEventsAdmin() || $actor->can(PycPermission::NotificationsSend->value), 403);

        $duty->loadMissing('member.account');
        $member = $duty->member;
        if ($member === null) {
            return back()->withErrors(['duty' => 'Member record not found for this assignment.']);
        }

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
                'event_title' => "{$duty->roleLabel()} — {$duty->service_title}",
                'event_date' => $duty->service_date->format('D, M j, Y'),
                'venue' => $duty->notes ?: 'St. Cecilia Catholic Church',
            ],
            referenceType: 'liturgical_duty',
            referenceId: (int) $duty->id,
        ));

        $duty->update(['notified_at' => now()]);

        return back()->with('status', "Notified {$member->fullName()} about {$duty->roleLabel()}.");
    }

    public function update(Request $request, LiturgicalDuty $duty): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        abort_unless($actor->canAccessEventsAdmin() || $actor->can(PycPermission::NotificationsSend->value), 403);

        $validated = $request->validate([
            'service_date' => ['required', 'date'],
            'service_title' => ['required', 'string', 'max:160'],
            'role_type' => ['required', 'in:first_reading,second_reading,psalm_cantor,knolta_server,choir,usher'],
            'member_id' => ['required', 'exists:members,id'],
            'notes' => ['nullable', 'string', 'max:255'],
        ]);

        $duty->update($validated);

        return redirect()
            ->route('roster.index')
            ->with('status', "Updated {$duty->roleLabel()} assignment for {$duty->service_title}.");
    }

    public function destroy(Request $request, LiturgicalDuty $duty): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        abort_unless($actor->canAccessEventsAdmin() || $actor->can(PycPermission::NotificationsSend->value), 403);

        $duty->delete();

        return back()->with('status', 'Removed duty assignment from roster.');
    }
}
