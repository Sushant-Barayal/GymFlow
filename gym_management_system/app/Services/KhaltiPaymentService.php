<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class KhaltiPaymentService
{
    /**
     * @param  array<string, mixed>  $customerInfo
     * @return array{method: string, url: string, payload: array<string, mixed>}
     */
    public function buildCheckoutPayload(string $amount, string $purchaseOrderId, string $purchaseOrderName, array $customerInfo = []): array
    {
        $payload = [
            'return_url' => (string) config('services.khalti.return_url'),
            'website_url' => (string) config('services.khalti.website_url', config('app.url')),
            'amount' => $this->toPaisa($amount),
            'purchase_order_id' => $purchaseOrderId,
            'purchase_order_name' => trim($purchaseOrderName) !== '' ? $purchaseOrderName : 'Membership payment',
        ];

        if ($customerInfo !== []) {
            $payload['customer_info'] = $customerInfo;
        }

        $merchantUsername = trim((string) config('services.khalti.merchant_username', ''));
        $merchantExtra = trim((string) config('services.khalti.merchant_extra', ''));

        if ($merchantUsername !== '') {
            $payload['merchant_username'] = $merchantUsername;
        }

        if ($merchantExtra !== '') {
            $payload['merchant_extra'] = $merchantExtra;
        }

        return [
            'method' => 'POST',
            'url' => (string) config('services.khalti.initiate_url'),
            'payload' => $payload,
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array{ok: bool, data: array<string, mixed>, status: int, error: string|null, raw_body: string|null}
     */
    public function initiatePayment(array $payload): array
    {
        $response = $this->authorizedRequest()
            ->asJson()
            ->post((string) config('services.khalti.initiate_url'), $payload);

        $responsePayload = $response->json();
        $data = is_array($responsePayload) ? $responsePayload : [];
        $hasCheckoutFields = isset($data['payment_url'], $data['pidx']);

        $error = null;
        $rawBody = null;

        if (! is_array($responsePayload)) {
            $error = 'Gateway returned a non-JSON response.';

            $body = trim($response->body());
            $rawBody = $body !== '' ? Str::limit($body, 1500, '...') : null;
        } elseif (! $response->successful()) {
            $error = (string) ($data['detail'] ?? $data['message'] ?? $response->body());
        } elseif (! $hasCheckoutFields) {
            $error = 'Gateway response is missing required checkout fields.';
        }

        return [
            'ok' => $response->successful() && $hasCheckoutFields,
            'data' => $data,
            'status' => $response->status(),
            'error' => $error,
            'raw_body' => $rawBody,
        ];
    }

    /**
     * @return array{ok: bool, data: array<string, mixed>, status: int, error: string|null}
     */
    public function queryTransactionStatus(string $pidx): array
    {
        $response = $this->authorizedRequest()
            ->asJson()
            ->post((string) config('services.khalti.lookup_url'), [
                'pidx' => $pidx,
            ]);

        $responsePayload = $response->json();
        $data = is_array($responsePayload) ? $responsePayload : [];
        $statusText = (string) ($data['status'] ?? '');

        $isKnownFailureLookup = $response->status() === 400
            && in_array($statusText, ['Expired', 'User canceled'], true)
            && isset($data['pidx']);

        return [
            'ok' => ($response->successful() || $isKnownFailureLookup) && $data !== [],
            'data' => $data,
            'status' => $response->status(),
            'error' => ($response->successful() || $isKnownFailureLookup) ? null : $response->body(),
        ];
    }

    public function toPaisa(string $amount): int
    {
        return (int) round(((float) $amount) * 100);
    }

    public function fromPaisa(int|string|null $paisa): string
    {
        return number_format(((int) $paisa) / 100, 2, '.', '');
    }

    protected function authorizedRequest()
    {
        return Http::acceptJson()
            ->timeout(20)
            ->withHeaders([
                'Authorization' => 'Key '.trim((string) config('services.khalti.secret_key')),
            ]);
    }
}