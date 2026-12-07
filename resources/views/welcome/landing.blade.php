@php
    $marqueeItems = $testimonials->isNotEmpty()
        ? $testimonials->map(fn ($voice) => trim((string) $voice->comment))->filter()
        : $liveEvents->concat($upcomingEvents)->pluck('title');
    $statWidth = fn (int $value): string => max(2, strlen((string) $value)).'ch';
@endphp

@if ($marqueeItems->isNotEmpty())
    <div class="es-home-marquee">
        <x-ui.marquee>
            @foreach ($marqueeItems as $item)
                <span class="es-home-marquee-item">{{ $item }}</span>
            @endforeach
        </x-ui.marquee>
    </div>
@endif

<section class="es-home-board" aria-labelledby="home-calendar-title">
    <dl class="es-home-stats">
        <div class="es-home-stat">
            <dt>{{ __(\App\Constants\HomeConstant::LABEL_STAT_EVENTS) }}</dt>
            <dd style="min-width: {{ $statWidth((int) $stats['events']) }}">
                <x-ui.number-ticker :value="$stats['events']" :duration="1100" count-up />
            </dd>
        </div>
        <div class="es-home-stat">
            <dt>{{ __(\App\Constants\HomeConstant::LABEL_STAT_REGISTRATIONS) }}</dt>
            <dd style="min-width: {{ $statWidth((int) $stats['registrations']) }}">
                <x-ui.number-ticker :value="$stats['registrations']" :duration="1200" count-up />
            </dd>
        </div>
        <div class="es-home-stat">
            <dt>{{ __(\App\Constants\HomeConstant::LABEL_STAT_CHECKINS) }}</dt>
            <dd style="min-width: {{ $statWidth((int) $stats['checkins']) }}">
                <x-ui.number-ticker :value="$stats['checkins']" :duration="1300" count-up />
            </dd>
        </div>
    </dl>

    <article class="es-home-tile es-home-live">
        <header class="es-home-tile-head">
            <h2 id="home-calendar-title">{{ __(\App\Constants\HomeConstant::LABEL_HAPPENING) }}</h2>
            <a href="{{ route(\App\Constants\RouteConstant::EVENTS_INDEX) }}">{{ __(\App\Constants\HomeConstant::LABEL_SEE_ALL) }}</a>
        </header>
        @forelse ($liveEvents as $event)
            <a href="{{ route(\App\Constants\RouteConstant::EVENTS_SHOW, $event) }}" class="es-home-row">
                <span class="es-home-live-dot" aria-hidden="true"></span>
                <span class="min-w-0">
                    <span class="es-home-row-title">{{ $event->title }}</span>
                    <span class="es-home-row-meta">
                        {{ __(\App\Constants\HomeConstant::LABEL_IN_SESSION) }}
                        {{ \App\Support\DisplayTime::format($event->end_at, 'g:i A') }}
                        @if (filled($event->venue))
                            · {{ $event->venue }}
                        @endif
                    </span>
                </span>
            </a>
        @empty
            <p class="es-home-empty">{{ __(\App\Constants\HomeConstant::LABEL_EMPTY_LIVE) }}</p>
        @endforelse
    </article>

    <article class="es-home-tile es-home-soon">
        <header class="es-home-tile-head">
            <h2>{{ __(\App\Constants\HomeConstant::LABEL_UPCOMING) }}</h2>
            <a href="{{ route(\App\Constants\RouteConstant::EVENTS_INDEX) }}">{{ __(\App\Constants\HomeConstant::LABEL_SEE_ALL) }}</a>
        </header>
        @if ($upcomingEvents->isEmpty())
            <p class="es-home-empty">{{ __(\App\Constants\HomeConstant::LABEL_EMPTY_UPCOMING) }}</p>
        @else
            <div class="es-event-rail">
                @foreach ($upcomingEvents as $event)
                    <a href="{{ route(\App\Constants\RouteConstant::EVENTS_SHOW, $event) }}" class="es-home-soon-card">
                        <p class="es-home-row-title">{{ $event->title }}</p>
                        <p class="es-home-row-meta">
                            {{ \App\Support\DisplayTime::format($event->start_at, 'M j, g:i A') }}
                            @if (filled($event->venue))
                                · {{ $event->venue }}
                            @endif
                        </p>
                    </a>
                @endforeach
            </div>
        @endif
    </article>

    <article class="es-home-tile es-home-societies">
        <header class="es-home-tile-head">
            <h2>{{ __(\App\Constants\HomeConstant::LABEL_SOCIETIES) }}</h2>
        </header>
        @forelse ($societies as $society)
            <div class="es-home-row">
                <span class="es-home-rank">{{ $loop->iteration }}</span>
                <span class="min-w-0">
                    <a href="{{ route(\App\Constants\RouteConstant::SOCIETIES_SHOW, $society) }}" class="es-home-row-title">{{ $society->name }}</a>
                    <span class="es-home-row-meta">{{ (int) $society->approved_events_count }} {{ __(\App\Constants\HomeConstant::LABEL_HOSTED) }}</span>
                </span>
            </div>
        @empty
            <p class="es-home-empty">{{ __(\App\Constants\HomeConstant::LABEL_EMPTY_SOCIETIES) }}</p>
        @endforelse
    </article>

    <article class="es-home-tile es-home-leaders">
        <header class="es-home-tile-head">
            <h2>{{ __(\App\Constants\UiConstant::LABEL_LEADERBOARD) }}</h2>
            <a href="{{ route(\App\Constants\RouteConstant::LEADERBOARD) }}">{{ __(\App\Constants\HomeConstant::LABEL_SEE_ALL) }}</a>
        </header>
        @forelse ($leaders as $leader)
            <div class="es-home-row">
                <span class="es-home-rank">{{ $loop->iteration }}</span>
                <span class="es-home-row-title">{{ $leader->name }}</span>
                <span class="es-home-points-num" style="min-width: {{ $statWidth((int) $leader->points) }}">
                    <x-ui.number-ticker :value="(int) $leader->points" :duration="900" count-up />
                </span>
            </div>
        @empty
            <p class="es-home-empty">{{ __(\App\Constants\HomeConstant::LABEL_EMPTY_LEADERS) }}</p>
        @endforelse
    </article>
</section>

@include('welcome.about')

<section class="es-home-how" aria-labelledby="home-how-title">
    <h2 id="home-how-title">{{ __(\App\Constants\HomeConstant::LABEL_HOW) }}</h2>
    <ol class="es-home-steps">
        @foreach (\App\Constants\HomeConstant::steps() as $step)
            <li class="es-home-step">
                <p class="es-home-step-index">{{ $step['index'] }}</p>
                <h3>{{ $step['title'] }}</h3>
                <p>{{ $step['body'] }}</p>
            </li>
        @endforeach
    </ol>
</section>
