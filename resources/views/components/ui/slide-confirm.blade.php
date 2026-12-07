@props([
    'label' => __(\App\Constants\ShowEventConstant::LABEL_SLIDE),
    'busyLabel' => __(\App\Constants\ShowEventConstant::LABEL_REGISTERING),
])

<div
    {{ $attributes->class(['es-slide']) }}
    x-data="slideConfirm()"
    @pointermove.window="move($event)"
    @pointerup.window="finish()"
    @pointercancel.window="finish()"
>
    <div class="es-slide-track" x-ref="track">
        <span class="es-slide-label" x-show="!busy">{{ $label }}</span>
        <span class="es-slide-label" x-show="busy" x-cloak>{{ $busyLabel }}</span>
        <button
            type="button"
            class="es-slide-knob"
            x-ref="knob"
            role="slider"
            aria-valuemin="0"
            aria-valuemax="100"
            :aria-valuenow="percent()"
            aria-label="{{ $label }}"
            :style="knobStyle()"
            @pointerdown="start($event)"
            @keydown="onKey($event)"
        >
            <svg class="h-5 w-5 rtl:-scale-x-100" viewBox="0 0 24 24" fill="none" stroke="currentColor" aria-hidden="true">
                <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.8" d="M5 12h14M13 6l6 6-6 6" />
            </svg>
        </button>
    </div>
</div>
