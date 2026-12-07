export const LIVE_TICK_MS = 1000;

export const SECONDS_PER_MINUTE = 60;

export const SECONDS_PER_HOUR = 3600;

export const SECONDS_PER_DAY = 86400;

/**
 * @param {number} totalSeconds
 * @param {string} status
 * @param {string} upcomingStatus
 * @param {string} liveLabel
 * @param {string} endedLabel
 * @param {string} endedStatus
 * @returns {string}
 */
export const formatCountdown = (
    totalSeconds,
    status,
    upcomingStatus,
    liveLabel,
    endedLabel,
    endedStatus,
) => {
    if (status === endedStatus) {
        return endedLabel;
    }

    if (status !== upcomingStatus || totalSeconds <= 0) {
        return liveLabel;
    }

    const days = Math.floor(totalSeconds / SECONDS_PER_DAY);
    const hours = Math.floor((totalSeconds % SECONDS_PER_DAY) / SECONDS_PER_HOUR);
    const minutes = Math.floor((totalSeconds % SECONDS_PER_HOUR) / SECONDS_PER_MINUTE);
    const seconds = totalSeconds % SECONDS_PER_MINUTE;

    if (days > 0) {
        return `${days}d ${hours}h ${minutes}m ${seconds}s`;
    }

    return `${hours}h ${minutes}m ${seconds}s`;
};
