@props([
    'storageKey',
    'label',
])

<div
    x-data="gestureHint(@js($storageKey))"
    x-show="visible"
    x-cloak
    x-bind:inert="!visible"
    @gesture-hint-consume.window="if ($event.detail?.key === @js($storageKey)) dismiss()"
    {{ $attributes->class(['es-gesture-hint']) }}
    role="status"
>
    <p class="es-gesture-hint-copy">{{ $label }}</p>
    <button
        type="button"
        class="es-gesture-hint-dismiss focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-coral-500"
        @click="dismiss()"
        x-bind:tabindex="visible ? 0 : -1"
    >
        {{ __(\App\Constants\GestureConstant::LABEL_HINT_DISMISS) }}
    </button>
</div>
