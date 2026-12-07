@props([
    'class' => '',
])

<span {{ $attributes->merge(['class' => 'es-shine inline-block ' . $class]) }}>
    {{ $slot }}
</span>
