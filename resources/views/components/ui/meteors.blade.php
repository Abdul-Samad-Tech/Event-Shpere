@props([
    'count' => 12,
])

@php
    $meteorCount = max(1, min(40, (int) $count));
@endphp

<div
    {{ $attributes->merge(['class' => 'pointer-events-none absolute inset-0 overflow-hidden']) }}
    aria-hidden="true"
>
    @for ($i = 0; $i < $meteorCount; $i++)
        @php
            $left = random_int(0, 100);
            $delay = random_int(0, 6000) / 1000;
            $duration = random_int(2500, 5500) / 1000;
            $top = random_int(-10, 40);
        @endphp
        <span
            class="es-meteor"
            style="left: {{ $left }}%; top: {{ $top }}%; animation-delay: {{ $delay }}s; animation-duration: {{ $duration }}s;"
        ></span>
    @endfor
</div>
