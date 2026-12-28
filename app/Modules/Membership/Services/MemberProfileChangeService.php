<?php

declare(strict_types=1);

namespace App\Modules\Membership\Services;

use App\Models\User;
use App\Modules\Membership\Enums\MemberStatus;
use App\Modules\Membership\Models\Member;
use App\Modules\Membership\Models\MemberAccount;
use App\Modules\Membership\Models\MemberGroup;
use App\Modules\Membership\Models\MemberGroupAssignment;
use App\Modules\Membership\Models\MemberProfileChangeRequest;
use App\Modules\Notifications\Services\RecipientResolver;
use App\Support\Audit\AuditLogger;
use App\Support\Membership\MemberFieldOptions;
use App\Support\Media\MediaManagementService;
use App\Support\Security\PycPermission;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use InvalidArgumentException;

/**
 * Coordinates staged member self-service updates across all onboarding fields so changes
 * are reviewed and only take effect on the live Member & User records after Admin / Secretary approval.
 */
class MemberProfileChangeService
{
    /**
     * Human-friendly labels for all updatable onboarding fields.
     *
     * @var array<string, string>
     */
    public const FIELD_LABELS = [
        'first_name' => 'First Name',
        'middle_name' => 'Middle Name',
        'last_name' => 'Last Name',
        'preferred_name' => 'Preferred Name',
        'date_of_birth' => 'Date of Birth',
        'gender' => 'Gender',
        'marital_status' => 'Marital Status',
        'phone' => 'Phone Number',
        'whatsapp_phone' => 'WhatsApp Number',
        'email' => 'Email Address',
        'address' => 'Residential Area / Address',
        'employment_status' => 'Current Status',
        'institution_or_workplace' => 'School / Institution / Workplace',
        'occupation' => 'Course / Programme / Occupation',
        'parish_tenure' => 'Church Membership Tenure',
        'is_baptized' => 'Baptized',
        'is_first_communion' => 'First Holy Communion',
        'is_confirmed' => 'Confirmed',
        'skills_talents' => 'Skills & Talents',
        'participation_frequency' => 'Participation Frequency',
        'participation_barriers' => 'Participation Challenges / Barriers',
        'preferred_activities' => 'Preferred PYC Activities',
        'preferred_channels' => 'Preferred Announcement Channels',
        'in_whatsapp_group' => 'In Official WhatsApp Group',
        'leadership_feedback' => 'Feedback to Leadership',
        'emergency_contact_name' => 'Emergency Contact Name',
        'emergency_contact_phone' => 'Emergency Contact Phone',
        'group_ids' => 'Church Ministries / Youth Societies',
        'proposed_photo_path' => 'Member Portrait Photo',
    ];

    /**
     * Critical fields that still require Admin / General Secretary approval before taking effect.
     *
     * @var list<string>
     */
    private const CRITICAL_APPROVAL_FIELDS = [
        'is_baptized',
        'is_first_communion',
        'is_confirmed',
        'group_ids',
    ];

    public function __construct(
        private readonly RecipientResolver $recipientResolver,
        private readonly MediaManagementService $mediaService,
        private readonly AuditLogger $auditLogger,
    ) {}

    public function canReview(User $user): bool
    {
        return $user->can(PycPermission::MembersApprove->value)
            || $user->can(PycPermission::UsersManage->value);
    }

