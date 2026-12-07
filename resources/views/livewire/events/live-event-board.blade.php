<div wire:poll.{{ $pollSeconds }}s>
    @if (is_array($state))
        <section class="es-show-live" aria-label="{{ __(\App\Constants\ShowEventConstant::LABEL_LIVE_STATE) }}">
            <div class="es-show-live-row">
                <p class="es-show-live-kicker">{{ __(\App\Constants\ShowEventConstant::LABEL_NOW) }}</p>
                <p class="es-show-live-title">{{ $state['now'] }}</p>
            </div>
            <div class="es-show-live-row">
                <p class="es-show-live-kicker">{{ __(\App\Constants\ShowEventConstant::LABEL_NEXT) }}</p>
                @if (filled($state['session_next'] ?? null))
                    <p class="es-show-live-title">{{ $state['session_next'] }}</p>
                @elseif ($state['next'] instanceof \App\Models\Event)
                    <a
                        href="{{ route(\App\Constants\RouteConstant::EVENTS_SHOW, $state['next']) }}"
                        class="es-show-live-title es-show-live-link"
                        wire:navigate
                    >{{ $state['next']->title }}</a>
                @else
                    <p class="es-show-live-title">{{ __(\App\Constants\ShowEventConstant::LABEL_NEXT_NONE) }}</p>
                @endif
            </div>
            @if (filled($state['announcement']))
                <p class="es-show-live-note">
                    <span class="es-show-live-kicker">{{ __(\App\Constants\ShowEventConstant::LABEL_LATEST) }}</span>
                    {{ $state['announcement'] }}
                </p>
            @endif
        </section>
    @endif
</div>
