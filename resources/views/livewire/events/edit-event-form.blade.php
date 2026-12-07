<div class="es-page es-page-narrow">
    <x-ui.page-header
        kicker="Organizer studio"
        title="Edit event"
        :lede="'Update details for '.$event->title.'.'"
    />

    <form wire:submit="save" class="es-card es-card-pad space-y-5" enctype="multipart/form-data">
        <div class="es-field">
            <label class="es-label" for="edit-title">Title</label>
            <input id="edit-title" type="text" wire:model="title" class="es-control">
            @error('title') <p class="text-sm font-medium text-coral-600">{{ $message }}</p> @enderror
        </div>
        <div class="es-field">
            <label class="es-label" for="edit-category">Category</label>
            <select id="edit-category" wire:model="event_category_id" class="es-control">
                @foreach ($categories as $category)
                    <option value="{{ $category->id }}">{{ $category->name }}</option>
                @endforeach
            </select>
            @error('event_category_id') <p class="text-sm font-medium text-coral-600">{{ $message }}</p> @enderror
        </div>
        <div class="es-field">
            <label class="es-label" for="edit-society">{{ \App\Constants\SocietyConstant::LABEL_SOCIETY }}</label>
            <select id="edit-society" wire:model="society_id" class="es-control">
                <option value="">{{ \App\Constants\SocietyConstant::LABEL_NONE }}</option>
                @foreach ($societies as $society)
                    <option value="{{ $society->id }}">{{ $society->name }}</option>
                @endforeach
            </select>
            @error('society_id') <p class="text-sm font-medium text-coral-600">{{ $message }}</p> @enderror
        </div>
        <div class="es-field">
            <label class="es-label" for="edit-description">Description</label>
            <textarea id="edit-description" wire:model="description" rows="5" class="es-control"></textarea>
            @error('description') <p class="text-sm font-medium text-coral-600">{{ $message }}</p> @enderror
        </div>
        <div class="es-field">
            <label class="es-label" for="edit-venue">{{ \App\Constants\EventLocationConstant::LABEL_VENUE }}</label>
            <input
                id="edit-venue"
                type="text"
                wire:model="venue"
                placeholder="{{ \App\Constants\EventLocationConstant::PLACEHOLDER_VENUE }}"
                class="es-control"
            >
            <p class="mt-1 text-xs text-slate-500">{{ \App\Constants\EventLocationConstant::HINT_VENUE }}</p>
            @error('venue') <p class="text-sm font-medium text-coral-600">{{ $message }}</p> @enderror
        </div>
        <div class="es-field">
            <label class="es-label" for="edit-location">{{ \App\Constants\EventLocationConstant::LABEL_LOCATION }}</label>
            <input
                id="edit-location"
                type="text"
                wire:model.live.debounce.400ms="location"
                placeholder="{{ \App\Constants\EventLocationConstant::PLACEHOLDER_LOCATION }}"
                class="es-control"
            >
            <p class="mt-1 text-xs text-slate-500">{{ \App\Constants\EventLocationConstant::HINT_LOCATION }}</p>
            @error('location') <p class="text-sm font-medium text-coral-600">{{ $message }}</p> @enderror
        </div>
        @if ($locationLinks instanceof \App\Types\EventLocationLinks)
            <x-ui.event-location-card
                :venue="$venue"
                :location="$location"
                :links="$locationLinks"
            />
        @endif
        <div class="grid gap-4 sm:grid-cols-2">
            <div class="es-field">
                <label class="es-label" for="edit-start">Starts (UTC)</label>
                <input id="edit-start" type="datetime-local" wire:model="start_at" class="es-control">
                @error('start_at') <p class="text-sm font-medium text-coral-600">{{ $message }}</p> @enderror
            </div>
            <div class="es-field">
                <label class="es-label" for="edit-end">Ends (UTC)</label>
                <input id="edit-end" type="datetime-local" wire:model="end_at" class="es-control">
                @error('end_at') <p class="text-sm font-medium text-coral-600">{{ $message }}</p> @enderror
            </div>
        </div>
        <div class="es-field">
            <label class="es-label" for="edit-capacity">{{ \App\Constants\ShowEventConstant::LABEL_CAPACITY }}</label>
            <input id="edit-capacity" type="number" wire:model="capacity" min="1" class="es-control">
            @error('capacity') <p class="text-sm font-medium text-coral-600">{{ $message }}</p> @enderror
        </div>
        @include('livewire.events.partials.team-size-fields', ['prefix' => 'edit'])

        @include('livewire.events.partials.session-rows', ['prefix' => 'edit', 'sessions' => $sessions])

        <div class="es-card-quiet p-5">
            <h2 class="es-section-title">{{ \App\Constants\EventMediaConstant::LABEL_COVER_TITLE }}</h2>
            <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">{{ \App\Constants\EventMediaConstant::HINT_COVER_REPLACE }}</p>
            @if (filled($event->coverImageUrl()) && ! $coverImage)
                <x-ui.event-cover :url="$event->coverImageUrl()" :srcset="$event->coverImageSrcset()" sizes="(min-width: 640px) 25vw, 50vw" alt="Current cover" class="mt-4 rounded-2xl" />
            @endif
            <input type="file" wire:model="coverImage" accept="image/*" class="es-file mt-4" aria-label="{{ \App\Constants\EventMediaConstant::LABEL_COVER_TITLE }}">
            <div wire:loading wire:target="coverImage" class="mt-2 text-sm text-slate-600 dark:text-slate-300">{{ \App\Constants\EventMediaConstant::LABEL_UPLOADING_COVER }}</div>
            @error('coverImage') <p class="mt-1 text-sm font-medium text-coral-600">{{ $message }}</p> @enderror
            @if ($coverImage)
                <x-ui.event-cover :url="$coverImage->temporaryUrl()" alt="New cover preview" class="mt-4 rounded-2xl" />
            @endif
        </div>

        <div class="es-card-quiet p-5">
            <h2 class="es-section-title">{{ \App\Constants\EventMediaConstant::LABEL_GALLERY_TITLE }}</h2>
            <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">{{ \App\Constants\EventMediaConstant::HINT_GALLERY_EDIT }}</p>

            @if ($existingGallery->isNotEmpty())
                <div class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-3">
                    @foreach ($existingGallery as $media)
                        <div class="relative aspect-[4/3] overflow-hidden rounded-xl bg-slate-100 dark:bg-slate-800">
                            <img src="{{ $media->getUrl() }}" alt="Gallery" class="absolute inset-0 h-full w-full object-contain object-center">
                            <button type="button" wire:click="deleteExistingGalleryMedia({{ $media->id }})" class="absolute right-2 top-2 rounded-lg bg-navy-900/80 px-2 py-1 text-xs font-semibold text-white" wire:loading.attr="disabled" aria-label="{{ \App\Constants\EventMediaConstant::LABEL_DELETE }}">
                                {{ \App\Constants\EventMediaConstant::LABEL_DELETE }}
                            </button>
                        </div>
                    @endforeach
                </div>
            @endif

            <input type="file" wire:model="galleryImages" accept="image/*" multiple class="es-file es-file-accent mt-4" aria-label="{{ \App\Constants\EventMediaConstant::LABEL_GALLERY_TITLE }}">
            <div wire:loading wire:target="galleryImages" class="mt-2 text-sm text-slate-600 dark:text-slate-300">{{ \App\Constants\EventMediaConstant::LABEL_UPLOADING_GALLERY }}</div>
            @error('galleryImages') <p class="mt-1 text-sm font-medium text-coral-600">{{ $message }}</p> @enderror
            @error('galleryImages.*') <p class="mt-1 text-sm font-medium text-coral-600">{{ $message }}</p> @enderror

            @if (count($galleryImages) > 0)
                <div class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-3">
                    @foreach ($galleryImages as $index => $image)
                        <div class="relative aspect-[4/3] overflow-hidden rounded-xl bg-slate-100 dark:bg-slate-800">
                            <img src="{{ $image->temporaryUrl() }}" alt="New gallery preview" class="absolute inset-0 h-full w-full object-contain object-center">
                            <button type="button" wire:click="removeGalleryImage({{ $index }})" class="absolute right-2 top-2 rounded-lg bg-navy-900/80 px-2 py-1 text-xs font-semibold text-white">
                                Remove
                            </button>
                        </div>
                    @endforeach
                </div>
            @endif
        </div>

        <div class="flex justify-end gap-3">
            <a href="{{ route(\App\Constants\RouteConstant::EVENTS_SHOW, $event) }}" class="es-btn es-btn-outline" wire:navigate>Cancel</a>
            <button type="submit" class="es-btn es-btn-primary" wire:loading.attr="disabled">
                <span wire:loading.remove>Save changes</span>
                <span wire:loading>Saving…</span>
            </button>
        </div>
    </form>
</div>
