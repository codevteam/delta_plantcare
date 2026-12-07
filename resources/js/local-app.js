import { LOCAL_PREFERENCES_KEY, applyCarePlanWarningPreference, deserializeLocalPreferences, isLocalPreferenceEnabled } from './local-preferences.js';
import { uiMessages } from './ui-messages.js';
import { calendarValueToGregorian, formatCalendarValue, mountDatePickers } from './hsanadgol-date-picker.js';
import { taskStatusDotClass, taskVisualStatus } from './task-status.js';
import { calendarEventsForDate } from './calendar-events.js';

const text = uiMessages();
const supportedLocales = ['fa', 'en', 'ar', 'de', 'fr'];
export const localizeGeneratedCareNote = (note, locale = (typeof document !== 'undefined' ? document.documentElement.lang : 'fa') || 'fa') => {
    const key = Object.keys(uiMessages('fa').generatedCareNotes).find((candidate) =>
        supportedLocales.some((sourceLocale) => uiMessages(sourceLocale).generatedCareNotes[candidate] === note),
    );

    return key ? uiMessages(locale).generatedCareNotes[key] : note;
};
const entityForPage = {
    plants: 'plant',
    fertilizers: 'fertilizer',
    inventory: 'fertilizer',
    calendar: 'care_task',
};

const calendarNameFor = (calendarType) => ({ solar_hijri: 'persian', lunar_hijri: 'islamic', gregorian: 'gregory' }[calendarType] || 'gregory');

export const localDate = (date, timezone) => {
    const parts = new Intl.DateTimeFormat('en-CA', { timeZone: timezone, year: 'numeric', month: '2-digit', day: '2-digit' }).formatToParts(date);
    const values = Object.fromEntries(parts.filter((part) => part.type !== 'literal').map((part) => [part.type, part.value]));
    return `${values.year}-${values.month}-${values.day}`;
};

export const localDashboardDate = (requestedDate, serverDate, timezone, now = new Date()) => {
    if (typeof requestedDate === 'string' && /^\d{4}-\d{2}-\d{2}$/.test(requestedDate)) {
        const parsed = new Date(`${requestedDate}T12:00:00Z`);
        if (!Number.isNaN(parsed.getTime()) && parsed.toISOString().slice(0, 10) === requestedDate) return requestedDate;
    }

    try {
        return localDate(now, timezone);
    } catch {
        return serverDate;
    }
};

const dateFromIso = (value) => new Date(`${value}T12:00:00Z`);
export const addDays = (value, amount) => { const date = dateFromIso(value); date.setUTCDate(date.getUTCDate() + amount); return date.toISOString().slice(0, 10); };
const daysBetween = (from, to) => Math.round((dateFromIso(to) - dateFromIso(from)) / 86400000);

const taskLabel = (type) => text.taskTypes?.[type] || type || text.careTask;
const normalizeScheduleDate = (value, calendarType) => {
    if (!value) return null;
    const raw = String(value).trim();
    const parts = raw.replaceAll('/', '-').split('-').map(Number);
    if (parts.length !== 3 || parts.some((part) => !Number.isInteger(part))) return raw;
    const [year] = parts;
    if (calendarType === 'gregorian' || year >= 1900) return `${parts[0]}-${String(parts[1]).padStart(2, '0')}-${String(parts[2]).padStart(2, '0')}`;
    const pickerCalendar = calendarType === 'lunar_hijri' ? 'hijri' : 'jalali';
    return calendarValueToGregorian(raw, pickerCalendar) || raw;
};

export const orphanedLocalCareRecords = (records) => {
    const plants = records.filter((record) => record.entityType === 'plant' && !record.deletedAt && typeof record.payload?.name === 'string' && record.payload.name.trim());
    const plantUuids = new Set(plants.map((record) => record.clientUuid));
    const plantIds = new Set(plants.map((record) => String(record.payload?.id || '')).filter(Boolean));
    const validRules = records.filter((record) => record.entityType === 'care_rule' && !record.deletedAt && record.payload?.operation !== 'delete' && (
        plantUuids.has(record.payload?.plant_client_uuid) || plantIds.has(String(record.payload?.plant_id || ''))
    ));
    const ruleUuids = new Set(validRules.map((record) => record.clientUuid));
    const orphanRules = records.filter((record) => record.entityType === 'care_rule' && !record.deletedAt && record.payload?.operation !== 'delete' && !validRules.includes(record));
    const orphanTasks = records.filter((record) => {
        if (record.entityType !== 'care_task' || record.deletedAt || record.payload?.operation === 'delete') return false;
        const payload = record.payload || {};
        return !(payload.plant_client_uuid && plantUuids.has(payload.plant_client_uuid))
            && !(payload.plant_id && plantIds.has(String(payload.plant_id)))
            && !(payload.care_rule_client_uuid && ruleUuids.has(payload.care_rule_client_uuid));
    });

    return [...orphanTasks, ...orphanRules];
};

const tombstoneOrphanLocalCareRecords = async (records, sync) => {
    if (!sync) return;
    const orphaned = orphanedLocalCareRecords(records);
    for (const task of orphaned.filter((record) => record.entityType === 'care_task')) await sync.enqueueDelete('care_task', task);
    for (const rule of orphaned.filter((record) => record.entityType === 'care_rule')) await sync.enqueueDelete('care_rule', rule);
};

