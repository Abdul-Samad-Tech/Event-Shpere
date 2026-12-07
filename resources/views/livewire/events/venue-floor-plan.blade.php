<div class="es-card es-card-pad">
    <div
        class="es-venue-stage"
        wire:ignore
        x-data="venueFloorPlan(@js($layoutUrl), @js($initialLayout), @js($pollMs), @js($errorLabel), @js($eventChannel), @js(['hallHint' => $orbitHint, 'flatHint' => $flatHint, 'hall' => $hallLabel, 'flat' => $flatLabel, 'taken' => $takenLabel, 'open' => $openLabel, 'heat' => $heatLabel]), @js($highlightZone))"
        x-ref="stage"
    >
        <div class="flex flex-wrap items-end justify-between gap-3">
            <div>
                <p class="es-kicker">{{ $liveLabel }}</p>
                <h2 class="es-section-title mt-1">{{ $floorPlanLabel }}</h2>
                <p class="mt-1 text-sm text-slate-600 dark:text-slate-400">
                    <span x-text="filledSeats">{{ $filledSeats }}</span>
                    of
                    <span x-text="capacity">{{ $capacity }}</span>
                    seats claimed
                </p>
                <p class="mt-1 text-xs text-slate-500" x-text="mode === 'hall' ? hallHint : flatHint">{{ $orbitHint }}</p>
            </div>
            <div class="flex gap-2" x-show="canToggle" x-cloak>
                <button
                    type="button"
                    class="es-venue-mode focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-coral-500"
                    @click="useHall()"
                    :aria-pressed="mode === 'hall'"
                >{{ $hallLabel }}</button>
                <button
                    type="button"
                    class="es-venue-mode focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-coral-500"
                    @click="useFlat()"
                    :aria-pressed="mode === 'flat'"
                >{{ $flatLabel }}</button>
            </div>
        </div>

        <canvas
            x-ref="hall"
            x-show="mode === 'hall'"
            x-cloak
            class="es-venue-canvas mt-5 h-80 w-full cursor-grab rounded-2xl bg-slate-950 touch-none"
        ></canvas>
        <canvas
            x-ref="flat"
            x-show="mode === 'flat'"
            x-cloak
            class="es-venue-canvas mt-5 h-80 w-full rounded-2xl bg-slate-950 touch-none"
        ></canvas>
        <p class="es-venue-tip" role="status" x-show="tooltipOpen" x-cloak x-text="tooltip" :style="tipStyle()"></p>
        <p class="mt-2 text-xs text-coral-600" x-show="layoutError !== ''" x-text="layoutError" x-cloak></p>
    </div>

    <div class="mt-4 flex flex-wrap gap-2">
        @foreach ($zones as $zone)
            <button
                type="button"
                wire:click="visitZone('{{ $zone['id'] }}')"
                @class([
                    'rounded-full px-3 py-1.5 text-xs font-semibold uppercase tracking-wide transition focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-coral-500',
                    'bg-coral-600 text-white ring-2 ring-coral-300 ring-offset-2 dark:ring-coral-400 dark:ring-offset-slate-950' => $highlightZone === $zone['id'],
                    'bg-coral-600 text-white' => $highlightZone !== $zone['id'] && in_array($zone['id'], $visitedZones, true),
                    'bg-teal-50 text-teal-900 dark:bg-slate-800 dark:text-teal-100' => $highlightZone !== $zone['id'] && ! in_array($zone['id'], $visitedZones, true),
                ])
                @if ($highlightZone === $zone['id']) aria-current="true" @endif
            >
                {{ $zone['label'] }}
            </button>
        @endforeach
    </div>

    @if ($questFlash !== '')
        <p class="mt-4 text-sm font-medium text-teal-700 dark:text-teal-300">{{ $questFlash }}</p>
    @endif

    @if ($questCards !== [])
        <div class="mt-6 grid gap-3 sm:grid-cols-2">
            @foreach ($questCards as $card)
                <div @class([
                    'rounded-xl border px-4 py-3',
                    'border-teal-400/40 bg-teal-50 dark:bg-teal-950/30' => $card->completed,
                    'border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-950' => ! $card->completed,
                ])>
                    <p class="text-sm font-semibold text-teal-950 dark:text-teal-50">{{ $card->title }}</p>
                    <p class="mt-1 text-xs text-slate-500">{{ $card->hint }}</p>
                    <p class="mt-2 text-xs font-semibold uppercase tracking-wide {{ $card->completed ? 'text-teal-700 dark:text-teal-300' : 'text-coral-600' }}">
                        {{ $card->completed ? 'Complete' : '+'.$card->points.' pts' }}
                    </p>
                </div>
            @endforeach
        </div>
    @endif
</div>
