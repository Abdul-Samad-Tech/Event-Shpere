<?php

namespace App\Events;

use App\Constants\BroadcastConstant;
use Illuminate\Broadcasting\Channel;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class CheckedInCountUpdated implements ShouldBroadcastNow
{
    use Dispatchable;
    use InteractsWithSockets;
    use SerializesModels;

    public function __construct(
        public int $eventId,
        public int $checkedInCount,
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
     * @return array{event_id: int, checked_in_count: int}
     */
    public function broadcastWith(): array
    {
        return [
            'event_id' => $this->eventId,
            'checked_in_count' => $this->checkedInCount,
        ];
    }
}
