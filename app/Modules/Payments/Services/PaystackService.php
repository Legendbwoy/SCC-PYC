<?php

declare(strict_types=1);

namespace App\Modules\Payments\Services;

use App\Modules\Integrations\Contracts\WebhookVerifierInterface;
use App\Modules\Payments\Contracts\PaymentGatewayInterface;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Isolated Paystack REST API client & HMAC-SHA512 webhook signature verifier (Spec Section 7.1, 7.3 & 13.7).
 */
class PaystackService implements PaymentGatewayInterface, WebhookVerifierInterface
{
    private const ALLOWED_CHECKOUT_HOSTS = [
        'checkout.paystack.com',
        'standard.paystack.co',
    ];

    /**
     * Returns current operational mode without exposing any secret key material.
     */
    public function mode(): string
    {
        if (! (bool) config('pyc.payments.paystack_enabled', true)) {
            return 'disabled';
        }

        $secretKey = trim((string) config('pyc.payments.paystack.secret_key', ''));

        if ($secretKey === '') {
            return app()->isProduction() ? 'unconfigured' : 'sandbox';
        }

        return str_starts_with($secretKey, 'sk_live_') ? 'live' : 'test';
    }

    /**
     * Prevents Open Redirect vulnerabilities by strictly validating the target Paystack checkout URL.
     */
    public function isSafeCheckoutUrl(string $url): bool
    {
        if (filter_var($url, FILTER_VALIDATE_URL) === false) {
            return false;
        }

        $parts = parse_url($url);
        if (! is_array($parts)) {
            return false;
        }

        $scheme = strtolower((string) ($parts['scheme'] ?? ''));
        $host = strtolower((string) ($parts['host'] ?? ''));

        if ($scheme === 'https' && in_array($host, self::ALLOWED_CHECKOUT_HOSTS, true)) {
            return true;
        }

        if (! app()->isProduction()) {
            $appHost = strtolower((string) parse_url((string) config('app.url', 'http://localhost'), PHP_URL_HOST));
            $reqHost = request()?->getHost() ? strtolower((string) request()->getHost()) : '';

            if (in_array($scheme, ['http', 'https'], true) && in_array($host, array_filter([$appHost, $reqHost, '127.0.0.1', 'localhost']), true)) {
                return true;
            }
        }

        return false;
    }

    /**
     * @param  array<string, mixed>  $metadata
     * @return array{authorization_url: string, access_code: string, reference: string}
     */
    public function initializeTransaction(
        string $reference,
        string $email,
        int $amountPesewas,
        string $currency = 'GHS',
        array $metadata = [],
    ): array {
        if (! (bool) config('pyc.payments.paystack_enabled', true)) {
            throw new RuntimeException('Online Paystack payments are currently disabled.');
        }

        $secretKey = trim((string) config('pyc.payments.paystack.secret_key', ''));
        $baseUrl = $this->validatedBaseUrl();

        // Local sandbox checkout simulator only when no API key is configured in non-production
        if ($secretKey === '' && ! app()->isProduction()) {
            return [
                'authorization_url' => route('member.payments.sandbox', ['reference' => $reference]),
                'access_code' => 'LOCAL_SANDBOX_'.$reference,
                'reference' => $reference,
            ];
        }

        if ($secretKey === '') {
            throw new RuntimeException('Paystack secret key is not configured.');
        }

        $response = Http::withToken($secretKey)
            ->timeout(20)
            ->withoutRedirecting()
            ->acceptJson()
            ->post("{$baseUrl}/transaction/initialize", [
                'reference' => $reference,
                'email' => $email,
                'amount' => $amountPesewas, // 1 GHS = 100 pesewas (matches Paystack minor unit)
                'currency' => strtoupper($currency),
                'channels' => ['card', 'mobile_money', 'bank_transfer'],
                'callback_url' => route('member.payments.callback'),
                'metadata' => $metadata,
            ]);

        if (! $response->successful() || ! (bool) $response->json('status')) {
            throw new RuntimeException(
                'Paystack initialization failed: '.(string) ($response->json('message') ?? "HTTP {$response->status()}")
            );
        }

        $authUrl = (string) $response->json('data.authorization_url');
        if (! $this->isSafeCheckoutUrl($authUrl)) {
            throw new RuntimeException('Paystack returned an untrusted checkout redirect URL.');
        }

        return [
            'authorization_url' => $authUrl,
            'access_code' => (string) $response->json('data.access_code'),
            'reference' => (string) ($response->json('data.reference') ?: $reference),
        ];
    }