    /**
     * Ensures any portal User (including accounts created directly in Users & Roles
     * without Google Forms) has a linked active Member record for profile viewing & editing.
     */
    public function ensureMemberForUser(User $user): Member
    {
        $existing = $user->memberAccount?->member;
        if ($existing !== null) {
            return $existing;
        }

        return DB::transaction(function () use ($user): Member {
            $linked = $user->memberAccount()->with('member')->first()?->member;
            if ($linked !== null) {
                return $linked;
            }

            $matched = null;
            if (! empty($user->email)) {
                $matched = Member::query()
                    ->whereRaw('LOWER(email) = ?', [strtolower(trim((string) $user->email))])
                    ->doesntHave('account')
                    ->first();
            }
            if ($matched === null && ! empty($user->phone)) {
                $normalized = $this->recipientResolver->normalizePhone((string) $user->phone);
                if ($normalized !== null) {
                    $matched = Member::query()
                        ->where('phone', $normalized)
                        ->doesntHave('account')
                        ->first();
                }
            }

            if ($matched === null) {
                $parts = preg_split('/\s+/', trim((string) $user->name)) ?: [];
                $firstName = $parts[0] ?? 'Member';
                $lastName = count($parts) > 1 ? implode(' ', array_slice($parts, 1)) : $firstName;
                $normalizedPhone = ! empty($user->phone) ? $this->recipientResolver->normalizePhone((string) $user->phone) : null;

                $matched = Member::query()->create([
                    'member_number' => app(MemberNumberService::class)->generate(),
                    'first_name' => $firstName,
                    'last_name' => $lastName,
                    'email' => $user->email ?: null,
                    'phone' => $normalizedPhone ?: ($user->phone ?: null),
                    'status' => MemberStatus::Active->value,
                    'joined_at' => now()->toDateString(),
                    'approved_at' => now(),
                ]);
            }

            MemberAccount::query()->create([
                'member_id' => $matched->id,
                'user_id' => $user->id,
                'status' => 'active',
                'activated_at' => now(),
            ]);

            return $matched;
        });
    }

