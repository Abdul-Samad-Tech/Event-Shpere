<?php

namespace App\Events;

use App\Constants\BroadcastConstant;
use App\Constants\RouteConstant;
use App\Models\EventAnnouncement;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class EventAnnouncementPosted implements ShouldBroadcastNow
{
    use Dispatchable;
    use InteractsWithSockets;
    use SerializesModels;

    /**
     * @param  list<int>  $recipientIds
     */
    public function __construct(
        public EventAnnouncement $announcement,
        public array $recipientIds,
    ) {}

    /**
     * @return array<int, PrivateChannel>
     */
    public function broadcastOn(): array
    {
        return array_map(
            fn (int $userId): PrivateChannel => new PrivateChannel(BroadcastConstant::userChannel($userId)),
            $this->recipientIds,
        );
    }

    /**
     * @return array{announcement_id: int, event_id: int, event_title: string, body: string, url: string}
     */
    public function broadcastWith(): array
    {
        $this->announcement->loadMissing('event');

        return [
            'announcement_id' => (int) $this->announcement->id,
            'event_id' => (int) $this->announcement->event_id,
            'event_title' => (string) $this->announcement->event->title,
            'body' => (string) $this->announcement->body,
            'url' => route(RouteConstant::EVENTS_SHOW, $this->announcement->event),
        ];
    }
}
