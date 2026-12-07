@props([
    'left' => 0,
    'capacity' => 0,
    'size' => 44,
])

@php
    $left = max(0, (int) $left);
    $capacity = max(0, (int) $capacity);
    $pct = $capacity > 0 ? min(100, (int) round(($capacity - $left) / $capacity * 100)) : 0;
    $low = $capacity > 0 && $left <= max(1, (int) round($capacity * 0.15));
@endphp

<span
    {{ $attributes->class(['es-seats-ring']) }}
    role="img"
    aria-label="{{ $left }} {{ __(\App\Constants\HomeConstant::LABEL_SEATS_LEFT) }}"
    style="--es-ring-pct: {{ $pct }}%; {{ $low ? '--es-ring-tone: var(--es-coral);' : '' }}"
>
    <svg viewBox="0 0 36 36" width="{{ (int) $size }}" height="{{ (int) $size }}" aria-hidden="true">
        <circle class="es-seats-ring-track" cx="18" cy="18" r="15.915" fill="none" stroke-width="3.4" />
        <circle
            class="es-seats-ring-fill"
            cx="18" cy="18" r="15.915" fill="none" stroke-width="3.4"
            stroke-linecap="round"
            pathLength="100"
            stroke-dasharray="{{ $pct }} 100"
            transform="rotate(-90 18 18)"
        />
    </svg>
    <span class="es-seats-ring-num">{{ $left }}</span>
</span>
