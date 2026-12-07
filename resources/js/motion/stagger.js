import { loadMotion } from './load';
import { motionPreset } from './presets';
import { prefersReducedMotion } from './reduced';
import { whenNear } from './reveal';

export const registerStagger = (Alpine) => {
    Alpine.directive('stagger', (el, _binding, { cleanup }) => {
        if (prefersReducedMotion()) {
            return;
        }

        let seen = false;
        let motion = null;
        let cancelled = false;
        let stop = () => {};

        const mark = (node) => {
            if (node.nodeType !== 1) {
                return;
            }

            node.dataset.motionStaggered = '1';
            node.style.opacity = '0';
        };

        const play = (nodes) => {
            if (!motion) {
                return;
            }

            const { animate, stagger } = motion;
            const fresh = nodes.filter((node) => node.nodeType === 1 && node.dataset.motionPlayed !== '1');

            if (!fresh.length) {
                return;
            }

            animate(fresh, { opacity: [0, 1], y: [16, 0] }, {
                delay: stagger(motionPreset.subtle.duration / 3),
                duration: motionPreset.expressive.duration,
                ease: motionPreset.expressive.ease,
            });
            fresh.forEach((node) => {
                node.dataset.motionPlayed = '1';
            });
        };

        [...el.children].forEach(mark);

        const observer = new MutationObserver((records) => {
            const added = [];

            records.forEach((record) => {
                record.addedNodes.forEach((node) => {
                    if (node.nodeType === 1) {
                        mark(node);
                        added.push(node);
                    }
                });
            });

            if (seen) {
                play(added);
            }
        });
        observer.observe(el, { childList: true });

        const unobserve = whenNear(el, () => {
            loadMotion().then((api) => {
                if (cancelled || !el.isConnected) {
                    return;
                }

                motion = api;
                stop = api.inView(el, () => {
                    seen = true;
                    play([...el.children]);
                }, { margin: '0px 0px -8% 0px' });
            }).catch(() => {
                [...el.children].forEach((node) => {
                    if (node.nodeType === 1) {
                        node.style.opacity = '';
                    }
                });
            });
        });

        cleanup(() => {
            cancelled = true;
            unobserve();
            observer.disconnect();
            stop();
            [...el.children].forEach((node) => {
                if (node.nodeType === 1 && node.dataset.motionPlayed !== '1') {
                    node.style.opacity = '';
                }
            });
        });
    });
};
