<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" dir="{{ \App\Services\LocaleService::direction() }}">
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
        <title>{{ \App\Constants\AppConstant::APP_NAME }}</title>
        <meta name="description" content="{{ \App\Constants\AppConstant::META_DESCRIPTION }}">
        <x-ui.brand-head />
        <script>
            try {
                var theme = localStorage.getItem('eventsphere-theme');
                if (theme === 'dark' || (!theme && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
                    document.documentElement.classList.add('dark');
                }
            } catch (error) {}
        </script>
        <link
            rel="preload"
            as="image"
            href="{{ asset('images/brand/hero-night-720.webp') }}"
            imagesrcset="{{ asset('images/brand/hero-night-360.webp') }} 360w, {{ asset('images/brand/hero-night-720.webp') }} 720w"
            imagesizes="100vw"
            fetchpriority="high"
        >
        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link rel="preload" as="style" href="https://fonts.googleapis.com/css2?family=DM+Sans:opsz,wght@9..40,400;9..40,600;9..40,700&family=Fraunces:opsz,wght@9..144,560;9..144,650&display=swap" onload="this.onload=null;this.rel='stylesheet'">
        <noscript><link href="https://fonts.googleapis.com/css2?family=DM+Sans:opsz,wght@9..40,400;9..40,600;9..40,700&family=Fraunces:opsz,wght@9..144,560;9..144,650&display=swap" rel="stylesheet"></noscript>
        @include('partials.locale-font')
        @vite(['resources/css/app.css', 'resources/js/welcome.js'])
    </head>
    <body class="es-tab-pad bg-surface-base font-sans text-slate-800 antialiased dark:bg-navy-900 dark:text-teal-50">
        <a
            href="#home-main"
            class="sr-only focus:not-sr-only focus:absolute focus:start-4 focus:top-4 focus:z-50 focus:rounded-es focus:bg-white focus:px-3 focus:py-2 focus:text-navy-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-coral-400"
        >{{ __(\App\Constants\HomeConstant::LABEL_SKIP) }}</a>

        <header
            class="es-glass-chrome es-site-nav es-home-nav relative sticky top-0 z-40"
            x-data="{ open: false, scrolled: false }"
            x-init="scrolled = window.scrollY > 8"
            @scroll.window="scrolled = window.scrollY > 8"
            @keydown.escape="open = false"
            :class="scrolled && 'is-scrolled'"
        >
            <a href="{{ route(\App\Constants\RouteConstant::HOME) }}" class="flex min-w-0 shrink items-center" aria-label="{{ \App\Constants\BrandConstant::LOGO_ALT }}">
                <x-ui.brand-logo :variant="\App\Constants\BrandConstant::VARIANT_NAV" />
            </a>
            <div class="es-home-bar">
            <nav class="es-home-links" aria-label="{{ __(\App\Constants\UiConstant::LABEL_NAV_PRIMARY) }}">
                <a href="{{ route(\App\Constants\RouteConstant::EVENTS_INDEX) }}" class="es-nav-link rounded-es px-3 py-2 text-sm font-medium">{{ __(\App\Constants\UiConstant::LABEL_EVENTS) }}</a>
                <a href="#{{ \App\Constants\HomeConstant::ANCHOR_ABOUT }}" class="es-nav-link rounded-es px-3 py-2 text-sm font-medium">{{ __(\App\Constants\UiConstant::LABEL_ABOUT) }}</a>
                <a href="{{ route(\App\Constants\RouteConstant::LEADERBOARD) }}" class="es-nav-link rounded-es px-3 py-2 text-sm font-medium">{{ __(\App\Constants\UiConstant::LABEL_LEADERBOARD) }}</a>
                <a href="{{ route(\App\Constants\RouteConstant::CERTIFICATES_VERIFY) }}" class="es-nav-link rounded-es px-3 py-2 text-sm font-medium">{{ __(\App\Constants\UiConstant::LABEL_VERIFY_CERTIFICATE) }}</a>
                <a href="{{ route(\App\Constants\RouteConstant::CONTACT) }}" class="es-nav-link rounded-es px-3 py-2 text-sm font-medium">{{ __(\App\Constants\UiConstant::LABEL_CONTACT) }}</a>
            </nav>
            <div class="es-home-tools flex shrink-0 items-center gap-1.5 sm:gap-2">
                <x-ui.locale-switcher class="hidden sm:inline-flex" />
                <x-ui.theme-switch />
                @auth
                    <a
                        href="{{ route(\App\Constants\RouteConstant::DASHBOARD) }}"
                        class="es-nav-icon hidden items-center justify-center rounded-es border focus:outline-none focus-visible:ring-2 focus-visible:ring-coral-400 sm:inline-flex"
                        aria-label="{{ __(\App\Constants\UiConstant::LABEL_DASHBOARD) }}"
                    >
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M3.75 6A2.25 2.25 0 016 3.75h2.25A2.25 2.25 0 0110.5 6v2.25a2.25 2.25 0 01-2.25 2.25H6A2.25 2.25 0 013.75 8.25V6zM13.5 6A2.25 2.25 0 0115.75 3.75H18A2.25 2.25 0 0120.25 6v2.25A2.25 2.25 0 0118 10.5h-2.25a2.25 2.25 0 01-2.25-2.25V6zM3.75 15.75A2.25 2.25 0 016 13.5h2.25a2.25 2.25 0 012.25 2.25V18A2.25 2.25 0 018.25 20.25H6A2.25 2.25 0 013.75 18v-2.25zM13.5 15.75a2.25 2.25 0 012.25-2.25H18a2.25 2.25 0 012.25 2.25V18A2.25 2.25 0 0118 20.25h-2.25A2.25 2.25 0 0113.5 18v-2.25z" />
                        </svg>
                    </a>
                @else
                    <x-ui.guest-auth-menu />
                @endauth
                <button
                    type="button"
                    class="es-nav-icon inline-flex items-center justify-center rounded-es border focus:outline-none focus-visible:ring-2 focus-visible:ring-coral-400 lg:hidden"
                    @click="open = !open"
                    :aria-expanded="open.toString()"
                    aria-label="{{ __(\App\Constants\UiConstant::LABEL_OPEN_MENU) }}"
                >
                    <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 6h16M4 12h16M4 18h16"/></svg>
                </button>
            </div>
            </div>
            <div x-show="open" x-cloak class="es-home-menu">
                <div class="es-glass-menu flex flex-col gap-1 rounded-es p-2">
                    <div class="px-2 py-1 sm:hidden">
                        <x-ui.locale-switcher />
                    </div>
                    <a href="{{ route(\App\Constants\RouteConstant::EVENTS_INDEX) }}" class="es-menu-item rounded-es px-3 py-2.5 text-sm font-medium">{{ __(\App\Constants\UiConstant::LABEL_EVENTS) }}</a>
                    <a href="#{{ \App\Constants\HomeConstant::ANCHOR_ABOUT }}" class="es-menu-item rounded-es px-3 py-2.5 text-sm font-medium">{{ __(\App\Constants\UiConstant::LABEL_ABOUT) }}</a>
                    <a href="{{ route(\App\Constants\RouteConstant::LEADERBOARD) }}" class="es-menu-item rounded-es px-3 py-2.5 text-sm font-medium">{{ __(\App\Constants\UiConstant::LABEL_LEADERBOARD) }}</a>
                    <a href="{{ route(\App\Constants\RouteConstant::CERTIFICATES_VERIFY) }}" class="es-menu-item rounded-es px-3 py-2.5 text-sm font-medium">{{ __(\App\Constants\UiConstant::LABEL_VERIFY_CERTIFICATE) }}</a>
                    <a href="{{ route(\App\Constants\RouteConstant::CONTACT) }}" class="es-menu-item rounded-es px-3 py-2.5 text-sm font-medium">{{ __(\App\Constants\UiConstant::LABEL_CONTACT) }}</a>
                    @auth
                        <a href="{{ route(\App\Constants\RouteConstant::DASHBOARD) }}" class="es-menu-item inline-flex items-center gap-2.5 rounded-es px-3 py-2.5 text-sm font-medium">
                            <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M3.75 6A2.25 2.25 0 016 3.75h2.25A2.25 2.25 0 0110.5 6v2.25a2.25 2.25 0 01-2.25 2.25H6A2.25 2.25 0 013.75 8.25V6zM13.5 6A2.25 2.25 0 0115.75 3.75H18A2.25 2.25 0 0120.25 6v2.25A2.25 2.25 0 0118 10.5h-2.25a2.25 2.25 0 01-2.25-2.25V6zM3.75 15.75A2.25 2.25 0 016 13.5h2.25a2.25 2.25 0 012.25 2.25V18A2.25 2.25 0 018.25 20.25H6A2.25 2.25 0 013.75 18v-2.25zM13.5 15.75a2.25 2.25 0 012.25-2.25H18a2.25 2.25 0 012.25 2.25V18A2.25 2.25 0 0118 20.25h-2.25A2.25 2.25 0 0113.5 18v-2.25z" /></svg>
                            {{ __(\App\Constants\UiConstant::LABEL_DASHBOARD) }}
                        </a>
                    @endauth
                </div>
            </div>
        </header>

        <main id="home-main">
            <section class="es-home-hero">
                <div class="es-home-stage">
                    <div class="es-home-canvas">
                        <div class="es-home-scene" aria-hidden="true">
                            <img
                                src="{{ asset('images/brand/hero-night.jpg') }}"
                                srcset="{{ asset('images/brand/hero-night-360.webp') }} 360w, {{ asset('images/brand/hero-night-720.webp') }} 720w"
                                sizes="100vw"
                                alt=""
                                width="720"
                                height="405"
                                fetchpriority="high"
                                decoding="sync"
                            >
                        </div>
                        <canvas id="es-hero-scene" class="es-home-webgl" aria-hidden="true"></canvas>
                        <x-ui.meteors :count="8" />
                        <div class="es-home-layout">
                            <div class="es-home-copy">
                                <p class="es-home-kicker es-home-rise">{{ __(\App\Constants\HomeConstant::LABEL_HERO_KICKER) }}</p>
                                <h1 class="es-home-title es-home-rise">
                                    <span>{{ __(\App\Constants\HomeConstant::LABEL_HERO_LINE) }}</span>
                                    <span class="es-home-title-accent"><x-ui.shiny-text>{{ __(\App\Constants\HomeConstant::LABEL_HERO_ACCENT) }}</x-ui.shiny-text></span>
                                </h1>
                                <p class="es-home-lede es-home-rise">
                                    {{ __(\App\Constants\HomeConstant::LABEL_HERO_LEDE) }}
                                </p>
                                <div class="es-home-actions es-home-rise">
                                    <a href="{{ route(\App\Constants\RouteConstant::EVENTS_INDEX) }}" class="es-btn es-btn-primary focus:outline-none focus-visible:ring-2 focus-visible:ring-coral-400">
                                        {{ __(\App\Constants\HomeConstant::LABEL_HERO_EXPLORE) }} <span aria-hidden="true">→</span>
                                    </a>
                                    <a href="#home-calendar-title" class="es-btn es-btn-outline focus:outline-none focus-visible:ring-2 focus-visible:ring-coral-400">
                                        <span class="es-home-play" aria-hidden="true">
                                            <svg viewBox="0 0 24 24"><path d="M9.5 8.2v7.6L16.5 12 9.5 8.2Z" fill="currentColor"/></svg>
                                        </span>
                                        {{ __(\App\Constants\HomeConstant::LABEL_WATCH_DEMO) }}
                                    </a>
                                </div>
                                <ul class="es-home-points es-home-rise">
                                    <li>
                                        <svg viewBox="0 0 24 24" aria-hidden="true"><rect x="4" y="5" width="16" height="15" rx="2" fill="none" stroke="currentColor" stroke-width="1.7"/><path d="M8 3.5v3M16 3.5v3M4 9h16" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg>
                                        {{ __(\App\Constants\HomeConstant::LABEL_POINT_EVENTS) }}
                                    </li>
                                    <li>
                                        <svg viewBox="0 0 24 24" aria-hidden="true"><circle cx="9" cy="9" r="2.4" fill="none" stroke="currentColor" stroke-width="1.7"/><circle cx="16" cy="10" r="2" fill="none" stroke="currentColor" stroke-width="1.7"/><path d="M4.2 18c.7-2.3 2.4-3.5 4.8-3.5s4.1 1.2 4.8 3.5M14.2 14.8c1.4-.3 2.8.4 3.6 2" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg>
                                        {{ __(\App\Constants\HomeConstant::LABEL_POINT_COMMUNITY) }}
                                    </li>
                                    <li>
                                        <svg viewBox="0 0 24 24" aria-hidden="true"><path d="M8 4h8v3a4 4 0 0 1-8 0V4Z" fill="none" stroke="currentColor" stroke-width="1.7"/><path d="M8 6H6.2A2.8 2.8 0 0 0 9 10.2M16 6h1.8A2.8 2.8 0 0 1 15 10.2M12 14.2V17M9.2 20h5.6" fill="none" stroke="currentColor" stroke-width="1.7" stroke-linecap="round"/></svg>
                                        {{ __(\App\Constants\HomeConstant::LABEL_POINT_MORE) }}
                                    </li>
                                </ul>
                            </div>
                        </div>
                    </div>
                </div>
            </section>

            @include('welcome.landing')

        </main>

        <x-ui.bottom-tabs />

        <footer class="es-home-footer">
            <div class="es-home-footer-row">
                <div>
                    <a href="{{ route(\App\Constants\RouteConstant::HOME) }}" class="inline-flex" aria-label="{{ \App\Constants\BrandConstant::LOGO_ALT }}">
                        <x-ui.brand-logo :variant="\App\Constants\BrandConstant::VARIANT_FOOTER" />
                    </a>
                    <p class="mt-2 text-sm text-slate-700 dark:text-slate-300">&copy; {{ now()->year }} {{ __(\App\Constants\AppConstant::FOOTER_TAGLINE) }}</p>
                </div>
                <nav class="es-home-footer-nav" aria-label="{{ __(\App\Constants\UiConstant::LABEL_NAV_FOOTER) }}">
                    <a href="{{ route(\App\Constants\RouteConstant::EVENTS_INDEX) }}">{{ __(\App\Constants\UiConstant::LABEL_EVENTS) }}</a>
                    <a href="#{{ \App\Constants\HomeConstant::ANCHOR_ABOUT }}">{{ __(\App\Constants\UiConstant::LABEL_ABOUT) }}</a>
                    <a href="{{ route(\App\Constants\RouteConstant::LEADERBOARD) }}">{{ __(\App\Constants\UiConstant::LABEL_LEADERBOARD) }}</a>
                    <a href="{{ route(\App\Constants\RouteConstant::CERTIFICATES_VERIFY) }}">{{ __(\App\Constants\UiConstant::LABEL_VERIFY_CERTIFICATE) }}</a>
                    <a href="{{ route(\App\Constants\RouteConstant::CONTACT) }}">{{ __(\App\Constants\UiConstant::LABEL_CONTACT) }}</a>
                </nav>
            </div>
        </footer>
    </body>
</html>
