import { loadMotion } from './load';
import { claimTransform, prefersReducedMotion, pressSpring } from './reduced';

export const registerPress = (Alpine) => {
    Alpine.directive('press', (el, _binding, { cleanup }) => {
        if (prefersReducedMotion()) {
            return;
        }

        const release = claimTransform(el);
        let cancel = () => {};
        let cancelled = false;

        loadMotion().then(({ animate, press }) => {
            if (cancelled || !el.isConnected) {
                return;
            }

            let generation = 0;

            cancel = press(el, () => {
                const token = ++generation;
                el.style.willChange = 'transform';
                animate(el, { scale: 0.97 }, pressSpring);

                return () => {
                    const animation = animate(el, { scale: 1 }, pressSpring);
                    animation.finished?.then(() => {
                        if (token === generation) {
                            el.style.willChange = '';
                        }
                    }).catch(() => {});
                };
            });
        });

        cleanup(() => {
            cancelled = true;
            cancel();
            release();
            el.style.willChange = '';
        });
    });
};
