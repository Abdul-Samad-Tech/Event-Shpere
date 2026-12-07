import { VENUE_COLOR_EMPTY, VENUE_ZONE_SEATING, heatColor, occupiedColor } from './venue.constant.js';

const hex = (value) => `#${value.toString(16).padStart(6, '0')}`;

/**
 * @param {HTMLCanvasElement} canvas
 * @param {{ layout: () => import('./venue-layout.type.js').VenueLayoutView, highlightZone?: () => string|null, onHover: Function, onZone: Function }} api
 */
export const mountVenuePlan = (canvas, api) => {
    const hits = [];
    let hoverKey = '';

    const draw = () => {
        const ctx = canvas.getContext('2d');
        const layout = api.layout();

        if (!ctx || !layout) {
            return;
        }

        const width = canvas.clientWidth || 640;
        const height = canvas.clientHeight || 320;
        const ratio = Math.min(window.devicePixelRatio || 1, 2);
        canvas.width = Math.round(width * ratio);
        canvas.height = Math.round(height * ratio);
        ctx.setTransform(ratio, 0, 0, ratio, 0, 0);
        ctx.clearRect(0, 0, width, height);
        ctx.fillStyle = '#071a28';
        ctx.fillRect(0, 0, width, height);
        hits.length = 0;

        layout.zones.forEach((zone) => {
            const rect = {
                x: (zone.x / 100) * width,
                y: (zone.y / 100) * height,
                w: (zone.width / 100) * width,
                h: (zone.height / 100) * height,
            };
            const highlighted = api.highlightZone?.() === zone.id;
            ctx.fillStyle = hex(heatColor(zone.heat));
            ctx.globalAlpha = 0.85;
            ctx.fillRect(rect.x, rect.y, rect.w, rect.h);
            ctx.globalAlpha = 1;
            ctx.lineWidth = highlighted ? 3 : 1;
            ctx.strokeStyle = highlighted ? '#e85d4c' : 'rgba(204, 251, 241, 0.35)';
            ctx.strokeRect(rect.x, rect.y, rect.w, rect.h);
            ctx.lineWidth = 1;
            const rtl = document.documentElement.dir === 'rtl';
            ctx.fillStyle = '#f0fdfa';
            ctx.direction = rtl ? 'rtl' : 'ltr';
            ctx.textAlign = rtl ? 'right' : 'left';
            ctx.font = rtl
                ? '600 13px "Noto Naskh Arabic", "DM Sans", sans-serif'
                : '600 12px "DM Sans", sans-serif';
            ctx.fillText(zone.label, rtl ? rect.x + rect.w - 8 : rect.x + 8, rect.y + 18);
            hits.push({ ...rect, kind: 'zone', id: zone.id, label: zone.label, heat: zone.heat });
        });

        const seating = layout.zones.find((zone) => zone.id === VENUE_ZONE_SEATING);

        if (!seating) {
            return;
        }

        const area = {
            x: (seating.x / 100) * width,
            y: (seating.y / 100) * height,
            w: (seating.width / 100) * width,
            h: (seating.height / 100) * height,
        };
        const cols = Math.max(layout.cols, 1);
        const rows = Math.max(layout.rows, 1);
        const capacity = Math.max(layout.capacity, 1);
        let index = 0;

        for (let row = 0; row < rows; row += 1) {
            for (let col = 0; col < cols; col += 1) {
                if (index >= capacity) {
                    return;
                }

                const filled = index < layout.filledSeats;
                const labelBand = 20;
                const seat = {
                    x: area.x + ((col + 0.2) * area.w) / cols,
                    y: area.y + labelBand + ((row + 0.15) * (area.h - labelBand)) / rows,
                    w: Math.max(4, (area.w / cols) * 0.55),
                    h: Math.max(4, ((area.h - labelBand) / rows) * 0.45),
                };
                ctx.fillStyle = filled ? hex(occupiedColor(seating.heat)) : hex(VENUE_COLOR_EMPTY);
                ctx.fillRect(seat.x, seat.y, seat.w, seat.h);
                hits.push({
                    ...seat,
                    kind: 'seat',
                    row: row + 1,
                    col: col + 1,
                    filled,
                });
                index += 1;
            }
        }
    };

    const pick = (event) => {
        const rect = canvas.getBoundingClientRect();
        const x = event.clientX - rect.left;
        const y = event.clientY - rect.top;

        for (let index = hits.length - 1; index >= 0; index -= 1) {
            const hit = hits[index];

            if (x >= hit.x && x <= hit.x + hit.w && y >= hit.y && y <= hit.y + hit.h) {
                return hit;
            }
        }

        return null;
    };

    const onMove = (event) => {
        const hit = pick(event);
        const key = hit ? `${hit.kind}-${hit.id || ''}-${hit.row || ''}-${hit.col || ''}` : '';

        if (key !== hoverKey) {
            hoverKey = key;
            draw();
        }

        api.onHover(hit, event.clientX, event.clientY);
    };

    const onLeave = () => {
        hoverKey = '';
        api.onHover(null, 0, 0);
    };

    const onClick = (event) => {
        const hit = pick(event);

        if (hit?.kind === 'zone') {
            api.onZone(hit.id);
        }
    };

    const observer = new ResizeObserver(draw);
    observer.observe(canvas);
    canvas.addEventListener('pointermove', onMove);
    canvas.addEventListener('pointerleave', onLeave);
    canvas.addEventListener('click', onClick);
    draw();

    return {
        update() {
            draw();
        },
        destroy() {
            observer.disconnect();
            canvas.removeEventListener('pointermove', onMove);
            canvas.removeEventListener('pointerleave', onLeave);
            canvas.removeEventListener('click', onClick);
        },
    };
};
