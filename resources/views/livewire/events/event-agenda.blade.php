<div
    @if ($polling) wire:poll.{{ $pollSeconds }}s="refreshAgenda" @endif
    x-data="sessionAgenda(@js($eventChannel), {{ (int) $socketWaitMs }})"
>
    @if ($tracks->isNotEmpty())
        <div class="es-agenda-tracks" role="group" aria-label="{{ __(\App\Constants\SessionConstant::LABEL_TRACK) }}">
            <button
                type="button"
                class="es-chip {{ $track === '' ? 'es-chip-coral' : '' }}"
                wire:click="filterTrack('')"
                aria-pressed="{{ $track === '' ? 'true' : 'false' }}"
            >{{ __(\App\Constants\SessionConstant::LABEL_ALL_TRACKS) }}</button>
            @foreach ($tracks as $name)
                <button
                    type="button"
                    class="es-chip {{ $track === $name ? 'es-chip-coral' : '' }}"
                    wire:click="filterTrack(@js($name))"
                    aria-pressed="{{ $track === $name ? 'true' : 'false' }}"
                >{{ $name }}</button>
            @endforeach
        </div>
    @endif

    @if ($notice !== '')
        <p class="es-agenda-note" role="status">{{ $notice }}</p>
    @endif
    @if ($warning !== '')
        <p class="es-agenda-warn" role="status">{{ $warning }}</p>
    @endif

    @if ($sessions->isEmpty())
        <p class="es-agenda-empty">{{ __(\App\Constants\SessionConstant::LABEL_EMPTY) }}</p>
    @else
        <ol class="es-agenda">
            @foreach ($sessions as $session)
                @php
                    $remaining = $session->capacity === null ? null : max(0, (int) $session->capacity - (int) $session->pickers_count);
                    $onSchedule = in_array((int) $session->id, $picked, true);
                @endphp
                <li
                    class="es-agenda-item"
                    data-session-start="{{ $session->starts_at->toIso8601String() }}"
                    data-session-end="{{ $session->ends_at->toIso8601String() }}"
                    :class="{ 'is-now': role($el.dataset.sessionStart, $el.dataset.sessionEnd) === 'is-now', 'is-next': role($el.dataset.sessionStart, $el.dataset.sessionEnd) === 'is-next' }"
                >
                    <p class="es-agenda-time">
                        {{ \App\Support\DisplayTime::format($session->starts_at, 'g:i A') }}
                        –
                        {{ \App\Support\DisplayTime::format($session->ends_at, 'g:i A') }}
                    </p>
                    <p class="es-agenda-flags">
                        <span class="es-agenda-flag" x-cloak x-show="role($el.closest('[data-session-start]').dataset.sessionStart, $el.closest('[data-session-start]').dataset.sessionEnd) === 'is-now'">{{ __(\App\Constants\ShowEventConstant::LABEL_NOW) }}</span>
                        <span class="es-agenda-flag" x-cloak x-show="role($el.closest('[data-session-start]').dataset.sessionStart, $el.closest('[data-session-start]').dataset.sessionEnd) === 'is-next'">{{ __(\App\Constants\ShowEventConstant::LABEL_NEXT) }}</span>
                    </p>
                    <h3 class="es-agenda-title">{{ $session->title }}</h3>
                    @if (filled($session->speaker_name))
                        <p class="es-agenda-meta">{{ $session->speaker_name }}</p>
                    @endif
                    @if (filled($session->speaker_bio))
                        <p class="es-agenda-bio">{{ $session->speaker_bio }}</p>
                    @endif
                    <p class="es-agenda-meta">
                        @if (filled($session->track))
                            <span>{{ $session->track }}</span>
                        @endif
                        @if (filled($session->room))
                            <span>{{ $session->room }}</span>
                        @endif
                        @if ($remaining !== null)
                            <span>{{ $remaining === 0 ? __(\App\Constants\SessionConstant::LABEL_FULL) : $remaining.' '.__(\App\Constants\SessionConstant::LABEL_SEATS) }}</span>
                        @endif
                    </p>
                    <div class="es-agenda-actions">
                        @guest
                            <a href="{{ route(\App\Constants\RouteConstant::LOGIN) }}" class="es-btn es-btn-primary" wire:navigate>{{ __(\App\Constants\SessionConstant::LABEL_ADD) }}</a>
                        @else
                            @if ($onSchedule)
                                <button type="button" class="es-btn es-btn-outline" wire:click="remove({{ $session->id }})">{{ __(\App\Constants\SessionConstant::LABEL_REMOVE) }}</button>
                            @elseif ($remaining === 0)
                                <p class="es-agenda-full">{{ __(\App\Constants\SessionConstant::LABEL_FULL) }}</p>
                            @else
                                <button type="button" class="es-btn es-btn-primary" wire:click="add({{ $session->id }})">{{ __(\App\Constants\SessionConstant::LABEL_ADD) }}</button>
                                @if ($pendingId === (int) $session->id)
                                    <button type="button" class="es-btn es-btn-outline" wire:click="confirm({{ $session->id }})">{{ __(\App\Constants\SessionConstant::LABEL_ADD_ANYWAY) }}</button>
                                @endif
                            @endif
                        @endguest
                    </div>
                </li>
            @endforeach
        </ol>
    @endif

    @auth
        <p class="es-agenda-foot">
            <a href="{{ route(\App\Constants\RouteConstant::SCHEDULE) }}" wire:navigate>{{ __(\App\Constants\SessionConstant::LABEL_OPEN_SCHEDULE) }}</a>
        </p>
    @endauth
</div>
