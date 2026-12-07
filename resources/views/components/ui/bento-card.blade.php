@props([
    'href' => null,
    'delay' => 0,
    'span' => 'tile',
    'size' => null,
    'tone' => 'raised',
    'tilt' => false,
    'reveal' => true,
    'tag' => 'div',
])

@php
    $spanClass = match ($span) {
        'wide' => 'es-bento-span-wide',
        'tall' => 'es-bento-span-tall',
        default => '',
    };
    $sizeClass = match ($size) {
        'sm' => 'es-bento-size-sm',
        'wide' => 'es-bento-size-wide',
        'tall' => 'es-bento-size-tall',
        'hero' => 'es-bento-size-hero',
        default => '',
    };
    $toneClass = match ($tone) {
        'quiet' => 'es-bento-tone-quiet',
        'glass' => 'es-bento-tone-glass',
        default => '',
    };
    $classes = trim('es-bento-card group relative block min-w-0 overflow-hidden rounded-es text-start focus:outline-none focus-visible:ring-2 focus-visible:ring-coral-400 '.$spanClass.' '.$sizeClass.' '.$toneClass);
    $root = $href ? 'a' : $tag;
@endphp

<{{ $root }}
    @if ($href) href="{{ $href }}" wire:navigate @endif
    @if ($tilt) x-tilt @endif
    @if ($reveal) x-reveal="{{ (int) $delay }}" @endif
    x-data="bentoSpotlight()"
    @pointermove="move($event)"
    @pointerleave="leave()"
    @pointercancel="leave()"
    {{ $attributes->merge(['class' => $classes]) }}
>
    {{ $slot }}
</{{ $root }}>
