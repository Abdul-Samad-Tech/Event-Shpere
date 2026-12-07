<?php

namespace App\Notifications;

use App\Constants\GestureConstant;
use App\Constants\MailNoticeConstant;
use App\Constants\RouteConstant;
use App\Models\Event;
use App\Notifications\Support\EventNotice;
use App\Support\DisplayTime;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

class EventReminderNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public Event $event,
        public bool $passNudge = false,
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
        $place = filled($this->event->location)
            ? $this->event->venue.' · '.$this->event->location
            : (string) $this->event->venue;

        if ($this->passNudge) {
            return EventNotice::message(
                subject: MailNoticeConstant::SUBJECT_REMINDER_PREFIX.$this->event->title,
                kicker: MailNoticeConstant::KICKER_PASS,
                greeting: MailNoticeConstant::GREETING_PASS,
                lines: [MailNoticeConstant::LINE_PASS],
                eventTitle: (string) $this->event->title,
                eventWhen: DisplayTime::format($this->event->start_at, 'M j, Y g:i A'),
                eventVenue: $place,
                actionText: MailNoticeConstant::ACTION_PASS,
                actionUrl: route(RouteConstant::DASHBOARD_PARTICIPANT).'#'.GestureConstant::ANCHOR_PASS,
            );
        }

        return EventNotice::message(
            subject: MailNoticeConstant::SUBJECT_REMINDER_PREFIX.$this->event->title,
            kicker: MailNoticeConstant::KICKER_REMINDER,
            greeting: MailNoticeConstant::GREETING_REMINDER,
            lines: [MailNoticeConstant::LINE_REMINDER],
            eventTitle: (string) $this->event->title,
            eventWhen: DisplayTime::format($this->event->start_at, 'M j, Y g:i A'),
            eventVenue: $place,
            actionText: MailNoticeConstant::ACTION_VIEW,
            actionUrl: route(RouteConstant::EVENTS_SHOW, $this->event),
        );
    }

    /**
     * @return array{event_id: int, message: string, pass_nudge: bool}
     */
    public function toArray(object $notifiable): array
    {
        return [
            'event_id' => (int) $this->event->id,
            'message' => 'Reminder for event: '.$this->event->title,
            'pass_nudge' => $this->passNudge,
        ];
    }
}
