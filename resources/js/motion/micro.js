import { loadMotion } from './load';
import { motionPreset } from './presets';
import { prefersReducedMotion } from './reduced';
import { gestureConfig, haptic } from './gestures';

const subtle = motionPreset.subtle.spring;
const standard = motionPreset.standard.spring;
const expressive = motionPreset.expressive.spring;

export const registerMicroInteractions = (Alpine) => {
    Alpine.data('successCheck', () => ({
        played: false,
        async init() {
            await this.play();
        },
        async play() {
            if (this.played) {
                return;
            }

            this.played = true;
            haptic(gestureConfig.vibrateSuccessMs);

            const mark = this.$refs.mark;
            const ring = this.$refs.ring;

            if (prefersReducedMotion() || !mark) {
                if (mark) {
                    mark.style.opacity = '1';
                    mark.style.transform = 'none';
                }

                return;
            }

            const { animate } = await loadMotion();

            if (ring) {
                animate(ring, { scale: [0.85, 1], opacity: [0, 1] }, subtle);
            }

            await animate(mark, { scale: [0.55, 1.08, 1], opacity: [0, 1] }, standard);
        },
    }));

    Alpine.data('badgeCelebrate', () => ({
        async init() {
            haptic([gestureConfig.vibrateMs, 24, gestureConfig.vibrateMs]);

            const card = this.$refs.card;
            const glow = this.$refs.glow;

            if (prefersReducedMotion()) {
                return;
            }

            const { animate } = await loadMotion();

            if (glow) {
                animate(glow, { opacity: [0, 0.55, 0.2], scale: [0.9, 1.08, 1] }, expressive);
            }

            if (card) {
                await animate(card, { scale: [0.94, 1.03, 1], opacity: [0, 1] }, expressive);
            }
        },
    }));
};
