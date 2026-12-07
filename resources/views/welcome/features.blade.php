@php
    $features = [
        [
            'key' => 'live',
            'span' => 'tall',
            'title' => \App\Constants\HomeConstant::LABEL_FEAT_LIVE_SEATS,
            'body' => \App\Constants\HomeConstant::LABEL_FEAT_LIVE_SEATS_BODY,
            'visual' => 'ticker',
            'href' => null,
        ],
        [
            'key' => 'qr',
            'span' => null,
            'title' => \App\Constants\HomeConstant::LABEL_FEAT_QR_PASS,
            'body' => \App\Constants\HomeConstant::LABEL_FEAT_QR_PASS_BODY,
            'visual' => 'qr',
            'href' => null,
        ],
        [
            'key' => 'venue',
            'span' => 'wide',
            'title' => \App\Constants\HomeConstant::LABEL_FEAT_VENUE_3D,
            'body' => \App\Constants\HomeConstant::LABEL_FEAT_VENUE_3D_BODY,
            'visual' => 'venue',
            'href' => $upcomingEvents->first()
                ? route(\App\Constants\RouteConstant::EVENTS_SHOW, $upcomingEvents->first())
                : route(\App\Constants\RouteConstant::EVENTS_INDEX),
            'cta' => \App\Constants\HomeConstant::LABEL_VENUE_3D_CTA,
        ],
        [
            'key' => 'waitlist',
            'span' => null,
            'title' => \App\Constants\HomeConstant::LABEL_FEAT_WAITLIST,
            'body' => \App\Constants\HomeConstant::LABEL_FEAT_WAITLIST_BODY,
            'visual' => 'waitlist',
            'href' => '#home-how-title',
        ],
        [
            'key' => 'certificates',
            'span' => null,
            'title' => \App\Constants\HomeConstant::LABEL_FEAT_CERTIFICATES,
            'body' => \App\Constants\HomeConstant::LABEL_FEAT_CERTIFICATES_BODY,
            'visual' => 'certificates',
            'href' => route(\App\Constants\RouteConstant::CERTIFICATES_VERIFY),
            'cta' => \App\Constants\HomeConstant::LABEL_VERIFY_NOW,
        ],
        [
            'key' => 'urdu',
            'span' => null,
            'title' => \App\Constants\HomeConstant::LABEL_FEAT_URDU_RTL,
            'body' => \App\Constants\HomeConstant::LABEL_FEAT_URDU_RTL_BODY,
            'visual' => 'urdu',
            'href' => null,
        ],
    ];
@endphp

<section class="es-home-features" aria-labelledby="home-features-title">
    <p class="es-kicker">{{ __(
        \App\Constants\HomeConstant::LABEL_FEATURES_KICKER
    ) }}</p>
    <h2 id="home-features-title" class="es-section-title mt-2">
        {{ __(
            \App\Constants\HomeConstant::LABEL_FEATURES_TITLE
        ) }}
    </h2>

    <div class="es-home-features-grid mt-8">
        @foreach ($features as $feature)
            <x-ui.bento-card
                :href="$feature['href'] ?? null"
                :delay="$loop->index * 60"
                class="es-feature-tile{{ $feature['span'] ? ' es-feature-tile--'.$feature['span'] : '' }}"
            >
                <div class="es-feature-visual es-feature-visual-{{ $feature['key'] }}" aria-hidden="true">
                    @switch($feature['visual'])
                        @case('ticker')
                            <p class="es-feature-ticker">
                                <x-ui.number-ticker :value="(int) $stats['registrations']" :duration="1200" count-up />
                            </p>
                            <p class="es-feature-ticker-label">{{ __(
                                \App\Constants\HomeConstant::LABEL_STRIP_SEATS
                            ) }}</p>
                            @break
                        @case('qr')
                            <span class="es-qr-flip">
                                <span class="es-qr-face es-qr-face-qr">
                                    <span class="es-qr-grid"></span>
                                </span>
                                <span class="es-qr-face es-qr-face-pass">
                                    <span class="es-qr-pass-mark">PASS</span>
                                </span>
                            </span>
                            @break
                        @case('venue')
                            @php($venueEvent = $upcomingEvents->first())
                            @if ($venueEvent)
                                <span class="es-feature-venue-media">
                                    @if (filled($venueEvent->coverImageUrl()))
                                        <img src="{{ $venueEvent->coverImageUrl() }}" alt="" loading="lazy" decoding="async">
                                    @endif
                                    <span class="es-feature-venue-badge">3D</span>
                                </span>
                            @else
                                <span class="es-feature-venue-media es-feature-venue-empty">
                                    <span class="es-feature-venue-badge">3D</span>
                                </span>
                            @endif
                            @break
                        @case('waitlist')
                            <span class="es-feature-stack">
                                <span class="es-feature-stack-card es-feature-stack-card-1"></span>
                                <span class="es-feature-stack-card es-feature-stack-card-2"></span>
                                <span class="es-feature-stack-card es-feature-stack-card-3"></span>
                            </span>
                            @break
                        @case('certificates')
                            <span class="es-feature-cert">
                                <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.6" aria-hidden="true"><circle cx="12" cy="9" r="5"/><path d="M8.5 13.5L7 21l5-2.6L17 21l-1.5-7.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
                                <span class="es-feature-cert-check">
                                    <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="2.4" aria-hidden="true"><path d="M5 12.5l4.5 4.5L19 7.5" stroke-linecap="round" stroke-linejoin="round"/></svg>
                                </span>
                            </span>
                            @break
                        @case('urdu')
                            <span class="es-feature-urdu" dir="rtl" lang="ur">تقریبات</span>
                            @break
                    @endswitch
                </div>
                <div class="es-feature-body">
                    <h3 class="es-feature-title">{{ __($feature['title']) }}</h3>
                    <p class="es-feature-text">{{ __($feature['body']) }}</p>
                    @if (! empty($feature['cta']))
                        <span class="es-feature-cta">{{ __($feature['cta']) }} <span aria-hidden="true">→</span></span>
                    @endif
                </div>
            </x-ui.bento-card>
        @endforeach
    </div>
</section>
