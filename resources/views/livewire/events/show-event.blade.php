<div
    class="es-page es-show-page"
    x-data="eventTabs(@js(in_array(request('tab'), \App\Constants\ShowEventConstant::TABS, true) ? request('tab') : \App\Constants\ShowEventConstant::TAB_OVERVIEW), @js(\App\Constants\ShowEventConstant::TABS), {{ (int) \App\Constants\GestureConstant::SWIPE_TAB_PX }}, { hintKey: @js(\App\Constants\GestureConstant::STORAGE_HINT_SWIPE_TABS) })"
>
    <livewire:events.live-event-board :event="$event" :key="'live-board-'.$event->id" />
    <section class="es-show-hero" x-data="coverParallax()">
        <div class="es-show-hero-media" :style="offsetStyle()">
            <x-ui.event-cover
                :url="$event->coverImageUrl()"
                :alt="$event->title"
                :eager="true"
                ratio="h-full min-h-full"
                class="rounded-none"
            />
        </div>
        <div class="es-show-hero-shade" aria-hidden="true"></div>
        <div class="es-show-hero-copy">
            <p class="es-chip es-chip-coral">{{ $event->category?->name }}</p>
            <h1 class="es-show-hero-title">{{ $event->title }}</h1>
            @if ($event->society)
                <a href="{{ route(\App\Constants\RouteConstant::SOCIETIES_SHOW, $event->society) }}" class="es-show-society" wire:navigate>{{ $event->society->name }}</a>
            @endif
        </div>
    </section>

    <div class="mt-4 flex flex-wrap items-center gap-2">
        <div
            class="relative"
            x-data="eventShare(@js($shareUrl), @js($shareTitle), @js($shareText), @js(__(\App\Constants\ShowEventConstant::LABEL_LINK_COPIED)))"
            x-effect="if (open) $nextTick(() => $root.querySelector('[role=menuitem]')?.focus())"
            @keydown="esMenuKey($event)"
            @click.outside="open = false"
        >
            <button
                type="button"
                class="es-btn es-btn-outline"
                @click="share()"
                :aria-expanded="open ? 'true' : 'false'"
                aria-haspopup="menu"
            >{{ __(\App\Constants\ShowEventConstant::LABEL_SHARE) }}</button>
            <div
                x-show="open"
                x-cloak
                class="es-show-menu"
                role="menu"
            >
                <button type="button" class="es-show-menu-item" role="menuitem" @click="copy()">{{ __(\App\Constants\ShowEventConstant::LABEL_COPY_LINK) }}</button>
                <a class="es-show-menu-item" role="menuitem" href="{{ $shareMailtoUrl }}">{{ __(\App\Constants\MailtoConstant::LABEL_SHARE_EMAIL) }}</a>
                <a class="es-show-menu-item" role="menuitem" href="{{ $shareGmailUrl }}" target="_blank" rel="noopener noreferrer">{{ __(\App\Constants\MailtoConstant::LABEL_OPEN_GMAIL) }}</a>
                <a class="es-show-menu-item" role="menuitem" href="{{ $shareXUrl }}" target="_blank" rel="noopener noreferrer">{{ __(\App\Constants\ShowEventConstant::LABEL_SHARE_X) }}</a>
                <a class="es-show-menu-item" role="menuitem" href="{{ $shareFacebookUrl }}" target="_blank" rel="noopener noreferrer">{{ __(\App\Constants\ShowEventConstant::LABEL_SHARE_FACEBOOK) }}</a>
            </div>
        </div>

        <div class="relative" x-data="{ open: false }" x-effect="if (open) $nextTick(() => $root.querySelector('[role=menuitem]')?.focus())" @keydown="esMenuKey($event)" @click.outside="open = false">
            <button
                type="button"
                class="es-btn es-btn-outline"
                @click="open = !open"
                :aria-expanded="open ? 'true' : 'false'"
                aria-haspopup="menu"
            >{{ __(\App\Constants\ShowEventConstant::LABEL_ADD_CALENDAR) }}</button>
            <div x-show="open" x-cloak class="es-show-menu" role="menu">
                <a class="es-show-menu-item" role="menuitem" href="{{ $calendarUrl }}" target="_blank" rel="noopener noreferrer">{{ __(\App\Constants\ShowEventConstant::LABEL_GOOGLE) }}</a>
                <a class="es-show-menu-item" role="menuitem" href="{{ $calendarAppleUrl }}">{{ __(\App\Constants\ShowEventConstant::LABEL_APPLE) }}</a>
                <a class="es-show-menu-item" role="menuitem" href="{{ $calendarIcsUrl }}">{{ __(\App\Constants\ShowEventConstant::LABEL_ICS) }}</a>
            </div>
        </div>
    </div>

    @if (filled($fitReason))
        <div class="es-fit mt-4">
            <p class="es-chip es-chip-coral">{{ __(\App\Constants\ShowEventConstant::LABEL_WHY_FITS) }}</p>
            <p class="es-fit-reason">{{ $fitReason }}</p>
        </div>
    @endif

    <section class="es-going mt-4" aria-label="{{ __(\App\Constants\ShowEventConstant::LABEL_GOING) }}">
        <h2 class="es-going-title">{{ __(\App\Constants\ShowEventConstant::LABEL_GOING) }}</h2>
        @if ($going['people']->isEmpty())
            <p class="es-going-empty">{{ __(\App\Constants\ShowEventConstant::LABEL_GOING_EMPTY) }}</p>
        @else
            <ul class="es-going-stack">
                @foreach ($going['people'] as $person)
                    <li>
                        @if (filled($person->avatarUrl()))
                            <img
                                src="{{ $person->avatarUrl() }}"
                                alt="{{ $person->name }}"
                                class="es-going-avatar"
                                width="40"
                                height="40"
                            >
                        @else
                            <span class="es-going-avatar" aria-hidden="true">{{ $person->initials() }}</span>
                            <span class="sr-only">{{ $person->name }}</span>
                        @endif
                    </li>
                @endforeach
                @if ($going['extra'] > 0)
                    <li><span class="es-going-avatar es-going-more">+{{ $going['extra'] }}</span></li>
                @endif
            </ul>
        @endif
    </section>

    <div class="mt-8 grid gap-10 lg:grid-cols-[minmax(0,1.4fr)_minmax(0,0.8fr)]">
        <div
            class="es-show-panels min-w-0"
            @pointerdown="swipeStart($event)"
            @pointerup="swipeEnd($event)"
            @pointercancel="swipe = null"
        >
            <x-ui.gesture-hint
                class="es-show-swipe-hint"
                :storage-key="\App\Constants\GestureConstant::STORAGE_HINT_SWIPE_TABS"
                :label="__(\App\Constants\GestureConstant::LABEL_HINT_SWIPE_TABS)"
            />
            <div class="es-show-tabs" role="tablist" aria-label="{{ $event->title }}" @keydown.right.prevent="moveTab(1)" @keydown.left.prevent="moveTab(-1)">
                @foreach ([
                    \App\Constants\ShowEventConstant::TAB_OVERVIEW => __(\App\Constants\ShowEventConstant::LABEL_OVERVIEW),
                    \App\Constants\ShowEventConstant::TAB_AGENDA => __(\App\Constants\SessionConstant::LABEL_AGENDA),
                    \App\Constants\ShowEventConstant::TAB_VENUE => __(\App\Constants\EventLocationConstant::LABEL_VENUE),
                    \App\Constants\ShowEventConstant::TAB_GALLERY => __(\App\Constants\ShowEventConstant::LABEL_GALLERY),
                    \App\Constants\ShowEventConstant::TAB_FEEDBACK => __(\App\Constants\ShowEventConstant::LABEL_FEEDBACK),
                ] as $name => $label)
                    <button
                        type="button"
                        class="es-show-tab"
                        role="tab"
                        id="tab-{{ $name }}"
                        :aria-selected="tab === @js($name) ? 'true' : 'false'"
                        :tabindex="tab === @js($name) ? 0 : -1"
                        aria-controls="panel-{{ $name }}"
                        @click="tab = @js($name)"
                    >{{ $label }}</button>
                @endforeach
            </div>

            <div
                id="panel-{{ \App\Constants\ShowEventConstant::TAB_OVERVIEW }}"
                role="tabpanel"
                aria-labelledby="tab-{{ \App\Constants\ShowEventConstant::TAB_OVERVIEW }}"
                x-show="tab === @js(\App\Constants\ShowEventConstant::TAB_OVERVIEW)"
                x-cloak
            >
                <p class="mt-6 max-w-3xl text-base leading-relaxed text-slate-600 dark:text-slate-300">{{ $event->description }}</p>

                <livewire:events.event-faq-assistant :event="$event" :key="'faq-'.$event->id" />

                <dl class="es-meta-grid mt-8">
                    <div class="es-meta-item">
                        <dt>{{ __(\App\Constants\ShowEventConstant::LABEL_WHEN) }}</dt>
                        <dd>
                            {{ \App\Support\DisplayTime::format($event->start_at, 'M j, Y g:i A') }}
                            –
                            {{ \App\Support\DisplayTime::format($event->end_at, 'g:i A') }}
                            {{ \App\Support\DisplayTime::abbreviation($event->start_at) }}
                            · <x-ui.relative-time :at="$event->start_at" />
                        </dd>
                    </div>
                    <div class="es-meta-item">
                        <dt>{{ __(\App\Constants\EventLocationConstant::LABEL_VENUE) }}</dt>
                        <dd>{{ $event->venue }}</dd>
                    </div>
                    @if (filled($event->location))
                        <div class="es-meta-item">
                            <dt>{{ __(\App\Constants\EventLocationConstant::LABEL_LOCATION) }}</dt>
                            <dd>{{ $event->location }}</dd>
                        </div>
                    @endif
                    <div class="es-meta-item">
                        <dt>{{ __(\App\Constants\ShowEventConstant::LABEL_CAPACITY) }}</dt>
                        <dd>{{ $event->capacity }} {{ __(\App\Constants\ShowEventConstant::LABEL_SEATS_UNIT) }}</dd>
                    </div>
                    <div class="es-meta-item">
                        <dt>{{ __(\App\Constants\ShowEventConstant::LABEL_ORGANIZER) }}</dt>
                        <dd>
                            <span>{{ $event->organizer?->name }}</span>
                            @if (filled($organizerGmailUrl) && filled($organizerMailtoUrl))
                                <a
                                    href="{{ $organizerGmailUrl }}"
                                    target="_blank"
                                    rel="noopener noreferrer"
                                    class="mt-1 block text-coral-700 transition hover:text-coral-800 focus:outline-none focus-visible:ring-2 focus-visible:ring-coral-400 dark:text-coral-300"
                                >
                                    {{ $event->organizer->email }}
                                </a>
                                <a
                                    href="{{ $organizerMailtoUrl }}"
                                    class="mt-1 block text-xs text-slate-500 hover:text-coral-600 focus:outline-none focus-visible:ring-2 focus-visible:ring-coral-400"
                                >
                                    {{ __(\App\Constants\MailtoConstant::LABEL_EMAIL_APP) }}
                                </a>
                            @endif
                        </dd>
                    </div>
                </dl>

                <livewire:events.event-announcement-form :event="$event" :key="'announcements-'.$event->id" />
            </div>

            <div
                id="panel-{{ \App\Constants\ShowEventConstant::TAB_AGENDA }}"
                role="tabpanel"
                aria-labelledby="tab-{{ \App\Constants\ShowEventConstant::TAB_AGENDA }}"
                x-show="tab === @js(\App\Constants\ShowEventConstant::TAB_AGENDA)"
                x-cloak
            >
                <section class="es-section">
                    <livewire:events.event-agenda :event="$event" :key="'agenda-'.$event->id" />
                </section>
            </div>

            <div
                id="panel-{{ \App\Constants\ShowEventConstant::TAB_VENUE }}"
                role="tabpanel"
                aria-labelledby="tab-{{ \App\Constants\ShowEventConstant::TAB_VENUE }}"
                x-show="tab === @js(\App\Constants\ShowEventConstant::TAB_VENUE)"
                x-cloak
            >
                @if ($locationLinks instanceof \App\Types\EventLocationLinks)
                    <section class="es-section">
                        <x-ui.event-location-card
                            :venue="$event->venue"
                            :location="$event->location"
                            :links="$locationLinks"
                        />
                    </section>
                @endif

                <section class="es-section">
                    <livewire:events.venue-floor-plan lazy="{{ \App\Constants\SkeletonConstant::LAZY_ON_LOAD }}" :event="$event" :key="'venue-'.$event->id" />
                </section>
            </div>

            <div
                id="panel-{{ \App\Constants\ShowEventConstant::TAB_GALLERY }}"
                role="tabpanel"
                aria-labelledby="tab-{{ \App\Constants\ShowEventConstant::TAB_GALLERY }}"
                x-show="tab === @js(\App\Constants\ShowEventConstant::TAB_GALLERY)"
                x-cloak
            >
                <section class="es-section">
                    <livewire:events.event-gallery lazy="{{ \App\Constants\SkeletonConstant::LAZY_ON_LOAD }}" :event="$event" :key="'gallery-'.$event->id" />
                </section>
            </div>

            <div
                id="panel-{{ \App\Constants\ShowEventConstant::TAB_FEEDBACK }}"
                role="tabpanel"
                aria-labelledby="tab-{{ \App\Constants\ShowEventConstant::TAB_FEEDBACK }}"
                x-show="tab === @js(\App\Constants\ShowEventConstant::TAB_FEEDBACK)"
                x-cloak
            >
                <section class="es-section space-y-6">
                    <livewire:events.event-recap-card lazy="{{ \App\Constants\SkeletonConstant::LAZY_ON_LOAD }}" :event="$event" :key="'recap-'.$event->id" />
                    <livewire:feedback.feedback-form lazy="{{ \App\Constants\SkeletonConstant::LAZY_ON_LOAD }}" :event="$event" :key="'feedback-'.$event->id" />
                </section>
            </div>
        </div>

        <aside class="es-bento es-bento-side min-w-0 lg:sticky lg:top-24 lg:self-start" x-stagger>
            <x-ui.bento-card span="wide">
                <livewire:analytics.live-event-pulse lazy="{{ \App\Constants\SkeletonConstant::LAZY_ON_LOAD }}" :event="$event" :key="'pulse-'.$event->id" />
            </x-ui.bento-card>
            <x-ui.bento-card>
                <livewire:registration.register-button :event="$event" :key="'register-'.$event->id" />
            </x-ui.bento-card>

            @auth
                @if ((int) $event->organizer_id === (int) auth()->id() || auth()->user()->hasRole(\App\Constants\RoleConstant::ROLE_ADMIN))
                    <x-ui.bento-card class="p-5">
                        <p class="es-kicker">Organizer tools</p>
                        <div class="mt-4 flex flex-col gap-2">
                            <a href="{{ route(\App\Constants\RouteConstant::EVENTS_EDIT, $event) }}" class="es-btn es-btn-outline w-full justify-start" wire:navigate>Edit event</a>
                            <a href="{{ route(\App\Constants\RouteConstant::EVENTS_SCAN, $event) }}" class="es-btn es-btn-outline w-full justify-start" wire:navigate>QR scanner</a>
                            <a href="{{ route(\App\Constants\RouteConstant::EVENTS_CHECKIN, $event) }}" class="es-btn es-btn-outline w-full justify-start" wire:navigate>Check-in list</a>
                        </div>
                    </x-ui.bento-card>
                @endif
            @endauth
        </aside>
    </div>

    @if ($relatedEvents->isNotEmpty())
        <section class="es-show-related" aria-label="{{ __(\App\Constants\ShowEventConstant::LABEL_RELATED) }}">
            <h2 class="es-section-title">{{ __(\App\Constants\ShowEventConstant::LABEL_RELATED) }}</h2>
            <ul class="es-show-related-list">
                @foreach ($relatedEvents as $related)
                    <li>
                        <a href="{{ route(\App\Constants\RouteConstant::EVENTS_SHOW, $related) }}" wire:navigate>
                            <span>{{ $related->title }}</span>
                            <span class="es-show-related-when">
                                {{ \App\Support\DisplayTime::format($related->start_at, 'M j, g:i A') }}
                            </span>
                        </a>
                    </li>
                @endforeach
            </ul>
        </section>
    @endif
</div>