export const buildLocalCareEvents = (records, preferences, now = new Date()) => {
    const plants = new Map(records.filter((record) => record.entityType === 'plant' && !record.deletedAt && typeof record.payload?.name === 'string' && record.payload.name.trim()).map((record) => [record.clientUuid, record.payload]));
    const resources = records.filter((record) => record.entityType === 'fertilizer' && !record.deletedAt);
    const resourceName = (payload) => {
        const resource = resources.find((record) => String(record.payload?.id || '') === String(payload.fertilizer_id || '') || record.clientUuid === payload.fertilizer_client_uuid);
        return resource?.payload?.name || '';
    };
    const tasks = new Map(records.filter((record) => record.entityType === 'care_task' && !record.deletedAt).map((record) => [record.payload?.care_rule_client_uuid + '|' + (record.payload?.scheduled_due_date || record.payload?.due_date), record.payload || {}]));
    const rules = records.filter((record) => record.entityType === 'care_rule' && !record.deletedAt && record.payload?.operation !== 'delete' && record.payload?.is_active !== false);
    const timezone = preferences?.timezone || 'Asia/Tehran';
    const calendarType = preferences?.calendar_type || 'solar_hijri';
    const today = localDate(now, timezone);
    const horizon = Math.max(1, Math.min(1095, Number(preferences?.schedule_horizon_days || 365)));
    const warmMonths = new Set((preferences?.warm_months || [1, 2, 3, 4, 5, 6]).map(Number));
    const coldMonths = new Set((preferences?.cold_months || [7, 8, 9, 10, 11, 12]).map(Number));
    const formatter = new Intl.DateTimeFormat('en-US-u-ca-' + calendarNameFor(preferences?.calendar_type), { timeZone: timezone, month: 'numeric' });
    const result = [];
    const eventKeys = new Set();

    for (const rule of rules) {
        const payload = rule.payload;
        const originalStart = normalizeScheduleDate(payload.start_date, calendarType) || today;
        const start = originalStart < today ? today : originalStart;
        const endDate = normalizeScheduleDate(payload.end_date, calendarType);
        if (endDate && endDate < today) continue;
        const plant = plants.get(payload.plant_client_uuid);
        if (!plant) continue;
        let dueDate = start;
        for (let count = 0; count <= horizon && dueDate <= addDays(today, horizon); count += 1) {
            if (endDate && dueDate > endDate) break;
            const nextDay = addDays(dueDate, 1);
            const month = Number(formatter.format(dateFromIso(nextDay)));
            const interval = warmMonths.has(month)
                ? Number(payload.interval_days_warm || 1)
                : coldMonths.has(month) ? Number(payload.interval_days_cold || 1) : 1;
            if (dueDate >= today) {
                const plantName = plant.name || payload.plant_name || text.localPlant;
                const eventKey = `${rule.clientUuid}|${dueDate}`;
                if (!eventKeys.has(eventKey)) {
                    eventKeys.add(eventKey);
                    const task = tasks.get(`${rule.clientUuid}|${dueDate}`);
                    const effectiveDueDate = task?.status === 'postponed' && task?.due_date ? task.due_date : dueDate;
                    const relatedResource = ['fertilizing', 'repotting'].includes(payload.task_type) ? resourceName(payload) : '';
                    result.push({ start: effectiveDueDate, scheduledStart: dueDate, dueDate: effectiveDueDate, displayStart: effectiveDueDate, description: localizeGeneratedCareNote(task?.notes || payload.instruction || ''), title: `${plantName} · ${taskLabel(payload.task_type)}${relatedResource ? ` · ${relatedResource}` : ''}`, taskType: payload.task_type, plantName, plantImagePath: plant.image_path || '', clientUuid: task?.client_uuid || rule.clientUuid, taskClientUuid: task?.client_uuid || `${rule.clientUuid}:${dueDate}`, careRuleClientUuid: rule.clientUuid, status: task?.status || 'pending' });
                }
            }
            dueDate = addDays(dueDate, Math.max(1, interval));
        }
    }
    return result.sort((first, second) => first.start.localeCompare(second.start));
};

export const localDashboardTasksForDate = (events, date, requestedTask = null) => {
    const dayEvents = calendarEventsForDate(events, date);
    return requestedTask
        ? dayEvents.filter((event) => [event.clientUuid, event.taskClientUuid, event.careRuleClientUuid].includes(requestedTask))
        : dayEvents;
};

export const localDashboardTaskSummary = (events) => ({
    total: events.length,
    completed: events.filter((event) => event.status === 'completed').length,
});

