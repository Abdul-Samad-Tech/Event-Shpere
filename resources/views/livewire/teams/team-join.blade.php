<div class="es-page es-page-narrow">
    <x-ui.page-header
        kicker="{{ \App\Constants\TeamConstant::LABEL_YOUR_TEAM }}"
        title="{{ \App\Constants\TeamConstant::LABEL_INVITE }}"
    />

    @if ($error !== '')
        <p class="es-team-error" role="alert">{{ $error }}</p>
    @endif
</div>
