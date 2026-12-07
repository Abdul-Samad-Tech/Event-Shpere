@extends('layouts.eventsphere')

@section('title', \App\Constants\DesignSystemConstant::LABEL_TITLE.' · '.\App\Constants\AppConstant::APP_NAME)

@section('content')
    <div class="es-page space-y-12">
        <header>
            <p class="text-xs font-semibold uppercase tracking-[0.16em] text-coral-600 dark:text-coral-300">{{ \App\Constants\AppConstant::APP_NAME }}</p>
            <h1 class="mt-2 font-display text-3xl text-navy-900 dark:text-teal-50 sm:text-4xl">{{ \App\Constants\DesignSystemConstant::LABEL_TITLE }}</h1>
            <p class="mt-3 max-w-2xl text-sm leading-relaxed text-slate-600 dark:text-slate-300">{{ \App\Constants\DesignSystemConstant::LABEL_LEDE }}</p>
        </header>

        <section aria-labelledby="ds-colors">
            <h2 id="ds-colors" class="font-display text-2xl text-navy-900 dark:text-teal-50">{{ \App\Constants\DesignSystemConstant::LABEL_COLORS }}</h2>
            <div class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-4">
                @foreach ([
                    ['Teal', 'var(--es-teal)', '#0b3d4a'],
                    ['Navy', 'var(--es-navy)', '#071a28'],
                    ['Coral', 'var(--es-coral)', '#e85d4c'],
                    ['Coral strong', 'var(--es-coral-strong)', '#d14332'],
                    ['Ink', 'var(--es-ink)', '#0f172a'],
                    ['Muted', 'var(--es-muted)', '#64748b'],
                    ['Surface', 'var(--es-surface)', '#ffffff'],
                    ['Line', 'var(--es-line-strong)', 'rgba(11, 61, 74, 0.16)'],
                ] as [$name, $fill, $value])
                    <div class="es-card-quiet overflow-hidden">
                        <div class="h-16" style="background: {{ $fill }}"></div>
                        <div class="px-3 py-2">
                            <p class="text-sm font-semibold text-navy-900 dark:text-teal-50">{{ $name }}</p>
                            <p class="text-xs text-slate-500 dark:text-slate-400">{{ $value }}</p>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>

        <section aria-labelledby="ds-type">
            <h2 id="ds-type" class="font-display text-2xl text-navy-900 dark:text-teal-50">{{ \App\Constants\DesignSystemConstant::LABEL_TYPE }}</h2>
            <div class="es-card es-card-pad mt-4 space-y-3">
                <p class="font-display text-navy-900 dark:text-teal-50" style="font-size: var(--es-type-3xl)">Fraunces display</p>
                <p class="font-sans text-navy-900 dark:text-teal-50" style="font-size: var(--es-type-xl)">DM Sans xl</p>
                <p class="font-sans text-navy-900 dark:text-teal-50" style="font-size: var(--es-type-base)">DM Sans base</p>
                <p class="font-sans text-slate-600 dark:text-slate-300" style="font-size: var(--es-type-sm)">DM Sans small</p>
                <p class="font-sans uppercase tracking-[0.14em] text-coral-600 dark:text-coral-300" style="font-size: var(--es-type-xs)">Kicker</p>
            </div>
        </section>

        <section aria-labelledby="ds-space">
            <h2 id="ds-space" class="font-display text-2xl text-navy-900 dark:text-teal-50">{{ \App\Constants\DesignSystemConstant::LABEL_SPACE }}</h2>
            <div class="mt-4 space-y-2">
                @foreach (['1', '2', '3', '4', '6', '8', '12'] as $step)
                    <div class="flex items-center gap-3">
                        <span class="w-8 text-xs text-slate-500">{{ $step }}</span>
                        <span class="h-3 rounded-es-sm bg-teal-800 dark:bg-teal-200" style="width: var(--es-space-{{ $step }})"></span>
                    </div>
                @endforeach
            </div>
        </section>

        <section aria-labelledby="ds-surfaces">
            <h2 id="ds-surfaces" class="font-display text-2xl text-navy-900 dark:text-teal-50">{{ \App\Constants\DesignSystemConstant::LABEL_SURFACES }}</h2>
            <p class="mt-2 max-w-2xl text-sm text-slate-600 dark:text-slate-300">{{ \App\Constants\DesignSystemConstant::LABEL_GLASS_NOTE }}</p>
            <div class="relative mt-4 overflow-hidden rounded-es-4 p-4" style="background: radial-gradient(ellipse at 8% 0%, rgba(232, 93, 76, 0.45), transparent 46%), radial-gradient(ellipse at 100% 10%, rgba(14, 79, 95, 0.55), transparent 42%), var(--es-surface-base)">
                <p class="pointer-events-none absolute inset-x-4 top-8 font-display text-4xl text-navy-900/30 dark:text-teal-50/30">{{ \App\Constants\AppConstant::APP_NAME }}</p>
                <div class="relative grid grid-cols-2 gap-3">
                    <div class="es-surface-base p-3">
                        <p class="text-sm font-semibold">{{ \App\Constants\DesignSystemConstant::LABEL_SURFACE_BASE }}</p>
                    </div>
                    <div class="es-surface-raised p-3">
                        <p class="text-sm font-semibold">{{ \App\Constants\DesignSystemConstant::LABEL_SURFACE_RAISED }}</p>
                    </div>
                    <div class="es-surface-glass es-glass-sm p-3">
                        <p class="text-sm font-semibold">{{ \App\Constants\DesignSystemConstant::LABEL_SURFACE_GLASS }}</p>
                        <p class="text-xs">sm</p>
                    </div>
                    <div class="es-surface-glass p-3">
                        <p class="text-sm font-semibold">{{ \App\Constants\DesignSystemConstant::LABEL_SURFACE_GLASS }}</p>
                        <p class="text-xs">md</p>
                    </div>
                    <div class="es-surface-glass es-glass-lg p-3">
                        <p class="text-sm font-semibold">{{ \App\Constants\DesignSystemConstant::LABEL_SURFACE_GLASS }}</p>
                        <p class="text-xs">lg</p>
                    </div>
                    <div class="es-surface-glass es-glass-noise p-3">
                        <p class="text-sm font-semibold">{{ \App\Constants\DesignSystemConstant::LABEL_GLASS_NOISE }}</p>
                    </div>
                    <div class="es-surface-overlay col-span-2 p-3">
                        <p class="text-sm font-semibold">{{ \App\Constants\DesignSystemConstant::LABEL_SURFACE_OVERLAY }}</p>
                    </div>
                </div>
            </div>
        </section>

        <section aria-labelledby="ds-bento">
            <h2 id="ds-bento" class="font-display text-2xl text-navy-900 dark:text-teal-50">{{ \App\Constants\DesignSystemConstant::LABEL_BENTO }}</h2>
            <p class="mt-2 max-w-2xl text-sm text-slate-600 dark:text-slate-300">{{ \App\Constants\DesignSystemConstant::LABEL_BENTO_RULE }}</p>
            <x-ui.bento-grid class="mt-4">
                <x-ui.bento-card size="hero" tone="raised" :reveal="false" class="p-4">
                    <p class="text-sm font-semibold">{{ \App\Constants\DesignSystemConstant::LABEL_SIZE_HERO }}</p>
                    <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">{{ \App\Constants\DesignSystemConstant::BENTO_BODY }}</p>
                </x-ui.bento-card>
                <x-ui.bento-card size="wide" tone="raised" :reveal="false" class="p-4">
                    <p class="text-sm font-semibold">{{ \App\Constants\DesignSystemConstant::LABEL_SIZE_WIDE }}</p>
                    <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">{{ \App\Constants\DesignSystemConstant::LABEL_TONE_RAISED }}</p>
                </x-ui.bento-card>
                <x-ui.bento-card size="tall" tone="quiet" :reveal="false" class="p-4">
                    <p class="text-sm font-semibold">{{ \App\Constants\DesignSystemConstant::LABEL_SIZE_TALL }}</p>
                    <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">{{ \App\Constants\DesignSystemConstant::LABEL_TONE_QUIET }}</p>
                </x-ui.bento-card>
                <x-ui.bento-card size="sm" tone="quiet" :reveal="false" class="p-4">
                    <p class="text-sm font-semibold">{{ \App\Constants\DesignSystemConstant::LABEL_SIZE_SM }}</p>
                </x-ui.bento-card>
            </x-ui.bento-grid>
            <div class="relative mt-4 overflow-hidden rounded-es p-4" style="background: radial-gradient(ellipse at 10% 0%, rgba(232, 93, 76, 0.45), transparent 46%), var(--es-navy)">
                <x-ui.bento-card tone="glass" :reveal="false" class="max-w-sm p-4">
                    <p class="text-sm font-semibold">{{ \App\Constants\DesignSystemConstant::LABEL_TONE_GLASS }}</p>
                    <p class="mt-1 text-sm">{{ \App\Constants\DesignSystemConstant::BENTO_BODY }}</p>
                </x-ui.bento-card>
            </div>
        </section>

        <section aria-labelledby="ds-elevations">
            <h2 id="ds-elevations" class="font-display text-2xl text-navy-900 dark:text-teal-50">{{ \App\Constants\DesignSystemConstant::LABEL_ELEVATIONS }}</h2>
            <div class="relative mt-4 grid gap-4 overflow-hidden rounded-es p-4 sm:grid-cols-3" style="background: radial-gradient(ellipse at 80% 0%, rgba(14, 79, 95, 0.55), transparent 42%), var(--es-surface-base)">
                <div class="es-glass-chrome es-glass-elevate-1 p-4">
                    <p class="text-sm font-semibold">{{ \App\Constants\DesignSystemConstant::LABEL_ELEVATION_1 }}</p>
                </div>
                <div class="es-glass-chrome es-glass-elevate-2 p-4">
                    <p class="text-sm font-semibold">{{ \App\Constants\DesignSystemConstant::LABEL_ELEVATION_2 }}</p>
                </div>
                <div class="es-glass-chrome es-glass-elevate-3 p-4">
                    <p class="text-sm font-semibold">{{ \App\Constants\DesignSystemConstant::LABEL_ELEVATION_3 }}</p>
                </div>
            </div>
        </section>

        <section aria-labelledby="ds-radius">
            <h2 id="ds-radius" class="font-display text-2xl text-navy-900 dark:text-teal-50">{{ \App\Constants\DesignSystemConstant::LABEL_RADIUS }}</h2>
            <div class="mt-4 flex flex-wrap gap-4">
                @foreach (['rounded-es-1' => '1', 'rounded-es-2' => '2', 'rounded-es-3' => '3', 'rounded-es-4' => '4'] as $radius => $step)
                    <div class="text-center">
                        <div class="h-16 w-16 border border-teal-800/20 bg-coral-100 dark:border-white/15 dark:bg-coral-950 {{ $radius }}"></div>
                        <p class="mt-1 text-xs text-slate-500">{{ $step }}</p>
                    </div>
                @endforeach
                <div class="text-center">
                    <div class="h-16 w-16 border border-teal-800/20 bg-coral-100 dark:border-white/15 dark:bg-coral-950" style="border-radius: var(--es-radius-pill)"></div>
                    <p class="mt-1 text-xs text-slate-500">pill</p>
                </div>
            </div>
        </section>

        <section aria-labelledby="ds-shadow">
            <h2 id="ds-shadow" class="font-display text-2xl text-navy-900 dark:text-teal-50">{{ \App\Constants\DesignSystemConstant::LABEL_SHADOW }}</h2>
            <div class="mt-4 flex flex-wrap gap-4">
                @foreach (['shadow-es-1' => '1', 'shadow-es-2' => '2', 'shadow-es-3' => '3', 'shadow-es-4' => '4'] as $shadow => $step)
                    <div class="text-center">
                        <div class="h-20 w-28 rounded-es bg-surface-raised {{ $shadow }}"></div>
                        <p class="mt-2 text-xs text-slate-500">{{ $step }}</p>
                    </div>
                @endforeach
            </div>
        </section>

        <section aria-labelledby="ds-press">
            <h2 id="ds-press" class="font-display text-2xl text-navy-900 dark:text-teal-50">{{ \App\Constants\DesignSystemConstant::LABEL_PRESS }}</h2>
            <x-ui.tactile-button type="button" class="mt-4">{{ \App\Constants\DesignSystemConstant::LABEL_PRESS_BUTTON }}</x-ui.tactile-button>
        </section>

        <section aria-labelledby="ds-motion" x-data="{ on: '' }">
            <h2 id="ds-motion" class="font-display text-2xl text-navy-900 dark:text-teal-50">{{ \App\Constants\DesignSystemConstant::LABEL_MOTION }}</h2>
            <div class="mt-4 grid gap-4 sm:grid-cols-3">
                @foreach ([
                    \App\Constants\DesignSystemConstant::PRESET_SUBTLE => '160ms',
                    \App\Constants\DesignSystemConstant::PRESET_STANDARD => '280ms',
                    \App\Constants\DesignSystemConstant::PRESET_EXPRESSIVE => '480ms',
                ] as $preset => $duration)
                    <div class="es-card-quiet p-4">
                        <p class="text-sm font-semibold capitalize text-navy-900 dark:text-teal-50">{{ $preset }}</p>
                        <p class="text-xs text-slate-500">{{ $duration }}</p>
                        <button type="button" class="es-btn es-btn-outline mt-3" @click="on = on === '{{ $preset }}' ? '' : '{{ $preset }}'">{{ \App\Constants\DesignSystemConstant::LABEL_PLAY }}</button>
                        <div class="mt-4">
                            <div class="es-motion-sample" data-preset="{{ $preset }}" :class="on === '{{ $preset }}' && 'is-on'"></div>
                        </div>
                    </div>
                @endforeach
            </div>
        </section>

        <section aria-labelledby="ds-buttons">
            <h2 id="ds-buttons" class="font-display text-2xl text-navy-900 dark:text-teal-50">{{ \App\Constants\DesignSystemConstant::LABEL_BUTTONS }}</h2>
            <div class="mt-4 flex flex-wrap gap-3">
                <button type="button" class="es-btn es-btn-primary">Primary</button>
                <button type="button" class="es-btn es-btn-outline">Outline</button>
                <button type="button" class="es-btn es-btn-ghost">Ghost</button>
                <x-ui.ripple-button type="button">Ripple</x-ui.ripple-button>
            </div>
        </section>

        <section aria-labelledby="ds-cards">
            <h2 id="ds-cards" class="font-display text-2xl text-navy-900 dark:text-teal-50">{{ \App\Constants\DesignSystemConstant::LABEL_CARDS }}</h2>
            <div class="mt-4 grid gap-4 sm:grid-cols-2">
                <x-ui.surface>
                    <p class="font-display text-xl text-navy-900 dark:text-teal-50">Surface</p>
                    <p class="mt-2 text-sm text-slate-600 dark:text-slate-300">Default card with the teal hairline.</p>
                </x-ui.surface>
                <x-ui.surface :quiet="true">
                    <p class="font-display text-xl text-navy-900 dark:text-teal-50">Quiet surface</p>
                    <p class="mt-2 text-sm text-slate-600 dark:text-slate-300">A flatter card for dense lists.</p>
                </x-ui.surface>
            </div>
        </section>

        <section aria-labelledby="ds-chips">
            <h2 id="ds-chips" class="font-display text-2xl text-navy-900 dark:text-teal-50">{{ \App\Constants\DesignSystemConstant::LABEL_CHIPS }}</h2>
            <div class="mt-4 flex flex-wrap gap-2">
                <span class="es-chip">Main</span>
                <span class="es-chip es-chip-coral">Waitlist</span>
                <span class="es-chip es-chip-ok">Checked in</span>
            </div>
        </section>

        <section aria-labelledby="ds-inputs">
            <h2 id="ds-inputs" class="font-display text-2xl text-navy-900 dark:text-teal-50">{{ \App\Constants\DesignSystemConstant::LABEL_INPUTS }}</h2>
            <form class="mt-4 grid max-w-xl gap-4" action="#" method="get">
                <div class="es-field">
                    <label class="es-label" for="ds-name">Name</label>
                    <input id="ds-name" class="es-control" type="text" placeholder="Campus guest">
                </div>
                <div class="es-field">
                    <label class="es-label" for="ds-note">Note</label>
                    <textarea id="ds-note" class="es-control" rows="3" placeholder="A short note"></textarea>
                </div>
            </form>
        </section>

        <section aria-labelledby="ds-toasts" x-data="{ shown: false }">
            <h2 id="ds-toasts" class="font-display text-2xl text-navy-900 dark:text-teal-50">{{ \App\Constants\DesignSystemConstant::LABEL_TOASTS }}</h2>
            <div class="mt-4 flex flex-col gap-3">
                <x-ui.toast :title="\App\Constants\DesignSystemConstant::TOAST_TITLE" :body="\App\Constants\DesignSystemConstant::TOAST_BODY" tone="ok" />
                <x-ui.toast title="Check the door" body="The north gate is moving slowly." tone="warn" />
                <x-ui.toast title="Not accepted" body="This ticket belongs to another event." tone="bad" />
            </div>
            <button type="button" class="es-btn es-btn-primary mt-4" @click="shown = true">{{ \App\Constants\DesignSystemConstant::LABEL_SHOW_TOAST }}</button>
            <div class="mt-4" x-show="shown" x-cloak>
                <x-ui.toast :title="\App\Constants\DesignSystemConstant::TOAST_TITLE" :body="\App\Constants\DesignSystemConstant::TOAST_BODY" tone="info" />
            </div>
        </section>

        <section aria-labelledby="ds-empty">
            <h2 id="ds-empty" class="font-display text-2xl text-navy-900 dark:text-teal-50">{{ \App\Constants\DesignSystemConstant::LABEL_EMPTY }}</h2>
            <div class="mt-4">
                <x-ui.empty-state
                    :title="\App\Constants\DesignSystemConstant::EMPTY_TITLE"
                    :description="\App\Constants\DesignSystemConstant::EMPTY_BODY"
                />
            </div>
        </section>

        <section aria-labelledby="ds-components">
            <h2 id="ds-components" class="font-display text-2xl text-navy-900 dark:text-teal-50">{{ \App\Constants\DesignSystemConstant::LABEL_COMPONENTS }}</h2>

            <h3 class="mt-6 text-sm font-semibold uppercase tracking-[0.12em] text-slate-500">{{ \App\Constants\DesignSystemConstant::LABEL_NOTIFICATIONS }}</h3>
            <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">{{ \App\Constants\DesignSystemConstant::LABEL_NOTIFICATIONS_NOTE }}</p>
            <div class="mt-3">
                <livewire:notifications.notification-center />
            </div>

            <h3 class="mt-8 text-sm font-semibold uppercase tracking-[0.12em] text-slate-500">{{ \App\Constants\DesignSystemConstant::LABEL_TOAST_UNDO }}</h3>
            <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">{{ \App\Constants\DesignSystemConstant::LABEL_TOAST_UNDO_NOTE }}</p>
            <button
                type="button"
                class="es-btn es-btn-outline mt-3"
                x-data
                @click="window.esToastUndo({ title: @js(\App\Constants\DesignSystemConstant::LABEL_SHOW_UNDO_TOAST), text: @js(\App\Constants\DesignSystemConstant::TOAST_BODY), actionLabel: @js(__(\App\Constants\UiConstant::LABEL_UNDO)), onAction: () => window.esToast({ title: @js(__(\App\Constants\DesignSystemConstant::LABEL_UNDO_DEMO_DONE)), icon: 'success' }) })"
            >{{ \App\Constants\DesignSystemConstant::LABEL_SHOW_UNDO_TOAST }}</button>

            <h3 class="mt-8 text-sm font-semibold uppercase tracking-[0.12em] text-slate-500">{{ \App\Constants\DesignSystemConstant::LABEL_SPARKLINE }}</h3>
            <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">{{ \App\Constants\DesignSystemConstant::LABEL_SPARKLINE_NOTE }}</p>
            <x-ui.bento-card class="mt-3 max-w-sm p-4" :reveal="false">
                <p class="text-xs font-semibold uppercase tracking-[0.12em] text-slate-500">{{ \App\Constants\DashboardConstant::LABEL_REGISTRATIONS_14D }}</p>
                <p class="mt-1 font-display text-2xl font-semibold text-navy-900 dark:text-teal-50">128</p>
                <x-ui.sparkline :points="[3, 5, 2, 8, 6, 9, 7, 12, 10, 14, 11, 15, 13, 16]" :label="\App\Constants\DashboardConstant::LABEL_REGISTRATION_TREND" class="mt-2" />
            </x-ui.bento-card>

            <h3 class="mt-8 text-sm font-semibold uppercase tracking-[0.12em] text-slate-500">{{ \App\Constants\DesignSystemConstant::LABEL_EMPTY_ART }}</h3>
            <div class="mt-3 grid gap-4 sm:grid-cols-3">
                @foreach (['search', 'calendar', 'ticket'] as $variant)
                    <x-ui.empty-state
                        :title="ucfirst($variant)"
                        :description="\App\Constants\DesignSystemConstant::EMPTY_BODY"
                        :illustration="$variant"
                        :reveal="false"
                    />
                @endforeach
            </div>

            <h3 class="mt-8 text-sm font-semibold uppercase tracking-[0.12em] text-slate-500">{{ \App\Constants\DesignSystemConstant::LABEL_PROGRESS_RING }} + {{ \App\Constants\DesignSystemConstant::LABEL_CHECKLIST }}</h3>
            <x-ui.bento-card class="mt-3 max-w-sm p-5" :reveal="false">
                <div class="flex items-center gap-4">
                    <x-ui.progress-ring :percent="60" :label="\App\Constants\DashboardConstant::LABEL_PROFILE_PROGRESS" />
                    <div>
                        <h3 class="font-display text-lg text-navy-900 dark:text-teal-50">{{ \App\Constants\DashboardConstant::LABEL_PROFILE_CHECKLIST }}</h3>
                        <p class="text-sm text-slate-500">3/5</p>
                    </div>
                </div>
                <ul class="es-checklist mt-4">
                    <li class="es-checklist-item is-done"><span class="es-checklist-mark" aria-hidden="true">✓</span><span>{{ __(\App\Constants\DashboardConstant::LABEL_CHECK_INTERESTS) }}</span></li>
                    <li class="es-checklist-item is-done"><span class="es-checklist-mark" aria-hidden="true">✓</span><span>{{ __(\App\Constants\DashboardConstant::LABEL_CHECK_BUCKET) }}</span></li>
                    <li class="es-checklist-item"><span class="es-checklist-mark" aria-hidden="true"></span><a href="#" class="underline-offset-2 hover:underline">{{ __(\App\Constants\DashboardConstant::LABEL_CHECK_PHOTO) }}</a></li>
                    <li class="es-checklist-item"><span class="es-checklist-mark" aria-hidden="true"></span><a href="#" class="underline-offset-2 hover:underline">{{ __(\App\Constants\DashboardConstant::LABEL_CHECK_VERIFIED) }}</a></li>
                    <li class="es-checklist-item"><span class="es-checklist-mark" aria-hidden="true"></span><a href="#" class="underline-offset-2 hover:underline">{{ __(\App\Constants\DashboardConstant::LABEL_CHECK_ATTENDANCE) }}</a></li>
                </ul>
            </x-ui.bento-card>
        </section>

        <section aria-labelledby="ds-skeletons">
            <h2 id="ds-skeletons" class="font-display text-2xl text-navy-900 dark:text-teal-50">{{ \App\Constants\DesignSystemConstant::LABEL_SKELETONS }}</h2>
            <div class="mt-4 grid gap-4 sm:grid-cols-2">
                <x-ui.skeleton-stat />
                <x-ui.skeleton-event-card />
                <x-ui.skeleton-row />
                <x-ui.skeleton variant="line" />
            </div>
        </section>
    </div>
@endsection
