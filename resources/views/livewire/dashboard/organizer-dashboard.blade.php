<div class="es-page" wire:poll.{{ \App\Constants\PulseConstant::POLL_SECONDS }}s>
    <div class="flex flex-wrap items-end justify-between gap-4" data-tour="header">
        <x-ui.page-header
            class="mb-0"
            kicker="Operations"
            title="{{ \App\Constants\DashboardConstant::LABEL_ORGANIZER }}"
            lede="{{ \App\Constants\DashboardConstant::LABEL_ORGANIZER_LEDE }}"
        />
        <a href="{{ route(\App\Constants\RouteConstant::EVENTS_CREATE) }}" class="es-btn es-btn-primary" wire:navigate data-tour="create">
            {{ $createLabel }}
        </a>
    </div>

    @if ($actionFlash !== '')
        <p class="mt-4 text-sm font-medium text-teal-700 dark:text-teal-300" role="status">{{ $actionFlash }}</p>
    @endif

    <div class="es-bento es-dashboard-bento mt-8" x-stagger>
        @if ($focus instanceof \App\Models\Event && $kpis instanceof \App\Types\OrganizerKpis)
            <x-ui.bento-card class="p-4">
                <p class="text-xs font-semibold uppercase tracking-[0.12em] text-slate-500">{{ \App\Constants\DashboardConstant::LABEL_KPI_VELOCITY }}</p>
                <p class="mt-2 font-display text-3xl font-semibold text-navy-900 dark:text-teal-50">
                    <x-ui.number-ticker :value="$kpis->registrationVelocity" :duration="700" />
                </p>
                <p class="mt-1 text-sm text-slate-500">{{ $kpis->registrationVelocityLabel }}</p>
            </x-ui.bento-card>
            <x-ui.bento-card class="p-4">
                <p class="text-xs font-semibold uppercase tracking-[0.12em] text-slate-500">{{ \App\Constants\DashboardConstant::LABEL_KPI_FILL }}</p>
                <p class="mt-2 font-display text-3xl font-semibold text-navy-900 dark:text-teal-50">{{ $kpis->fillRateLabel }}</p>
                <p class="mt-1 text-sm text-slate-500">{{ $focus->title }}</p>
            </x-ui.bento-card>
            <x-ui.bento-card class="p-4">
                <p class="text-xs font-semibold uppercase tracking-[0.12em] text-slate-500">{{ \App\Constants\DashboardConstant::LABEL_KPI_CHECKIN }}</p>
                <p class="mt-2 font-display text-3xl font-semibold text-coral-600">{{ $kpis->checkInRateLabel }}</p>
                <p class="mt-1 text-sm text-slate-500">{{ $ops?->checkedIn ?? 0 }} / {{ $ops?->capacity ?? $focus->capacity }}</p>
            </x-ui.bento-card>
            <x-ui.bento-card class="p-4">
                <p class="text-xs font-semibold uppercase tracking-[0.12em] text-slate-500">{{ \App\Constants\DashboardConstant::LABEL_KPI_SENTIMENT }}</p>
                <p class="mt-2 font-display text-2xl font-semibold text-navy-900 dark:text-teal-50">{{ $kpis->sentimentLabel }}</p>
                <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">{{ $kpis->sentimentResponses }} {{ \App\Constants\DashboardConstant::LABEL_RESPONSES }}</p>
            </x-ui.bento-card>
        @else
            <x-ui.bento-card class="p-4">
                <p>Events</p>
                <p class="mt-1 font-display text-2xl font-semibold text-teal-900 dark:text-teal-100">
                    <x-ui.number-ticker :value="$events->count()" :duration="700" />
                </p>
            </x-ui.bento-card>
            <x-ui.bento-card class="p-4">
                <p>Approved</p>
                <p class="mt-1 font-display text-2xl font-semibold text-teal-900 dark:text-teal-100">
                    <x-ui.number-ticker :value="$approvedCount" :duration="700" />
                </p>
            </x-ui.bento-card>
            <x-ui.bento-card class="p-4">
                <p>Registrations</p>
                <p class="mt-1 font-display text-2xl font-semibold text-teal-900 dark:text-teal-100">
                    <x-ui.number-ticker :value="$totalRegistrations" :duration="700" />
                </p>
            </x-ui.bento-card>
            <x-ui.bento-card class="p-4">
                <p>Checked in</p>
                <p class="mt-1 font-display text-2xl font-semibold text-coral-600">
                    <x-ui.number-ticker :value="$totalCheckedIn" :duration="700" />
                </p>
            </x-ui.bento-card>
        @endif

        <x-ui.bento-card class="p-4">
            <p class="text-xs font-semibold uppercase tracking-[0.12em] text-slate-500">{{ \App\Constants\DashboardConstant::LABEL_REGISTRATIONS_14D }}</p>
            <p class="mt-1 font-display text-2xl font-semibold text-teal-900 dark:text-teal-100">
                <x-ui.number-ticker :value="$totalRegistrations" :duration="700" />
            </p>
            <x-ui.sparkline
                :points="$registrationTrend ?? []"
                :label="__(\App\Constants\DashboardConstant::LABEL_REGISTRATION_TREND)"
                class="mt-2"
            />
        </x-ui.bento-card>

        @if ($focus instanceof \App\Models\Event && $ops instanceof \App\Types\DoorOpsSnapshot)
            <x-ui.bento-card span="tall" class="p-5" data-tour="ops">
                <div class="flex flex-wrap items-end justify-between gap-3">
                    <h2 class="es-section-title">{{ \App\Constants\DoorOpsConstant::LABEL_OPS }}</h2>
                    <label class="min-w-0 flex-1 sm:max-w-xs">
                        <span class="sr-only">{{ \App\Constants\UiConstant::LABEL_EVENTS }}</span>
                        <select wire:model.live="opsEventId" class="es-control">
                            @foreach ($events as $event)
                                <option value="{{ $event->id }}">{{ $event->title }}</option>
                            @endforeach
                        </select>
                    </label>
                </div>
                @if ($ops->alerts !== [])
                    <div class="mt-4 space-y-2">
                        @foreach ($ops->alerts as $alert)
                            <p class="es-ops-alert" role="status">{{ $alert }}</p>
                        @endforeach
                    </div>
                @endif
                <div class="mt-4 grid gap-3 sm:grid-cols-2" aria-live="polite">
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-[0.12em] text-slate-500">{{ \App\Constants\DoorOpsConstant::LABEL_RATE }}</p>
                        <p class="mt-1 font-display text-2xl font-semibold text-coral-600">{{ $ops->ratePerMinute }}</p>
                    </div>
                    <div>
                        <p class="text-xs font-semibold uppercase tracking-[0.12em] text-slate-500">{{ \App\Constants\DoorOpsConstant::LABEL_QUEUE }}</p>
                        <p class="mt-1 font-display text-2xl font-semibold text-navy-900 dark:text-teal-50">{{ $ops->queueLabel }}</p>
                    </div>
                </div>
                <h3 class="mt-4 text-sm font-semibold text-navy-900 dark:text-teal-50">{{ \App\Constants\DoorOpsConstant::LABEL_CHART }}</h3>
                <div class="es-ops-chart es-ops-chart-live mt-3" x-data="checkInChart()" x-init="start()">
                    <canvas x-ref="canvas" aria-label="{{ \App\Constants\DoorOpsConstant::LABEL_CHART }}"></canvas>
                    <pre class="hidden" data-ops-series>@json(['labels' => $ops->labels, 'counts' => $ops->counts])</pre>
                </div>
            </x-ui.bento-card>

            <x-ui.bento-card span="wide" class="p-5" data-tour="insights">
                <h2 class="es-section-title">{{ \App\Constants\CapacityAdvisorConstant::LABEL_INSIGHTS }}</h2>
                <div class="mt-4 space-y-3">
                    @forelse (($kpis?->suggestions ?? []) as $suggestion)
                        <article class="es-dashboard-suggestion">
                            <h3 class="font-semibold text-navy-900 dark:text-teal-50">{{ $suggestion['title'] }}</h3>
                            <p class="mt-2 text-sm leading-relaxed text-slate-600 dark:text-slate-300">{{ $suggestion['body'] }}</p>
                            @if ($suggestion['action'] === 'remindUnopenedPasses')
                                <button
                                    type="button"
                                    class="es-btn es-btn-primary mt-3"
                                    wire:click="remindUnopenedPasses"
                                    wire:loading.attr="disabled"
                                >
                                    {{ $suggestion['actionLabel'] }}
                                </button>
                            @else
                                <button
                                    type="button"
                                    class="es-btn es-btn-primary mt-3"
                                    wire:click="{{ $suggestion['action'] }}({{ (int) ($suggestion['meta']['capacity'] ?? 0) }})"
                                    wire:loading.attr="disabled"
                                >
                                    {{ $suggestion['actionLabel'] }}
                                </button>
                            @endif
                        </article>
                    @empty
                        <p class="text-sm text-slate-500">{{ \App\Constants\DashboardConstant::LABEL_NO_SUGGESTIONS }}</p>
                    @endforelse
                </div>
            </x-ui.bento-card>

            <x-ui.bento-card span="wide" class="p-5">
                <h2 class="es-section-title">{{ \App\Constants\PulseConstant::LABEL_CHECKED_IN }}</h2>
                <p class="mt-2 font-display text-3xl font-semibold text-teal-900 dark:text-teal-100">{{ $ops->checkedIn }} / {{ $ops->capacity }}</p>
                <h3 class="mt-4 text-sm font-semibold text-navy-900 dark:text-teal-50">{{ \App\Constants\DoorOpsConstant::LABEL_GATES }}</h3>
                <div class="mt-3 grid grid-cols-2 gap-2">
                    @foreach ($ops->gates as $gate)
                        <div class="rounded-es border border-[color:var(--es-line)] p-3">
                            <p class="text-xs text-slate-500">{{ $gate['label'] }}</p>
                            <p class="mt-1 font-display text-xl font-semibold text-teal-900 dark:text-teal-100">{{ $gate['count'] }}</p>
                        </div>
                    @endforeach
                </div>
            </x-ui.bento-card>

            <x-ui.bento-card span="wide" class="p-5">
                <livewire:events.event-announcement-form :event="$focus" :key="'desk-announcement-'.$focus->id" />
            </x-ui.bento-card>

            <x-ui.bento-card span="wide" class="p-5">
                <h2 class="es-section-title">{{ \App\Constants\DoorOpsConstant::LABEL_SCAN }}</h2>
                <div class="mt-4 flex flex-wrap gap-2">
                    <a href="{{ route(\App\Constants\RouteConstant::EVENTS_SCAN, $focus) }}" class="es-btn es-btn-primary py-1.5 text-xs focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-coral-500" wire:navigate>{{ \App\Constants\DoorOpsConstant::LABEL_SCAN }}</a>
                    <a href="{{ route(\App\Constants\RouteConstant::EVENTS_CHECKIN, $focus) }}" class="es-btn es-btn-outline py-1.5 text-xs focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-coral-500" wire:navigate>{{ \App\Constants\DoorOpsConstant::LABEL_CHECKINS }}</a>
                    <a href="{{ route(\App\Constants\RouteConstant::EVENTS_ATTENDANCE_EXPORT, $focus) }}" class="es-btn es-btn-outline py-1.5 text-xs focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-coral-500">{{ \App\Constants\DoorOpsConstant::LABEL_EXPORT }}</a>
                    <a href="{{ route(\App\Constants\RouteConstant::EVENTS_EDIT, $focus) }}" class="es-btn es-btn-outline py-1.5 text-xs focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-coral-500" wire:navigate>{{ \App\Constants\DoorOpsConstant::LABEL_EDIT }}</a>
                </div>
            </x-ui.bento-card>
        @endif
    </div>

    <section class="es-section" data-tour="events">
        <h2 class="es-section-title">{{ \App\Constants\DashboardConstant::LABEL_MY_EVENTS }}</h2>
        @if ($sentimentError !== '')
            <p class="mt-2 text-sm font-medium text-coral-600" role="status">{{ $sentimentError }}</p>
        @endif
        <div class="mt-4 space-y-3">
            @forelse ($events as $event)
                <div class="es-list-row">
                    <div class="flex items-start gap-4">
                        <x-ui.event-cover
                            :url="$event->coverImageUrl()"
                            :alt="$event->title"
                            class="hidden w-32 shrink-0 rounded-xl sm:block"
                        />
                        <div class="flex min-w-0 flex-1 flex-wrap items-start justify-between gap-3">
                            <div>
                                <a href="{{ route(\App\Constants\RouteConstant::EVENTS_SHOW, $event) }}" class="font-medium text-teal-950 hover:text-coral-600 dark:text-teal-50" wire:navigate>
                                    {{ $event->title }}
                                </a>
                                <p class="mt-1 text-xs text-slate-500">
                                    {{ $event->start_at->timezone('UTC')->format('M j, Y g:i A') }} UTC ·
                                    <span class="capitalize">{{ $event->status->value }}</span>
                                    @if (filled($event->location))
                                        · {{ $event->location }}
                                    @else
                                        · {{ $event->venue }}
                                    @endif
                                    @if ($event->status === \App\Enums\EventStatus::Pending)
                                        · pending approval
                                    @endif
                                </p>
                                @if (! empty($sentiments[$event->id]))
                                    <p class="mt-2 text-sm text-slate-600 dark:text-slate-300" role="status">{{ $sentiments[$event->id] }}</p>
                                @endif
                            </div>
                            <div class="flex flex-wrap gap-2 text-sm">
                                <button
                                    type="button"
                                    class="es-btn es-btn-outline py-1.5 text-xs focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-coral-500"
                                    wire:click="summarizeFeedback({{ $event->id }})"
                                    wire:loading.attr="disabled"
                                    wire:target="summarizeFeedback({{ $event->id }})"
                                >
                                    {{ \App\Constants\AiConstant::LABEL_SUMMARIZE }}
                                </button>
                                <a href="{{ route(\App\Constants\RouteConstant::EVENTS_EDIT, $event) }}" class="es-btn es-btn-outline py-1.5 text-xs" wire:navigate>Edit</a>
                                <a href="{{ route(\App\Constants\RouteConstant::EVENTS_SCAN, $event) }}" class="es-btn es-btn-outline py-1.5 text-xs" wire:navigate>QR scanner</a>
                                <a href="{{ route(\App\Constants\RouteConstant::EVENTS_CHECKIN, $event) }}" class="es-btn es-btn-outline py-1.5 text-xs" wire:navigate>Check-ins</a>
                            </div>
                        </div>
                    </div>
                </div>
            @empty
                <x-ui.empty-state
                    title="{{ \App\Constants\DashboardConstant::LABEL_NO_EVENTS }}"
                    description="{{ \App\Constants\DashboardConstant::LABEL_NO_EVENTS_HELP }}"
                    :cta-href="route(\App\Constants\RouteConstant::EVENTS_CREATE)"
                    :cta-label="$createLabel"
                    illustration="calendar"
                />
            @endforelse
        </div>
    </section>
</div>
