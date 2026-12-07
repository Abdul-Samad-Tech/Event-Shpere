<?php

namespace App\Services;

use App\Constants\BrowseConstant;
use App\Constants\RouteConstant;
use App\Constants\ShowEventConstant;
use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Models\Event;
use App\Models\EventCategory;
use App\Support\DisplayTime;
use Carbon\Carbon;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Throwable;

final class EventBrowseService
{
    /**
     * @param  array{
     *     search?: string,
     *     category_id?: string,
     *     venue?: string,
     *     date_from?: string,
     *     date_to?: string,
     *     sort?: string,
     *     when?: string,
     *     seats?: bool,
     *     saved?: bool,
     *     interests?: bool,
     *     interest_ids?: list<int>,
     *     user_id?: int|null,
     * }  $filters
     */
    public function filtered(array $filters): Builder
    {
        $search = (string) ($filters['search'] ?? '');
        $categoryId = (string) ($filters['category_id'] ?? '');
        $venue = (string) ($filters['venue'] ?? '');
        $dateFrom = (string) ($filters['date_from'] ?? '');
        $dateTo = (string) ($filters['date_to'] ?? '');
        $when = (string) ($filters['when'] ?? '');
        $interestIds = array_values(array_map('intval', $filters['interest_ids'] ?? []));
        $userId = isset($filters['user_id']) ? (int) $filters['user_id'] : null;

        $query = Event::query()
            ->with([
                'category',
                'organizer',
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

        if ($search !== '') {
            $term = '%'.$search.'%';
            $query->where(function (Builder $inner) use ($term): void {
                $inner->where('title', 'like', $term)
                    ->orWhere('description', 'like', $term)
                    ->orWhere('venue', 'like', $term)
                    ->orWhere('location', 'like', $term);
            });
        }

        if ($categoryId !== '' && ctype_digit($categoryId)) {
            $query->where('event_category_id', (int) $categoryId);
        }

        if ($venue !== '') {
            $term = '%'.$venue.'%';
            $query->where(function (Builder $inner) use ($term): void {
                $inner->where('venue', 'like', $term)
                    ->orWhere('location', 'like', $term);
            });
        }

        $from = $this->day($dateFrom, true);
        $to = $this->day($dateTo, false);

        if ($from !== null && $to !== null && $to->lessThan($from)) {
            [$from, $to] = [$to->copy()->startOfDay(), $from->copy()->endOfDay()];
        }

        if ($from !== null) {
            $query->where('start_at', '>=', $from);
        }

        if ($to !== null) {
            $query->where('start_at', '<=', $to);
        }

        $window = $this->whenWindow($when);

        if ($window !== null) {
            $query->where('start_at', '<=', $window['end'])
                ->where('end_at', '>=', $window['start']);
        }

        if (($filters['seats'] ?? false) === true) {
            $query->whereRaw(
                'events.capacity > (select count(*) from event_registrations where event_registrations.event_id = events.id and event_registrations.status in (?, ?))',
                [RegistrationStatus::Registered->value, RegistrationStatus::Offered->value],
            );
        }

        if (($filters['saved'] ?? false) === true) {
            if ($userId === null) {
                $query->whereRaw('0 = 1');
            } else {
                $query->whereHas('bookmarkers', function (Builder $bookmarkers) use ($userId): void {
                    $bookmarkers->where('users.id', $userId);
                });
            }
        }

        if (($filters['interests'] ?? false) === true) {
            if ($interestIds === []) {
                $query->whereRaw('0 = 1');
            } else {
                $query->whereIn('event_category_id', $interestIds);
            }
        }

        $this->applySort($query, $this->sort((string) ($filters['sort'] ?? '')));

        return $query;
    }

    public function spotlight(Event $event): ?string
    {
        $start = $event->start_at?->copy()->utc();
        $end = $event->end_at?->copy()->utc();
        $now = Carbon::now('UTC');

        if ($start === null || $end === null || $end->lt($now)) {
            return null;
        }

        $live = $start->lte($now) && $end->gte($now);
        $soon = $end->lte($now->copy()->addMinutes(BrowseConstant::CLOSING_SOON_MINUTES))
            && ($live || $start->lte($now->copy()->addMinutes(BrowseConstant::CLOSING_SOON_MINUTES)));

        if ($soon) {
            return BrowseConstant::SPOTLIGHT_CLOSING;
        }

        if ($live) {
            return BrowseConstant::SPOTLIGHT_HAPPENING;
        }

        return null;
    }

    /**
     * @param  Collection<int, Event>  $events
     * @return list<array{key: string, label: string, events: Collection<int, Event>}>
     */
    public function days(Collection $events): array
    {
        $zone = DisplayTime::timezone();

        return $events
            ->groupBy(function (Event $event) use ($zone): string {
                return $event->start_at->copy()->timezone($zone)->toDateString();
            })
            ->map(function (Collection $dayEvents, string $key) use ($zone): array {
                return [
                    'key' => $key,
                    'label' => Carbon::parse($key, $zone)->format(BrowseConstant::DATE_DAY),
                    'events' => $dayEvents->values(),
                ];
            })
            ->values()
            ->all();
    }

    /**
     * @param  array<string, mixed>  $filters
     * @return array{
     *     date_events: Collection<int, Event>,
     *     category: ?array{id: int, name: string},
     *     category_events: Collection<int, Event>,
     *     relax_seats: bool,
     *     relax_saved: bool,
     *     relax_interests: bool,
     *     pick_interests: bool,
     * }
     */
    public function suggestions(array $filters): array
    {
        $dateActive = ($filters['when'] ?? '') !== ''
            || ($filters['date_from'] ?? '') !== ''
            || ($filters['date_to'] ?? '') !== '';
        $dateEvents = $dateActive
            ? $this->closest($this->filtered(array_merge($filters, [
                'when' => '',
                'date_from' => '',
                'date_to' => '',
            ])))
            : collect();

        $category = null;
        $categoryEvents = collect();
        $nearby = $this->nearbyCategory($filters);

        if ($nearby !== null) {
            $category = ['id' => (int) $nearby->id, 'name' => (string) $nearby->name];
            $categoryEvents = $this->filtered(array_merge($filters, [
                'category_id' => (string) $nearby->id,
            ]))->limit(BrowseConstant::SUGGESTION_LIMIT)->get();
        }

        $interestIds = $filters['interest_ids'] ?? [];

        return [
            'date_events' => $dateEvents,
            'category' => $category,
            'category_events' => $categoryEvents,
            'relax_seats' => ($filters['seats'] ?? false) === true && $this->filtered(array_merge($filters, ['seats' => false]))->exists(),
            'relax_saved' => ($filters['saved'] ?? false) === true && $this->filtered(array_merge($filters, ['saved' => false]))->exists(),
            'relax_interests' => ($filters['interests'] ?? false) === true
                && $interestIds !== []
                && $this->filtered(array_merge($filters, ['interests' => false]))->exists(),
            'pick_interests' => ($filters['interests'] ?? false) === true && $interestIds === [],
        ];
    }

    public function sort(string $sort): string
    {
        return in_array($sort, BrowseConstant::SORTS, true) ? $sort : BrowseConstant::SORT_SOONEST;
    }

    public function view(string $view): string
    {
        return in_array($view, BrowseConstant::VIEWS, true) ? $view : BrowseConstant::VIEW_GRID;
    }

    /**
     * @return array{label: string, tone: string}
     */
    public function seatBadge(Event $event): array
    {
        $registered = (int) ($event->registered_count ?? 0);
        $left = max(0, (int) $event->capacity - $registered);

        if ($left === 0) {
            return [
                'label' => __(BrowseConstant::LABEL_WAITLIST),
                'tone' => BrowseConstant::TONE_WAITLIST,
            ];
        }

        if ($left <= BrowseConstant::ALMOST_FULL_AT) {
            return [
                'label' => __(BrowseConstant::LABEL_ALMOST_FULL),
                'tone' => BrowseConstant::TONE_SOON,
            ];
        }

        return [
            'label' => $left.' '.__(BrowseConstant::LABEL_SEATS_LEFT),
            'tone' => BrowseConstant::TONE_OPEN,
        ];
    }

    public function monthAnchor(string $month): Carbon
    {
        $zone = DisplayTime::timezone();

        if (preg_match('/^\d{4}-\d{2}$/', $month) === 1) {
            try {
                return Carbon::createFromFormat('Y-m', $month, $zone)->startOfMonth();
            } catch (Throwable) {
                // Fall through to the current month.
            }
        }

        return Carbon::now($zone)->startOfMonth();
    }

    public function shiftMonth(string $month, int $by): string
    {
        return $this->monthAnchor($month)->addMonths($by)->format('Y-m');
    }

    /**
     * @param  Collection<int, Event>  $events
     * @return list<list<array{key: string, day: int, inMonth: bool, isToday: bool, events: Collection<int, Event>}>>
     */
    public function weeks(Carbon $month, Collection $events): array
    {
        $zone = DisplayTime::timezone();
        $grouped = $events->groupBy(function (Event $event) use ($zone): string {
            return $event->start_at->copy()->timezone($zone)->toDateString();
        });

        $cursor = $month->copy()->startOfMonth()->startOfWeek(Carbon::MONDAY);
        $end = $month->copy()->endOfMonth()->endOfWeek(Carbon::MONDAY);
        $today = Carbon::now($zone)->toDateString();
        $weeks = [];

        while ($cursor->lte($end)) {
            $week = [];

            for ($day = 0; $day < 7; $day++) {
                $key = $cursor->toDateString();
                $week[] = [
                    'key' => $key,
                    'day' => (int) $cursor->day,
                    'inMonth' => $cursor->month === $month->month,
                    'isToday' => $key === $today,
                    'events' => $grouped->get($key, collect()),
                ];
                $cursor->addDay();
            }

            $weeks[] = $week;
        }

        return $weeks;
    }

    public function googleCalendarUrl(Event $event, EventLocationService $locations): string
    {
        if ($event->start_at === null || $event->end_at === null) {
            return route(RouteConstant::CALENDAR_DOWNLOAD, $event);
        }

        $start = $event->start_at->utc()->format('Ymd\THis\Z');
        $end = $event->end_at->utc()->format('Ymd\THis\Z');
        $title = rawurlencode((string) $event->title);
        $details = rawurlencode((string) $event->description);
        $location = rawurlencode($locations->calendarAddress($event));

        return ShowEventConstant::CALENDAR_GOOGLE."?action=TEMPLATE&text={$title}&dates={$start}/{$end}&details={$details}&location={$location}";
    }

    /**
     * @return Collection<int, Event>
     */
    public function related(Event $event, int $limit = ShowEventConstant::RELATED_LIMIT): Collection
    {
        $now = Carbon::now('UTC');

        return Event::query()
            ->with(['category', 'media'])
            ->where('status', EventStatus::Approved)
            ->whereKeyNot($event->id)
            ->when(
                $event->event_category_id !== null,
                fn (Builder $query) => $query->where('event_category_id', $event->event_category_id),
            )
            ->orderByRaw('CASE WHEN start_at >= ? THEN 0 ELSE 1 END', [$now])
            ->orderBy('start_at')
            ->limit($limit)
            ->get();
    }

    /**
     * @return ?array{start: Carbon, end: Carbon}
     */
    private function whenWindow(string $when): ?array
    {
        if (! in_array($when, BrowseConstant::WHENS, true)) {
            return null;
        }

        $zone = DisplayTime::timezone();
        $now = Carbon::now($zone);

        if ($when === BrowseConstant::WHEN_WEEK) {
            return [
                'start' => $now->copy()->startOfWeek(Carbon::MONDAY),
                'end' => $now->copy()->endOfWeek(Carbon::SUNDAY),
            ];
        }

        return [
            'start' => $now->copy()->startOfDay(),
            'end' => $now->copy()->endOfDay(),
        ];
    }

    /**
     * @return Collection<int, Event>
     */
    private function closest(Builder $query): Collection
    {
        $now = Carbon::now('UTC');

        return $query
            ->limit(30)
            ->get()
            ->sortBy(fn (Event $event): int => (int) abs($event->start_at->diffInSeconds($now)))
            ->take(BrowseConstant::SUGGESTION_LIMIT)
            ->values();
    }

    /**
     * @param  array<string, mixed>  $filters
     */
    private function nearbyCategory(array $filters): ?EventCategory
    {
        $categoryId = (string) ($filters['category_id'] ?? '');

        if ($categoryId === '' || ! ctype_digit($categoryId)) {
            return null;
        }

        $categories = EventCategory::query()->orderBy('name')->get();
        $index = $categories->search(fn (EventCategory $category): bool => (string) $category->id === $categoryId);

        if ($index === false) {
            return null;
        }

        $ordered = collect();

        for ($step = 1; $step < $categories->count(); $step++) {
            foreach ([$index - $step, $index + $step] as $slot) {
                if ($slot >= 0 && $slot < $categories->count()) {
                    $ordered->push($categories[$slot]);
                }
            }
        }

        foreach ($ordered as $category) {
            $matches = $this->filtered(array_merge($filters, [
                'category_id' => (string) $category->id,
            ]))->exists();

            if ($matches) {
                return $category;
            }
        }

        return null;
    }

    private function applySort(Builder $query, string $sort): void
    {
        if ($sort === BrowseConstant::SORT_POPULAR) {
            $query->orderByDesc('registered_count')->orderBy('start_at');

            return;
        }

        if ($sort === BrowseConstant::SORT_SEATS) {
            $query->orderByRaw('GREATEST(events.capacity - registered_count, 0) asc')->orderBy('start_at');

            return;
        }

        $query->orderBy('start_at');
    }

    private function day(string $value, bool $start): ?CarbonInterface
    {
        if ($value === '') {
            return null;
        }

        try {
            $day = Carbon::parse($value, DisplayTime::timezone());
        } catch (Throwable) {
            return null;
        }

        return $start ? $day->startOfDay() : $day->endOfDay();
    }
}
