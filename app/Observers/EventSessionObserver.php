<?php

namespace App\Observers;

use App\Events\SessionScheduleUpdated;
use App\Models\EventSession;

class EventSessionObserver
{
    public function saved(EventSession $session): void
    {
        $this->broadcast($session);
    }

    public function deleted(EventSession $session): void
    {
        $this->broadcast($session);
    }

    private function broadcast(EventSession $session): void
    {
        SessionScheduleUpdated::publish((int) $session->event_id);
    }
}
