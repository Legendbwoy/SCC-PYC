<?php

declare(strict_types=1);

namespace App\Support\Membership;

final class MemberFieldOptions
{
    /**
     * @return array<string, string>
     */
    public static function employmentStatuses(): array
    {
        return [
            'student' => 'Student (SHS / Tertiary)',
            'employed' => 'Employed',
            'self_employed' => 'Self-Employed / Entrepreneur',
            'national_service' => 'National Service Personnel',
            'apprentice' => 'Apprentice / Vocational Trainee',
            'unemployed' => 'Unemployed / Job Seeking',
        ];
    }

    /**
     * @return list<string>
     */
    public static function parishTenures(): array
    {
        return [
            'Less than 1 year',
            '1 - 2 years',
            '3 - 5 years',
            '6 - 10 years',
            'More than 10 years',
            'Since childhood',
        ];
    }

    /**
     * @return list<string>
     */
    public static function participationFrequencies(): array
    {
        return [
            'Every week (Very often)',
            'Regularly (2-3 times a month)',
            'Occasionally (Once a month)',
            'Rarely / Major feasts only',
            'New / First-time',
        ];
    }

    /**
     * @return list<string>
     */
    public static function participationBarriers(): array
    {
        return [
            'None',
            'School / Academic schedule',
            'Work / Business commitments',
            'Distance / Transportation',
            'Family responsibilities',
            'Time of meetings',
            'Health / Personal reasons',
            'Other',
        ];
    }

    /**
     * @return list<string>
     */
    public static function occupationCategories(): array
    {
        return [
            'Student',
            'Self-Employed / Business',
            'Education / Teaching',
            'Healthcare / Medical',
            'IT / Engineering / Tech',
            'Finance / Accounting',
            'Civil / Public Service',
            'Media / Creative Arts',
            'Skilled Trade / Artisan',
            'Hospitality / Retail',
            'Unemployed / Job Seeking',
            'Other',
        ];
    }

    /**
     * @return list<string>
     */
    public static function skillsTalents(): array
    {
        return [
            'Singing / Choir',
            'Musical Instruments',
            'Public Speaking / Reading',
            'Media / Photography / Video',
            'Graphic Design / Tech',
            'Event Planning / Ushering',
            'Teaching / Catechesis',
            'Sports / Athletics',
            'First Aid / Medical',
            'Leadership / Administration',
        ];
    }

    /**
     * @return list<string>
     */
    public static function preferredActivities(): array
    {
        return [
            'Bible Study & Faith Formation',
            'Retreats & Pilgrimages',
            'Choir & Liturgical Music',
            'Sports & Games',
            'Community Outreach & Charity',
            'Leadership & Skills Workshops',
            'Social & Fellowship Events',
        ];
    }

    /**
     * @return list<string>
     */
    public static function preferredChannels(): array
    {
        return [
            'WhatsApp',
            'SMS',
            'Email',
            'Church Announcements',
            'CYC Portal',
        ];
    }

    /**
     * Parse a comma-separated string or array into trimmed unique values.
     *
     * @return list<string>
     */
    public static function parseMulti(mixed $value): array
    {
        if (is_array($value)) {
            return array_values(array_unique(array_filter(array_map(
                static fn ($v): string => trim((string) $v),
                $value
            ), static fn (string $v): bool => $v !== '')));
        }

        $raw = trim((string) $value);
        if ($raw === '') {
            return [];
        }

        return array_values(array_unique(array_filter(array_map(
            static fn (string $v): string => trim($v),
            explode(',', $raw)
        ), static fn (string $v): bool => $v !== '')));
    }
}
