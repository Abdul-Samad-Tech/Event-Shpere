@props([
    'message' => null,
])

@if (filled($message))
    <p {{ $attributes->class('mt-3 text-sm leading-relaxed text-amber-800 dark:text-amber-200') }} role="status">
        {{ $message }}
    </p>
@endif
