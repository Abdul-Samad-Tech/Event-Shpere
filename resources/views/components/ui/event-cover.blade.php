@props([
    'url' => null,
    'alt' => '',
    'ratio' => 'aspect-[16/9]',
    'eager' => false,
    'srcset' => null,
    'sizes' => '(min-width: 1280px) 33vw, (min-width: 640px) 50vw, 100vw',
])

<div {{ $attributes->class(['es-event-cover relative overflow-hidden bg-gradient-to-br from-teal-900 via-teal-800 to-navy-900', $ratio]) }}>
    @if (filled($url))
        <img
            src="{{ $url }}"
            alt="{{ $alt }}"
            width="800"
            height="450"
            class="absolute inset-0 h-full w-full max-w-none object-cover object-center"
            loading="{{ $eager ? 'eager' : 'lazy' }}"
            decoding="async"
            fetchpriority="{{ $eager ? 'high' : 'low' }}"
            sizes="{{ $sizes }}"
            @if (filled($srcset)) srcset="{{ $srcset }}" @endif
        >
    @endif
</div>
