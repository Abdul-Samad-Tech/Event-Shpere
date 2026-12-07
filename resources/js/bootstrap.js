import axios from 'axios';
window.axios = axios;

window.axios.defaults.headers.common['X-Requested-With'] = 'XMLHttpRequest';

/**
 * Laravel Echo (optional) — skips when Reverb/Pusher env is missing,
 * and defers the websocket client until the page asks for realtime.
 */
const reverbKey = import.meta.env.VITE_REVERB_APP_KEY;

const csrfToken = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') ?? '';

const markEchoUnavailable = () => {
    window.dispatchEvent(new CustomEvent('echo:unavailable'));
};

let echoBooted = false;

const bootEcho = () => {
    if (echoBooted || !reverbKey) {
        if (!reverbKey) {
            markEchoUnavailable();
        }

        return;
    }

    echoBooted = true;

    import('laravel-echo').then(({ default: Echo }) => {
        import('pusher-js').then(({ default: Pusher }) => {
            window.Pusher = Pusher;
            window.Echo = new Echo({
                broadcaster: 'reverb',
                key: reverbKey,
                wsHost: import.meta.env.VITE_REVERB_HOST,
                wsPort: import.meta.env.VITE_REVERB_PORT ?? 80,
                wssPort: import.meta.env.VITE_REVERB_PORT ?? 443,
                forceTLS: (import.meta.env.VITE_REVERB_SCHEME ?? 'https') === 'https',
                enabledTransports: ['ws', 'wss'],
                authEndpoint: '/broadcasting/auth',
                auth: {
                    headers: {
                        'X-CSRF-TOKEN': csrfToken,
                    },
                },
            });
            window.dispatchEvent(new CustomEvent('echo:ready'));
        }).catch(markEchoUnavailable);
    }).catch(markEchoUnavailable);
};

window.EventSphereEcho = { boot: bootEcho };

const scheduleEcho = () => {
    if (!reverbKey) {
        markEchoUnavailable();

        return;
    }

    if (!document.querySelector('[data-echo], [x-data*="eventPulse"], [x-data*="sessionAgenda"], [x-data*="announcementToasts"], [x-data*="venueFloorPlan"], [x-data*="eventDayBoard"]')) {
        markEchoUnavailable();

        return;
    }

    const run = () => bootEcho();

    if ('requestIdleCallback' in window) {
        window.requestIdleCallback(run, { timeout: 2500 });
    } else {
        window.setTimeout(run, 1200);
    }
};

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', scheduleEcho);
} else {
    scheduleEcho();
}

document.addEventListener('livewire:navigated', scheduleEcho);
