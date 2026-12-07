<?php

namespace App\Livewire\Dashboard;

use App\Constants\DashboardConstant;
use App\Constants\RoleConstant;
use App\Constants\UiConstant;
use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Exceptions\AiRateLimitedException;
use App\Jobs\SendEventReminderJob;
use App\Models\Attendance;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\User;
use App\Services\AiAssistantService;
use App\Services\DoorOpsService;
use App\Services\OrganizerInsightsService;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Lazy;
use Livewire\Component;

#[Layout('layouts.eventsphere')]
#[Lazy]
class OrganizerDashboard extends Component
{
    public User $user;

    /**
     * @var array<int, string>
     */
    public array $sentiments = [];

    public string $sentimentError = '';

    public string $actionFlash = '';

    public int $opsEventId = 0;

    public function mount(): void
    {
        $user = auth()->user();

        if ($user === null) {
            abort(403);
        }

        if (! $user->hasRole(RoleConstant::ROLE_ORGANIZER) && ! $user->hasRole(RoleConstant::ROLE_ADMIN)) {
            abort(403);
        }

        $this->user = $user;
    }

    public function summarizeFeedback(int $eventId, AiAssistantService $assistant): void
    {
        $event = $this->ownedEvent($eventId);
        $this->sentimentError = '';

        try {
            $this->sentiments[$eventId] = $assistant->summarizeFeedback($event)->summary;
        } catch (AiRateLimitedException $exception) {
            $this->sentimentError = $exception->getMessage();
        }
    }

    public function applySuggestedCapacity(int $capacity): void
    {
        $this->applyCapacity($capacity);
    }

    public function applyOverbookCapacity(int $capacity): void
    {
        $this->applyCapacity($capacity);
    }

    public function remindUnopenedPasses(): void
    {
        $event = $this->focusFromState();

        if ($event === null) {
            return;
        }

        SendEventReminderJob::dispatch($event, true);
        $this->actionFlash = DashboardConstant::LABEL_REMIND_SENT;
    }

    public function placeholder(array $params = []): View
    {
        return view('livewire.placeholders.organizer-dashboard', $params);
    }

    public function render(DoorOpsService $doorOps, OrganizerInsightsService $insights): View
    {
        /** @var Collection<int, Event> $events */
        $events = Event::query()
            ->with(['category', 'media'])
            ->where('organizer_id', $this->user->id)
            ->orderByDesc('start_at')
            ->get();

        $eventIds = $events->pluck('id');

        $totalRegistrations = EventRegistration::query()
            ->whereIn('event_id', $eventIds)
            ->where('status', RegistrationStatus::Registered)
            ->count();

        $totalCheckedIn = Attendance::query()
            ->whereNotNull('checked_in_at')
            ->whereHas('registration', function ($query) use ($eventIds): void {
                $query->whereIn('event_id', $eventIds);
            })
            ->count();

        $trend = EventRegistration::query()
            ->whereIn('event_id', $eventIds)
            ->where('created_at', '>=', now()->subDays(13)->startOfDay())
            ->selectRaw('DATE(created_at) as day, COUNT(*) as total')
            ->groupBy('day')
            ->pluck('total', 'day');

        $registrationTrend = collect(range(13, 0))
            ->map(fn (int $i) => now()->subDays($i)->toDateString())
            ->map(fn (string $day) => (int) ($trend[$day] ?? 0))
            ->all();

        $pendingCount = $events->where('status', EventStatus::Pending)->count();
        $approvedCount = $events->where('status', EventStatus::Approved)->count();
        $focus = $this->focusEvent($events);

        if ($focus instanceof Event && $this->opsEventId === 0) {
            $this->opsEventId = (int) $focus->id;
        }

        return view('livewire.dashboard.organizer-dashboard', [
            'events' => $events,
            'totalRegistrations' => $totalRegistrations,
            'totalCheckedIn' => $totalCheckedIn,
            'registrationTrend' => $registrationTrend,
            'pendingCount' => $pendingCount,
            'approvedCount' => $approvedCount,
            'focus' => $focus,
            'ops' => $focus instanceof Event ? $doorOps->snapshot($focus) : null,
            'kpis' => $focus instanceof Event ? $insights->kpis($focus) : null,
            'createLabel' => UiConstant::LABEL_CREATE_EVENT,
        ]);
    }

    private function applyCapacity(int $capacity): void
    {
        $event = $this->focusFromState();

        if ($event === null || $capacity < 1) {
            return;
        }

        $event->update(['capacity' => $capacity]);
        $this->actionFlash = DashboardConstant::LABEL_CAPACITY_APPLIED;
    }

    private function focusFromState(): ?Event
    {
        if ($this->opsEventId <= 0) {
            return null;
        }

        return $this->ownedEvent($this->opsEventId);
    }

    private function ownedEvent(int $eventId): Event
    {
        return Event::query()
            ->where('organizer_id', $this->user->id)
            ->findOrFail($eventId);
    }

    /**
     * @param  Collection<int, Event>  $events
     */
    private function focusEvent(Collection $events): ?Event
    {
        $chosen = $events->firstWhere('id', $this->opsEventId);

        if ($chosen instanceof Event) {
            return $chosen;
        }

        $now = Carbon::now('UTC');

        return $events
            ->sortBy(fn (Event $event): int => (int) abs($now->diffInSeconds($event->start_at ?? $now, false)))
            ->first();
    }
}
