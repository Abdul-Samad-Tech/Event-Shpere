import './a11y/menu-key';
import './bootstrap';
import './motion';
import { haptic, registerGestures } from './motion/gestures';
import { registerCheckInChart } from './ops/checkin-chart';
import { createLiveCountdown, createQrCountdown } from './live/live-countdown';
import { createNumberTicker } from './live/number-ticker';
import { registerCommandPalette } from './command/palette';
import { createVenueFloorPlan } from './venue/venue-stage';
import { registerInstallPrompt } from './pwa/install';
import { registerServiceWorker } from './pwa/register';
import {
    AJAX_PROGRESS_ACTIVE_CLASS,
    AJAX_PROGRESS_ID,
    NAV_SKELETON_ACTIVE_CLASS,
    NAV_SKELETON_ID,
} from './ui/skeleton.constant';
import { bootLiquidGlass } from './ui/liquid-glass';
import { bootShellChrome } from './ui/shell-chrome';
import { registerBentoSpotlight } from './ui/bento-spotlight';

window.loadHtml5Qrcode = async () => {
    const module = await import('html5-qrcode');

    return module.Html5Qrcode;
};

let swalModule = null;

const loadSwal = async () => {
    if (!swalModule) {
        swalModule = (await import('sweetalert2')).default;
    }

    return swalModule;
};

const csrfToken = () => {
    const meta = document.querySelector('meta[name="csrf-token"]');

    return meta ? meta.getAttribute('content') : '';
};

const isoUtcNow = () => {
    return new Date().toISOString();
};

const flashCheckIn = async (ok) => {
    const panel = document.getElementById('es-checkin-flash');

    if (!panel) {
        return;
    }

    panel.classList.toggle('is-ok', ok);
    panel.classList.toggle('is-bad', !ok);
    const label = panel.querySelector('[data-flash-label]');

    if (label) {
        label.textContent = ok ? panel.dataset.okLabel || '' : panel.dataset.badLabel || '';
    }

    panel.classList.add('is-on');
    window.setTimeout(() => panel.classList.remove('is-on'), 700);
    const { celebrateCheckIn } = await import('./checkin/feedback');
    celebrateCheckIn(ok);
};

window.esToast = async (options = {}) => {
    const Swal = await loadSwal();
    const { actionLabel, onAction, ...rest } = options;
    const hasAction = typeof actionLabel === 'string' && actionLabel !== '';

    const result = await Swal.fire({
        toast: true,
        position: 'top-end',
        showConfirmButton: hasAction,
        confirmButtonText: hasAction ? actionLabel : undefined,
        timer: hasAction ? 5000 : 2200,
        timerProgressBar: hasAction,
        customClass: {
            popup: 'es-swal-toast',
            confirmButton: 'es-swal-toast-action',
        },
        ...rest,
    });

    if (result.isConfirmed && typeof onAction === 'function') {
        onAction();
    }

    return result;
};
window.esToastUndo = (options = {}) => window.esToast({
    icon: 'info',
    timer: 5000,
    ...options,
});
window.esConfirm = async (options = {}) => {
    const Swal = await loadSwal();

    return Swal.fire({
        showCancelButton: true,
        buttonsStyling: false,
        customClass: {
            popup: 'es-swal-modal',
            confirmButton: 'es-swal-confirm',
            cancelButton: 'es-swal-cancel',
        },
        ...options,
    });
};
window.EventSphereCheckin = {
    async verifyLocal(...args) {
        const { verifyLocal } = await import('./checkin/rotating-qr');

        return verifyLocal(...args);
    },
    async saveRoster(...args) {
        const store = await import('./checkin/offline-store');

        return store.saveRoster(...args);
    },
    async loadRoster(...args) {
        const store = await import('./checkin/offline-store');

        return store.loadRoster(...args);
    },
    async enqueueCheckIn(...args) {
        const store = await import('./checkin/offline-store');

        return store.enqueueCheckIn(...args);
    },
    async pendingCheckIns(...args) {
        const store = await import('./checkin/offline-store');

        return store.pendingCheckIns(...args);
    },
    async clearCheckIns(...args) {
        const store = await import('./checkin/offline-store');

        return store.clearCheckIns(...args);
    },
    flashCheckIn,
    async celebrate(...args) {
        const { celebrateCheckIn } = await import('./checkin/feedback');

        return celebrateCheckIn(...args);
    },
    isoUtcNow,
    csrfToken,
};

registerServiceWorker();
registerInstallPrompt();

