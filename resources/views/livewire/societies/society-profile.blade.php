<div class="es-page es-society">
    <x-ui.bento-grid>
        <x-ui.bento-card size="hero" class="es-society-hero p-5">
            <div class="es-society-identity">
                @if ($society->logoUrl())
                    <img src="{{ $society->logoUrl() }}" alt="" class="es-society-logo" width="72" height="72">
                @else
                    <span class="es-society-logo es-society-mark" aria-hidden="true">{{ $society->initials() }}</span>
                @endif
                <div class="min-w-0">
                    <p class="es-society-kicker">{{ __(\App\Constants\SocietyConstant::LABEL_SOCIETY) }}</p>
                    <h1 class="es-society-title">{{ $society->name }}</h1>
                    @if ($society->owner)
                        <p class="es-society-owner">{{ $society->owner->name }}</p>
                    @endif
                </div>
            </div>
            <p class="es-society-count">
                <span class="es-society-count-num">{{ (int) $society->followers_count }}</span>
                {{ __(\App\Constants\SocietyConstant::LABEL_FOLLOWERS) }}
            </p>
            @guest
                <a href="{{ route(\App\Constants\RouteConstant::LOGIN) }}" class="es-btn es-btn-primary" wire:navigate>{{ __(\App\Constants\SocietyConstant::LABEL_FOLLOW) }}</a>
            @else
                <button
                    type="button"
                    class="es-btn {{ $following ? 'es-btn-outline' : 'es-btn-primary' }}"
                    wire:click="toggleFollow"
                    aria-pressed="{{ $following ? 'true' : 'false' }}"
                >{{ __($following ? \App\Constants\SocietyConstant::LABEL_FOLLOWING : \App\Constants\SocietyConstant::LABEL_FOLLOW) }}</button>
            @endguest
        </x-ui.bento-card>

        <x-ui.bento-card size="wide" class="es-society-card p-5">
            <h2 class="es-section-title">{{ __(\App\Constants\SocietyConstant::LABEL_ABOUT) }}</h2>
            <p class="es-society-copy">{{ filled($society->description) ? $society->description : __(\App\Constants\SocietyConstant::LABEL_EMPTY_ABOUT) }}</p>
        </x-ui.bento-card>

        <x-ui.bento-card size="wide" class="es-society-card p-5">
            <h2 class="es-section-title">{{ __(\App\Constants\SocietyConstant::LABEL_UPCOMING) }}</h2>
            @forelse ($upcoming as $event)
                <a href="{{ route(\App\Constants\RouteConstant::EVENTS_SHOW, $event) }}" wire:navigate class="es-society-event">
                    <span class="es-society-event-title">{{ $event->title }}</span>
                    <span class="es-society-event-meta">{{ \App\Support\DisplayTime::format($event->start_at, 'M j, g:i A') }}</span>
                </a>
            @empty
                <p class="es-society-copy">{{ __(\App\Constants\SocietyConstant::LABEL_EMPTY_UPCOMING) }}</p>
            @endforelse
        </x-ui.bento-card>

        <x-ui.bento-card size="wide" class="es-society-card p-5">
            <h2 class="es-section-title">{{ __(\App\Constants\SocietyConstant::LABEL_PAST) }}</h2>
            @forelse ($past as $event)
                <a href="{{ route(\App\Constants\RouteConstant::EVENTS_SHOW, $event) }}" wire:navigate class="es-society-event">
                    <span class="es-society-event-title">{{ $event->title }}</span>
                    <span class="es-society-event-meta">{{ \App\Support\DisplayTime::format($event->start_at, 'M j, g:i A') }}</span>
                </a>
            @empty
                <p class="es-society-copy">{{ __(\App\Constants\SocietyConstant::LABEL_EMPTY_PAST) }}</p>
            @endforelse
        </x-ui.bento-card>
    </x-ui.bento-grid>
</div>