    /**
     * Validates and applies personal profile updates immediately while staging only critical
     * updates (sacraments & church ministries) for Admin / General Secretary approval.
     *
     * @param  array<string, mixed>  $input
     * @return array{instant_fields: list<string>, critical_fields: list<string>, request: MemberProfileChangeRequest|null}
     */
    public function submitRequest(
        Member $member,
        array $input,
        ?UploadedFile $photo,
        User $actor,
    ): array {
        $member->loadMissing('groups');
        $currentSnapshot = $this->snapshotMember($member);

        foreach (['skills_talents', 'preferred_activities', 'preferred_channels'] as $multiField) {
            if (array_key_exists($multiField, $input)) {
                $input[$multiField] = is_array($input[$multiField])
                    ? implode(', ', MemberFieldOptions::parseMulti($input[$multiField]))
                    : trim((string) $input[$multiField]);
            }
        }

        $validated = Validator::make($input, [
            'first_name' => ['sometimes', 'required', 'string', 'max:100'],
            'middle_name' => ['nullable', 'string', 'max:100'],
            'last_name' => ['sometimes', 'required', 'string', 'max:100'],
            'preferred_name' => ['nullable', 'string', 'max:100'],
            'date_of_birth' => ['nullable', 'date'],
            'gender' => ['nullable', 'string', 'max:24'],
            'marital_status' => ['nullable', 'string', 'max:32'],
            'phone' => ['nullable', 'string', 'max:32'],
            'whatsapp_phone' => ['nullable', 'string', 'max:32'],
            'email' => ['nullable', 'email', 'max:190'],
            'address' => ['nullable', 'string', 'max:255'],
            'employment_status' => ['nullable', 'string', 'max:190'],
            'institution_or_workplace' => ['nullable', 'string', 'max:190'],
            'occupation' => ['nullable', 'string', 'max:220'],
            'parish_tenure' => ['nullable', 'string', 'max:80'],
            'is_baptized' => ['nullable', 'boolean'],
            'is_first_communion' => ['nullable', 'boolean'],
            'is_confirmed' => ['nullable', 'boolean'],
            'skills_talents' => ['nullable', 'string', 'max:500'],
            'participation_frequency' => ['nullable', 'string', 'max:80'],
            'participation_barriers' => ['nullable', 'string', 'max:500'],
            'preferred_activities' => ['nullable', 'string', 'max:500'],
            'preferred_channels' => ['nullable', 'string', 'max:255'],
            'in_whatsapp_group' => ['nullable', 'string', 'max:32'],
            'leadership_feedback' => ['nullable', 'string', 'max:2000'],
            'emergency_contact_name' => ['nullable', 'string', 'max:150'],
            'emergency_contact_phone' => ['nullable', 'string', 'max:32'],
            'group_ids' => ['nullable', 'array'],
            'group_ids.*' => ['integer', 'exists:member_groups,id'],
            'member_note' => ['nullable', 'string', 'max:500'],
        ])->after(function ($v) use ($input): void {
            if (! empty($input['phone']) && $this->recipientResolver->normalizePhone((string) $input['phone']) === null) {
                $v->errors()->add('phone', 'Please enter a valid Ghana or international phone number.');
            }
            if (! empty($input['whatsapp_phone']) && $this->recipientResolver->normalizePhone((string) $input['whatsapp_phone']) === null) {
                $v->errors()->add('whatsapp_phone', 'Please enter a valid WhatsApp phone number.');
            }
        })->validate();

        // Merge submitted keys over current snapshot so partial updates preserve unsubmitted fields
        $proposed = $currentSnapshot;

        $scalarKeys = [
            'first_name', 'middle_name', 'last_name', 'preferred_name',
            'date_of_birth', 'gender', 'marital_status',
            'address', 'employment_status', 'institution_or_workplace', 'occupation',
            'parish_tenure', 'skills_talents', 'participation_frequency',
            'participation_barriers', 'preferred_activities', 'preferred_channels',
            'in_whatsapp_group', 'leadership_feedback', 'emergency_contact_name',
        ];

        foreach ($scalarKeys as $key) {
            if (array_key_exists($key, $input)) {
                $val = isset($validated[$key]) ? trim((string) $validated[$key]) : '';
                $proposed[$key] = $val !== '' ? $val : null;
            }
        }

        if (array_key_exists('phone', $input)) {
            $proposed['phone'] = ! empty($validated['phone'])
                ? $this->recipientResolver->normalizePhone((string) $validated['phone'])
                : null;
        }

        if (array_key_exists('whatsapp_phone', $input)) {
            $proposed['whatsapp_phone'] = ! empty($validated['whatsapp_phone'])
                ? $this->recipientResolver->normalizePhone((string) $validated['whatsapp_phone'])
                : null;
        }

        if (array_key_exists('email', $input)) {
            $proposed['email'] = ! empty($validated['email'])
                ? $this->recipientResolver->normalizeEmail((string) $validated['email'])
                : null;
        }

        if (array_key_exists('emergency_contact_phone', $input)) {
            $proposed['emergency_contact_phone'] = ! empty($validated['emergency_contact_phone'])
                ? ($this->recipientResolver->normalizePhone((string) $validated['emergency_contact_phone']) ?? trim((string) $validated['emergency_contact_phone']))
                : null;
        }

        foreach (['is_baptized', 'is_first_communion', 'is_confirmed'] as $boolKey) {
            if (array_key_exists($boolKey, $input)) {
                $rawBool = $input[$boolKey];
                $proposed[$boolKey] = ($rawBool === null || $rawBool === '') ? null : (bool) $rawBool;
            }
        }

        if (array_key_exists('groups_submitted', $input) || array_key_exists('group_ids', $input)) {
            $ids = array_values(array_unique(array_map('intval', (array) ($validated['group_ids'] ?? []))));
            sort($ids);
            $proposed['group_ids'] = $ids;
        }

        $existingPending = MemberProfileChangeRequest::query()
            ->where('member_id', $member->id)
            ->where('status', 'pending')
            ->latest('id')
            ->first();

        $stagedPhotoPath = $existingPending?->proposed_payload['proposed_photo_path'] ?? null;
        if ($photo !== null) {
            $newStaged = $this->mediaService->storeStagedMemberPhoto($photo);
            if (is_string($stagedPhotoPath) && $stagedPhotoPath !== '') {
                $this->mediaService->deletePublicPath($stagedPhotoPath);
            }
            $stagedPhotoPath = $newStaged;
        }
        if (is_string($stagedPhotoPath) && $stagedPhotoPath !== '') {
            $proposed['proposed_photo_path'] = $stagedPhotoPath;
        }

        $changedFields = $this->computeChangedFields($currentSnapshot, $proposed);
        if ($changedFields === []) {
            throw new InvalidArgumentException('No changes were detected compared to your current official profile.');
        }

        $instantFields = array_values(array_diff($changedFields, self::CRITICAL_APPROVAL_FIELDS));
        $criticalFields = array_values(array_intersect($changedFields, self::CRITICAL_APPROVAL_FIELDS));

        if ($instantFields !== []) {
            $this->applyFieldsToMember($member, $proposed, $instantFields, $actor);
        }

        $requestModel = null;
        if ($criticalFields !== []) {
            $note = ! empty($validated['member_note']) ? trim((string) $validated['member_note']) : null;
            $criticalSnapshot = array_intersect_key($currentSnapshot, array_flip($criticalFields));
            $criticalProposed = array_intersect_key($proposed, array_flip($criticalFields));

            if ($existingPending !== null) {
                $existingPending->update([
                    'submitted_by' => $actor->id,
                    'current_snapshot' => array_merge((array) $existingPending->current_snapshot, $criticalSnapshot),
                    'proposed_payload' => array_merge((array) $existingPending->proposed_payload, $criticalProposed),
                    'changed_fields' => array_values(array_unique(array_merge((array) $existingPending->changed_fields, $criticalFields))),
                    'member_note' => $note ?? $existingPending->member_note,
                ]);
                $requestModel = $existingPending->fresh() ?? $existingPending;
            } else {
                $requestModel = MemberProfileChangeRequest::query()->create([
                    'member_id' => $member->id,
                    'submitted_by' => $actor->id,
                    'current_snapshot' => $criticalSnapshot,
                    'proposed_payload' => $criticalProposed,
                    'changed_fields' => $criticalFields,
                    'member_note' => $note,
                    'status' => 'pending',
                ]);
            }

            $this->auditLogger->log(
                event: 'members.profile_change_requested',
                category: 'membership',
                description: "Member [{$member->member_number}] submitted critical profile update request #{$requestModel->id} awaiting Admin/Secretary approval.",
                auditable: $requestModel,
                newValues: ['changed_fields' => $criticalFields],
                actor: $actor,
            );
        }

        return [
            'instant_fields' => $instantFields,
            'critical_fields' => $criticalFields,
            'request' => $requestModel,
        ];
    }

