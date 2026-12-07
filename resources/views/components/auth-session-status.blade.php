@props(['status'])

@if ($status)
    <div {{ $attributes->merge(['class' => 'rounded-lg border border-teal-200/70 bg-teal-50 px-4 py-3 text-sm font-medium text-teal-900 dark:border-teal-700/40 dark:bg-teal-950/40 dark:text-teal-100']) }}>
        {{ $status }}
    </div>
@endif
