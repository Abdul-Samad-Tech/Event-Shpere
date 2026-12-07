@props([
    'class' => '',
])

@php
    $patternId = 'es-grid-' . str_replace('.', '', uniqid('', true));
    $cols = 14;
    $rows = 8;
@endphp

<div
    {{ $attributes->merge(['class' => 'pointer-events-none absolute inset-0 overflow-hidden ' . $class]) }}
    x-data="{
        pulse() {
            const skip = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches
                || window.matchMedia('(max-width: 767px)').matches;
            if (skip()) {
                return;
            }
            const cells = this.$refs.grid.querySelectorAll('[data-es-cell]');
            const tick = () => {
                if (skip()) {
                    return;
                }
                const count = 4 + Math.floor(Math.random() * 5);
                for (let n = 0; n < count; n++) {
                    const cell = cells[Math.floor(Math.random() * cells.length)];
                    if (cell) {
                        cell.style.opacity = String(0.08 + Math.random() * 0.45);
                    }
                }
                setTimeout(tick, 900 + Math.random() * 700);
            };
            tick();
        },
    }"
    x-init="pulse()"
    aria-hidden="true"
>
    <svg class="h-full w-full text-teal-200/50" xmlns="http://www.w3.org/2000/svg" x-ref="grid">
        <defs>
            <pattern id="{{ $patternId }}" width="48" height="48" patternUnits="userSpaceOnUse">
                <path d="M 48 0 L 0 0 0 48" fill="none" stroke="currentColor" stroke-width="0.6" opacity="0.35" />
            </pattern>
        </defs>
        <rect width="100%" height="100%" fill="url(#{{ $patternId }})" />
        @for ($i = 0; $i < $cols * $rows; $i++)
            <rect
                data-es-cell
                x="{{ ($i % $cols) * 48 }}"
                y="{{ intdiv($i, $cols) * 48 }}"
                width="48"
                height="48"
                fill="currentColor"
                class="es-grid-cell"
                style="opacity: {{ number_format(mt_rand(0, 35) / 100, 2) }}; transition: opacity 0.85s ease-out;"
            />
        @endfor
    </svg>
</div>
