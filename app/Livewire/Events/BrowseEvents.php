<?php

namespace App\Livewire\Events;

use App\Constants\AiConstant;
use App\Constants\BrowseConstant;
use App\Constants\RoleConstant;
use App\Constants\RouteConstant;
use App\Constants\UiConstant;
use App\Enums\EventStatus;
use App\Enums\RegistrationStatus;
use App\Models\Event;
use App\Models\EventCategory;
use App\Models\User;
use App\Services\AiAssistantService;
use App\Services\EventBrowseService;
use App\Services\EventLocationService;
use App\Services\RecommendationService;
use App\Services\RegistrationService;
use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use InvalidArgumentException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Lazy;
use Livewire\Attributes\Url;
use Livewire\Component;
use Throwable;

#[Layout('layouts.eventsphere')]
#[Lazy]
class BrowseEvents extends Component
{
    #[Url(as: 'q', except: '')]
    public string $search = '';

    #[Url(as: 'category', except: '')]
    public string $category_id = '';

    #[Url(as: 'venue', except: '')]
    public string $venue = '';

    #[Url(as: 'from', except: '')]
    public string $date_from = '';

    #[Url(as: 'to', except: '')]
    public string $date_to = '';

    #[Url(as: 'sort', except: BrowseConstant::SORT_SOONEST)]
    public string $sort = BrowseConstant::SORT_SOONEST;

    #[Url(as: 'view', except: BrowseConstant::VIEW_GRID)]
    public string $view = BrowseConstant::VIEW_GRID;

    #[Url(as: 'when', except: '')]
    public string $when = '';

    #[Url(as: 'seats', except: false)]
    public bool $seats = false;

    #[Url(as: 'saved', except: false)]
    public bool $saved = false;

    #[Url(as: 'interests', except: false)]
    public bool $interests = false;

    #[Url(as: 'month', except: '')]
    public string $month = '';

    public int $limit = UiConstant::EVENTS_PER_PAGE;

    public string $notice = '';

    /** @var list<int> */
    public array $skippedIds = [];

    public bool $filtersOpen = false;

    public function mount(): void
    {
        if (request()->has('view')) {
            return;
        }

        $stored = session(BrowseConstant::SESSION_VIEW);

        if (is_string($stored)) {
            $this->view = app(EventBrowseService::class)->view($stored);
        }
    }

    public function updating(string $name): void
    {
        if (in_array($name, ['search', 'category_id', 'venue', 'date_from', 'date_to', 'sort', 'when', 'seats', 'saved', 'interests'], true)) {
            $this->limit = UiConstant::EVENTS_PER_PAGE;
            $this->notice = '';
        }
    }

    public function updatedView(): void
    {
        session([BrowseConstant::SESSION_VIEW => $this->view]);
    }

    public function updatedSearch(AiAssistantService $assistant): void
    {
        $this->limit = UiConstant::EVENTS_PER_PAGE;
        $this->notice = '';

        $query = trim($this->search);

        if (str_word_count($query) < AiConstant::SEARCH_MIN_WORDS) {
            return;
        }

        try {
            $parsed = $assistant->parseSearch($query);
        } catch (Throwable) {
            return;
        }

        if ($parsed === null) {
            return;
        }

        if (array_key_exists('keyword', $parsed)) {
            $this->search = (string) $parsed['keyword'];
        }

        if (isset($parsed['category'])) {
            $this->category_id = (string) $parsed['category'];
        }

        if (isset($parsed['date_from'])) {
            $this->date_from = $parsed['date_from'];
        }

        if (isset($parsed['date_to'])) {
            $this->date_to = $parsed['date_to'];
        }

        $this->limit = UiConstant::EVENTS_PER_PAGE;
    }

    public function clearFilters(): void
    {
        $this->search = '';
        $this->category_id = '';
        $this->venue = '';
        $this->date_from = '';
        $this->date_to = '';
        $this->when = '';
        $this->seats = false;
        $this->saved = false;
        $this->interests = false;
        $this->limit = UiConstant::EVENTS_PER_PAGE;
        $this->notice = '';
    }

    public function toggleChip(string $chip): void
    {
        if (in_array($chip, [BrowseConstant::CHIP_SAVED, BrowseConstant::CHIP_INTERESTS], true) && auth()->user() === null) {
            $this->redirect(route(RouteConstant::LOGIN), navigate: true);

            return;
        }

        match ($chip) {
            BrowseConstant::CHIP_TODAY => $this->when = $this->when === BrowseConstant::WHEN_TODAY ? '' : BrowseConstant::WHEN_TODAY,
            BrowseConstant::CHIP_WEEK => $this->when = $this->when === BrowseConstant::WHEN_WEEK ? '' : BrowseConstant::WHEN_WEEK,
            BrowseConstant::CHIP_SEATS => $this->seats = ! $this->seats,
            BrowseConstant::CHIP_SAVED => $this->saved = ! $this->saved,
            BrowseConstant::CHIP_INTERESTS => $this->interests = ! $this->interests,
            default => null,
        };

        $this->limit = UiConstant::EVENTS_PER_PAGE;
        $this->notice = '';
    }

