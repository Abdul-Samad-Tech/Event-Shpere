<section
    id="{{ \App\Constants\HomeConstant::ANCHOR_ABOUT }}"
    class="es-home-about"
    aria-labelledby="home-about-title"
>
    <div class="es-home-about-grid">
        <figure class="es-home-about-media">
            <img
                src="{{ asset(\App\Constants\HomeConstant::ABOUT_IMAGE) }}"
                alt="{{ __(\App\Constants\HomeConstant::LABEL_ABOUT_IMAGE_ALT) }}"
                width="1200"
                height="900"
                loading="lazy"
                decoding="async"
            >
            <figcaption class="es-home-about-caption">
                {{ __(\App\Constants\HomeConstant::LABEL_ABOUT_KICKER) }}
            </figcaption>
        </figure>

        <div class="es-home-about-copy">
            <p class="es-home-kicker">{{ __(\App\Constants\HomeConstant::LABEL_ABOUT_KICKER) }}</p>
            <h2 id="home-about-title">{{ __(\App\Constants\HomeConstant::LABEL_ABOUT_TITLE) }}</h2>
            <p class="es-home-about-lede">{{ __(\App\Constants\HomeConstant::LABEL_ABOUT_LEDE) }}</p>
            <p class="es-home-about-body">{{ __(\App\Constants\HomeConstant::LABEL_ABOUT_BODY) }}</p>
            <a
                href="{{ route(\App\Constants\RouteConstant::EVENTS_INDEX) }}"
                class="es-btn es-btn-primary mt-5 inline-flex focus:outline-none focus-visible:ring-2 focus-visible:ring-coral-400"
            >
                {{ __(\App\Constants\HomeConstant::LABEL_ABOUT_CTA) }} <span aria-hidden="true">→</span>
            </a>
        </div>
    </div>

    <ul class="es-home-about-facts">
        @foreach (\App\Constants\HomeConstant::aboutFacts() as $fact)
            <li class="es-home-about-fact">
                <p class="es-home-about-index">{{ $fact['index'] }}</p>
                <h3>{{ $fact['title'] }}</h3>
                <p>{{ $fact['body'] }}</p>
            </li>
        @endforeach
    </ul>
</section>
