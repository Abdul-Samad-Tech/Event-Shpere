<?php

namespace App\Livewire\Gamification;

use App\Constants\UiConstant;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Lazy;
use Livewire\Component;

#[Layout('layouts.eventsphere')]
#[Lazy]
class Leaderboard extends Component
{
    public function placeholder(array $params = []): View
    {
        return view('livewire.placeholders.leaderboard', $params);
    }

    public function render(): View
    {
        /** @var Collection<int, User> $leaders */
        $leaders = User::query()
            ->withCount(['badges', 'questCompletions'])
            ->orderByDesc('points')
            ->orderBy('name')
            ->limit(UiConstant::LEADERBOARD_LIMIT)
            ->get();

        return view('livewire.gamification.leaderboard', [
            'leaders' => $leaders,
        ]);
    }
}
