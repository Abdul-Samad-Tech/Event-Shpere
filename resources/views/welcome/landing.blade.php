@php
    $marqueeItems = $testimonials->isNotEmpty()
        ? $testimonials->map(fn ($voice) => trim((string) $voice->comment))->filter()
        : $liveEvents->concat($upcomingEvents)->pluck('title');
    $statWidth = fn (int $value): string => max(2, strlen((string) $value)).'ch';
    $liveIds = $liveEvents->pluck('id')->all();
    $railEvents = $liveEvents->concat($upcomingEvents)->unique('id')->values();
    $bookmarkedIds = $bookmarkedIds ?? [];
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

<section class="es-home-band" aria-labelledby="home-band-title">
    <h2 id="home-band-title" class="es-slim-title">{{ __(
        \App\Constants\HomeConstant::LABEL_BAND_TITLE
    ) }}</h2>
    <dl class="es-band-stats">
        <div class="es-band-stat">
            <dt>{{ __(
                \App\Constants\HomeConstant::LABEL_STAT_EVENTS
            ) }}</dt>
            <dd style="min-width: {{ $statWidth((int) $stats['events']) }}">
                <x-ui.number-ticker :value="$stats['events']" :duration="1100" count-up />
            </dd>
        </div>
        <div class="es-band-stat">
            <dt>{{ __(
                \App\Constants\HomeConstant::LABEL_STAT_REGISTRATIONS
            ) }}</dt>
            <dd style="min-width: {{ $statWidth((int) $stats['registrations']) }}">
                <x-ui.number-ticker :value="$stats['registrations']" :duration="1200" count-up />
            </dd>
        </div>
        <div class="es-band-stat">
            <dt>{{ __(
                \App\Constants\HomeConstant::LABEL_STAT_CHECKINS
            ) }}</dt>
            <dd style="min-width: {{ $statWidth((int) $stats['checkins']) }}">
                <x-ui.number-ticker :value="$stats['checkins']" :duration="1300" count-up />
            </dd>
        </div>
    </dl>

    @if ($testimonials->isNotEmpty())
        <div class="es-home-voices" role="region" aria-label="{{ __(
            \App\Constants\UiConstant::LABEL_FEEDBACK
        ) }}" tabindex="0">
            @foreach ($testimonials as $voice)
                <figure class="es-home-voice">
                    <div class="es-voice-stars" role="img" aria-label="{{ $voice->rating }}/5">
                        @for ($star = 1; $star <= 5; $star++)
                            <svg viewBox="0 0 24 24" aria-hidden="true" class="{{ $star <= (int) $voice->rating ? 'es-voice-star-on' : 'es-voice-star-off' }}"><path d="M12 2.5l2.9 6 6.6.9-4.8 4.6 1.2 6.5L12 17.4l-5.9 3.1 1.2-6.5L2.5 9.4l6.6-.9z"/></svg>
                        @endfor
                    </div>
                    <blockquote>{{ $voice->comment }}</blockquote>
                    <figcaption>
                        {{ $voice->user?->name ?? '—' }}
                        @if ($voice->event)
                            <span>· {{ $voice->event->title }}</span>
                        @endif
                    </figcaption>
                </figure>
            @endforeach
        </div>
    @endif
</section>

@include('welcome.features')

@include('welcome.roles')

<section class="es-home-rail-section" aria-labelledby="home-rail-title">
    <header class="es-home-tile-head es-home-rail-head">
        <h2 id="home-rail-title">{{ __(
            \App\Constants\HomeConstant::LABEL_RAIL_TITLE
        ) }}</h2>
        <a href="{{ route(\App\Constants\RouteConstant::EVENTS_INDEX) }}">{{ __(
            \App\Constants\HomeConstant::LABEL_SEE_ALL
        ) }}</a>
    </header>

    @if ($railEvents->isEmpty())
        <p class="es-home-empty">{{ __(
            \App\Constants\HomeConstant::LABEL_EMPTY_UPCOMING
        ) }}</p>
    @else
        <div class="es-landing-rail" tabindex="0" role="region" aria-label="{{ __(
            \App\Constants\HomeConstant::LABEL_RAIL_TITLE
        ) }}">
            @foreach ($railEvents as $event)
                <x-ui.event-rail-card
                    :event="$event"
                    :bookmarked="in_array($event->id, $bookmarkedIds, true)"
                    :live="in_array($event->id, $liveIds, true)"
                    :match="$matchByEventId[$event->id] ?? null"
                    :fit="$fitByEventId[$event->id] ?? null"
                    class="es-landing-rail-item"
                />
            @endforeach
        </div>
    @endif
</section>

