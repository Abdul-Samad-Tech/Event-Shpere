<article {{ $attributes->class(['overflow-hidden rounded-xl border border-slate-200 bg-white dark:border-slate-800 dark:bg-slate-900']) }} aria-hidden="true">
    <x-ui.skeleton :variant="\App\Enums\SkeletonVariant::Cover" />
    <div class="space-y-3 p-5">
        <x-ui.skeleton class="w-20" />
        <x-ui.skeleton class="h-5 w-3/4" />
        <x-ui.skeleton class="w-full" />
        <x-ui.skeleton class="w-2/3" />
    </div>
</article>
