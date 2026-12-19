<?php

declare(strict_types=1);

namespace App\Http\Controllers\Portal;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Membership\Models\Member;
use App\Modules\Membership\Models\MemberGroup;
use App\Modules\Membership\Models\MemberGroupAssignment;
use App\Modules\Membership\Models\MemberProfileChangeRequest;
use App\Modules\Membership\Services\MemberApprovalService;
use App\Modules\Membership\Services\MemberInvitationService;
use App\Modules\Membership\Services\MemberOnboardingAccountService;
use App\Modules\Membership\Services\MemberProfileChangeService;
use App\Modules\Membership\Services\MemberRegistrationService;
use App\Modules\Membership\Services\MemberValidationService;
use App\Support\Audit\AuditLogger;
use App\Support\Media\MediaManagementService;
use App\Support\Security\PycPermission;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Gate;
use Symfony\Component\HttpFoundation\StreamedResponse;

class MembershipController extends Controller
{
    public function __construct(
        private readonly MemberValidationService $validationService,
        private readonly MemberRegistrationService $registrationService,
        private readonly MemberApprovalService $approvalService,
        private readonly MemberOnboardingAccountService $onboardingAccountService,
        private readonly MemberProfileChangeService $profileChangeService,
        private readonly MemberInvitationService $invitationService,
        private readonly AuditLogger $auditLogger,
    ) {}

    public function exportCsv(Request $request): StreamedResponse
    {
        Gate::authorize('viewAny', Member::class);

        $status = $request->string('status')->trim()->toString();
        $search = $request->string('q')->trim()->toString();
        $groupId = $request->integer('group_id');
        $duplicatesOnly = $request->boolean('duplicates_only');
        $gender = $request->string('gender')->trim()->toString();
        $maritalStatus = $request->string('marital_status')->trim()->toString();
        $employmentStatus = $request->string('employment_status')->trim()->toString();
        $accountStatus = $request->string('account_status')->trim()->toString();

        $query = Member::query()->with('groups')->latest('created_at');
        if ($status !== '') {
            $query->where('status', $status);
        }
        if ($groupId > 0) {
            $query->whereHas('groups', fn ($q) => $q->where('member_groups.id', $groupId));
        }
        if ($duplicatesOnly) {
            $query->where('is_duplicate_flagged', true);
        }
        if ($gender !== '') {
            $query->whereRaw('LOWER(gender) = ?', [strtolower($gender)]);
        }
        if ($maritalStatus !== '') {
            $query->whereRaw('LOWER(marital_status) = ?', [strtolower($maritalStatus)]);
        }
        if ($employmentStatus !== '') {
            $query->whereRaw('LOWER(employment_status) = ?', [strtolower($employmentStatus)]);
        }
        if ($accountStatus === 'has_account') {
            $query->whereHas('account.user');
        } elseif ($accountStatus === 'no_account') {
            $query->whereDoesntHave('account.user');
        } elseif ($accountStatus === 'temp_password') {
            $query->whereHas('account.user', fn ($q) => $q->where('must_change_password', true));
        }
        if ($search !== '') {
            $like = '%'.$search.'%';
            $query->where(function ($q) use ($like): void {
                $q->where('member_number', 'like', $like)
                    ->orWhere('legacy_youth_id', 'like', $like)
                    ->orWhere('first_name', 'like', $like)
                    ->orWhere('last_name', 'like', $like)
                    ->orWhere('email', 'like', $like)
                    ->orWhere('phone', 'like', $like);
            });
        }

        $filename = 'cyc-members-'.now('Africa/Accra')->format('Y-m-d').'.csv';

        return response()->streamDownload(function () use ($query): void {
            $out = fopen('php://output', 'w');
            if ($out === false) {
                return;
            }
            fputcsv($out, ['Member Number', 'Youth ID', 'Full Name', 'Phone', 'Email', 'Status', 'Ministries', 'Joined At']);
            $query->chunk(200, function ($members) use ($out): void {
                foreach ($members as $m) {
                    fputcsv($out, [
                        $m->member_number ?? 'PENDING',
                        $m->legacy_youth_id ?? '',
                        $m->fullName(),
                        $m->phone ?? '',
                        $m->email ?? '',
                        $m->status,
                        $m->groups->pluck('name')->implode(', '),
                        $m->joined_at?->format('Y-m-d') ?? '',
                    ]);
                }
            });
            fclose($out);
        }, $filename, ['Content-Type' => 'text/csv; charset=UTF-8']);
    }

