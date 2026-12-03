<?php

declare(strict_types=1);

namespace App\Modules\Membership\Services;

use App\Modules\Notifications\Services\RecipientResolver;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

/**
 * Normalizes and validates Google Form (including all 28 St. Cecilia Catholic Church PYC fields)
 * or manual membership payloads (Spec Section 5.2 & 5.4).
 */
class MemberValidationService
{
    private const MINISTRY_ALIASES = [
        'media' => 'Media & Communications',
        'media & communications' => 'Media & Communications',
        'choir' => 'Youth Choir & Liturgical Music',
        'youth choir' => 'Youth Choir & Liturgical Music',
        'youth choir & liturgical music' => 'Youth Choir & Liturgical Music',
        'lector' => 'Lectors & Lay Readers',
        'lectors' => 'Lectors & Lay Readers',
        'lectors & lay readers' => 'Lectors & Lay Readers',
        'ushering' => 'Youth Ushers & Hospitality',
        'usher' => 'Youth Ushers & Hospitality',
        'ushers' => 'Youth Ushers & Hospitality',
        'youth ushers & hospitality' => 'Youth Ushers & Hospitality',
        'knolta' => 'KNOLTA — Knights & Ladies of the Altar',
        'mass server' => 'KNOLTA — Knights & Ladies of the Altar',
        'mass servers' => 'KNOLTA — Knights & Ladies of the Altar',
        'serving' => 'KNOLTA — Knights & Ladies of the Altar',
        'altar server' => 'KNOLTA — Knights & Ladies of the Altar',
        'marshal' => 'Church Marshals',
        'marshals' => 'Church Marshals',
        'church marshals' => 'Church Marshals',
        'cpc' => 'CPC — Parish Council / Committees',
        'youth soccer team' => 'PYC Sports & Soccer Team',
        'soccer' => 'PYC Sports & Soccer Team',
        'sunday school teaching' => 'Sunday School Teaching',
        'sunday school' => 'Sunday School Teaching',
    ];

    public function __construct(
        private readonly RecipientResolver $recipientResolver,
    ) {}

