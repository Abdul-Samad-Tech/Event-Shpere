<div class="es-card es-card-pad mt-8">
    <h2 class="es-section-title">{{ $heading }}</h2>

    @if ($flashMessage !== '')
        <p class="mt-3 rounded-2xl bg-teal-50 px-4 py-3 text-sm font-medium text-teal-800 dark:bg-teal-950/40 dark:text-teal-200" role="status">{{ $flashMessage }}</p>
    @endif

    <div class="mt-4 space-y-3">
        @forelse ($announcements as $announcement)
            <article class="rounded-2xl border border-teal-900/10 px-4 py-3 dark:border-white/10">
                <p class="text-sm leading-relaxed text-slate-700 dark:text-slate-200">{{ $announcement->body }}</p>
                <p class="mt-2 text-xs text-slate-500">
                    {{ $announcement->author?->name }}
                    · <x-ui.relative-time :at="$announcement->created_at" />
                </p>
            </article>
        @empty
            <p class="text-sm text-slate-500">{{ $emptyLabel }}</p>
        @endforelse
    </div>

    @if ($canPost)
        <form wire:submit="post" class="mt-5">
            <label class="es-label" for="announcement-body-{{ $event->id }}">{{ $postLabel }}</label>
            <textarea
                id="announcement-body-{{ $event->id }}"
                wire:model="body"
                maxlength="{{ $maxBody }}"
                rows="3"
                class="es-input mt-2 w-full"
                placeholder="{{ $placeholder }}"
            ></textarea>
            @error('body') <p class="mt-1 text-sm font-medium text-coral-600">{{ $message }}</p> @enderror
            <button type="submit" class="es-btn es-btn-primary mt-3" wire:loading.attr="disabled" wire:target="post">
                <span wire:loading.remove wire:target="post">{{ $postLabel }}</span>
                <span wire:loading wire:target="post">{{ \App\Constants\AnnouncementConstant::LABEL_SENDING }}</span>
            </button>
        </form>
    @endif
</div>