const hydrateLocalDashboard = async (store, sync) => {
    const root = document.querySelector('[data-local-app-page="dashboard"]');
    if (!root) return;
    const preferences = deserializeLocalPreferences(await store.getMeta(LOCAL_PREFERENCES_KEY));
    let records = [
        ...(await store.listRecords('plant')),
        ...(await store.listRecords('care_rule')),
        ...(await store.listRecords('care_task')),
    ];
    await tombstoneOrphanLocalCareRecords(records, sync);
    if (sync) records = [
        ...(await store.listRecords('plant')),
        ...(await store.listRecords('care_rule')),
        ...(await store.listRecords('care_task')),
    ];
    const requestedParams = new URLSearchParams(window.location.search);
    const events = buildLocalCareEvents(records, preferences);
    const requestedDate = localDashboardDate(requestedParams.get('date'), root.dataset.localDate, preferences.timezone);
    const today = requestedDate;
    const requestedTask = requestedParams.get('client_uuid');
    const todayEvents = localDashboardTasksForDate(events, requestedDate, requestedTask);
    const upcoming = events.filter((event) => event.start <= addDays(today, 7));
    const summary = localDashboardTaskSummary(todayEvents);
    root.querySelector('[data-local-dashboard-total]')?.replaceChildren(String(summary.total));
    root.querySelector('[data-local-dashboard-upcoming]')?.replaceChildren(String(upcoming.length));
    root.querySelector('[data-local-dashboard-completed]')?.replaceChildren(String(summary.completed));
    const list = root.querySelector('[data-local-dashboard-list]');
    const empty = root.querySelector('section.rounded-xl.border-dashed');
    if (!list) return;
    list.replaceChildren();
    if (!todayEvents.length) {
        list.classList.add('hidden');
        empty?.classList.remove('hidden');
        return;
    }
    empty?.classList.add('hidden');
    list.classList.remove('hidden');
    for (const event of todayEvents) {
        const card = document.createElement('article');
        card.className = 'flex flex-col gap-4 rounded-xl border border-stone-200 bg-white p-5 shadow-sm sm:flex-row sm:items-center sm:justify-between';
        const title = document.createElement('h2');
        title.className = 'flex items-center gap-2 text-lg font-semibold';
        const statusDot = document.createElement('span');
        statusDot.className = `h-2.5 w-2.5 shrink-0 rounded-full ${localTaskStatusDotClass(event.status, event.dueDate || event.start, requestedDate)}`;
        statusDot.dataset.taskStatusDot = event.status;
        statusDot.setAttribute('aria-label', text.taskStatuses?.[taskVisualStatus(event.status, event.dueDate || event.start, requestedDate)] || text.taskStatus);
        title.append(statusDot, document.createTextNode(event.title));
        const description = document.createElement('p');
        description.className = `mt-2 rounded-lg px-3 py-2 text-sm ${event.status === 'postponed' ? 'bg-amber-50 text-amber-900' : 'text-stone-600'}`;
        description.textContent = event.description || '';
        description.classList.toggle('hidden', !event.description);
        const image = document.createElement('div');
        image.className = 'order-1 h-20 w-20 shrink-0 overflow-hidden rounded-xl bg-emerald-50 sm:order-2';
        if (event.plantImagePath) {
            const imageElement = document.createElement('img');
            imageElement.src = `/storage/${event.plantImagePath}`;
            imageElement.alt = `${text.imagePlant}: ${event.plantName}`;
            imageElement.className = 'h-full w-full object-cover';
            image.append(imageElement);
        } else image.innerHTML = '<span class="flex h-full items-center justify-center text-3xl" aria-hidden="true">🌿</span>';
        const actions = document.createElement('div');
        actions.className = 'task-action-group mt-4 flex w-full flex-wrap items-center gap-2';
        const actionButton = (label, operation, className) => {
            const button = document.createElement('button');
            button.type = 'button';
            button.className = className;
            button.dataset.taskAction = operation;
            button.textContent = label;
            button.addEventListener('click', async () => {
                button.disabled = true;
                await saveLocalTaskAction(store, event, operation);
                await hydrateLocalDashboard(store);
            });
            return button;
        };
        if (!['completed', 'rejected'].includes(event.status)) {
            actions.append(actionButton(text.complete, 'completed', 'min-h-11 min-w-0 flex-1 rounded-lg bg-emerald-700 px-3 py-2 text-sm font-semibold text-white'));
            const reject = document.createElement('details');
            reject.className = 'min-w-0 flex-1 text-sm';
            reject.innerHTML = `<summary class="inline-flex min-h-11 w-full cursor-pointer items-center justify-center rounded-lg border border-stone-300 px-3 py-2 font-semibold text-stone-700">${text.reject}</summary><div class="mt-2 space-y-2"><textarea data-local-reject-reason rows="2" class="w-full rounded border border-stone-300 px-2 py-1" placeholder="${text.rejectNote}"></textarea><button type="button" data-local-reject-submit class="min-h-11 rounded bg-rose-700 px-2 py-1 font-semibold text-white">${text.confirmReject}</button></div>`;
            reject.querySelector('[data-local-reject-submit]').addEventListener('click', async () => {
                const button = reject.querySelector('[data-local-reject-submit]');
                const dialog = button.closest('dialog');
                const status = dialog?.querySelector('[data-task-action-status]');
                button.disabled = true;
                const reason = reject.querySelector('[data-local-reject-reason]')?.value?.trim() || '';
                try {
                    await saveLocalTaskAction(store, event, 'rejected', event.start, reason);
                    dialog?.close();
                    await hydrateLocalDashboard(store);
                } catch {
                    button.disabled = false;
                    if (status) {
                        status.textContent = text.saveFailed;
                        status.hidden = false;
                    }
                }
            });
            actions.append(reject);
            const postpone = document.createElement('details');
            postpone.className = 'min-w-0 flex-1 text-sm';
            const pickerCalendar = preferences.calendar_type === 'solar_hijri' ? 'jalali' : preferences.calendar_type === 'lunar_hijri' ? 'hijri' : 'gregorian';
            const postponeDate = addDays(event.start, 1);
            postpone.innerHTML = `<summary class="inline-flex min-h-11 w-full cursor-pointer items-center justify-center rounded-lg border border-sky-300 px-3 py-2 font-semibold text-sky-800">${text.postpone}</summary><div class="mt-2 space-y-2"><div data-multi-calendar-datepicker data-name="postpone_date" data-value="${formatCalendarValue(postponeDate, pickerCalendar)}" data-canonical-value="${postponeDate}" data-calendar="${pickerCalendar}" aria-label="${text.postponeDate}"></div><textarea data-local-postpone-reason rows="2" class="w-full rounded border border-stone-300 px-2 py-1" placeholder="${text.postponeNote}"></textarea><button type="button" data-local-postpone-submit class="min-h-11 rounded bg-sky-700 px-2 py-1 font-semibold text-white">${text.save}</button></div>`;
            mountDatePickers(postpone);
            postpone.querySelector('[data-local-postpone-submit]').addEventListener('click', async () => {
                const date = postpone.querySelector('[name="postpone_date"]')?.value;
                const button = postpone.querySelector('[data-local-postpone-submit]');
                const dialog = button.closest('dialog');
                const status = dialog?.querySelector('[data-task-action-status]');
                if (!date || date <= event.start) {
                    if (status) {
                        status.textContent = text.saveFailed;
                        status.hidden = false;
                    }
                    return;
                }
                const reason = postpone.querySelector('[data-local-postpone-reason]')?.value?.trim() || '';
                button.disabled = true;
                try {
                    await saveLocalTaskAction(store, event, 'postponed', date, reason);
                    dialog?.close();
                    await hydrateLocalDashboard(store);
                } catch {
                    button.disabled = false;
                    if (status) {
                        status.textContent = text.saveFailed;
                        status.hidden = false;
                    }
                }
            });
            actions.append(postpone);
        } else if (event.status === 'rejected' && (event.dueDate || event.start) >= requestedDate) {
            actions.append(actionButton(text.restore, 'pending', 'min-h-11 rounded-lg border border-emerald-300 px-3 py-2 text-sm font-semibold text-emerald-800'));
        }
        const body = document.createElement('div');
        body.className = 'order-2 min-w-0 flex-1 sm:order-1';
        body.append(title, description, actions);
        card.append(body, image);
        list.append(card);
    }
};