    /**
     * @param  array<string, mixed>  $rawPayload
     * @param  array<string, list<string>|string>  $customMapping
     * @return array<string, mixed>
     *
     * @throws ValidationException
     */
    public function validate(array $rawPayload, array $customMapping = []): array
    {
        /** @var array<string, list<string>|string> $defaultMapping */
        $defaultMapping = config('pyc.membership.google_sheets.default_field_mapping', []);
        $mapping = array_replace($defaultMapping, $customMapping);

        $firstName = $this->extractMappedValue($rawPayload, $mapping['first_name'] ?? ['first_name']);
        $middleName = $this->extractMappedValue($rawPayload, $mapping['middle_name'] ?? ['middle_name']);
        $lastName = $this->extractMappedValue($rawPayload, $mapping['last_name'] ?? ['last_name']);
        $fullName = $this->extractMappedValue($rawPayload, $mapping['full_name'] ?? ['full_name']);

        if (($firstName === null || $lastName === null) && $fullName !== null) {
            [$parsedFirst, $parsedMiddle, $parsedLast] = $this->splitFullName($fullName);
            $firstName = $firstName ?: $parsedFirst;
            $middleName = $middleName ?: $parsedMiddle;
            $lastName = $lastName ?: $parsedLast;
        }

        $rawPreferredName = $this->extractMappedValue($rawPayload, $mapping['preferred_name'] ?? ['preferred_name']);
        $rawPhone = $this->extractMappedValue($rawPayload, $mapping['phone'] ?? ['phone']);
        $rawWhatsapp = $this->extractMappedValue($rawPayload, $mapping['whatsapp_phone'] ?? ['whatsapp_phone']);
        $rawEmail = $this->extractMappedValue($rawPayload, $mapping['email'] ?? ['email']);
        $rawEmergencyPhone = $this->extractMappedValue($rawPayload, $mapping['emergency_contact_phone'] ?? ['emergency_contact_phone']);

        $normalizedPhone = $this->recipientResolver->normalizePhone($rawPhone);
        $normalizedWhatsapp = $this->recipientResolver->normalizePhone($rawWhatsapp);
        if ($normalizedPhone === null && $normalizedWhatsapp !== null) {
            $normalizedPhone = $normalizedWhatsapp;
        }

        $normalizedEmail = $this->recipientResolver->normalizeEmail($rawEmail);
        $normalizedEmergencyPhone = $this->recipientResolver->normalizePhone($rawEmergencyPhone) ?? $rawEmergencyPhone;

        $birthParts = $this->parseBirthDate($this->extractMappedValue($rawPayload, $mapping['date_of_birth'] ?? ['date_of_birth']));
        $rawServiceArea = $this->extractMappedValue($rawPayload, $mapping['group_name'] ?? ['group_name']);
        $groupNames = $this->parseGroupNames($rawServiceArea);

        $legacyYouthId = $this->extractMappedValue($rawPayload, $mapping['legacy_youth_id'] ?? ['legacy_youth_id']);
        $submittedTimestamp = $this->extractMappedValue($rawPayload, $mapping['timestamp'] ?? ['timestamp']);

        $normalized = [
            'legacy_youth_id' => $legacyYouthId !== null ? strtoupper(trim($legacyYouthId)) : null,
            'first_name' => $firstName ? $this->titleClean($firstName) : null,
            'middle_name' => $middleName ? $this->titleClean($middleName) : null,
            'last_name' => $lastName ? $this->titleClean($lastName) : null,
            'preferred_name' => $rawPreferredName ? $this->titleClean($rawPreferredName) : null,
            'phone' => $normalizedPhone,
            'whatsapp_phone' => $normalizedWhatsapp ?? $normalizedPhone,
            'email' => $normalizedEmail,
            'date_of_birth' => $birthParts['date'],
            'birth_month' => $birthParts['month'],
            'birth_day' => $birthParts['day'],
            'gender' => $this->normalizeGender($this->extractMappedValue($rawPayload, $mapping['gender'] ?? ['gender'])),
            'marital_status' => $this->normalizeMaritalStatus($this->extractMappedValue($rawPayload, $mapping['marital_status'] ?? ['marital_status'])),
            'address' => $this->cleanText($this->extractMappedValue($rawPayload, $mapping['address'] ?? ['address']), 255),
            'employment_status' => $this->cleanText($this->extractMappedValue($rawPayload, $mapping['employment_status'] ?? ['employment_status']), 190),
            'institution_or_workplace' => $this->cleanText($this->extractMappedValue($rawPayload, $mapping['institution_or_workplace'] ?? ['institution_or_workplace']), 190),
            'occupation' => $this->cleanText($this->extractMappedValue($rawPayload, $mapping['occupation'] ?? ['occupation']), 220),
            'parish_tenure' => $this->cleanText($this->extractMappedValue($rawPayload, $mapping['parish_tenure'] ?? ['parish_tenure']), 80),
            'is_baptized' => $this->parseYesNo($this->extractMappedValue($rawPayload, $mapping['is_baptized'] ?? ['is_baptized'])),
            'is_first_communion' => $this->parseYesNo($this->extractMappedValue($rawPayload, $mapping['is_first_communion'] ?? ['is_first_communion'])),
            'is_confirmed' => $this->parseYesNo($this->extractMappedValue($rawPayload, $mapping['is_confirmed'] ?? ['is_confirmed'])),
            'skills_talents' => $this->cleanOptionalNone($this->extractMappedValue($rawPayload, $mapping['skills_talents'] ?? ['skills_talents']), 500),
            'service_interests' => $groupNames !== [] ? implode(', ', $groupNames) : null,
            'group_name' => $groupNames[0] ?? null,
            'group_names' => $groupNames,
            'participation_frequency' => $this->cleanText($this->extractMappedValue($rawPayload, $mapping['participation_frequency'] ?? ['participation_frequency']), 80),
            'participation_barriers' => $this->cleanOptionalNone($this->extractMappedValue($rawPayload, $mapping['participation_barriers'] ?? ['participation_barriers']), 500),
            'preferred_activities' => $this->cleanOptionalNone($this->extractMappedValue($rawPayload, $mapping['preferred_activities'] ?? ['preferred_activities']), 500),
            'preferred_channels' => $this->cleanText($this->extractMappedValue($rawPayload, $mapping['preferred_channels'] ?? ['preferred_channels']), 255),
            'in_whatsapp_group' => $this->cleanText($this->extractMappedValue($rawPayload, $mapping['in_whatsapp_group'] ?? ['in_whatsapp_group']), 32),
            'leadership_feedback' => $this->cleanOptionalNone($this->extractMappedValue($rawPayload, $mapping['leadership_feedback'] ?? ['leadership_feedback']), 2000),
            'last_birthday_email_sent_at' => $this->parseStandardDate($this->extractMappedValue($rawPayload, $mapping['birthday_email_sent_at'] ?? ['birthday_email_sent_at'])),
            'last_birthday_sms_sent_at' => $this->parseStandardDate($this->extractMappedValue($rawPayload, $mapping['birthday_sms_sent_at'] ?? ['birthday_sms_sent_at'])),
            'submitted_date' => $this->parseStandardDate($submittedTimestamp),
            'emergency_contact_name' => $this->cleanText($this->extractMappedValue($rawPayload, $mapping['emergency_contact_name'] ?? ['emergency_contact_name']), 150),
            'emergency_contact_phone' => $normalizedEmergencyPhone,
        ];

        $validator = Validator::make($normalized, [
            'legacy_youth_id' => ['nullable', 'string', 'max:40'],
            'first_name' => ['required', 'string', 'max:100'],
            'middle_name' => ['nullable', 'string', 'max:100'],
            'last_name' => ['required', 'string', 'max:100'],
            'preferred_name' => ['nullable', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:32', 'required_without:email'],
            'whatsapp_phone' => ['nullable', 'string', 'max:32'],
            'email' => ['nullable', 'email', 'max:190', 'required_without:phone'],
            'date_of_birth' => ['nullable', 'date'],
            'birth_month' => ['nullable', 'integer', 'between:1,12'],
            'birth_day' => ['nullable', 'integer', 'between:1,31'],
            'gender' => ['nullable', 'string', 'max:24'],
            'marital_status' => ['nullable', 'string', 'max:32'],
            'address' => ['nullable', 'string', 'max:255'],
            'employment_status' => ['nullable', 'string', 'max:190'],
            'institution_or_workplace' => ['nullable', 'string', 'max:190'],
            'occupation' => ['nullable', 'string', 'max:220'],
            'parish_tenure' => ['nullable', 'string', 'max:80'],
            'is_baptized' => ['nullable', 'boolean'],
            'is_first_communion' => ['nullable', 'boolean'],
            'is_confirmed' => ['nullable', 'boolean'],
            'skills_talents' => ['nullable', 'string', 'max:500'],
            'service_interests' => ['nullable', 'string', 'max:255'],
            'group_name' => ['nullable', 'string', 'max:120'],
            'group_names' => ['nullable', 'array'],
            'group_names.*' => ['string', 'max:120'],
            'participation_frequency' => ['nullable', 'string', 'max:80'],
            'participation_barriers' => ['nullable', 'string', 'max:500'],
            'preferred_activities' => ['nullable', 'string', 'max:500'],
            'preferred_channels' => ['nullable', 'string', 'max:255'],
            'in_whatsapp_group' => ['nullable', 'string', 'max:32'],
            'leadership_feedback' => ['nullable', 'string', 'max:2000'],
            'last_birthday_email_sent_at' => ['nullable', 'date'],
            'last_birthday_sms_sent_at' => ['nullable', 'date'],
            'submitted_date' => ['nullable', 'date'],
            'emergency_contact_name' => ['nullable', 'string', 'max:150'],
            'emergency_contact_phone' => ['nullable', 'string', 'max:32'],
        ], [
            'phone.required_without' => 'Either a valid phone number or email address is required.',
            'email.required_without' => 'Either a valid email address or phone number is required.',
        ]);

        if ($rawPhone !== null && $rawPhone !== '' && $normalizedPhone === null) {
            $validator->after(static function ($v) use ($rawPhone): void {
                $v->errors()->add('phone', "Phone number [{$rawPhone}] could not be normalized to international format.");
            });
        }

        if ($rawEmail !== null && $rawEmail !== '' && $normalizedEmail === null) {
            $validator->after(static function ($v) use ($rawEmail): void {
                $v->errors()->add('email', "Email address [{$rawEmail}] is invalid.");
            });
        }

        return $validator->validate();
    }

    /**
     * @param  array<string, mixed>  $payload
     * @param  list<string>|string  $candidates
     */
    private function extractMappedValue(array $payload, array|string $candidates): ?string
    {
        $keys = is_array($candidates) ? $candidates : [$candidates];

        $lowerMap = [];
        foreach ($payload as $k => $v) {
            if (is_array($v)) {
                continue;
            }
            $lowerMap[strtolower(trim((string) $k))] = $v;
        }

        foreach ($keys as $candidate) {
            $lookup = strtolower(trim($candidate));
            if (array_key_exists($lookup, $lowerMap)) {
                $val = trim((string) $lowerMap[$lookup]);
                if ($val !== '') {
                    return $val;
                }
            }
        }

        return null;
    }

    /**
     * @return array{0: ?string, 1: ?string, 2: ?string}
     */
    private function splitFullName(string $fullName): array
    {
        $parts = preg_split('/\s+/', trim($fullName)) ?: [];

        if (count($parts) === 0) {
            return [null, null, null];
        }

        if (count($parts) === 1) {
            return [$parts[0], null, $parts[0]];
        }

        if (count($parts) === 2) {
            return [$parts[0], null, $parts[1]];
        }

        $first = array_shift($parts);
        $last = array_pop($parts);
        $middle = implode(' ', $parts);

        return [$first, $middle !== '' ? $middle : null, $last];
    }

    private function titleClean(string $name): string
    {
        $collapsed = preg_replace('/\s+/', ' ', trim($name)) ?? trim($name);

        // Normalize ALL-CAPS or all-lowercase names (e.g. "KWADZODE JUSTICE SENANU" -> "Kwadzode Justice Senanu")
        if ($collapsed === mb_strtoupper($collapsed) || $collapsed === mb_strtolower($collapsed)) {
            return mb_convert_case(mb_strtolower($collapsed), MB_CASE_TITLE, 'UTF-8');
        }

        return $collapsed;
    }

    /**
     * Parses date of birth safely, extracting (month, day) even when the respondent typed an implausible year
     * (e.g. "3/17/0090" or current-year "2026-04-19") so birthday greetings still work without failing import.
     *
     * @return array{date: ?string, month: ?int, day: ?int}
     */
    private function parseBirthDate(?string $rawDate): array
    {
        if ($rawDate === null || trim($rawDate) === '') {
            return ['date' => null, 'month' => null, 'day' => null];
        }

        $trimmed = trim($rawDate);
        $parsed = null;

        foreach (['Y-m-d', 'd/m/Y', 'm/d/Y', 'n/j/Y', 'j/n/Y', 'd-m-Y'] as $format) {
            try {
                $dt = Carbon::createFromFormat('!'.$format, $trimmed);
                $errors = Carbon::getLastErrors();
                $strictlyValid = $errors === false || ($errors['warning_count'] === 0 && $errors['error_count'] === 0);

                if ($dt !== false && $strictlyValid) {
                    $parsed = $dt;
                    break;
                }
            } catch (\Throwable) {
                // Try next format
            }
        }

        if ($parsed === null) {
            try {
                $parsed = Carbon::parse($trimmed);
            } catch (\Throwable) {
                return ['date' => null, 'month' => null, 'day' => null];
            }
        }

        $month = (int) $parsed->month;
        $day = (int) $parsed->day;
        $year = (int) $parsed->year;
        $currentYear = (int) now()->year;

        // Only store full date_of_birth if year is plausible (1930 .. currentYear - 5); always keep month & day!
        $validFullDate = ($year >= 1930 && $year <= ($currentYear - 5))
            ? $parsed->format('Y-m-d')
            : null;

        return [
            'date' => $validFullDate,
            'month' => ($month >= 1 && $month <= 12) ? $month : null,
            'day' => ($day >= 1 && $day <= 31) ? $day : null,
        ];
    }

    private function parseStandardDate(?string $rawDate): ?string
    {
        if ($rawDate === null || trim($rawDate) === '') {
            return null;
        }

        try {
            $dt = Carbon::parse(trim($rawDate));

            return $dt->year >= 1990 ? $dt->format('Y-m-d') : null;
        } catch (\Throwable) {
            return null;
        }
    }

    private function normalizeGender(?string $gender): ?string
    {
        if ($gender === null || trim($gender) === '') {
            return null;
        }

        return match (strtolower(trim($gender))) {
            'm', 'male' => 'male',
            'f', 'female' => 'female',
            default => strtolower(trim($gender)),
        };
    }

    private function normalizeMaritalStatus(?string $status): ?string
    {
        if ($status === null || trim($status) === '') {
            return null;
        }

        return strtolower(trim($status));
    }

    private function parseYesNo(?string $value): ?bool
    {
        if ($value === null || trim($value) === '') {
            return null;
        }

        return match (strtolower(trim($value))) {
            '1', 'true', 'yes', 'y' => true,
            '0', 'false', 'no', 'n' => false,
            default => null,
        };
    }

    /**
     * @return list<string>
     */
    private function parseGroupNames(?string $rawServiceArea): array
    {
        if ($rawServiceArea === null || trim($rawServiceArea) === '') {
            return [];
        }

        $parts = array_map('trim', explode(',', $rawServiceArea));
        $canonical = [];

        foreach ($parts as $part) {
            if ($part === '') {
                continue;
            }

            $lower = strtolower($part);
            if (in_array($lower, ['none', 'n/a', 'nil', 'not applicable', 'i don\'t have'], true)) {
                continue;
            }

            $mapped = self::MINISTRY_ALIASES[$lower] ?? $part;
            if (! in_array($mapped, $canonical, true)) {
                $canonical[] = mb_substr($mapped, 0, 120);
            }
        }

        return $canonical;
    }

    private function cleanText(?string $value, int $maxLength): ?string
    {
        if ($value === null) {
            return null;
        }

        $collapsed = preg_replace('/\s+/', ' ', trim($value)) ?? trim($value);
        $collapsed = rtrim($collapsed, ' ,;');

        return $collapsed !== '' ? mb_substr($collapsed, 0, $maxLength) : null;
    }

    private function cleanOptionalNone(?string $value, int $maxLength): ?string
    {
        $cleaned = $this->cleanText($value, $maxLength);
        if ($cleaned === null) {
            return null;
        }

        if (in_array(strtolower($cleaned), ['none', 'n/a', 'no', 'nil', 'i don\'t have', 'i don’t have'], true)) {
            return null;
        }

        return $cleaned;
    }
}
