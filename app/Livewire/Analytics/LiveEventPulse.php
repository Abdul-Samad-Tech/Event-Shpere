<?php

namespace App\Livewire\Analytics;

use App\Constants\BroadcastConstant;
use App\Constants\PulseConstant;
use App\Models\Attendance;
use App\Models\Event;
use App\Services\EventScheduleService;
use App\Services\RegistrationService;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Lazy;
use Livewire\Attributes\On;
use Livewire\Component;

#[Lazy(isolate: false)]
class LiveEventPulse extends Component
{
    public Event $event;

    public int $seatsRemaining = 0;

    public int $registeredCount = 0;

    public int $checkedInCount = 0;

    public string $countdownLabel = '';

    public bool $polling = true;

    public function mount(Event $event): void
    {
        $this->event = $event;
        $this->refreshPulse(app(RegistrationService::class), app(EventScheduleService::class));
    }

    public function placeholder(array $params = []): View
    {
        return view('livewire.placeholders.live-event-pulse', $params);
    }

    #[On('registration-updated')]
    public function onRegistrationUpdated(): void
    {
        $this->refreshPulse(app(RegistrationService::class), app(EventScheduleService::class));
    }

    #[On('attendee-checked-in')]
    public function onAttendeeCheckedIn(): void
    {
        $this->refreshPulse(app(RegistrationService::class), app(EventScheduleService::class));
    }

    public function updateSeatCount(int $seatsRemaining, int $registeredCount): void
    {
        $this->seatsRemaining = $seatsRemaining;
        $this->registeredCount = $registeredCount;
        $this->dispatch('seat-count-updated', seats: $this->seatsRemaining);
    }

    public function updateCheckedInCount(int $checkedInCount): void
    {
        $this->checkedInCount = $checkedInCount;
    }

    public function setPolling(bool $polling): void
    {
        if ($this->polling === $polling) {
            return;
        }

        $this->polling = $polling;
    }

    public function refreshLive(): void
    {
        $this->refreshPulse(app(RegistrationService::class), app(EventScheduleService::class));
    }

    public function refreshCountdown(): void
    {
        $this->refreshLive();
    }

    public function render(EventScheduleService $schedule): View
    {
        $this->countdownLabel = $schedule->label($this->event);

        return view('livewire.analytics.live-event-pulse', [
            'pollSeconds' => PulseConstant::POLL_SECONDS,
            'countdownSeconds' => $schedule->secondsUntilStart($this->event),
            'countdownStatus' => $schedule->status($this->event),
            'upcomingStatus' => PulseConstant::STATUS_UPCOMING,
            'liveStatus' => PulseConstant::STATUS_LIVE,
            'endedStatus' => PulseConstant::STATUS_ENDED,
            'liveLabel' => PulseConstant::LABEL_LIVE_NOW,
            'endedLabel' => PulseConstant::LABEL_ENDED,
            'pulseLabel' => PulseConstant::LABEL_LIVE_PULSE,
            'seatsLabel' => PulseConstant::LABEL_SEATS_LEFT,
            'countdownHeading' => PulseConstant::LABEL_COUNTDOWN,
            'checkedInLabel' => PulseConstant::LABEL_CHECKED_IN,
            'polling' => $this->polling,
            'eventChannel' => BroadcastConstant::eventChannel((int) $this->event->id),
            'connectingLabel' => PulseConstant::LABEL_CONNECTING,
            'socketLabel' => PulseConstant::LABEL_SOCKET,
            'pollingLabel' => PulseConstant::LABEL_POLLING,
            'socketWaitMs' => PulseConstant::SOCKET_WAIT_MS,
        ]);
    }

    private function refreshPulse(RegistrationService $registrationService, EventScheduleService $schedule): void
    {
        $this->event->refresh();
        $this->seatsRemaining = $registrationService->seatsRemaining($this->event);
        $this->registeredCount = $this->event->capacity - $this->seatsRemaining;
        $this->checkedInCount = Attendance::query()
            ->whereNotNull('checked_in_at')
            ->whereHas('registration', function ($query): void {
                $query->where('event_id', $this->event->id);
            })
            ->count();
        $this->countdownLabel = $schedule->label($this->event);
        $this->dispatch('seat-count-updated', seats: $this->seatsRemaining);
    }
}
