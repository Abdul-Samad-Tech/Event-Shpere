<div>
    @if ($eligible && $recap instanceof \App\Types\EventRecapSnapshot)
        <section class="es-card es-card-pad es-recap-card" aria-label="{{ __(\App\Constants\RecapConstant::LABEL_TITLE) }}">
            <p class="es-kicker">{{ __(\App\Constants\RecapConstant::LABEL_TITLE) }}</p>
            <h2 class="mt-2 font-display text-2xl text-navy-900 dark:text-teal-50">{{ $recap->name }}</h2>
            <p class="mt-1 text-sm text-slate-600 dark:text-slate-300">{{ $recap->eventTitle }}</p>

            <dl class="es-recap-stats mt-5">
                <div>
                    <dt>{{ __(\App\Constants\RecapConstant::LABEL_EVENTS) }}</dt>
                    <dd>{{ $recap->eventsAttended }}</dd>
                </div>
                <div>
                    <dt>{{ __(\App\Constants\RecapConstant::LABEL_HOURS) }}</dt>
                    <dd>{{ $recap->hoursLabel }}</dd>
                </div>
                <div>
                    <dt>{{ __(\App\Constants\RecapConstant::LABEL_POINTS) }}</dt>
                    <dd>{{ $recap->points }}</dd>
                </div>
                <div>
                    <dt>{{ __(\App\Constants\RecapConstant::LABEL_BADGES) }}</dt>
                    <dd>{{ $recap->badges }}</dd>
                </div>
            </dl>

            <div class="mt-5 overflow-hidden rounded-es border border-[color:var(--es-line)]">
                <img
                    src="{{ $recap->imageUrl }}"
                    alt="{{ __(\App\Constants\RecapConstant::LABEL_TITLE) }}"
                    width="1200"
                    height="630"
                    class="h-auto w-full"
                    loading="lazy"
                    decoding="async"
                >
            </div>

            <div class="mt-4 flex flex-wrap gap-2">
                <a href="{{ $recap->imageUrl }}" class="es-btn es-btn-primary" download="{{ \Illuminate\Support\Str::slug($recap->eventTitle) }}-recap.png">
                    {{ __(\App\Constants\RecapConstant::LABEL_DOWNLOAD) }}
                </a>
                <button
                    type="button"
                    class="es-btn es-btn-outline"
                    x-data
                    @click="
                        if (navigator.share) {
                            navigator.share({ title: @js($recap->eventTitle), url: @js($recap->imageUrl) }).catch(() => {});
                        } else if (navigator.clipboard?.writeText) {
                            navigator.clipboard.writeText(@js($recap->imageUrl));
                        }
                    "
                >
                    {{ __(\App\Constants\RecapConstant::LABEL_SHARE) }}
                </button>
            </div>
        </section>
    @endif
</div>
