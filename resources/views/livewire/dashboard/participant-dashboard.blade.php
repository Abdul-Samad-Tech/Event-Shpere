<div class="es-page" wire:poll.{{ \App\Constants\PulseConstant::POLL_SECONDS }}s>
    <x-ui.page-header
        :kicker="__(\App\Constants\DashboardConstant::LABEL_KICKER_CAMPUS)"
        :title="$greeting"
        :lede="__(\App\Constants\DashboardConstant::LABEL_PARTICIPANT_LEDE)"
    />

    @if ($eventDay !== null && $eventDayEvent !== null)
        @include('livewire.dashboard.partials.event-day')
    @endif

    <div class="es-bento es-dashboard-bento" x-stagger>
        <x-ui.bento-card class="p-5" data-tour="checklist">
            <div class="flex items-center gap-4">
                <x-ui.progress-ring
                    :percent="$checklist['percent']"
                    :label="__($checklist['done'] === $checklist['total'] ? \App\Constants\DashboardConstant::LABEL_PROFILE_COMPLETE : \App\Constants\DashboardConstant::LABEL_PROFILE_PROGRESS)"
                />
                <div class="min-w-0">
                    <h2 class="es-section-title">{{ __($checklist['done'] === $checklist['total'] ? \App\Constants\DashboardConstant::LABEL_PROFILE_COMPLETE : \App\Constants\DashboardConstant::LABEL_PROFILE_CHECKLIST) }}</h2>
                    <p class="mt-0.5 text-sm text-slate-500">{{ $checklist['done'] }}/{{ $checklist['total'] }}</p>
                </div>
            </div>
            <ul class="es-checklist mt-4">
                @foreach ($checklist['items'] as $item)
                    <li @class(['es-checklist-item', 'is-done' => $item['done']])>
                        <span class="es-checklist-mark" aria-hidden="true">{{ $item['done'] ? '✓' : '' }}</span>
                        @if ($item['done'])
                            <span>{{ __($item['label']) }}</span>
                        @else
                            <a href="{{ $item['href'] }}" wire:navigate class="underline-offset-2 hover:underline focus-visible:outline focus-visible:outline-2">{{ __($item['label']) }}</a>
                        @endif
                    </li>
                @endforeach
            </ul>
        </x-ui.bento-card>
        <x-ui.bento-card span="wide" size="hero" class="es-dashboard-hero p-5" id="{{ \App\Constants\GestureConstant::ANCHOR_PASS }}">
            <p class="es-kicker">{{ __(\App\Constants\DashboardConstant::LABEL_NEXT_EVENT) }}</p>
            @if ($nextPass?->event)
                <h2 class="mt-2 font-display text-3xl text-navy-900 dark:text-teal-50 sm:text-4xl">{{ $nextPass->event->title }}</h2>
                <p class="mt-2 text-sm text-slate-600 dark:text-slate-300">
                    {{ \App\Support\DisplayTime::format($nextPass->event->start_at, 'M j, Y g:i A') }}
                    @if (filled($nextPass->event->venue))
                        · {{ $nextPass->event->venue }}
                    @endif
                </p>
                <div
                    class="es-dashboard-countdown mt-5"
                    x-data="liveCountdown(
                        {{ (int) $heroCountdownSeconds }},
                        @js($heroCountdownStatus),
                        @js(\App\Constants\PulseConstant::STATUS_UPCOMING),
                        @js(\App\Constants\PulseConstant::STATUS_LIVE),
                        @js(\App\Constants\PulseConstant::LABEL_LIVE_NOW),
                        @js(\App\Constants\PulseConstant::LABEL_ENDED),
                        @js(\App\Constants\PulseConstant::STATUS_ENDED)
                    )"
                    data-seconds="{{ (int) $heroCountdownSeconds }}"
                    data-status="{{ $heroCountdownStatus }}"
                >
                    <p class="es-dashboard-countdown-label">{{ __(\App\Constants\DashboardConstant::LABEL_COUNTDOWN) }}</p>
                    <p class="es-dashboard-countdown-value" x-text="label()">{{ $heroCountdownLabel }}</p>
                </div>
                @if ($eventDay === null || (int) $nextPass->id !== (int) $eventDay->registrationId)
                    <div class="mt-5 max-w-sm">
                        <livewire:attendance.rotating-attendance-qr
                            :registration-id="$nextPass->id"
                            :key="'next-pass-'.$nextPass->id"
                        />
                    </div>
                @endif
            @else
                <p class="mt-4 text-sm text-slate-500">{{ __(\App\Constants\DashboardConstant::LABEL_NO_PASS) }}</p>
                <a href="{{ route(\App\Constants\RouteConstant::EVENTS_INDEX) }}" class="es-btn es-btn-primary mt-4" wire:navigate>{{ __(\App\Constants\DashboardConstant::LABEL_BROWSE_EVENTS) }}</a>
            @endif
        </x-ui.bento-card>

        <x-ui.bento-card class="p-5">
            <p class="es-kicker">{{ __(\App\Constants\DashboardConstant::LABEL_POINTS) }}</p>
            <p class="mt-2 font-display text-4xl font-semibold text-coral-600">
                <x-ui.number-ticker :value="$points" :duration="900" />
            </p>
            <p class="mt-3 text-sm font-medium text-navy-900 dark:text-teal-50">
                {{ $level->label }}
                <span class="font-normal text-slate-500">· {{ __(\App\Constants\DashboardConstant::LABEL_LEVEL_PROGRESS) }} {{ $level->level }}</span>
            </p>
            <div
                class="es-level-track mt-2"
                role="progressbar"
                aria-valuemin="0"
                aria-valuemax="100"
                aria-valuenow="{{ $level->percent }}"
                aria-label="{{ __(\App\Constants\DashboardConstant::LABEL_LEVEL_PROGRESS) }}"
            >
                <div
                    class="es-level-fill"
                    x-data="{ go: false }"
                    x-init="$nextTick(() => { go = true })"
                    :style="go ? 'width: {{ (int) $level->percent }}%' : 'width: 0%'"
                ></div>
            </div>
            <p class="mt-4 text-xs font-semibold uppercase tracking-wide text-slate-500">{{ __(\App\Constants\DashboardConstant::LABEL_STREAK) }}</p>
            <p class="mt-1 font-display text-2xl text-navy-900 dark:text-teal-50">{{ $streak->label }}</p>
        </x-ui.bento-card>

        <x-ui.bento-card span="wide" class="p-5">
            <h2 class="es-section-title">{{ __(\App\Constants\DashboardConstant::LABEL_RECOMMENDED) }}</h2>
            <div class="mt-4 space-y-3">
                @forelse ($recommendations as $recommendation)
                    @php $event = $recommendation->event; @endphp
                    <a href="{{ route(\App\Constants\RouteConstant::EVENTS_SHOW, $event) }}" wire:navigate class="es-dashboard-link">
                        <p class="font-medium text-teal-950 dark:text-teal-50">{{ $event->title }}</p>
                        <p class="mt-1 text-xs text-slate-500">{{ $event->start_at->timezone('UTC')->format('M j, Y') }}</p>
                        <p class="mt-2 text-xs leading-relaxed text-teal-800 dark:text-teal-200">
                            <span class="font-semibold">{{ __(\App\Constants\RecommendationConstant::LABEL_WHY) }}:</span>
                            {{ $recommendation->reason }}
                        </p>
                    </a>
                @empty
                    <p class="text-sm text-slate-500">{{ __(\App\Constants\DashboardConstant::LABEL_RECOMMENDED_EMPTY) }}</p>
                @endforelse
            </div>
        </x-ui.bento-card>

        <x-ui.bento-card span="wide" class="p-5" data-tour="quests">
            <h2 class="es-section-title">{{ __(\App\Constants\DashboardConstant::LABEL_QUESTS) }}</h2>
            <div class="mt-4 space-y-4">
                @forelse ($questBoard as $group)
                    <div>
                        <p class="text-sm font-semibold text-navy-900 dark:text-teal-50">{{ $group['event']->title }}</p>
                        <ul class="mt-2 space-y-2">
                            @foreach ($group['cards'] as $card)
                                <li @class([
                                    'es-dashboard-quest',
                                    'is-done' => $card->completed,
                                ])>
                                    <span>{{ $card->title }}</span>
                                    <span class="es-chip">+{{ $card->points }}</span>
                                </li>
                            @endforeach
                        </ul>
                    </div>
                @empty
                    <p class="text-sm text-slate-500">{{ __(\App\Constants\DashboardConstant::LABEL_QUESTS_EMPTY) }}</p>
                @endforelse
            </div>
        </x-ui.bento-card>

        <x-ui.bento-card span="wide" class="p-5" data-tour="certs">
            <h2 class="es-section-title">{{ __(\App\Constants\DashboardConstant::LABEL_CERTIFICATES) }}</h2>
            <div class="mt-4 space-y-3">
                @forelse ($certificates as $certificate)
                    <div class="es-dashboard-cert">
                        <div class="min-w-0">
                            <p class="font-medium text-navy-900 dark:text-teal-50">{{ $certificate->registration?->event?->title }}</p>
                            <p class="mt-1 text-xs text-slate-500">
                                {{ $certificate->issued_at?->timezone('UTC')->format('M j, Y') }} UTC
                            </p>
                        </div>
                        <div class="flex flex-wrap gap-2">
                            <a href="{{ route(\App\Constants\RouteConstant::CERTIFICATES_DOWNLOAD, $certificate) }}" class="es-btn es-btn-primary py-1.5 text-xs">{{ __(\App\Constants\DashboardConstant::LABEL_DOWNLOAD) }}</a>
                            <a href="{{ route(\App\Constants\RouteConstant::CERTIFICATES_PRINT, $certificate) }}" target="_blank" rel="noopener" class="es-btn es-btn-outline py-1.5 text-xs">{{ __(\App\Constants\DashboardConstant::LABEL_PRINT) }}</a>
                            <a href="{{ $linkedinUrls[$certificate->id] ?? '#' }}" target="_blank" rel="noopener" class="es-btn es-btn-outline py-1.5 text-xs">{{ __(\App\Constants\DashboardConstant::LABEL_LINKEDIN) }}</a>
                        </div>
                    </div>
                @empty
                    <p class="text-sm text-slate-500">{{ __(\App\Constants\DashboardConstant::LABEL_CERTIFICATES_EMPTY) }}</p>
                @endforelse
            </div>
        </x-ui.bento-card>

        <x-ui.bento-card class="p-5">
            <h2 class="es-section-title">{{ __(\App\Constants\DashboardConstant::LABEL_BADGES) }}</h2>
            <div class="mt-4 flex flex-wrap gap-3">
                @forelse ($badges as $badge)
                    <div class="es-chip">{{ $badge->badge_type->label() }}</div>
                @empty
                    <p class="text-sm text-slate-500">{{ __(\App\Constants\DashboardConstant::LABEL_BADGES_EMPTY) }}</p>
                @endforelse
            </div>
        </x-ui.bento-card>
    </div>

    @if ($teamCards->isNotEmpty())
        <section class="es-section" aria-label="{{ \App\Constants\TeamConstant::LABEL_YOUR_TEAM }}">
            <h2 class="es-section-title">{{ \App\Constants\TeamConstant::LABEL_YOUR_TEAM }}</h2>
            @if ($teamNotice !== '')
                <p @class([
                    'mt-3 text-sm font-medium',
                    'text-teal-700 dark:text-teal-300' => $teamNoticeType === 'success',
                    'text-coral-600' => $teamNoticeType === 'error',
                ])>{{ $teamNotice }}</p>
            @endif
            <div class="mt-4 grid gap-4">
                @foreach ($teamCards as $card)
                    <article class="es-card es-card-pad es-team-card">
                        <div>
                            <h3 class="font-display text-xl text-navy-900 dark:text-teal-50">{{ $card['name'] }}</h3>
                            @if ($card['eventUrl'])
                                <a href="{{ $card['eventUrl'] }}" wire:navigate class="es-team-link">{{ $card['eventTitle'] }}</a>
                            @endif
                            <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">
                                {{ \App\Constants\TeamConstant::LABEL_MEMBERS }} {{ $card['count'] }} / {{ $card['max'] }}
                            </p>
                        </div>
                        <ul class="es-team-members">
                            @foreach ($card['members'] as $member)
                                <li class="es-team-member">
                                    <span>{{ $member['name'] }}</span>
                                    @if ($member['leader'])
                                        <span class="es-chip">{{ \App\Constants\TeamConstant::LABEL_LEADER }}</span>
                                    @elseif ($card['isLeader'] && $card['removalOpen'])
                                        <button
                                            type="button"
                                            class="es-team-remove"
                                            wire:click="removeTeamMember({{ $card['id'] }}, {{ $member['id'] }})"
                                        >
                                            {{ \App\Constants\TeamConstant::LABEL_REMOVE }}
                                        </button>
                                    @endif
                                </li>
                            @endforeach
                        </ul>
                        @if ($card['inviteUrl'])
                            <div class="es-team-invite">
                                <p class="es-label">{{ \App\Constants\TeamConstant::LABEL_INVITE }}</p>
                                <p class="es-team-link">{{ $card['inviteUrl'] }}</p>
                                @if ($card['qr'])
                                    <div class="es-team-qr" role="img" aria-label="{{ \App\Constants\TeamConstant::LABEL_INVITE }}">{!! $card['qr'] !!}</div>
                                @endif
                            </div>
                        @endif
                    </article>
                @endforeach
            </div>
        </section>
    @endif

    @if ($followsSocieties)
        <section class="es-section" aria-label="{{ __(\App\Constants\DashboardConstant::LABEL_FROM_SOCIETIES) }}">
            <h2 class="es-section-title">{{ __(\App\Constants\DashboardConstant::LABEL_FROM_SOCIETIES) }}</h2>
            <div class="mt-4 space-y-3">
                @forelse ($followedEvents as $event)
                    <a href="{{ route(\App\Constants\RouteConstant::EVENTS_SHOW, $event) }}" wire:navigate class="es-society-event">
                        <span class="es-society-event-title">{{ $event->title }}</span>
                        <span class="es-society-event-meta">
                            {{ $event->society?->name }}
                            · {{ \App\Support\DisplayTime::format($event->start_at, 'M j, g:i A') }}
                        </span>
                    </a>
                @empty
                    <p class="text-sm text-slate-500">{{ __(\App\Constants\DashboardConstant::LABEL_FROM_SOCIETIES_EMPTY) }}</p>
                @endforelse
            </div>
        </section>
    @endif

    <section class="es-section" id="{{ \App\Constants\GestureConstant::ANCHOR_SCHEDULE }}">
        <h2 class="es-section-title">{{ __(\App\Constants\DashboardConstant::LABEL_MY_REGISTRATIONS) }}</h2>
        <div class="mt-4 space-y-3">
            @forelse ($registrations as $registration)
                <div class="es-list-row" data-aos="fade-up">
                    <div class="flex flex-wrap items-start justify-between gap-4">
                        <a href="{{ route(\App\Constants\RouteConstant::EVENTS_SHOW, $registration->event) }}" wire:navigate class="min-w-0 flex-1">
                            <p class="font-medium text-teal-950 dark:text-teal-50">{{ $registration->event?->title }}</p>
                            <p class="mt-1 text-xs text-slate-500">
                                {{ $registration->event?->start_at?->timezone('UTC')->format('M j, Y g:i A') }} UTC
                                · {{ $registration->event?->venue }}
                                @if (filled($registration->event?->location))
                                    · {{ $registration->event->location }}
                                @endif
                            </p>
                        </a>
                        <div class="flex flex-wrap items-center gap-2">
                            <span class="es-chip">{{ $registration->status->label() }}</span>
                            @if ($registration->certificate)
                                <a href="{{ route(\App\Constants\RouteConstant::CERTIFICATES_DOWNLOAD, $registration->certificate) }}" class="es-btn es-btn-primary py-1.5 text-xs">{{ __(\App\Constants\DashboardConstant::LABEL_DOWNLOAD_CERTIFICATE) }}</a>
                                <a href="{{ route(\App\Constants\RouteConstant::CERTIFICATES_PRINT, $registration->certificate) }}" target="_blank" rel="noopener" class="es-btn es-btn-outline py-1.5 text-xs">{{ __(
                                    \App\Constants\DashboardConstant::LABEL_PRINT) }}</a>
                                <a href="{{ $linkedinUrls[$registration->certificate->id] ?? '#' }}" target="_blank" rel="noopener" class="es-btn es-btn-outline py-1.5 text-xs">{{ __(
                                    \App\Constants\DashboardConstant::LABEL_LINKEDIN) }}</a>
                            @endif
                        </div>
                    </div>
                    <x-ui.schedule-warning :message="$conflictMessages[$registration->event?->id] ?? null" />
                    @if ($registration->status === \App\Enums\RegistrationStatus::Offered)
                        <div class="mt-4 max-w-sm">
                            @include('livewire.registration.partials.claim-window', [
                                'seconds' => max(0, ($registration->claim_expires_at?->getTimestamp() ?? 0) - now()->getTimestamp()),
                                'claimRegistrationId' => $registration->id,
                            ])
                        </div>
                    @endif
                    @if ($registration->status === \App\Enums\RegistrationStatus::Registered)
                        @php
                            $eventLocationLinks = $registration->event !== null
                                ? ($locationLinksByEventId[$registration->event->id] ?? null)
                                : null;
                        @endphp
                        @if ($eventLocationLinks instanceof \App\Types\EventLocationLinks)
                            <div class="mt-4">
                                <x-ui.event-location-card
                                    :venue="$registration->event?->venue"
                                    :location="$registration->event?->location"
                                    :links="$eventLocationLinks"
                                    :compact="true"
                                    :show-map="false"
                                />
                            </div>
                        @endif
                        <div class="mt-4">
                            <livewire:attendance.rotating-attendance-qr
                                :registration-id="$registration->id"
                                :key="'dash-qr-'.$registration->id"
                            />
                        </div>
                    @endif
                </div>
            @empty
                <x-ui.empty-state
                    :title="__(\App\Constants\DashboardConstant::LABEL_NO_REGISTRATIONS)"
                    :description="__(\App\Constants\DashboardConstant::LABEL_NO_REGISTRATIONS_HELP)"
                    :cta-href="route(\App\Constants\RouteConstant::EVENTS_INDEX)"
                    :cta-label="__(\App\Constants\DashboardConstant::LABEL_BROWSE_EVENTS)"
                    illustration="ticket"
                />
            @endforelse
        </div>
    </section>

    @if ($freshBadge)
        <div
            class="es-badge-celebrate"
            role="dialog"
            aria-modal="true"
            aria-labelledby="badge-unlocked-title"
            x-data="badgeCelebrate()"
            @keydown.escape.window="$wire.dismissBadge({{ $freshBadge->id }})"
        >
            <span class="es-badge-celebrate-glow" x-ref="glow" aria-hidden="true"></span>
            <div class="es-badge-celebrate-card" x-ref="card">
                <p class="es-kicker">{{ __(\App\Constants\DashboardConstant::LABEL_BADGE_UNLOCKED) }}</p>
                <h2 id="badge-unlocked-title" class="mt-2 font-display text-3xl text-navy-900 dark:text-teal-50">
                    {{ $freshBadge->badge_type->label() }}
                </h2>
                <button
                    type="button"
                    class="es-btn es-btn-primary mt-6"
                    wire:click="dismissBadge({{ $freshBadge->id }})"
                    x-press
                    autofocus
                >
                    {{ __(\App\Constants\DashboardConstant::LABEL_BADGE_DISMISS) }}
                </button>
            </div>
        </div>
    @endif
</div>