    public function relax(string $constraint): void
    {
        match ($constraint) {
            BrowseConstant::RELAX_DATE => $this->clearDates(),
            BrowseConstant::RELAX_SEATS => $this->seats = false,
            BrowseConstant::RELAX_SAVED => $this->saved = false,
            BrowseConstant::RELAX_INTERESTS => $this->interests = false,
            default => null,
        };

        $this->limit = UiConstant::EVENTS_PER_PAGE;
    }

    public function applyCategory(int $categoryId): void
    {
        $this->category_id = (string) $categoryId;
        $this->limit = UiConstant::EVENTS_PER_PAGE;
    }

    public function removeFilter(string $filter): void
    {
        match ($filter) {
            BrowseConstant::FILTER_SEARCH => $this->search = '',
            BrowseConstant::FILTER_CATEGORY => $this->category_id = '',
            BrowseConstant::FILTER_VENUE => $this->venue = '',
            BrowseConstant::FILTER_FROM => $this->date_from = '',
            BrowseConstant::FILTER_TO => $this->date_to = '',
            BrowseConstant::FILTER_WHEN => $this->when = '',
            BrowseConstant::FILTER_SEATS => $this->seats = false,
            BrowseConstant::FILTER_SAVED => $this->saved = false,
            BrowseConstant::FILTER_INTERESTS => $this->interests = false,
            default => null,
        };

        $this->limit = UiConstant::EVENTS_PER_PAGE;
    }

    public function loadMore(): void
    {
        if (! in_array($this->view, [BrowseConstant::VIEW_GRID, BrowseConstant::VIEW_LIST, BrowseConstant::VIEW_TIMELINE, BrowseConstant::VIEW_DISCOVER], true)) {
            return;
        }

        $this->limit += UiConstant::EVENTS_PER_PAGE;
    }

    public function shiftMonth(int $by): void
    {
        $this->month = app(EventBrowseService::class)->shiftMonth($this->month, $by);
    }

    public function toggleBookmark(int $eventId): void
    {
        $user = auth()->user();

        if ($user === null) {
            $this->redirect(route(RouteConstant::LOGIN), navigate: true);

            return;
        }

        $event = Event::query()
            ->whereKey($eventId)
            ->where('status', EventStatus::Approved)
            ->first();

        if (! $event instanceof Event) {
            return;
        }

        $user->bookmarkedEvents()->toggle([$event->id]);

        $stillSaved = $user->bookmarkedEvents()->whereKey($event->id)->exists();

        if (! $stillSaved) {
            $this->dispatch('es-bookmark-removed', eventId: $event->id, title: $event->title);
        }
    }

    public function bookmark(int $eventId): void
    {
        $user = auth()->user();

        if ($user === null) {
            $this->redirect(route(RouteConstant::LOGIN), navigate: true);

            return;
        }

        $approved = Event::query()
            ->whereKey($eventId)
            ->where('status', EventStatus::Approved)
            ->exists();

        if (! $approved) {
            return;
        }

        $user->bookmarkedEvents()->syncWithoutDetaching([$eventId]);
    }

    public function register(int $eventId, RegistrationService $registration): void
    {
        $user = auth()->user();

        if ($user === null) {
            $this->redirect(route(RouteConstant::LOGIN), navigate: true);

            return;
        }

        $event = Event::query()
            ->whereKey($eventId)
            ->where('status', EventStatus::Approved)
            ->first();

        if ($event === null) {
            return;
        }

        try {
            $result = $registration->register($user, $event);
            $this->notice = $result->status === RegistrationStatus::Waitlisted
                ? __(BrowseConstant::MESSAGE_WAITLISTED)
                : __(BrowseConstant::MESSAGE_REGISTERED);
        } catch (InvalidArgumentException $exception) {
            $this->notice = $exception->getMessage();
        }
    }

    public function skipEvent(int $eventId): void
    {
        $this->skippedIds = array_values(array_unique([...$this->skippedIds, $eventId]));
    }

    public function saveAndAdvance(int $eventId): void
    {
        $user = auth()->user();

        if ($user === null) {
            $this->redirect(route(RouteConstant::LOGIN), navigate: true);

            return;
        }

        $saved = $user->bookmarkedEvents()->whereKey($eventId)->exists();

        if (! $saved) {
            $this->toggleBookmark($eventId);
        }

        $this->skipEvent($eventId);
    }

    public function placeholder(array $params = []): View
    {
        return view('livewire.placeholders.browse-events', $params);
    }