    public function index(Request $request): View
    {
        Gate::authorize('viewAny', Member::class);

        $status = $request->string('status')->trim()->toString();
        $search = $request->string('q')->trim()->toString();
        $groupId = $request->integer('group_id');
        $duplicatesOnly = $request->boolean('duplicates_only');
        $gender = $request->string('gender')->trim()->toString();
        $maritalStatus = $request->string('marital_status')->trim()->toString();
        $employmentStatus = $request->string('employment_status')->trim()->toString();
        $accountStatus = $request->string('account_status')->trim()->toString();

        $query = Member::query()->with(['groups', 'account.user'])->latest('id');

        if ($status !== '') {
            $query->where('status', $status);
        }

        if ($duplicatesOnly) {
            $query->where('is_duplicate_flagged', true);
        }

        if ($groupId > 0) {
            $query->whereHas('groups', static fn ($q) => $q->where('member_groups.id', $groupId));
        }

        if ($gender !== '') {
            $query->whereRaw('LOWER(gender) = ?', [strtolower($gender)]);
        }

        if ($maritalStatus !== '') {
            $query->whereRaw('LOWER(marital_status) = ?', [strtolower($maritalStatus)]);
        }

        if ($employmentStatus !== '') {
            $query->whereRaw('LOWER(employment_status) = ?', [strtolower($employmentStatus)]);
        }

        if ($accountStatus === 'has_account') {
            $query->whereHas('account.user');
        } elseif ($accountStatus === 'no_account') {
            $query->whereDoesntHave('account.user');
        } elseif ($accountStatus === 'temp_password') {
            $query->whereHas('account.user', static fn ($q) => $q->where('must_change_password', true));
        }

        if ($search !== '') {
            $escaped = addcslashes($search, '%_\\');
            $query->where(static function ($q) use ($escaped): void {
                $q->where('member_number', 'like', "%{$escaped}%")
                    ->orWhere('legacy_youth_id', 'like', "%{$escaped}%")
                    ->orWhere('first_name', 'like', "%{$escaped}%")
                    ->orWhere('middle_name', 'like', "%{$escaped}%")
                    ->orWhere('last_name', 'like', "%{$escaped}%")
                    ->orWhere('preferred_name', 'like', "%{$escaped}%")
                    ->orWhere('phone', 'like', "%{$escaped}%")
                    ->orWhere('whatsapp_phone', 'like', "%{$escaped}%")
                    ->orWhere('email', 'like', "%{$escaped}%");
            });
        }

        $counts = Member::query()
            ->selectRaw('status, count(*) as total')
            ->groupBy('status')
            ->pluck('total', 'status')
            ->all();

        return view('portal.membership.index', [
            'members' => $query->paginate(20)->withQueryString(),
            'counts' => $counts,
            'duplicateCount' => Member::query()->where('is_duplicate_flagged', true)->where('status', 'pending')->count(),
            'groups' => MemberGroup::query()->where('is_active', true)->orderBy('name')->get(),
            'filters' => [
                'status' => $status,
                'q' => $search,
                'group_id' => $groupId,
                'duplicates_only' => $duplicatesOnly,
                'gender' => $gender,
                'marital_status' => $maritalStatus,
                'employment_status' => $employmentStatus,
                'account_status' => $accountStatus,
            ],
        ]);
    }

    public function show(Member $member): View
    {
        Gate::authorize('view', $member);

        $member->load([
            'submissions',
            'approvals.reviewer',
            'statusHistories.actor',
            'groups',
            'account.user',
            'invitations.inviter',
            'profileChangeRequests.reviewer',
        ]);

        $duplicateCandidates = ! empty($member->duplicate_candidate_ids)
            ? Member::query()->whereIn('id', (array) $member->duplicate_candidate_ids)->get()
            : collect();

        return view('portal.membership.show', [
            'member' => $member,
            'duplicateCandidates' => $duplicateCandidates,
            'availableGroups' => MemberGroup::query()->where('is_active', true)->orderBy('name')->get(),
            'fieldLabels' => MemberProfileChangeService::FIELD_LABELS,
            'groupNameMap' => MemberGroup::query()->pluck('name', 'id')->all(),
        ]);
    }

