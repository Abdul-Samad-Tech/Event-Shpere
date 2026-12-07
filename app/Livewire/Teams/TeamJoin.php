<?php

namespace App\Livewire\Teams;

use App\Constants\RouteConstant;
use App\Constants\TeamConstant;
use App\Services\TeamService;
use Illuminate\Contracts\View\View;
use InvalidArgumentException;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.eventsphere')]
class TeamJoin extends Component
{
    public string $token = '';

    public string $error = '';

    public function mount(string $token, TeamService $teams): void
    {
        $this->token = $token;
        $user = auth()->user();

        if ($user === null) {
            session(['url.intended' => url()->current()]);
            $this->redirectRoute(RouteConstant::LOGIN, navigate: true);

            return;
        }

        try {
            $team = $teams->join($user, $token);
            $team->loadMissing('event');
            session()->flash('status', TeamConstant::MESSAGE_JOINED);

            if ($team->event !== null) {
                $this->redirectRoute(RouteConstant::EVENTS_SHOW, $team->event, navigate: true);
            }
        } catch (InvalidArgumentException $exception) {
            $this->error = $exception->getMessage();
        }
    }

    public function render(): View
    {
        return view('livewire.teams.team-join');
    }
}
