<?php

namespace App\Services;

use App\Constants\PulseConstant;
use App\Enums\EventStatus;
use App\Models\Event;
use App\Models\EventAnnouncement;
use App\Models\EventSession;
use Carbon\Carbon;

final class EventScheduleService
{
    public function secondsUntilStart(Event $event): int
    {
        $now = Carbon::now('UTC')->getTimestamp();
        $start = $event->start_at->utc()->getTimestamp();

        return max(0, $start - $now);
    }

    public function status(Event $event): string
    {
        $now = Carbon::now('UTC');

        if ($event->start_at->utc()->greaterThan($now)) {
            return PulseConstant::STATUS_UPCOMING;
        }

        if ($event->end_at->utc()->greaterThan($now)) {
            return PulseConstant::STATUS_LIVE;
        }

        return PulseConstant::STATUS_ENDED;
    }

    public function label(Event $event): string
    {
        $status = $this->status($event);

        if ($status === PulseConstant::STATUS_LIVE) {
            return PulseConstant::LABEL_LIVE_NOW;
        }

        if ($status === PulseConstant::STATUS_ENDED) {
            return PulseConstant::LABEL_ENDED;
        }

        $remaining = $this->secondsUntilStart($event);
        $days = intdiv($remaining, PulseConstant::SECONDS_PER_DAY);
        $hours = intdiv($remaining % PulseConstant::SECONDS_PER_DAY, PulseConstant::SECONDS_PER_HOUR);
        $minutes = intdiv($remaining % PulseConstant::SECONDS_PER_HOUR, PulseConstant::SECONDS_PER_MINUTE);
        $seconds = $remaining % PulseConstant::SECONDS_PER_MINUTE;

        if ($days > 0) {
            return sprintf('%dd %dh %dm %ds', $days, $hours, $minutes, $seconds);
        }

        return sprintf('%dh %dm %ds', $hours, $minutes, $seconds);
    }

    /**
     * Now, the next approved event, and the latest announcement while this event is on.
     *
     * @return array{now: string, next: ?Event, announcement: ?string}|null
     */
    public function liveState(Event $event): ?array
    {
        if ($this->status($event) !== PulseConstant::STATUS_LIVE) {
            return null;
        }

        $sessions = app(SessionScheduleService::class)->nowNext($event);
        $nowLabel = $sessions['now'] instanceof EventSession
            ? $sessions['now']->title
            : (string) $event->title;

        $next = Event::query()
            ->where('status', EventStatus::Approved)
            ->whereKeyNot($event->id)
            ->where('start_at', '>', Carbon::now('UTC'))
            ->orderBy('start_at')
            ->first();

        $announcement = EventAnnouncement::query()
            ->where('event_id', $event->id)
            ->latest('id')
            ->value('body');

        return [
            'now' => $nowLabel,
            'next' => $next,
            'session_next' => $sessions['next'] instanceof EventSession ? $sessions['next']->title : null,
            'announcement' => is_string($announcement) && $announcement !== '' ? $announcement : null,
        ];
    }
}
