<?php

use App\Models\MemberRetentionPing;
use App\Models\Membership;
use App\Models\MembershipRenewalReminder;
use App\Models\Payment;
use App\Notifications\MembershipRenewalReminderNotification;
use App\Notifications\WeMissYouNotification;
use App\Services\EsewaPaymentVerifier;
use App\Services\KhaltiPaymentVerifier;
use App\Services\MemberRetentionService;
use App\Services\SmsReminderService;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Schedule;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

Artisan::command('payments:verify-pending-esewa {--minutes=5} {--limit=100}', function (): int {
    $minutes = max(1, (int) $this->option('minutes'));
    $limit = max(1, (int) $this->option('limit'));
    $cutoff = now()->subMinutes($minutes);

    $payments = Payment::query()
        ->where('status', 'pending')
        ->where('created_at', '<=', $cutoff)
        ->where('meta->provider', 'esewa')
        ->orderBy('created_at')
        ->limit($limit)
        ->get();

    if ($payments->isEmpty()) {
        $this->info('No pending eSewa payments eligible for retry verification.');

        return 0;
    }

    $verifier = app(EsewaPaymentVerifier::class);

    $processed = 0;
    $paid = 0;
    $stillPending = 0;
    $failed = 0;
    $errors = 0;

    foreach ($payments as $payment) {
        /** @var Payment $payment */
        $result = $verifier->verify($payment, null, 'cron_retry');
        $processed++;

        if (! $result['ok']) {
            if ($result['payment']->status === 'failed') {
                $failed++;
            } else {
                $errors++;
            }

            continue;
        }

        if ($result['payment']->status === 'paid') {
            $paid++;
        } elseif ($result['payment']->status === 'pending') {
            $stillPending++;
        } else {
            $failed++;
        }
    }

    $this->info("Processed {$processed} payment(s): paid={$paid}, pending={$stillPending}, failed={$failed}, errors={$errors}.");

    return 0;
})->purpose('Retry verification for pending eSewa payments older than configured minutes.');

Schedule::command('payments:verify-pending-esewa --minutes=5 --limit=100')
    ->everyFiveMinutes()
    ->withoutOverlapping();

Artisan::command('payments:verify-pending-khalti {--minutes=5} {--limit=100}', function (): int {
    $minutes = max(1, (int) $this->option('minutes'));
    $limit = max(1, (int) $this->option('limit'));
    $cutoff = now()->subMinutes($minutes);

    $payments = Payment::query()
        ->where('status', 'pending')
        ->where('created_at', '<=', $cutoff)
        ->where('meta->provider', 'khalti')
        ->orderBy('created_at')
        ->limit($limit)
        ->get();

    if ($payments->isEmpty()) {
        $this->info('No pending Khalti payments eligible for retry verification.');

        return 0;
    }

    $verifier = app(KhaltiPaymentVerifier::class);

    $processed = 0;
    $paid = 0;
    $stillPending = 0;
    $failed = 0;
    $errors = 0;

    foreach ($payments as $payment) {
        /** @var Payment $payment */
        $result = $verifier->verify($payment, null, 'cron_retry');
        $processed++;

        if (! $result['ok']) {
            if ($result['payment']->status === 'failed') {
                $failed++;
            } else {
                $errors++;
            }

            continue;
        }

        if ($result['payment']->status === 'paid') {
            $paid++;
        } elseif ($result['payment']->status === 'pending') {
            $stillPending++;
        } else {
            $failed++;
        }
    }

    $this->info("Processed {$processed} payment(s): paid={$paid}, pending={$stillPending}, failed={$failed}, errors={$errors}.");

    return 0;
})->purpose('Retry verification for pending Khalti payments older than configured minutes.');

Schedule::command('payments:verify-pending-khalti --minutes=5 --limit=100')
    ->everyFiveMinutes()
    ->withoutOverlapping();

