<?php

namespace App\Livewire\Events;

use App\Constants\PulseConstant;
use App\Models\Event;
use App\Services\EventScheduleService;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class LiveEventBoard extends Component
{
    public Event $event;

    public function render(EventScheduleService $schedule): View
    {
        return view('livewire.events.live-event-board', [
            'state' => $schedule->liveState($this->event),
            'pollSeconds' => PulseConstant::POLL_SECONDS,
        ]);
    }
}
