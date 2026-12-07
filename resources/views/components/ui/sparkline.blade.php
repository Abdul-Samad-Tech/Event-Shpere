@props(['points' => [], 'label' => '', 'class' => ''])

@php
    $values = array_values(array_map('intval', $points));
    $count = count($values);
    $max = max(1, ...$values);
    $min = min(0, ...$values);
    $span = max(1, $max - $min);
    $step = $count > 1 ? 100 / ($count - 1) : 0;
    $coords = collect($values)->map(fn ($v, $i) => round($i * $step, 2).','.round(26 - (($v - $min) / $span) * 24, 2))->implode(' ');
    $hasData = $count > 0 && array_sum($values) > 0;
@endphp

<svg
    viewBox="0 0 100 28"
    preserveAspectRatio="none"
    class="es-sparkline {{ $class }}"
    role="img"
    aria-label="{{ $label }}"
    aria-hidden="{{ $hasData ? 'false' : 'true' }}"
>
    @if ($hasData)
        <polyline
            points="{{ $coords }}"
            fill="none"
            stroke="currentColor"
            stroke-width="2.5"
            stroke-linecap="round"
            stroke-linejoin="round"
            vector-effect="non-scaling-stroke"
        />
    @else
        <line x1="0" y1="26" x2="100" y2="26" stroke="currentColor" stroke-width="2" stroke-dasharray="4 4" opacity="0.4" />
    @endif
</svg>
