const defaultOperationId = () => crypto.randomUUID();

export class SyncOutbox {
    constructor(store, operationIdFactory = defaultOperationId) {
        this.store = store;
        this.operationIdFactory = operationIdFactory;
    }

    async enqueue({ entityType, clientUuid, operation, payload, operationId, clientUpdatedAt }) {
        if (!entityType || !clientUuid || !operation) {
            throw new Error('Outbox entries require entityType, clientUuid and operation.');
        }

        return this.store.putOutbox({
            operationId: operationId || this.operationIdFactory(),
            entityType,
            clientUuid,
            operation,
            payload,
            clientUpdatedAt: clientUpdatedAt || new Date().toISOString(),
        });
    }

    pending(limit = 50) {
        return this.store.listOutbox(limit);
    }

    pendingCount() {
        return this.store.countOutbox();
    }

    acknowledge(operationId) {
        return this.store.acknowledgeOutbox(operationId);
    }
}
