import { LIVE_TICK_MS } from './live-counter.constant.js';
import { formatCountdown } from './countdown-format.js';

const readNumberAttribute = (element, name, fallback) => {
    const raw = element.getAttribute(name);
    const parsed = Number(raw);

    return Number.isFinite(parsed) ? parsed : fallback;
};

/**
 * @param {number} initialSeconds
 * @param {string} initialStatus
 * @param {string} upcomingStatus
 * @param {string} liveLabel
 * @param {string} endedLabel
 * @param {string} endedStatus
 */
export const createLiveCountdown = (
    initialSeconds,
    initialStatus,
    upcomingStatus,
    liveStatus,
    liveLabel,
    endedLabel,
    endedStatus,
) => ({
    seconds: initialSeconds,
    status: initialStatus,
    upcomingStatus,
    liveStatus,
    liveLabel,
    endedLabel,
    endedStatus,
    timerId: 0,
    init() {
        const observer = new MutationObserver(() => {
            this.seconds = readNumberAttribute(this.$el, 'data-seconds', this.seconds);
            const nextStatus = this.$el.getAttribute('data-status');
            if (nextStatus) {
                this.status = nextStatus;
            }
        });
        observer.observe(this.$el, { attributes: true, attributeFilter: ['data-seconds', 'data-status'] });
        this.timerId = window.setInterval(() => this.tick(), LIVE_TICK_MS);
    },
    destroy() {
        window.clearInterval(this.timerId);
    },
    tick() {
        if (this.status !== this.upcomingStatus) {
            return;
        }

        if (this.seconds > 0) {
            this.seconds -= 1;
        }

        if (this.seconds <= 0) {
            this.status = this.liveStatus;
        }
    },
    label() {
        return formatCountdown(
            this.seconds,
            this.status,
            this.upcomingStatus,
            this.liveLabel,
            this.endedLabel,
            this.endedStatus,
        );
    },
});

/**
 * @param {number} initialSeconds
 * @param {number} rotationSeconds
 */
export const createQrCountdown = (initialSeconds, rotationSeconds) => ({
    seconds: initialSeconds,
    rotationSeconds,
    timerId: 0,
    init() {
        const observer = new MutationObserver(() => {
            this.seconds = readNumberAttribute(this.$el, 'data-seconds', this.seconds);
        });
        observer.observe(this.$el, { attributes: true, attributeFilter: ['data-seconds'] });
        this.timerId = window.setInterval(() => this.tick(), LIVE_TICK_MS);
    },
    destroy() {
        window.clearInterval(this.timerId);
    },
    tick() {
        if (this.seconds > 0) {
            this.seconds -= 1;
            return;
        }

        this.seconds = this.rotationSeconds;
        this.$wire.$refresh();
    },
    percent() {
        return Math.round((this.seconds / Math.max(this.rotationSeconds, 1)) * 100);
    },
});
