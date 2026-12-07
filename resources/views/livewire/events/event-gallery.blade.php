<section>
    <h2 class="es-section-title">{{ __(\App\Constants\GalleryConstant::LABEL_TITLE) }}</h2>

    @if ($flashMessage !== '')
        <p @class([
            'mt-3 text-sm font-medium',
            'text-teal-700 dark:text-teal-300' => $flashType === 'success',
            'text-coral-600' => $flashType === 'error',
        ]) role="status">{{ $flashMessage }}</p>
    @endif

    @auth
        @if ($canUpload)
            <div class="es-gallery-upload mt-4">
                <label class="es-label" for="gallery-photo">{{ __(\App\Constants\GalleryConstant::LABEL_UPLOAD) }}</label>
                <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">{{ __(\App\Constants\GalleryConstant::LABEL_UPLOAD_HELP) }}</p>
                <input
                    id="gallery-photo"
                    type="file"
                    accept="image/*"
                    wire:model="photo"
                    class="es-control mt-2"
                >
                <div wire:loading wire:target="photo" class="mt-2 text-sm text-slate-500">{{ __(\App\Constants\GalleryConstant::LABEL_UPLOADING) }}</div>
                @error('photo') <p class="mt-1 text-sm font-medium text-coral-600">{{ $message }}</p> @enderror
            </div>
        @elseif (! $eventEnded)
            <p class="mt-3 text-sm text-slate-500 dark:text-slate-400">{{ __(\App\Constants\GalleryConstant::LABEL_ENDED_ONLY) }}</p>
        @endif

        @if ($canModerate && $pendingItems->isNotEmpty())
            <div class="mt-6">
                <h3 class="text-sm font-semibold uppercase tracking-wide text-slate-500">{{ __(\App\Constants\GalleryConstant::LABEL_MODERATION) }}</h3>
                <ul class="mt-3 grid grid-cols-1 gap-3 min-[480px]:grid-cols-2">
                    @foreach ($pendingItems as $item)
                        <li class="es-gallery-pending">
                            <img
                                src="{{ $item->hasGeneratedConversion('thumb') ? $item->getUrl('thumb') : $item->getUrl() }}"
                                alt="{{ __(\App\Constants\GalleryConstant::LABEL_PENDING) }}"
                                class="aspect-[4/3] w-full rounded-es object-cover"
                                loading="lazy"
                            >
                            <p class="mt-2 text-xs font-medium text-amber-700 dark:text-amber-300">{{ __(\App\Constants\GalleryConstant::LABEL_PENDING) }}</p>
                            <div class="mt-2 flex flex-wrap gap-2">
                                <button type="button" class="es-btn es-btn-primary py-1.5 text-xs" wire:click="approve({{ $item->id }})">
                                    {{ __(\App\Constants\GalleryConstant::LABEL_APPROVE) }}
                                </button>
                                <button type="button" class="es-btn es-btn-outline py-1.5 text-xs" wire:click="reject({{ $item->id }})">
                                    {{ __(\App\Constants\GalleryConstant::LABEL_REJECT) }}
                                </button>
                            </div>
                        </li>
                    @endforeach
                </ul>
            </div>
        @endif
    @endauth

    @if ($mediaItems->isEmpty())
        <div class="mt-4 grid grid-cols-1 gap-3 min-[480px]:grid-cols-2 xl:grid-cols-3" wire:loading.class="opacity-60">
            @for ($i = 1; $i <= 3; $i++)
                <div class="aspect-[4/3] rounded-es-3 bg-gradient-to-br from-teal-700/40 via-navy-900/30 to-coral-500/20 dark:from-teal-800/40"></div>
            @endfor
        </div>
        <p class="mt-3 text-sm text-slate-500 dark:text-slate-400">{{ __(\App\Constants\GalleryConstant::LABEL_EMPTY) }}</p>
    @else
        <div
            class="mt-4 grid grid-cols-1 gap-3 min-[480px]:grid-cols-2 xl:grid-cols-3"
            x-data="{
                open: false,
                src: '',
                opener: null,
                show(url, el) { this.opener = el || null; this.src = url; this.open = true },
                close() { this.open = false },
            }"
        >
            @foreach ($mediaItems as $item)
                <button
                    type="button"
                    class="group relative aspect-[4/3] overflow-hidden rounded-es-3 bg-slate-100 shadow-sm ring-1 ring-slate-200/70 transition hover:-translate-y-0.5 hover:shadow-lg focus:outline-none focus-visible:ring-2 focus-visible:ring-coral-400 dark:bg-slate-800 dark:ring-slate-700"
                    @click="show(@js($item->getUrl()), $el)"
                >
                    <img
                        src="{{ $item->hasGeneratedConversion('thumb') ? $item->getUrl('thumb') : $item->getUrl() }}"
                        alt="{{ __(
                            \App\Constants\GalleryConstant::LABEL_IMAGE_ALT,
                            ['event' => $event->title],
                        ) }}"
                        width="800"
                        height="450"
                        class="absolute inset-0 h-full w-full object-contain object-center transition duration-300 group-hover:scale-[1.03] motion-reduce:transition-none"
                        loading="lazy"
                        decoding="async"
                    >
                </button>
            @endforeach

            <div
                x-show="open"
                x-cloak
                class="fixed inset-0 z-50 flex items-center justify-center bg-surface-overlay p-4"
                role="dialog"
                aria-modal="true"
                aria-label="{{ __(
                    \App\Constants\GalleryConstant::LABEL_PREVIEW,
                    ['event' => $event->title],
                ) }}"
                @keydown.escape.window="close()"
                @keydown.tab.prevent="$refs.close.focus()"
                @click.self="close()"
                x-effect="
                    if (open) {
                        $nextTick(() => $refs.close?.focus());
                    } else if (opener) {
                        opener.focus();
                        opener = null;
                    }
                "
            >
                <button type="button" class="es-glass-chrome absolute end-4 top-4 rounded-full px-3 py-1.5 text-sm font-semibold text-navy-900 focus:outline-none focus-visible:ring-2 focus-visible:ring-coral-400 dark:text-teal-50" x-ref="close" @click="close()">{{ __(
                    \App\Constants\GalleryConstant::LABEL_CLOSE,
                ) }}</button>
                <template x-if="open && src">
                    <img :src="src" alt="{{ __(
                        \App\Constants\GalleryConstant::LABEL_PREVIEW,
                        ['event' => $event->title],
                    ) }}" class="max-h-[90vh] max-w-full rounded-es shadow-es-4">
                </template>
            </div>
        </div>
    @endif
</section>
