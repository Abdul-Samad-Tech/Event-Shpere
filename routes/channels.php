<?php

use App\Broadcasting\EventAnnouncementChannel;
use App\Broadcasting\EventCheckInChannel;
use App\Constants\BroadcastConstant;
use App\Models\User;
use Illuminate\Support\Facades\Broadcast;

/*
| Seat counts and check-in totals use the public channel event.{id}
| (see SeatCountUpdated and CheckedInCountUpdated). Those numbers are
| already visible on the event page, so guests can subscribe without
| an auth handshake. Private channels below stay authorized.
*/

Broadcast::channel(BroadcastConstant::USER_CHANNEL, function (User $user, int $id): bool {
    return (int) $user->id === $id;
});

Broadcast::channel(BroadcastConstant::EVENT_CHECKIN_CHANNEL, EventCheckInChannel::class);

Broadcast::channel(BroadcastConstant::EVENT_ANNOUNCEMENT_CHANNEL, EventAnnouncementChannel::class);
