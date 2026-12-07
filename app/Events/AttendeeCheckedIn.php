<?php

namespace App\Events;

use App\Constants\BroadcastConstant;
use Illuminate\Broadcasting\InteractsWithSockets;
use Illuminate\Broadcasting\PrivateChannel;
use Illuminate\Contracts\Broadcasting\ShouldBroadcastNow;
use Illuminate\Foundation\Events\Dispatchable;
use Illuminate\Queue\SerializesModels;

class AttendeeCheckedIn implements ShouldBroadcastNow
{
    use Dispatchable;
    use InteractsWithSockets;
    use SerializesModels;

    public function __construct(
        public int $eventId,
        public string $attendeeName,
        public string $checkedInAt,
        public int $totalCheckedIn,
    ) {}

    /**
     * @return array<int, PrivateChannel>
     */
    public function broadcastOn(): array
    {
        return [
            new PrivateChannel(BroadcastConstant::checkInChannel($this->eventId)),
        ];
    }

    /**
     * @return array{attendee_name: string, checked_in_at: string, total_checked_in: int}
     */
    public function broadcastWith(): array
    {
        return [
            'attendee_name' => $this->attendeeName,
            'checked_in_at' => $this->checkedInAt,
            'total_checked_in' => $this->totalCheckedIn,
        ];
    }
}
