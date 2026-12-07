@props([
    'at' => null,
])

@php
    $label = \App\Support\DisplayTime::relative($at);
    $iso = \App\Support\DisplayTime::convert($at)?->toAtomString();
@endphp

@if ($label !== '')
    <time datetime="{{ $iso }}">{{ $label }}</time>
@endif
