<?php

namespace App\Livewire\Events;

use App\Constants\BroadcastConstant;
use App\Constants\QuestConstant;
use App\Constants\RouteConstant;
use App\Constants\VenueConstant;
use App\Enums\QuestType;
use App\Models\Event;
use App\Services\QuestService;
use App\Services\VenueLayoutService;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Lazy;
use Livewire\Component;

#[Lazy(isolate: false)]
class VenueFloorPlan extends Component
{
    public Event $event;

    public ?string $highlightZone = null;

    /**
     * @var list<string>
     */
    public array $visitedZones = [];

    public string $questFlash = '';

    public function mount(Event $event, ?string $highlightZone = null): void
    {
        $this->event = $event;
        $this->highlightZone = $highlightZone;
    }

    public function placeholder(array $params = []): View
    {
        return view('livewire.placeholders.venue-floor-plan', $params);
    }

    public function visitZone(string $zoneId, QuestService $questService): void
    {
        if (! in_array($zoneId, $this->visitedZones, true)) {
            $this->visitedZones[] = $zoneId;
        }

        $user = auth()->user();

        if ($user === null || count($this->visitedZones) < QuestConstant::MAP_ZONES_REQUIRED) {
            return;
        }

        if ($questService->complete($user, $this->event, QuestType::ExploreMap)) {
            $this->questFlash = 'Venue explorer quest complete.';
            $this->dispatch('quest-completed', code: QuestType::ExploreMap->value);
        }
    }

    public function render(VenueLayoutService $layoutService, QuestService $questService): View
    {
        $user = auth()->user();
        $layout = $layoutService->layoutFor($this->event);
        $payload = $layout->toArray();

        return view('livewire.events.venue-floor-plan', [
            'layoutUrl' => route(RouteConstant::EVENTS_VENUE_LAYOUT, $this->event),
            'initialLayout' => $payload,
            'pollMs' => VenueConstant::LAYOUT_POLL_MS,
            'errorLabel' => VenueConstant::LABEL_LAYOUT_ERROR,
            'orbitHint' => VenueConstant::LABEL_ORBIT_HINT,
            'flatHint' => VenueConstant::LABEL_FLAT_HINT,
            'hallLabel' => VenueConstant::LABEL_HALL,
            'flatLabel' => VenueConstant::LABEL_FLAT,
            'takenLabel' => VenueConstant::LABEL_SEAT_TAKEN,
            'openLabel' => VenueConstant::LABEL_SEAT_OPEN,
            'heatLabel' => VenueConstant::LABEL_HEAT,
            'eventChannel' => BroadcastConstant::eventChannel((int) $this->event->id),
            'liveLabel' => VenueConstant::LABEL_LIVE_VENUE,
            'floorPlanLabel' => VenueConstant::LABEL_FLOOR_PLAN,
            'zones' => $payload['zones'],
            'filledSeats' => $payload['filledSeats'],
            'capacity' => $payload['capacity'],
            'highlightZone' => $this->highlightZone,
            'questCards' => $user !== null ? $questService->cardsFor($user, $this->event) : [],
        ]);
    }
}
