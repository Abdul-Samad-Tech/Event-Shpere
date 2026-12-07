<?php

namespace App\Services;

use App\Enums\RegistrationStatus;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\User;
use Carbon\CarbonInterface;
use Illuminate\Support\Collection;

class ScheduleConflictService
{
    public function rangesOverlap(
        ?CarbonInterface $leftStart,
        ?CarbonInterface $leftEnd,
        ?CarbonInterface $rightStart,
        ?CarbonInterface $rightEnd,
    ): bool {
        if ($leftStart === null || $leftEnd === null || $rightStart === null || $rightEnd === null) {
            return false;
        }

        return $leftStart->lt($rightEnd) && $leftEnd->gt($rightStart);
    }

    public function overlaps(Event $left, Event $right): bool
    {
        if ($left->id !== null && $left->id === $right->id) {
            return false;
        }

        return $this->rangesOverlap($left->start_at, $left->end_at, $right->start_at, $right->end_at);
    }

    /**
     * @return Collection<int, Event>
     */
    public function conflictingEvents(User $user, Event $candidate): Collection
    {
        $events = EventRegistration::query()
            ->where('user_id', $user->id)
            ->where('status', RegistrationStatus::Registered)
            ->where('event_id', '!=', $candidate->id)
            ->with('event')
            ->get()
            ->map(fn (EventRegistration $registration): ?Event => $registration->event)
            ->filter()
            ->values();

        return $this->overlapping($candidate, $events);
    }

    /**
     * @param  Collection<int, EventRegistration>  $registrations
     * @return array<int, list<string>>
     */
    public function titlesByEventId(Collection $registrations): array
    {
        $registered = $registrations
            ->filter(fn (EventRegistration $registration): bool => $registration->status === RegistrationStatus::Registered && $registration->event !== null)
            ->values();

        $titles = [];

        foreach ($registrations as $registration) {
            $event = $registration->event;

            if ($event === null || ! in_array($registration->status, [RegistrationStatus::Registered, RegistrationStatus::Offered], true)) {
                continue;
            }

            $matches = $this->overlapping($event, $registered->map(fn (EventRegistration $row): ?Event => $row->event)->filter()->values());

            if ($matches->isEmpty()) {
                continue;
            }

            $titles[(int) $event->id] = $matches->pluck('title')->filter()->values()->all();
        }

        return $titles;
    }

    /**
     * @param  Collection<int, Event>  $events
     * @return Collection<int, Event>
     */
    private function overlapping(Event $candidate, Collection $events): Collection
    {
        return $events
            ->filter(fn (Event $event): bool => $this->overlaps($candidate, $event))
            ->unique('id')
            ->values();
    }
}
