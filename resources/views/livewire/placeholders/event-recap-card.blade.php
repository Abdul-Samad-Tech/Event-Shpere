<div class="es-card es-card-pad" role="status" aria-busy="true">
    <span class="sr-only">{{ \App\Constants\SkeletonConstant::LABEL_LOADING }}</span>
    <x-ui.skeleton class="h-4 w-28" />
    <x-ui.skeleton class="mt-3 h-8 w-56 max-w-full" />
    <div class="mt-5 grid grid-cols-2 gap-3 sm:grid-cols-4">
        @foreach (range(1, 4) as $stat)
            <x-ui.skeleton :variant="\App\Enums\SkeletonVariant::Block" class="h-16 w-full rounded-es" />
        @endforeach
    </div>
</div>
