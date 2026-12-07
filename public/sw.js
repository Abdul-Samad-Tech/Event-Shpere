const CACHE_NAME = 'eventsphere-pwa-v3';
const OFFLINE_URL = '/offline';

const isEventDayAsset = (url) => {
    const path = url.pathname;

    return path === '/dashboard/event-day'
        || path === '/schedule'
        || path === '/schedule.ics'
        || path === '/dashboard/participant';
};

self.addEventListener('install', (event) => {
    event.waitUntil(
        caches.open(CACHE_NAME).then((cache) => cache.addAll([
            OFFLINE_URL,
            '/manifest.webmanifest',
            '/icons/icon.svg',
        ]))
    );
    self.skipWaiting();
});

self.addEventListener('activate', (event) => {
    event.waitUntil(
        caches.keys().then((keys) => Promise.all(
            keys.filter((key) => key !== CACHE_NAME).map((key) => caches.delete(key))
        ))
    );
    self.clients.claim();
});

self.addEventListener('fetch', (event) => {
    const request = event.request;

    if (request.method !== 'GET') {
        return;
    }

    const url = new URL(request.url);

    if (isEventDayAsset(url)) {
        event.respondWith(staleWhileRevalidate(request));

        return;
    }

    event.respondWith(
        fetch(request)
            .then((response) => {
                const copy = response.clone();
                caches.open(CACHE_NAME).then((cache) => cache.put(request, copy));

                return response;
            })
            .catch(async () => {
                const cached = await caches.match(request);

                if (cached) {
                    return cached;
                }

                if (request.mode === 'navigate') {
                    const offline = await caches.match(OFFLINE_URL);

                    if (offline) {
                        return offline;
                    }
                }

                return new Response('Offline', {
                    status: 503,
                    headers: { 'Content-Type': 'text/plain' },
                });
            })
    );
});

const staleWhileRevalidate = async (request) => {
    const cache = await caches.open(CACHE_NAME);
    const cached = await cache.match(request);

    const network = fetch(request)
        .then((response) => {
            cache.put(request, response.clone());

            return response;
        })
        .catch(() => null);

    if (cached) {
        network.catch(() => null);

        return cached;
    }

    const fresh = await network;

    if (fresh) {
        return fresh;
    }

    if (request.mode === 'navigate') {
        const offline = await caches.match(OFFLINE_URL);

        if (offline) {
            return offline;
        }
    }

    return new Response('Offline', {
        status: 503,
        headers: { 'Content-Type': 'text/plain' },
    });
};
