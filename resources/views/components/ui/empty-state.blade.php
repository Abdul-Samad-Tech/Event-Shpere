{{--
    Usage:
    <x-ui.empty-state
        title="No events yet"
        description="Approved gatherings will show up here."
        cta-href="{{ route(\App\Constants\RouteConstant::EVENTS_INDEX) }}"
        cta-label="Browse events"
    />
--}}
@props([
    'title' => '',
    'description' => '',
    'ctaHref' => null,
    'ctaLabel' => null,
    'reveal' => true,
    'illustration' => null,
])

<div
    {{ $attributes->merge(['class' => 'es-empty']) }}
    @if ($reveal) x-reveal @endif
>
    @if ($illustration)
        <div class="mx-auto mb-4 flex justify-center text-teal-800 dark:text-teal-200">
            <x-ui.empty-illustration :variant="$illustration" class="h-24 w-32" />
        </div>
    @elseif (isset($icon) && filled(trim((string) $icon)))
        <div class="mx-auto mb-4 flex h-14 w-14 items-center justify-center rounded-es-sm bg-teal-900 text-teal-50 shadow-es-sm dark:bg-teal-800">
            {{ $icon }}
        </div>
    @endif

    @if ($title !== '')
        <p class="font-display text-xl text-navy-900 dark:text-teal-50">{{ $title }}</p>
    @endif

    @if ($description !== '')
        <p class="mx-auto mt-2 max-w-md text-sm leading-relaxed text-slate-600 dark:text-slate-400">{{ $description }}</p>
    @endif

    @if ($ctaHref && $ctaLabel)
        <div class="mt-6">
            <x-ui.ripple-button :href="$ctaHref" variant="primary">
                {{ $ctaLabel }}
            </x-ui.ripple-button>
        </div>
    @elseif (isset($cta) && filled(trim((string) $cta)))
        <div class="mt-6">
            {{ $cta }}
        </div>
    @endif
</div>
