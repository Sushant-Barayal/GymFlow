<?php

namespace App\Services;

use App\Models\Payment;

class KhaltiPaymentVerifier
{
    public function __construct(
        protected KhaltiPaymentService $gateway,
    ) {
    }

    /**
     * @param  array<string, mixed>|null  $callbackData
     * @return array{ok: bool, message: string, http_status: int, payment: Payment, khalti_status: string|null, error: string|null}
     */
    public function verify(Payment $payment, ?array $callbackData = null, string $source = 'manual'): array
    {
        $pidx = trim((string) data_get($payment->meta, 'khalti.pidx', ''));

        if ($pidx === '' && is_array($callbackData)) {
            $pidx = trim((string) ($callbackData['pidx'] ?? ''));
        }

        if ($pidx === '') {
            $this->appendTimeline($payment, 'status_check_failed', [
                'source' => $source,
                'reason' => 'Missing Khalti pidx.',
            ]);

            return [
                'ok' => false,
                'message' => 'Missing Khalti payment identifier (pidx).',
                'http_status' => 422,
                'payment' => $payment->fresh(),
                'khalti_status' => null,
                'error' => null,
            ];
        }

        $statusResult = $this->gateway->queryTransactionStatus($pidx);

        if (! $statusResult['ok']) {
            $this->appendTimeline($payment, 'status_check_failed', [
                'source' => $source,
                'error' => $statusResult['error'],
                'http_status' => $statusResult['status'],
                'pidx' => $pidx,
            ]);

            return [
                'ok' => false,
                'message' => 'Unable to verify Khalti payment status right now.',
                'http_status' => 502,
                'payment' => $payment->fresh(),
                'khalti_status' => null,
                'error' => $statusResult['error'],
            ];
        }

        $statusPayload = $statusResult['data'];

        if ($this->hasAmountMismatch($payment, $statusPayload)) {
            $this->markAmountMismatch($payment, $statusPayload, $source);

            return [
                'ok' => false,
                'message' => 'Payment amount mismatch detected during Khalti verification.',
                'http_status' => 422,
                'payment' => $payment->fresh(),
                'khalti_status' => (string) ($statusPayload['status'] ?? null),
                'error' => null,
            ];
        }

        $updatedPayment = $this->applyStatusToPayment($payment, $statusPayload, $callbackData, $source);

        return [
            'ok' => true,
            'message' => 'Payment verification completed.',
            'http_status' => 200,
            'payment' => $updatedPayment,
            'khalti_status' => (string) ($statusPayload['status'] ?? null),
            'error' => null,
        ];
    }

    /**
     * @param  array<string, mixed>  $checkoutPayload
     * @param  array<string, mixed>  $initiatePayload
     */
    public function recordCheckoutInitiated(Payment $payment, array $checkoutPayload, array $initiatePayload): Payment
    {
        $meta = (array) ($payment->meta ?? []);
        $khaltiMeta = (array) ($meta['khalti'] ?? []);

        $khaltiMeta['checkout_payload'] = $checkoutPayload;
        $khaltiMeta['pidx'] = $initiatePayload['pidx'] ?? ($khaltiMeta['pidx'] ?? null);
        $khaltiMeta['payment_url'] = $initiatePayload['payment_url'] ?? ($khaltiMeta['payment_url'] ?? null);
        $khaltiMeta['expires_at'] = $initiatePayload['expires_at'] ?? ($khaltiMeta['expires_at'] ?? null);

        $timeline = $this->timelineFromMeta($khaltiMeta);
        $timeline[] = [
            'event' => 'checkout_initiated',
            'source' => 'member_checkout',
            'status' => 'pending',
            'at' => now()->toIso8601String(),
            'details' => [
                'reference' => $payment->reference,
                'pidx' => $khaltiMeta['pidx'] ?? null,
                'amount' => $checkoutPayload['amount'] ?? null,
            ],
        ];

        $khaltiMeta['timeline'] = $timeline;
        $meta['khalti'] = $khaltiMeta;

        $payment->update(['meta' => $meta]);

        return $payment->fresh();
    }

