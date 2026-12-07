/**
 * @param {number} from
 * @param {number} to
 * @param {number} duration
 * @param {(value: number) => void} onFrame
 */
const animateValue = (from, to, duration, onFrame) => {
    if (from === to) {
        onFrame(to);
        return;
    }

    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        onFrame(to);
        return;
    }

    const begin = performance.now();
    const tick = (now) => {
        const progress = Math.min((now - begin) / duration, 1);
        const eased = 1 - Math.pow(1 - progress, 3);
        onFrame(Math.round(from + (to - from) * eased));
        if (progress < 1) {
            window.requestAnimationFrame(tick);
        }
    };

    window.requestAnimationFrame(tick);
};

/**
 * @param {number} initial
 * @param {number} duration
 * @param {boolean} countUp
 */
export const createNumberTicker = (initial, duration, countUp = false) => ({
    display: initial,
    target: initial,
    duration,
    init() {
        const reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

        if (countUp && !reduced && this.target > 0) {
            this.display = 0;
            const run = () => {
                animateValue(0, this.target, this.duration, (value) => {
                    this.display = value;
                });
            };

            if ('IntersectionObserver' in window) {
                const visibility = new IntersectionObserver((entries) => {
                    if (!entries.some((entry) => entry.isIntersecting)) {
                        return;
                    }

                    visibility.disconnect();
                    run();
                }, { threshold: 0.15 });
                visibility.observe(this.$el);
            } else {
                run();
            }
        }

        const observer = new MutationObserver(() => {
            const next = Number(this.$el.getAttribute('data-target'));
            if (!Number.isFinite(next) || next === this.target) {
                return;
            }

            animateValue(this.display, next, this.duration, (value) => {
                this.display = value;
            });
            this.target = next;
        });
        observer.observe(this.$el, { attributes: true, attributeFilter: ['data-target'] });
    },
});
