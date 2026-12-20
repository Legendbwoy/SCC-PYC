<?php

declare(strict_types=1);

namespace App\Support\Finance;

use App\Modules\Membership\Models\Member;
use App\Support\Shared\Money;
use App\Support\Shared\SystemSettingService;

class PaymentLimitsResolver
{
    public const SETTING_KEY = 'finance.payment_tier_rules';

    public function __construct(
        private readonly SystemSettingService $settingService,
    ) {}

    /**
     * @return list<array{
     *     label: string,
     *     employment_match: string,
     *     min_age: int|null,
     *     max_age: int|null,
     *     min_payment_ghs: float,
     *     max_cash_ghs: float,
     *     max_online_ghs: float
     * }>
     */
    public function configuredRules(): array
    {
        $raw = $this->settingService->get(self::SETTING_KEY);
        if (! is_string($raw) || trim($raw) === '') {
            return [];
        }

        $decoded = json_decode($raw, true);
        if (! is_array($decoded)) {
            return [];
        }

        $rules = [];
        foreach ($decoded as $row) {
            if (! is_array($row)) {
                continue;
            }
            $label = trim((string) ($row['label'] ?? ''));
            if ($label === '') {
                continue;
            }
            $rules[] = [
                'label' => $label,
                'employment_match' => in_array((string) ($row['employment_match'] ?? 'any'), ['any', 'working', 'student', 'unemployed'], true)
                    ? (string) $row['employment_match']
                    : 'any',
                'min_age' => isset($row['min_age']) && $row['min_age'] !== '' && is_numeric($row['min_age']) ? (int) $row['min_age'] : null,
                'max_age' => isset($row['max_age']) && $row['max_age'] !== '' && is_numeric($row['max_age']) ? (int) $row['max_age'] : null,
                'min_payment_ghs' => max(0.0, (float) ($row['min_payment_ghs'] ?? 1)),
                'max_cash_ghs' => max(1.0, (float) ($row['max_cash_ghs'] ?? 1000)),
                'max_online_ghs' => max(1.0, (float) ($row['max_online_ghs'] ?? 50000)),
            ];
        }

        return $rules;
    }

    /**
     * @return array{
     *     label: string,
     *     min_pesewas: int,
     *     max_cash_pesewas: int,
     *     max_online_pesewas: int,
     *     min_money: Money,
     *     max_cash_money: Money,
     *     max_online_money: Money
     * }
     */
    public function resolveForMember(?Member $member): array
    {
        $defaultMin = max(100, (int) ($this->settingService->get('finance.minimum_payment_pesewas') ?? 100));
        $defaultMaxCash = max($defaultMin, (int) config('pyc.finance.max_single_cash_pesewas', 100000));
        $defaultMaxOnline = max($defaultMin, (int) ($this->settingService->get('finance.max_online_payment_pesewas') ?? 5000000));

        if ($member !== null) {
            $age = $member->date_of_birth?->age;
            $emp = strtolower(trim((string) ($member->employment_status ?? '')));

            foreach ($this->configuredRules() as $rule) {
                if (! $this->matchesEmployment($emp, $rule['employment_match'])) {
                    continue;
                }
                if ($rule['min_age'] !== null && ($age === null || $age < $rule['min_age'])) {
                    continue;
                }
                if ($rule['max_age'] !== null && ($age === null || $age > $rule['max_age'])) {
                    continue;
                }

                $minP = max(100, (int) round($rule['min_payment_ghs'] * 100));
                $maxCashP = max($minP, (int) round($rule['max_cash_ghs'] * 100));
                $maxOnlineP = max($minP, (int) round($rule['max_online_ghs'] * 100));

                return [
                    'label' => $rule['label'],
                    'min_pesewas' => $minP,
                    'max_cash_pesewas' => $maxCashP,
                    'max_online_pesewas' => $maxOnlineP,
                    'min_money' => Money::fromPesewas($minP, 'GHS'),
                    'max_cash_money' => Money::fromPesewas($maxCashP, 'GHS'),
                    'max_online_money' => Money::fromPesewas($maxOnlineP, 'GHS'),
                ];
            }
        }

        return [
            'label' => 'Standard',
            'min_pesewas' => $defaultMin,
            'max_cash_pesewas' => $defaultMaxCash,
            'max_online_pesewas' => $defaultMaxOnline,
            'min_money' => Money::fromPesewas($defaultMin, 'GHS'),
            'max_cash_money' => Money::fromPesewas($defaultMaxCash, 'GHS'),
            'max_online_money' => Money::fromPesewas($defaultMaxOnline, 'GHS'),
        ];
    }

    private function matchesEmployment(string $emp, string $match): bool
    {
        if ($match === 'any') {
            return true;
        }

        if ($emp === '') {
            return false;
        }

        return match ($match) {
            'working' => ! str_contains($emp, 'unemployed')
                && (str_contains($emp, 'employ') || str_contains($emp, 'work') || str_contains($emp, 'self') || str_contains($emp, 'business') || str_contains($emp, 'civil')),
            'student' => str_contains($emp, 'student') || str_contains($emp, 'school') || str_contains($emp, 'univ') || str_contains($emp, 'shs') || str_contains($emp, 'jhs') || str_contains($emp, 'apprentice') || str_contains($emp, 'service'),
            'unemployed' => str_contains($emp, 'unemployed') || str_contains($emp, 'seeking') || str_contains($emp, 'none'),
            default => false,
        };
    }
}
