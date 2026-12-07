<div class="es-page">
    <header class="es-bold-section es-bold-flat">
        <p class="es-bold-kicker">{{ __(\App\Constants\GamificationConstant::LABEL_KICKER) }}</p>
        <div class="es-bold-head">
            <h1 class="es-bold-title">{{ __(\App\Constants\UiConstant::LABEL_LEADERBOARD) }}</h1>
            <p class="es-bold-stat">
                <span class="es-bold-label">{{ __(\App\Constants\GamificationConstant::LABEL_TOP_SCORE) }}</span>
                <span class="es-bold-numeral">
                    <x-ui.number-ticker :value="(int) ($leaders->max('points') ?? 0)" :duration="900" />
                </span>
            </p>
        </div>
        <p class="es-bold-lede">{{ __(\App\Constants\GamificationConstant::LABEL_LEDE) }}</p>
    </header>

    <ol class="es-bento" wire:poll.{{ \App\Constants\PulseConstant::POLL_SECONDS }}s aria-live="polite">
        @forelse ($leaders as $index => $leader)
            @php
                $rank = $index + 1;
                $span = match (true) {
                    $rank === 1 => 'tall',
                    $rank === 2, $rank === 3 => 'wide',
                    default => 'tile',
                };
                $badgeClasses = match (true) {
                    $rank === 1 => 'bg-coral-600 text-white',
                    $rank === 2 => 'bg-teal-700 text-white',
                    $rank === 3 => 'bg-teal-600 text-white',
                    default => 'bg-teal-100 text-teal-900 dark:bg-teal-900/40 dark:text-teal-100',
                };
            @endphp
            <x-ui.bento-card tag="li" :span="$span" :reveal="false" class="flex items-center justify-between gap-3 p-4">
                <div class="flex min-w-0 items-center gap-3 sm:gap-4">
                    <span class="flex h-9 w-9 shrink-0 items-center justify-center rounded-xl text-sm font-semibold {{ $badgeClasses }}">
                        {{ $rank }}
                    </span>
                    <div class="min-w-0">
                        <p class="truncate font-medium text-teal-950 dark:text-teal-50">{{ $leader->name }}</p>
                        <p class="text-xs text-slate-500 dark:text-slate-300">{{ $leader->badges_count }} badges · {{ $leader->quest_completions_count }} quests</p>
                    </div>
                </div>
                <p class="shrink-0 font-display text-lg font-semibold text-coral-600">
                    <x-ui.number-ticker :value="(int) $leader->points" :duration="1100" />
                </p>
            </x-ui.bento-card>
        @empty
            <li class="es-bento-span-wide">
                <x-ui.empty-state
                    :reveal="false"
                    :title="__(\App\Constants\GamificationConstant::LABEL_EMPTY)"
                    :description="__(\App\Constants\GamificationConstant::LABEL_EMPTY_BODY)"
                >
                    <x-slot:icon>
                        <svg class="h-6 w-6" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M11.48 3.5l1.9 3.85 4.25.62-3.07 2.99.73 4.23-3.81-2-3.81 2 .73-4.23L5.33 7.97l4.25-.62 1.9-3.85z" />
                        </svg>
                    </x-slot:icon>
                </x-ui.empty-state>
            </li>
        @endforelse
    </ol>
</div>
