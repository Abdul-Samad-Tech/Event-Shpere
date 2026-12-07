import { loadMotion } from './load';
import { prefersReducedMotion, tiltSpring } from './reduced';

const maxTilt = 6;

export const registerTilt = (Alpine) => {
    Alpine.directive('tilt', (el, _binding, { cleanup }) => {
        if (prefersReducedMotion() || window.matchMedia('(pointer: coarse)').matches) {
            return;
        }

        let cancel = () => {};
        let cancelled = false;
        const previousTransition = el.style.transition;

        loadMotion().then(({ animate, hover }) => {
            if (cancelled || !el.isConnected) {
                return;
            }

            if (el.parentElement && !el.parentElement.style.perspective) {
                el.parentElement.style.perspective = '900px';
            }

            el.style.transition = 'box-shadow 0.35s ease, border-color 0.35s ease';
            el.style.transformStyle = 'preserve-3d';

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
                        const px = (point.x - rect.left) / rect.width - 0.5;
                        const py = (point.y - rect.top) / rect.height - 0.5;

                        animate(el, {
                            rotateX: py * -maxTilt,
                            rotateY: px * maxTilt,
                            y: -7,
                        }, tiltSpring);
                    });
                };

                el.addEventListener('pointermove', move);

                return () => {
                    el.removeEventListener('pointermove', move);

                    if (frame) {
                        window.cancelAnimationFrame(frame);
                        frame = 0;
                    }

                    const animation = animate(el, { rotateX: 0, rotateY: 0, y: 0 }, tiltSpring);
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
            el.style.transition = previousTransition;
            el.style.willChange = '';
        });
    });
};
