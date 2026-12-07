@props([
    'tag' => 'div',
])

<{{ $tag }} {{ $attributes->merge(['class' => 'es-bento-grid']) }}>
    {{ $slot }}
</{{ $tag }}>
