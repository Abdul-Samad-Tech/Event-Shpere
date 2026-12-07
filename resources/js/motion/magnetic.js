import { loadMotion } from './load';
import { claimTransform, magneticSpring, prefersReducedMotion } from './reduced';

const maxOffset = 8;

const clamp = (value, min, max) => Math.min(max, Math.max(min, value));

export const registerMagnetic = (Alpine) => {
    Alpine.directive('magnetic', (el, _binding, { cleanup }) => {
        if (prefersReducedMotion() || window.matchMedia('(pointer: coarse)').matches) {
            return;
        }

        const release = claimTransform(el);
        let cancel = () => {};
        let cancelled = false;

        loadMotion().then(({ animate, hover }) => {
            if (cancelled || !el.isConnected) {
                return;
            }

            let frame = 0;
            const point = { x: 0, y: 0 };
            let generation = 0;

            cancel = hover(el, () => {
                const token = ++generation;
                el.style.willChange = 'transform';

                const move = (event) => {
                    point.x = event.clientX;
                    point.y = event.clientY;

                    if (frame) {
                        return;
                    }

                    frame = window.requestAnimationFrame(() => {
                        frame = 0;

                        const rect = el.getBoundingClientRect();
                        const x = clamp((point.x - (rect.left + rect.width / 2)) * 0.28, -maxOffset, maxOffset);
                        const y = clamp((point.y - (rect.top + rect.height / 2)) * 0.28, -maxOffset, maxOffset) - 2;

                        animate(el, { x, y }, magneticSpring);
                    });
                };

                el.addEventListener('pointermove', move);

                return () => {
                    el.removeEventListener('pointermove', move);

                    if (frame) {
                        window.cancelAnimationFrame(frame);
                        frame = 0;
                    }

                    const animation = animate(el, { x: 0, y: 0 }, magneticSpring);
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
