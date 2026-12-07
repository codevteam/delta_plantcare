export class LocalStore {
    constructor(worker) {
        this.worker = worker;
        this.requests = new Map();
        this.requestId = 0;
        this.worker.addEventListener('message', ({ data }) => this.resolveRequest(data));
    }

    static async open() {
        let store;
        try {
            const worker = new Worker(new URL('./local-db.worker.js', import.meta.url), { type: 'module' });
            store = new LocalStore(worker);
            await store.call('openDatabase', {});
            return store;
        } catch (error) {
            store?.close();
            if (typeof window === 'undefined') throw error;
            return BrowserLocalStore.open();
        }
    }

    call(action, payload) {
        const requestId = String(++this.requestId);
        return new Promise((resolve, reject) => {
            this.requests.set(requestId, { resolve, reject });
            this.worker.postMessage({ requestId, action, payload });
        });
    }

    resolveRequest({ requestId, result, error }) {
        const request = this.requests.get(requestId);
        if (!request) return;
        this.requests.delete(requestId);
        error ? request.reject(new Error(error)) : request.resolve(result);
    }

    putRecord(record) {
        return this.call('putRecord', record);
    }

    workspaceId() {
        return this.call('workspaceId');
    }

    deviceId() {
        return this.call('deviceId');
    }

    getMeta(key) {
        return this.call('getMeta', key);
    }

    setMeta(key, value) {
        return this.call('setMeta', key, value);
    }

    getRecord(entityType, clientUuid) {
        return this.call('getRecord', { entityType, clientUuid });
    }

    listRecords(entityType) {
        return this.call('listRecords', { entityType });
    }

    putOutbox(item) {
        return this.call('putOutbox', item);
    }

    saveMutation(mutation) {
        return this.call('saveMutation', mutation);
    }

    listOutbox(limit) {
        return this.call('listOutbox', { limit });
    }

    countOutbox() {
        return this.call('countOutbox');
    }

    rescheduleOutbox(operationId, nextAttemptAt) {
        return this.call('rescheduleOutbox', { operationId, nextAttemptAt });
    }

    acknowledgeOutbox(operationId) {
        return this.call('acknowledgeOutbox', { operationId });
    }

    close() {
        this.worker.terminate();
    }
}

// OPFS is preferred, but some embedded browsers disable it. Keep the same
// contract so local-first behavior still works without an account.
class BrowserLocalStore {
    constructor() {
        this.key = 'plantcare.local.v1';
        this.state = JSON.parse(window.localStorage.getItem(this.key) || '{"meta":{},"records":{},"outbox":{}}');
    }

    static async open() {
        if (typeof window === 'undefined' || !window.localStorage) throw new Error('Local storage is unavailable.');
        return new BrowserLocalStore();
    }

    persist() { window.localStorage.setItem(this.key, JSON.stringify(this.state)); }
    recordKey(entityType, clientUuid) { return `${entityType}:${clientUuid}`; }
    workspaceId() { return this.getOrCreateMeta('workspace_id'); }
    deviceId() { return this.getOrCreateMeta('device_id'); }
    getOrCreateMeta(key) { const value = this.state.meta[key] || crypto.randomUUID(); this.state.meta[key] = value; this.persist(); return Promise.resolve(value); }
    getMeta(key) { return Promise.resolve(this.state.meta[key] || null); }
    setMeta(key, value) { this.state.meta[key] = value; this.persist(); return Promise.resolve(value); }
    getRecord(entityType, clientUuid) { return Promise.resolve(this.state.records[this.recordKey(entityType, clientUuid)] || null); }
    listRecords(entityType) { return Promise.resolve(Object.values(this.state.records).filter((record) => record.entityType === entityType && !record.deletedAt)); }
    putRecord(record) { this.state.records[this.recordKey(record.entityType, record.clientUuid)] = record; this.persist(); return Promise.resolve({ accepted: true }); }
    putOutbox(item) { this.state.outbox[item.operationId] ||= item; this.persist(); return Promise.resolve(this.state.outbox[item.operationId]); }
    saveMutation({ record, outbox }) { this.state.records[this.recordKey(record.entityType, record.clientUuid)] = record; this.state.outbox[outbox.operationId] ||= outbox; this.persist(); return Promise.resolve({ accepted: true }); }
    listOutbox(limit = 50) { return Promise.resolve(Object.values(this.state.outbox).filter((item) => !item.nextAttemptAt || item.nextAttemptAt <= new Date().toISOString()).slice(0, limit)); }
    countOutbox() { return Promise.resolve(Object.keys(this.state.outbox).length); }
    rescheduleOutbox(operationId, nextAttemptAt) { if (this.state.outbox[operationId]) this.state.outbox[operationId].nextAttemptAt = nextAttemptAt; this.persist(); return Promise.resolve({ operationId, nextAttemptAt }); }
    acknowledgeOutbox(operationId) { delete this.state.outbox[operationId]; this.persist(); return Promise.resolve(); }
    close() {}
}
