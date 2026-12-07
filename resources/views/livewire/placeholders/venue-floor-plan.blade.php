<div class="rounded-3xl border border-teal-900/10 bg-white/90 p-5 dark:border-teal-200/10 dark:bg-slate-900/80" role="status" aria-busy="true">
    <span class="sr-only">{{ \App\Constants\SkeletonConstant::LABEL_LOADING }}</span>
    <x-ui.skeleton class="h-3 w-24" />
    <x-ui.skeleton class="mt-2 h-7 w-48" />
    <x-ui.skeleton class="mt-2 h-4 w-64 max-w-full" />
    <x-ui.skeleton :variant="\App\Enums\SkeletonVariant::Block" class="mt-5 h-80 w-full rounded-2xl" />
</div>
