<div>
    @if ($resolvedVariant === $fullVariant)
        <section>
            <header>
                <p class="es-kicker">{{ __('Session') }}</p>
                <h2 class="es-section-title mt-2">{{ $logoutLabel }}</h2>
                <p class="es-lede">{{ $logoutLede }}</p>
            </header>
            <button
                type="button"
                wire:click="logout"
                class="es-btn es-btn-outline mt-5"
            >
                {{ $logoutLabel }}
            </button>
        </section>
    @else
        <button
            type="button"
            wire:click="logout"
            class="block w-full rounded-lg px-3 py-2 text-start text-sm font-medium text-slate-700 transition hover:bg-coral-50 hover:text-coral-600 focus:outline-none focus-visible:ring-2 focus-visible:ring-coral-400 dark:text-slate-200 dark:hover:bg-slate-800 dark:hover:text-coral-400"
            role="menuitem"
        >
            {{ $logoutLabel }}
        </button>
    @endif
</div>