    /**
     * @param  array<string, mixed>  $proposed
     * @param  list<string>  $fieldsToApply
     */
    private function applyFieldsToMember(Member $member, array $proposed, array $fieldsToApply, User $actor): void
    {
        DB::transaction(function () use ($member, $proposed, $fieldsToApply, $actor): void {
            $lockedMember = Member::query()->with('account.user')->lockForUpdate()->findOrFail($member->id);
            $oldSnapshot = $this->snapshotMember($lockedMember);

            $directColumns = [
                'first_name', 'middle_name', 'last_name', 'preferred_name',
                'date_of_birth', 'gender', 'marital_status',
                'phone', 'whatsapp_phone', 'email', 'address',
                'employment_status', 'institution_or_workplace', 'occupation',
                'parish_tenure', 'skills_talents', 'participation_frequency',
                'participation_barriers', 'preferred_activities', 'preferred_channels',
                'in_whatsapp_group', 'leadership_feedback', 'emergency_contact_name', 'emergency_contact_phone',
            ];

            $updates = [];
            foreach ($directColumns as $col) {
                if (in_array($col, $fieldsToApply, true) && array_key_exists($col, $proposed)) {
                    $updates[$col] = $proposed[$col];
                }
            }

            if (array_key_exists('date_of_birth', $updates)) {
                if (! empty($updates['date_of_birth'])) {
                    $dt = Carbon::parse((string) $updates['date_of_birth']);
                    $updates['birth_month'] = (int) $dt->month;
                    $updates['birth_day'] = (int) $dt->day;
                } else {
                    $updates['birth_month'] = null;
                    $updates['birth_day'] = null;
                }
            }

            if (in_array('proposed_photo_path', $fieldsToApply, true) && ! empty($proposed['proposed_photo_path'])) {
                $oldPhoto = $lockedMember->photo_path;
                $updates['photo_path'] = (string) $proposed['proposed_photo_path'];
                if (! empty($oldPhoto) && $oldPhoto !== $updates['photo_path']) {
                    $this->mediaService->deletePublicPath($oldPhoto);
                }
            }

            if ($updates !== []) {
                $lockedMember->update($updates);
            }

            $linkedUser = $lockedMember->account?->user;
            if ($linkedUser !== null) {
                $userUpdates = [
                    'name' => $lockedMember->fullName(),
                    'phone' => $lockedMember->phone ?? $linkedUser->phone,
                ];
                if (! empty($updates['photo_path'])) {
                    $userUpdates['avatar_path'] = $updates['photo_path'];
                }
                if (! empty($lockedMember->email)) {
                    $emailTaken = User::query()
                        ->where('email', $lockedMember->email)
                        ->where('id', '!=', $linkedUser->id)
                        ->exists();
                    if (! $emailTaken) {
                        $userUpdates['email'] = $lockedMember->email;
                    }
                }
                $linkedUser->update($userUpdates);
            }

            $this->auditLogger->log(
                event: 'members.profile_updated_self',
                category: 'membership',
                description: "Member [{$lockedMember->member_number}] updated personal profile fields immediately.",
                auditable: $lockedMember,
                oldValues: array_intersect_key($oldSnapshot, array_flip($fieldsToApply)),
                newValues: array_intersect_key($proposed, array_flip($fieldsToApply)),
                actor: $actor,
            );
        });
    }

