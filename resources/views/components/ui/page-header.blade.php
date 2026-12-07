@props([
    'kicker' => '',
    'title' => '',
    'lede' => '',
])

<div {{ $attributes->class(['es-page-head']) }}>
    @if ($kicker !== '')
        <p class="es-kicker">{{ $kicker }}</p>
    @endif

    @if ($title !== '')
        <h1 class="es-title">{{ $title }}</h1>
    @endif

    @if ($lede !== '')
        <p class="es-lede">{{ $lede }}</p>
    @endif

    {{ $slot }}
</div>