export const saveLocalTaskAction = async (store, event, status, dueDate = event.start, reason = '') => {
    const updatedAt = new Date().toISOString();
    const reasonLabel = status === 'rejected' ? text.causeReject : text.causePostpone;
    const payload = { id: null, client_uuid: event.taskClientUuid, care_rule_client_uuid: event.careRuleClientUuid, scheduled_due_date: event.scheduledStart || event.start, plant_name: event.plantName, task_type: event.taskType, due_date: dueDate, status, notes: reason ? `${reasonLabel}: ${reason}` : event.description || null, updated_at: updatedAt };
    await store.putRecord({ entityType: 'care_task', clientUuid: event.taskClientUuid, workspaceId: await store.workspaceId(), clientUpdatedAt: updatedAt, payload });
};

const formatRecordTitle = (page, payload) => {
    if (page === 'plants') return payload.name || text.localPlant;
    if (page === 'fertilizers' || page === 'inventory') return payload.name || text.localFertilizer;
    if (page === 'calendar') return `${payload.plant_name || text.localPlant} · ${payload.task_type || text.careTask}`;
    return text.localRecord;
};

const formatRecordDescription = (page, payload) => {
    if (page === 'plants') return payload.scientific_name || payload.notes || text.detailsMissing;
    if (page === 'fertilizers' || page === 'inventory') return payload.item_type || payload.composition || payload.notes || text.fertilizerDetailsMissing;
    if (page === 'calendar') return payload.due_date || payload.status || text.dateMissing;
    return '';
};

export const careActionLabel = (count = 0) => ({ label: text.carePlans, count: Math.max(0, Number(count) || 0) });
export const careActionBadgeClass = (count = 0) => careActionLabel(count).count === 0 ? 'bg-rose-700' : 'bg-emerald-700';
export { taskVisualStatus } from './task-status.js';
export const localTaskStatusDotClass = taskStatusDotClass;

const addField = (form, labelText, name, value, type = 'text') => {
    const wrapper = document.createElement('label');
    wrapper.className = 'block text-sm';
    const label = document.createElement('span');
    label.className = 'mb-1 block font-medium';
    label.textContent = labelText;
    const input = type === 'textarea' ? document.createElement('textarea') : document.createElement('input');
    input.name = name;
    input.value = value || '';
    input.className = 'w-full';
    if (type !== 'textarea') input.type = type;
    if (type === 'textarea') input.rows = 2;
    wrapper.append(label, input);
    form.append(wrapper);
};

