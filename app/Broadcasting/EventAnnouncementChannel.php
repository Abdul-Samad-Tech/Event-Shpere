<?php

namespace App\Broadcasting;

use App\Models\User;
use App\Services\EventAnnouncementService;

class EventAnnouncementChannel
{
    public function __construct(
        private readonly EventAnnouncementService $announcements,
    ) {}

    public function join(User $user, int $eventId): bool
    {
        return $this->announcements->canHear($user, $eventId);
    }
}
