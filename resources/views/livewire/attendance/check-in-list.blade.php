<div
    class="es-page es-page-narrow"
    wire:poll.{{ $pollSeconds }}s
    x-data
    x-init="
        if (window.Echo) {
            window.Echo.private('event.{{ $event->id }}.checkin')
                .listen('AttendeeCheckedIn', () => $wire.$refresh());
        }
    "
>
    <div class="flex flex-wrap items-end justify-between gap-3">
        <x-ui.page-header
            class="mb-0"
            :kicker="\App\Constants\DoorOpsConstant::LABEL_LIVE_DOOR"
            :title="\App\Constants\DoorOpsConstant::LABEL_LIVE_CHECKINS"
            :lede="$event->title.' — refreshing every '.$pollSeconds.'s'"
        />
        <a href="{{ route(\App\Constants\RouteConstant::EVENTS_ATTENDANCE_EXPORT, $event) }}" class="es-btn es-btn-outline py-1.5 text-xs focus-visible:outline focus-visible:outline-2 focus-visible:outline-offset-2 focus-visible:outline-coral-500">{{ \App\Constants\DoorOpsConstant::LABEL_EXPORT }}</a>
    </div>

    <div wire:loading.delay class="mt-2 space-y-2">
        <div class="h-12 animate-pulse rounded-es-3 bg-slate-200 motion-reduce:animate-none dark:bg-slate-800"></div>
        <div class="h-12 animate-pulse rounded-es-3 bg-slate-200 motion-reduce:animate-none dark:bg-slate-800"></div>
    </div>

    <ul class="es-card divide-y divide-slate-100 overflow-hidden dark:divide-slate-800" aria-live="polite">
        @forelse ($checkIns as $checkIn)
            <li class="flex flex-wrap items-center justify-between gap-3 px-4 py-3.5 sm:px-5">
                <div class="min-w-0">
                    <p class="font-medium text-slate-900 dark:text-slate-100">{{ $checkIn->registration?->user?->name ?? \App\Constants\DoorOpsConstant::LABEL_UNKNOWN_ATTENDEE }}</p>
                    <p class="text-xs text-slate-600 dark:text-slate-300">{{ $checkIn->checked_in_at?->timezone('UTC')->format('M j, Y g:i:s A') }} UTC · {{ \App\Constants\DoorOpsConstant::gateLabel($checkIn->gate) }}</p>
                </div>
                <span class="es-chip es-chip-ok">{{ \App\Constants\DoorOpsConstant::LABEL_CHECKED_IN }}</span>
            </li>
        @empty
            <li class="px-4 py-12 text-center text-sm text-slate-600 dark:text-slate-300">{{ \App\Constants\DoorOpsConstant::LABEL_NO_CHECKINS }}</li>
        @endforelse
    </ul>
</div>
