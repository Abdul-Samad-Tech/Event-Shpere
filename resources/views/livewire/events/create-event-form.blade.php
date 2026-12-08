<div class="es-page es-page-narrow">
    <x-ui.page-header
        kicker="Organizer studio"
        :title="\App\Constants\UiConstant::LABEL_CREATE_EVENT"
        lede="Submit for approval — status starts as pending."
    />

    <div class="es-wizard" aria-label="Event creation steps">
        @foreach ([1 => 'Basics', 2 => 'Schedule', 3 => 'Media', 4 => 'Review'] as $n => $label)
            <div @class([
                'es-wizard-step',
                'is-active' => $step === $n,
                'is-done' => $step > $n,
            ])>
                {{ $n }}. {{ $label }}
            </div>
        @endforeach
    </div>

    <form wire:submit="{{ $step === \App\Constants\UiConstant::WIZARD_STEP_REVIEW ? 'submit' : 'nextStep' }}" class="es-card es-card-pad mt-8 space-y-5" enctype="multipart/form-data">
        @if ($step === \App\Constants\UiConstant::WIZARD_STEP_BASICS)
            <div class="es-field">
                <label class="es-label" for="create-title">Title</label>
                <input id="create-title" type="text" wire:model="title" class="es-control">
                @error('title') <p class="text-sm font-medium text-coral-600">{{ $message }}</p> @enderror
            </div>
            <div class="es-field">
                <label class="es-label" for="create-category">Category</label>
                <select id="create-category" wire:model.live="event_category_id" class="es-control">
                    <option value="">Select category</option>
                    @foreach ($categories as $category)
                        <option value="{{ $category->id }}">{{ $category->name }}</option>
                    @endforeach
                </select>
                @error('event_category_id') <p class="text-sm font-medium text-coral-600">{{ $message }}</p> @enderror
            </div>
            <div class="es-field">
                <label class="es-label" for="create-society">{{ \App\Constants\SocietyConstant::LABEL_SOCIETY }}</label>
                <select id="create-society" wire:model="society_id" class="es-control">
                    <option value="">{{ \App\Constants\SocietyConstant::LABEL_NONE }}</option>
                    @foreach ($societies as $society)
                        <option value="{{ $society->id }}">{{ $society->name }}</option>
                    @endforeach
                </select>
                @error('society_id') <p class="text-sm font-medium text-coral-600">{{ $message }}</p> @enderror
            </div>
            <div class="es-field">
                <div class="flex flex-wrap items-center justify-between gap-2">
                    <label class="es-label mb-0" for="create-description">Description</label>
                    <div class="flex flex-wrap items-center gap-2">
                        <button
                            type="button"
                            class="es-btn es-btn-outline py-1.5 text-xs focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-coral-500"
                            wire:click="draftDescription"
                            wire:loading.attr="disabled"
                            wire:target="draftDescription"
                        >
                            <span wire:loading.remove wire:target="draftDescription">{{ \App\Constants\AiConstant::LABEL_WRITE_DESCRIPTION }}</span>
                            <span wire:loading wire:target="draftDescription">{{ \App\Constants\AiConstant::LABEL_WRITING }}</span>
                        </button>
                        <button
                            type="button"
                            class="es-btn es-btn-outline py-1.5 text-xs focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-coral-500"
                            wire:click="assistCopilot"
                            wire:loading.attr="disabled"
                            wire:target="assistCopilot"
                        >
                            <span wire:loading.remove wire:target="assistCopilot">{{ \App\Constants\AiConstant::LABEL_AI_ASSIST }}</span>
                            <span wire:loading wire:target="assistCopilot">{{ \App\Constants\AiConstant::LABEL_COPILOT_WORKING }}</span>
                        </button>
                    </div>
                </div>
                <textarea id="create-description" wire:model="description" rows="5" class="es-control"></textarea>
                @error('description') <p class="text-sm font-medium text-coral-600">{{ $message }}</p> @enderror
                @if ($assistantError !== '')
                    <p class="text-sm font-medium text-coral-600" role="status">{{ $assistantError }}</p>
                @endif
                @if ($assistantNotice !== '')
                    <p class="text-sm text-teal-700 dark:text-teal-300" role="status">{{ $assistantNotice }}</p>
                @endif
            </div>
            @if ($copilotGenerated)
                <div class="es-field rounded-xl border border-teal-800/15 bg-teal-50/60 p-4 dark:border-teal-300/15 dark:bg-teal-950/30">
                    <div class="es-field">
                        <label class="es-label" for="copilot-tagline">{{ \App\Constants\AiConstant::LABEL_TAGLINE }}</label>
                        <input id="copilot-tagline" type="text" wire:model="copilotTagline" maxlength="80" class="es-control" dir="ltr">
                    </div>
                    <div class="es-field">
                        <label class="es-label" for="copilot-whatsapp">{{ \App\Constants\AiConstant::LABEL_WHATSAPP_CAPTION }}</label>
                        <textarea id="copilot-whatsapp" wire:model="copilotWhatsapp" rows="2" class="es-control" dir="ltr"></textarea>
                    </div>
                    <div class="es-field">
                        <label class="es-label" for="copilot-hashtags">{{ \App\Constants\AiConstant::LABEL_HASHTAGS }}</label>
                        <input id="copilot-hashtags" type="text" wire:model="copilotHashtags" class="es-control" dir="ltr">
                    </div>
                    <div class="es-field">
                        <label class="es-label" for="copilot-urdu">{{ \App\Constants\AiConstant::LABEL_DESCRIPTION_URDU }}</label>
                        <textarea id="copilot-urdu" wire:model="copilotDescriptionUrdu" rows="3" class="es-control" dir="rtl"></textarea>
                    </div>
                </div>
            @endif
        @endif

        @if ($step === \App\Constants\UiConstant::WIZARD_STEP_SCHEDULE)
            <div class="es-field">
                <label class="es-label" for="create-venue">{{ \App\Constants\EventLocationConstant::LABEL_VENUE }}</label>
                <input
                    id="create-venue"
                    type="text"
                    wire:model="venue"
                    placeholder="{{ \App\Constants\EventLocationConstant::PLACEHOLDER_VENUE }}"
                    class="es-control"
                >
                <p class="mt-1 text-xs text-slate-500">{{ \App\Constants\EventLocationConstant::HINT_VENUE }}</p>
                @error('venue') <p class="text-sm font-medium text-coral-600">{{ $message }}</p> @enderror
            </div>
            <div class="es-field">
                <label class="es-label" for="create-location">{{ \App\Constants\EventLocationConstant::LABEL_LOCATION }}</label>
                <input
                    id="create-location"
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
                    <label class="es-label" for="create-start">Starts (UTC)</label>
                    <input id="create-start" type="datetime-local" wire:model="start_at" class="es-control">
                    @error('start_at') <p class="text-sm font-medium text-coral-600">{{ $message }}</p> @enderror
                </div>
                <div class="es-field">
                    <label class="es-label" for="create-end">Ends (UTC)</label>
                    <input id="create-end" type="datetime-local" wire:model="end_at" class="es-control">
                    @error('end_at') <p class="text-sm font-medium text-coral-600">{{ $message }}</p> @enderror
                </div>
            </div>
            <div class="es-field">
                <x-ui.capacity-dial :advice="$advice" wire:model.live="capacity" />
                @error('capacity') <p class="text-sm font-medium text-coral-600">{{ $message }}</p> @enderror
            </div>
            @include('livewire.events.partials.team-size-fields', ['prefix' => 'create'])
            @include('livewire.events.partials.session-rows', ['prefix' => 'create', 'sessions' => $sessions])
        @endif

        @if ($step === \App\Constants\UiConstant::WIZARD_STEP_MEDIA)
            <div class="es-card-quiet p-5">
                <h2 class="es-section-title">{{ \App\Constants\EventMediaConstant::LABEL_COVER_TITLE }}</h2>
                <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">{{ \App\Constants\EventMediaConstant::HINT_COVER }}</p>
                <input type="file" wire:model="coverImage" accept="image/*" class="es-file mt-4" aria-label="{{ \App\Constants\EventMediaConstant::LABEL_COVER_TITLE }}">
                <div wire:loading wire:target="coverImage" class="mt-2 text-sm text-slate-600 dark:text-slate-300">{{ \App\Constants\EventMediaConstant::LABEL_UPLOADING_COVER }}</div>
                @error('coverImage') <p class="mt-1 text-sm font-medium text-coral-600">{{ $message }}</p> @enderror
                @if ($coverImage)
                    <x-ui.event-cover :url="$coverImage->temporaryUrl()" alt="Cover preview" class="mt-4 rounded-2xl" />
                @endif
            </div>

            <div class="es-card-quiet p-5">
                <h2 class="es-section-title">{{ \App\Constants\EventMediaConstant::LABEL_GALLERY_TITLE }}</h2>
                <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">{{ \App\Constants\EventMediaConstant::HINT_GALLERY }}</p>
                <input type="file" wire:model="galleryImages" accept="image/*" multiple class="es-file es-file-accent mt-4" aria-label="{{ \App\Constants\EventMediaConstant::LABEL_GALLERY_TITLE }}">
                <div wire:loading wire:target="galleryImages" class="mt-2 text-sm text-slate-600 dark:text-slate-300">{{ \App\Constants\EventMediaConstant::LABEL_UPLOADING_GALLERY }}</div>
                @error('galleryImages') <p class="mt-1 text-sm font-medium text-coral-600">{{ $message }}</p> @enderror
                @error('galleryImages.*') <p class="mt-1 text-sm font-medium text-coral-600">{{ $message }}</p> @enderror

                @if (count($galleryImages) > 0)
                    <div class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-3">
                        @foreach ($galleryImages as $index => $image)
                            <div class="relative aspect-[4/3] overflow-hidden rounded-xl bg-slate-100 dark:bg-slate-800">
                                <img src="{{ $image->temporaryUrl() }}" alt="Gallery preview" class="absolute inset-0 h-full w-full object-contain object-center">
                                <button type="button" wire:click="removeGalleryImage({{ $index }})" class="absolute right-2 top-2 rounded-lg bg-navy-900/80 px-2 py-1 text-xs font-semibold text-white">
                                    Remove
                                </button>
                            </div>
                        @endforeach
                    </div>
                @endif
            </div>
        @endif

        @if ($step === \App\Constants\UiConstant::WIZARD_STEP_REVIEW)
            <dl class="es-meta-grid">
                <div class="es-meta-item"><dt>Title</dt><dd>{{ $title }}</dd></div>
                <div class="es-meta-item"><dt>Category</dt><dd>{{ $selectedCategory?->name }}</dd></div>
                <div class="es-meta-item"><dt>{{ \App\Constants\SocietyConstant::LABEL_SOCIETY }}</dt><dd>{{ $selectedSociety?->name ?? \App\Constants\SocietyConstant::LABEL_NONE }}</dd></div>
                <div class="es-meta-item sm:col-span-2"><dt>Description</dt><dd>{{ $description }}</dd></div>
                <div class="es-meta-item"><dt>{{ \App\Constants\EventLocationConstant::LABEL_VENUE }}</dt><dd>{{ $venue }}</dd></div>
                <div class="es-meta-item"><dt>{{ \App\Constants\EventLocationConstant::LABEL_LOCATION }}</dt><dd>{{ $location }}</dd></div>
                <div class="es-meta-item"><dt>Schedule</dt><dd>{{ $start_at }} → {{ $end_at }} UTC</dd></div>
                <div class="es-meta-item"><dt>Capacity</dt><dd>{{ $capacity }}</dd></div>
                <div class="es-meta-item"><dt>{{ \App\Constants\TeamConstant::LABEL_TEAM_SIZE }}</dt><dd>{{ \App\Constants\TeamConstant::sizeLabel($team_size_min === '' ? null : (int) $team_size_min, $team_size_max === '' ? null : (int) $team_size_max) }}</dd></div>
                <div class="es-meta-item sm:col-span-2">
                    <dt>{{ \App\Constants\SessionConstant::LABEL_SESSIONS }}</dt>
                    <dd>
                        @forelse ($sessions as $session)
                            <span class="block">{{ $session['title'] }}</span>
                        @empty
                            {{ \App\Constants\SessionConstant::LABEL_EMPTY }}
                        @endforelse
                    </dd>
                </div>
                <div class="es-meta-item"><dt>Cover image</dt><dd>{{ $coverImage ? 'Selected' : 'None' }}</dd></div>
                <div class="es-meta-item"><dt>Gallery images</dt><dd>{{ count($galleryImages) }} file(s)</dd></div>
                <div class="es-meta-item"><dt>Status</dt><dd class="capitalize">{{ \App\Enums\EventStatus::Pending->value }}</dd></div>
            </dl>
        @endif

        <div class="flex items-center justify-between pt-2">
            @if ($step > \App\Constants\UiConstant::WIZARD_STEP_BASICS)
                <button type="button" wire:click="previousStep" class="es-btn es-btn-outline">Back</button>
            @else
                <span></span>
            @endif

            <x-ui.tactile-button wire:loading.attr="disabled" wire:target="nextStep,submit">
                <span wire:loading.remove wire:target="nextStep,submit">
                    {{ $step === \App\Constants\UiConstant::WIZARD_STEP_REVIEW ? 'Submit event' : 'Continue' }}
                </span>
                <span wire:loading wire:target="nextStep,submit">Saving…</span>
            </x-ui.tactile-button>
        </div>
    </form>
</div>
