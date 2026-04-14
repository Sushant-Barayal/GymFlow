<?php

namespace Tests\Feature\Payments;

use App\Models\Payment;
use App\Models\User;
use App\Services\EsewaPaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class EsewaFrontendFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_success_callback_redirects_to_frontend_result_page(): void
    {
        $user = User::factory()->create();

        $payment = Payment::query()->create([
            'user_id' => $user->id,
            'reference' => 'PAY-CB-SUCCESS-1',
            'amount' => 49.99,
            'currency' => 'NPR',
            'status' => 'pending',
            'meta' => [
                'provider' => 'esewa',
            ],
        ]);

        Http::fake([
            config('services.esewa.status_url').'*' => Http::response([
                'product_code' => config('services.esewa.product_code'),
                'transaction_uuid' => $payment->reference,
                'total_amount' => 49.99,
                'status' => 'COMPLETE',
                'ref_id' => '0001TS9',
            ], 200),
        ]);

        $service = app(EsewaPaymentService::class);

        $callbackPayload = [
            'transaction_code' => '000ABC1',
            'status' => 'COMPLETE',
            'total_amount' => '49.99',
            'transaction_uuid' => $payment->reference,
            'product_code' => (string) config('services.esewa.product_code'),
            'signed_field_names' => 'transaction_code,status,total_amount,transaction_uuid,product_code,signed_field_names',
        ];

        $callbackPayload['signature'] = $service->generateSignature(
            $callbackPayload,
            $callbackPayload['signed_field_names']
        );

        $encodedData = base64_encode((string) json_encode($callbackPayload));

        $response = $this->get('/payments/esewa/callback/success?data='.urlencode($encodedData));

        $response->assertRedirect();
        $this->assertStringContainsString('/payments/esewa/result', (string) $response->headers->get('Location'));
        $this->assertStringContainsString('status=success', (string) $response->headers->get('Location'));

        $this->assertDatabaseHas('payments', [
            'id' => $payment->id,
            'status' => 'paid',
        ]);
    }

    public function test_failure_callback_redirects_to_frontend_result_page(): void
    {
        $user = User::factory()->create();

        $payment = Payment::query()->create([
            'user_id' => $user->id,
            'reference' => 'PAY-CB-FAIL-1',
            'amount' => 20,
            'currency' => 'NPR',
            'status' => 'pending',
            'meta' => [
                'provider' => 'esewa',
            ],
        ]);

        $response = $this->get('/payments/esewa/callback/failure?transaction_uuid='.$payment->reference);

        $response->assertRedirect();
        $this->assertStringContainsString('/payments/esewa/result', (string) $response->headers->get('Location'));
        $this->assertStringContainsString('status=failed', (string) $response->headers->get('Location'));

        $this->assertDatabaseHas('payments', [
            'id' => $payment->id,
            'status' => 'failed',
        ]);
    }
}
