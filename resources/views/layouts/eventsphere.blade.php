<!DOCTYPE html>
<html
    lang="{{ str_replace('_', '-', app()->getLocale()) }}"
    dir="{{ \App\Services\LocaleService::direction() }}"
    x-data
    x-init="
        if (localStorage.getItem('eventsphere-theme') === 'dark' ||
            (!localStorage.getItem('eventsphere-theme') && window.matchMedia('(prefers-color-scheme: dark)').matches)) {
            document.documentElement.classList.add('dark');
        }
    "
>
    <head>
        <meta charset="utf-8">
        <meta name="viewport" content="width=device-width, initial-scale=1, viewport-fit=cover">
        <meta name="csrf-token" content="{{ csrf_token() }}">
        <meta name="theme-color" content="{{ \App\Constants\PwaConstant::THEME_COLOR }}">
        <link rel="manifest" href="{{ \App\Constants\PwaConstant::MANIFEST_PATH }}">

        @php
            $yieldedTitle = trim($__env->yieldContent('title'));
            $documentTitle = filled($title ?? null)
                ? $title
                : ($yieldedTitle !== '' ? $yieldedTitle : \App\Constants\AppConstant::APP_NAME);
        @endphp
        <title>{{ $documentTitle }}</title>
        <meta name="description" content="{{ $shareMeta?->description ?? \App\Constants\AppConstant::META_DESCRIPTION }}">
        @isset($shareMeta)
            @include('partials.share-meta', ['shareMeta' => $shareMeta])
        @endisset
        <x-ui.brand-head />

        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=DM+Sans:ital,opsz,wght@0,9..40,400;0,9..40,500;0,9..40,600;0,9..40,700;1,9..40,400&family=Fraunces:opsz,wght@9..144,500;9..144,600;9..144,700&display=swap" rel="stylesheet">
        @include('partials.locale-font')

        @vite(['resources/css/app.css', 'resources/js/app.js'])
        @livewireStyles
    </head>
    <body class="font-sans antialiased bg-slate-50 text-slate-900 dark:bg-slate-950 dark:text-slate-100 transition-colors duration-300">
        <div id="es-ajax-progress" class="es-ajax-progress" aria-hidden="true"></div>
        <a href="#main" class="sr-only focus:not-sr-only focus:absolute focus:start-4 focus:top-4 focus:z-50 focus:rounded-lg focus:bg-white focus:px-3 focus:py-2 focus:text-navy-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-coral-400">{{ __(\App\Constants\UiConstant::LABEL_SKIP_CONTENT) }}</a>
        <div class="pointer-events-none fixed inset-0 -z-10 bg-[radial-gradient(ellipse_at_top,rgba(11,61,74,0.07),transparent_55%),radial-gradient(ellipse_at_bottom_right,rgba(232,93,76,0.05),transparent_45%)] dark:bg-[radial-gradient(ellipse_at_top,rgba(45,160,160,0.08),transparent_55%),radial-gradient(ellipse_at_bottom_right,rgba(232,93,76,0.06),transparent_45%)]"></div>

        <div @class([
            'min-h-screen flex flex-col',
            'es-tab-pad' => ! request()->routeIs(\App\Constants\RouteConstant::EVENTS_SHOW),
        ])>
            @if (config('app.demo_mode'))
                <div class="es-demo-ribbon" role="note">{{ __('Demo mode — you are looking at sample data.') }}</div>
            @endif
            <nav
                class="es-glass-chrome es-site-nav sticky {{ config('app.demo_mode') ? 'top-7' : 'top-0' }} z-40"
                x-data="{ scrolled: false, mobileOpen: false }"
                @scroll.window="scrolled = window.scrollY > 8"
                :class="scrolled && 'is-scrolled'"
            >
                <div class="es-site-row mx-auto flex max-w-7xl items-center justify-between gap-2 px-3 py-2 sm:gap-4 sm:px-6 lg:px-8">
                    <a
                        href="{{ route(\App\Constants\RouteConstant::HOME) }}"
                        class="flex min-w-0 shrink items-center"
                        aria-label="{{ \App\Constants\BrandConstant::LOGO_ALT }}"
                        wire:navigate
                    >
                        <x-ui.brand-logo :variant="\App\Constants\BrandConstant::VARIANT_NAV" />
                    </a>

                    <div class="hidden min-w-0 items-center gap-0.5 lg:flex">
                        <a
                            href="{{ route(\App\Constants\RouteConstant::EVENTS_INDEX) }}"
                            @class([
                                'es-nav-link relative rounded-xl px-3 py-2 text-sm font-medium transition duration-200',
                                'is-active' => request()->routeIs('events.*'),
                            ])
                            wire:navigate.hover
                        >
                            {{ __(\App\Constants\UiConstant::LABEL_EVENTS) }}
                        </a>
                        <a
                            href="{{ route(\App\Constants\RouteConstant::HOME) }}#{{ \App\Constants\HomeConstant::ANCHOR_ABOUT }}"
                            class="es-nav-link relative rounded-xl px-3 py-2 text-sm font-medium transition duration-200"
                        >
                            {{ __(\App\Constants\UiConstant::LABEL_ABOUT) }}
                        </a>
                        <a
                            href="{{ route(\App\Constants\RouteConstant::LEADERBOARD) }}"
                            @class([
                                'es-nav-link relative rounded-xl px-3 py-2 text-sm font-medium transition duration-200',
                                'is-active' => request()->routeIs(\App\Constants\RouteConstant::LEADERBOARD),
                            ])
                            wire:navigate.hover
                        >
                            {{ __(\App\Constants\UiConstant::LABEL_LEADERBOARD) }}
                        </a>
                        <a
                            href="{{ route(\App\Constants\RouteConstant::CERTIFICATES_VERIFY) }}"
                            @class([
                                'es-nav-link relative rounded-xl px-3 py-2 text-sm font-medium transition duration-200',
                                'is-active' => request()->routeIs('certificates.*') || request()->routeIs('verify'),
                            ])
                            wire:navigate.hover
                        >
                            {{ __(\App\Constants\UiConstant::LABEL_VERIFY_CERTIFICATE) }}
                        </a>
                        <a
                            href="{{ route(\App\Constants\RouteConstant::CONTACT) }}"
                            @class([
                                'es-nav-link relative rounded-xl px-3 py-2 text-sm font-medium transition duration-200',
                                'is-active' => request()->routeIs(\App\Constants\RouteConstant::CONTACT),
                            ])
                            wire:navigate.hover
                        >
                            {{ __(\App\Constants\UiConstant::LABEL_CONTACT) }}
                        </a>
                    </div>

                    <div class="flex shrink-0 items-center gap-1.5 sm:gap-2">
                        @auth
                            <livewire:notifications.notification-center />
                        @endauth
                        <x-ui.locale-switcher class="hidden sm:inline-flex" />
                        <button
                            type="button"
                            class="es-nav-icon hidden items-center justify-center rounded-es border focus:outline-none focus-visible:ring-2 focus-visible:ring-coral-400 sm:inline-flex"
                            @click="$dispatch('command-palette-open')"
                            aria-keyshortcuts="Control+K Meta+K"
                            aria-label="{{ __(\App\Constants\CommandPaletteConstant::LABEL_OPEN) }}"
                        >
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M21 21l-4.35-4.35M11 18a7 7 0 100-14 7 7 0 000 14z" />
                            </svg>
                        </button>
                        <livewire:shared.dark-mode-toggle />

                        @auth
                            <a
                                href="{{ route(\App\Constants\RouteConstant::DASHBOARD) }}"
                                class="es-nav-icon hidden items-center justify-center rounded-es border focus:outline-none focus-visible:ring-2 focus-visible:ring-coral-400 sm:inline-flex {{ request()->routeIs(\App\Constants\RouteConstant::DASHBOARD) || request()->routeIs(\App\Constants\RouteConstant::DASHBOARD_ORGANIZER) || request()->routeIs(\App\Constants\RouteConstant::DASHBOARD_PARTICIPANT) ? 'is-active' : '' }}"
                                aria-label="{{ __(\App\Constants\UiConstant::LABEL_DASHBOARD) }}"
                                wire:navigate.hover
                            >
                                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M3.75 6A2.25 2.25 0 016 3.75h2.25A2.25 2.25 0 0110.5 6v2.25a2.25 2.25 0 01-2.25 2.25H6A2.25 2.25 0 013.75 8.25V6zM13.5 6A2.25 2.25 0 0115.75 3.75H18A2.25 2.25 0 0120.25 6v2.25A2.25 2.25 0 0118 10.5h-2.25a2.25 2.25 0 01-2.25-2.25V6zM3.75 15.75A2.25 2.25 0 016 13.5h2.25a2.25 2.25 0 012.25 2.25V18A2.25 2.25 0 018.25 20.25H6A2.25 2.25 0 013.75 18v-2.25zM13.5 15.75a2.25 2.25 0 012.25-2.25H18a2.25 2.25 0 012.25 2.25V18A2.25 2.25 0 0118 20.25h-2.25A2.25 2.25 0 0113.5 18v-2.25z" />
                                </svg>
                            </a>
                            <div
                                class="relative hidden sm:block"
                                x-data="{ open: false }"
                                x-effect="if (open) $nextTick(() => $root.querySelector('[role=menuitem]')?.focus())"
                                @keydown="esMenuKey($event)"
                            >
                                <button
                                    type="button"
                                    class="es-nav-icon es-user-chip inline-flex items-center justify-center rounded-es border focus:outline-none focus-visible:ring-2 focus-visible:ring-coral-400"
                                    @click="open = !open"
                                    :aria-expanded="open.toString()"
                                    aria-haspopup="menu"
                                    aria-label="{{ __(\App\Constants\UiConstant::LABEL_ACCOUNT) }}"
                                >
                                    <span class="es-avatar" aria-hidden="true">{{ strtoupper(substr(auth()->user()->name, 0, 1)) }}</span>
                                </button>
                                <div
                                    x-show="open"
                                    x-cloak
                                    x-transition
                                    @click.outside="open = false"
                                    class="es-glass-menu absolute end-0 z-50 mt-2 w-48 rounded-xl p-1"
                                    role="menu"
                                >
                                    <a
                                        href="{{ route(\App\Constants\RouteConstant::PROFILE) }}"
                                        class="es-menu-item"
                                        role="menuitem"
                                        wire:navigate
                                    >
                                        {{ __(\App\Constants\UiConstant::LABEL_PROFILE) }}
                                    </a>
                                    <livewire:shared.logout-button
                                        :variant="\App\Enums\LogoutButtonVariant::Compact->value"
                                        :key="'logout-nav'"
                                    />
                                </div>
                            </div>
                        @else
                            <x-ui.guest-auth-menu />
                        @endauth

                        <button
                            type="button"
                            class="es-nav-toggle inline-flex items-center justify-center rounded-xl p-2 focus:outline-none focus-visible:ring-2 focus-visible:ring-coral-400 lg:hidden"
                            @click="mobileOpen = !mobileOpen"
                            :aria-expanded="mobileOpen.toString()"
                            aria-controls="mobile-nav"
                            aria-label="{{ __(\App\Constants\UiConstant::LABEL_OPEN_MENU) }}"
                        >
                            <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 6h16M4 12h16M4 18h16"/></svg>
                        </button>
                    </div>
                </div>

                <div
                    id="mobile-nav"
                    x-show="mobileOpen"
                    x-cloak
                    @keydown.escape.window="mobileOpen = false"
                    x-transition:enter="transition ease-out duration-200"
                    x-transition:enter-start="opacity-0 -translate-y-1"
                    x-transition:enter-end="opacity-100 translate-y-0"
                    x-transition:leave="transition ease-in duration-150"
                    x-transition:leave-start="opacity-100 translate-y-0"
                    x-transition:leave-end="opacity-0 -translate-y-1"
                    class="border-t border-teal-900/10 px-4 py-3 lg:hidden dark:border-teal-200/10"
                >
                    <div class="flex flex-col gap-1">
                        <x-ui.locale-switcher class="px-3 py-2" />
                        <button type="button" class="es-nav-link relative rounded-xl px-3 py-2.5 text-start text-sm font-medium hover:bg-teal-50 focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-coral-500 dark:hover:bg-slate-900" @click="$dispatch('command-palette-open')">{{ __(\App\Constants\CommandPaletteConstant::LABEL_OPEN) }}</button>
                        <a href="{{ route(\App\Constants\RouteConstant::EVENTS_INDEX) }}" class="es-nav-link relative rounded-xl px-3 py-2.5 text-sm font-medium hover:bg-teal-50 dark:hover:bg-slate-900" wire:navigate>{{ __(\App\Constants\UiConstant::LABEL_EVENTS) }}</a>
                        <a href="{{ route(\App\Constants\RouteConstant::HOME) }}#{{ \App\Constants\HomeConstant::ANCHOR_ABOUT }}" class="es-nav-link relative rounded-xl px-3 py-2.5 text-sm font-medium hover:bg-teal-50 dark:hover:bg-slate-900">{{ __(\App\Constants\UiConstant::LABEL_ABOUT) }}</a>
                        <a href="{{ route(\App\Constants\RouteConstant::LEADERBOARD) }}" class="es-nav-link relative rounded-xl px-3 py-2.5 text-sm font-medium hover:bg-teal-50 dark:hover:bg-slate-900" wire:navigate>{{ __(\App\Constants\UiConstant::LABEL_LEADERBOARD) }}</a>
                        @auth
                            <div class="px-3 py-2">
                                <livewire:notifications.notification-center />
                            </div>
                            <a href="{{ route(\App\Constants\RouteConstant::DASHBOARD) }}" class="es-nav-link relative inline-flex items-center gap-2.5 rounded-xl px-3 py-2.5 text-sm font-medium hover:bg-teal-50 dark:hover:bg-slate-900" wire:navigate>
                                <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M3.75 6A2.25 2.25 0 016 3.75h2.25A2.25 2.25 0 0110.5 6v2.25a2.25 2.25 0 01-2.25 2.25H6A2.25 2.25 0 013.75 8.25V6zM13.5 6A2.25 2.25 0 0115.75 3.75H18A2.25 2.25 0 0120.25 6v2.25A2.25 2.25 0 0118 10.5h-2.25a2.25 2.25 0 01-2.25-2.25V6zM3.75 15.75A2.25 2.25 0 016 13.5h2.25a2.25 2.25 0 012.25 2.25V18A2.25 2.25 0 018.25 20.25H6A2.25 2.25 0 013.75 18v-2.25zM13.5 15.75a2.25 2.25 0 012.25-2.25H18a2.25 2.25 0 012.25 2.25V18A2.25 2.25 0 0118 20.25h-2.25A2.25 2.25 0 0113.5 18v-2.25z" /></svg>
                                {{ __(\App\Constants\UiConstant::LABEL_DASHBOARD) }}
                            </a>
                            <a href="{{ route(\App\Constants\RouteConstant::PROFILE) }}" class="es-nav-link relative inline-flex items-center gap-2.5 rounded-xl px-3 py-2.5 text-sm font-medium hover:bg-teal-50 dark:hover:bg-slate-900" wire:navigate>
                                <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" /></svg>
                                {{ __(\App\Constants\UiConstant::LABEL_PROFILE) }}
                            </a>
                            <livewire:shared.logout-button
                                :variant="\App\Enums\LogoutButtonVariant::Compact->value"
                                :key="'logout-mobile'"
                            />
                        @endauth
                        <a href="{{ route(\App\Constants\RouteConstant::CERTIFICATES_VERIFY) }}" class="es-nav-link relative rounded-xl px-3 py-2.5 text-sm font-medium hover:bg-teal-50 dark:hover:bg-slate-900" wire:navigate>{{ __(\App\Constants\UiConstant::LABEL_VERIFY_CERTIFICATE) }}</a>
                        <a href="{{ route(\App\Constants\RouteConstant::CONTACT) }}" class="es-nav-link relative rounded-xl px-3 py-2.5 text-sm font-medium hover:bg-teal-50 dark:hover:bg-slate-900" wire:navigate>{{ __(\App\Constants\UiConstant::LABEL_CONTACT) }}</a>
                    </div>
                </div>
            </nav>

            @include('partials.pwa-install')

            @isset($header)
                <header class="es-glass-chrome border-b">
                    <div class="mx-auto max-w-7xl px-4 py-6 sm:px-6 lg:px-8 es-page-enter">
                        {{ $header }}
                    </div>
                </header>
            @endisset

            <main id="main" class="min-w-0 flex-1 es-page-enter">
                @isset($slot)
                    {{ $slot }}
                @else
                    @yield('content')
                @endisset
            </main>

            <div
                id="{{ \App\Constants\SkeletonConstant::NAV_SKELETON_ID }}"
                class="es-nav-skeleton"
                aria-hidden="true"
                aria-busy="false"
            >
                @include('livewire.placeholders.page')
            </div>

            @unless (request()->routeIs(\App\Constants\RouteConstant::EVENTS_SHOW))
                <x-ui.bottom-tabs />
            @endunless

            <footer class="border-t border-teal-900/10 bg-gradient-to-b from-transparent via-teal-50/40 to-teal-50/80 py-12 dark:border-teal-200/10 dark:via-teal-950/20 dark:to-teal-950/40">
                <div class="mx-auto flex max-w-7xl flex-col items-center gap-8 px-4 text-center sm:px-6 lg:flex-row lg:justify-between lg:px-8 lg:text-start">
                    <div class="text-center lg:text-start">
                        <a href="{{ route(\App\Constants\RouteConstant::HOME) }}" class="inline-flex items-center justify-center lg:justify-start" aria-label="{{ \App\Constants\BrandConstant::LOGO_ALT }}" wire:navigate>
                            <x-ui.brand-logo :variant="\App\Constants\BrandConstant::VARIANT_FOOTER" />
                        </a>
                        <p class="mt-2 text-sm text-slate-700 dark:text-slate-300">&copy; {{ \Carbon\Carbon::now('UTC')->year }} {{ __(\App\Constants\AppConstant::FOOTER_TAGLINE) }}</p>
                    </div>
                    <div class="flex flex-wrap items-center justify-center gap-x-6 gap-y-2 text-sm">
                        <a href="{{ route(\App\Constants\RouteConstant::EVENTS_INDEX) }}" class="font-medium text-slate-800 transition hover:text-coral-600 dark:text-slate-200 dark:hover:text-coral-400" wire:navigate>
                            {{ __(\App\Constants\UiConstant::LABEL_EVENTS) }}
                        </a>
                        <a href="{{ route(\App\Constants\RouteConstant::HOME) }}#{{ \App\Constants\HomeConstant::ANCHOR_ABOUT }}" class="font-medium text-slate-800 transition hover:text-coral-600 dark:text-slate-200 dark:hover:text-coral-400">
                            {{ __(\App\Constants\UiConstant::LABEL_ABOUT) }}
                        </a>
                        <a href="{{ route(\App\Constants\RouteConstant::LEADERBOARD) }}" class="font-medium text-slate-800 transition hover:text-coral-600 dark:text-slate-200 dark:hover:text-coral-400" wire:navigate>
                            {{ __(\App\Constants\UiConstant::LABEL_LEADERBOARD) }}
                        </a>
                        <a href="{{ route(\App\Constants\RouteConstant::CERTIFICATES_VERIFY) }}" class="font-medium text-slate-800 transition hover:text-coral-600 dark:text-slate-200 dark:hover:text-coral-400" wire:navigate>
                            {{ __(\App\Constants\UiConstant::LABEL_VERIFY_CERTIFICATE) }}
                        </a>
                        <a href="{{ route(\App\Constants\RouteConstant::CONTACT) }}" class="font-medium text-slate-800 transition hover:text-coral-600 dark:text-slate-200 dark:hover:text-coral-400" wire:navigate>
                            {{ __(\App\Constants\UiConstant::LABEL_CONTACT) }}
                        </a>
                    </div>
                </div>
            </footer>
        </div>

        <livewire:command-palette />

        @php
            $tourRole = session('product_tour');
            $tourRoute = request()->routeIs(
                \App\Constants\RouteConstant::DASHBOARD,
                \App\Constants\RouteConstant::DASHBOARD_ORGANIZER,
                \App\Constants\RouteConstant::DASHBOARD_PARTICIPANT,
            );
            $showTour = $tourRoute
                && is_string($tourRole)
                && in_array($tourRole, \App\Constants\RoleConstant::ALL, true);
            if ($showTour) {
                session()->forget('product_tour');
            }
        @endphp
        @if ($showTour)
            <x-ui.product-tour :role="$tourRole" :steps="\App\Constants\ProductTourConstant::steps($tourRole)" />
        @endif

        @auth
            <div
                x-data="announcementToasts(@js(\App\Constants\BroadcastConstant::userChannel((int) auth()->id())))"
                data-toast-title="{{ __(\App\Constants\AnnouncementConstant::LABEL_TOAST) }}"
            ></div>
        @endauth

        @livewireScripts
        @stack('scripts')
        <script>
            (function () {
                try {
                    var name = @json(config('time.cookie'));
                    var zone = Intl.DateTimeFormat().resolvedOptions().timeZone;
                    if (!name || !zone) {
                        return;
                    }
                    var current = document.cookie.split('; ').find(function (row) {
                        return row.indexOf(name + '=') === 0;
                    });
                    var stored = current ? decodeURIComponent(current.slice(name.length + 1)) : '';
                    if (stored === zone) {
                        return;
                    }
                    document.cookie = name + '=' + encodeURIComponent(zone) + '; path=/; max-age=31536000; samesite=lax';
                } catch (error) {}
            })();
        </script>
    </body>
</html>
