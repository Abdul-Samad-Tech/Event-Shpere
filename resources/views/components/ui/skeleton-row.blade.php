<div {{ $attributes->class(['flex items-center justify-between rounded-xl border border-slate-200 bg-white px-4 py-3 dark:border-slate-800 dark:bg-slate-900']) }} aria-hidden="true">
    <div class="flex items-center gap-4">
        <x-ui.skeleton :variant="\App\Enums\SkeletonVariant::Circle" class="h-8 w-8" />
        <div class="space-y-2">
            <x-ui.skeleton class="h-4 w-36" />
            <x-ui.skeleton class="w-24" />
        </div>
    </div>
    <x-ui.skeleton class="h-6 w-12" />
</div>
