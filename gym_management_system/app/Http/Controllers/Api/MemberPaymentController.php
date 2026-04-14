<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Payment;
use App\Models\User;
use App\Services\EsewaPaymentService;
use App\Services\EsewaPaymentVerifier;
use App\Services\KhaltiPaymentService;
use App\Services\KhaltiPaymentVerifier;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class MemberPaymentController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $limit = min((int) $request->query('limit', 10), 100);

        return response()->json([
            'data' => Payment::query()
                ->where('user_id', $request->user()->id)
                ->latest()
                ->limit($limit)
                ->get(),
        ]);
    }

    public function show(Request $request, Payment $payment): JsonResponse
    {
        if ($payment->user_id !== $request->user()->id) {
            return response()->json([
                'message' => 'Forbidden.',
            ], 403);
        }

        return response()->json([
            'data' => $payment,
        ]);
    }

    public function checkout(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'provider' => ['nullable', 'in:esewa,khalti'],
            'amount' => ['required', 'numeric', 'min:0.01'],
            'currency' => ['nullable', 'string', 'max:10'],
            'due_date' => ['nullable', 'date'],
            'description' => ['nullable', 'string', 'max:255'],
        ]);

        $provider = strtolower((string) ($validated['provider'] ?? 'esewa'));

        if (! in_array($provider, ['esewa', 'khalti'], true)) {
            return response()->json([
                'message' => 'Unsupported payment provider.',
            ], 422);
        }

        $amount = $this->normalizeAmount((string) $validated['amount']);
        $currency = strtoupper((string) ($validated['currency'] ?? 'NPR'));

        if ($provider === 'khalti' && $currency !== 'NPR') {
            return response()->json([
                'message' => 'Khalti checkout only supports NPR currency.',
            ], 422);
        }

        if ($provider === 'khalti' && (float) $amount < 10) {
            return response()->json([
                'message' => 'Khalti amount should be at least NPR 10.',
            ], 422);
        }

        $reference = $this->generatePaymentReference();
        $description = (string) ($validated['description'] ?? 'Membership payment');

        if ($provider === 'khalti') {
            $khaltiService = app(KhaltiPaymentService::class);
            $customerInfo = $request->user() instanceof User
                ? $this->buildKhaltiCustomerInfo($request->user())
                : [];

            $gateway = $khaltiService->buildCheckoutPayload(
                $amount,
                $reference,
                $description,
                $customerInfo
            );

            $initiateResult = $khaltiService->initiatePayment($gateway['payload']);

            if (! $initiateResult['ok']) {
                $details = $initiateResult['data'];

                if (($initiateResult['raw_body'] ?? null) !== null) {
                    $details['raw_body'] = $initiateResult['raw_body'];
                }

                return response()->json([
                    'message' => 'Unable to initiate Khalti checkout right now.',
                    'error' => $initiateResult['error'],
                    'details' => $details,
                ], 502);
            }

            $payment = Payment::query()->create([
                'user_id' => $request->user()->id,
                'reference' => $reference,
                'amount' => $amount,
                'currency' => $currency,
                'status' => 'pending',
                'due_date' => $validated['due_date'] ?? now()->addDays(7)->toDateString(),
                'meta' => [
                    'description' => $description,
                    'provider' => 'khalti',
                    'khalti' => [
                        'purchase_order_id' => $reference,
                        'pidx' => $initiateResult['data']['pidx'] ?? null,
                        'payment_url' => $initiateResult['data']['payment_url'] ?? null,
                        'expires_at' => $initiateResult['data']['expires_at'] ?? null,
                    ],
                ],
            ]);

            $payment = app(KhaltiPaymentVerifier::class)
                ->recordCheckoutInitiated($payment, $gateway['payload'], $initiateResult['data']);

            return response()->json([
                'message' => 'Checkout created successfully.',
                'data' => [
                    'payment' => $payment,
                    'provider' => 'khalti',
                    'checkout_url' => (string) ($initiateResult['data']['payment_url'] ?? ''),
                    'gateway' => [
                        'request' => $gateway,
                        'response' => $initiateResult['data'],
                    ],
                ],
            ], 201);
        }

        $payment = Payment::query()->create([
            'user_id' => $request->user()->id,
            'reference' => $reference,
            'amount' => $amount,
            'currency' => $currency,
            'status' => 'pending',
            'due_date' => $validated['due_date'] ?? now()->addDays(7)->toDateString(),
            'meta' => [
                'description' => $description,
                'provider' => 'esewa',
                'esewa' => [
                    'transaction_uuid' => $reference,
                    'product_code' => (string) config('services.esewa.product_code'),
                ],
            ],
        ]);

        $gateway = app(EsewaPaymentService::class)->buildCheckoutPayload($amount, $reference);

        $payment = app(EsewaPaymentVerifier::class)->recordCheckoutInitiated($payment, $gateway['payload']);

        return response()->json([
            'message' => 'Checkout created successfully.',
            'data' => [
                'payment' => $payment,
                'provider' => 'esewa',
                'checkout_url' => $gateway['url'],
                'gateway' => $gateway,
            ],
        ], 201);
    }

    public function verifyEsewa(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'reference' => ['required', 'string', 'max:60'],
        ]);

        $payment = Payment::query()
            ->where('reference', $validated['reference'])
            ->where('user_id', $request->user()->id)
            ->first();

        if (! $payment) {
            return response()->json([
                'message' => 'Payment not found.',
            ], 404);
        }

        $result = app(EsewaPaymentVerifier::class)->verify($payment, null, 'member_verify');

        if (! $result['ok']) {
            return response()->json([
                'message' => $result['message'],
                'error' => $result['error'],
            ], $result['http_status']);
        }

        return response()->json([
            'message' => $result['message'],
            'data' => [
                'payment' => $result['payment'],
                'esewa_status' => $result['esewa_status'],
            ],
        ]);
    }

    public function verifyKhalti(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'reference' => ['required', 'string', 'max:60'],
        ]);

        $payment = Payment::query()
            ->where('reference', $validated['reference'])
            ->where('user_id', $request->user()->id)
            ->first();

        if (! $payment) {
            return response()->json([
                'message' => 'Payment not found.',
            ], 404);
        }

        if (strtolower((string) data_get($payment->meta, 'provider', '')) !== 'khalti') {
            return response()->json([
                'message' => 'Selected payment is not a Khalti transaction.',
            ], 422);
        }

        $result = app(KhaltiPaymentVerifier::class)->verify($payment, null, 'member_verify');

        if (! $result['ok']) {
            return response()->json([
                'message' => $result['message'],
                'error' => $result['error'],
            ], $result['http_status']);
        }

        return response()->json([
            'message' => $result['message'],
            'data' => [
                'payment' => $result['payment'],
                'khalti_status' => $result['khalti_status'],
            ],
        ]);
    }

    public function esewaSuccess(Request $request): Response
    {
        $callbackData = app(EsewaPaymentService::class)->decodeCallbackData((string) $request->query('data', ''));

        if (! is_array($callbackData)) {
            return $this->callbackErrorResponse($request, 'Invalid eSewa callback payload.', 422);
        }

        if (! app(EsewaPaymentService::class)->validateCallbackSignature($callbackData)) {
            return $this->callbackErrorResponse(
                $request,
                'Invalid eSewa callback signature.',
                422,
                (string) ($callbackData['transaction_uuid'] ?? '')
            );
        }

        $reference = (string) ($callbackData['transaction_uuid'] ?? '');

        if ($reference === '') {
            return $this->callbackErrorResponse($request, 'Missing transaction reference.', 422);
        }

        $payment = Payment::query()->where('reference', $reference)->first();

        if (! $payment) {
            return $this->callbackErrorResponse($request, 'Payment not found.', 404, $reference);
        }

        $result = app(EsewaPaymentVerifier::class)->verify($payment, $callbackData, 'callback_success');

        if (! $result['ok']) {
            return $this->callbackErrorResponse(
                $request,
                $result['message'],
                $result['http_status'],
                $reference,
                $result['esewa_status']
            );
        }

        if (! $request->expectsJson()) {
            return $this->redirectToResultPage(
                $this->frontendStatusForPayment($result['payment']),
                'eSewa payment callback processed successfully.',
                $result['payment']->reference,
                $result['esewa_status']
            );
        }

        return response()->json([
            'message' => 'eSewa payment callback processed successfully.',
            'data' => [
                'payment' => $result['payment'],
                'esewa_status' => $result['esewa_status'],
            ],
        ]);
    }

    public function esewaFailure(Request $request): Response
    {
        $encoded = $request->query('data');
        $decoded = app(EsewaPaymentService::class)->decodeCallbackData(is_string($encoded) ? $encoded : null);

        $reference = '';

        if (is_array($decoded)) {
            $reference = (string) ($decoded['transaction_uuid'] ?? '');
        }

        if ($reference === '') {
            $reference = (string) $request->query('transaction_uuid', '');
        }

        $payment = null;

        if ($reference !== '') {
            $payment = Payment::query()->where('reference', $reference)->first();
        }

        if ($payment) {
            $payment = app(EsewaPaymentVerifier::class)->processFailureCallback(
                $payment,
                $request->query(),
                is_array($decoded) ? $decoded : null,
                'callback_failure'
            );
        }

        if (! $request->expectsJson()) {
            return $this->redirectToResultPage(
                $payment && $payment->status === 'paid' ? 'success' : 'failed',
                'eSewa payment failed or was cancelled.',
                $reference !== '' ? $reference : null,
                null
            );
        }

        return response()->json([
            'message' => 'eSewa payment failed or was cancelled.',
            'data' => [
                'reference' => $reference !== '' ? $reference : null,
                'payment' => $payment,
            ],
        ]);
    }

    public function khaltiCallback(Request $request): Response
    {
        $reference = trim((string) $request->query('purchase_order_id', ''));
        $pidx = trim((string) $request->query('pidx', ''));
        $gatewayStatus = trim((string) $request->query('status', ''));

        if ($reference === '' && $pidx === '') {
            return $this->callbackErrorResponse($request, 'Missing Khalti callback identifiers.', 422, null, $gatewayStatus, 'khalti');
        }

        $payment = $reference !== ''
            ? Payment::query()->where('reference', $reference)->first()
            : Payment::query()->where('meta->khalti->pidx', $pidx)->first();

        if (! $payment && $pidx !== '') {
            $payment = Payment::query()
                ->where('meta->provider', 'khalti')
                ->get()
                ->first(function (Payment $candidate) use ($pidx): bool {
                    return trim((string) data_get($candidate->meta, 'khalti.pidx', '')) === $pidx;
                });
        }

        if (! $payment) {
            return $this->callbackErrorResponse(
                $request,
                'Payment not found.',
                404,
                $reference !== '' ? $reference : null,
                $gatewayStatus,
                'khalti'
            );
        }

        $result = app(KhaltiPaymentVerifier::class)->verify(
            $payment,
            $request->query(),
            'callback'
        );

        if (! $result['ok']) {
            return $this->callbackErrorResponse(
                $request,
                $result['message'],
                $result['http_status'],
                $payment->reference,
                $result['khalti_status'],
                'khalti'
            );
        }

        if (! $request->expectsJson()) {
            return $this->redirectToResultPage(
                $this->frontendStatusForPayment($result['payment']),
                'Khalti payment callback processed successfully.',
                $result['payment']->reference,
                $result['khalti_status'],
                'khalti'
            );
        }

        return response()->json([
            'message' => 'Khalti payment callback processed successfully.',
            'data' => [
                'payment' => $result['payment'],
                'khalti_status' => $result['khalti_status'],
            ],
        ]);
    }

    public function invoices(Request $request): JsonResponse
    {
        $invoices = Payment::query()
            ->where('user_id', $request->user()->id)
            ->where('status', 'paid')
            ->latest('paid_at')
            ->get();

        return response()->json([
            'data' => $invoices,
        ]);
    }

    protected function normalizeAmount(string $amount): string
    {
        return number_format((float) $amount, 2, '.', '');
    }

    protected function generatePaymentReference(): string
    {
        do {
            $reference = 'PAY-'.now()->format('ymdHis').'-'.Str::upper(Str::random(5));
        } while (Payment::query()->where('reference', $reference)->exists());

        return $reference;
    }

    protected function callbackErrorResponse(Request $request, string $message, int $statusCode, ?string $reference = null, ?string $gatewayStatus = null, string $provider = 'esewa'): Response
    {
        if (! $request->expectsJson()) {
            return $this->redirectToResultPage('failed', $message, $reference, $gatewayStatus, $provider);
        }

        return response()->json([
            'message' => $message,
        ], $statusCode);
    }

    protected function redirectToResultPage(string $status, string $message, ?string $reference = null, ?string $gatewayStatus = null, string $provider = 'esewa'): RedirectResponse
    {
        $query = [
            'status' => $status,
            'message' => $message,
        ];

        if ($reference !== null && $reference !== '') {
            $query['reference'] = $reference;
        }

        if ($gatewayStatus !== null && $gatewayStatus !== '') {
            $query[$provider === 'khalti' ? 'khalti_status' : 'esewa_status'] = $gatewayStatus;
        }

        return redirect()->route($provider === 'khalti' ? 'payments.khalti.result' : 'payments.esewa.result', $query);
    }

    protected function frontendStatusForPayment(Payment $payment): string
    {
        return match ($payment->status) {
            'paid' => 'success',
            'pending' => 'pending',
            default => 'failed',
        };
    }

    /**
     * @return array<string, string>
     */
    protected function buildKhaltiCustomerInfo(User $user): array
    {
        $customerInfo = [];

        $name = trim((string) $user->name);
        if ($name !== '') {
            $customerInfo['name'] = $name;
        }

        $email = filter_var((string) $user->email, FILTER_VALIDATE_EMAIL);
        if (is_string($email) && $email !== '') {
            $customerInfo['email'] = $email;
        }

        $phoneDigits = preg_replace('/\D+/', '', (string) ($user->phone ?? ''));
        if (is_string($phoneDigits) && strlen($phoneDigits) >= 10) {
            $customerInfo['phone'] = substr($phoneDigits, -10);
        }

        return $customerInfo;
    }
}
