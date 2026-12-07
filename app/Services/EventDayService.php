<?php

namespace App\Services;

use App\Constants\EventDayConstant;
use App\Constants\PulseConstant;
use App\Constants\RouteConstant;
use App\Constants\VenueConstant;
use App\Enums\RegistrationStatus;
use App\Models\Event;
use App\Models\EventAnnouncement;
use App\Models\EventRegistration;
use App\Models\EventSession;
use App\Models\User;
use App\Types\EventDaySnapshot;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

class EventDayService
{
    public function __construct(
        private readonly EventScheduleService $schedule,
        private readonly SessionScheduleService $sessions,
        private readonly DoorOpsService $doorOps,
    ) {}

    public function forUser(User $user): ?EventDaySnapshot
    {
        $registration = $this->focusRegistration($user);

        if ($registration?->event === null) {
            return null;
        }

        return $this->snapshot($user, $registration);
    }

    public function snapshot(User $user, EventRegistration $registration): EventDaySnapshot
    {
        $event = $registration->event;
        $status = $this->schedule->status($event);
        $dayStatus = $status === PulseConstant::STATUS_LIVE
            ? EventDayConstant::STATUS_LIVE
            : EventDayConstant::STATUS_SOON;
        $nowNext = $this->sessions->nowNext($event);
        $focusSession = $this->focusSession($user, $nowNext);
        $room = filled($focusSession?->room) ? (string) $focusSession->room : null;
        $gate = $this->doorOps->suggestedGate($event);
        $announcement = EventAnnouncement::query()
            ->where('event_id', $event->id)
            ->latest('id')
            ->value('body');

        return new EventDaySnapshot(
            registrationId: (int) $registration->id,
            eventId: (int) $event->id,
            eventTitle: (string) $event->title,
            eventSlug: (string) $event->slug,
            status: $dayStatus,
            startsInSeconds: $this->schedule->secondsUntilStart($event),
            nowTitle: $nowNext['now'] instanceof EventSession
                ? $nowNext['now']->title
                : ($dayStatus === EventDayConstant::STATUS_LIVE ? (string) $event->title : null),
            nextTitle: $nowNext['next'] instanceof EventSession ? $nowNext['next']->title : null,
            announcement: is_string($announcement) && $announcement !== '' ? $announcement : null,
            roomLabel: $room,
            highlightZone: $this->zoneForRoom($room),
            suggestedGateId: $gate['id'],
            suggestedGateLabel: $gate['label'],
            suggestedQueueLabel: $gate['queueLabel'],
            offlineUrl: route(RouteConstant::DASHBOARD_EVENT_DAY),
            scheduleUrl: route(RouteConstant::SCHEDULE),
            scheduleIcsUrl: route(RouteConstant::SCHEDULE_ICS),
        );
    }

    /**
     * @param  Collection<int, EventRegistration>|null  $registrations
     */
    public function focusRegistration(User $user, ?Collection $registrations = null): ?EventRegistration
    {
        $rows = $registrations ?? EventRegistration::query()
            ->with('event')
            ->where('user_id', $user->id)
            ->where('status', RegistrationStatus::Registered)
            ->get();

        $now = Carbon::now('UTC');
        $horizon = $now->copy()->addHours(EventDayConstant::SOON_HOURS);

        return $rows
            ->filter(function (EventRegistration $registration) use ($now, $horizon): bool {
                $event = $registration->event;

                if ($event === null || $event->start_at === null) {
                    return false;
                }

                $end = $event->end_at ?? $event->start_at;

                if ($end->lt($now)) {
                    return false;
                }

                return $event->start_at->lte($horizon);
            })
            ->sortBy(function (EventRegistration $registration): array {
                $event = $registration->event;
                $live = $this->schedule->status($event) === PulseConstant::STATUS_LIVE ? 0 : 1;

                return [$live, $event?->start_at?->getTimestamp() ?? PHP_INT_MAX];
            })
            ->first();
    }

    public function zoneForRoom(?string $room): ?string
    {
        if (! filled($room)) {
            return null;
        }

        $needle = Str::lower(trim($room));
        $map = [
            VenueConstant::ZONE_STAGE => [VenueConstant::ZONE_STAGE, Str::lower(VenueConstant::LABEL_STAGE)],
            VenueConstant::ZONE_FOYER => [VenueConstant::ZONE_FOYER, Str::lower(VenueConstant::LABEL_FOYER), 'lobby', 'entrance'],
            VenueConstant::ZONE_SEATING => [VenueConstant::ZONE_SEATING, Str::lower(VenueConstant::LABEL_SEATING), 'hall', 'room', 'auditorium'],
        ];

        foreach ($map as $zoneId => $tokens) {
            foreach ($tokens as $token) {
                if ($token !== '' && str_contains($needle, $token)) {
                    return $zoneId;
                }
            }
        }

        return VenueConstant::ZONE_SEATING;
    }

    /**
     * @param  array{now: ?EventSession, next: ?EventSession}  $nowNext
     */
    private function focusSession(User $user, array $nowNext): ?EventSession
    {
        foreach ([$nowNext['now'], $nowNext['next']] as $session) {
            if ($session instanceof EventSession && $this->sessions->picked($user, $session)) {
                return $session;
            }
        }

        return $nowNext['now'] ?? $nowNext['next'];
    }
}