    public function store(Request $request): RedirectResponse
    {
        Gate::authorize('create', Member::class);

        /** @var User $actor */
        $actor = $request->user();
        $validated = $this->validationService->validate($request->all());
        $onboardImmediately = $request->boolean('onboard_immediately') && $actor->can(PycPermission::MembersApprove->value);

        $conflict = app(\App\Modules\Membership\Services\MemberDuplicateService::class)->findStrictConflict($validated);
        if ($conflict !== null) {
            $idLabel = $conflict->member_number ?: "#{$conflict->id}";

            return back()
                ->withInput()
                ->withErrors(['phone' => "Duplicate member blocked: {$conflict->fullName()} ({$idLabel}) already uses this phone, email, or Youth ID."]);
        }

        $member = $this->registrationService->createPending(
            validatedData: $validated,
            submission: null,
            actor: $actor,
            approveLegacyYouthRecord: false,
            suppressNotification: $onboardImmediately,
        );

        if ($onboardImmediately && ! $member->is_duplicate_flagged) {
            $member = $this->approvalService->approve(
                member: $member,
                reviewer: $actor,
                reason: 'Directly onboarded by officer with automatic portal account provisioning',
                sendInvitation: true,
            );

            return redirect()
                ->route('membership.show', $member)
                ->with('status', "Onboarded {$member->fullName()} ({$member->member_number}), created portal user account, and sent temporary login credentials via available SMS/Email.");
        }

        return redirect()
            ->route('membership.show', $member)
            ->with('status', "Pending membership application recorded for {$member->fullName()}.");
    }

    public function update(Request $request, Member $member): RedirectResponse
    {
        Gate::authorize('update', $member);

        /** @var User $actor */
        $actor = $request->user();
        $validated = $this->validationService->validate($request->all());
        unset($validated['group_name'], $validated['group_names'], $validated['submitted_date']);

        $preserveUnlessSubmitted = [
            'legacy_youth_id',
            'preferred_name',
            'whatsapp_phone',
            'date_of_birth',
            'birth_month',
            'birth_day',
            'gender',
            'marital_status',
            'employment_status',
            'institution_or_workplace',
            'occupation',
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
            'emergency_contact_name',
            'emergency_contact_phone',
        ];

        foreach ($preserveUnlessSubmitted as $field) {
            if (! $request->exists($field)) {
                unset($validated[$field]);
            }
        }
        if (! $request->exists('date_of_birth')) {
            unset($validated['birth_month'], $validated['birth_day']);
        }

        $old = $member->only(array_keys($validated));
        $member->update($validated);

        if ($request->filled('member_group_id')) {
            MemberGroupAssignment::query()->firstOrCreate(
                [
                    'member_id' => $member->id,
                    'member_group_id' => $request->integer('member_group_id'),
                    'ended_at' => null,
                ],
                [
                    'assigned_at' => now()->toDateString(),
                    'assigned_by' => $actor->id,
                ]
            );
        }

        $this->auditLogger->log(
            event: 'members.updated',
            category: 'membership',
            description: "Updated member profile for [{$member->fullName()}].",
            auditable: $member,
            oldValues: $old,
            newValues: $validated,
            actor: $actor,
        );

        return redirect()
            ->route('membership.show', $member)
            ->with('status', 'Member details updated.');
    }

    public function approve(Request $request, Member $member): RedirectResponse
    {
        Gate::authorize('approve', $member);

        /** @var User $reviewer */
        $reviewer = $request->user();
        $notes = $request->string('reason')->trim()->toString() ?: null;

        $approved = $this->approvalService->approve($member, $reviewer, $notes, true);

        return redirect()
            ->route('membership.show', $approved)
            ->with('status', "Approved {$approved->fullName()} ({$approved->member_number}), provisioned portal user account, and sent temporary login credentials via available SMS/Email.");
    }

