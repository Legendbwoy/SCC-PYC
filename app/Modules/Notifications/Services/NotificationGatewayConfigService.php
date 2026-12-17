<?php

declare(strict_types=1);

namespace App\Modules\Notifications\Services;

use App\Models\User;
use App\Modules\Notifications\Models\GatewayCredential;
use App\Support\Shared\SystemSettingService;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Schema;

class NotificationGatewayConfigService
{
    public const GROUP = 'notifications_gateway';

    public function __construct(
        private readonly SystemSettingService $settingService,
    ) {}

    /**
     * @return array<string, mixed>
     */
    public function currentConfig(): array
    {
        $envSmsToken = (string) config('notifications.sms.generic_http.api_token', '');
        $envSmsBasicPass = (string) config('notifications.sms.generic_http.basic_password', '');
        $envMailPass = (string) config('mail.mailers.smtp.password', '');
        $envPaystackSecret = (string) config('pyc.payments.paystack.secret_key', '');
        $envPaystackWebhook = (string) config('pyc.payments.paystack.webhook_secret', '');
        $envHubtelSecret = (string) config('pyc.payments.hubtel.api_secret', '');

        $hasSmsToken = GatewayCredential::hasSecret('notifications_gateway.sms_api_token');
        $hasSmsBasicPass = GatewayCredential::hasSecret('notifications_gateway.sms_basic_password');
        $hasMailPass = GatewayCredential::hasSecret('notifications_gateway.mail_password');
        $hasPaystackSecret = GatewayCredential::hasSecret('payment_gateway.paystack_secret_key');
        $hasPaystackWebhook = GatewayCredential::hasSecret('payment_gateway.paystack_webhook_secret');
        $hasHubtelSecret = GatewayCredential::hasSecret('payment_gateway.hubtel_api_secret');

        return [
            'sms_enabled' => $this->boolSetting('notifications_gateway.sms_enabled', (bool) config('notifications.sms.enabled', true)),
            'sms_endpoint' => (string) $this->settingService->get('notifications_gateway.sms_endpoint', (string) config('notifications.sms.generic_http.endpoint', '')),
            'sms_method' => (string) $this->settingService->get('notifications_gateway.sms_method', (string) config('notifications.sms.generic_http.method', 'POST')),
            'sms_auth_type' => (string) $this->settingService->get('notifications_gateway.sms_auth_type', (string) config('notifications.sms.generic_http.auth_type', 'bearer')),
            'sms_auth_header_name' => (string) $this->settingService->get('notifications_gateway.sms_auth_header_name', (string) config('notifications.sms.generic_http.auth_header_name', 'X-API-Key')),
            'sms_basic_username' => (string) $this->settingService->get('notifications_gateway.sms_basic_username', (string) config('notifications.sms.generic_http.basic_username', '')),
            'sms_sender_id' => (string) $this->settingService->get('notifications_gateway.sms_sender_id', (string) config('notifications.sms.generic_http.sender_id', 'SCC-PYC')),
            'sms_encoding' => (string) $this->settingService->get('notifications_gateway.sms_encoding', (string) config('notifications.sms.generic_http.encoding', 'json')),
            'sms_recipient_field' => (string) $this->settingService->get('notifications_gateway.sms_recipient_field', (string) config('notifications.sms.generic_http.fields.recipient', 'to')),
            'sms_message_field' => (string) $this->settingService->get('notifications_gateway.sms_message_field', (string) config('notifications.sms.generic_http.fields.message', 'message')),
            'sms_sender_field' => (string) $this->settingService->get('notifications_gateway.sms_sender_field', (string) config('notifications.sms.generic_http.fields.sender', 'sender')),
            'has_sms_api_token' => $hasSmsToken || $envSmsToken !== '',
            'has_sms_basic_password' => $hasSmsBasicPass || $envSmsBasicPass !== '',

            'email_enabled' => $this->boolSetting('notifications_gateway.email_enabled', (bool) config('notifications.email.enabled', true)),
            'mail_mailer' => (string) $this->settingService->get('notifications_gateway.mail_mailer', (string) config('notifications.email.mailer', config('mail.default', 'smtp'))),
            'mail_host' => (string) $this->settingService->get('notifications_gateway.mail_host', (string) config('mail.mailers.smtp.host', '127.0.0.1')),
            'mail_port' => (string) $this->settingService->get('notifications_gateway.mail_port', (string) config('mail.mailers.smtp.port', '587')),
            'mail_scheme' => (string) $this->settingService->get('notifications_gateway.mail_scheme', (string) (config('mail.mailers.smtp.scheme') ?? '')),
            'mail_username' => (string) $this->settingService->get('notifications_gateway.mail_username', (string) config('mail.mailers.smtp.username', '')),
            'mail_from_address' => (string) $this->settingService->get('notifications_gateway.mail_from_address', (string) config('mail.from.address', '')),
            'mail_from_name' => (string) $this->settingService->get('notifications_gateway.mail_from_name', (string) config('mail.from.name', config('app.name'))),
            'mail_reply_to' => (string) $this->settingService->get('notifications_gateway.mail_reply_to', (string) config('notifications.email.reply_to', '')),
            'has_mail_password' => $hasMailPass || $envMailPass !== '',

            'paystack_enabled' => $this->boolSetting('payment_gateway.paystack_enabled', (bool) config('pyc.payments.paystack_enabled', true)),
            'paystack_public_key' => (string) $this->settingService->get('payment_gateway.paystack_public_key', (string) config('pyc.payments.paystack.public_key', '')),
            'paystack_base_url' => (string) $this->settingService->get('payment_gateway.paystack_base_url', (string) config('pyc.payments.paystack.base_url', 'https://api.paystack.co')),
            'has_paystack_secret_key' => $hasPaystackSecret || $envPaystackSecret !== '',
            'has_paystack_webhook_secret' => $hasPaystackWebhook || $envPaystackWebhook !== '',

            'active_payment_gateway' => (string) $this->settingService->get('payment_gateway.active_gateway', (string) config('pyc.payments.gateway', 'paystack')),
            'hubtel_enabled' => $this->boolSetting('payment_gateway.hubtel_enabled', (bool) config('pyc.payments.hubtel.enabled', true)),
            'hubtel_api_id' => (string) $this->settingService->get('payment_gateway.hubtel_api_id', (string) config('pyc.payments.hubtel.api_id', '')),
            'hubtel_merchant_account' => (string) $this->settingService->get('payment_gateway.hubtel_merchant_account', (string) config('pyc.payments.hubtel.merchant_account', '')),
            'hubtel_base_url' => (string) $this->settingService->get('payment_gateway.hubtel_base_url', (string) config('pyc.payments.hubtel.base_url', 'https://payproxyapi.hubtel.com')),
            'hubtel_status_base_url' => (string) $this->settingService->get('payment_gateway.hubtel_status_base_url', (string) config('pyc.payments.hubtel.status_base_url', 'https://api-txnstatus.hubtel.com')),
            'has_hubtel_api_secret' => $hasHubtelSecret || $envHubtelSecret !== '',
        ];
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function saveSmsConfig(array $data, User $actor): void
    {
        $pairs = [
            'notifications_gateway.sms_enabled' => ['val' => ! empty($data['sms_enabled']) ? '1' : '0', 'type' => 'boolean'],
            'notifications_gateway.sms_endpoint' => ['val' => trim((string) ($data['sms_endpoint'] ?? '')), 'type' => 'string'],
            'notifications_gateway.sms_method' => ['val' => strtoupper((string) ($data['sms_method'] ?? 'POST')), 'type' => 'string'],
            'notifications_gateway.sms_auth_type' => ['val' => (string) ($data['sms_auth_type'] ?? 'bearer'), 'type' => 'string'],
            'notifications_gateway.sms_auth_header_name' => ['val' => trim((string) ($data['sms_auth_header_name'] ?? 'X-API-Key')), 'type' => 'string'],
            'notifications_gateway.sms_basic_username' => ['val' => trim((string) ($data['sms_basic_username'] ?? '')), 'type' => 'string'],
            'notifications_gateway.sms_sender_id' => ['val' => trim((string) ($data['sms_sender_id'] ?? 'SCC-PYC')), 'type' => 'string'],
            'notifications_gateway.sms_encoding' => ['val' => (string) ($data['sms_encoding'] ?? 'json'), 'type' => 'string'],
            'notifications_gateway.sms_recipient_field' => ['val' => trim((string) ($data['sms_recipient_field'] ?? 'to')), 'type' => 'string'],
            'notifications_gateway.sms_message_field' => ['val' => trim((string) ($data['sms_message_field'] ?? 'message')), 'type' => 'string'],
            'notifications_gateway.sms_sender_field' => ['val' => trim((string) ($data['sms_sender_field'] ?? 'sender')), 'type' => 'string'],
        ];

        foreach ($pairs as $key => $meta) {
            $this->settingService->set(
                key: $key,
                value: $meta['val'],
                group: self::GROUP,
                type: $meta['type'],
                isPublic: false,
                actor: $actor,
            );
        }

        if (! empty($data['clear_sms_api_token'])) {
            GatewayCredential::setSecret('notifications_gateway.sms_api_token', '', $actor);
        } elseif (! empty($data['sms_api_token'])) {
            GatewayCredential::setSecret('notifications_gateway.sms_api_token', (string) $data['sms_api_token'], $actor);
        }

        if (! empty($data['clear_sms_basic_password'])) {
            GatewayCredential::setSecret('notifications_gateway.sms_basic_password', '', $actor);
        } elseif (! empty($data['sms_basic_password'])) {
            GatewayCredential::setSecret('notifications_gateway.sms_basic_password', (string) $data['sms_basic_password'], $actor);
        }

        $this->applyRuntimeConfig();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function saveEmailConfig(array $data, User $actor): void
    {
        $pairs = [
            'notifications_gateway.email_enabled' => ['val' => ! empty($data['email_enabled']) ? '1' : '0', 'type' => 'boolean'],
            'notifications_gateway.mail_mailer' => ['val' => (string) ($data['mail_mailer'] ?? 'smtp'), 'type' => 'string'],
            'notifications_gateway.mail_host' => ['val' => trim((string) ($data['mail_host'] ?? '')), 'type' => 'string'],
            'notifications_gateway.mail_port' => ['val' => (string) ((int) ($data['mail_port'] ?? 587)), 'type' => 'integer'],
            'notifications_gateway.mail_scheme' => ['val' => trim((string) ($data['mail_scheme'] ?? '')), 'type' => 'string'],
            'notifications_gateway.mail_username' => ['val' => trim((string) ($data['mail_username'] ?? '')), 'type' => 'string'],
            'notifications_gateway.mail_from_address' => ['val' => trim((string) ($data['mail_from_address'] ?? '')), 'type' => 'string'],
            'notifications_gateway.mail_from_name' => ['val' => trim((string) ($data['mail_from_name'] ?? '')), 'type' => 'string'],
            'notifications_gateway.mail_reply_to' => ['val' => trim((string) ($data['mail_reply_to'] ?? '')), 'type' => 'string'],
        ];

        foreach ($pairs as $key => $meta) {
            $this->settingService->set(
                key: $key,
                value: $meta['val'],
                group: self::GROUP,
                type: $meta['type'],
                isPublic: false,
                actor: $actor,
            );
        }

        if (! empty($data['clear_mail_password'])) {
            GatewayCredential::setSecret('notifications_gateway.mail_password', '', $actor);
        } elseif (! empty($data['mail_password'])) {
            GatewayCredential::setSecret('notifications_gateway.mail_password', (string) $data['mail_password'], $actor);
        }

        $this->applyRuntimeConfig();
        Mail::purge('smtp');
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function savePaystackConfig(array $data, User $actor): void
    {
        $pairs = [
            'payment_gateway.paystack_enabled' => ['val' => ! empty($data['paystack_enabled']) ? '1' : '0', 'type' => 'boolean'],
            'payment_gateway.paystack_public_key' => ['val' => trim((string) ($data['paystack_public_key'] ?? '')), 'type' => 'string'],
            'payment_gateway.paystack_base_url' => ['val' => rtrim(trim((string) ($data['paystack_base_url'] ?? 'https://api.paystack.co')), '/'), 'type' => 'string'],
        ];

        foreach ($pairs as $key => $meta) {
            $this->settingService->set(
                key: $key,
                value: $meta['val'],
                group: 'payment_gateway',
                type: $meta['type'],
                isPublic: false,
                actor: $actor,
            );
        }

        if (! empty($data['clear_paystack_secret_key'])) {
            GatewayCredential::setSecret('payment_gateway.paystack_secret_key', '', $actor);
        } elseif (! empty($data['paystack_secret_key'])) {
            GatewayCredential::setSecret('payment_gateway.paystack_secret_key', (string) $data['paystack_secret_key'], $actor);
        }

        if (! empty($data['clear_paystack_webhook_secret'])) {
            GatewayCredential::setSecret('payment_gateway.paystack_webhook_secret', '', $actor);
        } elseif (! empty($data['paystack_webhook_secret'])) {
            GatewayCredential::setSecret('payment_gateway.paystack_webhook_secret', (string) $data['paystack_webhook_secret'], $actor);
        }

        $this->applyRuntimeConfig();
    }

    /**
     * @param  array<string, mixed>  $data
     */
    public function saveHubtelConfig(array $data, User $actor): void
    {
        $gateway = strtolower((string) ($data['active_payment_gateway'] ?? 'hubtel'));
        if (! in_array($gateway, ['paystack', 'hubtel'], true)) {
            $gateway = 'paystack';
        }

        $pairs = [
            'payment_gateway.active_gateway' => ['val' => $gateway, 'type' => 'string'],
            'payment_gateway.hubtel_enabled' => ['val' => ! empty($data['hubtel_enabled']) ? '1' : '0', 'type' => 'boolean'],
            'payment_gateway.hubtel_api_id' => ['val' => trim((string) ($data['hubtel_api_id'] ?? '')), 'type' => 'string'],
            'payment_gateway.hubtel_merchant_account' => ['val' => trim((string) ($data['hubtel_merchant_account'] ?? '')), 'type' => 'string'],
            'payment_gateway.hubtel_base_url' => ['val' => rtrim(trim((string) ($data['hubtel_base_url'] ?? 'https://payproxyapi.hubtel.com')), '/'), 'type' => 'string'],
            'payment_gateway.hubtel_status_base_url' => ['val' => rtrim(trim((string) ($data['hubtel_status_base_url'] ?? 'https://api-txnstatus.hubtel.com')), '/'), 'type' => 'string'],
        ];

        foreach ($pairs as $key => $meta) {
            $this->settingService->set(
                key: $key,
                value: $meta['val'],
                group: 'payment_gateway',
                type: $meta['type'],
                isPublic: false,
                actor: $actor,
            );
        }

        if (! empty($data['clear_hubtel_api_secret'])) {
            GatewayCredential::setSecret('payment_gateway.hubtel_api_secret', '', $actor);
        } elseif (! empty($data['hubtel_api_secret'])) {
            GatewayCredential::setSecret('payment_gateway.hubtel_api_secret', (string) $data['hubtel_api_secret'], $actor);
        }

        $this->applyRuntimeConfig();
    }

    public function applyRuntimeConfig(): void
    {
        try {
            if (! Schema::hasTable('system_settings')) {
                return;
            }

            $all = $this->settingService->all();
            $secrets = GatewayCredential::allDecrypted();
            if ($all === [] && $secrets === []) {
                return;
            }

            $this->applyIfPresent($all, 'notifications_gateway.sms_enabled', fn ($v) => config(['notifications.sms.enabled' => filter_var($v, FILTER_VALIDATE_BOOLEAN)]));
            $this->applyIfPresent($all, 'notifications_gateway.sms_endpoint', fn ($v) => config(['notifications.sms.generic_http.endpoint' => (string) $v]));
            $this->applyIfPresent($all, 'notifications_gateway.sms_method', fn ($v) => config(['notifications.sms.generic_http.method' => (string) $v]));
            $this->applyIfPresent($all, 'notifications_gateway.sms_auth_type', fn ($v) => config(['notifications.sms.generic_http.auth_type' => (string) $v]));
            $this->applyIfPresent($all, 'notifications_gateway.sms_auth_header_name', fn ($v) => config(['notifications.sms.generic_http.auth_header_name' => (string) $v]));
            $this->applyIfPresent($all, 'notifications_gateway.sms_basic_username', fn ($v) => config(['notifications.sms.generic_http.basic_username' => (string) $v]));
            $this->applyIfPresent($all, 'notifications_gateway.sms_sender_id', fn ($v) => config(['notifications.sms.generic_http.sender_id' => (string) $v]));
            $this->applyIfPresent($all, 'notifications_gateway.sms_encoding', fn ($v) => config(['notifications.sms.generic_http.encoding' => (string) $v]));
            $this->applyIfPresent($all, 'notifications_gateway.sms_recipient_field', fn ($v) => config(['notifications.sms.generic_http.fields.recipient' => (string) $v]));
            $this->applyIfPresent($all, 'notifications_gateway.sms_message_field', fn ($v) => config(['notifications.sms.generic_http.fields.message' => (string) $v]));
            $this->applyIfPresent($all, 'notifications_gateway.sms_sender_field', fn ($v) => config(['notifications.sms.generic_http.fields.sender' => (string) $v]));

            $this->applyIfPresent($secrets, 'notifications_gateway.sms_api_token', fn ($v) => config(['notifications.sms.generic_http.api_token' => (string) $v]));
            $this->applyIfPresent($secrets, 'notifications_gateway.sms_basic_password', fn ($v) => config(['notifications.sms.generic_http.basic_password' => (string) $v]));

            $this->applyIfPresent($all, 'notifications_gateway.email_enabled', fn ($v) => config(['notifications.email.enabled' => filter_var($v, FILTER_VALIDATE_BOOLEAN)]));
            $this->applyIfPresent($all, 'notifications_gateway.mail_mailer', function ($v): void {
                config([
                    'notifications.email.mailer' => (string) $v,
                    'mail.default' => (string) $v,
                ]);
            });
            $this->applyIfPresent($all, 'notifications_gateway.mail_host', fn ($v) => config(['mail.mailers.smtp.host' => (string) $v]));
            $this->applyIfPresent($all, 'notifications_gateway.mail_port', fn ($v) => config(['mail.mailers.smtp.port' => (int) $v]));

            if (array_key_exists('notifications_gateway.mail_scheme', $all)) {
                $scheme = trim((string) $all['notifications_gateway.mail_scheme']);
                config(['mail.mailers.smtp.scheme' => $scheme !== '' ? $scheme : null]);
            }

            $this->applyIfPresent($all, 'notifications_gateway.mail_username', fn ($v) => config(['mail.mailers.smtp.username' => (string) $v]));
            $this->applyIfPresent($secrets, 'notifications_gateway.mail_password', fn ($v) => config(['mail.mailers.smtp.password' => (string) $v]));
            $this->applyIfPresent($all, 'notifications_gateway.mail_from_address', fn ($v) => config(['mail.from.address' => (string) $v]));
            $this->applyIfPresent($all, 'notifications_gateway.mail_from_name', fn ($v) => config(['mail.from.name' => (string) $v]));
            $this->applyIfPresent($all, 'notifications_gateway.mail_reply_to', fn ($v) => config(['notifications.email.reply_to' => (string) $v]));

            $this->applyIfPresent($all, 'payment_gateway.paystack_enabled', fn ($v) => config(['pyc.payments.paystack_enabled' => filter_var($v, FILTER_VALIDATE_BOOLEAN)]));
            $this->applyIfPresent($all, 'payment_gateway.paystack_public_key', fn ($v) => config(['pyc.payments.paystack.public_key' => (string) $v]));
            $this->applyIfPresent($all, 'payment_gateway.paystack_base_url', fn ($v) => config(['pyc.payments.paystack.base_url' => (string) $v]));
            $this->applyIfPresent($secrets, 'payment_gateway.paystack_secret_key', fn ($v) => config(['pyc.payments.paystack.secret_key' => (string) $v]));
            $this->applyIfPresent($secrets, 'payment_gateway.paystack_webhook_secret', fn ($v) => config(['pyc.payments.paystack.webhook_secret' => (string) $v]));

            $this->applyIfPresent($all, 'payment_gateway.active_gateway', fn ($v) => config(['pyc.payments.gateway' => (string) $v]));
            $this->applyIfPresent($all, 'payment_gateway.hubtel_enabled', fn ($v) => config(['pyc.payments.hubtel.enabled' => filter_var($v, FILTER_VALIDATE_BOOLEAN)]));
            $this->applyIfPresent($all, 'payment_gateway.hubtel_api_id', fn ($v) => config(['pyc.payments.hubtel.api_id' => (string) $v]));
            $this->applyIfPresent($all, 'payment_gateway.hubtel_merchant_account', fn ($v) => config(['pyc.payments.hubtel.merchant_account' => (string) $v]));
            $this->applyIfPresent($all, 'payment_gateway.hubtel_base_url', fn ($v) => config(['pyc.payments.hubtel.base_url' => (string) $v]));
            $this->applyIfPresent($all, 'payment_gateway.hubtel_status_base_url', fn ($v) => config(['pyc.payments.hubtel.status_base_url' => (string) $v]));
            $this->applyIfPresent($secrets, 'payment_gateway.hubtel_api_secret', fn ($v) => config(['pyc.payments.hubtel.api_secret' => (string) $v]));
        } catch (\Throwable) {
            // Safe no-op during early boot or migrations
        }
    }

    /**
     * @param  array<string, mixed>  $all
     * @param  callable(mixed): void  $setter
     */
    private function applyIfPresent(array $all, string $key, callable $setter): void
    {
        if (array_key_exists($key, $all) && $all[$key] !== null && $all[$key] !== '') {
            $setter($all[$key]);
        }
    }

    /**
     * @param  array<string, mixed>  $all
     */
    private function applyEncrypted(array $all, string $key, string $configKey): void
    {
        $raw = (string) ($all[$key] ?? '');
        if ($raw === '') {
            return;
        }

        try {
            config([$configKey => Crypt::decryptString($raw)]);
        } catch (\Throwable) {
            // Ignore undecryptable legacy/rotated values
        }
    }

    private function boolSetting(string $key, bool $default): bool
    {
        $val = $this->settingService->get($key);
        if ($val === null || $val === '') {
            return $default;
        }

        return filter_var($val, FILTER_VALIDATE_BOOLEAN);
    }
}
