<?php

namespace Tests\Feature\Payments;

use App\Models\Payment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class KhaltiFrontendFlowTest extends TestCase
{
    use RefreshDatabase;

    public function test_callback_redirects_to_khalti_result_page(): void
    {
        $user = User::factory()->create();

        $payment = Payment::query()->create([
            'user_id' => $user->id,
            'reference' => 'PAY-KHALTI-WEB-SUCCESS-1',
            'amount' => 49.99,
            'currency' => 'NPR',
            'status' => 'pending',
            'meta' => [
                'provider' => 'khalti',
                'khalti' => [
                    'pidx' => 'PIDX-WEB-SUCCESS-1',
                ],
            ],
        ]);

        Http::fake([
            config('services.khalti.lookup_url') => Http::response([
                'pidx' => 'PIDX-WEB-SUCCESS-1',
                'total_amount' => 4999,
                'status' => 'Completed',
                'transaction_id' => 'TXN-WEB-SUCCESS-1',
                'fee' => 0,
                'refunded' => false,
            ], 200),
        ]);

        $response = $this->get('/payments/khalti/callback?pidx=PIDX-WEB-SUCCESS-1&purchase_order_id='.$payment->reference.'&status=Completed');

        $response->assertRedirect();
        $this->assertStringContainsString('/payments/khalti/result', (string) $response->headers->get('Location'));
        $this->assertStringContainsString('status=success', (string) $response->headers->get('Location'));

        $this->assertDatabaseHas('payments', [
            'id' => $payment->id,
            'status' => 'paid',
        ]);
    }

    public function test_canceled_callback_redirects_to_khalti_result_page_as_failed(): void
    {
        $user = User::factory()->create();

        $payment = Payment::query()->create([
            'user_id' => $user->id,
            'reference' => 'PAY-KHALTI-WEB-FAIL-1',
            'amount' => 20,
            'currency' => 'NPR',
            'status' => 'pending',
            'meta' => [
                'provider' => 'khalti',
                'khalti' => [
                    'pidx' => 'PIDX-WEB-FAIL-1',
                ],
            ],
        ]);

        Http::fake([
            config('services.khalti.lookup_url') => Http::response([
                'pidx' => 'PIDX-WEB-FAIL-1',
                'total_amount' => 2000,
                'status' => 'User canceled',
                'transaction_id' => null,
                'fee' => 0,
                'refunded' => false,
            ], 400),
        ]);

        $response = $this->get('/payments/khalti/callback?pidx=PIDX-WEB-FAIL-1&purchase_order_id='.$payment->reference.'&status=User%20canceled');

        $response->assertRedirect();
        $this->assertStringContainsString('/payments/khalti/result', (string) $response->headers->get('Location'));
        $this->assertStringContainsString('status=failed', (string) $response->headers->get('Location'));

        $this->assertDatabaseHas('payments', [
            'id' => $payment->id,
            'status' => 'failed',
        ]);
    }
}
