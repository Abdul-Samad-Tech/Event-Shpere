<x-ui.empty-state
    :title="$hasFilters ? __(\App\Constants\BrowseConstant::LABEL_EMPTY_FILTERS) : __(\App\Constants\BrowseConstant::LABEL_EMPTY_NONE)"
    :description="$hasFilters ? __(\App\Constants\BrowseConstant::LABEL_EMPTY_FILTERS_HELP) : __(\App\Constants\BrowseConstant::LABEL_EMPTY_NONE_HELP)"
    :cta-href="$hasFilters ? null : $emptyCtaHref"
    :cta-label="$hasFilters ? null : $emptyCtaLabel"
    :illustration="$hasFilters ? null : 'search'"
>
    <x-slot:icon>
        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M8 7V3m8 4V3M4 11h16M5 21h14a2 2 0 002-2V9H3v10a2 2 0 002 2z" />
        </svg>
    </x-slot:icon>
    @if ($hasFilters)
        <x-slot:cta>
            <div class="es-browse-suggest">
                @if ($suggestions !== null && $suggestions['date_events']->isNotEmpty())
                    <div>
                        <p class="es-browse-suggest-label">{{ __(\App\Constants\BrowseConstant::LABEL_SUGGEST_DATE) }}</p>
                        <ul class="es-browse-suggest-list">
                            @foreach ($suggestions['date_events'] as $suggestion)
                                <li>
                                    <a href="{{ route(\App\Constants\RouteConstant::EVENTS_SHOW, $suggestion) }}" wire:navigate class="es-browse-suggest-link">{{ $suggestion->title }}</a>
                                </li>
                            @endforeach
                        </ul>
                        <button type="button" wire:click="relax('{{ \App\Constants\BrowseConstant::RELAX_DATE }}')" class="es-btn es-btn-outline">{{ __(\App\Constants\BrowseConstant::LABEL_RELAX_DATE) }}</button>
                    </div>
                @endif
                @if ($suggestions !== null && $suggestions['category'] !== null)
                    <div>
                        <p class="es-browse-suggest-label">{{ __(\App\Constants\BrowseConstant::LABEL_SUGGEST_CATEGORY) }}</p>
                        @if ($suggestions['category_events']->isNotEmpty())
                            <ul class="es-browse-suggest-list">
                                @foreach ($suggestions['category_events'] as $suggestion)
                                    <li>
                                        <a href="{{ route(\App\Constants\RouteConstant::EVENTS_SHOW, $suggestion) }}" wire:navigate class="es-browse-suggest-link">{{ $suggestion->title }}</a>
                                    </li>
                                @endforeach
                            </ul>
                        @endif
                        <button type="button" wire:click="applyCategory({{ $suggestions['category']['id'] }})" class="es-btn es-btn-outline">{{ __(\App\Constants\BrowseConstant::LABEL_TRY_CATEGORY, ['category' => $suggestions['category']['name']]) }}</button>
                    </div>
                @endif
                @if ($suggestions !== null && $suggestions['relax_seats'])
                    <button type="button" wire:click="relax('{{ \App\Constants\BrowseConstant::RELAX_SEATS }}')" class="es-btn es-btn-outline">{{ __(\App\Constants\BrowseConstant::LABEL_RELAX_SEATS) }}</button>
                @endif
                @if ($suggestions !== null && $suggestions['relax_saved'])
                    <button type="button" wire:click="relax('{{ \App\Constants\BrowseConstant::RELAX_SAVED }}')" class="es-btn es-btn-outline">{{ __(\App\Constants\BrowseConstant::LABEL_RELAX_SAVED) }}</button>
                @endif
                @if ($suggestions !== null && $suggestions['relax_interests'])
                    <button type="button" wire:click="relax('{{ \App\Constants\BrowseConstant::RELAX_INTERESTS }}')" class="es-btn es-btn-outline">{{ __(\App\Constants\BrowseConstant::LABEL_RELAX_INTERESTS) }}</button>
                @endif
                @if ($suggestions !== null && $suggestions['pick_interests'] && auth()->check())
                    <a href="{{ route(\App\Constants\RouteConstant::ONBOARDING) }}" wire:navigate class="es-btn es-btn-outline">{{ __(\App\Constants\BrowseConstant::LABEL_PICK_INTERESTS) }}</a>
                @endif
                <button type="button" wire:click="clearFilters" class="es-btn es-btn-ghost">{{ __(\App\Constants\BrowseConstant::LABEL_CLEAR) }}</button>
            </div>
        </x-slot:cta>
    @endif
</x-ui.empty-state>
