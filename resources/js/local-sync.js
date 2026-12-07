import { SyncOutbox } from './sync-outbox.js';

export const syncConsentDecision = ({ granted, deferred }) => {
    if (granted) return 'sync';
    return deferred ? 'defer' : 'prompt';
};

const fieldValue = (form, name) => form.querySelector(`[name="${name}"]`)?.value?.trim() || '';
const localToday = (timezone = 'Asia/Tehran') => {
    const parts = new Intl.DateTimeFormat('en-CA', { timeZone: timezone, year: 'numeric', month: '2-digit', day: '2-digit' }).formatToParts(new Date());
    const values = Object.fromEntries(parts.filter((part) => part.type !== 'literal').map((part) => [part.type, part.value]));
    return `${values.year}-${values.month}-${values.day}`;
};

export const bootstrapSnapshotRecords = (snapshot, workspaceId) => {
    const records = [];
    const add = (entityType, items, clientUuid = (item) => item.client_uuid, updatedAt = (item) => item.updated_at) => {
        for (const item of items || []) {
            const uuid = clientUuid(item) || String(item.id);
            if (!uuid) continue;
            records.push({
                entityType,
                clientUuid: uuid,
                workspaceId,
                clientUpdatedAt: updatedAt(item),
                deletedAt: item.deleted_at || null,
                payload: item,
            });
        }
    };

    if (snapshot.settings) add('user_setting', [snapshot.settings]);
    add('plant', snapshot.plants);
    add('fertilizer', snapshot.fertilizers);
    add('plant_fertilizer', snapshot.plant_fertilizers);
    add('care_rule', snapshot.care_rules);
    add('care_task', snapshot.tasks, (item) => item.client_uuid || String(item.id));

    return records;
};

export const settingsMutationFromForm = (form, updatedAt = new Date().toISOString()) => {
    const warmMonths = [...form.querySelectorAll('[name="warm_months[]"]:checked')].map((input) => Number(input.value));
    const coldMonths = Array.from({ length: 12 }, (_, index) => index + 1).filter((month) => !warmMonths.includes(month));
    const scheduleHorizonDays = Number(fieldValue(form, 'schedule_horizon_days'));
    const warningInput = form.querySelector('[name="care_plan_warning_enabled"]:checked') || form.querySelector('[name="care_plan_warning_enabled"]');

    if (!Number.isInteger(scheduleHorizonDays) || scheduleHorizonDays < 1 || scheduleHorizonDays > 1095) {
        throw new Error('Schedule horizon must be between 1 and 1095 days.');
    }

    return {
        client_uuid: form.dataset?.clientUuid,
        locale: fieldValue(form, 'locale'),
        calendar_type: fieldValue(form, 'calendar_type'),
        week_start: fieldValue(form, 'week_start'),
        warm_months: warmMonths,
        cold_months: coldMonths,
        season_mode: fieldValue(form, 'season_mode'),
        timezone: fieldValue(form, 'timezone'),
        schedule_horizon_days: scheduleHorizonDays,
        care_plan_warning_enabled: warningInput ? (warningInput.type === 'checkbox' ? Boolean(warningInput.checked) : Boolean(Number(warningInput.value || 0))) : true,
        updated_at: updatedAt,
    };
};

export const plantMutationFromForm = (form, updatedAt = new Date().toISOString()) => {
    if (form.querySelector('[name="image"]')?.files?.length) {
        if (!form.dataset?.imageDataUrl) throw new Error('Plant image is not ready.');
    }

    const name = fieldValue(form, 'name');
    const scientificName = fieldValue(form, 'scientific_name') || null;
    const notes = fieldValue(form, 'notes') || null;
    const activeInput = form.querySelector('[name="is_active"]');

    if (!name || name.length > 120) throw new Error('Plant name is required and must be at most 120 characters.');
    if (scientificName && scientificName.length > 160) throw new Error('Scientific name is too long.');
    if (notes && notes.length > 5000) throw new Error('Plant notes are too long.');

    const mutation = {
        id: form.dataset?.serverId ? Number(form.dataset.serverId) : null,
        client_uuid: form.dataset?.clientUuid,
        name,
        scientific_name: scientificName,
        notes,
        is_active: activeInput ? Boolean(activeInput.checked) : true,
        updated_at: updatedAt,
    };
    if (form.dataset?.imageDataUrl) mutation.image_data_url = form.dataset.imageDataUrl;
    if (form.dataset?.imagePath) mutation.image_path = form.dataset.imagePath;
    return mutation;
};

