import sqlite3InitModule from '@sqlite.org/sqlite-wasm';

let database;

const now = () => new Date().toISOString();

const queryOne = (sql, bind = []) => database.selectObject(sql, bind);
const queryMany = (sql, bind = []) => database.selectObjects(sql, bind);
const execute = (sql, bind = []) => database.exec(sql, { bind });

const workspaceId = () => {
    const existing = queryOne('SELECT value FROM local_meta WHERE key = ?', ['workspace_id']);
    if (existing) return existing.value;

    const generated = crypto.randomUUID();
    execute('INSERT INTO local_meta (key, value) VALUES (?, ?)', ['workspace_id', generated]);
    return generated;
};

const deviceId = () => {
    const existing = queryOne('SELECT value FROM local_meta WHERE key = ?', ['device_id']);
    if (existing) return existing.value;

    const generated = crypto.randomUUID();
    execute('INSERT INTO local_meta (key, value) VALUES (?, ?)', ['device_id', generated]);
    return generated;
};

const getMeta = (key) => queryOne('SELECT value FROM local_meta WHERE key = ?', [key])?.value || null;

const setMeta = (key, value) => {
    execute('INSERT OR REPLACE INTO local_meta (key, value) VALUES (?, ?)', [key, value]);
    return value;
};

const initializeSchema = () => {
    database.exec(`
        CREATE TABLE IF NOT EXISTS local_meta (
            key TEXT PRIMARY KEY NOT NULL,
            value TEXT NOT NULL
        );
        CREATE TABLE IF NOT EXISTS local_records (
            entity_type TEXT NOT NULL,
            client_uuid TEXT NOT NULL,
            workspace_id TEXT NOT NULL,
            client_updated_at TEXT NOT NULL,
            deleted_at TEXT,
            payload_json TEXT NOT NULL,
            PRIMARY KEY (entity_type, client_uuid)
        );
        CREATE TABLE IF NOT EXISTS outbox (
            operation_id TEXT PRIMARY KEY NOT NULL,
            entity_type TEXT NOT NULL,
            client_uuid TEXT NOT NULL,
            operation TEXT NOT NULL,
            client_updated_at TEXT NOT NULL,
            payload_json TEXT NOT NULL,
            attempts INTEGER NOT NULL DEFAULT 0,
            next_attempt_at TEXT,
            created_at TEXT NOT NULL
        );
        CREATE INDEX IF NOT EXISTS outbox_ready_index ON outbox (next_attempt_at, created_at);
    `);
};

const openDatabase = async () => {
    const sqlite3 = await sqlite3InitModule();
    if (!('opfs' in sqlite3)) {
        throw new Error('Persistent SQLite OPFS is not available in this browser.');
    }

    database = new sqlite3.oo1.OpfsDb('/plantcare-local.sqlite3');
    initializeSchema();

    setMeta('storage_mode', 'plain');
    return { persistent: true, encrypted: false };
};

const putRecord = async ({ entityType, clientUuid, workspaceId, clientUpdatedAt, deletedAt, payload }) => {
    const existing = queryOne(
        'SELECT client_updated_at FROM local_records WHERE entity_type = ? AND client_uuid = ?',
        [entityType, clientUuid],
    );
    if (existing && existing.client_updated_at > clientUpdatedAt) return { accepted: false, reason: 'stale' };

    execute(`
        INSERT INTO local_records (entity_type, client_uuid, workspace_id, client_updated_at, deleted_at, payload_json)
        VALUES (?, ?, ?, ?, ?, ?)
        ON CONFLICT (entity_type, client_uuid) DO UPDATE SET
            workspace_id = excluded.workspace_id,
            client_updated_at = excluded.client_updated_at,
            deleted_at = excluded.deleted_at,
            payload_json = excluded.payload_json
    `, [entityType, clientUuid, workspaceId, clientUpdatedAt, deletedAt || null, JSON.stringify(payload)]);

    return { accepted: true };
};

const getRecord = async ({ entityType, clientUuid }) => {
    const record = queryOne(
        'SELECT entity_type, client_uuid, workspace_id, client_updated_at, deleted_at, payload_json FROM local_records WHERE entity_type = ? AND client_uuid = ?',
        [entityType, clientUuid],
    );
    if (!record) return null;

    return { ...record, payload: JSON.parse(record.payload_json) };
};

