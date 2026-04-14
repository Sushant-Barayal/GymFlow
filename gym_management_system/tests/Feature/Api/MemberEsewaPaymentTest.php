<?php

namespace Tests\Feature\Api;

use App\Models\Payment;
use App\Models\User;
use App\Services\EsewaPaymentService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class MemberEsewaPaymentTest extends TestCase
{
    use RefreshDatabase;

    public function test_member_checkout_returns_esewa_gateway_payload(): void
    {
        $user = User::factory()->create();

        Sanctum::actingAs($user);

        $response = $this->postJson('/api/member/payments/checkout', [
            'amount' => 100,
            'currency' => 'NPR',
            'description' => 'eSewa checkout test',
        ]);

        $response
            ->assertCreated()
            ->assertJsonPath('data.provider', 'esewa')
            ->assertJsonPath('data.gateway.method', 'POST')
            ->assertJsonPath('data.gateway.payload.product_code', config('services.esewa.product_code'));

        $this->assertDatabaseCount('payments', 1);

        $payment = Payment::query()->firstOrFail();

        $this->assertSame('pending', $payment->status);
        $this->assertSame('NPR', $payment->currency);
        $this->assertIsArray($payment->meta);
        $this->assertSame('esewa', $payment->meta['provider'] ?? null);
    }

    public function test_member_can_verify_esewa_payment_status(): void
    {
        $user = User::factory()->create();

        $payment = Payment::query()->create([
            'user_id' => $user->id,
            'reference' => 'PAY-ESW-VERIFY-1',
            'amount' => 100,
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
                'total_amount' => 100.00,
                'status' => 'COMPLETE',
                'ref_id' => '0001TS9',
            ], 200),
        ]);

        Sanctum::actingAs($user);

        $this->postJson('/api/member/payments/esewa/verify', [
            'reference' => $payment->reference,
        ])->assertOk()
            ->assertJsonPath('data.payment.status', 'paid');

        $this->assertDatabaseHas('payments', [
            'id' => $payment->id,
            'status' => 'paid',
        ]);
    }

    public function test_esewa_success_callback_processes_payment(): void
    {
        $user = User::factory()->create();

        $payment = Payment::query()->create([
            'user_id' => $user->id,
            'reference' => 'PAY-ESW-SUCCESS-1',
            'amount' => 100,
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
                'total_amount' => 100.00,
                'status' => 'COMPLETE',
                'ref_id' => '0007G36',
            ], 200),
        ]);

        $service = app(EsewaPaymentService::class);

        $callbackPayload = [
            'transaction_code' => '000AWEO',
            'status' => 'COMPLETE',
            'total_amount' => '100.00',
            'transaction_uuid' => $payment->reference,
            'product_code' => (string) config('services.esewa.product_code'),
            'signed_field_names' => 'transaction_code,status,total_amount,transaction_uuid,product_code',
        ];

        $callbackPayload['signature'] = $service->generateSignature(
            $callbackPayload,
            $callbackPayload['signed_field_names']
        );

        $encodedData = base64_encode((string) json_encode($callbackPayload));

        $this->getJson('/api/payments/esewa/success?data='.urlencode($encodedData))
            ->assertOk()
            ->assertJsonPath('data.payment.status', 'paid');

        $this->assertDatabaseHas('payments', [
            'id' => $payment->id,
            'status' => 'paid',
        ]);
    }
}
