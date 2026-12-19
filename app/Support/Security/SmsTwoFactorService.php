<?php

declare(strict_types=1);

namespace App\Support\Security;

use App\Models\User;
use App\Modules\Notifications\Contracts\SmsGatewayInterface;
use App\Modules\Notifications\Services\RecipientResolver;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Hash;

class SmsTwoFactorService
{
    public function __construct(
        private readonly SmsGatewayInterface $smsGateway,
        private readonly RecipientResolver $recipientResolver,
    ) {}

    public function sendOtp(User $user): bool
    {
        $rawPhone = $user->resolvedTwoFactorPhone();
        if ($rawPhone === null) {
            return false;
        }

        $normalized = $this->recipientResolver->normalizePhone($rawPhone);
        if ($normalized === null) {
            return false;
        }

        $otp = str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        Cache::put($this->cacheKey($user->id), [
            'hash' => Hash::make($otp),
            'phone' => $normalized,
            'sent_at' => now()->timestamp,
        ], now()->addMinutes(10));

        $message = "Your St. Cecilia CYC Portal login verification code is {$otp}. It expires in 10 minutes. Do not share this code.";

        try {
            $result = $this->smsGateway->send($normalized, $message);

            return (bool) ($result['ok'] ?? false);
        } catch (\Throwable) {
            return false;
        }
    }

    public function verifyOtp(User $user, string $code): bool
    {
        $digits = preg_replace('/\D/', '', $code) ?? '';
        if (strlen($digits) !== 6) {
            return false;
        }

        /** @var array{hash?: string}|null $record */
        $record = Cache::get($this->cacheKey($user->id));
        if (! is_array($record) || empty($record['hash'])) {
            return false;
        }

        if (! Hash::check($digits, $record['hash'])) {
            return false;
        }

        Cache::forget($this->cacheKey($user->id));

        return true;
    }

    public function maskPhone(?string $phone): ?string
    {
        if ($phone === null || trim($phone) === '') {
            return null;
        }
        $clean = preg_replace('/\s+/', '', trim($phone)) ?? '';
        if (strlen($clean) <= 4) {
            return $clean;
        }

        return substr($clean, 0, 4).' ••• '.substr($clean, -4);
    }

    private function cacheKey(int $userId): string
    {
        return "pyc_sms_2fa_otp:{$userId}";
    }
}
