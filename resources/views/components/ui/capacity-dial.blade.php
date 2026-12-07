@props([
    'min' => \App\Constants\AppConstant::CAPACITY_MIN,
    'max' => \App\Constants\AppConstant::CAPACITY_DIAL_MAX,
    'advice' => null,
])

<div
    {{ $attributes->whereDoesntStartWith('wire:model')->class(['es-capacity']) }}
    x-data="capacityDial({{ (int) $min }}, {{ (int) $max }})"
    @capacity-synced.window="$nextTick(() => nudge(true))"
>
    <div class="es-capacity-dial" aria-hidden="true">
        <div class="es-capacity-face">
            <span class="es-capacity-needle" x-ref="needle"></span>
            <span class="es-capacity-hub"></span>
        </div>
    </div>

    <div class="es-field">
        <label class="es-label" for="event-capacity-dial">{{ \App\Constants\CapacityAdvisorConstant::LABEL_DIAL }}</label>
        <input
            id="event-capacity-dial"
            x-ref="range"
            type="range"
            class="es-capacity-range"
            min="{{ (int) $min }}"
            max="{{ (int) $max }}"
            step="1"
            value="{{ (int) $min }}"
            @input="setFromRange($event.target.value)"
            aria-describedby="capacity-advice"
        >
    </div>

    <div class="es-field">
        <label class="es-label" for="event-capacity">{{ \App\Constants\CapacityAdvisorConstant::LABEL_CAPACITY }}</label>
        <input
            id="event-capacity"
            x-ref="number"
            type="number"
            class="es-control"
            min="{{ \App\Constants\AppConstant::CAPACITY_MIN }}"
            max="{{ \App\Constants\AppConstant::CAPACITY_MAX }}"
            {{ $attributes->whereStartsWith('wire:model') }}
            aria-describedby="capacity-advice"
            @input="nudge(true)"
            @change="nudge(true)"
        >
    </div>

    <div id="capacity-advice" class="es-capacity-advice" aria-live="polite">
        @if ($advice instanceof \App\Types\CapacityAdvice)
            <p class="font-semibold">{{ \App\Constants\CapacityAdvisorConstant::LABEL_ADVISOR }} · {{ $advice->confidenceLabel }}</p>
            <p class="mt-1 leading-relaxed">{{ $advice->reason }}</p>
            <p class="mt-2 font-medium">{{ \App\Constants\CapacityAdvisorConstant::LABEL_SUGGESTED }}: {{ $advice->suggestedCapacity }}</p>
            @if ($advice->noShowRate !== null)
                <p class="mt-1">{{ \App\Constants\CapacityAdvisorConstant::LABEL_NO_SHOW }}: {{ (int) round($advice->noShowRate * 100) }}%</p>
            @endif
            @if ($advice->overbookCapacity > $advice->suggestedCapacity)
                <p class="mt-1 font-medium">{{ \App\Constants\CapacityAdvisorConstant::LABEL_OVERBOOK }}: {{ $advice->overbookCapacity }}</p>
            @endif
            <button type="button" wire:click="applySuggestedCapacity({{ $advice->suggestedCapacity }})" class="es-btn es-btn-ghost mt-2 px-0">
                {{ \App\Constants\CapacityAdvisorConstant::LABEL_USE_SUGGESTION }}
            </button>
            @if ($advice->overbookCapacity > $advice->suggestedCapacity)
                <button type="button" wire:click="applySuggestedCapacity({{ $advice->overbookCapacity }})" class="es-btn es-btn-ghost mt-2 px-0">
                    {{ \App\Constants\CapacityAdvisorConstant::LABEL_USE_OVERBOOK }}
                </button>
            @endif
        @endif
    </div>
</div>
