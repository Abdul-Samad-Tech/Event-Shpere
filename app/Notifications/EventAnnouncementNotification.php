<?php

namespace App\Notifications;

use App\Models\EventAnnouncement;
use Illuminate\Bus\Queueable;
use Illuminate\Notifications\Notification;

class EventAnnouncementNotification extends Notification
{
    use Queueable;

    public function __construct(
        public EventAnnouncement $announcement,
    ) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array{announcement_id: int, event_id: int, event_title: string, body: string, message: string}
     */
    public function toArray(object $notifiable): array
    {
        $this->announcement->loadMissing('event');
        $body = (string) $this->announcement->body;

        return [
            'announcement_id' => (int) $this->announcement->id,
            'event_id' => (int) $this->announcement->event_id,
            'event_title' => (string) $this->announcement->event->title,
            'body' => $body,
            'message' => $body,
        ];
    }
}
