<section role="status" aria-busy="true">
    <span class="sr-only">{{ \App\Constants\SkeletonConstant::LABEL_LOADING }}</span>
    <x-ui.skeleton class="h-6 w-28" />
    <div class="mt-4 grid grid-cols-1 gap-3 min-[480px]:grid-cols-2 xl:grid-cols-3">
        @foreach (range(1, \App\Constants\SkeletonConstant::GALLERY_ITEM_COUNT) as $item)
            <x-ui.skeleton :variant="\App\Enums\SkeletonVariant::Block" class="aspect-[4/3] w-full" />
        @endforeach
    </div>
</section>
