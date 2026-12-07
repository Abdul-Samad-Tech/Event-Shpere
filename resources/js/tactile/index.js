import { loadMotion } from '../motion/load';
import { prefersReducedMotion } from '../motion/reduced';
import { motionPreset } from '../motion/presets';

const dialSpring = motionPreset.standard.spring;
const pressSpring = { type: 'spring', stiffness: 640, damping: 34, mass: 0.55 };

const coarsePointer = () => window.matchMedia('(pointer: coarse)').matches;

export const registerTactile = (Alpine) => {
    Alpine.data('themeSwitch', () => ({
        dark: document.documentElement.classList.contains('dark'),
        init() {
            this.dark = document.documentElement.classList.contains('dark');
        },
        toggle() {
            this.dark = !this.dark;
            document.documentElement.classList.toggle('dark', this.dark);
            localStorage.setItem('eventsphere-theme', this.dark ? 'dark' : 'light');
        },
    }));

    Alpine.data('capacityDial', (min, max) => ({
        min,
        max,
        animateFn: null,
        async init() {
            if (!prefersReducedMotion()) {
                try {
                    const { animate } = await loadMotion();
                    this.animateFn = animate;
                } catch (error) {
                    this.animateFn = null;
                }
            }

            this.nudge(false);
        },
        current() {
            const value = Number(this.$refs.number?.value || this.min);

            if (Number.isNaN(value)) {
                return this.min;
            }

            return value;
        },
        angle() {
            const span = Math.max(1, this.max - this.min);
            const clamped = Math.min(this.max, Math.max(this.min, this.current()));

            return -120 + ((clamped - this.min) / span) * 240;
        },
        nudge(spring) {
            const needle = this.$refs.needle;
            const range = this.$refs.range;

            if (range) {
                range.value = String(Math.min(this.max, Math.max(this.min, this.current())));
            }

            if (!needle) {
                return;
            }

            const rotate = this.angle();

            if (!spring || !this.animateFn || prefersReducedMotion()) {
                needle.style.transform = `rotate(${rotate}deg)`;

                return;
            }

            this.animateFn(needle, { rotate }, dialSpring);
        },
        setFromRange(raw) {
            const value = String(Math.round(Number(raw)));
            this.$refs.number.value = value;
            this.$refs.number.dispatchEvent(new Event('input', { bubbles: true }));
            this.nudge(true);
        },
    }));

    Alpine.data('tactileButton', (vibrate) => ({
        vibrate,
        down: false,
        animateFn: null,
        async init() {
            if (prefersReducedMotion()) {
                return;
            }

            try {
                const { animate } = await loadMotion();
                this.animateFn = animate;
            } catch (error) {
                this.animateFn = null;
            }
        },
        press(event) {
            if (this.down) {
                return;
            }

            this.down = true;
            this.$el.classList.add('is-down');

            if (this.vibrate && event.pointerType && event.pointerType !== 'mouse' && coarsePointer() && !prefersReducedMotion() && navigator.vibrate) {
                navigator.vibrate(12);
            }

            if (!this.animateFn || prefersReducedMotion()) {
                return;
            }

            this.animateFn(this.$el, { y: 1 }, pressSpring);
        },
        release() {
            if (!this.down) {
                return;
            }

            this.down = false;
            this.$el.classList.remove('is-down');

            if (!this.animateFn || prefersReducedMotion()) {
                return;
            }

            const animation = this.animateFn(this.$el, { y: 0 }, pressSpring);

            animation?.finished?.then(() => {
                if (!this.down) {
                    this.$el.style.transform = '';
                }
            });
        },
    }));
};