    public function render(EventBrowseService $browse, EventLocationService $locations): View
    {
        /** @var Collection<int, EventCategory> $categories */
        $categories = EventCategory::query()->orderBy('name')->get();
        $view = $browse->view($this->view);
        $filters = $this->filters();
        $query = $browse->filtered($filters);

        $month = $browse->monthAnchor($this->month);
        $weeks = [];
        $matched = 0;

        if ($view === BrowseConstant::VIEW_CALENDAR) {
            $events = (clone $query)
                ->where('start_at', '>=', $month->copy()->startOfMonth())
                ->where('start_at', '<=', $month->copy()->endOfMonth())
                ->limit(BrowseConstant::CALENDAR_LIMIT)
                ->get();
            $weeks = $browse->weeks($month, $events);
            $hasMore = false;
            $matched = $events->count();
        } else {
            $total = (clone $query)->count();
            $events = $query->limit($this->limit)->get();
            $hasMore = $events->count() < $total;
            $matched = $events->count();

            if ($view === BrowseConstant::VIEW_DISCOVER) {
                $events = $events
                    ->reject(fn (Event $event): bool => in_array($event->id, $this->skippedIds, true))
                    ->values();
            }
        }

        $bookmarkedIds = $this->bookmarkedIds($events);
        $spotlights = [];
        $heroId = null;

        foreach ($events as $event) {
            $kind = $browse->spotlight($event);

            if ($kind === null) {
                continue;
            }

            $spotlights[$event->id] = $kind;
            $heroId ??= $event->id;
        }

        $suggestions = ($matched === 0 && $this->hasFilters())
            ? $browse->suggestions($filters)
            : null;

        [$matchByEventId, $fitByEventId] = $this->matchData($events, auth()->user());

        return view('livewire.events.browse-events', [
            'events' => $events,
            'categories' => $categories,
            'weeks' => $weeks,
            'days' => $view === BrowseConstant::VIEW_TIMELINE ? $browse->days($events) : [],
            'monthLabel' => $month->format('F Y'),
            'viewMode' => $view,
            'sortMode' => $browse->sort($this->sort),
            'hasMore' => $hasMore,
            'hasFilters' => $this->hasFilters(),
            'bookmarkedIds' => $bookmarkedIds,
            'matchByEventId' => $matchByEventId,
            'fitByEventId' => $fitByEventId,
            'spotlights' => $spotlights,
            'heroId' => $heroId,
            'suggestions' => $suggestions,
            'seatBadges' => $events->mapWithKeys(fn (Event $event): array => [
                $event->id => $browse->seatBadge($event),
            ]),
            'calendarUrls' => $events->mapWithKeys(fn (Event $event): array => [
                $event->id => $browse->googleCalendarUrl($event, $locations),
            ]),
            'emptyCtaHref' => $this->emptyCtaHref(),
            'emptyCtaLabel' => $this->emptyCtaLabel(),
        ]);
    }

    /**
     * @param  Collection<int, Event>  $events
     * @return array{array<int, int>, array<int, string>}
     */
    private function matchData(Collection $events, ?User $user): array
    {
        if ($user === null || $events->isEmpty()) {
            return [[], []];
        }

        $recommendations = app(RecommendationService::class);
        $match = [];
        $fit = [];

        foreach ($events as $event) {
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
     * @param  Collection<int, Event>  $events
     * @return list<int>
     */
    private function bookmarkedIds(Collection $events): array
    {
        $user = auth()->user();

        if ($user === null || $events->isEmpty()) {
            return [];
        }

        return $user->bookmarkedEvents()
            ->whereIn('events.id', $events->modelKeys())
            ->pluck('events.id')
            ->map(fn ($id): int => (int) $id)
            ->all();
    }

    private function hasFilters(): bool
    {
        return $this->search !== ''
            || $this->category_id !== ''
            || $this->venue !== ''
            || $this->date_from !== ''
            || $this->date_to !== ''
            || $this->when !== ''
            || $this->seats
            || $this->saved
            || $this->interests;
    }

    /**
     * @return array<string, mixed>
     */
    private function filters(): array
    {
        $user = auth()->user();
        $interestIds = collect($user?->interest_category_ids ?? [])
            ->map(fn ($id): int => (int) $id)
            ->filter(fn (int $id): bool => $id > 0)
            ->values()
            ->all();

        return [
            'search' => $this->search,
            'category_id' => $this->category_id,
            'venue' => $this->venue,
            'date_from' => $this->date_from,
            'date_to' => $this->date_to,
            'sort' => $this->sort,
            'when' => in_array($this->when, BrowseConstant::WHENS, true) ? $this->when : '',
            'seats' => $this->seats,
            'saved' => $this->saved,
            'interests' => $this->interests,
            'interest_ids' => $interestIds,
            'user_id' => $user?->id,
        ];
    }

    private function clearDates(): void
    {
        $this->when = '';
        $this->date_from = '';
        $this->date_to = '';
    }

    private function emptyCtaHref(): ?string
    {
        $user = auth()->user();

        if ($user === null) {
            return route(RouteConstant::LOGIN);
        }

        if ($user->hasRole(RoleConstant::ROLE_ORGANIZER) || $user->hasRole(RoleConstant::ROLE_ADMIN)) {
            return route(RouteConstant::EVENTS_CREATE);
        }

        return null;
    }

    private function emptyCtaLabel(): ?string
    {
        $user = auth()->user();

        if ($user === null) {
            return __(BrowseConstant::LABEL_GUEST_CREATE);
        }

        if ($user->hasRole(RoleConstant::ROLE_ORGANIZER) || $user->hasRole(RoleConstant::ROLE_ADMIN)) {
            return __(BrowseConstant::LABEL_ORGANIZER_CREATE);
        }

        return null;
    }
}
