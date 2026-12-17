<?php

declare(strict_types=1);

namespace App\Support\Shared;

use Illuminate\Contracts\Filesystem\Filesystem;
use Illuminate\Support\Facades\Storage;

final class PublicStorage
{
    public static function diskName(): string
    {
        return (string) config('filesystems.public_disk', 'public');
    }

    public static function disk(): Filesystem
    {
        return Storage::disk(self::diskName());
    }

    public static function url(?string $path): ?string
    {
        $raw = trim((string) $path);
        if ($raw === '') {
            return null;
        }

        if (str_starts_with($raw, 'http://') || str_starts_with($raw, 'https://') || str_starts_with($raw, 'data:')) {
            return $raw;
        }

        $clean = ltrim($raw, '/\\');
        $diskName = self::diskName();

        if ($diskName === 'public' && config('filesystems.disks.public.driver') === 'local') {
            return asset('storage/'.$clean);
        }

        return Storage::disk($diskName)->url($clean);
    }
}
