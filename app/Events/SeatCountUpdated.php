<?php

namespace App\Events;

use App\Constants\BroadcastConstant;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class SeatCountUpdated implements ShouldBroadcastNow
{
    use Dispatchable;
    use InteractsWithSockets;
    use SerializesModels;

    public function __construct(
        public int $eventId,
        public int $seatsRemaining,
        public int $registeredCount,
    ) {}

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
     * @return array{event_id: int, seats_remaining: int, registered_count: int}
     */
    public function broadcastWith(): array
    {
        return [
            'event_id' => $this->eventId,
            'seats_remaining' => $this->seatsRemaining,
            'registered_count' => $this->registeredCount,
        ];
    }
}
