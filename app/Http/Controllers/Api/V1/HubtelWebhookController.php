<?php

declare(strict_types=1);

namespace App\Http\Controllers\Api\V1;

use App\Http\Controllers\Controller;
use App\Modules\Payments\Services\PaymentService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Hubtel Online Checkout callback endpoint.
 * Never trusts callback payload directly; always re-verifies server-side via Hubtel Status Check API.
 */
class HubtelWebhookController extends Controller
{
    public function __invoke(Request $request, PaymentService $paymentService): JsonResponse
    {
        $payload = $request->all();
        $reference = trim((string) (
            data_get($payload, 'Data.ClientReference')
            ?? data_get($payload, 'data.clientReference')
            ?? data_get($payload, 'clientReference')
            ?? ''
        ));

        if ($reference === '' || ! preg_match('/^[A-Za-z0-9\-_]{3,64}$/', $reference)) {
            return response()->json([
                'success' => false,
                'message' => 'Missing or invalid Hubtel clientReference.',
            ], 422);
        }

        try {
            $payment = $paymentService->verifyOnlinePayment($reference);

            return response()->json([
                'success' => true,
                'message' => 'Hubtel callback processed.',
                'data' => [
                    'reference' => $payment->reference,
                    'status' => $payment->status->value,
                ],
            ]);
        } catch (\Throwable $exception) {
            return response()->json([
                'success' => false,
                'message' => 'Hubtel callback verification failed: '.$exception->getMessage(),
            ], 422);
        }
    }
}