    /**
     * Approves a pending profile change request and atomically applies all proposed changes
     * onto the live Member record, ministry assignments, portrait photo, and linked User account.
     */
    public function approve(MemberProfileChangeRequest $changeRequest, User $reviewer, ?string $notes = null): Member
    {
        if (! $this->canReview($reviewer)) {
            throw new AuthorizationException('You are not authorized to approve member profile update requests.');
        }

        return DB::transaction(function () use ($changeRequest, $reviewer, $notes): Member {
            $lockedReq = MemberProfileChangeRequest::query()->lockForUpdate()->findOrFail($changeRequest->id);
            if ($lockedReq->status !== 'pending') {
                throw new InvalidArgumentException('Only pending profile update requests can be approved.');
            }

            $member = Member::query()->with(['groups', 'account.user'])->lockForUpdate()->findOrFail($lockedReq->member_id);
            $oldSnapshot = $this->snapshotMember($member);
            /** @var array<string, mixed> $proposed */
            $proposed = (array) $lockedReq->proposed_payload;
            /** @var list<string> $changedFields */
            $changedFields = (array) $lockedReq->changed_fields;

            $directColumns = [
                'first_name', 'middle_name', 'last_name', 'preferred_name',
                'date_of_birth', 'gender', 'marital_status',
                'phone', 'whatsapp_phone', 'email', 'address',
                'employment_status', 'institution_or_workplace', 'occupation',
                'parish_tenure', 'is_baptized', 'is_first_communion', 'is_confirmed',
                'skills_talents', 'participation_frequency', 'participation_barriers',
                'preferred_activities', 'preferred_channels', 'in_whatsapp_group',
                'leadership_feedback', 'emergency_contact_name', 'emergency_contact_phone',
            ];

            $updates = [];
            foreach ($directColumns as $col) {
                if (in_array($col, $changedFields, true) && array_key_exists($col, $proposed)) {
                    $updates[$col] = $proposed[$col];
                }
            }

            if (array_key_exists('date_of_birth', $updates)) {
                if (! empty($updates['date_of_birth'])) {
                    $dt = Carbon::parse((string) $updates['date_of_birth']);
                    $updates['birth_month'] = (int) $dt->month;
                    $updates['birth_day'] = (int) $dt->day;
                } else {
                    $updates['birth_month'] = null;
                    $updates['birth_day'] = null;
                }
            }

            if (in_array('proposed_photo_path', $changedFields, true) && ! empty($proposed['proposed_photo_path'])) {
                $oldPhoto = $member->photo_path;
                $updates['photo_path'] = (string) $proposed['proposed_photo_path'];
                if (! empty($oldPhoto) && $oldPhoto !== $updates['photo_path']) {
                    $this->mediaService->deletePublicPath($oldPhoto);
                }
            }

            if (in_array('group_ids', $changedFields, true) && isset($proposed['group_ids']) && is_array($proposed['group_ids'])) {
                $desiredIds = array_values(array_unique(array_map('intval', $proposed['group_ids'])));

                MemberGroupAssignment::query()
                    ->where('member_id', $member->id)
                    ->whereNull('ended_at')
                    ->whereNotIn('member_group_id', $desiredIds === [] ? [0] : $desiredIds)
                    ->update(['ended_at' => now()->toDateString()]);

                foreach ($desiredIds as $gid) {
                    MemberGroupAssignment::query()->firstOrCreate(
                        [
                            'member_id' => $member->id,
                            'member_group_id' => $gid,
                            'ended_at' => null,
                        ],
                        [
                            'assigned_at' => now()->toDateString(),
                            'assigned_by' => $reviewer->id,
                        ]
                    );
                }

                $groupNames = MemberGroup::query()->whereIn('id', $desiredIds)->orderBy('name')->pluck('name')->all();
                $updates['service_interests'] = $groupNames !== [] ? implode(', ', $groupNames) : null;
            }

            if ($updates !== []) {
                $member->update($updates);
            }

            // Keep linked portal User profile synchronized safely
            $linkedUser = $member->account?->user;
            if ($linkedUser !== null) {
                $userUpdates = [
                    'name' => $member->fullName(),
                    'phone' => $member->phone ?? $linkedUser->phone,
                ];

                if (! empty($member->email)) {
                    $emailTaken = User::query()
                        ->where('email', $member->email)
                        ->where('id', '!=', $linkedUser->id)
                        ->exists();
                    if (! $emailTaken) {
                        $userUpdates['email'] = $member->email;
                    }
                }

                $linkedUser->update($userUpdates);
            }

            $lockedReq->update([
                'status' => 'approved',
                'reviewed_by' => $reviewer->id,
                'reviewed_at' => now(),
                'review_notes' => $notes ?: 'Approved and applied to official membership register.',
            ]);

            $this->auditLogger->log(
                event: 'members.profile_change_approved',
                category: 'membership',
                description: "Approved profile update request #{$lockedReq->id} for member [{$member->member_number}] ({$member->fullName()}).",
                auditable: $member,
                oldValues: array_intersect_key($oldSnapshot, array_flip($changedFields)),
                newValues: array_intersect_key($proposed, array_flip($changedFields)),
                actor: $reviewer,
            );

            return $member->fresh(['groups', 'account.user']) ?? $member;
        });
    }

