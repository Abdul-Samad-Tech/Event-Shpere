@php
    $variant = $variant ?? 'quiet';
@endphp

<section
    class="es-lab-stage es-lab-{{ $variant }}"
    x-data="{ dark: false, fill: 64 }"
    :class="dark && 'is-dark'"
>
    <div class="es-lab-viewport">
        <div class="es-lab-bento">
            <header class="es-lab-nav">
                <p class="es-lab-brand">{{ \App\Constants\AppConstant::APP_NAME }}</p>
                <div class="es-lab-nav-links">
                    <span>{{ \App\Constants\DesignLabConstant::LABEL_EVENTS }}</span>
                    <button
                        type="button"
                        class="es-lab-switch"
                        :class="dark && 'is-on'"
                        @click="dark = !dark"
                        :aria-pressed="dark.toString()"
                        :aria-label="dark ? '{{ \App\Constants\DesignLabConstant::LABEL_LIGHT }}' : '{{ \App\Constants\DesignLabConstant::LABEL_DARK }}'"
                    >
                        <span class="es-lab-switch-knob"></span>
                    </button>
                </div>
            </header>

            <section class="es-lab-stat es-lab-card-wide grid grid-cols-3 gap-2">
                <p>
                    <strong>{{ \App\Constants\DesignLabConstant::STAT_SEATS }}</strong>
                    <span>{{ \App\Constants\DesignLabConstant::LABEL_SEATS }}</span>
                </p>
                <p>
                    <strong>{{ \App\Constants\DesignLabConstant::STAT_CHECKED }}</strong>
                    <span>{{ \App\Constants\DesignLabConstant::LABEL_CHECKED }}</span>
                </p>
                <p>
                    <strong>{{ \App\Constants\DesignLabConstant::STAT_QUEUE }}</strong>
                    <span>{{ \App\Constants\DesignLabConstant::LABEL_QUEUE }}</span>
                </p>
            </section>

            @foreach (\App\Constants\DesignLabConstant::EVENTS as $event)
                <article @class(['es-lab-card', 'es-lab-card-wide' => $event['wide']])>
                    <p class="es-lab-kicker">{{ $event['venue'] }}</p>
                    <h3 class="es-lab-title">{{ $event['title'] }}</h3>
                    <p class="es-lab-meta">{{ $event['when'] }}</p>
                </article>
            @endforeach

            <label class="es-lab-dial">
                <span class="es-lab-dial-face" :style="'--fill:' + fill" aria-hidden="true"></span>
                <input type="range" min="0" max="100" x-model.number="fill" aria-label="{{ \App\Constants\DesignLabConstant::LABEL_FILL }}">
                <span class="es-lab-meta" x-text="fill + '%'">64%</span>
            </label>

            <article class="es-lab-pass">
                <div class="es-lab-pass-row">
                    <p class="es-lab-kicker">{{ \App\Constants\DesignLabConstant::LABEL_PASS }}</p>
                    <span class="es-lab-liquid">{{ \App\Constants\DesignLabConstant::LABEL_ADMIT }}</span>
                </div>
                <h3 class="es-lab-title">{{ \App\Constants\DesignLabConstant::SAMPLE_NAME }}</h3>
                <p class="es-lab-meta">{{ \App\Constants\DesignLabConstant::EVENTS[0]['title'] }} · {{ \App\Constants\DesignLabConstant::SAMPLE_SEAT }} · {{ \App\Constants\DesignLabConstant::SAMPLE_CODE }}</p>
            </article>
        </div>
    </div>
</section>
