<?php

namespace App\Services;

use App\Constants\RecapConstant;
use App\Constants\RouteConstant;
use App\Enums\RegistrationStatus;
use App\Models\Attendance;
use App\Models\Event;
use App\Models\User;
use App\Models\UserBadge;
use App\Constants\PulseConstant;
use App\Types\EventRecapSnapshot;

class EventRecapService
{
    public function __construct(
        private readonly EventScheduleService $schedule,
    ) {}

    public function eligible(User $user, Event $event): bool
    {
        if ($this->schedule->status($event) !== PulseConstant::STATUS_ENDED) {
            return false;
        }

        return Attendance::query()
            ->whereNotNull('checked_in_at')
            ->whereHas('registration', function ($query) use ($user, $event): void {
                $query->where('user_id', $user->id)
                    ->where('event_id', $event->id)
                    ->where('status', RegistrationStatus::Registered);
            })
            ->exists();
    }

    public function snapshot(User $user, Event $event): EventRecapSnapshot
    {
        $attended = Attendance::query()
            ->whereNotNull('checked_in_at')
            ->whereHas('registration', function ($query) use ($user): void {
                $query->where('user_id', $user->id)
                    ->where('status', RegistrationStatus::Registered);
            })
            ->with('registration.event')
            ->get();

        $hours = 0.0;

        foreach ($attended as $row) {
            $host = $row->registration?->event;

            if ($host?->start_at === null || $host->end_at === null) {
                continue;
            }

            $hours += max(0, $host->start_at->diffInMinutes($host->end_at) / 60);
        }

        $user->refresh();

        return new EventRecapSnapshot(
            name: (string) $user->name,
            eventTitle: (string) $event->title,
            eventsAttended: $attended->count(),
            hours: round($hours, 1),
            hoursLabel: RecapConstant::hoursLabel($hours),
            points: (int) $user->points,
            badges: UserBadge::query()->where('user_id', $user->id)->count(),
            imageUrl: route(RouteConstant::EVENTS_RECAP_IMAGE, $event),
        );
    }
}