    public function reject(MemberProfileChangeRequest $changeRequest, User $reviewer, string $reason): MemberProfileChangeRequest
    {
        if (! $this->canReview($reviewer)) {
            throw new AuthorizationException('You are not authorized to reject member profile update requests.');
        }

        if (trim($reason) === '') {
            throw new InvalidArgumentException('A rejection reason is required.');
        }

        return DB::transaction(function () use ($changeRequest, $reviewer, $reason): MemberProfileChangeRequest {
            $lockedReq = MemberProfileChangeRequest::query()->with('member')->lockForUpdate()->findOrFail($changeRequest->id);
            if ($lockedReq->status !== 'pending') {
                throw new InvalidArgumentException('Only pending profile update requests can be rejected.');
            }

            $stagedPhoto = $lockedReq->proposed_payload['proposed_photo_path'] ?? null;
            if (is_string($stagedPhoto) && $stagedPhoto !== '') {
                $this->mediaService->deletePublicPath($stagedPhoto);
            }

            $lockedReq->update([
                'status' => 'rejected',
                'reviewed_by' => $reviewer->id,
                'reviewed_at' => now(),
                'review_notes' => trim($reason),
            ]);

            $this->auditLogger->log(
                event: 'members.profile_change_rejected',
                category: 'membership',
                description: "Rejected profile update request #{$lockedReq->id} for member [{$lockedReq->member?->member_number}]: {$reason}",
                auditable: $lockedReq,
                actor: $reviewer,
            );

            return $lockedReq;
        });
    }