export const fertilizerMutationFromForm = (form, updatedAt = new Date().toISOString()) => {
    const category = fieldValue(form, 'category') || 'fertilizer';
    const name = fieldValue(form, 'name');
    const itemType = fieldValue(form, 'item_type') || null;
    const composition = fieldValue(form, 'composition') || null;
    const ph = fieldValue(form, 'ph') || null;
    const drainage = fieldValue(form, 'drainage') || null;
    const applicationNotes = fieldValue(form, 'application_notes') || null;
    const safetyNotes = fieldValue(form, 'safety_notes') || null;
    const notes = fieldValue(form, 'notes') || null;
    const isDepletedInput = form.querySelector('[name="is_depleted"]');

    if (!name || name.length > 120) throw new Error('Fertilizer name is required and must be at most 120 characters.');
    if (composition && composition.length > 500) throw new Error('Fertilizer composition is too long.');
    if (applicationNotes && applicationNotes.length > 5000) throw new Error('Application notes are too long.');
    if (safetyNotes && safetyNotes.length > 5000) throw new Error('Safety notes are too long.');

    return {
        id: form.dataset?.serverId ? Number(form.dataset.serverId) : null,
        client_uuid: form.dataset?.clientUuid,
        category,
        name,
        item_type: itemType,
        composition,
        ph,
        drainage,
        application_notes: applicationNotes,
        safety_notes: safetyNotes,
        notes,
        is_depleted: ['1', 'true', 'on'].includes(String(isDepletedInput?.value || '').toLowerCase()),
        updated_at: updatedAt,
    };
};

export const plantFertilizerMutationsFromForm = (form, plantMutation, updatedAt = new Date().toISOString()) => [...form.querySelectorAll('[name="fertilizer_ids[]"]')].map((input) => {
    const relationUuid = input.dataset.relationUuid || crypto.randomUUID();
    input.dataset.relationUuid = relationUuid;
    const fertilizerId = /^\d+$/.test(input.value) ? Number(input.value) : null;
    const fertilizerClientUuid = input.dataset.fertilizerClientUuid || null;
    const notes = input.closest('label')?.querySelector('input[name^="fertilizer_notes"]')?.value?.trim() || null;

    return {
        operation: input.checked ? 'upsert' : 'delete',
        plant_id: plantMutation.id,
        plant_client_uuid: plantMutation.client_uuid,
        fertilizer_id: fertilizerId,
        fertilizer_client_uuid: fertilizerClientUuid,
        client_uuid: relationUuid,
        usage_notes: notes,
        updated_at: updatedAt,
    };
});

