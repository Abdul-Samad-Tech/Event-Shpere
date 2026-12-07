<?php

namespace App\Livewire\Events;

use App\Constants\BroadcastConstant;
use App\Constants\PulseConstant;
use App\Constants\RouteConstant;
use App\Constants\SessionConstant;
use App\Exceptions\SessionConflictException;
use App\Exceptions\SessionFullException;
use App\Models\Event;
use App\Models\EventSession;
use App\Services\SessionScheduleService;
use Illuminate\Contracts\View\View;
use Livewire\Component;

class EventAgenda extends Component
{
    public Event $event;

    public string $track = '';

    public string $notice = '';

    public string $warning = '';

    public ?int $pendingId = null;

    public bool $polling = true;

    public function filterTrack(string $track): void
    {
        $this->track = $track;
    }

    public function add(int $sessionId, SessionScheduleService $schedule): void
    {
        $this->store($sessionId, $schedule, false);
    }

    public function confirm(int $sessionId, SessionScheduleService $schedule): void
    {
        $this->store($sessionId, $schedule, true);
    }

    public function remove(int $sessionId, SessionScheduleService $schedule): void
    {
        $user = auth()->user();
        $session = $this->session($sessionId);

        if ($user === null || $session === null) {
            return;
        }

        $schedule->unpick($user, $session);
        $this->notice = SessionConstant::MESSAGE_REMOVED;
        $this->warning = '';
        $this->pendingId = null;
    }

    public function refreshAgenda(): void
    {
        $this->event->refresh();
    }

    public function setPolling(bool $polling): void
    {
        $this->polling = $polling;
    }

    public function render(): View
    {
        $sessions = $this->event->sessions()
            ->withCount('pickers')
            ->when($this->track !== '', fn ($query) => $query->where('track', $this->track))
            ->get();
        $tracks = $this->event->sessions()
            ->whereNotNull('track')
            ->where('track', '!=', '')
            ->orderBy('track')
            ->distinct()
            ->pluck('track');
        $user = auth()->user();
        $picked = $user === null
            ? []
            : $user->sessionPicks()->pluck('event_sessions.id')->map(fn (mixed $id): int => (int) $id)->all();

        return view('livewire.events.event-agenda', [
            'sessions' => $sessions,
            'tracks' => $tracks,
            'picked' => $picked,
            'pollSeconds' => PulseConstant::POLL_SECONDS,
            'eventChannel' => BroadcastConstant::eventChannel((int) $this->event->id),
            'socketWaitMs' => PulseConstant::SOCKET_WAIT_MS,
        ]);
    }

    private function store(int $sessionId, SessionScheduleService $schedule, bool $acknowledge): void
    {
        $user = auth()->user();

        if ($user === null) {
            $this->redirectRoute(RouteConstant::LOGIN);

            return;
        }

        $session = $this->session($sessionId);

        if ($session === null) {
            return;
        }

        try {
            $schedule->pick($user, $session, $acknowledge);
        } catch (SessionConflictException $exception) {
            $this->warning = $exception->getMessage();
            $this->pendingId = $session->id;
            $this->notice = '';

            return;
        } catch (SessionFullException $exception) {
            $this->warning = $exception->getMessage();
            $this->pendingId = null;
            $this->notice = '';

            return;
        }

        $this->notice = SessionConstant::MESSAGE_ADDED;
        $this->warning = '';
        $this->pendingId = null;
    }

    private function session(int $sessionId): ?EventSession
    {
        $session = $this->event->sessions()->whereKey($sessionId)->first();

        return $session instanceof EventSession ? $session : null;
    }
}
