<?php

namespace App\Notifications;

use App\Models\Certificate;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class CertificateIssuedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public Certificate $certificate,
    ) {
    }

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $this->certificate->loadMissing('registration.event');

        $eventTitle = (string) $this->certificate->registration->event->title;

        return (new MailMessage)
            ->subject('Your certificate is ready')
            ->greeting('Congratulations!')
            ->line('Your certificate for "'.$eventTitle.'" has been issued.')
            ->line('Verification code: '.$this->certificate->verification_code)
            ->action('Verify certificate', url('/verify/'.$this->certificate->verification_code));
    }

    /**
     * @return array{certificate_id: int, verification_code: string, message: string}
     */
    public function toArray(object $notifiable): array
    {
        return [
            'certificate_id' => (int) $this->certificate->id,
            'verification_code' => (string) $this->certificate->verification_code,
            'message' => 'Your event certificate has been issued.',
        ];
    }
}
