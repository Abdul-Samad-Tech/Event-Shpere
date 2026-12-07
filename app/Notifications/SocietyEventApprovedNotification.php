<?php

namespace App\Notifications;

use App\Constants\SocietyConstant;
use App\Models\Event;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Notification;

class SocietyEventApprovedNotification extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        public Event $event,
    ) {}

    /**
     * @return list<string>
     */
    public function via(object $notifiable): array
    {
        return ['database'];
    }

    /**
     * @return array{event_id: int, event_title: string, society_id: int, society_name: string, message: string}
     */
    public function toArray(object $notifiable): array
    {
        $this->event->loadMissing('society');
        $society = (string) $this->event->society?->name;
        $title = (string) $this->event->title;

        return [
            'event_id' => (int) $this->event->id,
            'event_title' => $title,
            'society_id' => (int) $this->event->society_id,
            'society_name' => $society,
            'message' => SocietyConstant::approvedMessage($society, $title),
        ];
    }
}