const editFormFor = (page, record, store, sync, root) => {
    const form = document.createElement('form');
    form.className = 'mt-3 grid gap-3 rounded-lg border border-stone-200 bg-stone-50 p-3 sm:grid-cols-2';
    form.dataset.clientUuid = record.clientUuid;
    form.dataset.serverId = record.payload?.id || '';
    form.dataset.operation = 'upsert';
    if (page === 'plants') {
        addField(form, text.plantName, 'name', record.payload?.name);
        addField(form, text.scientificName, 'scientific_name', record.payload?.scientific_name);
        addField(form, text.detailsMissing, 'notes', record.payload?.notes, 'textarea');
    } else {
        addField(form, text.fertilizerName, 'name', record.payload?.name);
        addField(form, text.composition, 'composition', record.payload?.composition);
        addField(form, text.application, 'application_notes', record.payload?.application_notes, 'textarea');
        addField(form, text.safety, 'safety_notes', record.payload?.safety_notes, 'textarea');
    }
    const actions = document.createElement('div');
    actions.className = 'flex items-center gap-2 sm:col-span-2';
    const save = document.createElement('button');
    save.type = 'submit';
    save.className = 'rounded-lg bg-emerald-700 px-3 py-2 text-sm font-semibold text-white';
    save.textContent = text.saveChanges;
    const status = document.createElement('span');
    status.className = 'text-sm text-stone-500';
    status.setAttribute('role', 'status');
    actions.append(save);
    if (page === 'plants') {
        const remove = document.createElement('button');
        remove.type = 'button';
        remove.className = 'rounded-lg border border-rose-200 px-3 py-2 text-sm font-semibold text-rose-700';
        remove.textContent = text.remove;
        remove.addEventListener('click', async () => {
            if (!window.confirm(text.confirmRemove)) return;
            remove.disabled = true;
            try {
                await sync.enqueueDelete(entityForPage[page], record);
                await hydrateLocalPage(store, root, sync);
            } catch {
                remove.disabled = false;
                status.textContent = text.saveFailed;
            }
        });
        actions.append(remove);
    }
    actions.append(status);
    form.append(actions);
    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        save.disabled = true;
        try {
            if (page === 'plants') await sync.enqueuePlant(form);
            else await sync.enqueueFertilizer(form);
            await hydrateLocalPage(store, root, sync);
        } catch {
            status.textContent = text.saveFailed;
            save.disabled = false;
        }
    });
    return form;
};

const renderRecords = (root, records, store, sync) => {
    const page = root.dataset.localAppPage;
    const empty = root.querySelector('[data-local-empty]');
    const container = root.querySelector('[data-local-records-container]');
    const list = root.querySelector('[data-local-records]');
    if (!empty || !container || !list) return;

    list.replaceChildren();
    const serverRecords = [...root.querySelectorAll('[data-server-record]')];
    const serverNames = new Set(serverRecords.map((record) => record.dataset.serverRecordName));
    const activeRecords = records.filter((record) => !record.deletedAt && record.payload?.operation !== 'delete' && !record.payload?.deleted_at);
    const visibleRecords = page === 'plants' || page === 'fertilizers' || page === 'inventory'
        ? activeRecords.filter((record, index, all) => all.findIndex((candidate) => candidate.payload?.name && candidate.payload.name === record.payload?.name) === index)
            .filter((record) => !serverNames.has(record.payload?.name))
            .filter((record) => page !== 'inventory' || !root.dataset.inventoryCategory || (record.payload?.category || 'fertilizer') === root.dataset.inventoryCategory)
        : activeRecords;
    if (!visibleRecords.length) {
        empty.classList.toggle('hidden', serverRecords.length > 0);
        container.classList.add('hidden');
        return;
    }

    if (!activeRecords.length) {
        empty.classList.remove('hidden');
        container.classList.add('hidden');
        return;
    }

    empty.classList.add('hidden');
    container.classList.remove('hidden');
    for (const record of visibleRecords) {
        const item = document.createElement('article');
        item.className = 'px-5 py-4';
        const row = document.createElement('div');
        row.className = 'flex items-center justify-between gap-4';
        const content = document.createElement('div');
        const title = document.createElement('h3');
        title.className = 'font-semibold text-stone-900';
        title.textContent = formatRecordTitle(page, record.payload || {});
        const description = document.createElement('p');
        description.className = 'mt-1 text-sm text-stone-500';
        description.textContent = formatRecordDescription(page, record.payload || {});
        content.append(title, description);
        if (page === 'inventory' && record.payload?.is_depleted) {
            const stockState = document.createElement('p');
            stockState.className = 'mt-2 text-sm font-medium text-rose-700';
            stockState.textContent = text.depleted;
            content.append(stockState);
        }
        const actions = document.createElement('div');
        actions.className = 'flex shrink-0 gap-2';
        const details = document.createElement('a');
        if (page === 'plants') {
            details.href = `/plants/local/${encodeURIComponent(record.clientUuid)}`;
            details.className = 'rounded-lg border border-stone-300 px-3 py-2 text-sm font-semibold';
            details.textContent = text.edit;
            const care = document.createElement('a');
            care.href = `/plants/local/${encodeURIComponent(record.clientUuid)}/care`;
            care.className = 'inline-flex items-center gap-2 rounded-lg border border-emerald-200 bg-emerald-50 px-3 py-2 text-sm font-semibold text-emerald-800';
            const careAction = careActionLabel(record.payload?.active_care_rules_count);
            care.append(document.createTextNode(careAction.label));
            const careCount = document.createElement('span');
            careCount.className = `inline-flex min-w-5 items-center justify-center rounded-full px-1.5 py-0.5 text-xs leading-none text-white ${careActionBadgeClass(careAction.count)}`;
            careCount.textContent = String(careAction.count);
            careCount.setAttribute('aria-label', text.activePlansCount(careAction.count));
            care.append(careCount);
            actions.append(care);
        } else {
            details.href = `/fertilizers/local/${encodeURIComponent(record.clientUuid)}`;
            details.className = 'rounded-lg border border-stone-300 px-3 py-2 text-sm font-semibold';
            details.textContent = text.edit;
        }
        actions.append(details);
        if (page === 'inventory') {
            const stockButton = document.createElement('button');
            stockButton.type = 'button';
            stockButton.className = 'rounded-lg border border-amber-300 px-3 py-2 text-sm font-semibold text-amber-900';
            stockButton.textContent = record.payload?.is_depleted ? text.markAvailable : text.markDepleted;
            stockButton.addEventListener('click', async () => {
                stockButton.disabled = true;
                const fields = {
                    name: record.payload?.name || '', category: record.payload?.category || 'fertilizer',
                    item_type: record.payload?.item_type || '', composition: record.payload?.composition || '',
                    ph: record.payload?.ph || '', drainage: record.payload?.drainage || '',
                    application_notes: record.payload?.application_notes || '', safety_notes: record.payload?.safety_notes || '',
                    notes: record.payload?.notes || '', is_depleted: record.payload?.is_depleted ? '0' : '1',
                };
                const form = document.createElement('form');
                form.dataset.clientUuid = record.clientUuid;
                if (record.payload?.id) form.dataset.serverId = String(record.payload.id);
                for (const [name, value] of Object.entries(fields)) {
                    const input = document.createElement('input');
                    input.type = 'hidden';
                    input.name = name;
                    input.value = String(value);
                    form.append(input);
                }
                try {
                    await sync.enqueueFertilizer(form);
                    await hydrateLocalPage(store, root, sync);
                } catch {
                    stockButton.disabled = false;
                }
            });
            actions.append(stockButton);
        }
        row.append(content, actions);
        item.append(row);
        if (page === 'plants' && !record.payload?.active_care_rules_count && root.dataset.warningEnabled !== 'false') {
            const warning = document.createElement('p');
            warning.dataset.carePlanWarning = 'true';
            warning.className = 'mt-3 rounded-lg border border-amber-200 bg-amber-50 px-3 py-2 text-sm text-amber-900';
            warning.textContent = text.noPlantCarePlan;
            item.append(warning);
        }
        list.append(item);
    }
};

