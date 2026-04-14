<?php

namespace Tests\Feature\Console;

use App\Models\Payment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PendingEsewaVerificationCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_command_retries_pending_esewa_payments_and_marks_paid(): void
    {
        $user = User::factory()->create();

        $payment = Payment::query()->create([
            'user_id' => $user->id,
            'reference' => 'PAY-CRON-VERIFY-1',
            'amount' => 99,
            'currency' => 'NPR',
            'status' => 'pending',
            'meta' => [
                'provider' => 'esewa',
                'esewa' => [
                    'transaction_uuid' => 'PAY-CRON-VERIFY-1',
                ],
            ],
        ]);

        $payment->forceFill([
            'created_at' => now()->subMinutes(10),
            'updated_at' => now()->subMinutes(10),
        ])->save();

        Http::fake([
            config('services.esewa.status_url').'*' => Http::response([
                'product_code' => config('services.esewa.product_code'),
                'transaction_uuid' => $payment->reference,
                'total_amount' => 99.00,
                'status' => 'COMPLETE',
                'ref_id' => '000CRON1',
            ], 200),
        ]);

        $this->artisan('payments:verify-pending-esewa --minutes=5 --limit=50')
            ->assertExitCode(0);

        $this->assertDatabaseHas('payments', [
            'id' => $payment->id,
            'status' => 'paid',
        ]);
    }
}
