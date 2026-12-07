//
import './calendar.js';
import './library.js';
import './settings.js';
import './hsanadgol-date-picker.js';
import './auth.js';
import { LocalStore } from './local-store.js';
import { careRuleMutationFromForm, LocalSyncCoordinator, syncConsentDecision } from './local-sync.js';
import { mountInitialSettings, mountInteractiveTour, mountPlantSelection } from './onboarding.js';
import { addDays, createLocalCareRuleForm, hydrateCatalogButtons, hydrateLocalPage, localDate, renderLocalCareRules, saveLocalTaskAction } from './local-app.js';
import { LOCAL_PREFERENCES_KEY, applyCarePlanWarningPreference, applyGuestPreferencesToBody, deserializeLocalPreferences, serializeLocalPreferences } from './local-preferences.js';
import { resolveGuestLocaleRedirect } from './locale-routing.js';
import { taskStatusDotClass, taskStatusFromLabel } from './task-status.js';
import { clientConsentMessages, clientMutationMessages, clientRuntimeMessages } from './client-messages.js';
import { uiMessages } from './ui-messages.js';

window.PlantCare = window.PlantCare || {};
window.PlantCare.LocalStore = LocalStore;

const APP_VERSION = document.querySelector('meta[name="app-version"]')?.content || 'dev';
let installPrompt;

const notify = (message) => {
    const banner = document.createElement('div');
    banner.className = 'fixed bottom-4 left-4 z-50 rounded-lg bg-emerald-800 px-4 py-3 text-sm text-white shadow-lg';
    banner.textContent = message;
    document.body.appendChild(banner);
    setTimeout(() => banner.remove(), 4500);
};

const hydrateTaskStatusDots = () => {
    const taskStatuses = uiMessages().taskStatuses;
    document.querySelectorAll('[data-task-status]').forEach((status) => {
        if (status.parentElement?.querySelector('[data-task-status-dot]')) return;
        const taskStatus = taskStatusFromLabel(status.textContent, taskStatuses);
        const dot = document.createElement('span');
        dot.dataset.taskStatusDot = taskStatus;
        dot.className = `h-2.5 w-2.5 shrink-0 rounded-full ${taskStatusDotClass(taskStatus)}`;
        dot.setAttribute('aria-label', taskStatuses[taskStatus]);
        status.parentElement?.insertBefore(dot, status.parentElement.firstChild);
    });
};

hydrateTaskStatusDots();

document.querySelectorAll('[data-care-rule-form]').forEach((form) => {
    const taskType = form.querySelector('[name="task_type"]');
    const resource = form.querySelector('[name="fertilizer_id"]');
    if (!taskType || !resource) return;
    const filterResources = () => {
        const category = taskType.value === 'repotting' ? 'soil' : taskType.value === 'fertilizing' ? 'fertilizer' : null;
        Array.from(resource.options).forEach((option) => {
            if (!option.dataset.resourceCategory) return;
            option.hidden = category !== null && option.dataset.resourceCategory !== category;
        });
        if (category && resource.selectedOptions[0]?.dataset.resourceCategory !== category) resource.value = '';
        resource.required = taskType.value === 'repotting';
    };
    taskType.addEventListener('change', filterResources);
    filterResources();
});

const messages = clientRuntimeMessages();
const mutationMessages = clientMutationMessages();

let localStore;
let localSync;
let syncConsentGranted = false;
let syncRetryTimer = null;
let syncRetryDelay = 2_000;
const localStoreStatus = document.querySelector('#local-store-status');
const isAuthenticated = document.body.dataset.authenticated === 'true';
const onboardingEnabled = document.body.dataset.onboardingEnabled === 'true';

window.addEventListener('plantcare:local-task-action', async (event) => {
    if (!localStore || !event.detail?.task) return;
    const task = event.detail.task;
    await saveLocalTaskAction(localStore, task, event.detail.status || 'pending', event.detail.dueDate || task.start, event.detail.reason || '');
    await hydrateLocalPage(localStore, document.querySelector('[data-local-app-page]'), localSync);
});

const setLocalStoreStatus = (message, className = 'rounded-full bg-stone-100 px-2 py-1 text-xs text-stone-700 sm:inline-flex') => {
    if (!localStoreStatus) return;
    localStoreStatus.textContent = message;
    localStoreStatus.className = className;
};

const refreshQueueStatus = async () => {
    if (!localSync || !localStoreStatus) return 0;
    const count = await localSync.pendingCount();
    if (count > 0) {
        setLocalStoreStatus(String(count) + ' ' + messages.queuedStatus, 'rounded-full bg-amber-100 px-2 py-1 text-xs text-amber-800 sm:inline-flex');
    }
    return count;
};

const scheduleSyncRetry = () => {
    if (!isAuthenticated || !syncConsentGranted || syncRetryTimer) return;
    syncRetryTimer = setTimeout(async () => {
        syncRetryTimer = null;
        if (!navigator.onLine || !localSync) return;
        setLocalStoreStatus(messages.syncing, 'rounded-full bg-sky-100 px-2 py-1 text-xs text-sky-800 sm:inline-flex');
        try {
            await localSync.syncAccount();
            syncRetryDelay = 2_000;
            setLocalStoreStatus(messages.synced, 'rounded-full bg-emerald-100 px-2 py-1 text-xs text-emerald-800 sm:inline-flex');
            await refreshQueueStatus();
        } catch {
            setLocalStoreStatus(messages.syncFailed, 'rounded-full bg-amber-100 px-2 py-1 text-xs text-amber-800 sm:inline-flex');
            syncRetryDelay = Math.min(60_000, syncRetryDelay * 2);
            scheduleSyncRetry();
        }
    }, syncRetryDelay);
};

