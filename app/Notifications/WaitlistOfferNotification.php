<?php

namespace App\Notifications;

use App\Constants\MailNoticeConstant;
use App\Constants\RouteConstant;
use App\Constants\WaitlistConstant;
use App\Models\EventRegistration;
use App\Notifications\Support\EventNotice;
use App\Support\DisplayTime;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class WaitlistOfferNotification extends Notification implements ShouldQueue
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
        return ['mail', 'database'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $this->registration->loadMissing('event');
        $event = $this->registration->event;
        $title = (string) $event?->title;
        $place = filled($event?->location)
            ? $event->venue.' · '.$event->location
            : (string) $event?->venue;

        return EventNotice::message(
            subject: MailNoticeConstant::SUBJECT_CLAIM_PREFIX.$title,
            kicker: MailNoticeConstant::KICKER_CLAIM,
            greeting: MailNoticeConstant::GREETING_CLAIM,
            lines: ['Claim it within '.WaitlistConstant::CLAIM_MINUTES.' minutes or it goes to the next person.'],
            eventTitle: $title,
            eventWhen: DisplayTime::format($event?->start_at, 'M j, Y g:i A'),
            eventVenue: $place,
            actionText: MailNoticeConstant::ACTION_CLAIM,
            actionUrl: $event !== null ? route(RouteConstant::EVENTS_SHOW, $event) : url('/'),
        );
    }

    /**
     * @return array{event_id: int, registration_id: int, message: string, claim_expires_at: string|null}
     */
    public function toArray(object $notifiable): array
    {
        return [
            'event_id' => (int) $this->registration->event_id,
            'registration_id' => (int) $this->registration->id,
            'message' => 'A seat is held for you for '.WaitlistConstant::CLAIM_MINUTES.' minutes.',
            'claim_expires_at' => $this->registration->claim_expires_at?->toIso8601String(),
        ];
    }
}