export const careRuleMutationFromForm = (form, updatedAt = new Date().toISOString()) => {
    const operation = form.querySelector('[name="_method"]')?.value === 'DELETE' ? 'delete' : 'upsert';
    const plantId = form.dataset?.plantId || form.action?.match(/plants\/(\d+)\/care-rules/)?.[1];
    const ruleId = form.dataset?.serverId || form.action?.match(/care-rules\/(\d+)$/)?.[1];

    if (operation === 'delete') {
        return {
            id: ruleId ? Number(ruleId) : null,
            client_uuid: form.dataset?.clientUuid,
            plant_id: plantId ? Number(plantId) : null,
            plant_client_uuid: form.dataset?.plantClientUuid,
            operation,
            updated_at: updatedAt,
        };
    }

    const intervalDaysWarm = Number(fieldValue(form, 'interval_days_warm'));
    const intervalDaysCold = Number(fieldValue(form, 'interval_days_cold'));
    const startDateInput = form.querySelector('[data-name="start_date"], [data-start-name="start_date"]') || form.querySelector('[name="start_date"]');
    const endDateInput = form.querySelector('[data-name="end_date"], [data-end-name="end_date"]') || form.querySelector('[name="end_date"]');
    const startDate = startDateInput?.dataset?.startCanonicalValue || startDateInput?.dataset?.canonicalValue || startDateInput?.querySelector?.('[name="start_date"]')?.value || startDateInput?.value?.trim() || null;
    const endDate = endDateInput?.dataset?.endCanonicalValue || endDateInput?.dataset?.canonicalValue || endDateInput?.querySelector?.('[name="end_date"]')?.value || endDateInput?.value?.trim() || null;
    const taskType = fieldValue(form, 'task_type');
    const fertilizerSelect = form.querySelector('[name="fertilizer_id"]');
    const fertilizerValue = ['fertilizing', 'repotting'].includes(taskType) ? fieldValue(form, 'fertilizer_id') : '';
    const fertilizerId = /^\d+$/.test(String(fertilizerValue)) ? fertilizerValue : '';

    if (!Number.isInteger(intervalDaysWarm) || intervalDaysWarm < 1 || intervalDaysWarm > 365) throw new Error('Warm-season interval must be between 1 and 365 days.');
    if (!Number.isInteger(intervalDaysCold) || intervalDaysCold < 1 || intervalDaysCold > 365) throw new Error('Cold-season interval must be between 1 and 365 days.');
    if (startDate && endDate && endDate < startDate) throw new Error('Rule end date must not precede its start date.');

    return {
        id: ruleId ? Number(ruleId) : null,
        client_uuid: form.dataset?.clientUuid,
        operation,
        plant_id: plantId ? Number(plantId) : null,
        plant_client_uuid: form.dataset?.plantClientUuid,
        task_type: taskType,
        interval_days_warm: intervalDaysWarm,
        interval_days_cold: intervalDaysCold,
        fertilizer_id: fertilizerId ? Number(fertilizerId) : null,
        fertilizer_client_uuid: ['fertilizing', 'repotting'].includes(taskType) ? fertilizerSelect?.selectedOptions?.[0]?.dataset.clientUuid || null : null,
        start_date: startDate,
        end_date: endDate,
        instruction: fieldValue(form, 'instruction') || null,
        is_active: form.querySelector('[name="is_active"]')?.checked ?? true,
        updated_at: updatedAt,
    };
};

export const taskMutationFromForm = (form, updatedAt = new Date().toISOString()) => {
    const mutation = {
        id: Number(form.dataset.serverId),
        client_uuid: form.dataset.clientUuid,
        updated_at: updatedAt,
    };

    if (form.dataset.operation === 'restore') {
        mutation.operation = 'restore';
        mutation.status = 'pending';
        mutation.completed_at = null;
    } else if (form.dataset.operation === 'postpone') {
        const dueDate = form.querySelector('[name="postpone_date"]')?.value?.trim();
        const reason = form.querySelector('[name="postpone_reason"]')?.value?.trim() || null;

        if (!/^\d{4}-\d{1,2}-\d{1,2}$/.test(dueDate || '')) {
            throw new Error('A valid postponement date is required.');
        }

        if (reason && reason.length > 1000) {
            throw new Error('The postponement reason is too long.');
        }

        mutation.status = 'postponed';
        mutation.due_date = dueDate;
        mutation.notes = reason;
        mutation.completed_at = null;
    } else if (form.dataset.operation === 'reject') {
        const reason = form.querySelector('[name="reject_reason"]')?.value?.trim() || null;
        if (reason && reason.length > 1000) {
            throw new Error('The rejection reason is too long.');
        }
        mutation.status = 'rejected';
        mutation.notes = reason;
        mutation.completed_at = null;
    } else {
        mutation.status = 'completed';
        mutation.completed_at = updatedAt;
    }

    if (!mutation.id || !mutation.client_uuid) {
        throw new Error('Task sync metadata is missing.');
    }

    return mutation;
};

export class LocalSyncCoordinator {
    constructor({ store, fetchImpl = globalThis.fetch.bind(globalThis), now = () => new Date().toISOString() }) {
        this.store = store;
        this.fetchImpl = fetchImpl;
        this.now = now;
        this.outbox = new SyncOutbox(store);
        this.deviceIdPromise = null;
        this.syncPromise = null;
    }

