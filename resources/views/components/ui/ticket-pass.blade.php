@props([
    'tone' => 'ink',
    'liquid' => false,
])

<div {{ $attributes->class(['es-ticket', 'es-ticket-paper' => $tone === 'paper', 'es-ticket-ink' => $tone !== 'paper']) }}>
    <span class="es-ticket-notch es-ticket-notch-start" aria-hidden="true"></span>
    <span class="es-ticket-notch es-ticket-notch-end" aria-hidden="true"></span>
    <div class="es-ticket-body">
        {{ $slot }}
        <div class="es-ticket-foil" @if ($liquid) data-liquid="pass" @endif aria-hidden="true"></div>
    </div>
    <div class="es-ticket-perforation" aria-hidden="true"></div>
</div>
