<?php

declare(strict_types=1);

namespace App\Modules\Membership\Services;

use App\Models\User;
use App\Modules\Membership\Enums\MemberStatus;
use App\Modules\Membership\Models\Member;
use App\Modules\Membership\Models\MemberApproval;
use App\Modules\Membership\Models\MemberGroup;
use App\Modules\Membership\Models\MemberGroupAssignment;
use App\Modules\Membership\Models\MembershipStatusHistory;
use App\Modules\Membership\Models\MemberSubmission;
use App\Modules\Notifications\DTOs\DispatchNotificationData;
use App\Modules\Notifications\DTOs\NotificationRecipient;
use App\Modules\Notifications\Services\NotificationOrchestrator;
use App\Support\Audit\AuditLogger;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Creates pending (or pre-verified legacy sheet) membership records without auto-creating portal accounts
 * (Spec Section 5.2 & 5.4).
 */
class MemberRegistrationService
{
    public function __construct(
        private readonly MemberDuplicateService $duplicateService,
        private readonly MemberNumberService $memberNumberService,
        private readonly MemberOnboardingAccountService $onboardingAccountService,
        private readonly NotificationOrchestrator $notificationOrchestrator,
        private readonly AuditLogger $auditLogger,
    ) {}

    /**
     * @param  array<string, mixed>  $validatedData
     */
    public function createPending(
        array $validatedData,
        ?MemberSubmission $submission = null,
        ?User $actor = null,
        bool $approveLegacyYouthRecord = false,
        bool $suppressNotification = false,
    ): Member {
        $duplicates = $this->duplicateService->findMatches($validatedData);
        $duplicateIds = $duplicates->pluck('id')->map(static fn ($id): int => (int) $id)->values()->all();
        $isDuplicateFlagged = $duplicateIds !== [];

        $shouldAutoApprove = $approveLegacyYouthRecord
            && ! $isDuplicateFlagged
            && ! empty($validatedData['legacy_youth_id']);

        $member = DB::transaction(function () use ($validatedData, $submission, $actor, $isDuplicateFlagged, $duplicateIds, $shouldAutoApprove): Member {
            $joinedDate = ! empty($validatedData['submitted_date'])
                ? (string) $validatedData['submitted_date']
                : now()->toDateString();

            $joinedYear = (int) Carbon::parse($joinedDate)->year;
            $memberNumber = $shouldAutoApprove
                ? $this->memberNumberService->generate($joinedYear >= 2020 ? $joinedYear : null)
                : null;

            $initialStatus = $shouldAutoApprove
                ? MemberStatus::Active->value
                : MemberStatus::Pending->value;

            $member = Member::query()->create([
                'member_number' => $memberNumber,
                'legacy_youth_id' => $validatedData['legacy_youth_id'] ?? null,
                'first_name' => $validatedData['first_name'],
                'middle_name' => $validatedData['middle_name'] ?? null,
                'last_name' => $validatedData['last_name'],
                'preferred_name' => $validatedData['preferred_name'] ?? null,
                'phone' => $validatedData['phone'] ?? null,
                'whatsapp_phone' => $validatedData['whatsapp_phone'] ?? ($validatedData['phone'] ?? null),
                'email' => $validatedData['email'] ?? null,
                'date_of_birth' => $validatedData['date_of_birth'] ?? null,
                'birth_month' => $validatedData['birth_month'] ?? null,
                'birth_day' => $validatedData['birth_day'] ?? null,
                'gender' => $validatedData['gender'] ?? null,
                'marital_status' => $validatedData['marital_status'] ?? null,
                'address' => $validatedData['address'] ?? null,
                'employment_status' => $validatedData['employment_status'] ?? null,
                'institution_or_workplace' => $validatedData['institution_or_workplace'] ?? null,
                'occupation' => $validatedData['occupation'] ?? null,
                'parish_tenure' => $validatedData['parish_tenure'] ?? null,
                'is_baptized' => $validatedData['is_baptized'] ?? null,
                'is_first_communion' => $validatedData['is_first_communion'] ?? null,
                'is_confirmed' => $validatedData['is_confirmed'] ?? null,
                'skills_talents' => $validatedData['skills_talents'] ?? null,
                'service_interests' => $validatedData['service_interests'] ?? null,
                'participation_frequency' => $validatedData['participation_frequency'] ?? null,
                'participation_barriers' => $validatedData['participation_barriers'] ?? null,
                'preferred_activities' => $validatedData['preferred_activities'] ?? null,
                'preferred_channels' => $validatedData['preferred_channels'] ?? null,
                'in_whatsapp_group' => $validatedData['in_whatsapp_group'] ?? null,
                'leadership_feedback' => $validatedData['leadership_feedback'] ?? null,
                'last_birthday_email_sent_at' => $validatedData['last_birthday_email_sent_at'] ?? null,
                'last_birthday_sms_sent_at' => $validatedData['last_birthday_sms_sent_at'] ?? null,
                'emergency_contact_name' => $validatedData['emergency_contact_name'] ?? null,
                'emergency_contact_phone' => $validatedData['emergency_contact_phone'] ?? null,
                'joined_at' => $shouldAutoApprove ? $joinedDate : null,
                'approved_at' => $shouldAutoApprove ? now() : null,
                'status' => $initialStatus,
                'is_duplicate_flagged' => $isDuplicateFlagged,
                'duplicate_candidate_ids' => $isDuplicateFlagged ? $duplicateIds : null,
            ]);

            MembershipStatusHistory::query()->create([
                'member_id' => $member->id,
                'from_status' => null,
                'to_status' => $initialStatus,
                'reason' => $submission !== null
                    ? "Imported from {$submission->source} ({$submission->external_response_id})"
                    : 'Manual pending application created',
                'changed_by' => $actor?->id,
            ]);

            if ($shouldAutoApprove && $actor !== null) {
                MemberApproval::query()->create([
                    'member_id' => $member->id,
                    'reviewer_id' => $actor->id,
                    'decision' => 'approved',
                    'reason' => "Imported pre-assigned Google Sheet Youth ID [{$member->legacy_youth_id}]",
                ]);
            }

            /** @var list<string> $groupNames */
            $groupNames = ! empty($validatedData['group_names']) && is_array($validatedData['group_names'])
                ? $validatedData['group_names']
                : (! empty($validatedData['group_name']) ? [(string) $validatedData['group_name']] : []);

            foreach ($groupNames as $rawGroupName) {
                $groupName = trim((string) $rawGroupName);
                if ($groupName === '') {
                    continue;
                }

                $group = MemberGroup::query()->firstOrCreate(
                    ['slug' => Str::slug($groupName)],
                    ['name' => $groupName, 'is_active' => true]
                );

                MemberGroupAssignment::query()->firstOrCreate(
                    [
                        'member_id' => $member->id,
                        'member_group_id' => $group->id,
                        'ended_at' => null,
                    ],
                    [
                        'assigned_at' => $joinedDate,
                        'assigned_by' => $actor?->id,
                    ]
                );
            }

            if ($submission !== null) {
                $submission->update([
                    'member_id' => $member->id,
                    'normalized_payload' => $validatedData,
                    'sync_status' => $isDuplicateFlagged ? 'duplicate_flagged' : 'imported',
                    'duplicate_candidate_ids' => $isDuplicateFlagged ? $duplicateIds : null,
                    'processed_at' => now(),
                ]);
            }

            $this->auditLogger->log(
                event: $shouldAutoApprove ? 'members.legacy_imported' : 'members.pending_created',
                category: 'membership',
                description: ($shouldAutoApprove ? 'Imported approved legacy member' : 'Created pending membership application')." for [{$member->fullName()}].",
                auditable: $member,
                newValues: [
                    'status' => $member->status,
                    'member_number' => $member->member_number,
                    'legacy_youth_id' => $member->legacy_youth_id,
                    'is_duplicate_flagged' => $isDuplicateFlagged,
                ],
                actor: $actor,
            );

            return $member;
        });

        if ($shouldAutoApprove) {
            $this->onboardingAccountService->provisionForMember(
                member: $member,
                actor: $actor,
                sendCredentials: ! $suppressNotification,
            );
        } elseif (! $suppressNotification) {
            $this->notificationOrchestrator->dispatch(new DispatchNotificationData(
                idempotencyKey: "membership_received:member:{$member->id}",
                templateCode: 'membership_received',
                recipient: new NotificationRecipient(
                    memberId: (int) $member->id,
                    name: $member->fullName(),
                    email: $member->email,
                    phone: $member->phone,
                ),
                variables: [
                    'applicant_name' => $member->displayName(),
                ],
                channels: ['sms', 'email'],
                eventName: 'membership.application_received',
                relatedType: $member->getMorphClass(),
                relatedId: (int) $member->id,
                initiatedByUserId: $actor?->id,
                failSafely: true,
            ));
        }

        return $member->fresh(['account.user', 'groups']) ?? $member;
    }
}