const initializeLocalStore = async () => {
    localStore = await LocalStore.open();
    localSync = new LocalSyncCoordinator({ store: localStore });
    const preferences = deserializeLocalPreferences(await localStore.getMeta(LOCAL_PREFERENCES_KEY));
    const localeRedirect = resolveGuestLocaleRedirect(window.location.href, document.documentElement.lang, preferences.locale, isAuthenticated);
    if (localeRedirect) {
        window.location.replace(localeRedirect);
        return;
    }
    applyGuestPreferencesToBody(document.body, preferences, isAuthenticated);
    if (!isAuthenticated) {
        const settingsForm = document.querySelector('form[data-offline-mutation="user_setting"]');
        if (settingsForm) {
            for (const [name, value] of Object.entries(preferences)) {
                const field = settingsForm.elements[name];
                if (field && !['warm_months', 'cold_months'].includes(name)) field.value = String(value);
            }
            applyCarePlanWarningPreference(settingsForm, preferences.care_plan_warning_enabled);
            for (const input of settingsForm.querySelectorAll('[name="warm_months[]"]')) input.checked = (preferences.warm_months || []).includes(Number(input.value));
            document.querySelector('[data-season-control]')?.querySelectorAll('.season-month').forEach((card) => {
                const input = card.querySelector('[data-season-checkbox]');
                if (!input) return;
                card.setAttribute('aria-checked', input.checked ? 'true' : 'false');
                card.classList.toggle('season-warm', input.checked);
                card.classList.toggle('season-cold', !input.checked);
                const root = card.closest('[data-season-control]');
                const label = card.querySelector('[data-season-label]');
                if (label) label.textContent = input.checked ? root?.dataset.warmLabel : root?.dataset.coldLabel;
            });
            window.dispatchEvent(new CustomEvent('plantcare:local-preferences', { detail: preferences }));
        }
        const dateNode = document.querySelector('[data-dashboard-date]');
        if (dateNode?.dataset.isoDate) {
            const calendar = preferences.calendar_type === 'gregorian' ? 'gregory' : preferences.calendar_type === 'lunar_hijri' ? 'islamic' : 'persian';
            const parts = new Intl.DateTimeFormat(`en-u-ca-${calendar}-nu-latn`, { timeZone: preferences.timezone, year: 'numeric', month: '2-digit', day: '2-digit' }).formatToParts(new Date(`${dateNode.dataset.isoDate}T12:00:00Z`));
            const values = Object.fromEntries(parts.map((part) => [part.type, part.value]));
            dateNode.textContent = `${values.year}-${values.month}-${values.day}`;
        }
    }
    setLocalStoreStatus(mutationMessages.localStorageActive, 'rounded-full bg-emerald-100 px-2 py-1 text-xs text-emerald-800 sm:inline-flex');
    if (navigator.onLine && isAuthenticated) {
        const consentKey = `sync.consent.${document.body.dataset.userId || 'account'}`;
        syncConsentGranted = (await localStore.getMeta(consentKey)) === 'merge';
        const consentDeferred = window.sessionStorage.getItem(`${consentKey}.later`) === '1';
        const consentDecision = syncConsentDecision({ granted: syncConsentGranted, deferred: consentDeferred });
        if (consentDecision === 'prompt') {
            const dialog = document.createElement('dialog');
            dialog.className = 'w-[calc(100%-2rem)] max-w-lg rounded-2xl border border-stone-200 p-6 shadow-xl backdrop:bg-stone-900/50';
            const copy = clientConsentMessages();
            dialog.innerHTML = `<h2 class="text-lg font-semibold">${copy.title}</h2><p class="mt-2 text-sm text-stone-600">${copy.body}</p><div class="mt-5 flex flex-wrap justify-end gap-2"><button type="button" data-consent-later class="rounded-lg border border-stone-300 px-4 py-2">${copy.later}</button><button type="button" data-consent-merge class="rounded-lg bg-emerald-700 px-4 py-2 font-semibold text-white">${copy.merge}</button></div>`;
            document.body.append(dialog);
            dialog.showModal();
            const resolveConsent = async (accepted) => {
                dialog.close();
                dialog.remove();
                if (!accepted) {
                    window.sessionStorage.setItem(`${consentKey}.later`, '1');
                    await hydrateLocalPage(localStore, document.querySelector('[data-local-app-page]'), null);
                    return;
                }
                await localStore.setMeta(consentKey, 'merge');
                syncConsentGranted = true;
                try {
                    setLocalStoreStatus(messages.syncing, 'rounded-full bg-sky-100 px-2 py-1 text-xs text-sky-800 sm:inline-flex');
                    await localSync.syncAccount();
                    setLocalStoreStatus(messages.synced, 'rounded-full bg-emerald-100 px-2 py-1 text-xs text-emerald-800 sm:inline-flex');
                    await hydrateLocalPage(localStore, document.querySelector('[data-local-app-page]'), localSync);
                } catch {
                    setLocalStoreStatus(messages.syncFailed, 'rounded-full bg-amber-100 px-2 py-1 text-xs text-amber-800 sm:inline-flex');
                    scheduleSyncRetry();
                }
            };
            dialog.querySelector('[data-consent-merge]').addEventListener('click', () => resolveConsent(true));
            dialog.querySelector('[data-consent-later]').addEventListener('click', () => resolveConsent(false));
            dialog.addEventListener('cancel', (event) => { event.preventDefault(); resolveConsent(false); }, { once: true });
        } else if (consentDecision === 'sync') {
            try {
                await localSync.syncAccount();
                await hydrateLocalPage(localStore, document.querySelector('[data-local-app-page]'), localSync);
            } catch {
                scheduleSyncRetry();
            }
        } else {
            await hydrateLocalPage(localStore, document.querySelector('[data-local-app-page]'), null);
        }
    }
    await refreshQueueStatus();
};