    /**
     * @return array{verified: bool, status: string, amount_pesewas: int, currency: string, provider_reference: string, raw: array<string, mixed>}
     */
    public function verifyTransaction(string $reference): array
    {
        $secretKey = trim((string) config('pyc.payments.paystack.secret_key', ''));

        // Support local non-production sandbox simulator tokens when no live/test Paystack secret key is set
        if ($secretKey === '' && ! app()->isProduction()) {
            /** @var array{status: string, amount_pesewas: int, currency: string, channel: string}|null $sandboxState */
            $sandboxState = Cache::get($this->sandboxCacheKey($reference));

            if (is_array($sandboxState)) {
                $txStatus = strtolower((string) ($sandboxState['status'] ?? 'failed'));

                return [
                    'verified' => $txStatus === 'success',
                    'status' => $txStatus,
                    'amount_pesewas' => (int) ($sandboxState['amount_pesewas'] ?? 0),
                    'currency' => strtoupper((string) ($sandboxState['currency'] ?? 'GHS')),
                    'provider_reference' => 'PS_SANDBOX_'.$reference,
                    'raw' => [
                        'sandbox' => true,
                        'channel' => $sandboxState['channel'] ?? 'mobile_money',
                    ],
                ];
            }
        }

        if ($secretKey === '') {
            throw new RuntimeException('Paystack secret key is not configured for server-side verification.');
        }

        $baseUrl = $this->validatedBaseUrl();

        $response = Http::withToken($secretKey)
            ->timeout(20)
            ->withoutRedirecting()
            ->acceptJson()
            ->get("{$baseUrl}/transaction/verify/".rawurlencode($reference));

        $json = $response->json();
        $raw = is_array($json) ? $json : [];

        if (! $response->successful() || ! (bool) data_get($raw, 'status')) {
            return [
                'verified' => false,
                'status' => 'failed',
                'amount_pesewas' => 0,
                'currency' => '',
                'provider_reference' => $reference,
                'raw' => $raw,
            ];
        }

        $txStatus = strtolower((string) data_get($raw, 'data.status', ''));
        $amountPesewas = (int) data_get($raw, 'data.amount', 0);
        $currency = strtoupper((string) data_get($raw, 'data.currency', ''));
        $providerId = (string) (data_get($raw, 'data.id') ?: data_get($raw, 'data.reference', $reference));

        return [
            'verified' => $txStatus === 'success',
            'status' => $txStatus,
            'amount_pesewas' => $amountPesewas,
            'currency' => $currency,
            'provider_reference' => $providerId,
            'raw' => $raw,
        ];
    }

    public function recordSandboxDecision(string $reference, int $amountPesewas, string $currency, string $status, string $channel = 'mobile_money'): void
    {
        if (app()->isProduction()) {
            throw new RuntimeException('Local Paystack sandbox simulator is strictly disabled in production.');
        }

        Cache::put($this->sandboxCacheKey($reference), [
            'status' => $status,
            'amount_pesewas' => $amountPesewas,
            'currency' => strtoupper($currency),
            'channel' => $channel,
        ], now()->addMinutes(15));
    }

    public function verifySignature(string $payload, string $signature): bool
    {
        $secret = trim((string) (
            config('pyc.payments.paystack.webhook_secret')
            ?: config('pyc.payments.paystack.secret_key', '')
        ));

        if ($secret === '' || trim($signature) === '') {
            return false;
        }

        $expected = hash_hmac('sha512', $payload, $secret);

        return hash_equals($expected, trim($signature));
    }

    private function sandboxCacheKey(string $reference): string
    {
        return 'pyc.paystack_sandbox.'.preg_replace('/[^A-Za-z0-9\-_]/', '', $reference);
    }

    private function validatedBaseUrl(): string
    {
        $baseUrl = rtrim((string) config('pyc.payments.paystack.base_url', 'https://api.paystack.co'), '/');
        $parts = parse_url($baseUrl);

        if (! is_array($parts) || strtolower((string) ($parts['scheme'] ?? '')) !== 'https') {
            throw new RuntimeException('Paystack API base URL must use HTTPS.');
        }

        $host = strtolower((string) ($parts['host'] ?? ''));
        if (app()->isProduction() && $host !== 'api.paystack.co') {
            throw new RuntimeException('Untrusted Paystack API host in production.');
        }

        return $baseUrl;
    }
}