    public function cancelByMember(MemberProfileChangeRequest $changeRequest, User $actor): MemberProfileChangeRequest
    {
        $member = $actor->memberAccount?->member;
        if ($member === null || (int) $changeRequest->member_id !== (int) $member->id) {
            throw new AuthorizationException('You can only cancel your own pending profile update request.');
        }

        if ($changeRequest->status !== 'pending') {
            throw new InvalidArgumentException('Only pending requests can be cancelled.');
        }

        $stagedPhoto = $changeRequest->proposed_payload['proposed_photo_path'] ?? null;
        if (is_string($stagedPhoto) && $stagedPhoto !== '') {
            $this->mediaService->deletePublicPath($stagedPhoto);
        }

        $changeRequest->update([
            'status' => 'cancelled',
            'reviewed_at' => now(),
            'review_notes' => 'Withdrawn by member before review.',
        ]);

        return $changeRequest;
    }

    /**
     * @return array<string, mixed>
     */
    public function snapshotMember(Member $member): array
    {
        $groupIds = $member->groups->pluck('id')->map(static fn ($id): int => (int) $id)->values()->all();
        sort($groupIds);

        return [
            'first_name' => $member->first_name,
            'middle_name' => $member->middle_name,
            'last_name' => $member->last_name,
            'preferred_name' => $member->preferred_name,
            'date_of_birth' => $member->date_of_birth?->format('Y-m-d'),
            'gender' => $member->gender,
            'marital_status' => $member->marital_status,
            'phone' => $member->phone,
            'whatsapp_phone' => $member->whatsapp_phone,
            'email' => $member->email,
            'address' => $member->address,
            'employment_status' => $member->employment_status,
            'institution_or_workplace' => $member->institution_or_workplace,
            'occupation' => $member->occupation,
            'parish_tenure' => $member->parish_tenure,
            'is_baptized' => $member->is_baptized,
            'is_first_communion' => $member->is_first_communion,
            'is_confirmed' => $member->is_confirmed,
            'skills_talents' => $member->skills_talents,
            'participation_frequency' => $member->participation_frequency,
            'participation_barriers' => $member->participation_barriers,
            'preferred_activities' => $member->preferred_activities,
            'preferred_channels' => $member->preferred_channels,
            'in_whatsapp_group' => $member->in_whatsapp_group,
            'leadership_feedback' => $member->leadership_feedback,
            'emergency_contact_name' => $member->emergency_contact_name,
            'emergency_contact_phone' => $member->emergency_contact_phone,
            'group_ids' => $groupIds,
        ];
    }

    /**
     * @param  array<string, mixed>  $current
     * @param  array<string, mixed>  $proposed
     * @return list<string>
     */
    private function computeChangedFields(array $current, array $proposed): array
    {
        $changed = [];
        foreach ($proposed as $key => $newVal) {
            if ($key === 'proposed_photo_path') {
                if (! empty($newVal)) {
                    $changed[] = 'proposed_photo_path';
                }

                continue;
            }

            $oldVal = $current[$key] ?? null;
            if ($oldVal !== $newVal) {
                $changed[] = $key;
            }
        }

        return $changed;
    }
}