const listRecords = async ({ entityType }) => {
    const rows = queryMany(
        'SELECT entity_type, client_uuid, workspace_id, client_updated_at, deleted_at, payload_json FROM local_records WHERE entity_type = ? AND deleted_at IS NULL ORDER BY client_updated_at DESC',
        [entityType],
    );

    return rows.map((record) => ({ ...record, payload: JSON.parse(record.payload_json) }));
};

const putOutbox = async (item) => {
    const existing = queryOne('SELECT * FROM outbox WHERE operation_id = ?', [item.operationId]);
    if (existing) return { ...existing, payload: JSON.parse(existing.payload_json) };

    execute(`
        INSERT INTO outbox (operation_id, entity_type, client_uuid, operation, client_updated_at, payload_json, created_at)
        VALUES (?, ?, ?, ?, ?, ?, ?)
    `, [
        item.operationId,
        item.entityType,
        item.clientUuid,
        item.operation,
        item.clientUpdatedAt,
        JSON.stringify(item.payload),
        now(),
    ]);

    return item;
};

const saveMutation = async ({ record, outbox }) => {
    const existing = queryOne(
        'SELECT client_updated_at FROM local_records WHERE entity_type = ? AND client_uuid = ?',
        [record.entityType, record.clientUuid],
    );
    if (existing && existing.client_updated_at > record.clientUpdatedAt) return { accepted: false, reason: 'stale' };

    const recordJson = JSON.stringify(record.payload);
    const outboxJson = JSON.stringify(outbox.payload);
    database.exec('BEGIN');
    try {
        execute(`
            INSERT INTO local_records (entity_type, client_uuid, workspace_id, client_updated_at, deleted_at, payload_json)
            VALUES (?, ?, ?, ?, ?, ?)
            ON CONFLICT (entity_type, client_uuid) DO UPDATE SET
                workspace_id = excluded.workspace_id,
                client_updated_at = excluded.client_updated_at,
                deleted_at = excluded.deleted_at,
            payload_json = excluded.payload_json
        `, [record.entityType, record.clientUuid, record.workspaceId, record.clientUpdatedAt, record.deletedAt || null, recordJson]);
        execute(`
            INSERT OR IGNORE INTO outbox (operation_id, entity_type, client_uuid, operation, client_updated_at, payload_json, created_at)
            VALUES (?, ?, ?, ?, ?, ?, ?)
        `, [outbox.operationId, outbox.entityType, outbox.clientUuid, outbox.operation, outbox.clientUpdatedAt || record.clientUpdatedAt, outboxJson, now()]);
        database.exec('COMMIT');
    } catch (error) {
        database.exec('ROLLBACK');
        throw error;
    }

    return { accepted: true };
};

const listOutbox = async ({ limit = 50 } = {}) => {
    const rows = queryMany(
        'SELECT * FROM outbox WHERE next_attempt_at IS NULL OR next_attempt_at <= ? ORDER BY created_at LIMIT ?',
        [now(), limit],
    );
    return Promise.all(rows.map(async (row) => ({
        operationId: row.operation_id,
        entityType: row.entity_type,
        clientUuid: row.client_uuid,
        operation: row.operation,
        clientUpdatedAt: row.client_updated_at,
        attempts: row.attempts,
        payload: JSON.parse(row.payload_json),
    })));
};

const acknowledgeOutbox = async (operationId) => {
    execute('DELETE FROM outbox WHERE operation_id = ?', [operationId]);
};

const countOutbox = async () => queryOne('SELECT COUNT(*) AS count FROM outbox')?.count || 0;

const rescheduleOutbox = async ({ operationId, nextAttemptAt }) => {
    execute(
        'UPDATE outbox SET attempts = attempts + 1, next_attempt_at = ? WHERE operation_id = ?',
        [nextAttemptAt, operationId],
    );
    return { operationId, nextAttemptAt };
};

const handlers = { openDatabase, workspaceId, deviceId, getMeta, setMeta, putRecord, getRecord, listRecords, putOutbox, saveMutation, listOutbox, countOutbox, rescheduleOutbox, acknowledgeOutbox };

self.onmessage = async ({ data }) => {
    const { requestId, action, payload } = data;
    try {
        const result = await handlers[action](payload || {});
        self.postMessage({ requestId, result });
    } catch (error) {
        self.postMessage({ requestId, error: error instanceof Error ? error.message : String(error) });
    }
};
