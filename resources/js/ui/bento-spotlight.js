const finePointer = () => window.matchMedia('(hover: hover) and (pointer: fine)').matches;

const reducedMotion = () => window.matchMedia('(prefers-reduced-motion: reduce)').matches;

export const registerBentoSpotlight = (Alpine) => {
    Alpine.data('bentoSpotlight', () => ({
        ready: false,
        init() {
            this.ready = finePointer() && ! reducedMotion();
            this.$el.style.setProperty('--es-spot', '0');
        },
        move(event) {
            if (! this.ready || event.pointerType === 'touch') {
                return;
            }

            const rect = this.$el.getBoundingClientRect();

            if (rect.width === 0 || rect.height === 0) {
                return;
            }

            const x = ((event.clientX - rect.left) / rect.width) * 100;
            const y = ((event.clientY - rect.top) / rect.height) * 100;
            this.$el.style.setProperty('--es-spot-x', `${x}%`);
            this.$el.style.setProperty('--es-spot-y', `${y}%`);
            this.$el.style.setProperty('--es-spot', '1');
        },
        leave() {
            this.$el.style.setProperty('--es-spot', '0');
        },
    }));
};
