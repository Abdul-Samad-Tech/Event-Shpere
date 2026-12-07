const DB_NAME = 'eventsphere-checkin';
const DB_VERSION = 1;
const STORE_ROSTER = 'roster';
const STORE_QUEUE = 'queue';

const openDb = () => {
    return new Promise((resolve, reject) => {
        const request = indexedDB.open(DB_NAME, DB_VERSION);

        request.onupgradeneeded = () => {
            const db = request.result;

            if (!db.objectStoreNames.contains(STORE_ROSTER)) {
                db.createObjectStore(STORE_ROSTER, { keyPath: 'eventId' });
            }

            if (!db.objectStoreNames.contains(STORE_QUEUE)) {
                db.createObjectStore(STORE_QUEUE, { keyPath: 'id', autoIncrement: true });
            }
        };

        request.onsuccess = () => resolve(request.result);
        request.onerror = () => reject(request.error);
    });
};

export const saveRoster = async (eventId, payload) => {
    const db = await openDb();

    return new Promise((resolve, reject) => {
        const tx = db.transaction(STORE_ROSTER, 'readwrite');
        tx.objectStore(STORE_ROSTER).put({ eventId, ...payload });
        tx.oncomplete = () => resolve(true);
        tx.onerror = () => reject(tx.error);
    });
};

export const loadRoster = async (eventId) => {
    const db = await openDb();

    return new Promise((resolve, reject) => {
        const tx = db.transaction(STORE_ROSTER, 'readonly');
        const request = tx.objectStore(STORE_ROSTER).get(eventId);
        request.onsuccess = () => resolve(request.result ?? null);
        request.onerror = () => reject(request.error);
    });
};

export const enqueueCheckIn = async (item) => {
    const db = await openDb();

    return new Promise((resolve, reject) => {
        const tx = db.transaction(STORE_QUEUE, 'readwrite');
        tx.objectStore(STORE_QUEUE).add(item);
        tx.oncomplete = () => resolve(true);
        tx.onerror = () => reject(tx.error);
    });
};

export const pendingCheckIns = async () => {
    const db = await openDb();

    return new Promise((resolve, reject) => {
        const tx = db.transaction(STORE_QUEUE, 'readonly');
        const request = tx.objectStore(STORE_QUEUE).getAll();
        request.onsuccess = () => resolve(request.result ?? []);
        request.onerror = () => reject(request.error);
    });
};

export const clearCheckIns = async (ids) => {
    const db = await openDb();

    return new Promise((resolve, reject) => {
        const tx = db.transaction(STORE_QUEUE, 'readwrite');
        const store = tx.objectStore(STORE_QUEUE);
        ids.forEach((id) => store.delete(id));
        tx.oncomplete = () => resolve(true);
        tx.onerror = () => reject(tx.error);
    });
};
