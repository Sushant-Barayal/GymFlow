<?php

namespace App\Services;

use Illuminate\Support\Facades\Http;

class EsewaPaymentService
{
    /**
     * @return array{method: string, url: string, payload: array<string, string>}
     */
    public function buildCheckoutPayload(string $amount, string $transactionUuid): array
    {
        $signedFieldNames = (string) config('services.esewa.signed_field_names', 'total_amount,transaction_uuid,product_code');

        $payload = [
            'amount' => $amount,
            'tax_amount' => '0',
            'total_amount' => $amount,
            'transaction_uuid' => $transactionUuid,
            'product_code' => (string) config('services.esewa.product_code'),
            'product_service_charge' => '0',
            'product_delivery_charge' => '0',
            'success_url' => (string) config('services.esewa.success_url'),
            'failure_url' => (string) config('services.esewa.failure_url'),
            'signed_field_names' => $signedFieldNames,
        ];

        $payload['signature'] = $this->generateSignature($payload, $signedFieldNames);

        return [
            'method' => 'POST',
            'url' => (string) config('services.esewa.form_url'),
            'payload' => $payload,
        ];
    }

    /**
     * @param  array<string, mixed>  $values
     */
    public function generateSignature(array $values, string $signedFieldNames): string
    {
        $signedFields = collect(explode(',', $signedFieldNames))
            ->map(static fn (string $field): string => trim($field))
            ->filter(static fn (string $field): bool => $field !== '')
            ->values();

        $message = $signedFields
            ->map(function (string $field) use ($values): string {
                return $field.'='.(string) ($values[$field] ?? '');
            })
            ->implode(',');

        $secretKey = (string) config('services.esewa.secret_key');

        return base64_encode(hash_hmac('sha256', $message, $secretKey, true));
    }

    /**
     * @return array<string, mixed>|null
     */
    public function decodeCallbackData(?string $encodedData): ?array
    {
        if ($encodedData === null || trim($encodedData) === '') {
            return null;
        }

        $normalized = str_replace(' ', '+', trim($encodedData));
        $decoded = base64_decode($normalized, true);

        if ($decoded === false) {
            return null;
        }

        $payload = json_decode($decoded, true);

        return is_array($payload) ? $payload : null;
    }

    /**
     * @param  array<string, mixed>  $callbackData
     */
    public function validateCallbackSignature(array $callbackData): bool
    {
        $signedFieldNames = (string) ($callbackData['signed_field_names'] ?? '');
        $signature = (string) ($callbackData['signature'] ?? '');

        if ($signedFieldNames === '' || $signature === '') {
            return false;
        }

        $generated = $this->generateSignature($callbackData, $signedFieldNames);

        return hash_equals($signature, $generated);
    }

    /**
     * @return array{ok: bool, data: array<string, mixed>, status: int, error: string|null}
     */
    public function queryTransactionStatus(string $totalAmount, string $transactionUuid): array
    {
        $response = Http::acceptJson()
            ->timeout(15)
            ->get((string) config('services.esewa.status_url'), [
                'product_code' => (string) config('services.esewa.product_code'),
                'total_amount' => $totalAmount,
                'transaction_uuid' => $transactionUuid,
            ]);

        $payload = $response->json();

        return [
            'ok' => $response->successful() && is_array($payload),
            'data' => is_array($payload) ? $payload : [],
            'status' => $response->status(),
            'error' => $response->successful() ? null : $response->body(),
        ];
    }
}
