<?php

namespace App\Livewire\Attendance;

use App\Constants\RoleConstant;
use App\Constants\UiConstant;
use App\Models\Attendance;
use App\Models\Event;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Lazy;
use Livewire\Attributes\On;
use Livewire\Component;

#[Layout('layouts.eventsphere')]
#[Lazy]
class CheckInList extends Component
{
    public Event $event;

    public function mount(Event $event): void
    {
        $user = auth()->user();

        if ($user === null) {
            abort(403);
        }

        $isOwner = (int) $event->organizer_id === (int) $user->id;
        $isAdmin = $user->hasRole(RoleConstant::ROLE_ADMIN);

        if (! $isOwner && ! $isAdmin) {
            abort(403);
        }

        $this->event = $event;
    }

    public function placeholder(array $params = []): View
    {
        return view('livewire.placeholders.check-in-list', $params);
    }

    #[On('attendee-checked-in')]
    public function refreshList(): void
    {
        // Re-render via Livewire; polling also refreshes.
    }

    /**
     * @return Collection<int, Attendance>
     */
    public function checkIns(): Collection
    {
        return Attendance::query()
            ->whereNotNull('checked_in_at')
            ->whereHas('registration', function ($query): void {
                $query->where('event_id', $this->event->id);
            })
            ->with(['registration.user'])
            ->orderByDesc('checked_in_at')
            ->limit(50)
            ->get();
    }

    public function render(): View
    {
        return view('livewire.attendance.check-in-list', [
            'checkIns' => $this->checkIns(),
            'pollSeconds' => UiConstant::CHECKIN_POLL_SECONDS,
        ]);
    }
}
