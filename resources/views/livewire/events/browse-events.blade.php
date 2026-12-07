<div class="es-page">
    <div
        wire:key="browse-events-stage"
        x-data="browseGestures({
            pullDistance: {{ (int) \App\Constants\GestureConstant::PULL_DISTANCE }},
            pullMax: {{ (int) \App\Constants\GestureConstant::PULL_MAX }},
            pullHintKey: @js(\App\Constants\GestureConstant::STORAGE_HINT_PULL),
        })"
        @pointerdown="onPullStart($event)"
        @pointermove="onPullMove($event)"
        @pointerup="onPullEnd()"
        @pointercancel="onPullEnd()"
        @keydown.escape.window="if ($wire.filtersOpen) $wire.set('filtersOpen', false)"
        x-on:keydown.window="
            if ($event.key !== '/' || $event.ctrlKey || $event.metaKey || $event.altKey) return;
            const tag = $event.target.tagName;
            if (tag === 'INPUT' || tag === 'TEXTAREA' || tag === 'SELECT' || $event.target.isContentEditable) return;
            $event.preventDefault();
            $refs.search.focus();
        "
    >
    <x-ui.page-header
        class="es-page-head-tight"
        :kicker="__(\App\Constants\BrowseConstant::LABEL_KICKER)"
        :title="__(\App\Constants\BrowseConstant::LABEL_TITLE)"
        :lede="__(\App\Constants\BrowseConstant::LABEL_LEDE)"
    />

    <div class="relative mb-3 min-h-0 space-y-2">
        <x-ui.gesture-hint
            class="lg:hidden"
            :storage-key="\App\Constants\GestureConstant::STORAGE_HINT_PULL"
            :label="__(\App\Constants\GestureConstant::LABEL_HINT_PULL)"
        />
        <x-ui.gesture-hint
            :storage-key="\App\Constants\GestureConstant::STORAGE_HINT_SWIPE_BOOKMARK"
            :label="__(\App\Constants\GestureConstant::LABEL_HINT_SWIPE_BOOKMARK)"
        />
        <x-ui.gesture-hint
            :storage-key="\App\Constants\GestureConstant::STORAGE_HINT_LONG_PRESS"
            :label="__(\App\Constants\GestureConstant::LABEL_HINT_LONG_PRESS)"
        />
    </div>

    <div
        class="es-pull lg:hidden"
        x-ref="pull"
        x-show="(pull || 0) > 12 || refreshing"
        x-cloak
        :style="typeof pullStyle === 'function' ? pullStyle() : ''"
        :data-armed="armed ? 'true' : 'false'"
    >
        <span x-text="refreshing ? '{{ __(\App\Constants\GestureConstant::LABEL_REFRESH) }}…' : ((pull || 0) >= {{ (int) \App\Constants\GestureConstant::PULL_DISTANCE }} ? '{{ __(\App\Constants\GestureConstant::LABEL_RELEASE) }}' : '{{ __(\App\Constants\GestureConstant::LABEL_PULL) }}')"></span>
    </div>

    <div class="es-browse-bar es-glass-chrome es-glass-elevate-2">
        <div class="es-browse-chips" role="group" aria-label="{{ __(\App\Constants\BrowseConstant::LABEL_QUICK) }}">
            @foreach ([
                \App\Constants\BrowseConstant::CHIP_TODAY => [__(\App\Constants\BrowseConstant::LABEL_CHIP_TODAY), $when === \App\Constants\BrowseConstant::WHEN_TODAY],
                \App\Constants\BrowseConstant::CHIP_WEEK => [__(\App\Constants\BrowseConstant::LABEL_CHIP_WEEK), $when === \App\Constants\BrowseConstant::WHEN_WEEK],
                \App\Constants\BrowseConstant::CHIP_SEATS => [__(\App\Constants\BrowseConstant::LABEL_CHIP_SEATS), $seats],
                \App\Constants\BrowseConstant::CHIP_SAVED => [__(\App\Constants\BrowseConstant::LABEL_CHIP_SAVED), $saved],
                \App\Constants\BrowseConstant::CHIP_INTERESTS => [__(\App\Constants\BrowseConstant::LABEL_CHIP_INTERESTS), $interests],
            ] as $chip => [$chipLabel, $chipOn])
                <button
                    type="button"
                    wire:click="toggleChip('{{ $chip }}')"
                    @class(['es-chip focus:outline-none focus-visible:ring-2 focus-visible:ring-coral-400', 'es-chip-coral' => $chipOn])
                    aria-pressed="{{ $chipOn ? 'true' : 'false' }}"
                >{{ $chipLabel }}</button>
            @endforeach
        </div>
        <div class="es-browse-filters hidden items-start gap-3 lg:grid lg:grid-cols-3 xl:grid-cols-6">
            <div class="es-field">
                <label class="es-label" for="browse-search">{{ __(\App\Constants\BrowseConstant::LABEL_SEARCH) }}</label>
                <input
                    id="browse-search"
                    x-ref="search"
                    type="search"
                    wire:model.live.debounce.300ms="search"
                    placeholder="{{ __(\App\Constants\BrowseConstant::PLACEHOLDER_SEARCH) }}"
                    class="es-control"
                    aria-describedby="browse-search-hint"
                >
            </div>
            <div class="es-field">
                <label class="es-label" for="browse-category">{{ __(\App\Constants\BrowseConstant::LABEL_CATEGORY) }}</label>
                <select id="browse-category" wire:model.live="category_id" class="es-control">
                    <option value="">{{ __(\App\Constants\BrowseConstant::PLACEHOLDER_ALL_CATEGORIES) }}</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}">{{ $category->name }}</option>
                    @endforeach
                </select>
            </div>
            <div class="es-field">
                <label class="es-label" for="browse-venue">{{ __(\App\Constants\EventLocationConstant::LABEL_LOCATION) }}</label>
                <input
                    id="browse-venue"
                    type="text"
                    wire:model.live.debounce.300ms="venue"
                    placeholder="{{ __(\App\Constants\BrowseConstant::PLACEHOLDER_VENUE) }}"
                    class="es-control"
                >
            </div>
            <div class="es-field">
                <label class="es-label" for="browse-from">{{ __(\App\Constants\BrowseConstant::LABEL_FROM) }}</label>
                <input id="browse-from" type="date" wire:model.live="date_from" class="es-control">
            </div>
            <div class="es-field">
                <label class="es-label" for="browse-to">{{ __(\App\Constants\BrowseConstant::LABEL_TO) }}</label>
                <input id="browse-to" type="date" wire:model.live="date_to" class="es-control">
            </div>
            <div class="es-field">
                <label class="es-label" for="browse-sort">{{ __(\App\Constants\BrowseConstant::LABEL_SORT) }}</label>
                <select id="browse-sort" wire:model.live="sort" class="es-control">
                    <option value="{{ \App\Constants\BrowseConstant::SORT_SOONEST }}">{{ __(\App\Constants\BrowseConstant::LABEL_SOONEST) }}</option>
                    <option value="{{ \App\Constants\BrowseConstant::SORT_POPULAR }}">{{ __(\App\Constants\BrowseConstant::LABEL_POPULAR) }}</option>
                    <option value="{{ \App\Constants\BrowseConstant::SORT_SEATS }}">{{ __(\App\Constants\BrowseConstant::LABEL_SEATS_SORT) }}</option>
                </select>
            </div>
        </div>

        <p id="browse-search-hint" class="es-browse-hint">{{ __(\App\Constants\BrowseConstant::LABEL_SEARCH_HINT) }}</p>

        <div class="es-browse-toolbar">
            <div class="es-browse-views" role="group" aria-label="{{ __(\App\Constants\BrowseConstant::LABEL_VIEW) }}">
                @foreach ([
                    \App\Constants\BrowseConstant::VIEW_GRID => __(\App\Constants\BrowseConstant::LABEL_GRID),
                    \App\Constants\BrowseConstant::VIEW_TIMELINE => __(\App\Constants\BrowseConstant::LABEL_TIMELINE),
                    \App\Constants\BrowseConstant::VIEW_LIST => __(\App\Constants\BrowseConstant::LABEL_LIST),
                    \App\Constants\BrowseConstant::VIEW_CALENDAR => __(\App\Constants\BrowseConstant::LABEL_CALENDAR),
                    \App\Constants\BrowseConstant::VIEW_DISCOVER => __(\App\Constants\BrowseConstant::LABEL_DISCOVER),
                ] as $mode => $label)
                    <button
                        type="button"
                        wire:click="$set('view', '{{ $mode }}')"
                        @class([
                            'es-btn focus:outline-none focus-visible:ring-2 focus-visible:ring-coral-400',
                            'es-btn-primary' => $viewMode === $mode,
                            'es-btn-outline' => $viewMode !== $mode,
                        ])
                        aria-pressed="{{ $viewMode === $mode ? 'true' : 'false' }}"
                    >{{ $label }}</button>
                @endforeach
            </div>
            <div class="es-browse-tools">
                <button type="button" class="es-btn es-btn-outline es-browse-tool lg:hidden" wire:click="$set('filtersOpen', true)">
                    {{ __(\App\Constants\GestureConstant::LABEL_FILTERS) }}
                </button>
                <button type="button" class="es-btn es-btn-outline es-browse-tool lg:hidden" wire:click="$refresh">
                    {{ __(\App\Constants\GestureConstant::LABEL_REFRESH) }}
                </button>
                <div wire:loading class="text-sm text-slate-500 dark:text-slate-400" wire:target="search,category_id,venue,date_from,date_to,sort,view,when,seats,saved,interests,clearFilters,removeFilter,toggleChip,relax,applyCategory,shiftMonth">
                    {{ __(\App\Constants\BrowseConstant::LABEL_UPDATING) }}
                </div>
            </div>
        </div>

        @if ($hasFilters)
            <div class="mt-4 flex flex-wrap gap-2">
                @if ($search !== '')
                    <button type="button" wire:click="removeFilter('{{ \App\Constants\BrowseConstant::FILTER_SEARCH }}')" class="es-chip focus:outline-none focus-visible:ring-2 focus-visible:ring-coral-400">
                        {{ __(\App\Constants\BrowseConstant::LABEL_SEARCH) }}: {{ $search }}
                        <span aria-hidden="true">×</span>
                        <span class="sr-only">{{ __(\App\Constants\BrowseConstant::LABEL_REMOVE) }}</span>
                    </button>
                @endif
                @if ($category_id !== '')
                    <button type="button" wire:click="removeFilter('{{ \App\Constants\BrowseConstant::FILTER_CATEGORY }}')" class="es-chip focus:outline-none focus-visible:ring-2 focus-visible:ring-coral-400">
                        {{ $categories->firstWhere('id', (int) $category_id)?->name }}
                        <span aria-hidden="true">×</span>
                        <span class="sr-only">{{ __(\App\Constants\BrowseConstant::LABEL_REMOVE) }}</span>
                    </button>
                @endif
                @if ($venue !== '')
                    <button type="button" wire:click="removeFilter('{{ \App\Constants\BrowseConstant::FILTER_VENUE }}')" class="es-chip focus:outline-none focus-visible:ring-2 focus-visible:ring-coral-400">
                        {{ $venue }}
                        <span aria-hidden="true">×</span>
                        <span class="sr-only">{{ __(\App\Constants\BrowseConstant::LABEL_REMOVE) }}</span>
                    </button>
                @endif
                @if ($date_from !== '')
                    <button type="button" wire:click="removeFilter('{{ \App\Constants\BrowseConstant::FILTER_FROM }}')" class="es-chip focus:outline-none focus-visible:ring-2 focus-visible:ring-coral-400">
                        {{ __(\App\Constants\BrowseConstant::LABEL_FROM) }} {{ $date_from }}
                        <span aria-hidden="true">×</span>
                        <span class="sr-only">{{ __(\App\Constants\BrowseConstant::LABEL_REMOVE) }}</span>
                    </button>
                @endif
                @if ($date_to !== '')
                    <button type="button" wire:click="removeFilter('{{ \App\Constants\BrowseConstant::FILTER_TO }}')" class="es-chip focus:outline-none focus-visible:ring-2 focus-visible:ring-coral-400">
                        {{ __(\App\Constants\BrowseConstant::LABEL_TO) }} {{ $date_to }}
                        <span aria-hidden="true">×</span>
                        <span class="sr-only">{{ __(\App\Constants\BrowseConstant::LABEL_REMOVE) }}</span>
                    </button>
                @endif
                <button type="button" wire:click="clearFilters" class="es-btn es-btn-ghost px-2 py-1 text-sm">{{ __(\App\Constants\BrowseConstant::LABEL_CLEAR) }}</button>
            </div>
        @endif
    </div>

    @if ($notice !== '')
        <p class="es-browse-note" role="status">{{ $notice }}</p>
    @endif

    <div wire:loading.delay.shortest wire:target="search,category_id,venue,date_from,date_to,sort,view,when,seats,saved,interests,clearFilters,removeFilter,toggleChip,relax,applyCategory,shiftMonth" class="mb-6 grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
        @foreach (range(1, \App\Constants\SkeletonConstant::EVENT_CARD_COUNT) as $skeleton)
            <x-ui.skeleton-event-card />
        @endforeach
    </div>

    <div wire:loading.remove.delay.shortest wire:target="search,category_id,venue,date_from,date_to,sort,view,when,seats,saved,interests,clearFilters,removeFilter,toggleChip,relax,applyCategory,shiftMonth,skipEvent,saveAndAdvance">
        @if ($viewMode === \App\Constants\BrowseConstant::VIEW_DISCOVER)
            @include('livewire.events.partials.discover-deck')
        @elseif ($viewMode === \App\Constants\BrowseConstant::VIEW_CALENDAR)
            <div class="rounded-es-3 border border-slate-200/80 bg-white p-3 dark:border-slate-800 dark:bg-slate-900/80 sm:p-5">
                <div class="mb-4 flex items-center justify-between gap-3">
                    <button type="button" wire:click="shiftMonth(-1)" class="inline-flex h-10 w-10 items-center justify-center rounded-full border border-slate-200 text-navy-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-coral-400 dark:border-white/15 dark:text-teal-50" aria-label="{{ __(\App\Constants\BrowseConstant::LABEL_PREVIOUS_MONTH) }}">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M15 19l-7-7 7-7"/></svg>
                    </button>
                    <h2 class="font-display text-xl text-navy-900 dark:text-teal-50">{{ $monthLabel }}</h2>
                    <button type="button" wire:click="shiftMonth(1)" class="inline-flex h-10 w-10 items-center justify-center rounded-full border border-slate-200 text-navy-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-coral-400 dark:border-white/15 dark:text-teal-50" aria-label="{{ __(\App\Constants\BrowseConstant::LABEL_NEXT_MONTH) }}">
                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M9 5l7 7-7 7"/></svg>
                    </button>
                </div>
                <div class="grid grid-cols-7 gap-1 text-center text-[0.65rem] font-semibold uppercase tracking-wide text-slate-500 dark:text-slate-400 sm:text-xs">
                    @foreach (\App\Constants\BrowseConstant::WEEKDAYS as $weekday)
                        <div class="py-1">{{ __($weekday) }}</div>
                    @endforeach
                </div>
                <div class="mt-1 grid grid-cols-7 gap-1">
                    @foreach ($weeks as $week)
                        @foreach ($week as $day)
                            <div class="min-h-14 rounded-es-1 border border-slate-100 p-1 sm:min-h-24 sm:p-2 dark:border-white/10 {{ $day['inMonth'] ? 'bg-white dark:bg-slate-900' : 'bg-slate-50 text-slate-400 dark:bg-slate-950/40' }} {{ $day['isToday'] ? 'ring-1 ring-coral-400' : '' }}">
                                <p class="text-xs font-semibold text-navy-900 dark:text-teal-50">{{ $day['day'] }}</p>
                                @if ($day['events']->isNotEmpty())
                                    <p class="mt-1 text-[0.65rem] font-semibold text-coral-600 sm:hidden">{{ $day['events']->count() }}</p>
                                    <ul class="mt-1 hidden space-y-1 sm:block">
                                        @foreach ($day['events']->take(2) as $event)
                                            <li>
                                                <a href="{{ route(\App\Constants\RouteConstant::EVENTS_SHOW, $event) }}" wire:navigate class="block truncate text-start text-[0.7rem] font-medium text-teal-900 hover:text-coral-600 focus:outline-none focus-visible:ring-2 focus-visible:ring-coral-400 dark:text-teal-100">{{ $event->title }}</a>
                                            </li>
                                        @endforeach
                                        @if ($day['events']->count() > 2)
                                            <li class="text-[0.65rem] text-slate-500">+{{ $day['events']->count() - 2 }}</li>
                                        @endif
                                    </ul>
                                @endif
                            </div>
                        @endforeach
                    @endforeach
                </div>
                <ul class="mt-4 space-y-2 sm:hidden">
                    @foreach ($events as $event)
                        <li>
                            <a href="{{ route(\App\Constants\RouteConstant::EVENTS_SHOW, $event) }}" wire:navigate class="flex items-start justify-between gap-3 rounded-es-2 border border-slate-200 px-3 py-2 text-sm focus:outline-none focus-visible:ring-2 focus-visible:ring-coral-400 dark:border-white/10">
                                <span>
                                    <span class="block font-semibold text-navy-900 dark:text-teal-50">{{ $event->title }}</span>
                                    <span class="text-xs text-slate-500">{{ \App\Support\DisplayTime::format($event->start_at, 'M j, g:i A') }}</span>
                                </span>
                                <span class="shrink-0 text-xs font-semibold text-coral-600">{{ $seatBadges[$event->id]['label'] }}</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>
            @if ($events->isEmpty() && $hasFilters)
                @include('livewire.events.partials.browse-empty')
            @endif
        @elseif ($viewMode === \App\Constants\BrowseConstant::VIEW_TIMELINE)
            @if ($events->isEmpty())
                @include('livewire.events.partials.browse-empty')
            @else
                <p class="es-browse-hint">{{ __(\App\Constants\BrowseConstant::LABEL_GESTURE_HINT) }}</p>
                <div class="es-browse-timeline">
                    @foreach ($days as $day)
                        <section class="es-browse-day" aria-labelledby="browse-day-{{ $day['key'] }}">
                            <h2 id="browse-day-{{ $day['key'] }}" class="es-browse-day-label">{{ $day['label'] }}</h2>
                            <div class="es-browse-day-cards">
                                @foreach ($day['events'] as $event)
                                    @include('livewire.events.partials.browse-card', [
                                        'event' => $event,
                                        'listed' => false,
                                        'hero' => $heroId === $event->id,
                                    ])
                                @endforeach
                            </div>
                        </section>
                    @endforeach
                </div>
                @if ($hasMore)
                    <div wire:intersect="loadMore" class="mt-8 min-h-16"></div>
                @endif
            @endif
        @elseif ($events->isEmpty())
            @include('livewire.events.partials.browse-empty')
        @else
            <p class="es-browse-hint">{{ __(\App\Constants\BrowseConstant::LABEL_GESTURE_HINT) }}</p>
            @php
                $orderedEvents = $events;
                if ($viewMode === \App\Constants\BrowseConstant::VIEW_GRID && $heroId !== null) {
                    $heroEvent = $events->firstWhere('id', $heroId);
                    $orderedEvents = collect([$heroEvent])->merge($events->where('id', '!=', $heroId))->filter();
                }
            @endphp
            <div @class([
                'es-bento-grid es-browse-results' => $viewMode === \App\Constants\BrowseConstant::VIEW_GRID,
                'flex flex-col gap-4' => $viewMode === \App\Constants\BrowseConstant::VIEW_LIST,
            ])>
                @foreach ($orderedEvents as $event)
                    @include('livewire.events.partials.browse-card', [
                        'event' => $event,
                        'listed' => $viewMode === \App\Constants\BrowseConstant::VIEW_LIST,
                        'hero' => $viewMode === \App\Constants\BrowseConstant::VIEW_GRID && $heroId === $event->id,
                    ])
                @endforeach
            </div>

            @if ($hasMore)
                <div wire:intersect="loadMore" class="mt-8 min-h-16">
                    <div wire:loading wire:target="loadMore" class="grid gap-6 sm:grid-cols-2 xl:grid-cols-3">
                        @foreach (range(1, \App\Constants\BrowseConstant::LOAD_MORE_SKELETONS) as $skeleton)
                            <x-ui.skeleton-event-card />
                        @endforeach
                    </div>
                </div>
            @endif
        @endif
    </div>

    @if ($filtersOpen)
    <div class="es-sheet lg:hidden" x-data="filterSheet()" role="dialog" aria-modal="true" aria-label="{{ __(\App\Constants\GestureConstant::LABEL_FILTERS) }}" @keydown.escape.window="$wire.set('filtersOpen', false)" @keydown.tab="trapSheet($event)">
            <button type="button" class="es-sheet-backdrop" wire:click="$set('filtersOpen', false)" aria-label="{{ __(\App\Constants\GestureConstant::LABEL_CLOSE) }}"></button>
            <div
                class="es-sheet-panel"
                x-ref="sheet"
                :style="sheetStyle()"
                @pointerdown="sheetDown($event)"
                @pointermove="sheetMove($event)"
                @pointerup="sheetUp()"
                @pointercancel="sheetUp()"
            >
                <div class="es-sheet-handle" aria-hidden="true"></div>
                <div class="mb-4 flex items-center justify-between gap-3">
                    <h2 class="font-display text-xl text-navy-900 dark:text-teal-50">{{ __(\App\Constants\GestureConstant::LABEL_FILTERS) }}</h2>
                    <button type="button" class="es-btn es-btn-ghost" data-sheet-control wire:click="$set('filtersOpen', false)">{{ __(\App\Constants\GestureConstant::LABEL_CLOSE) }}</button>
                </div>
                <div class="grid gap-4">
                    <div class="es-field">
                        <label class="es-label" for="sheet-search">{{ __(\App\Constants\BrowseConstant::LABEL_SEARCH) }}</label>
                        <input id="sheet-search" type="search" data-sheet-control class="es-control" wire:model.live.debounce.300ms="search">
                    </div>
                    <div class="es-field">
                        <label class="es-label" for="sheet-category">{{ __(\App\Constants\BrowseConstant::LABEL_CATEGORY) }}</label>
                        <select id="sheet-category" data-sheet-control class="es-control" wire:model.live="category_id">
                            <option value="" @selected($category_id === '')>{{ __(\App\Constants\BrowseConstant::PLACEHOLDER_ALL_CATEGORIES) }}</option>
                            @foreach ($categories as $category)
                                <option value="{{ $category->id }}" @selected((string) $category_id === (string) $category->id)>{{ $category->name }}</option>
                            @endforeach
                        </select>
                    </div>
                    <div class="es-field">
                        <label class="es-label" for="sheet-venue">{{ __(\App\Constants\EventLocationConstant::LABEL_LOCATION) }}</label>
                        <input id="sheet-venue" type="text" data-sheet-control class="es-control" wire:model.live.debounce.300ms="venue" placeholder="{{ __(\App\Constants\BrowseConstant::PLACEHOLDER_VENUE) }}">
                    </div>
                    <div class="es-field">
                        <label class="es-label" for="sheet-from">{{ __(\App\Constants\BrowseConstant::LABEL_FROM) }}</label>
                        <input id="sheet-from" type="date" data-sheet-control class="es-control" wire:model.live="date_from">
                    </div>
                    <div class="es-field">
                        <label class="es-label" for="sheet-to">{{ __(\App\Constants\BrowseConstant::LABEL_TO) }}</label>
                        <input id="sheet-to" type="date" data-sheet-control class="es-control" wire:model.live="date_to">
                    </div>
                    <div class="es-field">
                        <label class="es-label" for="sheet-sort">{{ __(\App\Constants\BrowseConstant::LABEL_SORT) }}</label>
                        <select id="sheet-sort" data-sheet-control class="es-control" wire:model.live="sort">
                            <option value="{{ \App\Constants\BrowseConstant::SORT_SOONEST }}" @selected($sortMode === \App\Constants\BrowseConstant::SORT_SOONEST)>{{ __(\App\Constants\BrowseConstant::LABEL_SOONEST) }}</option>
                            <option value="{{ \App\Constants\BrowseConstant::SORT_POPULAR }}" @selected($sortMode === \App\Constants\BrowseConstant::SORT_POPULAR)>{{ __(\App\Constants\BrowseConstant::LABEL_POPULAR) }}</option>
                            <option value="{{ \App\Constants\BrowseConstant::SORT_SEATS }}" @selected($sortMode === \App\Constants\BrowseConstant::SORT_SEATS)>{{ __(\App\Constants\BrowseConstant::LABEL_SEATS_SORT) }}</option>
                        </select>
                    </div>
                </div>
                <div class="mt-5 flex gap-2">
                    <button type="button" class="es-btn es-btn-ghost" data-sheet-control wire:click="clearFilters">{{ __(\App\Constants\BrowseConstant::LABEL_CLEAR) }}</button>
                    <button type="button" class="es-btn es-btn-primary" data-sheet-control wire:click="$set('filtersOpen', false)">{{ __(\App\Constants\GestureConstant::LABEL_CLOSE) }}</button>
                </div>
            </div>
        </div>
    @endif
    </div>
</div>
