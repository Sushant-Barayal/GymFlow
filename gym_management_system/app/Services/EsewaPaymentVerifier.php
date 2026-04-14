<?php

namespace App\Services;

use App\Models\Payment;

class EsewaPaymentVerifier
{
    public function __construct(
        protected EsewaPaymentService $gateway,
    ) {
    }

    /**
     * @param  array<string, mixed>|null  $callbackData
     * @return array{ok: bool, message: string, http_status: int, payment: Payment, esewa_status: string|null, error: string|null}
     */
    public function verify(Payment $payment, ?array $callbackData = null, string $source = 'manual'): array
    {
        $statusResult = $this->gateway->queryTransactionStatus(
            $this->normalizeAmount((string) $payment->amount),
            (string) $payment->reference
        );

        if (! $statusResult['ok']) {
            $this->appendTimeline($payment, 'status_check_failed', [
                'source' => $source,
                'error' => $statusResult['error'],
                'http_status' => $statusResult['status'],
            ]);

            return [
                'ok' => false,
                'message' => 'Unable to verify eSewa payment status right now.',
                'http_status' => 502,
                'payment' => $payment->fresh(),
                'esewa_status' => null,
                'error' => $statusResult['error'],
            ];
        }

        $statusPayload = $statusResult['data'];

        if ($this->hasAmountMismatch($payment, $statusPayload)) {
            $this->markAmountMismatch($payment, $statusPayload, $source);

            return [
                'ok' => false,
                'message' => 'Payment amount mismatch detected during verification.',
                'http_status' => 422,
                'payment' => $payment->fresh(),
                'esewa_status' => (string) ($statusPayload['status'] ?? null),
                'error' => null,
            ];
        }

        $updatedPayment = $this->applyStatusToPayment($payment, $statusPayload, $callbackData, $source);

        return [
            'ok' => true,
            'message' => 'Payment verification completed.',
            'http_status' => 200,
            'payment' => $updatedPayment,
            'esewa_status' => (string) ($statusPayload['status'] ?? null),
            'error' => null,
        ];
    }

    /**
     * @param  array<string, mixed>  $checkoutPayload
     */
    public function recordCheckoutInitiated(Payment $payment, array $checkoutPayload): Payment
    {
        $meta = (array) ($payment->meta ?? []);
        $esewaMeta = (array) ($meta['esewa'] ?? []);

        $esewaMeta['checkout_payload'] = $checkoutPayload;
        $esewaMeta['transaction_uuid'] = $payment->reference;
        $esewaMeta['product_code'] = (string) config('services.esewa.product_code');

        $timeline = $this->timelineFromMeta($esewaMeta);
        $timeline[] = [
            'event' => 'checkout_initiated',
            'source' => 'member_checkout',
            'status' => 'pending',
            'at' => now()->toIso8601String(),
            'details' => [
                'reference' => $payment->reference,
                'total_amount' => $checkoutPayload['total_amount'] ?? null,
            ],
        ];

        $esewaMeta['timeline'] = $timeline;
        $meta['esewa'] = $esewaMeta;

        $payment->update(['meta' => $meta]);

        return $payment->fresh();
    }

    /**
     * @param  array<string, mixed>  $queryPayload
     * @param  array<string, mixed>|null  $decodedPayload
     */
    public function processFailureCallback(Payment $payment, array $queryPayload, ?array $decodedPayload = null, string $source = 'callback_failure'): Payment
    {
        $meta = (array) ($payment->meta ?? []);
        $esewaMeta = (array) ($meta['esewa'] ?? []);

        $esewaMeta['failure_payload'] = [
            'query' => $queryPayload,
            'decoded' => $decodedPayload,
            'failed_at' => now()->toIso8601String(),
        ];

        $timeline = $this->timelineFromMeta($esewaMeta);
        $timeline[] = [
            'event' => 'callback_failure',
            'source' => $source,
            'status' => $payment->status === 'paid' ? 'paid' : 'failed',
            'at' => now()->toIso8601String(),
            'details' => [
                'reference' => $payment->reference,
            ],
        ];

        $esewaMeta['timeline'] = $timeline;
        $meta['esewa'] = $esewaMeta;

        $payment->update([
            'status' => $payment->status === 'paid' ? 'paid' : 'failed',
            'meta' => $meta,
        ]);

        return $payment->fresh();
    }

