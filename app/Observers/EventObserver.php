<?php

namespace App\Observers;

use App\Enums\EventStatus;
use App\Models\Event;
use App\Services\SocietyFollowService;

class EventObserver
{
    public function __construct(private readonly SocietyFollowService $societies) {}

    public function created(Event $event): void
    {
        $this->announce($event);
    }

    public function updated(Event $event): void
    {
        if ($event->wasChanged('status')) {
            $this->announce($event);
        }
    }

    private function announce(Event $event): void
    {
        if ($event->status !== EventStatus::Approved) {
            return;
        }

        $this->societies->notifyFollowers($event);
    }
}
