<?php

namespace App\Livewire\Schedule;

use App\Constants\GestureConstant;
use App\Constants\RouteConstant;
use App\Constants\SessionConstant;
use App\Services\SessionScheduleService;
use App\Support\DisplayTime;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('layouts.eventsphere')]
class MySchedule extends Component
{
    public string $day = '';

    public function mount(): void
    {
        if (auth()->user() === null) {
            abort(403);
        }

        $this->day = DisplayTime::convert(Carbon::now('UTC'))?->format('Y-m-d') ?? Carbon::now('UTC')->format('Y-m-d');
    }

    public function previousDay(): void
    {
        $this->shift(-1);
    }

    public function nextDay(): void
    {
        $this->shift(1);
    }

    public function render(SessionScheduleService $schedule): View
    {
        $user = auth()->user();
        $day = Carbon::parse($this->day, DisplayTime::timezone());
        $picks = $user === null ? collect() : $schedule->picksOn($user, $day);

        return view('livewire.schedule.my-schedule', [
            'picks' => $picks,
            'label' => DisplayTime::convert($day)?->format(SessionConstant::DATE_DAY) ?? $this->day,
            'icsUrl' => route(RouteConstant::SCHEDULE_ICS, ['day' => $this->day]),
        ])->title(GestureConstant::LABEL_SCHEDULE);
    }

    private function shift(int $days): void
    {
        $this->day = Carbon::parse($this->day, DisplayTime::timezone())->addDays($days)->format('Y-m-d');
    }
}
