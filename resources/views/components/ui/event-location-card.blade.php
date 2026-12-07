@props([
    'venue' => '',
    'location' => '',
    'links' => null,
    'showMap' => true,
    'compact' => false,
])

@php
    $hasVenue = filled($venue);
    $hasLocation = filled($location);
    $hasLinks = $links instanceof \App\Types\EventLocationLinks;
@endphp

@if ($hasVenue || $hasLocation || $hasLinks)
    <div {{ $attributes->class(['es-card-quiet', 'p-5' => ! $compact, 'p-3' => $compact]) }}>
        <p class="es-label">
            {{ __(\App\Constants\EventLocationConstant::LABEL_LOCATION) }}
        </p>

        @if ($hasVenue)
            <p class="mt-1 font-medium text-teal-950 dark:text-teal-50">{{ $venue }}</p>
        @endif

        @if ($hasLocation && $location !== $venue)
            <p @class(['text-sm text-slate-600 dark:text-slate-300', 'mt-1' => $hasVenue, 'mt-1 font-medium text-teal-950 dark:text-teal-50' => ! $hasVenue])>
                {{ $location }}
            </p>
        @endif

        @if ($hasLinks)
            <div class="mt-3 flex flex-wrap gap-2">
                <a
                    href="{{ $links->mapsUrl }}"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="es-btn es-btn-primary px-3 py-1.5 text-xs"
                >
                    {{ __(\App\Constants\EventLocationConstant::LABEL_OPEN_MAPS) }}
                </a>
                <a
                    href="{{ $links->directionsUrl }}"
                    target="_blank"
                    rel="noopener noreferrer"
                    class="es-btn es-btn-outline px-3 py-1.5 text-xs"
                >
                    {{ __(\App\Constants\EventLocationConstant::LABEL_DIRECTIONS) }}
                </a>
            </div>

            @if ($showMap && ! $compact)
                <div class="mt-4 overflow-hidden rounded-xl border border-slate-200 bg-slate-100 dark:border-slate-800 dark:bg-slate-950">
                    <iframe
                        title="{{ __(\App\Constants\EventLocationConstant::LABEL_MAP) }}"
                        src="{{ $links->embedUrl }}"
                        class="h-64 w-full border-0"
                        loading="lazy"
                        referrerpolicy="no-referrer-when-downgrade"
                        allowfullscreen
                    ></iframe>
                </div>
            @endif
        @endif
    </div>
@endif