const localStoreReady = initializeLocalStore().catch(() => {
    setLocalStoreStatus(mutationMessages.localStorageUnavailable, 'rounded-full bg-rose-100 px-2 py-1 text-xs text-rose-800 sm:inline-flex');
    throw new Error('Local storage is unavailable.');
});

document.addEventListener('click', (event) => {
    const taskActionSummary = event.target.closest('article details > summary');
    if (taskActionSummary) {
        event.preventDefault();
        const details = taskActionSummary.parentElement;
        const contents = [...details.children].filter((child) => child !== taskActionSummary);
        if (!contents.length) return;
        const dialog = document.createElement('dialog');
        dialog.className = 'task-action-dialog rounded-2xl border border-stone-200 bg-white p-5 shadow-xl backdrop:bg-stone-900/50';
        const title = document.createElement('h2');
        title.className = 'text-lg font-semibold';
        title.textContent = taskActionSummary.textContent.trim();
        title.tabIndex = -1;
        title.setAttribute('autofocus', '');
        const close = document.createElement('button');
        close.type = 'button';
        close.className = 'mt-4 min-h-11 w-full rounded-lg border border-stone-300 px-4 py-2 font-semibold';
        close.textContent = document.documentElement.lang === 'en' ? 'Cancel' : document.documentElement.lang === 'de' ? 'Abbrechen' : document.documentElement.lang === 'fr' ? 'Annuler' : document.documentElement.lang === 'ar' ? 'إلغاء' : 'انصراف';
        close.addEventListener('click', () => dialog.close());
        const content = document.createElement('div');
        content.className = 'mt-4 space-y-3';
        content.append(...contents);
        const actionStatus = document.createElement('p');
        actionStatus.dataset.taskActionStatus = 'true';
        actionStatus.className = 'text-sm text-rose-700';
        actionStatus.setAttribute('role', 'status');
        actionStatus.hidden = true;
        content.append(actionStatus);
        dialog.append(title, content, close);
        dialog.addEventListener('close', () => { dialog.remove(); if (details.isConnected) details.append(...contents); });
        dialog.tabIndex = -1;
        document.body.append(dialog);
        dialog.showModal();
        title.focus({ preventScroll: true });
        return;
    }
    const opener = event.target.closest('[data-open-local-dialog]');
    if (opener) {
        event.preventDefault();
        const dialog = document.getElementById(opener.dataset.openLocalDialog);
        if (opener.dataset.localCatalogPlant && dialog) {
            dialog.dataset.sourceButton = opener.dataset.localCatalogPlant;
            const catalogInput = dialog.querySelector('[name="catalog_id"]');
            if (catalogInput) catalogInput.value = opener.dataset.localCatalogPlant;
            dialog.querySelector('[data-catalog-selected-name]')?.replaceChildren(document.createTextNode(opener.dataset.catalogPlantName || ''));
        }
        dialog?.classList.remove('hidden');
        dialog?.classList.add('flex');
        dialog?.querySelector('input, textarea, select')?.focus();
        if (dialog) return;
    }

    const closer = event.target.closest('[data-close-local-dialog]');
    if (closer) {
        event.preventDefault();
        const dialog = closer.closest('[data-local-dialog]');
        dialog?.classList.add('hidden');
        dialog?.classList.remove('flex');
    }
});

localStoreReady.then(async () => {
    const root = document.querySelector('[data-local-app-page]');
    const preferences = deserializeLocalPreferences(await localStore.getMeta(LOCAL_PREFERENCES_KEY));
    const calendar = document.querySelector('[data-fullcalendar]');
    if (calendar) {
        calendar.dataset.calendarType = preferences.calendar_type;
        calendar.dataset.weekStart = preferences.week_start;
        window.dispatchEvent(new CustomEvent('plantcare:local-preferences', { detail: preferences }));
    }
    await hydrateLocalPage(localStore, root, localSync);
    await hydrateCatalogButtons(localStore);
}).catch(() => {});