    /**
     * @param  array<string, mixed>  $statusPayload
     * @param  array<string, mixed>|null  $callbackData
     */
    protected function applyStatusToPayment(Payment $payment, array $statusPayload, ?array $callbackData = null, string $source = 'manual'): Payment
    {
        $gatewayStatus = strtoupper((string) ($statusPayload['status'] ?? 'NOT_FOUND'));

        $normalizedStatus = match ($gatewayStatus) {
            'COMPLETE' => 'paid',
            'PENDING', 'AMBIGUOUS' => 'pending',
            'FULL_REFUND', 'PARTIAL_REFUND' => 'refunded',
            'CANCELED', 'NOT_FOUND' => 'failed',
            default => 'failed',
        };

        $meta = (array) ($payment->meta ?? []);
        $esewaMeta = (array) ($meta['esewa'] ?? []);

        $esewaMeta['status'] = $gatewayStatus;
        $esewaMeta['ref_id'] = $statusPayload['ref_id'] ?? ($esewaMeta['ref_id'] ?? null);
        $esewaMeta['status_check_payload'] = $statusPayload;
        $esewaMeta['verified_at'] = now()->toIso8601String();

        if ($callbackData !== null) {
            $esewaMeta['callback_payload'] = $callbackData;
            $esewaMeta['transaction_code'] = $callbackData['transaction_code'] ?? null;
        }

        $timeline = $this->timelineFromMeta($esewaMeta);
        $timeline[] = [
            'event' => 'status_verified',
            'source' => $source,
            'status' => $normalizedStatus,
            'at' => now()->toIso8601String(),
            'details' => [
                'gateway_status' => $gatewayStatus,
                'ref_id' => $esewaMeta['ref_id'] ?? null,
                'transaction_code' => $esewaMeta['transaction_code'] ?? null,
            ],
        ];

        $esewaMeta['timeline'] = $timeline;
        $meta['esewa'] = $esewaMeta;

        $updates = [
            'status' => $normalizedStatus,
            'meta' => $meta,
        ];

        if ($normalizedStatus === 'paid' && $payment->paid_at === null) {
            $updates['paid_at'] = now();
        }

        $payment->update($updates);

        return $payment->fresh();
    }

    /**
     * @param  array<string, mixed>  $statusPayload
     */
    protected function hasAmountMismatch(Payment $payment, array $statusPayload): bool
    {
        $paymentAmount = $this->normalizeAmount((string) $payment->amount);
        $statusAmount = $this->normalizeAmount((string) ($statusPayload['total_amount'] ?? $paymentAmount));

        return $paymentAmount !== $statusAmount;
    }

    /**
     * @param  array<string, mixed>  $statusPayload
     */
    protected function markAmountMismatch(Payment $payment, array $statusPayload, string $source = 'manual'): void
    {
        $meta = (array) ($payment->meta ?? []);
        $esewaMeta = (array) ($meta['esewa'] ?? []);

        $esewaMeta['amount_mismatch'] = [
            'payment_amount' => $this->normalizeAmount((string) $payment->amount),
            'status_amount' => $this->normalizeAmount((string) ($statusPayload['total_amount'] ?? '0')),
            'status_payload' => $statusPayload,
            'detected_at' => now()->toIso8601String(),
        ];

        $timeline = $this->timelineFromMeta($esewaMeta);
        $timeline[] = [
            'event' => 'amount_mismatch',
            'source' => $source,
            'status' => 'failed',
            'at' => now()->toIso8601String(),
            'details' => [
                'payment_amount' => $esewaMeta['amount_mismatch']['payment_amount'],
                'status_amount' => $esewaMeta['amount_mismatch']['status_amount'],
            ],
        ];

        $esewaMeta['timeline'] = $timeline;
        $meta['esewa'] = $esewaMeta;

        $payment->update([
            'status' => 'failed',
            'meta' => $meta,
        ]);
    }

    /**
     * @param  array<string, mixed>  $esewaMeta
     * @return array<int, array<string, mixed>>
     */
    protected function timelineFromMeta(array $esewaMeta): array
    {
        $timeline = $esewaMeta['timeline'] ?? [];

        return is_array($timeline) ? array_values($timeline) : [];
    }

    protected function appendTimeline(Payment $payment, string $event, array $details): void
    {
        $meta = (array) ($payment->meta ?? []);
        $esewaMeta = (array) ($meta['esewa'] ?? []);
        $timeline = $this->timelineFromMeta($esewaMeta);

        $timeline[] = [
            'event' => $event,
            'source' => $details['source'] ?? 'system',
            'status' => $payment->status,
            'at' => now()->toIso8601String(),
            'details' => $details,
        ];

        $esewaMeta['timeline'] = $timeline;
        $meta['esewa'] = $esewaMeta;

        $payment->update(['meta' => $meta]);
    }

    protected function normalizeAmount(string $amount): string
    {
        return number_format((float) $amount, 2, '.', '');
    }
}
