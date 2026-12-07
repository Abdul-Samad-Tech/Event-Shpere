{{--
    Decorative inline-SVG illustration for empty states. Theme-aware via
    currentColor — wrap usage in a container that sets text color.

    Variants: search, calendar, ticket.
--}}
@props(['variant' => 'calendar'])

<svg
    {{ $attributes->merge(['class' => 'es-empty-art']) }}
    viewBox="0 0 120 96"
    fill="none"
    aria-hidden="true"
    focusable="false"
>
    @if ($variant === 'search')
        <circle cx="52" cy="44" r="26" stroke="currentColor" stroke-width="5" opacity="0.9" />
        <path d="M70 62 L92 84" stroke="currentColor" stroke-width="7" stroke-linecap="round" opacity="0.9" />
        <circle cx="52" cy="44" r="10" fill="currentColor" opacity="0.15" />
        <path d="M40 30 q12 -10 24 0" stroke="currentColor" stroke-width="4" stroke-linecap="round" opacity="0.5" />
    @elseif ($variant === 'ticket')
        <rect x="18" y="26" width="84" height="44" rx="10" stroke="currentColor" stroke-width="5" opacity="0.9" />
        <path d="M52 26 v44" stroke="currentColor" stroke-width="4" stroke-dasharray="6 6" opacity="0.7" />
        <circle cx="35" cy="48" r="7" fill="currentColor" opacity="0.85" />
        <rect x="64" y="40" width="22" height="6" rx="3" fill="currentColor" opacity="0.5" />
        <rect x="64" y="52" width="14" height="6" rx="3" fill="currentColor" opacity="0.3" />
        <path d="M30 86 q30 8 60 0" stroke="currentColor" stroke-width="4" stroke-linecap="round" opacity="0.4" />
    @else
        <rect x="22" y="18" width="76" height="62" rx="10" stroke="currentColor" stroke-width="5" opacity="0.9" />
        <path d="M22 38 h76" stroke="currentColor" stroke-width="4" opacity="0.6" />
        <path d="M34 30 v-8 M86 30 v-8" stroke="currentColor" stroke-width="5" stroke-linecap="round" opacity="0.8" />
        <rect x="34" y="50" width="14" height="14" rx="4" fill="currentColor" opacity="0.85" />
        <rect x="53" y="50" width="14" height="14" rx="4" fill="currentColor" opacity="0.4" />
        <rect x="72" y="50" width="14" height="14" rx="4" fill="currentColor" opacity="0.25" />
        <rect x="34" y="70" width="52" height="6" rx="3" fill="currentColor" opacity="0.3" />
    @endif
</svg>
