{{--
    Usage:
    <x-ui.toast title="Seat held" body="You are registered for the workshop." tone="ok" />
--}}
@props([
    'title' => '',
    'body' => '',
    'tone' => 'info',
])

<div
    {{ $attributes->merge(['class' => 'es-toast']) }}
    role="status"
    data-tone="{{ $tone }}"
>
    <div class="min-w-0">
        @if ($title !== '')
            <p class="text-sm font-semibold">{{ $title }}</p>
        @endif
        @if ($body !== '')
            <p class="es-toast-body mt-1 text-sm leading-relaxed">{{ $body }}</p>
        @endif
    </div>
</div>
