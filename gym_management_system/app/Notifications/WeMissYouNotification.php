<?php

namespace App\Notifications;

use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class WeMissYouNotification extends Notification
{
    use Queueable;

    public function __construct(
        protected string $subjectLine,
        protected string $messageBody,
        protected int $daysInactive,
        protected int $riskScore,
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
        $mail = (new MailMessage)
            ->subject($this->subjectLine)
            ->greeting('Hello from GymFlow!')
            ->line('Your current inactivity score is '.$this->riskScore.' after '.$this->daysInactive.' inactive day(s).');

        $lines = preg_split('/\r\n|\r|\n/', trim($this->messageBody));

        if (is_array($lines)) {
            foreach ($lines as $line) {
                $cleanLine = trim($line);

                if ($cleanLine !== '') {
                    $mail->line($cleanLine);
                }
            }
        }

        return $mail->salutation('GymFlow Team');
    }
}
