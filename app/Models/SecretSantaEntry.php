<?php

declare(strict_types=1);

namespace App\Models;

use Carbon\CarbonImmutable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;

class SecretSantaEntry extends Model
{
    protected $fillable = [
        'user_id',
        'phone_normalized',
        'phone_display',
        'full_name',
        'chosen_number',
        'qr_code',
        'assigned_entry_id',
        'drawn_at',
        'gift_received_at',
    ];

    /**
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'chosen_number' => 'integer',
            'drawn_at' => 'datetime',
            'gift_received_at' => 'datetime',
        ];
    }

    public static function isEnabled(): bool
    {
        try {
            $val = app(\App\Support\Shared\SystemSettingService::class)->get('secret_santa.enabled');

            return $val === null ? true : filter_var($val, FILTER_VALIDATE_BOOLEAN);
        } catch (\Throwable) {
            return true;
        }
    }

    public static function areDrawsManuallyClosed(): bool
    {
        try {
            $val = app(\App\Support\Shared\SystemSettingService::class)->get('secret_santa.draws_closed');

            return $val === null ? false : filter_var($val, FILTER_VALIDATE_BOOLEAN);
        } catch (\Throwable) {
            return false;
        }
    }

    public static function votingClosesAt(): CarbonImmutable
    {
        try {
            $raw = trim((string) (app(\App\Support\Shared\SystemSettingService::class)->get('secret_santa.voting_closes_at') ?? ''));
            if ($raw !== '') {
                return CarbonImmutable::parse($raw, 'Africa/Accra');
            }
        } catch (\Throwable) {
            // fallback to default
        }

        return CarbonImmutable::parse('2026-12-25 23:59:59', 'Africa/Accra');
    }

    public static function receiptOpensAt(): CarbonImmutable
    {
        try {
            $raw = trim((string) (app(\App\Support\Shared\SystemSettingService::class)->get('secret_santa.receipt_opens_at') ?? ''));
            if ($raw !== '') {
                return CarbonImmutable::parse($raw, 'Africa/Accra');
            }
        } catch (\Throwable) {
            // fallback to default
        }

        return CarbonImmutable::parse('2026-12-24 00:00:00', 'Africa/Accra');
    }

    public static function isVotingOpen(): bool
    {
        return self::isEnabled()
            && ! self::areDrawsManuallyClosed()
            && CarbonImmutable::now('Africa/Accra')->lte(self::votingClosesAt());
    }

    public static function isReceiptDay(): bool
    {
        return self::isEnabled()
            && CarbonImmutable::now('Africa/Accra')->gte(self::receiptOpensAt());
    }

    public static function normalizePhone(?string $raw): string
    {
        $digits = preg_replace('/\D+/', '', (string) $raw) ?? '';
        if ($digits === '') {
            return '';
        }

        if (str_starts_with($digits, '00233')) {
            $digits = substr($digits, 2);
        }

        if (strlen($digits) === 13 && str_starts_with($digits, '2330')) {
            return '233'.substr($digits, 4);
        }

        if (strlen($digits) === 10 && str_starts_with($digits, '0')) {
            return '233'.substr($digits, 1);
        }

        if (strlen($digits) === 9) {
            return '233'.$digits;
        }

        return $digits;
    }

    /**
     * All equivalent phone_normalized variants (+233, 0, +2330) for matching legacy/guest entries.
     *
     * @return list<string>
     */
    public static function phoneVariants(?string $raw): array
    {
        $canonical = self::normalizePhone($raw);
        if ($canonical === '') {
            return [];
        }

        $variants = [$canonical];
        $rawDigits = preg_replace('/\D+/', '', (string) $raw) ?? '';
        if ($rawDigits !== '') {
            $variants[] = $rawDigits;
        }

        if (strlen($canonical) === 12 && str_starts_with($canonical, '233')) {
            $local9 = substr($canonical, 3);
            $variants[] = '0'.$local9;
            $variants[] = '2330'.$local9;
            $variants[] = $local9;
        }

        return array_values(array_unique(array_filter($variants, static fn (string $v): bool => strlen($v) >= 7)));
    }

    public function ensureQrCode(): string
    {
        if (! empty($this->qr_code)) {
            return (string) $this->qr_code;
        }

        $sig = strtoupper(substr(hash_hmac(
            'sha256',
            "santa:{$this->id}:{$this->chosen_number}",
            (string) config('app.key')
        ), 0, 8));

        $code = "SANTA-{$this->chosen_number}-{$sig}";
        $this->forceFill(['qr_code' => $code])->save();

        return $code;
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function assignedEntry(): BelongsTo
    {
        return $this->belongsTo(self::class, 'assigned_entry_id');
    }

    public function drawnBy(): HasOne
    {
        return $this->hasOne(self::class, 'assigned_entry_id');
    }
}
