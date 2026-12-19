<?php

declare(strict_types=1);

namespace App\Support\Shared;

use App\Models\User;
use App\Support\Audit\AuditLogger;
use App\Support\Shared\Models\SystemSetting;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

class SystemSettingService
{
    private const CACHE_KEY = 'pyc.system_settings.all';

    public function __construct(
        private readonly AuditLogger $auditLogger,
    ) {}

    public function get(string $key, mixed $default = null): mixed
    {
        $all = $this->all();

        return array_key_exists($key, $all) ? $all[$key] : $default;
    }

    /**
     * @return array<string, mixed>
     */
    public function all(): array
    {
        if (! $this->tableReady()) {
            return [];
        }

        /** @var array<string, mixed> $settings */
        $settings = Cache::rememberForever(self::CACHE_KEY, static function (): array {
            return SystemSetting::query()
                ->pluck('value', 'key')
                ->all();
        });

        return $settings;
    }

    public function set(
        string $key,
        mixed $value,
        string $group = 'general',
        string $type = 'string',
        ?string $description = null,
        bool $isPublic = false,
        ?User $actor = null,
    ): SystemSetting {
        $existing = SystemSetting::query()->where('key', $key)->first();
        $oldValue = $existing?->value;

        $setting = SystemSetting::query()->updateOrCreate(
            ['key' => $key],
            [
                'group' => $group,
                'value' => $value,
                'type' => $type,
                'description' => $description ?? $existing?->description,
                'is_public' => $isPublic,
                'updated_by' => $actor?->getKey(),
            ]
        );

        Cache::forget(self::CACHE_KEY);

        if ($actor !== null && $oldValue !== $value) {
            $this->auditLogger->log(
                event: 'settings.updated',
                category: 'settings',
                description: "Updated system setting [{$key}].",
                auditable: $setting,
                oldValues: ['value' => $oldValue],
                newValues: ['value' => $value],
                actor: $actor,
            );
        }

        return $setting;
    }

    /**
     * Resolves organization & branding identity with fallback to config/pyc.php.
     *
     * @return array<string, mixed>
     */
    public function branding(): array
    {
        $logoPath = (string) $this->get('branding.logo_path', config('pyc.branding.logo_path', ''));
        $faviconPath = (string) $this->get('branding.favicon_path', config('pyc.branding.favicon_path', ''));
        $heroPath = (string) $this->get('branding.hero_image_path', '');
        $heroSlidesRaw = (string) $this->get('branding.hero_slides', '');
        $decodedHeroSlides = $heroSlidesRaw !== '' ? json_decode($heroSlidesRaw, true) : null;
        $heroSlides = is_array($decodedHeroSlides)
            ? array_values(array_filter(array_map('strval', $decodedHeroSlides), static fn (string $p): bool => $p !== ''))
            : [];

        if ($heroSlides === [] && $heroPath !== '') {
            $heroSlides = [$heroPath];
        }

        $heroSlideUrls = array_values(array_filter(array_map(
            static fn (string $p): ?string => PublicStorage::url($p),
            $heroSlides
        )));
        $loginBgPath = (string) $this->get('branding.login_bg_path', '');
        $defaultEventBannerPath = (string) $this->get('branding.default_event_banner_path', '');

        $defaultLogoUrl = asset('images/st-cecilia-pyc-logo.png');

        return [
            'organization_name' => (string) $this->get('organization.name', config('pyc.organization.name')),
            'short_name' => (string) $this->get('organization.short_name', config('pyc.organization.short_name')),
            'parish_name' => (string) $this->get('organization.parish_name', config('pyc.organization.parish_name')),
            'tagline' => (string) $this->get('branding.tagline', config('pyc.branding.tagline')),
            'primary_color' => $this->sanitizeHexColor((string) $this->get('branding.primary_color', config('pyc.branding.primary_color')), '#0F2D59'),
            'accent_color' => $this->sanitizeHexColor((string) $this->get('branding.accent_color', config('pyc.branding.accent_color')), '#F5C542'),
            'contact_email' => (string) $this->get('branding.contact_email', config('pyc.branding.contact_email')),
            'contact_phone' => (string) $this->get('branding.contact_phone', config('pyc.branding.contact_phone')),
            'address' => (string) $this->get('branding.address', config('pyc.branding.address')),
            'meeting_time' => (string) $this->get('branding.meeting_time', 'Sundays • 1:15 PM'),
            'facebook_url' => (string) $this->get('branding.facebook_url', ''),
            'instagram_url' => (string) $this->get('branding.instagram_url', ''),
            'youtube_url' => (string) $this->get('branding.youtube_url', ''),
            'tiktok_url' => (string) $this->get('branding.tiktok_url', ''),
            'x_url' => (string) $this->get('branding.x_url', ''),
            'currency' => (string) $this->get('organization.currency', config('pyc.organization.currency', 'GHS')),
            'timezone' => (string) $this->get('organization.timezone', config('pyc.organization.timezone', 'Africa/Accra')),
            'logo_path' => $logoPath,
            'logo_url' => $logoPath !== '' ? PublicStorage::url($logoPath) : $defaultLogoUrl,
            'logo_data_uri' => $this->resolveLogoDataUri($logoPath),
            'favicon_path' => $faviconPath,
            'favicon_url' => $faviconPath !== '' ? PublicStorage::url($faviconPath) : $defaultLogoUrl,
            'hero_image_path' => $heroPath,
            'hero_image_url' => $heroSlideUrls[0] ?? ($heroPath !== '' ? PublicStorage::url($heroPath) : null),
            'hero_slides' => $heroSlides,
            'hero_slide_urls' => $heroSlideUrls,
            'login_bg_path' => $loginBgPath,
            'login_bg_url' => $loginBgPath !== '' ? PublicStorage::url($loginBgPath) : null,
            'default_event_banner_path' => $defaultEventBannerPath,
            'default_event_banner_url' => $defaultEventBannerPath !== '' ? PublicStorage::url($defaultEventBannerPath) : null,
        ];
    }

