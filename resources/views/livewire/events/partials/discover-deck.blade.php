@php
    $event = $events->first();
    $saved = $event && in_array($event->id, $bookmarkedIds, true);
@endphp

<div class="mx-auto max-w-md">
    <x-ui.gesture-hint
        class="mb-3"
        :storage-key="\App\Constants\GestureConstant::STORAGE_HINT_DISCOVER"
        :label="__(\App\Constants\GestureConstant::LABEL_HINT_DISCOVER)"
    />

    @if ($event === null && $suggestions !== null)
        @include('livewire.events.partials.browse-empty')
    @elseif ($event === null)
        <x-ui.empty-state
            :title="__(\App\Constants\BrowseConstant::LABEL_DECK_DONE)"
            :description="__(\App\Constants\BrowseConstant::LABEL_DECK_DONE_HELP)"
        >
            @if ($hasMore)
                <x-slot:cta>
                    <button type="button" wire:click="loadMore" class="es-btn es-btn-primary">{{ __(\App\Constants\BrowseConstant::LABEL_SHOW_MORE) }}</button>
                </x-slot:cta>
            @endif
        </x-ui.empty-state>
    @else
        <div
            class="es-discover"
            x-data="discoverCard({{ $event->id }}, @js(['title' => $event->title, 'url' => route(\App\Constants\RouteConstant::EVENTS_SHOW, $event)]), @js(['save' => __(\App\Constants\BrowseConstant::LABEL_SAVE), 'skip' => __(\App\Constants\GestureConstant::LABEL_SKIP)]), {
                swipeDistance: {{ (int) \App\Constants\GestureConstant::SWIPE_DISTANCE }},
                hintKey: @js(\App\Constants\GestureConstant::STORAGE_HINT_DISCOVER),
            })"
            @pointerdown="down($event)"
            @pointermove="move($event)"
            @pointerup="up()"
            @pointercancel="up()"
        >
            <p class="es-discover-hint" x-text="hint()" aria-live="polite"></p>
            <article x-ref="card" class="es-discover-card" :style="cardStyle()">
                <x-ui.event-cover
                    :url="$event->coverImageUrl()"
                    :srcset="$event->coverImageSrcset()"
                    sizes="(min-width: 640px) 50vw, 100vw"
                    :alt="$event->title"
                />
                <div class="p-5">
                    <p class="es-chip es-chip-coral">{{ $event->category?->name }}</p>
                    <h2 class="mt-3 font-display text-2xl font-semibold text-navy-900 dark:text-teal-50">{{ $event->title }}</h2>
                    <p class="mt-2 line-clamp-3 text-sm leading-relaxed text-slate-600 dark:text-slate-300">{{ $event->description }}</p>
                    <p class="mt-3 text-xs text-slate-500 dark:text-slate-400">{{ \App\Support\DisplayTime::format($event->start_at, 'M j, Y g:i A') }} · {{ $event->venue }}</p>
                </div>
            </article>
            <div class="mt-4 grid grid-cols-2 gap-3">
                <button type="button" class="es-btn es-btn-outline" data-card-control wire:click="skipEvent({{ $event->id }})">
                    {{ __(\App\Constants\GestureConstant::LABEL_SKIP) }}
                </button>
                <button type="button" class="es-btn es-btn-primary" data-card-control wire:click="saveAndAdvance({{ $event->id }})">
                    {{ $saved ? __(\App\Constants\BrowseConstant::LABEL_SAVED) : __(\App\Constants\BrowseConstant::LABEL_SAVE) }}
                </button>
            </div>
            <div class="mt-3 flex flex-wrap gap-2" data-card-control>
                <a href="{{ route(\App\Constants\RouteConstant::EVENTS_SHOW, $event) }}" class="es-btn es-btn-ghost px-3 py-1.5 text-sm" wire:navigate>{{ __(\App\Constants\BrowseConstant::LABEL_OPEN) }}</a>
                <button type="button" class="es-btn es-btn-primary px-3 py-1.5 text-sm" wire:click="register({{ $event->id }})">{{ __(\App\Constants\BrowseConstant::LABEL_REGISTER) }}</button>
                <button type="button" class="es-btn es-btn-ghost px-3 py-1.5 text-sm" @click="shareCard()">{{ __(\App\Constants\ShowEventConstant::LABEL_SHARE) }}</button>
                <a href="{{ $calendarUrls[$event->id] ?? '#' }}" class="es-btn es-btn-ghost px-3 py-1.5 text-sm" target="_blank" rel="noopener noreferrer">{{ __(\App\Constants\ShowEventConstant::LABEL_ADD_CALENDAR) }}</a>
            </div>
        </div>
    @endif
</div>
