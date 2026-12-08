<?php

namespace App\Services;

use App\Constants\HomeConstant;
use App\Constants\RoleConstant;
use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Models\Attendance;
use App\Models\Event;
use App\Models\EventRegistration;
use App\Models\Feedback;
use App\Models\Society;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

final class HomeService
{
    /**
     * @return array{
     *     stats: array{events: int, registrations: int, checkins: int},
     *     liveEvents: Collection<int, Event>,
     *     upcomingEvents: Collection<int, Event>,
     *     testimonials: Collection<int, Feedback>,
     *     societies: Collection<int, Society>,
     *     leaders: Collection<int, User>,
     *     initialTab: string,
     *     canHost: bool,
     *     signedIn: bool,
     *     bookmarkedIds: list<int>,
     *     matchByEventId: array<int, int>,
     *     fitByEventId: array<int, string>
     * }
     */
    public function payload(?User $user): array
    {
        $shared = Cache::remember(HomeConstant::CACHE_KEY, HomeConstant::CACHE_TTL, function (): array {
            $now = now();

            $liveEvents = $this->approvedEvents()
                ->where('start_at', '<=', $now)
                ->where('end_at', '>=', $now)
                ->orderBy('start_at')
                ->limit(HomeConstant::CAROUSEL_LIMIT)
                ->get();

            $upcomingEvents = $this->approvedEvents()
                ->where('start_at', '>', $now)
                ->orderBy('start_at')
                ->limit(HomeConstant::CAROUSEL_LIMIT)
                ->get();

            $testimonials = Feedback::query()
                ->whereNotNull('comment')
                ->where('comment', '!=', '')
                ->with([
                    'user:id,name',
                    'event:id,title',
                ])
                ->latest()
                ->limit(HomeConstant::TESTIMONIAL_LIMIT)
                ->get();

            return [
                'stats' => [
                    'events' => Event::query()->where('status', EventStatus::Approved)->count(),
                    'registrations' => EventRegistration::query()->where('status', RegistrationStatus::Registered)->count(),
                    'checkins' => Attendance::query()->count(),
                ],
                'liveEvents' => $liveEvents,
                'upcomingEvents' => $upcomingEvents,
                'testimonials' => $testimonials,
                'societies' => $this->topSocieties(),
                'leaders' => $this->leaders(),
                'initialTab' => $liveEvents->isNotEmpty() ? HomeConstant::TAB_LIVE : HomeConstant::TAB_UPCOMING,
            ];
        });

        $eventIds = $shared['liveEvents']
            ->pluck('id')
            ->merge($shared['upcomingEvents']->pluck('id'));

        $bookmarkedIds = $user === null
            ? []
            : $user->bookmarkedEvents()
                ->whereIn('events.id', $eventIds)
                ->pluck('events.id')
                ->all();

        [$matchByEventId, $fitByEventId] = $this->matchData($user, $shared);

        return [
            ...$shared,
            'canHost' => $user !== null && (
                $user->hasRole(RoleConstant::ROLE_ORGANIZER) || $user->hasRole(RoleConstant::ROLE_ADMIN)
            ),
            'signedIn' => $user !== null,
            'bookmarkedIds' => $bookmarkedIds,
            'matchByEventId' => $matchByEventId,
            'fitByEventId' => $fitByEventId,
        ];
    }

    /**
     * @param  array<string, mixed>  $shared
     * @return array{array<int, int>, array<int, string>}
     */
    private function matchData(?User $user, array $shared): array
    {
        if ($user === null) {
            return [[], []];
        }

        $railEvents = $shared['liveEvents']
            ->concat($shared['upcomingEvents'])
            ->unique('id')
            ->values();

        if ($railEvents->isEmpty()) {
            return [[], []];
        }

        $recommendations = app(RecommendationService::class);
        $match = [];
        $fit = [];

        foreach ($railEvents as $event) {
            $percent = $recommendations->matchPercent($user, $event);

            if ($percent === null) {
                continue;
            }

            $match[$event->id] = $percent;
            $reason = $recommendations->fitReason($user, $event);

            if (is_string($reason)) {
                $fit[$event->id] = $reason;
            }
        }

        return [$match, $fit];
    }

    /**
     * @return Collection<int, Society>
     */
    private function topSocieties(): Collection
    {
        return Society::query()
            ->withCount(['events as approved_events_count' => function (Builder $query): void {
                $query->where('status', EventStatus::Approved);
            }])
            ->orderByDesc('approved_events_count')
            ->orderBy('name')
            ->limit(HomeConstant::SOCIETY_LIMIT)
            ->get();
    }

    /**
     * @return Collection<int, User>
     */
    private function leaders(): Collection
    {
        return User::query()
            ->orderByDesc('points')
            ->orderBy('name')
            ->limit(HomeConstant::LEADER_LIMIT)
            ->get(['id', 'name', 'points']);
    }

    private function approvedEvents(): Builder
    {
        return Event::query()
            ->with([
                'category:id,name',
                'media' => fn ($media) => $media->where('collection_name', 'cover'),
            ])
            ->withCount([
                'registrations as registered_count' => function (Builder $registrations): void {
                    $registrations->whereIn('status', [
                        RegistrationStatus::Registered,
                        RegistrationStatus::Offered,
                    ]);
                },
            ])
            ->where('status', EventStatus::Approved);
    }
}
