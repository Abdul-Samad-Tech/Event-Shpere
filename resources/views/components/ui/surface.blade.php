@props([
    'padded' => true,
    'quiet' => false,
])

@php
    $classes = $quiet ? 'es-card-quiet' : 'es-card';
    if ($padded) {
        $classes .= ' es-card-pad';
    }
@endphp

<div {{ $attributes->class([$classes]) }}>
    {{ $slot }}
</div>
