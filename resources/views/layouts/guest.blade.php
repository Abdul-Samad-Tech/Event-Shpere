@php
    $routeName = request()->route()?->getName() ?? '';
    $panelCopy = match (true) {
        str_contains($routeName, 'register') => [
            'eyebrow' => __('Join campus'),
            'lead' => __('Your'),
            'accent' => __('Place Here'),
            'tail' => __('Awaits'),
            'body' => __('Register for events, earn certificates, and climb the campus leaderboard.'),
            'script' => __('The night is yours'),
        ],
        str_contains($routeName, 'password') => [
            'eyebrow' => 'Account recovery',
            'lead' => 'A Fresh',
            'accent' => 'Start',
            'tail' => 'Awaits',
            'body' => 'Reset your password and get back to the next campus gathering.',
            'script' => 'We saved your seat',
        ],
        str_contains($routeName, 'verification') => [
            'eyebrow' => 'Almost there',
            'lead' => 'One',
            'accent' => 'Last Step',
            'tail' => 'Left',
            'body' => 'Confirm your email to unlock registrations, certificates, and live check-in.',
            'script' => 'See you inside',
        ],
        default => [
            'eyebrow' => 'Welcome back',
            'lead' => 'Your',
            'accent' => 'Campus Night',
            'tail' => 'Awaits',
            'body' => 'Sign in to manage events, live seats, and certificates.',
            'script' => 'See you on campus',
        ],
    };
@endphp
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
        <meta name="viewport" content="width=device-width, initial-scale=1">
        <meta name="csrf-token" content="{{ csrf_token() }}">

        <title>{{ \App\Constants\AppConstant::APP_NAME }}</title>
        <x-ui.brand-head />

        <link rel="preconnect" href="https://fonts.googleapis.com">
        <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
        <link href="https://fonts.googleapis.com/css2?family=DM+Sans:ital,opsz,wght@0,9..40,400;0,9..40,500;0,9..40,600;0,9..40,700&family=Fraunces:ital,opsz,wght@0,9..144,500;0,9..144,600;0,9..144,700;1,9..144,600&display=swap" rel="stylesheet">
        @include('partials.locale-font')

        @vite(['resources/css/app.css', 'resources/js/app.js'])
        @livewireStyles
    </head>
    <body class="font-sans antialiased">
        <div class="es-auth-stage">
            <div class="es-auth-scene" style="background-image: url('{{ asset('images/auth/dusk.jpg') }}')">
                <div class="es-auth-scene-shade"></div>
                <a href="{{ route(\App\Constants\RouteConstant::HOME) }}" class="es-auth-scene-logo" aria-label="{{ \App\Constants\BrandConstant::LOGO_ALT }}" wire:navigate>
                    <x-ui.brand-logo :variant="\App\Constants\BrandConstant::VARIANT_AUTH" />
                </a>
                <div class="es-auth-scene-copy">
                    <p class="es-auth-eyebrow">{{ $panelCopy['eyebrow'] }}</p>
                    <h1 class="es-auth-display">{{ $panelCopy['lead'] }} <em>{{ $panelCopy['accent'] }}</em> {{ $panelCopy['tail'] }}</h1>
                    <p class="es-auth-scene-body">{{ $panelCopy['body'] }}</p>
                    <p class="es-auth-signoff">{{ $panelCopy['script'] }}</p>
                </div>
            </div>

            <div class="es-auth-sheet" aria-hidden="true"></div>

            <div class="es-auth-tools">
                <x-ui.locale-switcher tone="hero" />
                <livewire:shared.dark-mode-toggle />
            </div>

            <main class="es-auth-stage-main">
                @if (request()->routeIs(\App\Constants\RouteConstant::LOGIN))
                    {{ $slot }}
                @else
                    <div class="es-signin-card">
                        {{ $slot }}
                    </div>
                @endif
            </main>
        </div>

        @livewireScripts
    </body>
</html>