Artisan::command('memberships:send-renewal-reminders {--days=7,3,1} {--channels=email,sms} {--limit=200}', function (): int {
    $limit = max(1, (int) $this->option('limit'));

    $days = collect(explode(',', (string) $this->option('days')))
        ->map(fn (string $value): int => (int) trim($value))
        ->filter(fn (int $value): bool => $value >= 0)
        ->unique()
        ->values();

    if ($days->isEmpty()) {
        $this->error('At least one valid day threshold is required, e.g. --days=7,3,1');

        return 1;
    }

    $channels = collect(explode(',', (string) $this->option('channels')))
        ->map(fn (string $channel): string => strtolower(trim($channel)))
        ->filter(fn (string $channel): bool => in_array($channel, ['email', 'sms'], true))
        ->unique()
        ->values();

    if ($channels->isEmpty()) {
        $this->error('At least one valid channel is required, e.g. --channels=email,sms');

        return 1;
    }

    $maxDays = (int) $days->max();
    $today = now()->startOfDay();

    $memberships = Membership::query()
        ->with('user')
        ->whereIn('status', ['Active', 'Expiring'])
        ->whereNotNull('expires_at')
        ->whereDate('expires_at', '>=', $today->toDateString())
        ->whereDate('expires_at', '<=', $today->copy()->addDays($maxDays)->toDateString())
        ->orderBy('expires_at')
        ->limit($limit)
        ->get();

    if ($memberships->isEmpty()) {
        $this->info('No memberships eligible for renewal reminders.');

        return 0;
    }

    $smsService = app(SmsReminderService::class);

    $sent = 0;
    $skipped = 0;
    $failed = 0;

    foreach ($memberships as $membership) {
        $expiresAt = $membership->expires_at;

        if (! $expiresAt) {
            continue;
        }

        $daysLeft = $today->diffInDays($expiresAt->copy()->startOfDay(), false);

        if (! $days->contains($daysLeft)) {
            continue;
        }

        $reminderKey = 'expires_in_'.$daysLeft.'d';
        $user = $membership->user;

        if (! $user) {
            $failed++;

            continue;
        }

        foreach ($channels as $channel) {
            $alreadyDispatched = MembershipRenewalReminder::query()
                ->where('membership_id', $membership->id)
                ->where('channel', $channel)
                ->where('reminder_key', $reminderKey)
                ->exists();

            if ($alreadyDispatched) {
                $skipped++;

                continue;
            }

            if ($channel === 'email') {
                $email = filter_var((string) $user->email, FILTER_VALIDATE_EMAIL);

                if (! is_string($email) || $email === '') {
                    MembershipRenewalReminder::query()->create([
                        'membership_id' => $membership->id,
                        'user_id' => $user->id,
                        'channel' => 'email',
                        'status' => 'failed',
                        'reminder_key' => $reminderKey,
                        'days_left' => $daysLeft,
                        'meta' => ['error' => 'Missing valid email address.'],
                    ]);

                    $failed++;

                    continue;
                }

                try {
                    Notification::route('mail', $email)->notify(
                        new MembershipRenewalReminderNotification(
                            $user->name,
                            (string) $membership->plan,
                            $daysLeft,
                            $expiresAt,
                            (bool) $membership->auto_renew,
                        )
                    );

                    MembershipRenewalReminder::query()->create([
                        'membership_id' => $membership->id,
                        'user_id' => $user->id,
                        'channel' => 'email',
                        'status' => 'sent',
                        'reminder_key' => $reminderKey,
                        'days_left' => $daysLeft,
                        'sent_at' => now(),
                        'meta' => [
                            'expires_at' => $expiresAt->toDateString(),
                            'auto_renew' => (bool) $membership->auto_renew,
                        ],
                    ]);

                    $sent++;
                } catch (\Throwable $exception) {
                    MembershipRenewalReminder::query()->create([
                        'membership_id' => $membership->id,
                        'user_id' => $user->id,
                        'channel' => 'email',
                        'status' => 'failed',
                        'reminder_key' => $reminderKey,
                        'days_left' => $daysLeft,
                        'meta' => ['error' => $exception->getMessage()],
                    ]);

                    $failed++;
                }

                continue;
            }

            $phone = preg_replace('/\D+/', '', (string) ($user->phone ?? ''));

            if (! is_string($phone) || $phone === '') {
                MembershipRenewalReminder::query()->create([
                    'membership_id' => $membership->id,
                    'user_id' => $user->id,
                    'channel' => 'sms',
                    'status' => 'failed',
                    'reminder_key' => $reminderKey,
                    'days_left' => $daysLeft,
                    'meta' => ['error' => 'Missing phone number.'],
                ]);

                $failed++;

                continue;
            }

            $smsMessage = 'GymFlow: Your '.$membership->plan.' membership expires in '
                .$daysLeft.' day(s) on '.$expiresAt->format('M d, Y').'. Please renew to avoid interruption.';

            $smsResult = $smsService->send($phone, $smsMessage);

            MembershipRenewalReminder::query()->create([
                'membership_id' => $membership->id,
                'user_id' => $user->id,
                'channel' => 'sms',
                'status' => $smsResult['ok'] ? 'sent' : 'failed',
                'reminder_key' => $reminderKey,
                'days_left' => $daysLeft,
                'sent_at' => $smsResult['ok'] ? now() : null,
                'meta' => [
                    'provider_status' => $smsResult['status'],
                    'error' => $smsResult['error'],
                ],
            ]);

            if ($smsResult['ok']) {
                $sent++;
            } else {
                $failed++;
            }
        }
    }

    $this->info("Renewal reminders finished: sent={$sent}, skipped={$skipped}, failed={$failed}.");

    return 0;
})->purpose('Dispatch membership renewal reminders over email and/or SMS for upcoming expiries.');

