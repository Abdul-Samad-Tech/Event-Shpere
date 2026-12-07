<div class="rounded-xl border border-slate-200 bg-white p-5 dark:border-slate-800 dark:bg-slate-900" role="status" aria-busy="true">
    <span class="sr-only">{{ \App\Constants\SkeletonConstant::LABEL_LOADING }}</span>
    <div wire:key="es-skeleton-pulse-body">
        <div class="flex items-center gap-2">
            <x-ui.skeleton :variant="\App\Enums\SkeletonVariant::Circle" class="h-3 w-3" />
            <x-ui.skeleton class="h-5 w-24" />
        </div>
        <div class="mt-4 grid grid-cols-1 gap-3 min-[420px]:grid-cols-3">
            @foreach (range(1, \App\Constants\SkeletonConstant::PULSE_STAT_COUNT) as $stat)
                <div class="space-y-2 text-center">
                    <x-ui.skeleton class="mx-auto h-8 w-12" />
                    <x-ui.skeleton class="mx-auto w-16" />
                </div>
            @endforeach
        </div>
    </div>
</div>
