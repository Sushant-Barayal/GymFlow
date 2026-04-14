<?php

namespace App\Notifications;

use Carbon\Carbon;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class MembershipRenewalReminderNotification extends Notification
{
    use Queueable;

    public function __construct(
        protected string $memberName,
        protected string $planName,
        protected int $daysLeft,
        protected Carbon $expiresAt,
        protected bool $autoRenew,
    ) {
    }

    /**
     * @return array<int, string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $subject = $this->daysLeft <= 0
            ? 'Membership Renewal Needed - GymFlow'
            : 'Your GymFlow membership expires in '.$this->daysLeft.' day(s)';

        $message = (new MailMessage)
            ->subject($subject)
            ->greeting('Hi '.$this->memberName.',')
            ->line('Your '.$this->planName.' membership is set to expire on '.$this->expiresAt->format('M d, Y').'.');

        if ($this->daysLeft <= 0) {
            $message->line('Your membership has reached its expiry date. Renew now to avoid interruption in class bookings and access.');
        } else {
            $message->line('You have '.$this->daysLeft.' day(s) left before expiry. Renew now to keep uninterrupted access.');
        }

        if ($this->autoRenew) {
            $message->line('Auto-renew appears enabled on your account, but we recommend confirming your payment method is up to date.');
        }

        return $message
            ->line('If you need help, contact the front desk or reply to this email.')
            ->salutation('GymFlow Team');
    }
}
