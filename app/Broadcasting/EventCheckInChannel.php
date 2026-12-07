<?php

namespace App\Broadcasting;

use App\Constants\RoleConstant;
use App\Models\Event;
use App\Models\User;

class EventCheckInChannel
{
    public function join(User $user, int $eventId): bool
    {
        if ($user->hasRole(RoleConstant::ROLE_ADMIN)) {
            return true;
        }

        $event = Event::query()->find($eventId);

        if ($event === null) {
            return false;
        }

        return (int) $event->organizer_id === (int) $user->id;
    }
}