    private function sanitizeHexColor(string $color, string $fallback): string
    {
        return preg_match('/^#[0-9A-Fa-f]{6}$/', trim($color)) === 1
            ? strtoupper(trim($color))
            : $fallback;
    }

    private function resolveLogoDataUri(string $logoPath): string
    {
        $cleanPath = ltrim($logoPath, '/\\');
        $allowedMimes = ['image/png', 'image/jpeg', 'image/webp', 'image/gif'];

        if ($cleanPath !== '' && ! str_contains($cleanPath, '..')) {
            try {
                if (PublicStorage::disk()->exists($cleanPath)) {
                    $bytes = PublicStorage::disk()->get($cleanPath);
                    $imageInfo = is_string($bytes) && $bytes !== '' ? @getimagesizefromstring($bytes) : false;

                    if (is_array($imageInfo) && in_array($imageInfo['mime'] ?? '', $allowedMimes, true)) {
                        return 'data:'.$imageInfo['mime'].';base64,'.base64_encode($bytes);
                    }
                }
            } catch (\Throwable) {
                // Fall back to official built-in St. Cecilia PYC logo
            }
        }

        $builtinChurchLogo = public_path('images/st-cecilia-pyc-logo.png');
        if (is_file($builtinChurchLogo)) {
            $bytes = @file_get_contents($builtinChurchLogo);
            if (is_string($bytes) && $bytes !== '') {
                return 'data:image/png;base64,'.base64_encode($bytes);
            }
        }

        $svg = <<<'SVG'
<svg xmlns="http://www.w3.org/2000/svg" viewBox="0 0 80 72" width="80" height="72">
  <rect width="80" height="72" rx="14" fill="#0F2D59"/>
  <path d="M12 60C28 54 52 54 68 60" stroke="#FBBF24" stroke-width="3" stroke-linecap="round"/>
  <rect x="37" y="8" width="6" height="44" rx="3" fill="#FBBF24"/>
  <rect x="25" y="19" width="30" height="6" rx="3" fill="#FDE047"/>
  <circle cx="23" cy="33" r="4.8" fill="#38BDF8"/>
  <path d="M13 28C18 33 23 38 33 36L29 53L21 61M26 50L16 59" stroke="#38BDF8" stroke-width="4.2" stroke-linecap="round" stroke-linejoin="round" fill="none"/>
  <circle cx="57" cy="33" r="4.8" fill="#4ADE80"/>
  <path d="M67 28C62 33 57 38 47 36L51 53L59 61M54 50L64 59" stroke="#4ADE80" stroke-width="4.2" stroke-linecap="round" stroke-linejoin="round" fill="none"/>
</svg>
SVG;

        return 'data:image/svg+xml;base64,'.base64_encode($svg);
    }

    /**
     * Apply persisted operational, finance, security, and liturgical overrides into runtime config.
     */
    public function applyRuntimeConfig(): void
    {
        try {
            $all = $this->all();
            if ($all === []) {
                return;
            }

            $intMap = [
                'finance.monthly_dues_pesewas' => 'pyc.finance.monthly_dues_pesewas',
                'finance.max_single_cash_pesewas' => 'pyc.finance.max_single_cash_pesewas',
                'membership.invitation_ttl_hours' => 'pyc.membership.invitation_ttl_hours',
                'security.idle_timeout_minutes' => 'pyc.security.idle_timeout_minutes',
                'security.idle_countdown_seconds' => 'pyc.security.idle_countdown_seconds',
            ];
            foreach ($intMap as $settingKey => $configKey) {
                if (array_key_exists($settingKey, $all) && $all[$settingKey] !== null && $all[$settingKey] !== '') {
                    config([$configKey => (int) $all[$settingKey]]);
                }
            }

            $boolMap = [
                'finance.allow_partial_payments' => 'pyc.finance.allow_partial_payments',
                'finance.allow_advance_payments' => 'pyc.finance.allow_advance_payments',
                'membership.require_approval' => 'pyc.membership.require_approval',
                'security.enforce_admin_2fa' => 'pyc.security.enforce_admin_2fa',
                'events.birthday_celebration_enabled' => 'pyc.events.birthday_celebration_enabled',
            ];
            foreach ($boolMap as $settingKey => $configKey) {
                if (array_key_exists($settingKey, $all) && $all[$settingKey] !== null && $all[$settingKey] !== '') {
                    config([$configKey => filter_var($all[$settingKey], FILTER_VALIDATE_BOOLEAN)]);
                }
            }

            $strMap = [
                'organization.reference_prefix' => 'pyc.organization.reference_prefix',
                'liturgical.default_bible_translation' => 'pyc.liturgical.default_bible_translation',
            ];
            foreach ($strMap as $settingKey => $configKey) {
                if (! empty($all[$settingKey])) {
                    config([$configKey => trim((string) $all[$settingKey])]);
                }
            }
        } catch (\Throwable) {
            // Never block boot if cache/database is unavailable during early artisan commands
        }
    }

    private function tableReady(): bool
    {
        try {
            return Schema::hasTable('system_settings');
        } catch (\Throwable) {
            return false;
        }
    }
}