const localPlantEditForm = document.querySelector('[data-local-plant-edit-form]');
const prepareLocalImage = async (form) => {
    const file = form.querySelector('[name="image"]')?.files?.[0];
    if (!file) return;
    if (!['image/jpeg', 'image/png', 'image/webp'].includes(file.type) || file.size > 2 * 1024 * 1024) {
        throw new Error(mutationMessages.imageValidation);
    }
    form.dataset.imageDataUrl = await new Promise((resolve, reject) => {
        const reader = new FileReader();
        reader.onload = () => resolve(reader.result);
        reader.onerror = reject;
        reader.readAsDataURL(file);
    });
};
if (localPlantEditForm) {
    localStoreReady.then(async () => {
        const record = await localStore.getRecord('plant', localPlantEditForm.dataset.clientUuid);
        if (!record) {
            window.location.assign('/plants');
            return;
        }
        for (const name of ['name', 'scientific_name', 'notes']) {
            if (localPlantEditForm.elements[name]) localPlantEditForm.elements[name].value = record.payload?.[name] || '';
        }
        document.querySelector('[data-local-plant-name]')?.replaceChildren(document.createTextNode(record.payload?.name || mutationMessages.unnamedPlant));
        document.querySelector('[data-local-plant-notes]')?.replaceChildren(document.createTextNode(record.payload?.notes || mutationMessages.plantNotesMissing));
        const profile = record.payload?.care_profile || {};
        const profileRoot = document.querySelector('[data-local-plant-profile]');
        const profileFields = { light: profile.light, humidity: profile.humidity, soil: profile.soil, petSafety: profile.pet_safety };
        Object.entries(profileFields).forEach(([key, value]) => {
            const target = profileRoot?.querySelector(`[data-profile-${key.replace(/[A-Z]/g, (letter) => `-${letter.toLowerCase()}`)}]`);
            if (target && value) target.textContent = value;
        });
        if (profileRoot && Object.values(profileFields).some(Boolean)) profileRoot.classList.remove('hidden');
        localPlantEditForm.dataset.imageDataUrl = record.payload?.image_data_url || '';
        localPlantEditForm.dataset.imagePath = record.payload?.image_path || '';
        const imagePreview = localPlantEditForm.querySelector('[data-local-plant-image-preview]');
        const previewSource = record.payload?.image_data_url || (record.payload?.image_path ? `/storage/${record.payload.image_path}` : '');
        if (imagePreview && previewSource) {
            imagePreview.replaceChildren();
            const image = document.createElement('img');
            image.src = previewSource;
            image.alt = mutationMessages.imagePlant;
            image.className = 'h-full max-h-32 w-full object-cover';
            imagePreview.append(image);
        }
        localPlantEditForm.querySelector('[name="image"]')?.addEventListener('change', async () => {
            try {
                await prepareLocalImage(localPlantEditForm);
                if (imagePreview && localPlantEditForm.dataset.imageDataUrl) {
                    imagePreview.replaceChildren();
                    const image = document.createElement('img');
                    image.src = localPlantEditForm.dataset.imageDataUrl;
                    image.alt = mutationMessages.selectedImagePlant;
                    image.className = 'h-full max-h-32 w-full object-cover';
                    imagePreview.append(image);
                }
            } catch {
                localPlantEditForm.querySelector('[name="image"]').value = '';
                notify(mutationMessages.imageValidation);
            }
        });
        const editor = document.querySelector('[data-local-plant-editor]');
        const preferences = deserializeLocalPreferences(await localStore.getMeta(LOCAL_PREFERENCES_KEY));
        const defaultStart = localDate(new Date(), preferences.timezone);
        const defaultEnd = addDays(defaultStart, Math.max(1, Number(preferences.schedule_horizon_days || 365)) - 1);
        const startInput = editor?.querySelector('[data-local-care-rule-form] [name="start_date"]');
        const endInput = editor?.querySelector('[data-local-care-rule-form] [name="end_date"]');
        if (startInput && !startInput.value) startInput.value = defaultStart;
        if (endInput && !endInput.value) endInput.value = defaultEnd;
        const renderRules = async () => {
            const rules = (await localStore.listRecords('care_rule'))
                .filter((item) => item.payload?.plant_client_uuid === localPlantEditForm.dataset.clientUuid)
                .map((item) => item.payload || {});
            const relations = (await localStore.listRecords('plant_fertilizer'))
                .filter((item) => item.payload?.plant_client_uuid === localPlantEditForm.dataset.clientUuid);
            const fertilizers = (await localStore.listRecords('fertilizer'))
                .filter((item) => item.payload?.category === 'soil' || relations.some((relation) => relation.payload?.fertilizer_client_uuid === item.clientUuid || String(relation.payload?.fertilizer_id || '') === String(item.payload?.id || '')));
            const host = editor?.querySelector('[data-local-care-rule-form-host]');
            if (host && !host.querySelector('[data-local-care-rule-form]')) {
                host.append(createLocalCareRuleForm({}, localPlantEditForm.dataset.clientUuid, fertilizers, preferences));
            }
            renderLocalCareRules(editor, rules, localPlantEditForm.dataset.clientUuid, fertilizers, preferences);
        };
        await renderRules();
        localPlantEditForm.addEventListener('submit', async (event) => {
            event.preventDefault();
            const button = localPlantEditForm.querySelector('button[type="submit"]');
            button.disabled = true;
            try {
                await prepareLocalImage(localPlantEditForm);
                await localSync.enqueuePlant(localPlantEditForm);
                window.location.assign('/plants');
            } catch {
                button.disabled = false;
                notify(mutationMessages.plantEditFailed);
            }
        });
        localPlantEditForm.querySelector('[data-local-plant-delete]')?.addEventListener('click', async (event) => {
            if (!window.confirm(mutationMessages.plantDeleteConfirm)) return;
            const button = event.currentTarget;
            button.disabled = true;
            try {
                await localSync.enqueueDelete('plant', record);
                window.location.assign('/plants');
            } catch {
                button.disabled = false;
                notify(mutationMessages.plantDeleteFailed);
            }
        });
    }).catch(() => {});
}