Schedule::command('memberships:send-renewal-reminders --days=7,3,1 --channels=email,sms --limit=200')
    ->dailyAt('09:00')
    ->withoutOverlapping();

Artisan::command('retention:send-we-miss-you {--days=21} {--limit=50} {--cooldown=7}', function (): int {
    $minimumDays = max(1, (int) $this->option('days'));
    $limit = max(1, (int) $this->option('limit'));
    $cooldownDays = max(1, (int) $this->option('cooldown'));

    $service = app(MemberRetentionService::class);
    $insights = $service->collectInactiveMembers($minimumDays, null, $limit);

    if ($insights->isEmpty()) {
        $this->info('No inactive members found for We Miss You outreach.');

        return 0;
    }

    $sent = 0;
    $skipped = 0;
    $failed = 0;

    foreach ($insights as $insight) {
        $member = $insight['member'];
        $lastSentAt = $insight['last_sent_at'];

        if ($lastSentAt !== null && $lastSentAt->greaterThan(now()->subDays($cooldownDays))) {
            $skipped++;

            continue;
        }

        $email = filter_var((string) $member->email, FILTER_VALIDATE_EMAIL);

        if (! is_string($email) || $email === '') {
            $failed++;

            continue;
        }

        try {
            Notification::route('mail', $email)->notify(
                new WeMissYouNotification(
                    $insight['message_subject'],
                    $insight['message_body'],
                    $insight['days_inactive'],
                    $insight['risk_score'],
                )
            );

            MemberRetentionPing::query()->create([
                'member_id' => $member->id,
                'delivery_channel' => 'email',
                'status' => 'sent',
                'days_inactive' => $insight['days_inactive'],
                'risk_score' => $insight['risk_score'],
                'subject' => $insight['message_subject'],
                'message' => $insight['message_body'],
                'sent_at' => now(),
                'meta' => [
                    'trigger' => 'scheduler',
                    'risk_label' => $insight['risk_label'],
                ],
            ]);

            $sent++;
        } catch (\Throwable $exception) {
            MemberRetentionPing::query()->create([
                'member_id' => $member->id,
                'delivery_channel' => 'email',
                'status' => 'failed',
                'days_inactive' => $insight['days_inactive'],
                'risk_score' => $insight['risk_score'],
                'subject' => $insight['message_subject'],
                'message' => $insight['message_body'],
                'meta' => [
                    'trigger' => 'scheduler',
                    'error' => $exception->getMessage(),
                ],
            ]);

            $failed++;
        }
    }

    $this->info("We Miss You outreach finished: sent={$sent}, skipped={$skipped}, failed={$failed}.");

    return 0;
})->purpose('Send AI-prioritized We Miss You reminders to inactive members.');

Schedule::command('retention:send-we-miss-you --days=21 --limit=50 --cooldown=7')
    ->dailyAt('10:00')
    ->withoutOverlapping();
