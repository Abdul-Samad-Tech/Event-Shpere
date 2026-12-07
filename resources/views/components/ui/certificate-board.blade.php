@props([
    'appName',
    'participantName',
    'eventTitle',
    'venue' => '',
    'issuedAt',
    'verificationCode',
])

<x-ui.ticket-pass
    tone="paper"
    {{ $attributes->class(['es-certificate text-center']) }}
    aria-label="Certificate of participation"
>
    <div class="pointer-events-none absolute inset-[18px] rounded-xl outline outline-2 outline-coral-500/80"></div>
    <div class="pointer-events-none absolute left-5 top-5 h-12 w-12 border-l-2 border-t-2 border-coral-500 sm:left-7 sm:top-7"></div>
    <div class="pointer-events-none absolute right-5 top-5 h-12 w-12 border-r-2 border-t-2 border-coral-500 sm:right-7 sm:top-7"></div>
    <div class="pointer-events-none absolute bottom-5 left-5 h-12 w-12 border-b-2 border-l-2 border-coral-500 sm:bottom-7 sm:left-7"></div>
    <div class="pointer-events-none absolute bottom-5 right-5 h-12 w-12 border-b-2 border-r-2 border-coral-500 sm:bottom-7 sm:right-7"></div>
    <div class="pointer-events-none absolute inset-0 bg-[radial-gradient(rgba(11,61,74,0.07)_1px,transparent_1px)] bg-[size:18px_18px]"></div>

    <div class="relative">
        <p class="font-display text-[11px] font-semibold uppercase tracking-[0.32em] text-teal-800 sm:text-xs">{{ $appName }}</p>
        <p class="mt-3 text-[10px] font-semibold uppercase tracking-[0.28em] text-coral-500">Campus credential</p>
        <h2 class="mt-3 font-display text-3xl font-semibold tracking-tight text-navy-900 sm:text-4xl">Certificate of Participation</h2>
        <div class="mx-auto mt-5 h-0.5 w-28 bg-gradient-to-r from-transparent via-coral-500 to-transparent"></div>

        <p class="mt-8 text-sm text-slate-500">This is to certify that</p>
        <p class="es-certificate-name mt-2 font-display text-3xl font-semibold sm:text-5xl">{{ $participantName }}</p>
        <p class="mt-4 text-sm text-slate-500">has successfully participated in</p>
        <p class="mt-2 font-display text-xl font-semibold text-teal-900 sm:text-2xl">{{ $eventTitle }}</p>
        @if (filled($venue))
            <p class="mt-2 text-sm text-slate-500">{{ $venue }}</p>
        @endif

        <div class="mt-10 text-sm text-slate-500">
            <p>Issued on {{ $issuedAt }}</p>
            <p class="mt-4 inline-flex items-center rounded-full border border-teal-800/20 bg-teal-50 px-4 py-2 font-mono text-xs tracking-[0.22em] text-teal-900">
                {{ $verificationCode }}
            </p>
            <p class="mt-5 text-[10px] font-semibold uppercase tracking-[0.28em] text-teal-800">Official · Verified · EventSphere</p>
        </div>
    </div>
</x-ui.ticket-pass>