const localFertilizerEditForm = document.querySelector('[data-local-fertilizer-edit-form]');
if (localFertilizerEditForm) {
    localStoreReady.then(async () => {
        const record = await localStore.getRecord('fertilizer', localFertilizerEditForm.dataset.clientUuid);
        if (!record) {
            window.location.assign('/fertilizers');
            return;
        }
        for (const name of ['name', 'composition', 'application_notes', 'safety_notes']) {
            if (localFertilizerEditForm.elements[name]) localFertilizerEditForm.elements[name].value = record.payload?.[name] || '';
        }
        if (localFertilizerEditForm.elements.is_depleted) localFertilizerEditForm.elements.is_depleted.value = record.payload?.is_depleted ? '1' : '0';
        localFertilizerEditForm.addEventListener('submit', async (event) => {
            event.preventDefault();
            const button = localFertilizerEditForm.querySelector('button[type="submit"]');
            button.disabled = true;
            try {
                await localSync.enqueueFertilizer(localFertilizerEditForm);
                window.location.assign('/fertilizers');
            } catch {
                button.disabled = false;
                notify(mutationMessages.fertilizerEditFailed);
            }
        });
        localFertilizerEditForm.querySelector('[data-local-fertilizer-delete]')?.addEventListener('click', async (event) => {
            if (!window.confirm(messages.removeConfirm)) return;
            const button = event.currentTarget;
            button.disabled = true;
            try {
                await localSync.enqueueDelete('fertilizer', record);
                window.location.assign('/inventory');
            } catch {
                button.disabled = false;
                notify(messages.fertilizerDeleteFailed);
            }
        });
    }).catch(() => {});
}

document.addEventListener('submit', async (event) => {
    const form = event.target.closest('[data-local-care-rule-form]');
    if (!form) return;
    event.preventDefault();
    const editor = form.closest('[data-local-plant-editor]');
    const plantClientUuid = form.dataset.plantClientUuid || editor?.dataset.localPlantClientUuid;
    const button = form.querySelector('button[type="submit"]');
    if (button) button.disabled = true;
    try {
        await localStoreReady;
        form.dataset.plantClientUuid = plantClientUuid;
        const mutation = careRuleMutationFromForm(form);
        const preferences = deserializeLocalPreferences(await localStore.getMeta(LOCAL_PREFERENCES_KEY));
        const maxEnd = mutation.start_date ? addDays(mutation.start_date, Math.max(1, Number(preferences.schedule_horizon_days || 365)) - 1) : null;
        if (mutation.start_date && mutation.end_date && maxEnd && mutation.end_date > maxEnd) throw new Error(mutationMessages.planRangeExceeded);
        await localSync.enqueueCareRule(form);
        const rules = (await localStore.listRecords('care_rule'))
            .filter((item) => item.payload?.plant_client_uuid === plantClientUuid)
            .map((item) => item.payload || {});
        const relations = (await localStore.listRecords('plant_fertilizer')).filter((item) => item.payload?.plant_client_uuid === plantClientUuid);
        const fertilizers = (await localStore.listRecords('fertilizer')).filter((item) => item.payload?.category === 'soil' || relations.some((relation) => relation.payload?.fertilizer_client_uuid === item.clientUuid || String(relation.payload?.fertilizer_id || '') === String(item.payload?.id || '')));
        renderLocalCareRules(editor, rules, plantClientUuid, fertilizers, preferences);
        notify(mutationMessages.planSaved);
    } catch {
        if (button) button.disabled = false;
        notify(mutationMessages.planSaveFailed);
    }
});

document.addEventListener('click', async (event) => {
    const button = event.target.closest('[data-local-care-rule-delete]');
    if (!button) return;
    if (!window.confirm(mutationMessages.planDeleteConfirm)) return;
    const editor = button.closest('[data-local-plant-editor]');
    const plantClientUuid = editor?.dataset.localPlantClientUuid;
    const form = document.createElement('form');
    form.dataset.clientUuid = button.dataset.localCareRuleDelete;
    form.dataset.plantClientUuid = plantClientUuid;
    const method = document.createElement('input');
    method.name = '_method';
    method.value = 'DELETE';
    form.append(method);
    button.disabled = true;
    try {
        await localStoreReady;
        await localSync.enqueueCareRule(form);
        const rules = (await localStore.listRecords('care_rule'))
            .filter((item) => item.payload?.plant_client_uuid === plantClientUuid)
            .map((item) => item.payload || {});
        const preferences = deserializeLocalPreferences(await localStore.getMeta(LOCAL_PREFERENCES_KEY));
        const relations = (await localStore.listRecords('plant_fertilizer')).filter((item) => item.payload?.plant_client_uuid === plantClientUuid);
        const fertilizers = (await localStore.listRecords('fertilizer')).filter((item) => item.payload?.category === 'soil' || relations.some((relation) => relation.payload?.fertilizer_client_uuid === item.clientUuid || String(relation.payload?.fertilizer_id || '') === String(item.payload?.id || '')));
        renderLocalCareRules(editor, rules, plantClientUuid, fertilizers, preferences);
        notify(mutationMessages.planDeleted);
    } catch {
        button.disabled = false;
        notify(mutationMessages.planDeleteFailed);
    }
});

