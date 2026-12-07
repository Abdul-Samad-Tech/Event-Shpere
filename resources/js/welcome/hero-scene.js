const reduced = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;

const phone = () => window.matchMedia('(max-width: 767px)').matches;

const lowEnd = () => {
    const memory = navigator.deviceMemory;
    const cores = navigator.hardwareConcurrency;
    const saveData = navigator.connection && navigator.connection.saveData;

    if (saveData) {
        return true;
    }

    if (typeof memory === 'number' && memory < 4) {
        return true;
    }

    if (typeof cores === 'number' && cores < 4) {
        return true;
    }

    return false;
};

export const canRunHeroScene = () => !reduced() && !lowEnd() && !phone();

const inView = (canvas) => {
    const rect = canvas.getBoundingClientRect();

    return rect.bottom > 0 && rect.top < window.innerHeight;
};

export const bootHeroScene = () => {
    const canvas = document.getElementById('es-hero-scene');

    if (!canvas) {
        return;
    }

    let started = false;

    const start = () => {
        if (started || !canRunHeroScene() || !canvas.isConnected || !inView(canvas)) {
            return;
        }

        started = true;
        import('./ticket-field.js')
            .then(({ mountTicketField }) => {
                if (!canvas.isConnected || !canRunHeroScene()) {
                    return;
                }

                const stop = mountTicketField(canvas);
                window.addEventListener('pagehide', stop, { once: true });
            })
            .catch(() => {});
    };

    if ('IntersectionObserver' in window) {
        const watch = new IntersectionObserver((entries) => {
            if (!entries.some((entry) => entry.isIntersecting)) {
                return;
            }

            start();

            if (started) {
                watch.disconnect();
            }
        }, { rootMargin: '120px' });
        watch.observe(canvas);
    } else {
        start();
    }

    const wide = window.matchMedia('(min-width: 768px)');
    wide.addEventListener('change', start);
};
