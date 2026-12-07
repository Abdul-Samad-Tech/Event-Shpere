<div
    @class(['es-card es-card-pad'])
    @if ($polling) wire:poll.{{ $pollSeconds }}s="refreshLive" @endif
>
    <div
        wire:key="live-event-pulse-stage"
        x-data="eventPulse(@js($eventChannel), {{ (int) $socketWaitMs }})"
        data-connecting-label="{{ $connectingLabel }}"
        data-live-label="{{ $socketLabel }}"
        data-polling-label="{{ $pollingLabel }}"
    >
    <div class="flex items-center justify-between gap-3">
        <div class="flex items-center gap-2">
            <span class="es-live-dot" aria-hidden="true"></span>
            <h2 class="es-section-title">{{ $pulseLabel }}</h2>
        </div>
        <p class="es-pulse-status" wire:ignore data-pulse-status aria-live="polite">
            <span class="es-pulse-status-dot" aria-hidden="true"></span>
            <span data-pulse-label>{{ $connectingLabel }}</span>
        </p>
    </div>

    <div class="mt-5 grid grid-cols-1 gap-3 text-center min-[420px]:grid-cols-3" aria-live="polite">
        <div class="rounded-2xl bg-coral-50/80 px-2 py-3 dark:bg-coral-950/30">
            <p class="font-display text-2xl font-semibold text-coral-600">
                <x-ui.number-ticker :value="$seatsRemaining" :duration="700" />
            </p>
            <p class="mt-1 text-[0.65rem] font-semibold uppercase tracking-wide text-slate-500">{{ $seatsLabel }}</p>
        </div>
        <div
            class="rounded-2xl bg-teal-50/80 px-2 py-3 dark:bg-teal-950/30"
            x-data="liveCountdown(
                {{ $countdownSeconds }},
                @js($countdownStatus),
                @js($upcomingStatus),
                @js($liveStatus),
                @js($liveLabel),
                @js($endedLabel),
                @js($endedStatus)
            )"
            data-seconds="{{ $countdownSeconds }}"
            data-status="{{ $countdownStatus }}"
        >
            <p class="break-words font-display text-xl font-semibold text-teal-800 tabular-nums dark:text-teal-200 sm:text-2xl" x-text="label()">{{ $countdownLabel }}</p>
            <p class="mt-1 text-[0.65rem] font-semibold uppercase tracking-wide text-slate-500">{{ $countdownHeading }}</p>
        </div>
        <div class="rounded-2xl bg-slate-50 px-2 py-3 dark:bg-slate-800/60">
            <p class="font-display text-2xl font-semibold text-teal-800 dark:text-teal-200">
                <x-ui.number-ticker :value="$checkedInCount" :duration="700" />
            </p>
            <p class="mt-1 text-[0.65rem] font-semibold uppercase tracking-wide text-slate-500">{{ $checkedInLabel }}</p>
        </div>
    </div>

    <p class="mt-4 text-xs text-slate-500">
        <span class="tabular-nums">
            <x-ui.number-ticker :value="$registeredCount" :duration="700" />
        </span>
        registered of {{ $event->capacity }}
    </p>
    </div>
</div>