    deviceId() {
        this.deviceIdPromise ||= this.store.deviceId();
        return this.deviceIdPromise;
    }

    async bootstrap() {
        const response = await this.fetchImpl('/api/v1/sync/bootstrap', { headers: { Accept: 'application/json' } });
        if (!response.ok) throw new Error('bootstrap failed');
        const snapshot = await response.json();
        const records = bootstrapSnapshotRecords(snapshot, await this.store.workspaceId());
        for (const record of records) await this.store.putRecord(record);
        if (snapshot.server_time && this.store.setMeta) await this.store.setMeta('last_pull_at', snapshot.server_time);
        return { count: records.length, serverTime: snapshot.server_time || null };
    }

    async pullSince(since = null) {
        if (!since && this.store.getMeta) since = await this.store.getMeta('last_pull_at');
        const params = new URLSearchParams({ device_id: await this.deviceId() });
        if (since) params.set('since', since);
        const response = await this.fetchImpl(`/api/v1/sync/pull?${params.toString()}`, {
            headers: { Accept: 'application/json' },
        });
        if (!response.ok) throw new Error('incremental sync pull failed');
        const snapshot = await response.json();
        const records = bootstrapSnapshotRecords(snapshot, await this.store.workspaceId());
        for (const record of records) await this.store.putRecord(record);
        if (snapshot.server_time && this.store.setMeta) await this.store.setMeta('last_pull_at', snapshot.server_time);

        return { count: records.length, serverTime: snapshot.server_time };
    }

    async syncAccount() {
        if (this.syncPromise) return this.syncPromise;
        this.syncPromise = this.performSyncAccount().finally(() => {
            this.syncPromise = null;
        });

        return this.syncPromise;
    }

    async performSyncAccount() {
        const bootstrapResult = await this.bootstrap();
        const pushed = await this.flush();
        const pulled = await this.pullSince(bootstrapResult.serverTime);

        return {
            bootstrapped: bootstrapResult.count,
            pushed,
            pulled: pulled.count,
        };
    }

    pendingCount() {
        return this.outbox.pendingCount();
    }

    async enqueueCatalogPlant(selection) {
        const workspaceId = await this.store.workspaceId();
        const existing = this.store.listRecords ? await this.store.listRecords('plant') : [];
        const existingPlant = existing.find((record) => String(record.payload?.catalog_id || '') === String(selection.id) || record.payload?.name === selection.name);
        if (existingPlant) return { plant: existingPlant.payload, alreadyExists: true };
        const updatedAt = this.now();
        const scheduleStart = localToday();
        const plant = {
            id: null,
            client_uuid: crypto.randomUUID(),
            catalog_id: selection.id || null,
            catalog_source: 'library',
            name: selection.name,
            scientific_name: selection.scientific_name || null,
            notes: selection.notes || null,
            care_profile: {
                light: selection.light || null,
                humidity: selection.humidity || null,
                soil: selection.soil || null,
                fertilizer: selection.fertilizer || null,
                pet_safety: selection.pet_safety || null,
                source_url: selection.source_url || null,
            },
            is_active: true,
            updated_at: updatedAt,
        };

        const save = async (entityType, payload, clientUuid = payload.client_uuid) => {
            const outbox = {
                operationId: crypto.randomUUID(),
                entityType,
                clientUuid,
                operation: 'upsert',
                payload,
            };
            await this.store.saveMutation({
                workspaceId,
                record: { entityType, clientUuid, workspaceId, clientUpdatedAt: updatedAt, payload },
                outbox,
            });
        };

        await save('plant', plant);

        let fertilizer = null;
        if (selection.fertilizer?.name) {
            fertilizer = {
                id: null,
                client_uuid: crypto.randomUUID(),
                name: selection.fertilizer.name,
                composition: selection.fertilizer.composition || null,
                application_notes: selection.fertilizer.application_notes || null,
                safety_notes: selection.fertilizer.safety_notes || null,
                updated_at: updatedAt,
            };
            await save('fertilizer', fertilizer);

            await save('plant_fertilizer', {
                id: null,
                client_uuid: crypto.randomUUID(),
                plant_id: null,
                plant_client_uuid: plant.client_uuid,
                fertilizer_id: null,
                fertilizer_client_uuid: fertilizer.client_uuid,
                usage_notes: null,
                updated_at: updatedAt,
            });
        }

        await save('care_rule', {
            id: null,
            client_uuid: crypto.randomUUID(),
            plant_id: null,
            plant_client_uuid: plant.client_uuid,
            task_type: 'watering',
            interval_days_warm: Number(selection.watering_interval_warm || selection.watering_interval_days || 7),
            interval_days_cold: Number(selection.watering_interval_cold || selection.watering_interval_days || 10),
            fertilizer_id: null,
            fertilizer_client_uuid: null,
            start_date: scheduleStart,
            end_date: selection.end_date || null,
            instruction: '',
            is_active: true,
            updated_at: updatedAt,
        });

        if (fertilizer) {
            await save('care_rule', {
                id: null,
                client_uuid: crypto.randomUUID(),
                plant_id: null,
                plant_client_uuid: plant.client_uuid,
                task_type: 'fertilizing',
                interval_days_warm: 30,
                interval_days_cold: 30,
                fertilizer_id: null,
                fertilizer_client_uuid: fertilizer.client_uuid,
                start_date: scheduleStart,
                end_date: selection.end_date || null,
                instruction: '',
                is_active: true,
                updated_at: updatedAt,
            });
        }

        return { plant, fertilizer };
    }

