<?php

namespace App\Notifications;

use App\Models\EventRegistration;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class WaitlistPromotedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public EventRegistration $registration,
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
        $this->registration->loadMissing('event');
        $eventTitle = (string) $this->registration->event->title;

        return (new MailMessage)
            ->subject('You have been promoted from the waitlist')
            ->greeting('Good news!')
            ->line('A seat opened up for "'.$eventTitle.'".')
            ->line('Your registration is now confirmed.')
            ->action('View event', url('/events/'.$this->registration->event_id));
    }

    /**
     * @return array{event_id: int, registration_id: int, message: string}
     */
    public function toArray(object $notifiable): array
    {
        return [
            'event_id' => (int) $this->registration->event_id,
            'registration_id' => (int) $this->registration->id,
            'message' => 'You have been promoted from the waitlist.',
        ];
    }
}
