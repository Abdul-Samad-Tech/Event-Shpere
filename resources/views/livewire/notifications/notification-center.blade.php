<div
    class="relative"
    wire:poll.30s.visible
    x-data="{ outside: false }"
    @click.outside="$wire.close()"
>
    <button
        type="button"
        wire:click="toggleOpen"
        class="es-nav-icon relative inline-flex items-center justify-center rounded-es border focus:outline-none focus-visible:ring-2 focus-visible:ring-coral-400"
        aria-label="{{ __(\App\Constants\NotificationConstant::LABEL_BELL) }}"
        :aria-expanded="{{ $open ? 'true' : 'false' }}"
        aria-haspopup="true"
    >
        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor" aria-hidden="true">
            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M14.857 17.082a23.848 23.848 0 005.454-1.31A8.967 8.967 0 0118 9.75v-.7V9A6 6 0 006 9v.75a8.967 8.967 0 01-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 01-5.714 0m5.714 0a3 3 0 11-5.714 0" />
        </svg>
        @if ($unread > 0)
            <span class="absolute -top-1.5 -end-1.5 flex h-4 min-w-4 items-center justify-center rounded-full bg-coral-500 px-1 text-[10px] font-bold text-white" aria-hidden="true">
                {{ $unread > 9 ? '9+' : $unread }}
            </span>
            <span class="sr-only">{{ __(\App\Constants\NotificationConstant::LABEL_UNREAD, ['count' => $unread]) }}</span>
        @endif
    </button>

    @if ($open)
        <div
            class="es-glass-menu absolute end-0 top-full z-50 mt-2 w-80 max-w-[calc(100vw-2rem)] sm:w-96"
            role="dialog"
            aria-label="{{ __(\App\Constants\NotificationConstant::LABEL_BELL) }}"
        >
            <div class="flex items-center justify-between gap-2 border-b border-teal-900/10 px-4 py-3 dark:border-teal-200/10">
                <p class="text-sm font-semibold text-navy-900 dark:text-teal-50">{{ __(\App\Constants\NotificationConstant::LABEL_BELL) }}</p>
                @if ($unread > 0)
                    <button
                        type="button"
                        wire:click="markAllRead"
                        class="text-xs font-semibold text-coral-600 hover:underline dark:text-coral-400"
                    >
                        {{ __(\App\Constants\NotificationConstant::LABEL_MARK_ALL_READ) }}
                    </button>
                @endif
            </div>

            <ul class="max-h-96 overflow-y-auto">
                @forelse ($items as $item)
                    <li>
                        <button
                            type="button"
                            wire:click="openItem('{{ $item['id'] }}')"
                            @class([
                                'flex w-full items-start gap-3 px-4 py-3 text-start transition hover:bg-teal-50/70 dark:hover:bg-slate-800/60',
                                'bg-teal-50/50 dark:bg-slate-800/40' => ! $item['read'],
                            ])
                        >
                            <span class="mt-0.5 flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-teal-900/5 text-teal-800 dark:bg-teal-200/10 dark:text-teal-200" aria-hidden="true">
                                @if ($item['kind'] === \App\Constants\NotificationConstant::KIND_ANNOUNCEMENT)
                                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M10.34 15.84c-.688-.06-1.386-.09-2.09-.09H7.5a4.5 4.5 0 110-9h.75c.704 0 1.402-.03 2.09-.09m0 9.18c.253.962.584 1.892.985 2.783.247.55.06 1.21-.463 1.511l-.657.38c-.551.318-1.26.117-1.527-.461a20.845 20.845 0 01-1.44-4.282m3.102.069a18.03 18.03 0 01-.59-4.59c0-1.586.205-3.124.59-4.59m0 9.18a23.848 23.848 0 018.835 2.535M10.34 6.66a23.847 23.847 0 008.835-2.535m0 0A23.74 23.74 0 0018.795 3m.38 1.125a23.91 23.91 0 011.014 5.395m-1.014 8.855c-.118.38-.245.754-.38 1.125m.38-1.125a23.91 23.91 0 001.014-5.395m0-3.46c.495.413.811 1.035.811 1.73 0 .695-.316 1.317-.811 1.73"/></svg>
                                @elseif ($item['kind'] === \App\Constants\NotificationConstant::KIND_WAITLIST)
                                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M16.5 6v.75m0 3v.75m0 3v.75m0 3V18m-9-5.25h5.25M7.5 15h3M3.375 5.25c-.621 0-1.125.504-1.125 1.125v3.026a2.999 2.999 0 010 5.198v3.026c0 .621.504 1.125 1.125 1.125h17.25c.621 0 1.125-.504 1.125-1.125v-3.026a2.999 2.999 0 010-5.198V6.375c0-.621-.504-1.125-1.125-1.125H3.375z"/></svg>
                                @elseif ($item['kind'] === \App\Constants\NotificationConstant::KIND_SOCIETY)
                                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9.813 15.904L9 18.75l-.813-2.846a4.5 4.5 0 00-3.09-3.09L2.25 12l2.846-.813a4.5 4.5 0 003.09-3.09L9 5.25l.813 2.846a4.5 4.5 0 003.09 3.09L15.75 12l-2.846.813a4.5 4.5 0 00-3.09 3.09zM18.259 8.715L18 9.75l-.259-1.035a3.375 3.375 0 00-2.455-2.456L14.25 6l1.036-.259a3.375 3.375 0 002.455-2.456L18 2.25l.259 1.035a3.375 3.375 0 002.456 2.456L21.75 6l-1.035.259a3.375 3.375 0 00-2.456 2.456z"/></svg>
                                @else
                                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M14.857 17.082a23.848 23.848 0 005.454-1.31A8.967 8.967 0 0118 9.75v-.7V9A6 6 0 006 9v.75a8.967 8.967 0 01-2.312 6.022c1.733.64 3.56 1.085 5.455 1.31m5.714 0a24.255 24.255 0 01-5.714 0m5.714 0a3 3 0 11-5.714 0"/></svg>
                                @endif
                            </span>
                            <span class="min-w-0 flex-1">
                                <span class="flex items-center gap-2">
                                    <span @class([
                                        'truncate text-sm',
                                        'font-semibold text-navy-900 dark:text-teal-50' => ! $item['read'],
                                        'font-medium text-slate-600 dark:text-slate-300' => $item['read'],
                                    ])>{{ $item['title'] }}</span>
                                    @if (! $item['read'])
                                        <span class="h-2 w-2 shrink-0 rounded-full bg-coral-500" aria-hidden="true"></span>
                                    @endif
                                </span>
                                @if ($item['body'] !== '')
                                    <span class="mt-0.5 line-clamp-2 block text-xs leading-relaxed text-slate-500 dark:text-slate-400">{{ $item['body'] }}</span>
                                @endif
                                @if ($item['at'] !== null)
                                    <span class="mt-1 block text-[11px] text-slate-400 dark:text-slate-500">{{ $item['at'] }}</span>
                                @endif
                            </span>
                        </button>
                    </li>
                @empty
                    <li class="px-4 py-8 text-center">
                        <p class="text-sm font-medium text-navy-900 dark:text-teal-50">{{ __(\App\Constants\NotificationConstant::LABEL_EMPTY) }}</p>
                        <p class="mt-1 text-xs text-slate-500 dark:text-slate-400">{{ __(\App\Constants\NotificationConstant::LABEL_EMPTY_HELP) }}</p>
                    </li>
                @endforelse
            </ul>
        </div>
    @endif
</div>
