<?php

namespace App\Livewire\Societies;

use App\Constants\RouteConstant;
use App\Models\Society;
use App\Services\SocietyFollowService;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.eventsphere')]
class SocietyProfile extends Component
{
    public Society $society;

    public function mount(Society $society): void
    {
        $this->society = $society->loadCount('followers')->load('owner');
    }

    public function toggleFollow(SocietyFollowService $follows): void
    {
        $user = auth()->user();

        if ($user === null) {
            $this->redirectRoute(RouteConstant::LOGIN);

            return;
        }

        if ($follows->follows($user, $this->society)) {
            $follows->unfollow($user, $this->society);
        } else {
            $follows->follow($user, $this->society);
        }

        $fresh = $this->society->fresh();

        if ($fresh instanceof Society) {
            $this->society = $fresh->loadCount('followers')->load('owner');
        }
    }

    public function render(SocietyFollowService $follows): View
    {
        $user = auth()->user();
        $timeline = $follows->timeline($this->society);

        return view('livewire.societies.society-profile', [
            'following' => $user !== null && $follows->follows($user, $this->society),
            'upcoming' => $timeline['upcoming'],
            'past' => $timeline['past'],
        ])->title($this->society->name);
    }
}