if (onboardingEnabled) {
    const openTour = () => mountInteractiveTour({
        store: localStore,
        locale: document.documentElement.lang,
    });
    const openPlantSelection = () => mountPlantSelection({
        store: localStore,
        sync: localSync,
        dialog: document.querySelector('#first-run-plants-dialog'),
        form: document.querySelector('#first-run-plants-form'),
        optionsContainer: document.querySelector('[data-first-run-plant-options]'),
        status: document.querySelector('[data-first-run-plants-status]'),
        error: document.querySelector('#first-run-plants-error'),
        saveButton: document.querySelector('[data-first-run-plants-save]'),
        skipButton: document.querySelector('[data-first-run-plants-skip]'),
        locale: document.documentElement.lang,
        onComplete: () => {
            hydrateLocalPage(localStore, document.querySelector('[data-local-app-page]'), localSync);
            openTour();
        },
    });

    localStoreReady.then(async () => {
        const settingsShown = await mountInitialSettings({
            store: localStore,
            dialog: document.querySelector('#first-run-settings-dialog'),
            form: document.querySelector('#first-run-settings-form'),
            error: document.querySelector('#first-run-settings-error'),
            locale: document.documentElement.lang,
            onComplete: ({ locale, calendar_type: calendarType }) => {
                document.body.dataset.calendarType = calendarType;
                if (document.documentElement.lang !== locale) {
                    window.location.assign(`${window.location.pathname}?lang=${encodeURIComponent(locale)}`);
                    return;
                }
                openPlantSelection();
            },
        });
        if (!settingsShown) {
            const plantsShown = await openPlantSelection();
            if (!plantsShown) await openTour();
        }
    }).catch(() => {});
}

document.querySelectorAll('form[data-offline-mutation="care_task"]').forEach((form) => {
    form.addEventListener('submit', async (event) => {
        // Authenticated online forms must use the server endpoint directly. The
        // local outbox is only the fallback for offline/local workspaces.
        if (isAuthenticated && navigator.onLine) return;
        event.preventDefault();
        try {
            await localStoreReady;
            await localSync.enqueueTask(form);
            form.closest('article')?.querySelector('[data-task-status]')?.replaceChildren(messages.queuedStatus);
            const actionDialog = form.closest('dialog');
            form.remove();
            actionDialog?.close();
            if (navigator.onLine && isAuthenticated && syncConsentGranted) await localSync.flush();
            await refreshQueueStatus();
            notify(messages.queued);
        } catch {
            notify(mutationMessages.localSaveFailed);
        }
    });
});

document.querySelectorAll('form[data-offline-mutation="user_setting"]').forEach((form) => {
    form.addEventListener('submit', async (event) => {
        if (isAuthenticated && navigator.onLine) return;
        event.preventDefault();
        try {
            await localStoreReady;
            await localSync.enqueueSettings(form);
            const preferences = {
                locale: form.elements.locale?.value || document.documentElement.lang || 'fa',
                calendar_type: form.elements.calendar_type?.value || document.body.dataset.calendarType || 'solar_hijri',
                week_start: form.elements.week_start?.value || 'saturday',
                timezone: form.elements.timezone?.value || 'Asia/Tehran',
                schedule_horizon_days: Number(form.elements.schedule_horizon_days?.value || 365),
                warm_months: [...form.querySelectorAll('[name="warm_months[]"]:checked')].map((input) => Number(input.value)),
                cold_months: Array.from({ length: 12 }, (_, index) => index + 1).filter((month) => !form.querySelector(`[name="warm_months[]"][value="${month}"]`)?.checked),
                care_plan_warning_enabled: Boolean(form.querySelector('[name="care_plan_warning_enabled"][type="checkbox"]')?.checked),
            };
            await localStore.setMeta(LOCAL_PREFERENCES_KEY, serializeLocalPreferences(preferences));
            document.body.dataset.calendarType = preferences.calendar_type;
            window.dispatchEvent(new CustomEvent('plantcare:local-preferences', { detail: preferences }));
            const dateNode = document.querySelector('[data-dashboard-date]');
            if (dateNode?.dataset.isoDate) {
                const calendar = preferences.calendar_type === 'gregorian' ? 'gregory' : preferences.calendar_type === 'lunar_hijri' ? 'islamic' : 'persian';
                const parts = new Intl.DateTimeFormat(`en-u-ca-${calendar}-nu-latn`, { timeZone: preferences.timezone, year: 'numeric', month: '2-digit', day: '2-digit' }).formatToParts(new Date(`${dateNode.dataset.isoDate}T12:00:00Z`));
                const values = Object.fromEntries(parts.map((part) => [part.type, part.value]));
                dateNode.textContent = `${values.year}-${values.month}-${values.day}`;
            }
            if (navigator.onLine && isAuthenticated && syncConsentGranted) await localSync.flush();
            await refreshQueueStatus();
            if (!isAuthenticated && preferences.locale !== document.documentElement.lang) {
                window.location.assign(`${window.location.pathname}?lang=${encodeURIComponent(preferences.locale)}`);
                return;
            }
            notify(messages.queued);
        } catch {
            notify(mutationMessages.settingsSaveFailed);
        }
    });
});

