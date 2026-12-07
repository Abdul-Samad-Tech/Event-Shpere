export const registerInstallPrompt = () => {
    const root = document.querySelector('[data-pwa-install]');

    if (!root || !('serviceWorker' in navigator)) {
        return;
    }

    if (window.matchMedia('(display-mode: standalone)').matches) {
        return;
    }

    const dismissKey = root.dataset.dismissKey || 'eventsphere-pwa-dismissed';

    if (window.sessionStorage.getItem(dismissKey) === '1') {
        return;
    }

    let deferred = null;

    window.addEventListener('beforeinstallprompt', (event) => {
        event.preventDefault();
        deferred = event;
        root.hidden = false;
    });

    root.querySelector('[data-pwa-install-accept]')?.addEventListener('click', async () => {
        if (!deferred) {
            return;
        }

        deferred.prompt();
        await deferred.userChoice;
        deferred = null;
        root.hidden = true;
    });

    root.querySelector('[data-pwa-install-dismiss]')?.addEventListener('click', () => {
        window.sessionStorage.setItem(dismissKey, '1');
        root.hidden = true;
    });
};
