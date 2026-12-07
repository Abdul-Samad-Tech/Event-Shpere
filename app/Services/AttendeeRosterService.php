<?php

namespace App\Services;

use App\Constants\ShowEventConstant;
use App\Enums\RegistrationStatus;
use App\Models\Event;
use App\Models\User;
use Illuminate\Database\Eloquent\Collection;

class AttendeeRosterService
{
    /**
     * People who registered and chose to appear on the public attendee stack.
     *
     * @return array{people: Collection<int, User>, extra: int}
     */
    public function going(Event $event): array
    {
        $query = User::query()
            ->where('show_attendance', true)
            ->whereHas('registrations', function ($query) use ($event): void {
                $query->where('event_id', $event->id)
                    ->where('status', RegistrationStatus::Registered);
            })
            ->orderBy('name');

        $total = (clone $query)->count();
        $people = $query->limit(ShowEventConstant::GOING_PREVIEW)->get();

        return [
            'people' => $people,
            'extra' => max(0, $total - $people->count()),
        ];
    }
}
