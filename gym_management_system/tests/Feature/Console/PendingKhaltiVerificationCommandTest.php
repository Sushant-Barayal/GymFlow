<?php

namespace Tests\Feature\Console;

use App\Models\Payment;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PendingKhaltiVerificationCommandTest extends TestCase
{
    use RefreshDatabase;

    public function test_command_retries_pending_khalti_payments_and_marks_paid(): void
    {
        $user = User::factory()->create();

        $payment = Payment::query()->create([
            'user_id' => $user->id,
            'reference' => 'PAY-CRON-KHALTI-1',
            'amount' => 99,
            'currency' => 'NPR',
            'status' => 'pending',
            'meta' => [
                'provider' => 'khalti',
                'khalti' => [
                    'pidx' => 'PIDX-CRON-KHALTI-1',
                ],
            ],
        ]);

        $payment->forceFill([
            'created_at' => now()->subMinutes(10),
            'updated_at' => now()->subMinutes(10),
        ])->save();

        Http::fake([
            config('services.khalti.lookup_url') => Http::response([
                'pidx' => 'PIDX-CRON-KHALTI-1',
                'total_amount' => 9900,
                'status' => 'Completed',
                'transaction_id' => 'TXN-CRON-KHALTI-1',
                'fee' => 0,
                'refunded' => false,
            ], 200),
        ]);

        $this->artisan('payments:verify-pending-khalti --minutes=5 --limit=50')
            ->assertExitCode(0);

        $this->assertDatabaseHas('payments', [
            'id' => $payment->id,
            'status' => 'paid',
        ]);
    }
}
