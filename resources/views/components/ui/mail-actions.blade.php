@props([
    'gmailUrl',
    'mailtoUrl',
    'gmailLabel' => \App\Constants\MailtoConstant::LABEL_OPEN_GMAIL,
    'mailtoLabel' => \App\Constants\MailtoConstant::LABEL_EMAIL_APP,
])

<div {{ $attributes->class(['inline-flex flex-wrap items-center gap-2']) }}>
    <a
        href="{{ $gmailUrl }}"
        target="_blank"
        rel="noopener noreferrer"
        class="es-btn es-btn-primary"
    >
        {{ $gmailLabel }}
    </a>
    <a
        href="{{ $mailtoUrl }}"
        class="es-btn es-btn-outline"
    >
        {{ $mailtoLabel }}
    </a>
</div>
