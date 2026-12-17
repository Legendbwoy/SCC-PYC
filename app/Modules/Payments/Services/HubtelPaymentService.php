<?php

declare(strict_types=1);

namespace App\Modules\Payments\Services;

use App\Modules\Payments\Contracts\PaymentGatewayInterface;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Hubtel Online Checkout & Transaction Status API client.
 */
class HubtelPaymentService implements PaymentGatewayInterface
{
    private const ALLOWED_CHECKOUT_HOSTS = [
        'pay.hubtel.com',
        'checkout.hubtel.com',
        'payproxyapi.hubtel.com',
        'developers.hubtel.com',
    ];

    public function mode(): string
    {
        if (! (bool) config('pyc.payments.hubtel.enabled', true)) {
            return 'disabled';
        }

        $apiId = trim((string) config('pyc.payments.hubtel.api_id', ''));
        $apiSecret = trim((string) config('pyc.payments.hubtel.api_secret', ''));
        $merchant = trim((string) config('pyc.payments.hubtel.merchant_account', ''));

        if ($apiId === '' || $apiSecret === '' || $merchant === '') {
            return 'unconfigured';
        }

        return str_starts_with($apiSecret, 'sk_test_') || str_contains((string) config('pyc.payments.hubtel.base_url', ''), 'sandbox')
            ? 'test'
            : 'live';
    }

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

        return $scheme === 'https' && (
            in_array($host, self::ALLOWED_CHECKOUT_HOSTS, true)
            || str_ends_with($host, '.hubtel.com')
        );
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
        if (! (bool) config('pyc.payments.hubtel.enabled', true)) {
            throw new RuntimeException('Hubtel online payments are currently disabled.');
        }

        $apiId = trim((string) config('pyc.payments.hubtel.api_id', ''));
        $apiSecret = trim((string) config('pyc.payments.hubtel.api_secret', ''));
        $merchantAccount = trim((string) config('pyc.payments.hubtel.merchant_account', ''));

        if ($apiId === '' || $apiSecret === '' || $merchantAccount === '') {
            throw new RuntimeException('Hubtel API ID, Secret Key, and Collection Account Number must be configured.');
        }

        $baseUrl = rtrim((string) config('pyc.payments.hubtel.base_url', 'https://payproxyapi.hubtel.com'), '/');
        if (! str_starts_with(strtolower($baseUrl), 'https://')) {
            throw new RuntimeException('Hubtel checkout base URL must use HTTPS.');
        }

        $totalAmount = round($amountPesewas / 100, 2);
        $description = trim((string) ($metadata['description'] ?? 'St. Cecilia CYC Contribution')) ?: 'St. Cecilia CYC Contribution';

        $response = Http::withBasicAuth($apiId, $apiSecret)
            ->timeout(20)
            ->withoutRedirecting()
            ->acceptJson()
            ->post("{$baseUrl}/items/initiate", [
                'totalAmount' => $totalAmount,
                'description' => $description,
                'callbackUrl' => route('api.v1.webhooks.hubtel'),
                'returnUrl' => route('member.payments.callback', ['reference' => $reference]),
                'cancellationUrl' => route('member.payments'),
                'merchantAccountNumber' => $merchantAccount,
                'clientReference' => $reference,
                'payeeEmail' => $email,
            ]);

        $json = $response->json();
        $raw = is_array($json) ? $json : [];

        if (! $response->successful()) {
            throw new RuntimeException(
                'Hubtel initialization failed: '.(string) (data_get($raw, 'message') ?? data_get($raw, 'responseCode') ?? "HTTP {$response->status()}")
            );
        }

        $checkoutUrl = (string) (data_get($raw, 'data.checkoutUrl') ?? data_get($raw, 'data.checkoutDirectUrl') ?? '');
        if ($checkoutUrl === '' || ! $this->isSafeCheckoutUrl($checkoutUrl)) {
            throw new RuntimeException('Hubtel returned an invalid or untrusted checkout redirect URL.');
        }

        return [
            'authorization_url' => $checkoutUrl,
            'access_code' => (string) (data_get($raw, 'data.checkoutId') ?? $reference),
            'reference' => (string) (data_get($raw, 'data.clientReference') ?: $reference),
        ];
    }

    /**
     * @return array{verified: bool, status: string, amount_pesewas: int, currency: string, provider_reference: string, raw: array<string, mixed>}
     */
    public function verifyTransaction(string $reference): array
    {
        $apiId = trim((string) config('pyc.payments.hubtel.api_id', ''));
        $apiSecret = trim((string) config('pyc.payments.hubtel.api_secret', ''));
        $merchantAccount = trim((string) config('pyc.payments.hubtel.merchant_account', ''));

        if ($apiId === '' || $apiSecret === '' || $merchantAccount === '') {
            throw new RuntimeException('Hubtel credentials are not configured for server-side verification.');
        }

        $statusBaseUrl = rtrim((string) config('pyc.payments.hubtel.status_base_url', 'https://api-txnstatus.hubtel.com'), '/');
        if (! str_starts_with(strtolower($statusBaseUrl), 'https://')) {
            throw new RuntimeException('Hubtel status base URL must use HTTPS.');
        }

        $response = Http::withBasicAuth($apiId, $apiSecret)
            ->timeout(20)
            ->withoutRedirecting()
            ->acceptJson()
            ->get("{$statusBaseUrl}/transactions/".rawurlencode($merchantAccount).'/status', [
                'clientReference' => $reference,
            ]);

        $json = $response->json();
        $raw = is_array($json) ? $json : [];

        if (! $response->successful()) {
            return [
                'verified' => false,
                'status' => 'failed',
                'amount_pesewas' => 0,
                'currency' => '',
                'provider_reference' => $reference,
                'raw' => $raw,
            ];
        }

        $rawStatus = strtolower((string) (data_get($raw, 'data.status') ?? data_get($raw, 'Data.Status') ?? ''));
        $isPaid = in_array($rawStatus, ['paid', 'success', 'successful'], true);

        $amountDecimal = (float) (data_get($raw, 'data.amount') ?? data_get($raw, 'Data.Amount') ?? 0);
        $amountPesewas = (int) round($amountDecimal * 100);
        $providerId = (string) (
            data_get($raw, 'data.transactionId')
            ?? data_get($raw, 'Data.TransactionId')
            ?? data_get($raw, 'data.externalTransactionId')
            ?? $reference
        );

        return [
            'verified' => $isPaid,
            'status' => $isPaid ? 'success' : ($rawStatus !== '' ? $rawStatus : 'failed'),
            'amount_pesewas' => $amountPesewas,
            'currency' => 'GHS',
            'provider_reference' => $providerId,
            'raw' => $raw,
        ];
    }
}