const burstConfetti = () => {
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        return;
    }

    const canvas = document.createElement('canvas');
    canvas.className = 'pointer-events-none fixed inset-0 z-[90]';
    canvas.width = window.innerWidth;
    canvas.height = window.innerHeight;
    document.body.appendChild(canvas);
    const ctx = canvas.getContext('2d');
    const bits = Array.from({ length: 80 }, () => ({
        x: Math.random() * canvas.width,
        y: -20,
        r: 3 + Math.random() * 4,
        c: Math.random() > 0.5 ? '#e85d4c' : '#14b8a6',
        s: 2 + Math.random() * 4,
    }));
    let frame = 0;
    const tick = () => {
        if (!ctx) {
            return;
        }

        ctx.clearRect(0, 0, canvas.width, canvas.height);
        bits.forEach((bit) => {
            bit.y += bit.s;
            ctx.fillStyle = bit.c;
            ctx.fillRect(bit.x, bit.y, bit.r, bit.r * 1.6);
        });
        frame += 1;

        if (frame < 70) {
            window.requestAnimationFrame(tick);
        } else {
            canvas.remove();
        }
    };
    tick();
};

let alpineDataRegistered = false;

const registerAlpineData = () => {
    if (alpineDataRegistered || !window.Alpine) {
        return;
    }

    alpineDataRegistered = true;
    registerGestures(window.Alpine);
    registerBentoSpotlight(window.Alpine);
    registerCommandPalette();
    registerCheckInChart();
    window.Alpine.data('ticketPass', (autoFlip) => ({
        flipped: !autoFlip,
        init() {
            if (autoFlip) {
                window.setTimeout(() => {
                    this.flipped = true;
                }, 450);
            }
        },
        toggle() {
            this.flipped = !this.flipped;
        },
    }));
    window.Alpine.data('venueFloorPlan', createVenueFloorPlan);
    window.Alpine.data('eventDayBoard', (offlineUrl, scheduleUrl, scheduleIcsUrl) => ({
        wakeLock: null,
        offlineReady: false,
        async init() {
            await this.warmOffline([offlineUrl, scheduleUrl, scheduleIcsUrl]);
            await this.requestWakeLock();
            this.onVisibility = () => {
                if (document.visibilityState === 'visible') {
                    this.requestWakeLock();
                }
            };
            document.addEventListener('visibilitychange', this.onVisibility);
        },
        destroy() {
            document.removeEventListener('visibilitychange', this.onVisibility);
            this.releaseWakeLock();
        },
        async requestWakeLock() {
            if (! navigator.wakeLock?.request || document.visibilityState !== 'visible') {
                return;
            }

            try {
                this.wakeLock = await navigator.wakeLock.request('screen');
                this.wakeLock.addEventListener('release', () => {
                    this.wakeLock = null;
                });
            } catch {
                this.wakeLock = null;
            }
        },
        async releaseWakeLock() {
            try {
                await this.wakeLock?.release();
            } catch {
                // Already released.
            }

            this.wakeLock = null;
        },
        async warmOffline(urls) {
            const targets = urls.filter((url) => typeof url === 'string' && url !== '');

            try {
                await Promise.all(targets.map((url) => fetch(url, {
                    credentials: 'same-origin',
                    headers: { Accept: 'application/json, text/html, text/calendar, */*' },
                })));
                this.offlineReady = true;
            } catch {
                this.offlineReady = false;
            }
        },
    }));
    window.Alpine.data('liveCountdown', createLiveCountdown);
    window.Alpine.data('qrCountdown', createQrCountdown);
    window.Alpine.data('numberTicker', createNumberTicker);
    window.Alpine.data('sessionAgenda', (channel, waitMs) => ({
        channel,
        clock: Date.now(),
        timer: null,
        watchTimer: null,
        usingSocket: false,
        unsubscribe: null,
        init() {
            this.timer = window.setInterval(() => {
                this.clock = Date.now();
            }, 1000);
            this.watchTimer = window.setInterval(() => this.syncConnection(), 2000);
            const boot = () => this.bindSocket();

            if (window.Echo) {
                boot();
            } else {
                window.addEventListener('echo:ready', boot, { once: true });
                window.addEventListener('echo:unavailable', () => this.showPolling(), { once: true });
            }

            window.setTimeout(() => {
                if (!this.usingSocket) {
                    this.showPolling();
                }
            }, waitMs);
        },
        destroy() {
            if (this.timer) {
                window.clearInterval(this.timer);
            }

            if (this.watchTimer) {
                window.clearInterval(this.watchTimer);
            }

            if (typeof this.unsubscribe === 'function') {
                this.unsubscribe();
            }
        },
        bindSocket() {
            const echo = window.Echo;

            if (!echo?.connector?.onConnectionChange) {
                this.showPolling();

                return;
            }

            this.unsubscribe = echo.connector.onConnectionChange((connection) => {
                if (connection === 'connected') {
                    this.markLive();

                    return;
                }

                if (connection === 'disconnected' || connection === 'failed' || connection === 'reconnecting') {
                    this.usePolling();
                }
            });

            echo.channel(this.channel).listen('SessionScheduleUpdated', () => {
                this.$wire.refreshAgenda();
            });

            if (echo.connectionStatus() === 'connected') {
                this.markLive();
            }
        },
        syncConnection() {
            const current = window.Echo?.connectionStatus?.();

            if (current === 'connected' && !this.usingSocket) {
                this.markLive();
            }

            if ((current === 'disconnected' || current === 'failed') && this.usingSocket) {
                this.usePolling();
            }
        },
        markLive() {
            this.usingSocket = true;
            this.$wire.setPolling(false);
        },
        showPolling() {
            this.usingSocket = false;
        },
        usePolling() {
            const resume = this.usingSocket;
            this.usingSocket = false;

            if (resume) {
                this.$wire.setPolling(true);
            }
        },
        role(start, end) {
            const opens = Date.parse(start);
            const closes = Date.parse(end);

            if (Number.isNaN(opens) || Number.isNaN(closes)) {
                return '';
            }

            if (this.clock >= opens && this.clock < closes) {
                return 'is-now';
            }

            let next = null;
            this.$root.querySelectorAll('[data-session-start]').forEach((node) => {
                const value = Date.parse(node.getAttribute('data-session-start') || '');

                if (!Number.isNaN(value) && value > this.clock && (next === null || value < next)) {
                    next = value;
                }
            });

            return next !== null && opens === next ? 'is-next' : '';
        },
    }));
    window.Alpine.data('coverParallax', () => ({
        offset: 0,
        reduced: false,
        onScroll: null,
        init() {
            this.reduced = window.matchMedia('(prefers-reduced-motion: reduce)').matches;

            if (this.reduced) {
                return;
            }

            this.onScroll = () => {
                const rect = this.$el.getBoundingClientRect();
                this.offset = Math.max(-40, Math.min(80, -rect.top * 0.28));
            };
            this.onScroll();
            window.addEventListener('scroll', this.onScroll, { passive: true });
        },
        destroy() {
            if (this.onScroll) {
                window.removeEventListener('scroll', this.onScroll);
            }
        },
        offsetStyle() {
            if (this.reduced) {
                return 'transform: none';
            }

            return `transform: translate3d(0, ${this.offset}px, 0) scale(1.08)`;
        },
    }));
    window.Alpine.data('eventShare', (url, title, text, copiedTitle) => ({
        open: false,
        async share() {
            if (typeof navigator.share === 'function') {
                try {
                    await navigator.share({ title, text, url });
                    this.open = false;

                    return;
                } catch (error) {
                    if (error && error.name === 'AbortError') {
                        return;
                    }
                }
            }

            this.open = !this.open;
        },
        async copy() {
            try {
                await navigator.clipboard.writeText(url);
            } catch (error) {
                const field = document.createElement('textarea');
                field.value = url;
                field.setAttribute('readonly', '');
                field.style.position = 'fixed';
                field.style.left = '-9999px';
                document.body.appendChild(field);
                field.select();
                document.execCommand('copy');
                field.remove();
            }

            this.open = false;
            window.esToast?.({
                icon: 'success',
                title: copiedTitle,
                timer: 1800,
            });
        },
    }));
    window.Alpine.data('slideConfirm', () => ({
        progress: 0,
        max: 0,
        dragging: false,
        startX: 0,
        startProgress: 0,
        busy: false,
        measure() {
            const track = this.$refs.track;
            const knob = this.$refs.knob;

            if (!track || !knob) {
                return;
            }

            this.max = Math.max(0, track.clientWidth - knob.offsetWidth - 8);
        },
        start(event) {
            if (this.busy) {
                return;
            }

            this.measure();
            this.dragging = true;
            this.startX = event.clientX;
            this.startProgress = this.progress;
            event.currentTarget.setPointerCapture?.(event.pointerId);
        },
        move(event) {
            if (!this.dragging) {
                return;
            }

            const rtl = document.documentElement.dir === 'rtl';
            const delta = rtl ? this.startX - event.clientX : event.clientX - this.startX;
            const next = this.startProgress + delta;
            this.progress = Math.min(this.max, Math.max(0, next));
        },
        async finish() {
            if (!this.dragging) {
                return;
            }

            this.dragging = false;

            if (this.max > 0 && this.progress >= this.max * 0.85) {
                await this.confirm();

                return;
            }

            this.progress = 0;
        },
        async confirm() {
            if (this.busy) {
                return;
            }

            this.progress = this.max;
            this.busy = true;
            haptic(28);

            try {
                const pending = typeof this.$wire?.register === 'function' ? this.$wire.register() : null;

                if (pending && typeof pending.then === 'function') {
                    await pending;

                    return;
                }

                this.$dispatch('request-register');
            } finally {
                this.busy = false;
                this.progress = 0;
            }
        },
        onKey(event) {
            if (event.key === 'ArrowRight') {
                event.preventDefault();
                this.measure();
                this.progress = Math.min(this.max, this.progress + this.max * 0.25);

                if (this.progress >= this.max * 0.85) {
                    this.confirm();
                }
            }

            if (event.key === 'ArrowLeft') {
                event.preventDefault();
                this.progress = Math.max(0, this.progress - this.max * 0.25);
            }

            if (event.key === 'Enter' || event.key === ' ') {
                event.preventDefault();
                this.confirm();
            }
        },
        knobStyle() {
            const shift = document.documentElement.dir === 'rtl' ? -this.progress : this.progress;

            return `transform: translate3d(${shift}px, 0, 0)`;
        },
        percent() {
            if (this.max <= 0) {
                return 0;
            }

            return Math.round((this.progress / this.max) * 100);
        },
    }));
    window.Alpine.data('eventPulse', (channel, waitMs) => ({
        channel,
        status: 'connecting',
        usingSocket: false,
        unsubscribe: null,
        watchTimer: null,
        init() {
            this.$watch('status', () => this.paint());
            this.paint();
            this.watchTimer = window.setInterval(() => this.syncConnection(), 2000);

            const boot = () => this.bindSocket();

            if (window.Echo) {
                boot();
            } else {
                window.addEventListener('echo:ready', boot, { once: true });
                window.addEventListener('echo:unavailable', () => this.showPolling(), { once: true });
            }

            window.setTimeout(() => {
                if (!this.usingSocket) {
                    this.showPolling();
                }
            }, waitMs);
        },
        bindSocket() {
            const echo = window.Echo;

            if (!echo?.connector?.onConnectionChange) {
                this.showPolling();

                return;
            }

            this.unsubscribe = echo.connector.onConnectionChange((connection) => {
                if (connection === 'connected') {
                    this.markLive();

                    return;
                }

                if (connection === 'disconnected' || connection === 'failed' || connection === 'reconnecting') {
                    this.usePolling();
                }
            });

            echo.channel(this.channel)
                .listen('SeatCountUpdated', (payload) => {
                    this.$wire.updateSeatCount(payload.seats_remaining, payload.registered_count);
                })
                .listen('CheckedInCountUpdated', (payload) => {
                    this.$wire.updateCheckedInCount(payload.checked_in_count);
                });

            if (echo.connectionStatus() === 'connected') {
                this.markLive();
            }
        },
        syncConnection() {
            const current = window.Echo?.connectionStatus?.();

            if (current === 'connected' && this.status !== 'live') {
                this.markLive();
            }

            if ((current === 'disconnected' || current === 'failed') && this.status === 'live') {
                this.usePolling();
            }
        },
        markLive() {
            this.usingSocket = true;
            this.status = 'live';
            this.$wire.setPolling(false);
        },
        showPolling() {
            this.status = 'polling';
        },
        usePolling() {
            const resume = this.usingSocket;
            this.usingSocket = false;
            this.status = 'polling';

            if (resume) {
                this.$wire.setPolling(true);
            }
        },
        paint() {
            const label = this.$el.querySelector('[data-pulse-label]');
            const badge = this.$el.querySelector('[data-pulse-status]');

            if (label) {
                label.textContent = this.statusLabel();
            }

            if (badge) {
                badge.dataset.state = this.status;
            }
        },
        statusLabel() {
            if (this.status === 'live') {
                return this.$el.dataset.liveLabel;
            }

            if (this.status === 'polling') {
                return this.$el.dataset.pollingLabel;
            }

            return this.$el.dataset.connectingLabel;
        },
        destroy() {
            if (this.watchTimer) {
                window.clearInterval(this.watchTimer);
            }

            if (typeof this.unsubscribe === 'function') {
                this.unsubscribe();
            }

            window.Echo?.leave(this.channel);
        },
    }));
    window.Alpine.data('announcementToasts', (channel) => ({
        channel,
        seen: {},
        init() {
            const boot = () => this.listen();

            if (window.Echo) {
                boot();

                return;
            }

            window.addEventListener('echo:ready', boot, { once: true });
        },
        listen() {
            window.Echo?.private(this.channel).listen('EventAnnouncementPosted', (payload) => {
                const id = payload?.announcement_id;

                if (id && this.seen[id]) {
                    return;
                }

                if (id) {
                    this.seen[id] = true;
                }

                window.esToast?.({
                    icon: 'info',
                    title: this.$el.dataset.toastTitle,
                    text: payload?.body || '',
                    timer: 5000,
                });
            });
        },
        destroy() {
            window.Echo?.leave(this.channel);
        },
    }));
};