const careRuleLabel = (value) => text.taskTypes?.[value] || value || text.careTask;

const careRuleForm = (rule = {}, plantClientUuid = '', resources = [], preferences = {}) => {
    const form = document.createElement('form');
    form.dataset.localCareRuleForm = 'true';
    form.dataset.operation = 'upsert';
    form.dataset.clientUuid = rule.client_uuid || '';
    form.dataset.serverId = rule.id || '';
    form.dataset.plantClientUuid = plantClientUuid;
    form.className = 'grid gap-3 rounded-lg border border-stone-200 bg-stone-50 p-4 sm:grid-cols-2';
    const field = (labelText, name, value, type = 'text', extraClass = '') => {
        const wrapper = document.createElement('label');
        wrapper.className = `block text-sm ${extraClass}`.trim();
        const label = document.createElement('span');
        label.className = 'mb-1 block font-medium';
        label.textContent = labelText;
        const input = type === 'textarea' ? document.createElement('textarea') : document.createElement('input');
        input.name = name;
        input.value = value || '';
        input.className = 'w-full';
        if (type !== 'textarea') input.type = type;
        if (type === 'textarea') input.rows = 2;
        wrapper.append(label, input);
        return wrapper;
    };
    const select = (labelText, name, options, value, extraClass = '') => {
        const wrapper = document.createElement('label');
        wrapper.className = `block text-sm ${extraClass}`.trim();
        const label = document.createElement('span');
        label.className = 'mb-1 block font-medium';
        label.textContent = labelText;
        const input = document.createElement('select');
        input.name = name;
        input.className = 'w-full';
        options.forEach(([optionValue, optionLabel]) => {
            const option = new Option(optionLabel, optionValue, optionValue === value, optionValue === value);
            input.add(option);
        });
        wrapper.append(label, input);
        return wrapper;
    };
    const startDate = rule.start_date || localDate(new Date(), preferences.timezone || 'Asia/Tehran');
    const endDate = rule.end_date || addDays(startDate, Math.max(1, Number(preferences.schedule_horizon_days || 365)) - 1);
    const resourceOptions = [['', resources.length ? text.noRelatedResource : text.noInventoryItems]];
    const uniqueResources = resources.filter((record, index, all) => all.findIndex((candidate) => (candidate.payload?.name || '').trim() === (record.payload?.name || '').trim()) === index);
    uniqueResources.forEach((record) => resourceOptions.push([String(record.payload?.id || record.clientUuid), `${record.payload?.category === 'soil' ? text.growingMedium : text.fertilizerName} · ${record.payload?.name || text.localInventoryItem}`]));
    const selectedResource = uniqueResources.find((record) => String(record.payload?.id || '') === String(rule.fertilizer_id || '') || record.clientUuid === rule.fertilizer_client_uuid);
    const fertilizerField = select(text.relatedItem, 'fertilizer_id', resourceOptions, selectedResource ? String(selectedResource.payload?.id || selectedResource.clientUuid) : '');
    resourceOptions.slice(1).forEach((optionValue, index) => {
        const option = fertilizerField.querySelectorAll('option')[index + 1];
        if (option) { option.dataset.clientUuid = uniqueResources[index]?.clientUuid || ''; option.dataset.resourceCategory = uniqueResources[index]?.payload?.category || 'fertilizer'; }
    });
    if (!resources.length) fertilizerField.querySelector('select').disabled = true;
    fertilizerField.dataset.localCareFertilizerField = 'true';
    const intervalFields = document.createElement('div');
    intervalFields.className = 'grid grid-cols-1 gap-3 sm:col-span-2 sm:grid-cols-2';
    intervalFields.append(
        field(text.warmIntervalLabel, 'interval_days_warm', rule.interval_days_warm || 7, 'number'),
        field(text.coldIntervalLabel, 'interval_days_cold', rule.interval_days_cold || 14, 'number'),
    );
    const taskAndFertilizerFields = document.createElement('div');
    taskAndFertilizerFields.className = 'grid grid-cols-1 gap-3 sm:col-span-2 sm:grid-cols-2';
    const taskField = select(text.taskType, 'task_type', Object.entries(text.taskTypes).map(([value, label]) => [value, label]), rule.task_type || 'watering');
    taskAndFertilizerFields.append(taskField, fertilizerField);
    form.append(
        taskAndFertilizerFields,
        intervalFields,
        (() => { const wrapper = document.createElement('label'); wrapper.className = 'block text-sm sm:col-span-2'; const label = document.createElement('span'); label.className = 'mb-1 block font-medium'; label.textContent = text.scheduleRange; const picker = document.createElement('div'); picker.dataset.multiCalendarDatepicker = ''; picker.dataset.range = 'true'; picker.dataset.startName = 'start_date'; picker.dataset.endName = 'end_date'; picker.dataset.startValue = formatCalendarValue(startDate, preferences.calendar_type === 'solar_hijri' ? 'jalali' : preferences.calendar_type === 'lunar_hijri' ? 'hijri' : 'gregorian'); picker.dataset.endValue = formatCalendarValue(endDate, preferences.calendar_type === 'solar_hijri' ? 'jalali' : preferences.calendar_type === 'lunar_hijri' ? 'hijri' : 'gregorian'); picker.dataset.startCanonicalValue = startDate; picker.dataset.endCanonicalValue = endDate; picker.dataset.calendar = preferences.calendar_type === 'solar_hijri' ? 'jalali' : preferences.calendar_type === 'lunar_hijri' ? 'hijri' : 'gregorian'; wrapper.append(label, picker); return wrapper; })(),
        field(text.instructionOptional, 'instruction', rule.instruction || '', 'textarea', 'sm:col-span-2'),
    );
    const updateFertilizerVisibility = () => {
        const taskType = form.querySelector('[name="task_type"]')?.value;
        const category = taskType === 'repotting' ? 'soil' : taskType === 'fertilizing' ? 'fertilizer' : null;
        fertilizerField.classList.toggle('hidden', category === null);
        const selectElement = fertilizerField.querySelector('select');
        Array.from(selectElement.options).forEach((option) => { if (option.dataset.resourceCategory) option.hidden = option.dataset.resourceCategory !== category; });
        selectElement.required = taskType === 'repotting';
    };
    form.querySelector('[name="task_type"]')?.addEventListener('change', updateFertilizerVisibility);
    updateFertilizerVisibility();
    mountDatePickers(form);
    const actions = document.createElement('div');
    actions.className = 'flex flex-wrap gap-2 sm:col-span-2';
    const save = document.createElement('button');
    save.type = 'submit';
    save.className = 'rounded-lg bg-emerald-700 px-3 py-2 text-sm font-semibold text-white';
    save.textContent = rule.client_uuid ? text.saveChanges : text.addCarePlan;
    actions.append(save);
    if (rule.client_uuid) {
        const remove = document.createElement('button');
        remove.type = 'button';
        remove.dataset.localCareRuleDelete = rule.client_uuid;
        remove.className = 'rounded-lg border border-rose-200 px-3 py-2 text-sm font-semibold text-rose-700';
        remove.textContent = text.removeCarePlan;
        actions.append(remove);
    }
    form.append(actions);
    return form;
};

