import { loadMotion } from './load';
import { motionPreset } from './presets';
import { prefersReducedMotion } from './reduced';

let insideTransition = false;

const destinationHref = (url) => {
    if (!url) {
        return '';
    }

    return typeof url === 'string' ? url : url.href || String(url);
};

const swapTo = (href) => new Promise((resolve) => {
    let settled = false;
    const finish = () => {
        if (settled) {
            return;
        }

        settled = true;
        resolve();
    };

    document.addEventListener('livewire:navigated', finish, { once: true });
    window.setTimeout(finish, 4000);
    insideTransition = true;
    window.Alpine.navigate(href);
    insideTransition = false;
});

export const registerNavigateTransitions = () => {
    document.addEventListener('livewire:navigate', (event) => {
        if (insideTransition || event.detail?.history) {
            return;
        }

        if (prefersReducedMotion() || typeof document.startViewTransition !== 'function') {
            return;
        }

        const href = destinationHref(event.detail?.url);

        if (!href || !window.Alpine?.navigate) {
            return;
        }

        event.preventDefault();

        let started = false;
        const run = () => {
            started = true;

            return swapTo(href);
        };

        const fallback = () => {
            if (started || window.location.href === href) {
                return;
            }

            insideTransition = true;
            window.Alpine.navigate(href);
            insideTransition = false;
        };

        loadMotion()
            .then(({ animateView }) => {
                if (typeof animateView !== 'function') {
                    if (typeof document.startViewTransition === 'function') {
                        document.startViewTransition(() => run());

                        return;
                    }

                    fallback();

                    return;
                }

                animateView(run)
                    .old({ opacity: 0 }, { duration: motionPreset.subtle.duration })
                    .new({ opacity: 1 }, { duration: motionPreset.standard.duration })
                    .catch(fallback);
            })
            .catch(fallback);
    });
};
