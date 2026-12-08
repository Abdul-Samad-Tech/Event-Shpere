@props([
    'event',
    'bookmarked' => false,
    'live' => false,
    'match' => null,
    'fit' => null,
])

@php
    $eventUrl = route(\App\Constants\RouteConstant::EVENTS_SHOW, $event);
    $seatsLeft = max(0, (int) $event->capacity - (int) ($event->registered_count ?? 0));
@endphp

<article {{ $attributes->class(['es-rail-card']) }}>
    <a href="{{ $eventUrl }}" class="es-rail-card-link" wire:navigate>
        <x-ui.event-cover
            :url="$event->coverImageUrl()"
            :alt="$event->title"
            ratio="aspect-[4/3]"
            class="es-rail-card-cover transition duration-500 group-hover:brightness-110 motion-reduce:transition-none"
        />
        <span class="pointer-events-none absolute inset-x-0 bottom-0 h-16 bg-gradient-to-t from-navy-900/70 to-transparent"></span>
        <span class="absolute start-3 top-3 flex flex-wrap gap-1.5">
            @if ($live)
                <span class="es-chip es-chip-coral es-chip-on-cover">
                    <span class="es-hero-live-dot" aria-hidden="true"></span>
                    {{ __(
                        \App\Constants\HomeConstant::LABEL_CHIP_LIVE
                    ) }}
                </span>
            @else
                <span class="es-chip es-chip-on-cover">
                    <x-ui.relative-time :at="$event->start_at" />
                </span>
            @endif
        </span>
        @if ((int) $event->capacity > 0)
            <span class="absolute end-3 top-3">
                <x-ui.seats-ring :left="$seatsLeft" :capacity="(int) $event->capacity" />
            </span>
        @endif
        <span class="es-rail-card-body">
            <span class="es-rail-card-title">{{ $event->title }}</span>
            <span class="es-rail-card-meta">
                {{ \App\Support\DisplayTime::format($event->start_at, 'M j, g:i A') }}
                @if (filled($event->venue))
                    · {{ $event->venue }}
                @endif
            </span>
            @if ($match !== null)
                <span class="es-rail-card-match" @if ($fit) title="{{ $fit }}" @endif>
                    {{ __(
                        \App\Constants\UiConstant::LABEL_MATCH,
                        ['percent' => (int) $match]
                    ) }}
                </span>
            @endif
        </span>
    </a>
    @auth
        <form method="POST" action="{{ route(\App\Constants\RouteConstant::EVENTS_BOOKMARK, $event) }}" class="es-rail-card-bookmark">
            @csrf
            <button
                type="submit"
                class="es-rail-bookmark-btn"
                aria-pressed="{{ $bookmarked ? 'true' : 'false' }}"
                aria-label="{{ $bookmarked ? __(
                    \App\Constants\HomeConstant::LABEL_BOOKMARKED
                ) : __(
                    \App\Constants\HomeConstant::LABEL_BOOKMARK
                ) }}"
            >
                <svg class="h-4 w-4 {{ $bookmarked ? 'fill-coral-500 text-coral-500' : 'fill-none' }}" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M6 4.5h12a1 1 0 011 1V21l-7-3.5L5 21V5.5a1 1 0 011-1z" />
                </svg>
            </button>
        </form>
    @else
        <a
            href="{{ route(\App\Constants\RouteConstant::LOGIN) }}"
            class="es-rail-card-bookmark"
            aria-label="{{ __(
                \App\Constants\HomeConstant::LABEL_BOOKMARK
            ) }}"
        >
            <span class="es-rail-bookmark-btn">
                <svg class="h-4 w-4 fill-none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M6 4.5h12a1 1 0 011 1V21l-7-3.5L5 21V5.5a1 1 0 011-1z" />
                </svg>
            </span>
        </a>
    @endauth
</article>
