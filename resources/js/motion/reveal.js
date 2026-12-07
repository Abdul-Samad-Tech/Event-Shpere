import { loadMotion } from './load';
import { motionPreset } from './presets';
import { prefersReducedMotion } from './reduced';

const NEAR_VIEWPORT = '600px 0px';

const whenNear = (el, callback) => {
    if (typeof IntersectionObserver === 'undefined') {
        callback();

        return () => {};
    }

    const observer = new IntersectionObserver((entries) => {
        if (entries.some((entry) => entry.isIntersecting)) {
            observer.disconnect();
            callback();
        }
    }, { rootMargin: NEAR_VIEWPORT });

    observer.observe(el);

    return () => observer.disconnect();
};

export { whenNear };

export const registerReveal = (Alpine) => {
    Alpine.directive('reveal', (el, { expression }, { cleanup }) => {
        if (prefersReducedMotion()) {
            return;
        }

        if (el.closest('[x-stagger]')) {
            return;
        }

        let stop = () => {};
        let cancelled = false;
        const delayMs = Number.parseFloat(expression);
        const delay = Number.isFinite(delayMs) ? delayMs / 1000 : 0;

        el.style.opacity = '0';

        const unobserve = whenNear(el, () => {
            loadMotion().then(({ animate, inView }) => {
                if (cancelled || !el.isConnected) {
                    el.style.opacity = '';

                    return;
                }

                stop = inView(el, () => {
                    animate(el, { opacity: [0, 1], y: [16, 0] }, {
                        duration: motionPreset.standard.duration,
                        delay,
                        ease: motionPreset.standard.ease,
                    });
                }, { margin: '0px 0px -8% 0px' });
            }).catch(() => {
                el.style.opacity = '';
            });
        });

        cleanup(() => {
            cancelled = true;
            unobserve();
            stop();
            el.style.opacity = '';
        });
    });
};
