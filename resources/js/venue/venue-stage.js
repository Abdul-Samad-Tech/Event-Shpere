import { VENUE_ZONE_SEATING, canRunVenueScene } from './venue.constant.js';
import { fetchVenueLayout } from './venue-layout-client.js';
import { mountVenuePlan } from './venue-plan-2d.js';

const seatingHeat = (filled, capacity) => {
    return Math.round((Math.max(0, filled) / Math.max(1, capacity)) * 100);
};

/**
 * @param {string} layoutUrl
 * @param {import('./venue-layout.type.js').VenueLayoutView} initialLayout
 * @param {number} pollMs
 * @param {string} errorLabel
 * @param {string} channel
 * @param {{ hallHint: string, flatHint: string, hall: string, flat: string, taken: string, open: string, heat: string }} copy
 * @param {string|null} highlightZone
 */
export const createVenueFloorPlan = (layoutUrl, initialLayout, pollMs, errorLabel, channel, copy, highlightZone = null) => ({
    layoutUrl,
    layout: initialLayout,
    filledSeats: initialLayout.filledSeats,
    capacity: initialLayout.capacity,
    errorLabel,
    channel,
    copy,
    highlightZone: highlightZone || null,
    mode: 'flat',
    canToggle: false,
    hallHint: copy.hallHint,
    flatHint: copy.flatHint,
    tooltip: '',
    tooltipX: 12,
    tooltipY: 12,
    tooltipOpen: false,
    layoutError: '',
    view: null,
    pollId: 0,
    watchId: 0,
    mountToken: 0,
    socket: null,
    init() {
        this.canToggle = canRunVenueScene();
        // Flat canvas first paint — hall/WebGL only after an explicit toggle.
        this.mode = 'flat';
        this.$nextTick(() => this.mount());
        this.bindSocket();
        this.refresh();
        this.onHide = () => this.destroyView();
        this.onShow = () => {
            if (!this.view) {
                this.mount();
            }
        };
        window.addEventListener('pagehide', this.onHide);
        window.addEventListener('pageshow', this.onShow);
    },
    destroy() {
        window.clearInterval(this.pollId);
        window.clearInterval(this.watchId);
        window.removeEventListener('pagehide', this.onHide);
        window.removeEventListener('pageshow', this.onShow);
        this.socket?.stopListening?.('SeatCountUpdated');
        this.destroyView();
    },
    destroyView() {
        this.view?.destroy();
        this.view = null;
    },
    api() {
        return {
            layout: () => this.layout,
            highlightZone: () => this.highlightZone,
            onHover: (hit, x, y) => this.showTip(hit, x, y),
            onZone: (id) => this.$wire.visitZone(id),
        };
    },
    async mount() {
        const token = this.mountToken + 1;
        this.mountToken = token;
        const canvas = this.mode === 'hall' ? this.$refs.hall : this.$refs.flat;

        if (!canvas) {
            return;
        }

        this.destroyView();
        this.tooltipOpen = false;

        if (this.mode === 'hall') {
            try {
                const { mountVenueScene } = await import('./floor-plan.js');

                if (token !== this.mountToken || !canvas.isConnected || this.mode !== 'hall') {
                    return;
                }

                this.view = mountVenueScene(canvas, this.api());

                return;
            } catch {
                if (token !== this.mountToken) {
                    return;
                }

                this.mode = 'flat';
            }
        }

        const flat = this.$refs.flat;

        if (token !== this.mountToken || !flat) {
            return;
        }

        this.view = mountVenuePlan(flat, this.api());
    },
    useHall() {
        if (!this.canToggle || this.mode === 'hall') {
            return;
        }

        this.mode = 'hall';
        this.$nextTick(() => this.mount());
    },
    useFlat() {
        if (this.mode === 'flat') {
            return;
        }

        this.mode = 'flat';
        this.$nextTick(() => this.mount());
    },
    applyOccupancy(registered) {
        const filled = Math.max(0, Math.min(this.layout.capacity, Number(registered) || 0));
        const heat = seatingHeat(filled, this.layout.capacity);
        this.layout = {
            ...this.layout,
            filledSeats: filled,
            zones: this.layout.zones.map((zone) => (
                zone.id === VENUE_ZONE_SEATING ? { ...zone, heat } : zone
            )),
        };
        this.filledSeats = filled;
        this.capacity = this.layout.capacity;
        this.view?.update(this.layout);
    },
    async refresh() {
        try {
            const layout = await fetchVenueLayout(this.layoutUrl);
            this.layout = layout;
            this.filledSeats = layout.filledSeats;
            this.capacity = layout.capacity;
            this.layoutError = '';
            this.view?.update(layout);
        } catch {
            this.layoutError = this.errorLabel;
        }
    },
    startPolling() {
        if (this.pollId !== 0) {
            return;
        }

        this.pollId = window.setInterval(() => this.refresh(), pollMs);
    },
    stopPolling() {
        window.clearInterval(this.pollId);
        this.pollId = 0;
    },
    listen() {
        const echo = window.Echo;

        if (!echo?.channel) {
            this.startPolling();

            return;
        }

        if (!this.socket) {
            this.socket = echo.channel(this.channel).listen('SeatCountUpdated', (payload) => {
                this.applyOccupancy(payload.registered_count);
                this.layoutError = '';
            });
        }

        this.stopPolling();
    },
    bindSocket() {
        if (window.Echo) {
            this.listen();
        } else {
            window.addEventListener('echo:ready', () => this.listen(), { once: true });
            window.addEventListener('echo:unavailable', () => this.startPolling(), { once: true });
            window.setTimeout(() => {
                if (!this.socket) {
                    this.startPolling();
                }
            }, 4000);
        }

        this.watchId = window.setInterval(() => {
            const current = window.Echo?.connectionStatus?.();

            if (current === 'connected') {
                this.listen();
            }

            if (current === 'disconnected' || current === 'failed') {
                this.startPolling();
            }
        }, 2000);
    },
    showTip(hit, clientX, clientY) {
        const stage = this.$refs.stage;

        if (!hit || !stage) {
            this.tooltipOpen = false;

            return;
        }

        const rect = stage.getBoundingClientRect();
        this.tooltip = hit.kind === 'seat'
            ? `Row ${hit.row} · Seat ${hit.col} · ${hit.filled ? this.copy.taken : this.copy.open}`
            : `${hit.label} · ${this.copy.heat} ${hit.heat}%`;
        this.tooltipX = Math.min(Math.max(8, clientX - rect.left + 14), Math.max(8, rect.width - 160));
        this.tooltipY = Math.min(Math.max(8, clientY - rect.top + 14), Math.max(8, rect.height - 36));
        this.tooltipOpen = true;
    },
    tipStyle() {
        return `left:${this.tooltipX}px;top:${this.tooltipY}px;text-align:start`;
    },
});
