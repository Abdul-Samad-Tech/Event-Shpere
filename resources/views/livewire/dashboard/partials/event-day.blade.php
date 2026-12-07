<section
    class="es-event-day"
    aria-label="{{ \App\Constants\EventDayConstant::LABEL_EVENT_DAY }}"
    x-data="eventDayBoard(@js($eventDay->offlineUrl), @js($eventDay->scheduleUrl), @js($eventDay->scheduleIcsUrl))"
>
    <div class="mb-3 flex flex-wrap items-end justify-between gap-2">
        <div>
            <p class="es-kicker">{{ \App\Constants\EventDayConstant::LABEL_EVENT_DAY }}</p>
            <h2 class="es-section-title mt-1">{{ $eventDay->eventTitle }}</h2>
        </div>
        <span class="es-chip">
            {{ $eventDay->status === \App\Constants\EventDayConstant::STATUS_LIVE
                ? \App\Constants\PulseConstant::LABEL_LIVE_NOW
                : \App\Constants\EventDayConstant::LABEL_STARTING_SOON }}
        </span>
    </div>

    <div class="es-event-day-grid">
        <x-ui.bento-card span="tall" class="es-event-day-pass" id="{{ \App\Constants\GestureConstant::ANCHOR_PASS }}">
            <h3 class="es-section-title">{{ \App\Constants\EventDayConstant::LABEL_PASS }}</h3>
            <div class="es-event-day-pass-frame mt-4">
                <livewire:attendance.rotating-attendance-qr
                    :registration-id="$eventDay->registrationId"
                    :flip="true"
                    :key="'event-day-pass-'.$eventDay->registrationId"
                />
            </div>
            <p class="es-event-day-offline" x-show="offlineReady" x-cloak>
                {{ \App\Constants\EventDayConstant::LABEL_OFFLINE_READY }}
            </p>
        </x-ui.bento-card>

        <x-ui.bento-card class="es-event-day-meta p-5">
            <div class="es-event-day-now">
                <div>
                    <p class="es-event-day-kicker">{{ \App\Constants\EventDayConstant::LABEL_NOW }}</p>
                    <p class="es-event-day-value">{{ $eventDay->nowTitle ?? \App\Constants\EventDayConstant::LABEL_NO_SESSION }}</p>
                </div>
                <div>
                    <p class="es-event-day-kicker">{{ \App\Constants\EventDayConstant::LABEL_NEXT }}</p>
                    <p class="es-event-day-value">{{ $eventDay->nextTitle ?? \App\Constants\EventDayConstant::LABEL_NO_SESSION }}</p>
                </div>
                <div>
                    <p class="es-event-day-kicker">{{ \App\Constants\EventDayConstant::LABEL_ANNOUNCEMENT }}</p>
                    <p class="es-event-day-note">{{ $eventDay->announcement ?? \App\Constants\EventDayConstant::LABEL_NO_ANNOUNCEMENT }}</p>
                </div>
            </div>
        </x-ui.bento-card>

        <x-ui.bento-card class="es-event-day-queue p-5">
            <p class="es-event-day-kicker">{{ \App\Constants\EventDayConstant::LABEL_QUEUE }}</p>
            <p class="es-event-day-value">{{ $eventDay->suggestedGateLabel }}</p>
            <p class="es-event-day-note mt-2">{{ \App\Constants\EventDayConstant::LABEL_GATE_HINT }}</p>
            <p class="mt-3 text-sm font-semibold text-navy-900 dark:text-teal-50">
                {{ \App\Constants\DoorOpsConstant::LABEL_QUEUE }}: {{ $eventDay->suggestedQueueLabel }}
            </p>
            @if ($eventDay->roomLabel)
                <p class="mt-4 text-sm text-slate-600 dark:text-slate-300">
                    <span class="font-semibold">{{ \App\Constants\EventDayConstant::LABEL_WAYFINDING }}:</span>
                    {{ $eventDay->roomLabel }}
                </p>
            @endif
        </x-ui.bento-card>

        <div class="es-event-day-map lg:col-span-2">
            <livewire:events.venue-floor-plan
                :event="$eventDayEvent"
                :highlight-zone="$eventDay->highlightZone"
                :key="'event-day-venue-'.$eventDay->eventId"
            />
        </div>
    </div>
</section>
