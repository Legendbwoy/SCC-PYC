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

    public static function votingClosesAt(): CarbonImmutable
    {
        return CarbonImmutable::parse('2026-12-23 23:59:59', 'Africa/Accra');
    }

    public static function isVotingOpen(): bool
    {
        return CarbonImmutable::now('Africa/Accra')->lte(self::votingClosesAt());
    }

    public static function isReceiptDay(): bool
    {
        return ! self::isVotingOpen();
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