    public function reject(Request $request, Member $member): RedirectResponse
    {
        Gate::authorize('approve', $member);

        /** @var User $reviewer */
        $reviewer = $request->user();
        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:500'],
        ]);

        $this->approvalService->reject($member, $reviewer, $validated['reason']);

        return redirect()
            ->route('membership.show', $member)
            ->with('status', 'Membership application marked as rejected.');
    }

    public function archive(Request $request, Member $member): RedirectResponse
    {
        Gate::authorize('archive', $member);

        /** @var User $actor */
        $actor = $request->user();
        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:255'],
        ]);

        $this->approvalService->archive($member, $actor, $validated['reason']);

        return redirect()
            ->route('membership.show', $member)
            ->with('status', 'Member archived and linked portal account suspended.');
    }

    public function invite(Request $request, Member $member): RedirectResponse
    {
        Gate::authorize('approve', $member);

        /** @var User $actor */
        $actor = $request->user();
        $this->invitationService->invite($member, $actor);

        return redirect()
            ->route('membership.show', $member)
            ->with('status', 'New single-use portal invitation sent.');
    }

    public function resendCredentials(Request $request, Member $member): RedirectResponse
    {
        Gate::authorize('approve', $member);

        /** @var User $actor */
        $actor = $request->user();
        $result = $this->onboardingAccountService->provisionForMember(
            member: $member,
            actor: $actor,
            sendCredentials: true,
            forceResetPassword: true,
        );

        $channelsLabel = $result['channels_dispatched'] !== []
            ? strtoupper(implode(' & ', $result['channels_dispatched']))
            : 'portal record';

        return redirect()
            ->route('membership.show', $member)
            ->with('status', "Generated fresh temporary password (mandatory change on login) and dispatched login details via {$channelsLabel}.");
    }

    public function updatePhoto(Request $request, Member $member, MediaManagementService $mediaService): RedirectResponse
    {
        Gate::authorize('update', $member);

        $request->validate([
            'photo' => ['required', 'image', 'mimes:jpg,jpeg,png,webp', 'max:5120'],
        ]);

        /** @var User $actor */
        $actor = $request->user();
        /** @var UploadedFile $file */
        $file = $request->file('photo');

        $mediaService->updateMemberPhoto($member, $file, $actor);

        return redirect()
            ->route('membership.show', $member)
            ->with('status', "Updated member portrait photo for {$member->fullName()}.");
    }

    public function changeRequests(Request $request): View
    {
        /** @var User $actor */
        $actor = $request->user();
        abort_unless($this->profileChangeService->canReview($actor), 403);

        return view('portal.membership.change-requests', [
            'pendingRequests' => MemberProfileChangeRequest::query()
                ->with(['member', 'submitter'])
                ->where('status', 'pending')
                ->latest('id')
                ->get(),
            'reviewedRequests' => MemberProfileChangeRequest::query()
                ->with(['member', 'reviewer'])
                ->where('status', '!=', 'pending')
                ->latest('id')
                ->limit(20)
                ->get(),
            'fieldLabels' => MemberProfileChangeService::FIELD_LABELS,
            'groupNameMap' => MemberGroup::query()->pluck('name', 'id')->all(),
        ]);
    }

    public function approveChangeRequest(Request $request, MemberProfileChangeRequest $changeRequest): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        abort_unless($this->profileChangeService->canReview($actor), 403);

        $notes = $request->string('notes')->trim()->toString() ?: null;
        $member = $this->profileChangeService->approve($changeRequest, $actor, $notes);

        return back()->with('status', "Approved and applied profile updates for {$member->fullName()} ({$member->member_number}).");
    }

    public function rejectChangeRequest(Request $request, MemberProfileChangeRequest $changeRequest): RedirectResponse
    {
        /** @var User $actor */
        $actor = $request->user();
        abort_unless($this->profileChangeService->canReview($actor), 403);

        $validated = $request->validate([
            'reason' => ['required', 'string', 'max:500'],
        ]);

        $this->profileChangeService->reject($changeRequest, $actor, $validated['reason']);

        return back()->with('status', 'Profile update request rejected; live member record left unchanged.');
    }
}
