export const VENUE_ZONE_STAGE = 'stage';

export const VENUE_ZONE_SEATING = 'seating';

export const VENUE_ZONE_FOYER = 'foyer';

export const VENUE_COLOR_EMPTY = 0x0f766e;

export const VENUE_COLOR_FLOOR = 0x071a28;

export const heatColor = (heat) => {
    const mix = Math.max(0, Math.min(100, heat)) / 100;
    const channel = (from, to) => Math.round(from + (to - from) * mix);

    return (channel(0x14, 0xe8) << 16) | (channel(0xb8, 0x5d) << 8) | channel(0xa6, 0x4c);
};

export const occupiedColor = (heat) => heatColor(45 + (Math.max(0, Math.min(100, heat)) * 0.55));

export const canRunVenueScene = () => {
    if (window.matchMedia('(prefers-reduced-motion: reduce)').matches) {
        return false;
    }

    const memory = navigator.deviceMemory;
    const cores = navigator.hardwareConcurrency;
    const saveData = navigator.connection && navigator.connection.saveData;

    if (saveData) {
        return false;
    }

    if (typeof memory === 'number' && memory < 4) {
        return false;
    }

    if (typeof cores === 'number' && cores < 4) {
        return false;
    }

    return true;
};