    async enqueueCatalogFertilizer(selection) {
        const workspaceId = await this.store.workspaceId();
        const updatedAt = this.now();
        const fertilizer = {
            id: null,
            client_uuid: crypto.randomUUID(),
            name: selection.name,
            composition: selection.composition || null,
            application_notes: selection.application_notes || null,
            safety_notes: selection.safety_notes || null,
            updated_at: updatedAt,
        };
        const outbox = {
            operationId: crypto.randomUUID(),
            entityType: 'fertilizer',
            clientUuid: fertilizer.client_uuid,
            operation: 'upsert',
            payload: fertilizer,
        };
        await this.store.saveMutation({
            workspaceId,
            record: { entityType: 'fertilizer', clientUuid: fertilizer.client_uuid, workspaceId, clientUpdatedAt: updatedAt, payload: fertilizer },
            outbox,
        });

        return fertilizer;
    }

    async enqueueCatalogGrowingMedium(selection) {
        const workspaceId = await this.store.workspaceId();
        const updatedAt = this.now();
        const medium = {
            id: null,
            client_uuid: crypto.randomUUID(),
            category: 'soil',
            name: selection.name,
            item_type: selection.item_type || null,
            composition: selection.composition || null,
            ph: selection.ph || null,
            drainage: selection.drainage || null,
            notes: selection.notes || null,
            updated_at: updatedAt,
        };
        await this.store.saveMutation({
            workspaceId,
            record: { entityType: 'fertilizer', clientUuid: medium.client_uuid, workspaceId, clientUpdatedAt: updatedAt, payload: medium },
            outbox: { operationId: crypto.randomUUID(), entityType: 'fertilizer', clientUuid: medium.client_uuid, operation: 'upsert', payload: medium },
        });
        return medium;
    }

