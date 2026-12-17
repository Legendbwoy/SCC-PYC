<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Models;

use App\Models\User;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Schema;

class GatewayCredential extends Model
{
    protected $fillable = [
        'key',
        'encrypted_value',
        'updated_by',
    ];

    protected $hidden = [
        'encrypted_value',
    ];

    public static function setSecret(string $key, string $plainValue, ?User $actor = null): void
    {
        $trimmed = trim($plainValue);
        self::query()->updateOrCreate(
            ['key' => $key],
            [
                'encrypted_value' => $trimmed !== '' ? Crypt::encryptString($trimmed) : null,
                'updated_by' => $actor?->getKey(),
            ]
        );
    }

    public static function hasSecret(string $key): bool
    {
        try {
            if (! Schema::hasTable('gateway_credentials')) {
                return false;
            }

            $val = self::query()->where('key', $key)->value('encrypted_value');

            return is_string($val) && $val !== '';
        } catch (\Throwable) {
            return false;
        }
    }

    public static function getSecret(string $key): string
    {
        try {
            if (! Schema::hasTable('gateway_credentials')) {
                return '';
            }

            $raw = self::query()->where('key', $key)->value('encrypted_value');
            if (! is_string($raw) || $raw === '') {
                return '';
            }

            return Crypt::decryptString($raw);
        } catch (\Throwable) {
            return '';
        }
    }

    /**
     * @return array<string, string>
     */
    public static function allDecrypted(): array
    {
        try {
            if (! Schema::hasTable('gateway_credentials')) {
                return [];
            }

            $rows = self::query()->get(['key', 'encrypted_value']);
            $out = [];
            foreach ($rows as $row) {
                if (is_string($row->encrypted_value) && $row->encrypted_value !== '') {
                    try {
                        $out[$row->key] = Crypt::decryptString($row->encrypted_value);
                    } catch (\Throwable) {
                    }
                }
            }

            return $out;
        } catch (\Throwable) {
            return [];
        }
    }
}
