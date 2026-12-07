@props([
    'pauseOnHover' => true,
    'hidden' => true,
])

@php
    $pauseClass = filter_var($pauseOnHover, FILTER_VALIDATE_BOOLEAN) ? 'es-marquee-pause' : '';
@endphp

<div
    {{ $attributes->merge(['class' => 'es-marquee group relative overflow-hidden ' . $pauseClass]) }}
    @if ($hidden) aria-hidden="true" @endif
>
    <div class="es-marquee-track flex w-max gap-3">
        <div class="flex shrink-0 items-center gap-3">
            {{ $slot }}
        </div>
        <div class="flex shrink-0 items-center gap-3" aria-hidden="true">
            {{ $slot }}
        </div>
    </div>
</div>