document.addEventListener('alpine:init', registerAlpineData);
registerAlpineData();

window.addEventListener('quest-completed', burstConfetti);
const registerIntersect = () => {
    Livewire.directive('intersect', ({ el, directive, component, cleanup }) => {
        if (!directive.expression || typeof IntersectionObserver === 'undefined') {
            return;
        }

        let pending = false;
        const observer = new IntersectionObserver((entries) => {
            if (pending || !entries.some((entry) => entry.isIntersecting)) {
                return;
            }

            const method = component.$wire[directive.method];

            if (typeof method !== 'function') {
                return;
            }

            pending = true;
            Promise.resolve(method.call(component.$wire)).finally(() => {
                pending = false;
            });
        });

        observer.observe(el);
        cleanup(() => observer.disconnect());
    });
};

document.addEventListener('livewire:init', () => {
    Livewire.on('quest-completed', burstConfetti);
    registerIntersect();
});

if (window.Livewire) {
    registerIntersect();
}

const aosReadyEvent = 'eventsphere:aos';
let aosApi = null;
let aosLoading = null;

const refreshAos = () => {
    if (!document.querySelector('[data-aos]')) {
        return;
    }

    if (aosApi) {
        document.dispatchEvent(new Event(aosReadyEvent));
        aosApi.refreshHard();

        return;
    }

    if (!aosLoading) {
        aosLoading = Promise.all([import('aos'), import('aos/dist/aos.css')]).then(([mod]) => {
            const api = mod.default;

            api.init({
                once: true,
                duration: 700,
                easing: 'ease-out-cubic',
                offset: 40,
                startEvent: aosReadyEvent,
            });
            aosApi = api;
            document.dispatchEvent(new Event(aosReadyEvent));
            api.refreshHard();
        }).catch((error) => {
            aosLoading = null;
            throw error;
        });
    }
};

