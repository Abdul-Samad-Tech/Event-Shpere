@props([
    'tone' => 'nav',
])

@php
    $buttonClass = $tone === 'hero'
        ? 'inline-flex h-9 w-9 items-center justify-center rounded-xl border border-white/20 bg-white/10 text-teal-50 transition hover:bg-white/15 focus:outline-none focus-visible:ring-2 focus-visible:ring-white/40'
        : 'es-nav-icon es-theme-toggle inline-flex h-9 w-9 items-center justify-center rounded-es border focus:outline-none focus-visible:ring-2 focus-visible:ring-coral-400';
@endphp

<button
    type="button"
    role="switch"
    x-data="themeSwitch()"
    @click="toggle()"
    aria-checked="false"
    aria-label="{{ __(\App\Constants\UiConstant::LABEL_SWITCH_DARK) }}"
    :aria-checked="dark ? 'true' : 'false'"
    :aria-label="dark ? '{{ __(\App\Constants\UiConstant::LABEL_SWITCH_LIGHT) }}' : '{{ __(\App\Constants\UiConstant::LABEL_SWITCH_DARK) }}'"
    {{ $attributes->class([$buttonClass]) }}
>
    <svg class="h-5 w-5 dark:hidden" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 3v2.25M12 18.75V21M4.5 12H2.25M21.75 12H19.5M6.36 6.36L4.77 4.77M19.23 19.23l-1.59-1.59M6.36 17.64l-1.59 1.59M19.23 4.77l-1.59 1.59M15.75 12a3.75 3.75 0 11-7.5 0 3.75 3.75 0 017.5 0z" />
    </svg>
    <svg class="hidden h-5 w-5 dark:block" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M21 12.79A9 9 0 1111.21 3 7 7 0 0021 12.79z" />
    </svg>
</button>
