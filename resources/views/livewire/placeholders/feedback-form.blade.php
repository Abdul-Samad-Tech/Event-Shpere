<div class="overflow-hidden rounded-2xl border border-teal-900/10 bg-white dark:border-teal-200/10 dark:bg-slate-900" role="status" aria-busy="true">
    <span class="sr-only">{{ \App\Constants\SkeletonConstant::LABEL_LOADING }}</span>
    <div class="border-b border-teal-900/5 bg-gradient-to-r from-teal-900 to-navy-900 px-5 py-4">
        <x-ui.skeleton class="h-3 w-20 bg-teal-800" />
        <x-ui.skeleton class="mt-2 h-6 w-40 bg-teal-800" />
    </div>
    <div class="space-y-3 p-5">
        <x-ui.skeleton class="h-4 w-full" />
        <x-ui.skeleton :variant="\App\Enums\SkeletonVariant::Block" class="h-10 w-full" />
        <x-ui.skeleton :variant="\App\Enums\SkeletonVariant::Block" class="h-24 w-full" />
    </div>
</div>