if (document.readyState === 'loading') {
    document.addEventListener('DOMContentLoaded', refreshAos);
} else {
    refreshAos();
}

document.addEventListener('livewire:init', () => {
    refreshAos();
    Livewire.hook('morphed', () => {
        window.requestAnimationFrame(() => {
            if (aosApi && document.querySelector('[data-aos]')) {
                aosApi.refreshHard();
            }
        });
    });
});

document.addEventListener('livewire:navigated', refreshAos);

const setNavigateChrome = (active) => {
    const bar = document.getElementById(AJAX_PROGRESS_ID);

    if (bar) {
        bar.classList.toggle(AJAX_PROGRESS_ACTIVE_CLASS, active);
    }

    const skeleton = document.getElementById(NAV_SKELETON_ID);

    if (!skeleton) {
        return;
    }

    skeleton.classList.toggle(NAV_SKELETON_ACTIVE_CLASS, active);
    skeleton.setAttribute('aria-hidden', active ? 'false' : 'true');
    skeleton.setAttribute('aria-busy', active ? 'true' : 'false');
};

document.addEventListener('livewire:navigate', () => {
    setNavigateChrome(true);
});

document.addEventListener('livewire:navigated', () => {
    setNavigateChrome(false);
});

bootLiquidGlass();
bootShellChrome();

document.addEventListener('livewire:navigate-error', () => {
    setNavigateChrome(false);
});
