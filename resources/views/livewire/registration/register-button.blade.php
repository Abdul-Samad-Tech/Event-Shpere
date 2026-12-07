<div
    x-data
    @request-register.window="$wire.register()"
    @request-claim.window="$wire.claim()"
    @es-registration-cancelled.window="if ($event.detail.canUndo) { window.esToastUndo({ title: @js(__(\App\Constants\ShowEventConstant::LABEL_CANCELLED_TOAST)), text: @js($event->title), actionLabel: @js(__(\App\Constants\UiConstant::LABEL_UNDO)), onAction: () => $wire.undoCancel() }); }"
    @if ($status === \App\Enums\RegistrationStatus::Offered->value) wire:poll.15s @endif
>
    <div class="es-card es-card-pad" id="event-registration">
        <h2 class="es-section-title">{{ __(\App\Constants\ShowEventConstant::LABEL_REGISTRATION) }}</h2>

        @guest
            <p class="mt-3 text-sm leading-relaxed text-slate-600 dark:text-slate-400">{{ __(\App\Constants\ShowEventConstant::LABEL_SIGN_IN_TO_REGISTER) }}</p>
            <a href="{{ route(\App\Constants\RouteConstant::LOGIN) }}" class="es-btn es-btn-primary mt-4 hidden lg:inline-flex" wire:navigate>
                {{ __(\App\Constants\ShowEventConstant::LABEL_LOG_IN_TO_REGISTER) }}
            </a>
        @else
            @if ($flashMessage !== '')
                <p @class([
                    'mt-3 text-sm font-medium',
                    'text-teal-700 dark:text-teal-300' => $flashType === 'success',
                    'text-coral-600' => $flashType === 'error',
                ])>{{ $flashMessage }}</p>
            @endif

            <x-ui.schedule-warning :message="$conflictMessage" />

            @if ($status === \App\Enums\RegistrationStatus::Offered->value)
                <div class="mt-4 hidden lg:block">
                    @include('livewire.registration.partials.claim-window', ['seconds' => $claimSeconds])
                </div>
            @elseif ($status === \App\Enums\RegistrationStatus::Registered->value)
                <div
                    class="es-success-check mt-3"
                    x-data="successCheck()"
                    role="status"
                    aria-live="polite"
                >
                    <span class="es-success-check-ring" x-ref="ring" aria-hidden="true"></span>
                    <span class="es-success-check-mark" x-ref="mark" aria-hidden="true">
                        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" class="h-5 w-5">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.2" d="M5 13l4 4L19 7" />
                        </svg>
                    </span>
                    <p class="es-success-check-copy text-sm font-medium text-teal-800 dark:text-teal-200">
                        {{ __(\App\Constants\GestureConstant::LABEL_SUCCESS_REGISTERED) }}. {{ __(\App\Constants\ShowEventConstant::LABEL_REGISTERED_FEEDBACK) }}
                    </p>
                </div>
                @if ($locationLinks instanceof \App\Types\EventLocationLinks)
                    <div class="mt-4">
                        <x-ui.event-location-card
                            :venue="$event->venue"
                            :location="$event->location"
                            :links="$locationLinks"
                            :compact="true"
                            :show-map="false"
                        />
                    </div>
                @endif
                @if ($registrationId !== null)
                    <div class="mt-4" id="event-pass">
                        <livewire:attendance.rotating-attendance-qr :registration-id="$registrationId" :flip="true" :key="'pass-'.$registrationId" />
                    </div>
                @endif
                <button
                    type="button"
                    class="es-btn es-btn-outline mt-4"
                    x-data
                    @click="
                        window.esConfirm({
                            title: @js(__(\App\Constants\ShowEventConstant::LABEL_CANCEL_REGISTRATION_TITLE)),
                            text: @js(__(\App\Constants\ShowEventConstant::LABEL_CANCEL_REGISTRATION_BODY)),
                            icon: 'warning',
                            confirmButtonText: @js(__(\App\Constants\ShowEventConstant::LABEL_CANCEL_CONFIRM))
                        }).then((result) => {
                            if (result.isConfirmed) {
                                $wire.cancel();
                            }
                        })
                    "
                >
                    {{ __(\App\Constants\ShowEventConstant::LABEL_CANCEL_REGISTRATION) }}
                </button>
            @elseif ($isTeamEvent && $status === null)
                @include('livewire.registration.partials.team-step')
            @elseif ($status === \App\Enums\RegistrationStatus::Waitlisted->value)
                <p class="mt-3 text-sm font-medium text-amber-700 dark:text-amber-300">{{ __(\App\Constants\ShowEventConstant::LABEL_ON_WAITLIST_DETAIL) }}</p>
                <button
                    type="button"
                    class="es-btn es-btn-outline mt-4"
                    x-data
                    @click="
                        window.esConfirm({
                            title: @js(__(\App\Constants\ShowEventConstant::LABEL_LEAVE_WAITLIST_TITLE)),
                            icon: 'warning',
                            confirmButtonText: @js(__(\App\Constants\ShowEventConstant::LABEL_LEAVE_WAITLIST))
                        }).then((result) => {
                            if (result.isConfirmed) {
                                $wire.cancel();
                            }
                        })
                    "
                >
                    {{ __(\App\Constants\ShowEventConstant::LABEL_LEAVE_WAITLIST) }}
                </button>
            @else
                <div class="mt-4 hidden lg:block">
                    <x-ui.slide-confirm />
                </div>
            @endif
        @endguest

        <div wire:loading.delay wire:target="register,cancel,claim,createTeam,registerTeam,removeMember" class="mt-3">
            <x-ui.skeleton class="h-2 w-24" />
        </div>
    </div>

    <template x-teleport="body">
    <div
        class="es-show-dock es-glass-chrome es-glass-elevate-2 lg:hidden"
        x-data="{ seats: {{ (int) $seatsRemaining }} }"
        @seat-count-updated.window="seats = Number($event.detail?.seats ?? seats)"
    >
        <div class="flex items-end gap-3">
            <div class="min-w-0">
                <p class="es-show-dock-kicker">{{ \App\Constants\PulseConstant::LABEL_SEATS_LEFT }}</p>
                <p class="es-show-dock-value" x-text="seats" aria-live="polite">{{ $seatsRemaining }}</p>
            </div>
            <div
                class="min-w-0 flex-1"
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
                <p class="es-show-dock-kicker">{{ \App\Constants\PulseConstant::LABEL_COUNTDOWN }}</p>
                <p class="es-show-dock-value truncate" x-text="label()">{{ $countdownLabel }}</p>
            </div>
        </div>
        <div class="mt-2">
            @guest
                <a href="{{ route(\App\Constants\RouteConstant::LOGIN) }}" class="es-btn es-btn-primary w-full" wire:navigate>{{ __(\App\Constants\ShowEventConstant::LABEL_LOG_IN_TO_REGISTER) }}</a>
            @else
                @if ($status === \App\Enums\RegistrationStatus::Offered->value)
                    @include('livewire.registration.partials.claim-window', ['seconds' => $claimSeconds, 'dispatchClaim' => true])
                @elseif ($status === \App\Enums\RegistrationStatus::Registered->value)
                    <a href="#event-pass" class="es-btn es-btn-primary w-full">{{ \App\Constants\ShowEventConstant::LABEL_YOUR_TICKET }}</a>
                @elseif ($status === \App\Enums\RegistrationStatus::Waitlisted->value)
                    <p class="es-show-dock-note">{{ \App\Constants\ShowEventConstant::LABEL_ON_WAITLIST }}</p>
                @elseif ($isTeamEvent)
                    @if ($isTeamLeader && $teamReady)
                        <button type="button" class="es-btn es-btn-primary w-full" wire:click="registerTeam">
                            {{ \App\Constants\TeamConstant::LABEL_REGISTER_TEAM }}
                        </button>
                    @else
                        <a href="#event-registration" class="es-btn es-btn-primary w-full">{{ \App\Constants\TeamConstant::LABEL_BUILD_TEAM }}</a>
                    @endif
                @else
                    <button type="button" class="es-btn es-btn-primary w-full" wire:click="register" x-press>
                        {{ __(\App\Constants\ShowEventConstant::LABEL_REGISTER) }}
                    </button>
                @endif
            @endguest
        </div>
    </div>
    </template>
</div>
