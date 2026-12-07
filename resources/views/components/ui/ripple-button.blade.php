@props([
    'href' => null,
    'type' => 'button',
    'variant' => 'primary',
    'block' => false,
])

@php
    $isBlock = $block || str_contains((string) $attributes->get('class', ''), 'w-full');
    $base = 'es-ripple-btn relative inline-flex items-center justify-center gap-2 overflow-hidden rounded-es-sm px-6 py-3 text-base font-semibold transition duration-subtle ease-standard hover:-translate-y-0.5 active:translate-y-0 focus:outline-none focus-visible:ring-2 focus-visible:ring-offset-2';
    $variants = [
        'primary' => 'bg-coral-600 text-white shadow-es-2 hover:bg-coral-500 focus-visible:ring-coral-300',
        'ghost' => 'bg-transparent text-teal-100 ring-1 ring-teal-200/40 hover:bg-white/10 focus-visible:ring-teal-300',
        'secondary' => 'bg-teal-800 text-white shadow-es-2 hover:bg-teal-700 focus-visible:ring-teal-300',
        'outline' => 'bg-white/80 text-teal-900 ring-1 ring-teal-900/15 hover:bg-white hover:ring-coral-400/40 focus-visible:ring-coral-300 dark:bg-slate-900/70 dark:text-teal-50 dark:ring-white/10',
    ];
    $variantClass = $variants[$variant] ?? $variants['primary'];
    $widthClass = $isBlock ? 'w-full' : '';
@endphp

<div
    x-data="{
        ripples: [],
        addRipple(event) {
            if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
                return;
            }
            const rect = event.currentTarget.getBoundingClientRect();
            const size = Math.max(rect.width, rect.height) * 2;
            const id = `${Date.now()}-${Math.random()}`;
            this.ripples.push({
                id,
                x: event.clientX - rect.left - size / 2,
                y: event.clientY - rect.top - size / 2,
                size,
            });
            setTimeout(() => {
                this.ripples = this.ripples.filter((r) => r.id !== id);
            }, 650);
        },
    }"
    @class(['inline-flex', 'w-full' => $isBlock])
>
    @if ($href)
        <a
            href="{{ $href }}"
            {{ $attributes->class([$base, $variantClass, $widthClass]) }}
            @click="addRipple($event)"
            wire:navigate
            x-press
            x-magnetic
        >
            <span class="relative z-10 flex items-center gap-2">{{ $slot }}</span>
            <template x-for="ripple in ripples" :key="ripple.id">
                <span
                    class="es-ripple-wave pointer-events-none absolute rounded-full bg-white/40"
                    :style="`width:${ripple.size}px;height:${ripple.size}px;left:${ripple.x}px;top:${ripple.y}px;`"
                ></span>
            </template>
        </a>
    @else
        <button
            type="{{ $type }}"
            {{ $attributes->class([$base, $variantClass, $widthClass]) }}
            @click="addRipple($event)"
            x-press
            x-magnetic
        >
            <span class="relative z-10 flex items-center gap-2">{{ $slot }}</span>
            <template x-for="ripple in ripples" :key="ripple.id">
                <span
                    class="es-ripple-wave pointer-events-none absolute rounded-full bg-white/40"
                    :style="`width:${ripple.size}px;height:${ripple.size}px;left:${ripple.x}px;top:${ripple.y}px;`"
                ></span>
            </template>
        </button>
    @endif
</div>