    /**
     * @param  array<string, mixed>  $statusPayload
     * @param  array<string, mixed>|null  $callbackData
     */
    protected function applyStatusToPayment(Payment $payment, array $statusPayload, ?array $callbackData = null, string $source = 'manual'): Payment
    {
        $gatewayStatus = trim((string) ($statusPayload['status'] ?? 'Unknown'));
        $normalizedGatewayStatus = strtolower($gatewayStatus);

        $normalizedStatus = match ($normalizedGatewayStatus) {
            'completed' => 'paid',
            'pending', 'initiated' => 'pending',
            'refunded', 'partially refunded' => 'refunded',
            'expired', 'user canceled', 'canceled', 'failed' => 'failed',
            default => 'pending',
        };

        $meta = (array) ($payment->meta ?? []);
        $khaltiMeta = (array) ($meta['khalti'] ?? []);

        $khaltiMeta['status'] = $gatewayStatus;
        $khaltiMeta['pidx'] = $statusPayload['pidx'] ?? ($khaltiMeta['pidx'] ?? null);
        $khaltiMeta['transaction_id'] = $statusPayload['transaction_id']
            ?? ($callbackData['transaction_id'] ?? ($khaltiMeta['transaction_id'] ?? null));
        $khaltiMeta['status_check_payload'] = $statusPayload;
        $khaltiMeta['verified_at'] = now()->toIso8601String();

        if ($callbackData !== null) {
            $khaltiMeta['callback_payload'] = $callbackData;
        }

        $timeline = $this->timelineFromMeta($khaltiMeta);
        $timeline[] = [
            'event' => 'status_verified',
            'source' => $source,
            'status' => $normalizedStatus,
            'at' => now()->toIso8601String(),
            'details' => [
                'gateway_status' => $gatewayStatus,
                'pidx' => $khaltiMeta['pidx'] ?? null,
                'transaction_id' => $khaltiMeta['transaction_id'] ?? null,
            ],
        ];

        $khaltiMeta['timeline'] = $timeline;
        $meta['khalti'] = $khaltiMeta;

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

        if (! array_key_exists('total_amount', $statusPayload)) {
            return false;
        }

        $statusAmount = $this->gateway->fromPaisa($statusPayload['total_amount']);

        return $paymentAmount !== $this->normalizeAmount($statusAmount);
    }

    /**
     * @param  array<string, mixed>  $statusPayload
     */
    protected function markAmountMismatch(Payment $payment, array $statusPayload, string $source = 'manual'): void
    {
        $meta = (array) ($payment->meta ?? []);
        $khaltiMeta = (array) ($meta['khalti'] ?? []);

        $khaltiMeta['amount_mismatch'] = [
            'payment_amount' => $this->normalizeAmount((string) $payment->amount),
            'status_amount' => $this->normalizeAmount($this->gateway->fromPaisa($statusPayload['total_amount'] ?? 0)),
            'status_payload' => $statusPayload,
            'detected_at' => now()->toIso8601String(),
        ];

        $timeline = $this->timelineFromMeta($khaltiMeta);
        $timeline[] = [
            'event' => 'amount_mismatch',
            'source' => $source,
            'status' => 'failed',
            'at' => now()->toIso8601String(),
            'details' => [
                'payment_amount' => $khaltiMeta['amount_mismatch']['payment_amount'],
                'status_amount' => $khaltiMeta['amount_mismatch']['status_amount'],
            ],
        ];

        $khaltiMeta['timeline'] = $timeline;
        $meta['khalti'] = $khaltiMeta;

        $payment->update([
            'status' => 'failed',
            'meta' => $meta,
        ]);
    }

    /**
     * @param  array<string, mixed>  $khaltiMeta
     * @return array<int, array<string, mixed>>
     */
    protected function timelineFromMeta(array $khaltiMeta): array
    {
        $timeline = $khaltiMeta['timeline'] ?? [];

        return is_array($timeline) ? array_values($timeline) : [];
    }

    /**
     * @param  array<string, mixed>  $details
     */
    protected function appendTimeline(Payment $payment, string $event, array $details): void
    {
        $meta = (array) ($payment->meta ?? []);
        $khaltiMeta = (array) ($meta['khalti'] ?? []);
        $timeline = $this->timelineFromMeta($khaltiMeta);

        $timeline[] = [
            'event' => $event,
            'source' => $details['source'] ?? 'system',
            'status' => $payment->status,
            'at' => now()->toIso8601String(),
            'details' => $details,
        ];

        $khaltiMeta['timeline'] = $timeline;
        $meta['khalti'] = $khaltiMeta;

        $payment->update(['meta' => $meta]);
    }

    protected function normalizeAmount(string $amount): string
    {
        return number_format((float) $amount, 2, '.', '');
    }
}