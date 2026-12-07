<div class="es-page">
    <x-ui.page-header
        kicker="{{ \App\Constants\SessionConstant::LABEL_AGENDA }}"
        title="{{ \App\Constants\GestureConstant::LABEL_SCHEDULE }}"
        :lede="$label"
    />

    <div class="es-schedule-bar">
        <button type="button" class="es-btn es-btn-outline" wire:click="previousDay">{{ __(\App\Constants\SessionConstant::LABEL_PREVIOUS_DAY) }}</button>
        <p class="es-schedule-day">{{ $label }}</p>
        <button type="button" class="es-btn es-btn-outline" wire:click="nextDay">{{ __(\App\Constants\SessionConstant::LABEL_NEXT_DAY) }}</button>
        <a href="{{ $icsUrl }}" class="es-btn es-btn-primary">{{ __(\App\Constants\SessionConstant::LABEL_EXPORT) }}</a>
    </div>

    @if ($picks->isEmpty())
        <x-ui.empty-state
            :title="__(\App\Constants\SessionConstant::LABEL_SCHEDULE_EMPTY_TITLE)"
            :description="__(\App\Constants\SessionConstant::LABEL_SCHEDULE_EMPTY_HELP)"
            :cta-href="route(\App\Constants\RouteConstant::EVENTS_INDEX)"
            :cta-label="__(\App\Constants\DashboardConstant::LABEL_BROWSE_EVENTS)"
            illustration="calendar"
        />
    @else
        <x-ui.bento-grid class="es-schedule-grid">
            @foreach ($picks as $session)
                <x-ui.bento-card :size="$loop->first ? 'hero' : 'wide'" class="es-schedule-card">
                    <p class="es-agenda-time">
                        {{ \App\Support\DisplayTime::format($session->starts_at, 'g:i A') }}
                        –
                        {{ \App\Support\DisplayTime::format($session->ends_at, 'g:i A') }}
                    </p>
                    <h2 class="es-agenda-title">
                        <a href="{{ route(\App\Constants\RouteConstant::EVENTS_SHOW, $session->event).'?tab='.\App\Constants\ShowEventConstant::TAB_AGENDA }}" wire:navigate>{{ $session->title }}</a>
                    </h2>
                    <p class="es-agenda-meta">
                        <span>{{ $session->event?->title }}</span>
                        @if (filled($session->room))
                            <span>{{ $session->room }}</span>
                        @endif
                        @if (filled($session->track))
                            <span>{{ $session->track }}</span>
                        @endif
                    </p>
                    @if (filled($session->speaker_name))
                        <p class="es-agenda-meta">{{ $session->speaker_name }}</p>
                    @endif
                </x-ui.bento-card>
            @endforeach
        </x-ui.bento-grid>
    @endif
</div>
