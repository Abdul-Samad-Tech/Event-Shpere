@props([
    'tone' => 'light',
])

@php
    $buttonClass = $tone === 'hero'
        ? 'inline-flex h-9 w-9 items-center justify-center rounded-es-2 border border-white/20 bg-white/10 text-teal-50 transition hover:bg-white/15 focus:outline-none focus-visible:ring-2 focus-visible:ring-white/40'
        : 'es-nav-icon inline-flex h-9 w-9 items-center justify-center rounded-es border focus:outline-none focus-visible:ring-2 focus-visible:ring-coral-300';
@endphp

<div
    {{ $attributes->class(['relative']) }}
    x-data="{ open: false }"
    x-effect="if (open) $nextTick(() => $root.querySelector('[role=menuitem]')?.focus())"
    @keydown="esMenuKey($event)"
>
    <button
        type="button"
        class="{{ $buttonClass }}"
        @click="open = !open"
        :aria-expanded="open.toString()"
        aria-haspopup="menu"
        aria-label="{{ __(\App\Constants\UiConstant::LABEL_ACCOUNT) }}"
    >
        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M16 7a4 4 0 11-8 0 4 4 0 018 0zM12 14a7 7 0 00-7 7h14a7 7 0 00-7-7z" />
        </svg>
    </button>

    <div
        x-show="open"
        x-cloak
        x-transition
        @click.outside="open = false"
        class="es-glass-menu absolute end-0 z-50 mt-2 w-40 rounded-es p-1.5"
        role="menu"
    >
        <a
            href="{{ route(\App\Constants\RouteConstant::LOGIN) }}"
            class="es-menu-item"
            role="menuitem"
            wire:navigate
            @click="open = false"
        >
            {{ __('Sign in') }}
        </a>
        @if (Route::has(\App\Constants\RouteConstant::REGISTER))
            <a
                href="{{ route(\App\Constants\RouteConstant::REGISTER) }}"
                class="es-menu-item es-menu-accent"
                role="menuitem"
                wire:navigate
                @click="open = false"
            >
                {{ __('Sign up') }}
            </a>
        @endif
    </div>
</div>
