@php
    $listed = $listed ?? false;
    $hero = $hero ?? false;
    $saved = in_array($event->id, $bookmarkedIds, true);
    $seat = $seatBadges[$event->id];
    $spotlight = $spotlights[$event->id] ?? null;
    $eventUrl = route(\App\Constants\RouteConstant::EVENTS_SHOW, $event);
@endphp

<div
    @class([
        'es-browse-card relative flex h-full min-w-0 flex-col',
        'es-bento-size-hero' => $hero,
    ])
    wire:key="browse-card-{{ $event->id }}"
    x-data="eventCardActions({{ $event->id }}, @js(['title' => $event->title, 'url' => $eventUrl]), @js(['save' => __(\App\Constants\BrowseConstant::LABEL_SAVE)]), {
        swipeDistance: {{ (int) \App\Constants\GestureConstant::SWIPE_DISTANCE }},
        longPressMs: {{ (int) \App\Constants\GestureConstant::LONG_PRESS_MS }},
        bookmarkHintKey: @js(\App\Constants\GestureConstant::STORAGE_HINT_SWIPE_BOOKMARK),
        longPressHintKey: @js(\App\Constants\GestureConstant::STORAGE_HINT_LONG_PRESS),
    })"
    x-effect="if (open) $nextTick(() => $root.querySelector('[role=menuitem]')?.focus())"
    @keydown="esMenuKey($event)"
    @pointerdown="pointerDown($event)"
    @pointermove="pointerMove($event)"
    @pointerup="pointerUp()"
    @pointercancel="pointerUp()"
    @es-bookmark-removed.window="if ($event.detail.eventId === {{ $event->id }}) { window.esToastUndo({ title: @js(__(\App\Constants\BrowseConstant::LABEL_BOOKMARK_REMOVED)), text: @js($event->title), actionLabel: @js(__(\App\Constants\UiConstant::LABEL_UNDO)), onAction: () => $wire.toggleBookmark({{ $event->id }}) }); }"
    :style="cardStyle()"
