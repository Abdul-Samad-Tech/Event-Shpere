@props([
    'value' => 0,
    'suffix' => '',
    'duration' => 1200,
    'countUp' => false,
])

@php
    $target = (int) $value;
    $ms = max(200, (int) $duration);
@endphp

<span
    {{ $attributes->merge(['class' => 'tabular-nums']) }}
    data-target="{{ $target }}"
    @if ($countUp) aria-label="{{ $target }}" @endif
    x-data="numberTicker({{ $target }}, {{ $ms }}, {{ $countUp ? 'true' : 'false' }})"
>
    <span x-text="display">{{ $target }}</span>@if ($suffix !== ''){{ $suffix }}@endif
</span>