export const createLocalCareRuleForm = careRuleForm;

export const renderLocalCareRules = (root, rules, plantClientUuid, fertilizers = [], preferences = {}) => {
    const list = root.querySelector('[data-local-care-rules-list]');
    const empty = root.querySelector('[data-local-care-rules-empty]');
    if (!list) return;
    list.replaceChildren();
    if (!rules.length) {
        empty?.classList.remove('hidden');
        return;
    }
    empty?.classList.add('hidden');
    rules.forEach((rule) => {
        const item = document.createElement('article');
        item.className = 'space-y-3 rounded-lg border border-stone-200 p-4';
        const summary = document.createElement('h3');
        summary.className = 'font-semibold';
        summary.textContent = `${careRuleLabel(rule.task_type)} · ${text.warmSeason}: ${rule.interval_days_warm || 1} ${text.days} · ${text.coldSeason}: ${rule.interval_days_cold || 1} ${text.days}`;
        item.append(summary, careRuleForm(rule, plantClientUuid, fertilizers, preferences));
        list.append(item);
    });
};

export const hydrateCatalogButtons = async (store) => {
    if (!store?.listRecords) return;
    const plants = await store.listRecords('plant');
    const fertilizers = await store.listRecords('fertilizer');
    document.querySelectorAll('[data-local-catalog-plant]').forEach((button) => {
        const exists = plants.some((record) => String(record.payload?.catalog_id || '') === String(button.dataset.localCatalogPlant) || record.payload?.name === button.dataset.catalogPlantName);
        if (!exists) return;
        button.disabled = true;
        button.textContent = '✓';
        button.classList.remove('bg-emerald-700');
        button.classList.add('bg-stone-400', 'cursor-not-allowed');
        button.setAttribute('aria-label', text.added);
    });
    document.querySelectorAll('[data-local-catalog-fertilizer]').forEach((button) => {
        const exists = fertilizers.some((record) => record.payload?.name === button.dataset.catalogFertilizerName);
        if (!exists) return;
        button.disabled = true;
        button.textContent = '✓';
        button.classList.remove('bg-emerald-700');
        button.classList.add('bg-stone-400', 'cursor-not-allowed');
        button.setAttribute('aria-label', text.added);
    });
    document.querySelectorAll('[data-local-catalog-growing-medium]').forEach((button) => {
        const exists = fertilizers.some((record) => record.payload?.category === 'soil' && record.payload?.name === button.dataset.catalogGrowingMediumName);
        if (!exists) return;
        button.disabled = true;
        button.textContent = '✓';
        button.classList.remove('bg-emerald-700');
        button.classList.add('bg-stone-400', 'cursor-not-allowed');
        button.setAttribute('aria-label', button.title || text.addCarePlan);
    });
};

