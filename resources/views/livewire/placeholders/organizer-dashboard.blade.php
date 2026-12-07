<div class="es-page" role="status" aria-busy="true" aria-live="polite">
    <span class="sr-only">{{ \App\Constants\SkeletonConstant::LABEL_LOADING }}</span>

    <div class="flex flex-wrap items-end justify-between gap-4">
        <div class="space-y-3">
            <x-ui.skeleton class="h-4 w-24" />
            <x-ui.skeleton class="h-8 w-64 max-w-full" />
            <x-ui.skeleton class="h-4 w-72 max-w-full" />
        </div>
        <x-ui.skeleton :variant="\App\Enums\SkeletonVariant::Block" class="h-10 w-32" />
    </div>

    <div class="es-bento es-dashboard-bento mt-8">
        @foreach (range(1, \App\Constants\SkeletonConstant::DASHBOARD_STAT_COUNT) as $stat)
            <x-ui.skeleton-stat />
        @endforeach
        <x-ui.skeleton :variant="\App\Enums\SkeletonVariant::Block" class="es-bento-span-tall h-72 w-full rounded-es" />
        <x-ui.skeleton :variant="\App\Enums\SkeletonVariant::Block" class="es-bento-span-wide h-56 w-full rounded-es" />
        <x-ui.skeleton :variant="\App\Enums\SkeletonVariant::Block" class="es-bento-span-wide h-48 w-full rounded-es" />
    </div>

    <div class="mt-10 space-y-3">
        <x-ui.skeleton class="h-6 w-36" />
        @foreach (range(1, \App\Constants\SkeletonConstant::DASHBOARD_ROW_COUNT) as $row)
            <x-ui.skeleton-row />
        @endforeach
    </div>
</div>
