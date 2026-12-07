<div
    class="es-pass"
    x-data="ticketPass(@js($flip && ! $checkedIn))"
    x-bind:class="{ 'is-flipped': flipped }"
    role="button"
    tabindex="0"
    aria-label="{{ $gatePassLabel }} for {{ $eventTitle }}"
    @click="toggle()"
    @keydown.enter.prevent="toggle()"
    @keydown.space.prevent="toggle()"
    wire:poll.15s
>
    <div class="es-pass-inner">
        <article class="es-pass-face es-pass-front">
            <x-ui.ticket-pass tone="ink" :liquid="true">
            <div class="es-pass-kicker">
                <p class="es-pass-brand">{{ \App\Constants\AppConstant::APP_NAME }}</p>
                <span class="es-pass-chip">{{ $gatePassLabel }}</span>
            </div>
            <h2 class="es-pass-title">{{ $eventTitle }}</h2>
            <dl class="es-pass-meta">
                <div>
                    <dt>{{ $holderLabel }}</dt>
                    <dd>{{ $holderName }}</dd>
                </div>
                @if ($venueName !== '')
                    <div>
                        <dt>{{ $venueLabel }}</dt>
                        <dd>{{ $venueName }}</dd>
                    </div>
                @endif
                @if ($locationName !== '')
                    <div>
                        <dt>{{ $locationLabel }}</dt>
                        <dd>{{ $locationName }}</dd>
                    </div>
                @endif
                @if ($eventWhen !== '')
                    <div>
                        <dt>Starts</dt>
                        <dd>{{ $eventWhen }}</dd>
                    </div>
                @endif
            </dl>
            <p class="es-pass-hint">{{ $tapReveal }}</p>
            </x-ui.ticket-pass>
        </article>

        <article class="es-pass-face es-pass-back">
            <x-ui.ticket-pass tone="paper">
            <div class="es-pass-kicker es-pass-kicker-light">
                <p class="es-pass-brand es-pass-brand-dark">{{ $rotatingLabel }}</p>
                @if ($checkedIn)
                    <span class="es-pass-chip es-pass-chip-ok">{{ $checkedInLabel }}</span>
                @else
                    <span class="es-pass-chip es-pass-chip-live">{{ $readyLabel }}</span>
                @endif
            </div>
            <p class="es-pass-event">{{ $eventTitle }}</p>
            <div class="es-pass-qr-well" aria-hidden="{{ filled($svg) ? 'false' : 'true' }}">
                <span class="es-pass-corner es-pass-corner-tl"></span>
                <span class="es-pass-corner es-pass-corner-tr"></span>
                <span class="es-pass-corner es-pass-corner-bl"></span>
                <span class="es-pass-corner es-pass-corner-br"></span>
                <div class="es-pass-qr">
                    @if (filled($svg))
                        {!! $svg !!}
                    @endif
                </div>
            </div>
            @if ($checkedIn)
                <p class="es-pass-status">{{ $checkedInLabel }}</p>
            @else
                <div
                    class="es-pass-timer"
                    x-data="qrCountdown({{ $secondsRemaining }}, {{ $rotationSeconds }})"
                    data-seconds="{{ $secondsRemaining }}"
                    x-bind:style="{ '--es-qr-progress': percent() }"
                >
                    <span class="es-pass-timer-ring" aria-hidden="true"></span>
                    <p class="es-pass-timer-copy">{{ $secondsLabel }} <strong x-text="seconds + 's'">{{ $secondsRemaining }}s</strong></p>
                </div>
                <p class="es-pass-footnote">{{ $screenshotHint }}</p>
            @endif
            <p class="es-pass-hint es-pass-hint-dark">{{ $flipHint }}</p>
            </x-ui.ticket-pass>
        </article>
    </div>
</div>
