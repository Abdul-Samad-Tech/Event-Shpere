<?php

namespace App\Services;

use App\Constants\SocietyConstant;
use App\Enums\EventStatus;
use App\Models\Event;
use App\Models\Society;
use App\Models\User;
use App\Notifications\SocietyEventApprovedNotification;
use Carbon\Carbon;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Notification;

class SocietyFollowService
{
    public function follow(User $user, Society $society): void
    {
        $society->followers()->syncWithoutDetaching([$user->id]);
    }

    public function unfollow(User $user, Society $society): void
    {
        $society->followers()->detach($user->id);
    }

    public function follows(User $user, Society $society): bool
    {
        return $society->followers()->where('users.id', $user->id)->exists();
    }

    public function notifyFollowers(Event $event): void
    {
        if ($event->status !== EventStatus::Approved || $event->society_id === null) {
            return;
        }

        $event->loadMissing('society');
        $followers = $event->society?->followers()->get() ?? collect();

        if ($followers->isEmpty()) {
            return;
        }

        Notification::send($followers, new SocietyEventApprovedNotification($event));
    }

    /**
     * @return Collection<int, Event>
     */
    public function upcomingFor(User $user): Collection
    {
        $societyIds = $user->followedSocieties()->pluck('societies.id');

        if ($societyIds->isEmpty()) {
            return collect();
        }

        return Event::query()
            ->with('society')
            ->whereIn('society_id', $societyIds)
            ->where('status', EventStatus::Approved)
            ->where('end_at', '>=', Carbon::now('UTC'))
            ->orderBy('start_at')
            ->orderBy('id')
            ->limit(SocietyConstant::DASHBOARD_LIMIT)
            ->get();
    }

    /**
     * @return array{upcoming: Collection<int, Event>, past: Collection<int, Event>}
     */
    public function timeline(Society $society): array
    {
        $now = Carbon::now('UTC');

        $upcoming = $society->events()
            ->where('status', EventStatus::Approved)
            ->where('end_at', '>=', $now)
            ->orderBy('start_at')
            ->orderBy('id')
            ->limit(SocietyConstant::TIMELINE_LIMIT)
            ->get();

        $past = $society->events()
            ->where('status', EventStatus::Approved)
            ->where('end_at', '<', $now)
            ->orderByDesc('start_at')
            ->orderByDesc('id')
            ->limit(SocietyConstant::TIMELINE_LIMIT)
            ->get();

        return [
            'upcoming' => $upcoming,
            'past' => $past,
        ];
    }
}
