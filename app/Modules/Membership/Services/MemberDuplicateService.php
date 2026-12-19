<?php

declare(strict_types=1);

namespace App\Modules\Membership\Services;

use App\Modules\Membership\Models\Member;
use Illuminate\Database\Eloquent\Collection;

/**
 * Flags possible duplicate members for human review rather than silently merging (Spec Section 5.2 & 5.4).
 */
class MemberDuplicateService
{
    /**
     * @param  array<string, mixed>  $normalizedData
     * @return Collection<int, Member>
     */
    public function findMatches(array $normalizedData, ?int $excludeMemberId = null): Collection
    {
        $phone = $normalizedData['phone'] ?? null;
        $email = $normalizedData['email'] ?? null;
        $firstName = $normalizedData['first_name'] ?? null;
        $lastName = $normalizedData['last_name'] ?? null;
        $dob = $normalizedData['date_of_birth'] ?? null;

        if (empty($phone) && empty($email) && (empty($firstName) || empty($lastName))) {
            return new Collection;
        }

        $query = Member::query();

        if ($excludeMemberId !== null) {
            $query->whereKeyNot($excludeMemberId);
        }

        $query->where(static function ($builder) use ($phone, $email, $firstName, $lastName, $dob): void {
            if (! empty($phone)) {
                $builder->orWhere('phone', $phone);
            }

            if (! empty($email)) {
                $builder->orWhere('email', strtolower((string) $email));
            }

            if (! empty($firstName) && ! empty($lastName)) {
                $builder->orWhere(static function ($nameQuery) use ($firstName, $lastName, $dob): void {
                    $nameQuery->whereRaw('LOWER(first_name) = ?', [strtolower((string) $firstName)])
                        ->whereRaw('LOWER(last_name) = ?', [strtolower((string) $lastName)]);

                    if (! empty($dob)) {
                        $nameQuery->whereDate('date_of_birth', $dob);
                    }
                });
            }
        });

        return $query->limit(10)->get();
    }

    /**
     * Finds a strict identity conflict (same phone, email, or legacy_youth_id) for blocking manual duplicate creation.
     *
     * @param  array<string, mixed>  $normalizedData
     */
    public function findStrictConflict(array $normalizedData, ?int $excludeMemberId = null): ?Member
    {
        $phone = ! empty($normalizedData['phone']) ? (string) $normalizedData['phone'] : null;
        $email = ! empty($normalizedData['email']) ? strtolower((string) $normalizedData['email']) : null;
        $legacyId = ! empty($normalizedData['legacy_youth_id']) ? strtoupper((string) $normalizedData['legacy_youth_id']) : null;

        if ($phone === null && $email === null && $legacyId === null) {
            return null;
        }

        $query = Member::query();
        if ($excludeMemberId !== null) {
            $query->whereKeyNot($excludeMemberId);
        }

        $query->where(static function ($builder) use ($phone, $email, $legacyId): void {
            if ($phone !== null) {
                $builder->orWhere('phone', $phone);
            }
            if ($email !== null) {
                $builder->orWhere('email', $email);
            }
            if ($legacyId !== null) {
                $builder->orWhere('legacy_youth_id', $legacyId);
            }
        });

        return $query->first();
    }

    /**
     * Finds an exact-person match for CSV/Excel re-upload deduplication (same legacy ID, or same full name + phone/email).
     *
     * @param  array<string, mixed>  $normalizedData
     */
    public function findExactImportMatch(array $normalizedData): ?Member
    {
        $legacyId = ! empty($normalizedData['legacy_youth_id']) ? strtoupper((string) $normalizedData['legacy_youth_id']) : null;
        if ($legacyId !== null) {
            $byLegacy = Member::query()->where('legacy_youth_id', $legacyId)->first();
            if ($byLegacy !== null) {
                return $byLegacy;
            }
        }

        $firstName = strtolower(trim((string) ($normalizedData['first_name'] ?? '')));
        $lastName = strtolower(trim((string) ($normalizedData['last_name'] ?? '')));
        $phone = ! empty($normalizedData['phone']) ? (string) $normalizedData['phone'] : null;
        $email = ! empty($normalizedData['email']) ? strtolower((string) $normalizedData['email']) : null;

        if ($firstName === '' || $lastName === '' || ($phone === null && $email === null)) {
            return null;
        }

        return Member::query()
            ->whereRaw('LOWER(first_name) = ?', [$firstName])
            ->whereRaw('LOWER(last_name) = ?', [$lastName])
            ->where(static function ($q) use ($phone, $email): void {
                if ($phone !== null) {
                    $q->orWhere('phone', $phone);
                }
                if ($email !== null) {
                    $q->orWhere('email', $email);
                }
            })
            ->first();
    }
}
