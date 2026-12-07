<div class="es-page es-page-narrow" role="status" aria-busy="true" aria-live="polite">
    <span class="sr-only">{{ \App\Constants\SkeletonConstant::LABEL_LOADING }}</span>
    <x-ui.skeleton class="h-8 w-48" />
    <x-ui.skeleton class="mt-2 h-4 w-72 max-w-full" />
    <div class="mt-6 space-y-2 overflow-hidden rounded-xl border border-slate-200 dark:border-slate-800">
        @foreach (range(1, \App\Constants\SkeletonConstant::CHECKIN_ROW_COUNT) as $row)
            <x-ui.skeleton :variant="\App\Enums\SkeletonVariant::Block" class="h-14 w-full rounded-none" />
        @endforeach
    </div>
</div>
