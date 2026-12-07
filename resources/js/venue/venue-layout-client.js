/**
 * @param {object|null} value
 * @returns {boolean}
 */
export const isVenueLayoutView = (value) => {
    if (value === null || typeof value !== 'object') {
        return false;
    }

    if (!('rows' in value) || !('cols' in value) || !('filledSeats' in value) || !('capacity' in value) || !('zones' in value)) {
        return false;
    }

    return typeof value.rows === 'number'
        && typeof value.cols === 'number'
        && typeof value.filledSeats === 'number'
        && typeof value.capacity === 'number'
        && Array.isArray(value.zones);
};

/**
 * @param {string} url
 * @returns {Promise<{rows: number, cols: number, filledSeats: number, capacity: number, zones: object[]}>}
 */
export const fetchVenueLayout = async (url) => {
    const response = await window.axios.get(url, {
        headers: {
            Accept: 'application/json',
            'X-Requested-With': 'XMLHttpRequest',
        },
    });

    if (!isVenueLayoutView(response.data)) {
        throw new Error('Invalid venue layout payload.');
    }

    return response.data;
};
