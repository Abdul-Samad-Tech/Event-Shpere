<nav class="es-home-links" aria-label="{{ __(\App\Constants\UiConstant::LABEL_NAV_PRIMARY) }}">
    @auth
        <a
            href="{{ route(\App\Constants\RouteConstant::DASHBOARD) }}"
            class="es-nav-icon inline-flex items-center justify-center rounded-es border focus:outline-none focus-visible:ring-2 focus-visible:ring-coral-400"
            aria-label="{{ __(\App\Constants\UiConstant::LABEL_DASHBOARD) }}"
            wire:navigate
        >
            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M3.75 6A2.25 2.25 0 016 3.75h2.25A2.25 2.25 0 0110.5 6v2.25a2.25 2.25 0 01-2.25 2.25H6A2.25 2.25 0 013.75 8.25V6zM13.5 6A2.25 2.25 0 0115.75 3.75H18A2.25 2.25 0 0120.25 6v2.25A2.25 2.25 0 0118 10.5h-2.25a2.25 2.25 0 01-2.25-2.25V6zM3.75 15.75A2.25 2.25 0 016 13.5h2.25a2.25 2.25 0 012.25 2.25V18A2.25 2.25 0 018.25 20.25H6A2.25 2.25 0 013.75 18v-2.25zM13.5 15.75a2.25 2.25 0 012.25-2.25H18a2.25 2.25 0 012.25 2.25V18A2.25 2.25 0 0118 20.25h-2.25A2.25 2.25 0 0113.5 18v-2.25z" />
            </svg>
        </a>
    @else
        <a
            href="{{ route(\App\Constants\RouteConstant::LOGIN) }}"
            class="es-nav-icon inline-flex items-center justify-center rounded-es border focus:outline-none focus-visible:ring-2 focus-visible:ring-coral-400"
            aria-label="{{ __(\App\Constants\HomeConstant::LABEL_SIGN_IN) }}"
        >
            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M15.75 9V5.25A2.25 2.25 0 0013.5 3h-6A2.25 2.25 0 005.25 5.25v13.5A2.25 2.25 0 007.5 21h6a2.25 2.25 0 002.25-2.25V15M12 9l3 3m0 0l-3 3m3-3H3.75" />
            </svg>
        </a>

        @if (Route::has(\App\Constants\RouteConstant::REGISTER))
            <a
                href="{{ route(\App\Constants\RouteConstant::REGISTER) }}"
                class="es-nav-icon inline-flex items-center justify-center rounded-es border focus:outline-none focus-visible:ring-2 focus-visible:ring-coral-400"
                aria-label="{{ __(\App\Constants\CommandPaletteConstant::LABEL_REGISTER) }}"
            >
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7zM19 8v6m3-3h-6" />
                </svg>
            </a>
        @endif
    @endauth
</nav>