>
    <p class="es-swipe-label" x-show="x >= 24" x-cloak x-text="labels.save" aria-live="polite"></p>
    <x-ui.bento-card tilt :reveal="false" class="flex h-full w-full flex-1 flex-col">
        <a
            href="{{ $eventUrl }}"
            wire:navigate
            @click="guardClick($event)"
            @class([
                'flex flex-1 flex-col focus:outline-none focus-visible:ring-2 focus-visible:ring-coral-400',
                'sm:flex-row' => $listed,
            ])
        >
            <div @class(['relative', 'sm:w-64 sm:shrink-0' => $listed])>
                <x-ui.event-cover
                    :url="$event->coverImageUrl()"
                    :alt="$event->title"
                    :ratio="$hero ? 'aspect-[16/9]' : 'aspect-[5/2]'"
                    class="transition duration-500 group-hover:brightness-110 motion-reduce:transition-none"
                />
                <div class="pointer-events-none absolute inset-x-0 bottom-0 h-10 bg-gradient-to-t from-navy-900/45 to-transparent"></div>
                <span @class([
                    'es-chip es-chip-on-cover absolute end-3 bottom-3',
                    'es-chip-coral' => $seat['tone'] !== \App\Constants\BrowseConstant::TONE_OPEN,
                ])>{{ $seat['label'] }}</span>
                @if ($spotlight !== null)
                    <span class="es-chip es-chip-coral es-chip-on-cover absolute start-3 bottom-3">
                        {{ $spotlight === \App\Constants\BrowseConstant::SPOTLIGHT_CLOSING ? __(\App\Constants\BrowseConstant::LABEL_CLOSING) : __(\App\Constants\BrowseConstant::LABEL_HAPPENING) }}
                    </span>
                @endif
            </div>
            <div class="flex flex-1 flex-col p-4">
                <div class="flex flex-wrap items-center gap-2">
                    <p class="es-chip es-chip-coral">{{ $event->category?->name }}</p>
                    <x-ui.match-chip
                        :percent="($matchByEventId ?? [])[$event->id] ?? null"
                        :reason="($fitByEventId ?? [])[$event->id] ?? null"
                    />
                </div>
                <h2 @class([
                    'es-browse-title mt-3 font-display font-semibold text-slate-900 group-hover:text-coral-600 dark:text-teal-50',
                    'text-2xl' => $hero,
                    'text-lg' => ! $hero,
                ])>{{ $event->title }}</h2>
                <p class="mt-2 line-clamp-2 text-sm leading-relaxed text-slate-600 dark:text-slate-400">{{ $event->description }}</p>
                <div class="mt-auto flex flex-wrap gap-2 pt-3">
                    <span class="es-chip es-chip-plain">{{ \App\Support\DisplayTime::format($event->start_at, 'M j, Y g:i A') }} {{ \App\Support\DisplayTime::abbreviation($event->start_at) }} · <x-ui.relative-time :at="$event->start_at" /></span>
                    <span class="es-chip es-chip-plain">{{ $event->venue }}</span>
                    @if (filled($event->location))
                        <span class="es-chip es-chip-plain">{{ $event->location }}</span>
                    @endif
                </div>
            </div>
        </a>
        <div class="es-browse-actions">
            <button type="button" class="es-btn es-btn-primary" data-card-control wire:click="register({{ $event->id }})" x-press>
                {{ __(\App\Constants\BrowseConstant::LABEL_REGISTER) }}
            </button>
            <button type="button" class="es-btn es-btn-outline" data-card-control @click="shareNow()">
                {{ __(\App\Constants\ShowEventConstant::LABEL_SHARE) }}
            </button>
            <a href="{{ $calendarUrls[$event->id] ?? '#' }}" class="es-btn es-btn-outline" data-card-control target="_blank" rel="noopener noreferrer">
                {{ __(\App\Constants\ShowEventConstant::LABEL_ADD_CALENDAR) }}
            </a>
            <button
                type="button"
                class="es-btn es-btn-ghost"
                data-card-control
                @click="toggle()"
                :aria-expanded="open.toString()"
                aria-haspopup="menu"
            >
                {{ __(\App\Constants\GestureConstant::LABEL_ACTIONS) }}
            </button>
        </div>
        <button
            type="button"
            wire:click="toggleBookmark({{ $event->id }})"
            class="absolute end-3 top-3 z-10 inline-flex h-9 w-9 items-center justify-center rounded-full border border-white/40 bg-white/90 text-navy-900 shadow-sm focus:outline-none focus-visible:ring-2 focus-visible:ring-coral-400 dark:border-white/10 dark:bg-slate-900/80 dark:text-teal-50"
            aria-pressed="{{ $saved ? 'true' : 'false' }}"
            aria-label="{{ $saved ? __(\App\Constants\BrowseConstant::LABEL_SAVED) : __(\App\Constants\BrowseConstant::LABEL_SAVE) }}"
            data-card-control
        >
            <svg class="h-4 w-4 {{ $saved ? 'fill-coral-500 text-coral-500' : 'fill-none' }}" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M6 4.5h12a1 1 0 011 1V21l-7-3.5L5 21V5.5a1 1 0 011-1z" />
            </svg>
        </button>
    </x-ui.bento-card>
    <div
        x-show="open"
        x-cloak
        data-card-control
        @click.outside="open = false"
        class="es-glass-menu es-browse-menu"
        role="menu"
    >
        <button type="button" class="es-menu-item" role="menuitem" wire:click="register({{ $event->id }})" @click="open = false">
            {{ __(\App\Constants\BrowseConstant::LABEL_REGISTER) }}
        </button>
        <button type="button" class="es-menu-item" role="menuitem" @click="shareNow()">
            {{ __(\App\Constants\ShowEventConstant::LABEL_SHARE) }}
        </button>
        <a href="{{ $calendarUrls[$event->id] ?? '#' }}" class="es-menu-item" role="menuitem" target="_blank" rel="noopener noreferrer">
            {{ __(\App\Constants\ShowEventConstant::LABEL_ADD_CALENDAR) }}
        </a>
    </div>
</div>