document.addEventListener('click', async (event) => {
    const button = event.target.closest('[data-local-catalog-plant]');
    if (!button) return;
    event.preventDefault();
    if (button.dataset.localAdding === 'true') return;
    button.dataset.localAdding = 'true';
    button.disabled = true;
    button.textContent = '…';
    try {
        await localStoreReady;
        const searchName = button.dataset.catalogPlantName || button.closest('article')?.querySelector('h2')?.textContent?.trim() || '';
        const response = await fetch(`/api/v1/catalog/plants?search=${encodeURIComponent(searchName)}`, { headers: { Accept: 'application/json' } });
        if (!response.ok) throw new Error('catalog request failed');
        const responseData = await response.json();
        const option = (Array.isArray(responseData) ? responseData : [responseData]).find((item) => String(item.id) === String(button.dataset.localCatalogPlant));
        if (!option) throw new Error('catalog plant not found');
        await localSync.enqueueCatalogPlant(option);
        if (navigator.onLine && isAuthenticated && syncConsentGranted) await localSync.flush();
        button.textContent = '✓';
        button.setAttribute('aria-label', mutationMessages.added);
        await refreshQueueStatus();
    } catch {
        delete button.dataset.localAdding;
        button.disabled = false;
        button.textContent = '+';
        notify(mutationMessages.addPlantFailed);
    }
});

document.querySelector('#guest-catalog-plant-form')?.addEventListener('submit', async (event) => {
    event.preventDefault();
    const form = event.currentTarget;
    const dialog = form.closest('[data-local-dialog]');
    const button = document.querySelector(`[data-local-catalog-plant="${dialog.dataset.sourceButton}"]`);
    if (!button) return;
    button.disabled = true;
    try {
        await localStoreReady;
        const response = await fetch(`/api/v1/catalog/plants?search=${encodeURIComponent(button.dataset.catalogPlantName || '')}`, { headers: { Accept: 'application/json' } });
        if (!response.ok) throw new Error('catalog request failed');
        const responseData = await response.json();
        const option = (Array.isArray(responseData) ? responseData : [responseData]).find((item) => String(item.id) === String(form.elements.catalog_id.value));
        if (!option) throw new Error('catalog plant not found');
        await localSync.enqueueCatalogPlant(option);
        if (navigator.onLine && isAuthenticated && syncConsentGranted) await localSync.flush();
        button.textContent = '✓';
        button.setAttribute('aria-label', mutationMessages.added);
        dialog.classList.add('hidden');
        dialog.classList.remove('flex');
        await refreshQueueStatus();
    } catch {
        button.disabled = false;
        notify(mutationMessages.addPlantFailed);
    }
});

document.addEventListener('click', async (event) => {
    const button = event.target.closest('[data-local-catalog-fertilizer]');
    if (!button) return;
    event.preventDefault();
    button.disabled = true;
    try {
        await localStoreReady;
        await localSync.enqueueCatalogFertilizer({
            name: button.dataset.catalogFertilizerName,
            composition: button.dataset.catalogFertilizerComposition,
            application_notes: button.dataset.catalogFertilizerApplication,
            safety_notes: button.dataset.catalogFertilizerSafety,
        });
        if (navigator.onLine && isAuthenticated && syncConsentGranted) await localSync.flush();
        button.textContent = '✓';
        button.setAttribute('aria-label', mutationMessages.added);
        await refreshQueueStatus();
    } catch {
        button.disabled = false;
        notify(mutationMessages.addFertilizerFailed);
    }
});

document.addEventListener('click', async (event) => {
    const button = event.target.closest('[data-local-catalog-growing-medium]');
    if (!button) return;
    event.preventDefault();
    button.disabled = true;
    try {
        await localStoreReady;
        await localSync.enqueueCatalogGrowingMedium({
            name: button.dataset.catalogGrowingMediumName,
            item_type: button.dataset.catalogGrowingMediumType,
            composition: button.dataset.catalogGrowingMediumComposition,
            ph: button.dataset.catalogGrowingMediumPh,
            drainage: button.dataset.catalogGrowingMediumDrainage,
            notes: button.dataset.catalogGrowingMediumNotes,
        });
        if (navigator.onLine && isAuthenticated && syncConsentGranted) await localSync.flush();
        button.textContent = '✓';
        button.setAttribute('aria-label', messages.itemAdded);
        notify(messages.growingMediumAdded);
        await refreshQueueStatus();
    } catch {
        button.disabled = false;
        notify(messages.growingMediumAddFailed);
    }
});

