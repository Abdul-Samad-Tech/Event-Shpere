@php
    $home = request()->routeIs(\App\Constants\RouteConstant::HOME);
    $events = request()->routeIs(\App\Constants\RouteConstant::EVENTS_INDEX);
    $pass = request()->routeIs(\App\Constants\RouteConstant::DASHBOARD_PARTICIPANT)
        && request(\App\Constants\GestureConstant::QUERY_TAB) === \App\Constants\GestureConstant::TAB_PASS;
    $schedule = request()->routeIs(\App\Constants\RouteConstant::SCHEDULE);
    $profile = request()->routeIs(\App\Constants\RouteConstant::PROFILE);
    $tabIndex = match (true) {
        $home => 0,
        $events => 1,
        $schedule => 2,
        $pass => 3,
        $profile => 4,
        default => null,
    };
    $scheduleHref = auth()->check()
        ? route(\App\Constants\RouteConstant::SCHEDULE)
        : route(\App\Constants\RouteConstant::LOGIN);
    $passHref = auth()->check()
        ? route(\App\Constants\RouteConstant::DASHBOARD_PARTICIPANT, [\App\Constants\GestureConstant::QUERY_TAB => \App\Constants\GestureConstant::TAB_PASS]).'#'.\App\Constants\GestureConstant::ANCHOR_PASS
        : route(\App\Constants\RouteConstant::LOGIN);
    $profileHref = auth()->check()
        ? route(\App\Constants\RouteConstant::PROFILE)
        : route(\App\Constants\RouteConstant::LOGIN);
@endphp

<nav class="es-tab-bar lg:hidden" data-tour="tabs" aria-label="{{ __(\App\Constants\GestureConstant::LABEL_PRIMARY) }}" @if ($tabIndex !== null) style="--es-tab-index: {{ $tabIndex }}" @endif>
    <span class="es-tab-pill" @if ($tabIndex === null) hidden @endif aria-hidden="true"></span>
    <a href="{{ route(\App\Constants\RouteConstant::HOME) }}" class="es-tab {{ $home ? 'is-active' : '' }}" @if ($home) aria-current="page" @endif wire:navigate>
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M4 10.5L12 4l8 6.5V20a1 1 0 01-1 1h-5v-6H10v6H5a1 1 0 01-1-1v-9.5z"/></svg>
        <span>{{ __(\App\Constants\GestureConstant::LABEL_HOME) }}</span>
    </a>
    <a href="{{ route(\App\Constants\RouteConstant::EVENTS_INDEX) }}" class="es-tab {{ $events ? 'is-active' : '' }}" @if ($events) aria-current="page" @endif wire:navigate>
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M8 3v2m8-2v2M4 9h16M6 5h12a2 2 0 012 2v12a2 2 0 01-2 2H6a2 2 0 01-2-2V7a2 2 0 012-2z"/></svg>
        <span>{{ __(\App\Constants\UiConstant::LABEL_EVENTS) }}</span>
    </a>
    <a href="{{ $scheduleHref }}" class="es-tab {{ $schedule ? 'is-active' : '' }}" @if ($schedule) aria-current="page" @endif wire:navigate>
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M8 7h8M8 12h8M8 17h5"/><rect x="4" y="4" width="16" height="16" rx="2"/></svg>
        <span>{{ __(\App\Constants\GestureConstant::LABEL_SCHEDULE) }}</span>
    </a>
    <a href="{{ $passHref }}" class="es-tab {{ $pass ? 'is-active' : '' }}" @if ($pass) aria-current="page" @endif wire:navigate>
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M4 8.5A2.5 2.5 0 016.5 6h11A2.5 2.5 0 0120 8.5v7a2.5 2.5 0 01-2.5 2.5h-11A2.5 2.5 0 014 15.5v-7z"/><path stroke-linecap="round" stroke-width="1.8" d="M8 6v12"/></svg>
        <span>{{ __(\App\Constants\GestureConstant::LABEL_PASS) }}</span>
    </a>
    <a href="{{ $profileHref }}" class="es-tab {{ $profile ? 'is-active' : '' }}" @if ($profile) aria-current="page" @endif wire:navigate>
        <svg viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M12 12a4 4 0 100-8 4 4 0 000 8zM5 20a7 7 0 0114 0"/></svg>
        <span>{{ __(\App\Constants\UiConstant::LABEL_PROFILE) }}</span>
    </a>
</nav>
