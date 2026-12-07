<?php

namespace App\Events;

use App\Constants\BroadcastConstant;
use Illuminate\Broadcasting\BroadcastException;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class SessionScheduleUpdated implements ShouldBroadcastNow
{
    use Dispatchable;
    use InteractsWithSockets;
    use SerializesModels;

    public function __construct(public int $eventId) {}

    public static function publish(int $eventId): void
    {
        try {
            event(new self($eventId));
        } catch (BroadcastException) {
            // The agenda stays on polling until the socket is reachable.
        }
    }

    /**
     * @return array<int, Channel>
     */
    public function broadcastOn(): array
    {
        return [
            new Channel(BroadcastConstant::eventChannel($this->eventId)),
        ];
    }

    /**
     * @return array{event_id: int}
     */
    public function broadcastWith(): array
    {
        return [
            'event_id' => $this->eventId,
        ];
    }
}
