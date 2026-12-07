<div
    class="es-pwa-banner"
    data-pwa-install
    data-dismiss-key="{{ \App\Constants\PwaConstant::DISMISS_KEY }}"
    hidden
>
    <p class="es-pwa-banner-title">{{ \App\Constants\PwaConstant::LABEL_INSTALL }}</p>
    <p class="es-pwa-banner-body">{{ \App\Constants\PwaConstant::LABEL_INSTALL_BODY }}</p>
    <div class="es-pwa-banner-actions">
        <button type="button" class="es-btn es-btn-outline" data-pwa-install-accept>
            {{ \App\Constants\PwaConstant::LABEL_INSTALL }}
        </button>
        <button type="button" class="es-btn es-btn-outline" data-pwa-install-dismiss>
            {{ \App\Constants\PwaConstant::LABEL_INSTALL_DISMISS }}
        </button>
    </div>
</div>
