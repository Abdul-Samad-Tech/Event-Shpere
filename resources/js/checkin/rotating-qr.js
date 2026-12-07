const TOKEN_LENGTH = 16;
const PREFIX = 'ES1';

const toHex = (buffer) => {
    return [...new Uint8Array(buffer)]
        .map((byte) => byte.toString(16).padStart(2, '0'))
        .join('');
};

export const hmacHex = async (key, message) => {
    const encoder = new TextEncoder();
    const cryptoKey = await crypto.subtle.importKey(
        'raw',
        encoder.encode(key),
        { name: 'HMAC', hash: 'SHA-256' },
        false,
        ['sign']
    );
    const signature = await crypto.subtle.sign('HMAC', cryptoKey, encoder.encode(message));

    return toHex(signature);
};

export const currentWindow = (rotationSeconds) => {
    return Math.floor(Date.now() / 1000 / rotationSeconds);
};

export const parsePayload = (raw) => {
    const parts = String(raw).trim().split('.');

    if (parts.length !== 4 || parts[0] !== PREFIX) {
        return null;
    }

    const attendanceId = Number(parts[1]);
    const windowValue = Number(parts[2]);
    const token = parts[3].toLowerCase();

    if (!Number.isInteger(attendanceId) || !Number.isInteger(windowValue) || token.length !== TOKEN_LENGTH) {
        return null;
    }

    return { attendanceId, window: windowValue, token, raw: String(raw).trim() };
};

export const tokenFor = async (secret, attendanceId, windowValue) => {
    const digest = await hmacHex(secret, `${attendanceId}|${windowValue}`);

    return digest.slice(0, TOKEN_LENGTH);
};

export const verifyLocal = async (raw, rosterItems, rotationSeconds, skew) => {
    const parsed = parsePayload(raw);

    if (parsed === null) {
        return { ok: false, reason: 'invalid' };
    }

    const nowWindow = currentWindow(rotationSeconds);
    const delta = nowWindow - parsed.window;

    if (delta < 0 || delta > skew) {
        return { ok: false, reason: 'expired' };
    }

    const match = rosterItems.find((item) => item.attendanceId === parsed.attendanceId);

    if (!match) {
        return { ok: false, reason: 'unknown' };
    }

    const expected = await tokenFor(match.secret, parsed.attendanceId, parsed.window);

    if (expected !== parsed.token) {
        return { ok: false, reason: 'invalid' };
    }

    return {
        ok: true,
        reason: match.checkedIn ? 'duplicate' : 'fresh',
        item: match,
        payload: parsed.raw,
    };
};