export const hydrateLocalPage = async (store, root, sync) => {
    const page = root?.dataset.localAppPage;
    if (page === 'settings' && store?.getMeta && document.body.dataset.authenticated !== 'true') {
        const preferences = deserializeLocalPreferences(await store.getMeta(LOCAL_PREFERENCES_KEY));
        const locale = root.querySelector('[name="locale"]');
        const calendar = root.querySelector('[name="calendar_type"]');
        const weekStart = root.querySelector('[name="week_start"]');
        const timezone = root.querySelector('[name="timezone"]');
        const horizon = root.querySelector('[name="schedule_horizon_days"]');
        if (locale) locale.value = preferences.locale;
        if (calendar) calendar.value = preferences.calendar_type;
        if (weekStart) weekStart.value = preferences.week_start;
        if (timezone) timezone.value = preferences.timezone;
        if (horizon) horizon.value = String(preferences.schedule_horizon_days);
        applyCarePlanWarningPreference(root, preferences.care_plan_warning_enabled);
        for (const input of root.querySelectorAll('[name="warm_months[]"]')) input.checked = (preferences.warm_months || [1, 2, 3, 4, 5, 6]).includes(Number(input.value));
        root.querySelectorAll('.season-month').forEach((card) => {
            const input = card.querySelector('[data-season-checkbox]');
            if (!input) return;
            card.setAttribute('aria-checked', input.checked ? 'true' : 'false');
            card.classList.toggle('season-warm', input.checked);
            card.classList.toggle('season-cold', !input.checked);
            const label = card.querySelector('[data-season-label]');
            if (label) label.textContent = input.checked ? root.querySelector('[data-season-control]')?.dataset.warmLabel : root.querySelector('[data-season-control]')?.dataset.coldLabel;
        });
        window.dispatchEvent(new CustomEvent('plantcare:local-preferences', { detail: preferences }));
    }
    if (page === 'dashboard') {
        await hydrateLocalDashboard(store, sync);
        return [];
    }
    if (page === 'calendar') {
        const preferences = deserializeLocalPreferences(await store.getMeta(LOCAL_PREFERENCES_KEY));
        let records = [
            ...(await store.listRecords('plant')),
            ...(await store.listRecords('care_rule')),
            ...(await store.listRecords('care_task')),
        ];
        await tombstoneOrphanLocalCareRecords(records, sync);
        if (sync) records = [
            ...(await store.listRecords('plant')),
            ...(await store.listRecords('care_rule')),
            ...(await store.listRecords('care_task')),
        ];
        window.dispatchEvent(new CustomEvent('plantcare:local-events', { detail: { events: buildLocalCareEvents(records, preferences) } }));
        return records;
    }
    const entityType = entityForPage[page];
    if (!entityType || !store?.listRecords) return [];

    const records = await store.listRecords(entityType);
    if (sync && page === 'plants') {
        const preferences = deserializeLocalPreferences(await store.getMeta(LOCAL_PREFERENCES_KEY));
        root.dataset.warningEnabled = isLocalPreferenceEnabled(preferences.care_plan_warning_enabled) ? 'true' : 'false';
        const rules = await store.listRecords('care_rule');
        const plants = records.map((record) => ({
            ...record,
            payload: {
                ...(record.payload || {}),
                active_care_rules_count: rules.filter((rule) => rule.payload?.plant_client_uuid === record.clientUuid && !rule.deletedAt && rule.payload?.operation !== 'delete' && rule.payload?.is_active !== false).length,
            },
        }));
        renderRecords(root, plants, store, sync);
        const unplanned = plants.find((record) => !record.payload.active_care_rules_count);
        const dialog = root.querySelector('#local-care-warning-dialog');
        if (unplanned && isLocalPreferenceEnabled(preferences.care_plan_warning_enabled) && dialog && !sessionStorage.getItem('care-plan-warning-shown')) {
            dialog.querySelector('[data-local-care-warning-link]').href = `/plants/local/${encodeURIComponent(unplanned.clientUuid)}/care`;
            dialog.showModal();
            sessionStorage.setItem('care-plan-warning-shown', '1');
        }
    } else if (sync) renderRecords(root, records, store, sync);
    return records;
};

