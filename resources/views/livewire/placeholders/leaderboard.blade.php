<div class="es-page es-page-narrow" role="status" aria-busy="true" aria-live="polite">
    <span class="sr-only">{{ \App\Constants\SkeletonConstant::LABEL_LOADING }}</span>

    <div class="space-y-3">
        <x-ui.skeleton class="h-3 w-28" />
        <x-ui.skeleton class="h-9 w-56 max-w-full" />
        <x-ui.skeleton class="h-4 w-full max-w-lg" />
    </div>

    <div class="mt-6 space-y-2">
        @foreach (range(1, \App\Constants\SkeletonConstant::LEADERBOARD_ROW_COUNT) as $row)
            <x-ui.skeleton-row />
        @endforeach
    </div>
</div>