    async enqueueDelete(entityType, record) {
        if (entityType === 'plant' && this.store.listRecords) {
            const plantUuid = record.clientUuid || record.payload?.client_uuid;
            const plantId = record.payload?.id;
            const rules = await this.store.listRecords('care_rule');
            const dependentRules = rules.filter((rule) => !rule.deletedAt && (
                rule.payload?.plant_client_uuid === plantUuid || (plantId && String(rule.payload?.plant_id || '') === String(plantId))
            ));
            const ruleUuids = new Set(dependentRules.map((rule) => rule.clientUuid));
            const tasks = await this.store.listRecords('care_task');
            const dependentTasks = tasks.filter((task) => !task.deletedAt && (
                ruleUuids.has(task.payload?.care_rule_client_uuid) || task.payload?.plant_client_uuid === plantUuid ||
                (plantId && String(task.payload?.plant_id || '') === String(plantId))
            ));
            for (const task of dependentTasks) await this.enqueueDelete('care_task', task);
            for (const rule of dependentRules) await this.enqueueDelete('care_rule', rule);
        }
        const workspaceId = await this.store.workspaceId();
        const updatedAt = this.now();
        const clientUuid = record.clientUuid || record.payload?.client_uuid;
        const payload = {
            ...(record.payload || {}),
            id: record.payload?.id || null,
            client_uuid: clientUuid,
            operation: 'delete',
            updated_at: updatedAt,
            deleted_at: updatedAt,
        };
        const outbox = {
            operationId: crypto.randomUUID(),
            entityType,
            clientUuid,
            operation: 'delete',
            payload,
        };

        await this.store.saveMutation({
            workspaceId,
            record: { entityType, clientUuid, workspaceId, clientUpdatedAt: updatedAt, deletedAt: updatedAt, payload },
            outbox,
        });

        return payload;
    }

    async enqueueTask(form) {
        const mutation = taskMutationFromForm(form, this.now());
        const workspaceId = await this.store.workspaceId();
        const item = {
            operationId: crypto.randomUUID(),
            entityType: 'care_task',
            clientUuid: mutation.client_uuid,
            operation: 'upsert',
            payload: mutation,
        };

        await this.store.saveMutation({
            workspaceId,
            record: {
                entityType: 'care_task',
                clientUuid: mutation.client_uuid,
                workspaceId,
                clientUpdatedAt: mutation.updated_at,
                payload: mutation,
            },
            outbox: item,
        });

        return mutation;
    }

    async enqueueSettings(form) {
        const mutation = settingsMutationFromForm(form, this.now());
        const workspaceId = await this.store.workspaceId();
        const clientUuid = mutation.client_uuid || crypto.randomUUID();
        mutation.client_uuid = clientUuid;
        const item = {
            operationId: crypto.randomUUID(),
            entityType: 'user_setting',
            clientUuid,
            operation: 'upsert',
            payload: mutation,
        };

        await this.store.saveMutation({
            workspaceId,
            record: {
                entityType: 'user_setting',
                clientUuid,
                workspaceId,
                clientUpdatedAt: mutation.updated_at,
                payload: mutation,
            },
            outbox: item,
        });

        return mutation;
    }

    async enqueuePlant(form) {
        const mutation = plantMutationFromForm(form, this.now());
        const workspaceId = await this.store.workspaceId();
        const clientUuid = mutation.client_uuid || crypto.randomUUID();
        mutation.client_uuid = clientUuid;
        form.dataset.clientUuid = clientUuid;
        const item = {
            operationId: crypto.randomUUID(),
            entityType: 'plant',
            clientUuid,
            operation: 'upsert',
            payload: mutation,
        };

        await this.store.saveMutation({
            workspaceId,
            record: {
                entityType: 'plant',
                clientUuid,
                workspaceId,
                clientUpdatedAt: mutation.updated_at,
                payload: mutation,
            },
            outbox: item,
        });

        return mutation;
    }

    async enqueueFertilizer(form) {
        const mutation = fertilizerMutationFromForm(form, this.now());
        const workspaceId = await this.store.workspaceId();
        const clientUuid = mutation.client_uuid || crypto.randomUUID();
        mutation.client_uuid = clientUuid;
        form.dataset.clientUuid = clientUuid;
        const item = {
            operationId: crypto.randomUUID(),
            entityType: 'fertilizer',
            clientUuid,
            operation: 'upsert',
            payload: mutation,
        };

        await this.store.saveMutation({
            workspaceId,
            record: {
                entityType: 'fertilizer',
                clientUuid,
                workspaceId,
                clientUpdatedAt: mutation.updated_at,
                payload: mutation,
            },
            outbox: item,
        });

        return mutation;
    }