<section class="es-home-slim" aria-labelledby="home-slim-title">
    <h2 id="home-slim-title" class="es-slim-title">{{ __(
        \App\Constants\HomeConstant::LABEL_SLIM_TITLE
    ) }}</h2>
    <div class="es-slim-grid">
        <article class="es-home-tile es-home-societies">
            <header class="es-home-tile-head">
                <h3>{{ __(
                    \App\Constants\HomeConstant::LABEL_SOCIETIES
                ) }}</h3>
            </header>
            @forelse ($societies as $society)
                <div class="es-home-row">
                    <span class="es-home-rank">{{ $loop->iteration }}</span>
                    <span class="min-w-0">
                        <a href="{{ route(\App\Constants\RouteConstant::SOCIETIES_SHOW, $society) }}" class="es-home-row-title">{{ $society->name }}</a>
                        <span class="es-home-row-meta">{{ (int) $society->approved_events_count }} {{ __(
                            \App\Constants\HomeConstant::LABEL_HOSTED
                        ) }}</span>
                    </span>
                </div>
            @empty
                <p class="es-home-empty">{{ __(
                    \App\Constants\HomeConstant::LABEL_EMPTY_SOCIETIES
                ) }}</p>
            @endforelse
        </article>

        <article class="es-home-tile es-home-leaders">
            <header class="es-home-tile-head">
                <h3>{{ __(
                    \App\Constants\UiConstant::LABEL_LEADERBOARD
                ) }}</h3>
                <a href="{{ route(\App\Constants\RouteConstant::LEADERBOARD) }}">{{ __(
                    \App\Constants\HomeConstant::LABEL_SEE_ALL
                ) }}</a>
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
                <p class="es-home-empty">{{ __(
                    \App\Constants\HomeConstant::LABEL_EMPTY_LEADERS
                ) }}</p>
            @endforelse
        </article>
    </div>
</section>

@include('welcome.about')

<section class="es-home-how" aria-labelledby="home-how-title">
    <h2 id="home-how-title">{{ __(
        \App\Constants\HomeConstant::LABEL_HOW
    ) }}</h2>
    <div class="es-how-track">
        <span class="es-how-line" aria-hidden="true"><span class="es-how-line-fill" data-how-line></span></span>
        <ol class="es-how-steps">
            @foreach (\App\Constants\HomeConstant::steps() as $step)
                <li class="es-how-step">
                    <span class="es-how-step-index">{{ $step['index'] }}</span>
                    <span class="es-how-step-body">
                        <h3>{{ $step['title'] }}</h3>
                        <p>{{ $step['body'] }}</p>
                    </span>
                </li>
            @endforeach
        </ol>
    </div>
</section>

<section class="es-home-faq" aria-labelledby="home-faq-title">
    <p class="es-kicker">{{ __(
        \App\Constants\HomeConstant::LABEL_FAQ_KICKER
    ) }}</p>
    <h2 id="home-faq-title" class="es-section-title mt-2">{{ __(
        \App\Constants\HomeConstant::LABEL_FAQ_TITLE
    ) }}</h2>

    @php
        $faqJson = [
            '@context' => 'https://schema.org',
            '@type' => 'FAQPage',
            'mainEntity' => array_map(
                fn (array $item): array => [
                    '@type' => 'Question',
                    'name' => __($item['question']),
                    'acceptedAnswer' => [
                        '@type' => 'Answer',
                        'text' => __($item['answer']),
                    ],
                ],
                \App\Constants\HomeConstant::faq(),
            ),
        ];
    @endphp
    <script type="application/ld+json">{!! json_encode($faqJson, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES | JSON_HEX_TAG) !!}</script>

    <div class="es-faq-list">
        @foreach (\App\Constants\HomeConstant::faq() as $faqItem)
            <details class="es-faq-item" @if ($loop->first) open @endif>
                <summary class="es-faq-q">
                    <span>{{ __($faqItem['question']) }}</span>
                    <svg class="es-faq-chevron" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2" aria-hidden="true"><path d="M6 9l6 6 6-6" stroke-linecap="round" stroke-linejoin="round"/></svg>
                </summary>
                <p class="es-faq-a">{{ __($faqItem['answer']) }}</p>
            </details>
        @endforeach
    </div>
</section>

@include('welcome.demo')

<section class="es-home-cta" aria-labelledby="home-cta-title">
    <div class="es-cta-card">
        <h2 id="home-cta-title" class="es-cta-title">{{ __(
            \App\Constants\HomeConstant::LABEL_CTA_TITLE
        ) }}</h2>
        <p class="es-cta-body">{{ __(
            \App\Constants\HomeConstant::LABEL_CTA_BODY
        ) }}</p>
        <div class="es-cta-actions">
            <a href="{{ route(\App\Constants\RouteConstant::EVENTS_INDEX) }}" class="es-btn es-btn-primary focus:outline-none focus-visible:ring-2 focus-visible:ring-coral-400">
                {{ __(
                    \App\Constants\HomeConstant::LABEL_HERO_EXPLORE
                ) }} <span aria-hidden="true">→</span>
            </a>
            <a href="{{ route(\App\Constants\RouteConstant::EVENTS_CREATE) }}" class="es-btn es-btn-outline focus:outline-none focus-visible:ring-2 focus-visible:ring-coral-400">
                {{ __(
                    \App\Constants\HomeConstant::LABEL_CREATE_EVENT
                ) }}
            </a>
        </div>
    </div>
</section>
