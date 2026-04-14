<?php

namespace Tests\Feature\Api;

use App\Models\Payment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request as HttpRequest;
use Illuminate\Support\Facades\Http;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class MemberKhaltiPaymentTest extends TestCase
{
    use RefreshDatabase;

    public function test_checkout_requires_authentication_returns_json_without_redirect(): void
    {
        $response = $this->post('/api/member/payments/checkout', [
            'provider' => 'khalti',
            'amount' => 100,
            'currency' => 'NPR',
        ]);

        $response
            ->assertStatus(401)
            ->assertJsonPath('message', 'Unauthenticated.');

        $this->assertFalse($response->isRedirect());
    }

    public function test_member_checkout_returns_khalti_payment_url(): void
    {
        $user = User::factory()->create();

        Http::fake([
            config('services.khalti.initiate_url') => Http::response([
                'pidx' => 'PIDX-CHECKOUT-1',
                'payment_url' => 'https://test-pay.khalti.com/?pidx=PIDX-CHECKOUT-1',
                'expires_at' => now()->addMinutes(30)->toIso8601String(),
                'expires_in' => 1800,
            ], 200),
        ]);

        Sanctum::actingAs($user);

        $response = $this->postJson('/api/member/payments/checkout', [
            'provider' => 'khalti',
            'amount' => 100,
            'currency' => 'NPR',
            'description' => 'Khalti checkout test',
        ]);

        $response
            ->assertCreated()
            ->assertJsonPath('data.provider', 'khalti')
            ->assertJsonPath('data.checkout_url', 'https://test-pay.khalti.com/?pidx=PIDX-CHECKOUT-1')
            ->assertJsonPath('data.gateway.response.pidx', 'PIDX-CHECKOUT-1');

        Http::assertSent(function (HttpRequest $request): bool {
            return $request->url() === config('services.khalti.initiate_url')
                && (int) ($request['amount'] ?? 0) === 10000
                && (string) ($request['purchase_order_id'] ?? '') !== '';
        });

        $payment = Payment::query()->firstOrFail();

        $this->assertSame('pending', $payment->status);
        $this->assertSame('khalti', data_get($payment->meta, 'provider'));
        $this->assertSame('PIDX-CHECKOUT-1', data_get($payment->meta, 'khalti.pidx'));
    }

    public function test_member_checkout_handles_non_json_khalti_gateway_error_response(): void
    {
        $user = User::factory()->create();

        Http::fake([
            config('services.khalti.initiate_url') => Http::response('<html>Service unavailable</html>', 502, [
                'Content-Type' => 'text/html; charset=utf-8',
            ]),
        ]);

        Sanctum::actingAs($user);

        $this->postJson('/api/member/payments/checkout', [
            'provider' => 'khalti',
            'amount' => 100,
            'currency' => 'NPR',
            'description' => 'Khalti checkout test',
        ])->assertStatus(502)
            ->assertJsonPath('message', 'Unable to initiate Khalti checkout right now.')
            ->assertJsonPath('error', 'Gateway returned a non-JSON response.')
            ->assertJsonPath('details.raw_body', '<html>Service unavailable</html>');

        $this->assertDatabaseCount('payments', 0);
    }

    public function test_member_can_verify_khalti_payment_status(): void
    {
        $user = User::factory()->create();

        $payment = Payment::query()->create([
            'user_id' => $user->id,
            'reference' => 'PAY-KHALTI-VERIFY-1',
            'amount' => 100,
            'currency' => 'NPR',
            'status' => 'pending',
            'meta' => [
                'provider' => 'khalti',
                'khalti' => [
                    'pidx' => 'PIDX-VERIFY-1',
                ],
            ],
        ]);

        Http::fake([
            config('services.khalti.lookup_url') => Http::response([
                'pidx' => 'PIDX-VERIFY-1',
                'total_amount' => 10000,
                'status' => 'Completed',
                'transaction_id' => 'TXN-VERIFY-1',
                'fee' => 0,
                'refunded' => false,
            ], 200),
        ]);

        Sanctum::actingAs($user);

        $this->postJson('/api/member/payments/khalti/verify', [
            'reference' => $payment->reference,
        ])->assertOk()
            ->assertJsonPath('data.payment.status', 'paid')
            ->assertJsonPath('data.khalti_status', 'Completed');

        $this->assertDatabaseHas('payments', [
            'id' => $payment->id,
            'status' => 'paid',
        ]);
    }

    public function test_khalti_callback_processes_payment(): void
    {
        $user = User::factory()->create();

        $payment = Payment::query()->create([
            'user_id' => $user->id,
            'reference' => 'PAY-KHALTI-CB-1',
            'amount' => 120,
            'currency' => 'NPR',
            'status' => 'pending',
            'meta' => [
                'provider' => 'khalti',
                'khalti' => [
                    'pidx' => 'PIDX-CB-1',
                ],
            ],
        ]);

        Http::fake([
            config('services.khalti.lookup_url') => Http::response([
                'pidx' => 'PIDX-CB-1',
                'total_amount' => 12000,
                'status' => 'Completed',
                'transaction_id' => 'TXN-CB-1',
                'fee' => 0,
                'refunded' => false,
            ], 200),
        ]);

        $this->getJson('/api/payments/khalti/callback?pidx=PIDX-CB-1&purchase_order_id='.$payment->reference.'&status=Completed')
            ->assertOk()
            ->assertJsonPath('data.payment.status', 'paid')
            ->assertJsonPath('data.khalti_status', 'Completed');

        $this->assertDatabaseHas('payments', [
            'id' => $payment->id,
            'status' => 'paid',
        ]);
    }
}
