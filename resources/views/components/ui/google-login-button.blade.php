@php
    use App\Constants\AuthConstant;
    use App\Constants\RouteConstant;
@endphp

@props(['variant' => 'stack'])

<div class="es-stagger-item">
    @error('google')
        <div class="mb-4 rounded-lg border border-coral-200 bg-coral-50 px-4 py-3 text-sm font-medium text-coral-700 dark:border-coral-500/30 dark:bg-coral-950/40 dark:text-coral-200">
            {{ $message }}
        </div>
    @enderror

    <a
        href="{{ route(RouteConstant::AUTH_GOOGLE_REDIRECT) }}"
        @class([
            'es-google-pill' => $variant === 'pill',
            'inline-flex w-full items-center justify-center gap-3 rounded-xl border border-slate-200 bg-white px-4 py-3 text-sm font-semibold text-slate-700 shadow-sm transition duration-200 hover:-translate-y-0.5 hover:border-coral-300 hover:shadow-md focus:outline-none focus-visible:ring-2 focus-visible:ring-teal-600/40 dark:border-slate-600 dark:bg-slate-950 dark:text-slate-100 dark:hover:border-coral-400/40 dark:hover:bg-slate-900' => $variant !== 'pill',
        ])
    >
        <svg class="h-5 w-5 shrink-0" viewBox="0 0 24 24" aria-hidden="true">
            <path fill="#4285F4" d="M23.49 12.27c0-.79-.07-1.54-.2-2.27H12v4.3h6.46c-.28 1.5-1.12 2.77-2.39 3.63v3.02h3.87c2.26-2.08 3.55-5.15 3.55-8.68z"/>
            <path fill="#34A853" d="M12 24c3.24 0 5.96-1.08 7.95-2.92l-3.87-3.02c-1.08.72-2.45 1.16-4.08 1.16-3.14 0-5.8-2.12-6.76-4.98H1.24v3.12C3.22 21.3 7.31 24 12 24z"/>
            <path fill="#FBBC05" d="M5.24 14.24c-.24-.72-.38-1.49-.38-2.24s.14-1.52.38-2.24V6.64H1.24C.45 8.24 0 10.06 0 12s.45 3.76 1.24 5.36l4-3.12z"/>
            <path fill="#EA4335" d="M12 4.75c1.77 0 3.35.61 4.6 1.8l3.44-3.44C17.95 1.19 15.24 0 12 0 7.31 0 3.22 2.7 1.24 6.64l4 3.12C6.2 6.87 8.86 4.75 12 4.75z"/>
        </svg>
        {{ AuthConstant::LABEL_CONTINUE_WITH_GOOGLE }}
    </a>

    @if ($variant !== 'pill')
    <div class="relative my-6">
        <div class="absolute inset-0 flex items-center" aria-hidden="true">
            <div class="w-full border-t border-slate-200 dark:border-slate-700"></div>
        </div>
        <div class="relative flex justify-center">
            <span class="bg-white px-3 text-xs font-semibold uppercase tracking-[0.16em] text-slate-400 dark:bg-slate-900">
                {{ AuthConstant::LABEL_OR_EMAIL }}
            </span>
        </div>
    </div>
    @endif
</div>
