<?php

namespace App\Livewire\Events;

use App\Models\Event;
use App\Services\EventRecapService;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Lazy;
use Livewire\Component;

#[Lazy(isolate: false)]
class EventRecapCard extends Component
{
    public Event $event;

    public function mount(Event $event): void
    {
        $this->event = $event;
    }

    public function placeholder(array $params = []): View
    {
        return view('livewire.placeholders.event-recap-card', $params);
    }

    public function render(EventRecapService $recaps): View
    {
        $user = auth()->user();
        $eligible = $user !== null && $recaps->eligible($user, $this->event);

        return view('livewire.events.event-recap-card', [
            'eligible' => $eligible,
            'recap' => $eligible && $user !== null ? $recaps->snapshot($user, $this->event) : null,
        ]);
    }
}