    async enqueuePlantFertilizers(form, plantMutation) {
        const workspaceId = await this.store.workspaceId();
        const mutations = plantFertilizerMutationsFromForm(form, plantMutation, this.now());
        for (const mutation of mutations) {
            await this.store.saveMutation({
                workspaceId,
                record: {
                    entityType: 'plant_fertilizer',
                    clientUuid: mutation.client_uuid,
                    workspaceId,
                    clientUpdatedAt: mutation.updated_at,
                    payload: mutation,
                },
                outbox: {
                    operationId: crypto.randomUUID(),
                    entityType: 'plant_fertilizer',
                    clientUuid: mutation.client_uuid,
                    operation: mutation.operation,
                    payload: mutation,
                },
            });
        }
        return mutations;
    }

    async enqueueCareRule(form) {
        const mutation = careRuleMutationFromForm(form, this.now());
        const workspaceId = await this.store.workspaceId();
        const clientUuid = mutation.client_uuid || crypto.randomUUID();
        mutation.client_uuid = clientUuid;
        form.dataset.clientUuid = clientUuid;
        const item = {
            operationId: crypto.randomUUID(),
            entityType: 'care_rule',
            clientUuid,
            operation: mutation.operation || 'upsert',
            payload: mutation,
        };

        await this.store.saveMutation({
            workspaceId,
            record: {
                entityType: 'care_rule',
                clientUuid,
                workspaceId,
                clientUpdatedAt: mutation.updated_at,
                deletedAt: mutation.operation === 'delete' ? mutation.updated_at : null,
                payload: mutation,
            },
            outbox: item,
        });

        return mutation;
    }

    async flush() {
        const pending = await this.outbox.pending();
        const deviceId = await this.deviceId();
        for (const item of pending) {
            const endpoints = {
                user_setting: ['/api/v1/sync/settings', 'settings'],
                plant: ['/api/v1/sync/plants', 'plants'],
                fertilizer: ['/api/v1/sync/fertilizers', 'fertilizers'],
                plant_fertilizer: ['/api/v1/sync/plant-fertilizers', 'plant_fertilizers'],
                care_rule: ['/api/v1/sync/care-rules', 'care_rules'],
                care_task: ['/api/v1/sync/tasks', 'tasks'],
            };
            const [endpoint, resource] = endpoints[item.entityType] || [];
            if (!endpoint) throw new Error('Unsupported sync entity.');
            let response;
            try {
                response = await this.fetchImpl(endpoint, {
                    method: 'POST',
                    headers: {
                        Accept: 'application/json',
                        'Content-Type': 'application/json',
                        'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '',
                    },
                    body: JSON.stringify({
                        [resource]: [item.payload],
                        operation_id: item.operationId,
                        device_id: deviceId,
                    }),
                });
            } catch (error) {
                await this.scheduleRetry(item);
                throw error;
            }

            if (!response.ok) {
                if ([408, 429, 500, 502, 503, 504].includes(response.status)) await this.scheduleRetry(item);
                throw new Error('sync failed');
            }
            const result = await response.json();
            const outcome = result.results?.[0];
            if (!outcome || (!outcome.accepted && outcome.reason !== 'stale')) throw new Error('sync rejected');
            const canonicalKeys = {
                user_setting: 'settings',
                plant: 'plant',
                fertilizer: 'fertilizer',
                plant_fertilizer: 'relation',
                care_rule: 'care_rule',
                care_task: 'task',
            };
            const canonical = outcome[canonicalKeys[item.entityType]];
            if (canonical && this.store.putRecord) {
                await this.store.putRecord({
                    entityType: item.entityType,
                    clientUuid: canonical.client_uuid || item.clientUuid,
                    workspaceId: this.store.workspaceId ? await this.store.workspaceId() : null,
                    clientUpdatedAt: canonical.updated_at || item.payload.updated_at,
                    deletedAt: canonical.deleted_at || null,
                    payload: canonical,
                });
            }
            await this.outbox.acknowledge(item.operationId);
        }

        return pending.length;
    }

    async scheduleRetry(item) {
        if (!this.store.rescheduleOutbox) return;
        const attempts = (item.attempts || 0) + 1;
        const delay = Math.min(60_000, 1_000 * (2 ** Math.min(attempts - 1, 6)));
        await this.store.rescheduleOutbox(item.operationId, new Date(Date.now() + delay).toISOString());
    }
}
