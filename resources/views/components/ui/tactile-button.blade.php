@props([
    'href' => null,
    'type' => 'submit',
    'vibrate' => true,
])

@php
    $vibrateFlag = $vibrate ? 'true' : 'false';
@endphp

@if ($href)
    <a
        href="{{ $href }}"
        wire:navigate
        {{ $attributes->class(['es-btn es-btn-primary es-tactile']) }}
        x-data="tactileButton({{ $vibrateFlag }})"
        @pointerdown="press($event)"
        @pointerup="release()"
        @pointerleave="release()"
        @pointercancel="release()"
        @keydown.enter="press($event)"
        @keydown.space="press($event)"
        @keyup.enter="release()"
        @keyup.space="release()"
    >
        {{ $slot }}
    </a>
@else
    <button
        type="{{ $type }}"
        {{ $attributes->class(['es-btn es-btn-primary es-tactile']) }}
        x-data="tactileButton({{ $vibrateFlag }})"
        @pointerdown="press($event)"
        @pointerup="release()"
        @pointerleave="release()"
        @pointercancel="release()"
        @keydown.enter="press($event)"
        @keydown.space="press($event)"
        @keyup.enter="release()"
        @keyup.space="release()"
    >
        {{ $slot }}
    </button>
@endif
