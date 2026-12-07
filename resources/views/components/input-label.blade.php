@props(['value'])

<label {{ $attributes->merge(['class' => 'es-label']) }}>
    {{ $value ?? $slot }}
</label>
