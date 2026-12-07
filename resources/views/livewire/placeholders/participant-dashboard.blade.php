<div class="es-page" role="status" aria-busy="true" aria-live="polite">
    <span class="sr-only">{{ \App\Constants\SkeletonConstant::LABEL_LOADING }}</span>

    <div class="space-y-3">
        <x-ui.skeleton class="h-4 w-28" />
        <x-ui.skeleton class="h-9 w-64 max-w-full" />
        <x-ui.skeleton class="h-4 w-80 max-w-full" />
    </div>

    <div class="es-bento es-dashboard-bento mt-8">
        <x-ui.skeleton :variant="\App\Enums\SkeletonVariant::Block" class="es-bento-span-wide h-56 w-full rounded-es" />
        <x-ui.skeleton-stat />
        <x-ui.skeleton :variant="\App\Enums\SkeletonVariant::Block" class="es-bento-span-wide h-48 w-full rounded-es" />
        <x-ui.skeleton :variant="\App\Enums\SkeletonVariant::Block" class="es-bento-span-wide h-48 w-full rounded-es" />
        <x-ui.skeleton :variant="\App\Enums\SkeletonVariant::Block" class="es-bento-span-wide h-40 w-full rounded-es" />
        <x-ui.skeleton-stat />
    </div>

    <div class="mt-10 space-y-3">
        <x-ui.skeleton class="h-6 w-48" />
        @foreach (range(1, \App\Constants\SkeletonConstant::DASHBOARD_ROW_COUNT) as $row)
            <x-ui.skeleton-row />
        @endforeach
    </div>
</div>
