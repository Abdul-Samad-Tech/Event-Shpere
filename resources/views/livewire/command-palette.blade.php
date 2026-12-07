<div x-data="commandPalette()" @command-palette-open.window="show()" @keydown.window="onKey($event)">
    <div
        class="es-cmd"
        x-show="open"
        x-cloak
        role="dialog"
        aria-modal="true"
        aria-label="{{ \App\Constants\CommandPaletteConstant::LABEL_PLACEHOLDER }}"
        @click.self="close()"
    >
        <div class="es-cmd-panel">
            <label class="sr-only" for="es-cmd-input">{{ \App\Constants\CommandPaletteConstant::LABEL_PLACEHOLDER }}</label>
            <input
                id="es-cmd-input"
                x-ref="input"
                type="search"
                wire:model.live.debounce.250ms="query"
                class="es-cmd-input"
                placeholder="{{ \App\Constants\CommandPaletteConstant::LABEL_PLACEHOLDER }}"
                autocomplete="off"
                @keydown.arrow-down.prevent="move(1)"
                @keydown.arrow-up.prevent="move(-1)"
                @keydown.enter.prevent="choose()"
                @keydown.escape.prevent="close()"
            >
            @if ($query === '')
                <div class="es-cmd-recent" x-show="recent.length > 0" x-cloak>
                    <p class="es-cmd-kicker">{{ \App\Constants\CommandPaletteConstant::LABEL_RECENT }}</p>
                    <template x-for="term in recent" :key="term">
                        <button type="button" class="es-cmd-item" data-cmd-item @click="applyRecent(term)" x-text="term"></button>
                    </template>
                </div>
            @endif

            @if ($query !== '' && ! $hasItems)
                <p class="es-cmd-empty">{{ \App\Constants\CommandPaletteConstant::LABEL_EMPTY }}</p>
            @endif

            @foreach ($groups as $kind => $items)
                <div class="es-cmd-group">
                    <p class="es-cmd-kicker">
                        @if ($kind === \App\Constants\CommandPaletteConstant::KIND_ACTION)
                            {{ \App\Constants\CommandPaletteConstant::LABEL_ACTIONS }}
                        @elseif ($kind === \App\Constants\CommandPaletteConstant::KIND_EVENT)
                            {{ \App\Constants\CommandPaletteConstant::LABEL_EVENTS }}
                        @else
                            {{ \App\Constants\CommandPaletteConstant::LABEL_PAGES }}
                        @endif
                    </p>
                    @foreach ($items as $item)
                        <a
                            href="{{ $item->url }}"
                            class="es-cmd-item"
                            data-cmd-item
                            wire:navigate
                            @click="remember()"
                            @mouseenter="select($event.currentTarget)"
                        >
                            <span class="block truncate">{{ $item->label }}</span>
                            @if ($item->hint !== '')
                                <span class="es-cmd-hint mt-0.5 block truncate text-xs font-normal">{{ $item->hint }}</span>
                            @endif
                        </a>
                    @endforeach
                </div>
            @endforeach

            <div class="es-cmd-keys">
                <span><kbd>↑</kbd><kbd>↓</kbd> {{ \App\Constants\CommandPaletteConstant::LABEL_HINT_MOVE }}</span>
                <span><kbd>Enter</kbd> {{ \App\Constants\CommandPaletteConstant::LABEL_HINT_CHOOSE }}</span>
                <span><kbd>Esc</kbd> {{ \App\Constants\CommandPaletteConstant::LABEL_HINT_CLOSE }}</span>
            </div>
        </div>
    </div>
</div>
