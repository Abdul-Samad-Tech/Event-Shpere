@props([
    'svg',
    'title' => 'Check-in QR',
    'checkedIn' => false,
])

<div {{ $attributes->class(['rounded-2xl border border-teal-900/10 bg-white p-4 text-center dark:border-teal-200/10 dark:bg-slate-900']) }}>
    <p class="text-xs font-semibold uppercase tracking-[0.18em] text-coral-600">Attendance</p>
    <p class="mt-1 font-display text-base font-semibold text-teal-950 dark:text-teal-50">{{ $title }}</p>

    <div class="mx-auto mt-4 flex h-44 w-44 items-center justify-center rounded-xl border border-slate-200 bg-white p-2 dark:border-slate-700 [&>svg]:h-full [&>svg]:w-full">
        {!! $svg !!}
    </div>

    @if ($checkedIn)
        <p class="mt-3 text-xs font-semibold uppercase tracking-wide text-teal-700 dark:text-teal-300">Checked in</p>
    @else
        <p class="mt-3 text-xs text-slate-500">Show this QR at the venue for attendance.</p>
    @endif
</div>
