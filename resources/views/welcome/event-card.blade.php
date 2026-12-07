<a
    href="{{ route(\App\Constants\RouteConstant::EVENTS_SHOW, $event) }}"
    class="es-home-card group flex shrink-0 snap-start flex-col overflow-hidden rounded-es border border-[color:var(--es-line)] bg-surface-raised text-start shadow-es-1 focus:outline-none focus-visible:ring-2 focus-visible:ring-coral-400"
>
    <x-ui.event-cover ratio="aspect-[16/10]" aria-hidden="true" />
    <div class="flex flex-1 flex-col p-4">
        @if ($event->category?->name)
            <p class="text-xs font-semibold uppercase tracking-[0.16em] text-coral-600 dark:text-coral-300">{{ $event->category->name }}</p>
        @endif
        <h3 class="mt-2 font-display text-lg font-semibold text-navy-900 dark:text-teal-50">{{ $event->title }}</h3>
        <p class="mt-2 text-sm text-slate-600 dark:text-slate-300">
            @if ($inSession ?? false)
                {{ __(\App\Constants\HomeConstant::LABEL_IN_SESSION) }}
                {{ \App\Support\DisplayTime::format($event->end_at, 'M j, g:i A') }}
                {{ \App\Support\DisplayTime::abbreviation($event->end_at) }}
            @else
                {{ \App\Support\DisplayTime::format($event->start_at, 'M j, g:i A') }}
                {{ \App\Support\DisplayTime::abbreviation($event->start_at) }}
                · <x-ui.relative-time :at="$event->start_at" />
            @endif
        </p>
        <p class="mt-1 text-sm text-slate-500 dark:text-slate-400">{{ $event->venue }}</p>
    </div>
</a>
