@props([
    'showFilters' => true,
    'cardCount' => \App\Constants\SkeletonConstant::EVENT_CARD_COUNT,
])

<div class="es-page" role="status" aria-busy="true" aria-live="polite">
    <span class="sr-only">{{ \App\Constants\SkeletonConstant::LABEL_LOADING }}</span>

    <div wire:key="es-skeleton-page-body">
        <div class="mb-8 space-y-3">
            <x-ui.skeleton class="h-3 w-28" />
            <x-ui.skeleton class="h-9 w-64 max-w-full" />
            <x-ui.skeleton class="h-4 w-full max-w-xl" />
        </div>

        @if ($showFilters)
            <div class="mb-8 rounded-es border border-teal-900/10 bg-white/80 p-4 dark:border-teal-200/10 dark:bg-slate-900/70 sm:p-5">
                <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    @foreach (range(1, \App\Constants\SkeletonConstant::FILTER_FIELD_COUNT) as $field)
                        <div class="space-y-2">
                            <x-ui.skeleton class="w-16" />
                            <x-ui.skeleton :variant="\App\Enums\SkeletonVariant::Block" class="h-10 w-full" />
                        </div>
                    @endforeach
                </div>
            </div>
        @endif

        <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
            @foreach (range(1, $cardCount) as $card)
                <x-ui.skeleton-event-card />
            @endforeach
        </div>
    </div>
</div>
