{{--
    Usage: <x-ui.progress-ring :percent="65" /> — decorative ring; pass
    label for an accessible summary.
--}}
@props(['percent' => 0, 'size' => 44, 'stroke' => 5, 'label' => null])

@php
    $pct = max(0, min(100, (float) $percent));
    $radius = ($size - $stroke) / 2;
    $circumference = 2 * M_PI * $radius;
    $offset = $circumference * (1 - $pct / 100);
@endphp

<span
    class="es-progress-ring"
    style="--ring-size: {{ $size }}px; --ring-stroke: {{ $stroke }}px"
    role="img"
    aria-label="{{ $label ?? $pct.'%' }}"
>
    <svg viewBox="0 0 {{ $size }} {{ $size }}" width="{{ $size }}" height="{{ $size }}" aria-hidden="true" focusable="false">
        <circle
            cx="{{ $size / 2 }}" cy="{{ $size / 2 }}" r="{{ $radius }}"
            fill="none" stroke="currentColor" stroke-width="{{ $stroke }}" opacity="0.18"
        />
        <circle
            cx="{{ $size / 2 }}" cy="{{ $size / 2 }}" r="{{ $radius }}"
            fill="none" stroke="currentColor" stroke-width="{{ $stroke }}"
            stroke-linecap="round"
            stroke-dasharray="{{ $circumference }}"
            stroke-dashoffset="{{ $offset }}"
            transform="rotate(-90 {{ $size / 2 }} {{ $size / 2 }})"
            class="es-progress-ring-value"
        />
    </svg>
</span>
