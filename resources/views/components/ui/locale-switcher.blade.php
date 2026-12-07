@props([
    'tone' => 'light',
])

@php
    $current = app()->getLocale();
    $currentLabel = $current === \App\Constants\LocaleConstant::UR
        ? \App\Constants\LocaleConstant::LABEL_URDU
        : \App\Constants\LocaleConstant::LABEL_ENGLISH;
    $triggerClass = $tone === 'hero'
        ? 'inline-flex h-9 w-9 items-center justify-center rounded-es-2 border border-white/20 bg-white/10 text-teal-50 transition hover:bg-white/15 focus:outline-none focus-visible:ring-2 focus-visible:ring-white/40'
        : 'es-nav-icon inline-flex h-9 w-9 items-center justify-center rounded-es border focus:outline-none focus-visible:ring-2 focus-visible:ring-coral-400';
@endphp

<div
    {{ $attributes->class(['es-locale relative', 'es-locale-hero' => $tone === 'hero']) }}
    x-data="{ open: false }"
    x-effect="if (open) $nextTick(() => $root.querySelector('[role=menuitem]')?.focus())"
    @keydown="esMenuKey($event)"
>
    <button
        type="button"
        class="{{ $triggerClass }}"
        @click="open = !open"
        :aria-expanded="open.toString()"
        aria-haspopup="menu"
        aria-label="{{ __(\App\Constants\LocaleConstant::LABEL_LANGUAGE) }}: {{ $currentLabel }}"
    >
        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 21a9 9 0 100-18 9 9 0 000 18z" />
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M3.6 9h16.8M3.6 15h16.8M12 3a14.5 14.5 0 010 18M12 3a14.5 14.5 0 000 18" />
        </svg>
    </button>

    <div
        x-show="open"
        x-cloak
        x-transition
        @click.outside="open = false"
        class="es-glass-menu absolute end-0 z-50 mt-2 min-w-[9.5rem] rounded-es p-1.5"
        role="menu"
        aria-label="{{ __(\App\Constants\LocaleConstant::LABEL_LANGUAGE) }}"
    >
        @foreach (\App\Constants\LocaleConstant::LOCALES as $code)
            <form method="POST" action="{{ route(\App\Constants\RouteConstant::LOCALE_UPDATE) }}" role="none">
                @csrf
                <input type="hidden" name="locale" value="{{ $code }}">
                <button
                    type="submit"
                    class="es-menu-item flex w-full items-center justify-between gap-3 {{ app()->getLocale() === $code ? 'is-active' : '' }}"
                    role="menuitem"
                    @if (app()->getLocale() === $code) aria-current="true" @endif
                    lang="{{ $code }}"
                    @click="open = false"
                >
                    <span>{{ $code === \App\Constants\LocaleConstant::UR ? \App\Constants\LocaleConstant::LABEL_URDU : \App\Constants\LocaleConstant::LABEL_ENGLISH }}</span>
                    <span class="text-xs font-semibold uppercase tracking-wide opacity-70">{{ strtoupper($code) }}</span>
                </button>
            </form>
        @endforeach
    </div>
</div>