document.querySelectorAll('form[data-offline-mutation="plant"]:not([data-local-plant-edit-form])').forEach((form) => {
    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        let plantMutation;
        try {
            await localStoreReady;
            await prepareLocalImage(form);
            plantMutation = await localSync.enqueuePlant(form);
            await localSync.enqueuePlantFertilizers(form, plantMutation);
        } catch (error) {
            console.error('Plant local save failed', error);
            notify(mutationMessages.plantSaveFailed);
            return;
        }

        form.reset();
        const dialog = form.closest('[data-local-dialog]');
        dialog?.classList.add('hidden');
        dialog?.classList.remove('flex');

        try {
            await hydrateLocalPage(localStore, document.querySelector('[data-local-app-page]'), localSync);
            await refreshQueueStatus();
        } catch (error) {
            console.error('Plant local view refresh failed', error);
        }

        if (navigator.onLine && isAuthenticated && syncConsentGranted) {
            try {
                const pushed = await localSync.flush();
                notify(pushed > 0 ? messages.synced : messages.queued);
            } catch (error) {
                console.error('Plant sync failed', error);
                notify(messages.syncFailed);
                scheduleSyncRetry();
            }
            return;
        }

        notify(messages.queued);
    });
});

document.querySelectorAll('form[data-offline-mutation="fertilizer"]').forEach((form) => {
    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        try {
            await localStoreReady;
            await localSync.enqueueFertilizer(form);
            if (form.hasAttribute('data-local-inventory-form')) {
                window.location.assign('/inventory');
                return;
            }
            if (navigator.onLine && isAuthenticated && syncConsentGranted) await localSync.flush();
            await hydrateLocalPage(localStore, document.querySelector('[data-local-app-page]'), localSync);
            await refreshQueueStatus();
            notify(messages.queued);
        } catch {
            notify(mutationMessages.fertilizerSaveFailed);
        }
    });
});

Array.from(document.querySelectorAll('form[action*="/care-rules"][method="POST"]'))
    .filter((form) => !form.querySelector('input[name="_method"][value="DELETE"]'))
    .forEach((form) => {
    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        try {
            await localStoreReady;
            await localSync.enqueueCareRule(form);
            if (navigator.onLine && isAuthenticated && syncConsentGranted) await localSync.flush();
            await refreshQueueStatus();
            notify(messages.queued);
        } catch {
            notify(mutationMessages.carePlanSaveFailed);
        }
    });
});

document.querySelectorAll('form[action*="/care-rules"] input[name="_method"][value="DELETE"]').forEach((methodInput) => {
    const form = methodInput.closest('form');
    form?.addEventListener('submit', async (event) => {
        event.preventDefault();
        try {
            await localStoreReady;
            await localSync.enqueueCareRule(form);
            if (navigator.onLine && isAuthenticated && syncConsentGranted) await localSync.flush();
            form.closest('li')?.remove();
            await refreshQueueStatus();
            notify(messages.queued);
        } catch {
            notify(mutationMessages.carePlanDeleteFailed);
        }
    });
});

window.addEventListener('online', async () => {
    if (!localSync || !isAuthenticated) return;
    setLocalStoreStatus(messages.syncing, 'rounded-full bg-sky-100 px-2 py-1 text-xs text-sky-800 sm:inline-flex');
    try {
        await localSync.syncAccount();
        syncRetryDelay = 2_000;
        if (syncRetryTimer) {
            clearTimeout(syncRetryTimer);
            syncRetryTimer = null;
        }
        setLocalStoreStatus(messages.synced, 'rounded-full bg-emerald-100 px-2 py-1 text-xs text-emerald-800 sm:inline-flex');
        await refreshQueueStatus();
        notify(messages.synced);
    } catch {
        setLocalStoreStatus(messages.syncFailed, 'rounded-full bg-amber-100 px-2 py-1 text-xs text-amber-800 sm:inline-flex');
        syncRetryDelay = 2_000;
        scheduleSyncRetry();
    }
});
const connectionStatus = document.querySelector('#connection-status');
const updateConnectionStatus = () => {
    if (!connectionStatus) return;
    connectionStatus.textContent = navigator.onLine ? messages.online : messages.offline;
    connectionStatus.className = navigator.onLine
        ? 'rounded-full bg-emerald-100 px-2 py-1 text-xs text-emerald-800 sm:inline-flex'
        : 'rounded-full bg-amber-100 px-2 py-1 text-xs text-amber-800 sm:inline-flex';
};
window.addEventListener('online', updateConnectionStatus);
window.addEventListener('offline', updateConnectionStatus);
updateConnectionStatus();

window.addEventListener('beforeinstallprompt', (event) => {
    event.preventDefault();
    installPrompt = event;
    document.querySelector('#install-app')?.classList.remove('hidden');
});
document.querySelector('#install-app')?.addEventListener('click', async () => {
    if (!installPrompt) return;
    installPrompt.prompt();
    await installPrompt.userChoice;
    installPrompt = null;
    document.querySelector('#install-app')?.classList.add('hidden');
});
window.addEventListener('appinstalled', () => document.querySelector('#install-app')?.classList.add('hidden'));
if ('serviceWorker' in navigator) {
    window.addEventListener('load', () => navigator.serviceWorker.register(`/sw.js?v=${encodeURIComponent(APP_VERSION)}`));
}
