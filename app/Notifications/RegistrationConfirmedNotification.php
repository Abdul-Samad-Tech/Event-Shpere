<?php

namespace App\Notifications;

use App\Constants\MailNoticeConstant;
use App\Constants\RouteConstant;
use App\Models\EventRegistration;
use App\Notifications\Support\EventNotice;
use App\Support\DisplayTime;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class RegistrationConfirmedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public EventRegistration $registration,
    ) {}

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
        $event = $this->registration->event;

        return EventNotice::message(
            subject: MailNoticeConstant::SUBJECT_CONFIRMED,
            kicker: MailNoticeConstant::KICKER_CONFIRMED,
            greeting: MailNoticeConstant::GREETING_CONFIRMED,
            lines: [MailNoticeConstant::LINE_CONFIRMED],
            eventTitle: (string) $event->title,
            eventWhen: DisplayTime::format($event->start_at, 'M j, Y g:i A'),
            eventVenue: $this->place((string) $event->venue, $event->location),
            actionText: MailNoticeConstant::ACTION_VIEW,
            actionUrl: route(RouteConstant::EVENTS_SHOW, $event),
        );
    }

    /**
     * @return array{event_id: int, registration_id: int, message: string}
     */
    public function toArray(object $notifiable): array
    {
        return [
            'event_id' => (int) $this->registration->event_id,
            'registration_id' => (int) $this->registration->id,
            'message' => 'Your event registration is confirmed.',
        ];
    }

    private function place(string $venue, ?string $location): string
    {
        return filled($location) ? $venue.' · '.$location : $venue;
    }
}
