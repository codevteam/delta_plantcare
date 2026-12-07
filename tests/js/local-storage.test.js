import test from 'node:test';
import assert from 'node:assert/strict';
import { readFileSync, readdirSync } from 'node:fs';
import { fileURLToPath } from 'node:url';

import { LocalStore } from '../../resources/js/local-store.js';
import { deserializeInitialSettings, getInteractiveTourSteps, serializeInitialSettings, TOUR_KEY } from '../../resources/js/onboarding.js';
import { bootstrapSnapshotRecords, careRuleMutationFromForm, fertilizerMutationFromForm, LocalSyncCoordinator, plantFertilizerMutationsFromForm, plantMutationFromForm, settingsMutationFromForm, syncConsentDecision, taskMutationFromForm } from '../../resources/js/local-sync.js';
import { applyCarePlanWarningPreference, applyGuestPreferencesToBody, defaultLocalPreferences, deserializeLocalPreferences, isLocalPreferenceEnabled, serializeLocalPreferences } from '../../resources/js/local-preferences.js';
import { resolveGuestLocaleRedirect } from '../../resources/js/locale-routing.js';
import { SyncOutbox } from '../../resources/js/sync-outbox.js';
import { buildLocalCareEvents, careActionBadgeClass, careActionLabel, localDashboardDate, localDashboardTaskSummary, localDashboardTasksForDate, localTaskStatusDotClass, localizeGeneratedCareNote, orphanedLocalCareRecords, saveLocalTaskAction, taskVisualStatus } from '../../resources/js/local-app.js';
import { uiMessages } from '../../resources/js/ui-messages.js';
import { clientConsentMessages, clientMutationMessages, clientRuntimeMessages } from '../../resources/js/client-messages.js';
import { taskStatusDotClass, taskStatusFromLabel } from '../../resources/js/task-status.js';
import { calendarEventsForDate, mergeCalendarEvents } from '../../resources/js/calendar-events.js';
import { calendarDateIsoAtTimezone, calendarIsoDate, dateFromCalendarIso } from '../../resources/js/calendar-dates.js';

test('guest dashboard and calendar share canonical date events and task summaries', () => {
    const events = [
        { start: '2026-11-24', taskClientUuid: 'water-open', careRuleClientUuid: 'rule-water', clientUuid: 'task-water', taskType: 'watering', status: 'pending' },
        { start: '2026-11-24', taskClientUuid: 'water-rejected', taskType: 'watering', status: 'rejected' },
        { start: '2026-11-24', taskClientUuid: 'water-done', taskType: 'watering', status: 'completed' },
        { start: '2026-11-24', taskClientUuid: 'feed-open', taskType: 'fertilizing', status: 'pending' },
        { start: '2026-11-25', taskClientUuid: 'tomorrow', taskType: 'watering', status: 'pending' },
    ];
    const calendarDay = calendarEventsForDate(events, '2026-11-24');
    const dashboardDay = localDashboardTasksForDate(events, '2026-11-24');
    const deepLinkedTask = localDashboardTasksForDate(events, '2026-11-24', 'water-open');
    const summary = localDashboardTaskSummary(dashboardDay);
    const localAppSource = readFileSync(fileURLToPath(new URL('../../resources/js/local-app.js', import.meta.url)), 'utf8');
    const calendarSource = readFileSync(fileURLToPath(new URL('../../resources/js/calendar.js', import.meta.url)), 'utf8');

    assert.deepEqual(dashboardDay.map((event) => event.taskClientUuid), calendarDay.map((event) => event.taskClientUuid));
    assert.deepEqual(deepLinkedTask.map((event) => event.taskClientUuid), ['water-open']);
    assert.deepEqual(summary, { total: 4, completed: 1 });
    assert.match(localAppSource, /localDashboardTasksForDate\(events, requestedDate, requestedTask\)/);
    assert.match(calendarSource, /calendarEventsForDate\(events, iso\(date\)\)/);
});

test('hydrated guest records produce matching dashboard and calendar occurrences with exact task links', () => {
    const records = [
        { entityType: 'plant', clientUuid: 'plant-parity', payload: { name: 'Ficus' } },
        { entityType: 'care_rule', clientUuid: 'rule-water', payload: { plant_client_uuid: 'plant-parity', task_type: 'watering', interval_days_warm: 7, interval_days_cold: 7, start_date: '2026-12-07', is_active: true } },
        { entityType: 'care_rule', clientUuid: 'rule-feed', payload: { plant_client_uuid: 'plant-parity', task_type: 'fertilizing', interval_days_warm: 14, interval_days_cold: 14, start_date: '2026-12-07', is_active: true } },
        { entityType: 'care_rule', clientUuid: 'rule-repot', payload: { plant_client_uuid: 'plant-parity', task_type: 'repotting', interval_days_warm: 30, interval_days_cold: 30, start_date: '2026-12-07', is_active: true } },
        { entityType: 'care_task', clientUuid: 'task-feed-complete', payload: { client_uuid: 'task-feed-complete', care_rule_client_uuid: 'rule-feed', scheduled_due_date: '2026-12-07', due_date: '2026-12-07', status: 'completed' } },
        { entityType: 'care_task', clientUuid: 'task-repot-rejected', payload: { client_uuid: 'task-repot-rejected', care_rule_client_uuid: 'rule-repot', scheduled_due_date: '2026-12-07', due_date: '2026-12-07', status: 'rejected' } },
    ];
    const preferences = { timezone: 'Asia/Tehran', calendar_type: 'gregorian', schedule_horizon_days: 7, warm_months: [1, 2, 3, 4, 5, 6], cold_months: [7, 8, 9, 10, 11, 12] };
    const events = buildLocalCareEvents(records, preferences, new Date('2026-12-06T22:30:00.000Z'));
    const date = localDashboardDate(null, '2026-12-06', preferences.timezone, new Date('2026-12-06T22:30:00.000Z'));
    const dashboardDay = localDashboardTasksForDate(events, date);
    const calendarDay = calendarEventsForDate(events, date);

    assert.equal(date, '2026-12-07');
    assert.deepEqual(dashboardDay.map((event) => event.taskClientUuid), calendarDay.map((event) => event.taskClientUuid));
    assert.deepEqual(localDashboardTaskSummary(dashboardDay), { total: 3, completed: 1 });
    assert.deepEqual(localDashboardTasksForDate(events, date, 'task-repot-rejected').map((event) => event.taskClientUuid), ['task-repot-rejected']);
});

test('calendar cursor date follows the selected workspace timezone across midnight', () => {
    const instant = new Date('2026-12-06T22:30:00.000Z');
    const calendarSource = readFileSync(fileURLToPath(new URL('../../resources/js/calendar.js', import.meta.url)), 'utf8');

    assert.equal(calendarDateIsoAtTimezone(instant, 'Asia/Tehran'), '2026-12-07');
    assert.equal(calendarDateIsoAtTimezone(instant, 'America/Los_Angeles'), '2026-12-06');
    assert.equal(calendarIsoDate(dateFromCalendarIso('2026-12-07')), '2026-12-07');
    assert.match(calendarSource, /dateFromCalendarIso\(calendarDateIsoAtTimezone\(new Date\(\), calendarElement\.dataset\.timezone\)\)/);
    assert.match(calendarSource, /const calendarTodayIso = \(\) => calendarDateIsoAtTimezone\(new Date\(\), calendarElement\.dataset\.timezone\)/);
});

test('guest dashboard uses the saved timezone date before the server default date', () => {
    const now = new Date('2026-12-06T22:30:00.000Z');

    assert.equal(localDashboardDate(null, '2026-12-06', 'Asia/Tehran', now), '2026-12-07');
    assert.equal(localDashboardDate('2026-11-24', '2026-12-06', 'Asia/Tehran', now), '2026-11-24');
    assert.equal(localDashboardDate(null, '2026-12-06', 'America/Los_Angeles', now), '2026-12-06');
});

test('task status colors use one semantic token map across dashboard and calendar', () => {
    assert.equal(taskStatusDotClass('active'), 'bg-emerald-500');
    assert.equal(taskStatusDotClass('overdue'), 'bg-rose-500');
    assert.equal(taskStatusDotClass('postponed'), 'bg-amber-400');
    assert.equal(taskStatusDotClass('completed'), 'bg-stone-400');

    const calendarSource = readFileSync(fileURLToPath(new URL('../../resources/js/calendar.js', import.meta.url)), 'utf8');
    const appSource = readFileSync(fileURLToPath(new URL('../../resources/js/app.js', import.meta.url)), 'utf8');
    assert.match(calendarSource, /taskStatusDotClass/);
    assert.match(calendarSource, /calendarElement\.dataset\.timezone/);
    assert.match(appSource, /taskStatusDotClass/);

    const calendarView = readFileSync(fileURLToPath(new URL('../../resources/views/calendar.blade.php', import.meta.url)), 'utf8');
    assert.match(calendarView, /calendar\.active_hint/);
    assert.match(calendarView, /calendar\.overdue_hint/);
    assert.match(calendarView, /calendar\.postponed_hint/);
    assert.match(calendarView, /calendar\.completed_hint/);
    assert.match(calendarView, /grid-cols-4 gap-2 text-xs/);
    assert.match(calendarView, /whitespace-nowrap/);
    assert.doesNotMatch(calendarView, /سبز ·|قرمز ·|زرد ·|خاکستری ·/);
    const layoutView = readFileSync(fileURLToPath(new URL('../../resources/views/layouts/app.blade.php', import.meta.url)), 'utf8');
    assert.match(layoutView, /\{\{ __\('nav\.greenhouse'\) \}\}/);
    assert.doesNotMatch(layoutView, /data-tour="plants"[^>]*>\{\{ __\('\u06af\u06cc\u0627\u0647\u0627\u0646'/);
});

test('client mutation feedback is translated in every supported locale', () => {
    const keys = Object.keys(clientMutationMessages('fa'));
    for (const locale of ['fa', 'en', 'ar', 'de', 'fr']) {
        const messages = clientMutationMessages(locale);
        for (const key of keys) {
            assert.ok(messages[key], `${locale} is missing client mutation message ${key}`);
            if (locale !== 'fa') assert.notEqual(messages[key], clientMutationMessages('fa')[key], `${locale} has Persian fallback for ${key}`);
        }
    }
});

test('runtime sync and inventory feedback is translated in every supported locale', () => {
    const keys = ['synced', 'syncing', 'syncFailed', 'queued', 'queuedStatus', 'online', 'offline', 'growingMediumAdded', 'growingMediumAddFailed', 'itemAdded', 'removeConfirm', 'fertilizerDeleted', 'fertilizerDeleteFailed'];
    for (const locale of ['fa', 'en', 'ar', 'de', 'fr']) {
        const messages = clientRuntimeMessages(locale);
        for (const key of keys) {
            assert.ok(messages[key], `${locale} is missing runtime message ${key}`);
            if (locale !== 'fa') assert.notEqual(messages[key], clientRuntimeMessages('fa')[key], `${locale} has Persian fallback for ${key}`);
        }
    }
});

test('sync consent dialog copy is translated in every supported locale', () => {
    for (const locale of ['fa', 'en', 'ar', 'de', 'fr']) {
        const messages = clientConsentMessages(locale);
        assert.deepEqual(Object.keys(messages), ['title', 'body', 'merge', 'later']);
        for (const [key, value] of Object.entries(messages)) {
            assert.ok(value, `${locale} is missing sync consent copy ${key}`);
            if (locale !== 'fa') assert.notEqual(value, clientConsentMessages('fa')[key], `${locale} has Persian fallback for ${key}`);
        }
    }
});

test('deferring sync never authorizes an account sync on a later page load', () => {
    assert.equal(syncConsentDecision({ granted: false, deferred: false }), 'prompt');
    assert.equal(syncConsentDecision({ granted: false, deferred: true }), 'defer');
    assert.equal(syncConsentDecision({ granted: true, deferred: false }), 'sync');
    assert.equal(syncConsentDecision({ granted: true, deferred: true }), 'sync');
});

test('task status labels are detected from localized text', () => {
    for (const locale of ['fa', 'en', 'ar', 'de', 'fr']) {
        const labels = uiMessages(locale).taskStatuses;
        for (const status of ['active', 'overdue', 'rejected', 'postponed', 'completed']) {
            assert.equal(taskStatusFromLabel(`• ${labels[status]}`, labels), status, `${locale} ${status}`);
        }
    }
});

test('guest locale reconciliation preserves route state and avoids redirect loops', () => {
    assert.equal(
        resolveGuestLocaleRedirect('http://localhost:18080/settings?tab=seasons#months', 'fa', 'en'),
        'http://localhost:18080/settings?tab=seasons&lang=en#months',
    );
    assert.equal(resolveGuestLocaleRedirect('http://localhost:18080/settings?lang=en', 'fa', 'en'), null);
    assert.equal(resolveGuestLocaleRedirect('http://localhost:18080/settings', 'en', 'en'), null);
    assert.equal(resolveGuestLocaleRedirect('http://localhost:18080/settings', 'fa', 'en', true), null);
    assert.equal(resolveGuestLocaleRedirect('http://localhost:18080/settings', 'fa', 'unsupported'), null);

    const appSource = readFileSync(fileURLToPath(new URL('../../resources/js/app.js', import.meta.url)), 'utf8');
    assert.match(appSource, /resolveGuestLocaleRedirect\(window\.location\.href/);
    assert.match(appSource, /window\.location\.replace\(localeRedirect\)/);
});

test('settings helper and application-generated care copy have translations in every locale', () => {
    const keys = [
        'نمایش هشدار در فهرست گیاهان و بازکردن مودال پیشنهاد ثبت برنامه.',
        'برنامه اولیه کتابخانه؛ رطوبت واقعی خاک را بررسی کنید.',
        'فقط طبق برچسب کود و در زمان رشد مصرف شود.',
        'گیاهی گرمسیری؛ نور روشن و غیرمستقیم، بستر هواخور و رطوبت پایدار برای رشد بهتر لازم دارد. از آبیاری غرقابی و باد سرد پرهیز کنید.',
        'راهنمای اولیه؛ نیاز نوری، رطوبت خاک و شرایط واقعی گیاه را بررسی کنید.',
        'برنامه‌های مراقبت را با فایل CSV خروجی بگیرید یا از یک فایل قبلی وارد کنید.',
    ];

    for (const locale of ['fa', 'en', 'ar', 'de', 'fr']) {
        const dictionary = JSON.parse(readFileSync(fileURLToPath(new URL(`../../resources/lang/${locale}.json`, import.meta.url)), 'utf8'));
        for (const key of keys) {
            assert.ok(dictionary[key], `${locale} is missing ${key}`);
            if (locale !== 'fa') assert.notEqual(dictionary[key], key, `${locale} still falls back to Persian for ${key}`);
        }
    }

    for (const locale of ['fa', 'en', 'ar', 'de', 'fr']) {
        const messages = uiMessages(locale);
        assert.ok(messages.generatedCareNotes.starterWatering, `${locale} is missing generated watering copy`);
        assert.ok(messages.generatedCareNotes.starterFertilizer, `${locale} is missing generated fertilizer copy`);
        if (locale !== 'fa') {
            assert.notEqual(messages.generatedCareNotes.starterWatering, uiMessages('fa').generatedCareNotes.starterWatering);
            assert.notEqual(messages.generatedCareNotes.starterFertilizer, uiMessages('fa').generatedCareNotes.starterFertilizer);
        }
        assert.equal(localizeGeneratedCareNote(uiMessages('fa').generatedCareNotes.starterWatering, locale), messages.generatedCareNotes.starterWatering);
    }
    assert.equal(localizeGeneratedCareNote('A personal note written by the user.', 'fr'), 'A personal note written by the user.');

    const careView = readFileSync(fileURLToPath(new URL('../../resources/views/care-rules/index.blade.php', import.meta.url)), 'utf8');
    assert.match(careView, /\? __\(\$plant->notes\)/);
    const dashboardView = readFileSync(fileURLToPath(new URL('../../resources/views/dashboard/index.blade.php', import.meta.url)), 'utf8');
    assert.match(dashboardView, /__\(str_replace\(/);
    const localApp = readFileSync(fileURLToPath(new URL('../../resources/js/local-app.js', import.meta.url)), 'utf8');
    assert.match(localApp, /generatedCareNotes/);
});

test('curated growing media is translated for display in every supported locale', () => {
    const catalogCopy = [
        'بستر برگ‌پوسیده', 'برگ‌های پوسیده و مواد آلی', 'آلی', 'متوسط', '۶ تا ۷',
        'بستر کاکتوس', 'ماسه، پرلیت و مواد آلی کم', 'سبک و معدنی', 'سریع',
        'کوکوپیت و پرلیت', 'بدون خاک', '۵٫۵ تا ۶٫۵',
        'برای گیاهان آپارتمانی با نیاز عمومی', 'برای گیاهان گوشتی و کاکتوس‌ها', 'بستر سبک با نیاز به تغذیه مکمل',
    ];

    for (const locale of ['fa', 'en', 'ar', 'de', 'fr']) {
        const dictionary = JSON.parse(readFileSync(fileURLToPath(new URL(`../../resources/lang/${locale}.json`, import.meta.url)), 'utf8'));
        for (const key of catalogCopy) {
            assert.ok(dictionary[key], `${locale} is missing curated catalog copy: ${key}`);
            if (locale !== 'fa' && !(locale === 'ar' && key === 'متوسط')) {
                assert.notEqual(dictionary[key], key, `${locale} still falls back to Persian: ${key}`);
            }
        }
    }

    const list = readFileSync(fileURLToPath(new URL('../../resources/views/catalog-soils.blade.php', import.meta.url)), 'utf8');
    const detail = readFileSync(fileURLToPath(new URL('../../resources/views/catalog-soil-show.blade.php', import.meta.url)), 'utf8');
    assert.match(list, /__\(\$soil->name\)/);
    assert.match(list, /__\(\$soil->composition\)/);
    assert.match(list, /__\(\$soil->drainage\)/);
    assert.match(detail, /__\(\$soil->name\)/);
    assert.match(detail, /__\(\$soil->composition/);
    assert.match(detail, /__\(\$soil->notes/);
});

test('curated plant and fertilizer catalog values use display-only translation lookup', () => {
    const views = [
        ['catalog-plant-items.blade.php', ['$plant->name']],
        ['catalog-plant-show.blade.php', ['$plant->name', '$plant->notes', '$value']],
        ['catalog-fertilizer-items.blade.php', ['$fertilizer->composition']],
        ['catalog-fertilizer-show.blade.php', ['$fertilizer->composition', '$value']],
    ];

    for (const [viewName, values] of views) {
        const view = readFileSync(fileURLToPath(new URL(`../../resources/views/${viewName}`, import.meta.url)), 'utf8');
        for (const value of values) assert.ok(view.includes(`__(${value})`), `${viewName} does not translate ${value} for display`);
    }

    const plantItems = readFileSync(fileURLToPath(new URL('../../resources/views/catalog-plant-items.blade.php', import.meta.url)), 'utf8');
    const fertilizerItems = readFileSync(fileURLToPath(new URL('../../resources/views/catalog-fertilizer-items.blade.php', import.meta.url)), 'utf8');
    const fertilizerDetail = readFileSync(fileURLToPath(new URL('../../resources/views/catalog-fertilizer-show.blade.php', import.meta.url)), 'utf8');
    assert.match(plantItems, /data-catalog-plant-name="\{\{ \$plant->name \}\}"/);
    assert.match(fertilizerItems, /data-catalog-fertilizer-composition="\{\{ \$fertilizer->composition \}\}"/);
    assert.match(fertilizerItems, /__\('کود'\).*__\(.*Str::after\(\$fertilizer->name/s);
    assert.match(fertilizerDetail, /__\('کود'\).*__\(.*Str::after\(\$fertilizer->name/s);

    const catalogPlantNames = ['پتوس', 'سانسوریا', 'زاموفیلیا', 'فیکوس الاستیکا', 'برگ انجیری', 'اسپاتی‌فیلوم', 'آگلونما', 'کاکتوس کریسمس'];
    const catalogCopy = [
        'گونهٔ ثبت‌شده؛ نام علمی را با برچسب نهال یا منبع گیاه تطبیق دهید',
        'طبق برچسب سازنده',
        'مقدار و زمان مصرف را فقط بر اساس برچسب محصول و آزمون خاک تعیین کنید.',
        'دور از دسترس کودک و حیوان خانگی نگهداری شود.',
        'فصل رشد یا زمان نیاز واقعی گیاه؛ در زمستان و نور کم مصرف کاهش یابد',
        'گیاهان گلدانی و باغی مطابق ترکیب و برچسب محصول',
        'فقط طبق برچسب سازنده و ترجیحاً بر اساس آزمون خاک؛ از بیش‌مصرفی پرهیز شود',
        'گیاهی برگ‌زینتی و سازگار با نور متوسط؛ واریته‌های ابلق نور بیشتری می‌خواهند.',
        'متوسط و غیرمستقیم؛ واریته ابلق روشن‌تر',
        'متوسط تا زیاد',
        'خاک سبک با زهکشی خوب',
        'کود کامل متعادل رقیق در فصل رشد',
        'در صورت خوردن مضر است',
    ];
    for (const locale of ['fa', 'en', 'ar', 'de', 'fr']) {
        const dictionary = JSON.parse(readFileSync(fileURLToPath(new URL(`../../resources/lang/${locale}.json`, import.meta.url)), 'utf8'));
        for (const name of catalogPlantNames) {
            assert.ok(dictionary[name], `${locale} is missing the curated plant name: ${name}`);
            if (locale !== 'fa') assert.notEqual(dictionary[name], name, `${locale} still shows the Persian catalog name: ${name}`);
        }
        for (const copy of catalogCopy) {
            assert.ok(dictionary[copy], `${locale} is missing seeded catalog copy: ${copy}`);
            if (locale !== 'fa') assert.notEqual(dictionary[copy], copy, `${locale} still shows Persian catalog copy: ${copy}`);
        }
    }

    const seedMigration = readFileSync(fileURLToPath(new URL('../../database/migrations/2026_11_01_100008_expand_catalog_library.php', import.meta.url)), 'utf8');
    const seededPlants = seedMigration.match(/\$plants\s*=\s*\[([^\]]+)\]/s)?.[1];
    assert.ok(seededPlants, 'Could not read the curated plant names from the seed migration');
    const allSeededPlantNames = [...seededPlants.matchAll(/'([^']+)'/g)].map(([, name]) => name);
    const fertilizerSeed = readFileSync(fileURLToPath(new URL('../../database/migrations/2026_11_01_100008_expand_catalog_library.php', import.meta.url)), 'utf8');
    const curatedCatalogSeed = readFileSync(fileURLToPath(new URL('../../database/migrations/2026_11_02_100009_seed_real_catalog_details.php', import.meta.url)), 'utf8');
    const seededFertilizers = fertilizerSeed.match(/\$fertilizers\s*=\s*\[([^\]]+)\]/s)?.[1];
    assert.ok(seededFertilizers, 'Could not read the curated fertilizer names from the seed migration');
    const fertilizerLabels = [...seededFertilizers.matchAll(/'کود ([^']+)'/g)].map(([, label]) => label).filter(label => !label.startsWith('NPK '));
    for (const locale of ['en', 'ar', 'de', 'fr']) {
        const dictionary = JSON.parse(readFileSync(fileURLToPath(new URL(`../../resources/lang/${locale}.json`, import.meta.url)), 'utf8'));
        for (const name of allSeededPlantNames) {
            assert.ok(dictionary[name], `${locale} is missing the seeded plant name: ${name}`);
            assert.notEqual(dictionary[name], name, `${locale} still shows the Persian seeded plant name: ${name}`);
        }
        for (const label of fertilizerLabels) {
            assert.ok(dictionary[label], `${locale} is missing the seeded fertilizer label: ${label}`);
            assert.notEqual(dictionary[label], label, `${locale} still shows the Persian fertilizer label: ${label}`);
        }
    }

    const profileMigration = readFileSync(fileURLToPath(new URL('../../database/migrations/2026_11_02_100011_complete_legacy_catalog_details.php', import.meta.url)), 'utf8');
    const profileCopy = [...profileMigration.matchAll(/'(?:notes|light|humidity|soil|fertilizer|pet_safety)'\s*=>\s*'([^']+)'/g)].map(([, copy]) => copy);
    const curatedPlantEnd = curatedCatalogSeed.indexOf('];', curatedCatalogSeed.indexOf('$plants = ['));
    const curatedPlantSection = curatedCatalogSeed.slice(curatedCatalogSeed.indexOf('$plants = ['), curatedPlantEnd);
    const specificPlantCopy = [...curatedPlantSection.matchAll(/'(?:notes|light|humidity|soil|fertilizer|pet_safety)'\s*=>\s*'([^']+)'/g)].map(([, copy]) => copy);
    for (const locale of ['en', 'ar', 'de', 'fr']) {
        const dictionary = JSON.parse(readFileSync(fileURLToPath(new URL(`../../resources/lang/${locale}.json`, import.meta.url)), 'utf8'));
        for (const copy of [...profileCopy, ...specificPlantCopy]) {
            assert.ok(dictionary[copy], `${locale} is missing seeded plant profile copy: ${copy}`);
            assert.notEqual(dictionary[copy], copy, `${locale} still shows Persian seeded plant profile copy: ${copy}`);
        }
    }

    const fertilizerDetailsSeed = curatedCatalogSeed;
    const fertilizerCopy = [...fertilizerDetailsSeed.matchAll(/'(?:composition|application_notes|safety_notes|use_period|suitable_for|frequency)'\s*=>\s*'([^']+)'/g)].map(([, copy]) => copy);
    fertilizerCopy.push(...[...fertilizerSeed.matchAll(/'(?:composition|application_notes|safety_notes)'\s*=>\s*'([^']+)'/g)].map(([, copy]) => copy));
    const growingMediumSeed = readFileSync(fileURLToPath(new URL('../../database/migrations/2026_11_18_100001_create_catalog_soils_table.php', import.meta.url)), 'utf8');
    const growingMediumCopy = [...growingMediumSeed.matchAll(/'(?:item_type|composition|ph|drainage|notes)'\s*=>\s*'([^']+)'/g)].map(([, copy]) => copy);
    const mediumRenameMigration = readFileSync(fileURLToPath(new URL('../../database/migrations/2026_11_24_100001_rename_catalog_soils_as_growing_media.php', import.meta.url)), 'utf8');
    const renamedMediumNames = [...mediumRenameMigration.matchAll(/'[^']+'\s*=>\s*'([^']+)'/g)].map(([, name]) => name);
    growingMediumCopy.push(...renamedMediumNames, 'کوکوپیت و پرلیت');
    for (const locale of ['en', 'ar', 'de', 'fr']) {
        const dictionary = JSON.parse(readFileSync(fileURLToPath(new URL(`../../resources/lang/${locale}.json`, import.meta.url)), 'utf8'));
        for (const copy of [...fertilizerCopy, ...growingMediumCopy]) {
            assert.ok(dictionary[copy], `${locale} is missing seeded fertilizer or growing-medium copy: ${copy}`);
            if (!(locale === 'ar' && copy === 'متوسط')) {
                assert.notEqual(dictionary[copy], copy, `${locale} still shows Persian seeded fertilizer or growing-medium copy: ${copy}`);
            }
        }
    }
    const persianDictionary = JSON.parse(readFileSync(fileURLToPath(new URL('../../resources/lang/fa.json', import.meta.url)), 'utf8'));
    for (const label of fertilizerLabels) {
        if (label.includes('خاک')) assert.match(persianDictionary[label] ?? label, /بستر کشت/, `Persian fertilizer label still uses خاک: ${label}`);
    }
    for (const copy of [...profileCopy, ...specificPlantCopy, ...fertilizerCopy, ...growingMediumCopy]) {
        if (!copy.includes('خاک')) continue;
        assert.match(persianDictionary[copy] ?? copy, /بستر کشت|کشت بدون بستر/, `Persian catalog copy still uses the term خاک: ${copy}`);
    }
});

test('plant local save closes and resets its dialog only after the mutation is stored', () => {
    const source = readFileSync(fileURLToPath(new URL('../../resources/js/app.js', import.meta.url)), 'utf8');
    const handler = source.slice(source.indexOf("document.querySelectorAll('form[data-offline-mutation=\"plant\"]"), source.indexOf("document.querySelectorAll('form[data-offline-mutation=\"fertilizer\"]"));

    assert.match(handler, /form\.closest\('\[data-local-dialog\]'\)/);
    assert.match(handler, /dialog\?\.classList\.add\('hidden'\)/);
    assert.match(handler, /form\.reset\(\)/);
    assert.ok(handler.indexOf('await localSync.enqueuePlant(form)') < handler.indexOf('form.reset()'));
    assert.ok(handler.indexOf('form.reset()') < handler.indexOf('await hydrateLocalPage'));
});

test('plant local save success is kept separate from account sync failure', () => {
    const appSource = readFileSync(fileURLToPath(new URL('../../resources/js/app.js', import.meta.url)), 'utf8');
    const start = appSource.indexOf('document.querySelectorAll(\'form[data-offline-mutation="plant"]:not([data-local-plant-edit-form])\')');
    const end = appSource.indexOf('document.querySelectorAll(\'form[data-offline-mutation="fertilizer"]\')', start);
    const handler = appSource.slice(start, end);

    assert.ok(handler.indexOf('form.reset()') < handler.indexOf('await localSync.flush()'));
    assert.match(handler, /catch\s*\(error\)\s*\{[^}]*notify\(mutationMessages\.plantSaveFailed\);\s*return;/s);
    assert.match(handler, /catch\s*\(error\)\s*\{[^}]*notify\(messages\.syncFailed\)/s);
});

test('shared UI styles center native and custom dialogs in the viewport', () => {
    const source = readFileSync(fileURLToPath(new URL('../../resources/css/app.css', import.meta.url)), 'utf8');

    assert.match(source, /dialog\[open\][^{]*\{[^}]*position:\s*fixed[^}]*top:\s*50%[^}]*left:\s*50%[^}]*transform:\s*translate\(-50%, -50%\)/s);
    assert.match(source, /\[role=['\"]dialog['\"]\][^{]*\{[^}]*place-items:\s*center/s);
});

test('calendar combines server and local tasks for authenticated workspaces without duplicates', () => {
    const server = [
        { task_id: 8, client_uuid: 'task-8', start: '2026-11-24', title: 'Canonical task' },
    ];
    const local = [
        { taskClientUuid: 'task-8', clientUuid: 'task-8', start: '2026-11-24', title: 'Local copy' },
        { taskClientUuid: 'rule-2:2026-11-24', careRuleClientUuid: 'rule-2', start: '2026-11-24', title: 'Local only' },
    ];

    assert.deepEqual(mergeCalendarEvents(server, local), [server[0], local[1]]);

    const calendarSource = readFileSync(fileURLToPath(new URL('../../resources/js/calendar.js', import.meta.url)), 'utf8');
    const localEventsHandler = calendarSource.slice(calendarSource.indexOf("window.addEventListener('plantcare:local-events'"), calendarSource.indexOf("window.addEventListener('plantcare:local-preferences'"));
    assert.match(calendarSource, /events = mergeCalendarEvents\(await response\.json\(\), localEvents\)/);
    assert.match(localEventsHandler, /mergeCalendarEvents\(events, localEvents\)/);
    assert.doesNotMatch(localEventsHandler, /dataset\.guestCalendar !== 'true'\) return/);
});

test('every literal Blade translation key exists in all supported JSON locales', () => {
    const walk = (directory) => readdirSync(directory, { withFileTypes: true }).flatMap((entry) => {
        const target = `${directory}/${entry.name}`;
        return entry.isDirectory() ? walk(target) : target.endsWith('.blade.php') ? [target] : [];
    });
    const viewFiles = walk(fileURLToPath(new URL('../../resources/views', import.meta.url)));
    const keys = new Set(viewFiles.flatMap((file) => [...readFileSync(file, 'utf8').matchAll(/__\(\s*['"]([^'"]+)['"]\s*\)/g)].map((match) => match[1]).filter((key) => !key.includes('.'))));

    for (const locale of ['fa', 'en', 'ar', 'de', 'fr']) {
        const dictionary = JSON.parse(readFileSync(fileURLToPath(new URL(`../../resources/lang/${locale}.json`, import.meta.url)), 'utf8'));
        assert.deepEqual([...keys].filter((key) => !(key in dictionary)), [], `${locale} is missing view translations`);
        if (locale !== 'fa') assert.deepEqual([...keys].filter((key) => !(key === 'pH' || (locale === 'ar' && key === 'حذف')) && dictionary[key] === key), [], `${locale} falls back to Persian for view copy`);
    }
});

test('local care form UI has the same translated message shape in all supported languages', () => {
    const shape = (value) => Object.fromEntries(Object.entries(value).map(([key, item]) => [key, item && typeof item === 'object' ? shape(item) : typeof item]));
    const expected = shape(uiMessages('fa'));

    for (const locale of ['en', 'ar', 'de', 'fr']) assert.deepEqual(shape(uiMessages(locale)), expected, `${locale} care UI messages are incomplete`);
});

test('English, German, and French local UI messages never fall back to Persian copy', () => {
    const collectStrings = (value) => Object.values(value).flatMap((item) => item && typeof item === 'object' ? collectStrings(item) : typeof item === 'string' ? [item] : []);
    for (const locale of ['en', 'de', 'fr']) {
        const persianStrings = collectStrings(uiMessages(locale)).filter((value) => /[\u0600-\u06FF]/u.test(value));
        assert.deepEqual(persianStrings, [], `${locale} contains untranslated Persian UI messages`);
    }
});

test('calendar picker closes after a range and on the datepicker overlay', () => {
    const source = readFileSync(fileURLToPath(new URL('../../resources/js/hsanadgol-date-picker.js', import.meta.url)), 'utf8');

    assert.match(source, /show: open\.value/);
    assert.match(source, /autoSubmit: true/);
    assert.match(source, /pdp-overlay/);
    assert.match(source, /onOpen: \(\) => \{ open\.value = true; \}/);
    assert.match(source, /onClose: \(\) => \{ open\.value = false; \}/);
    assert.match(source, /if \(event\.target\.closest\('\.pdp-picker'\)\) return/);
    assert.match(source, /values\.length === 2 && values\.every\(Boolean\)/);
    assert.match(source, /document\.addEventListener\('pointerdown', closeOnOutsidePointerDown, true\)/);
    assert.match(source, /event\.target\.closest\('\.pdp-picker'\)\) return/);
    assert.match(source, /window\.setTimeout\(\(\) => element\.querySelector\('\.pdp-overlay'\)\?\.click\(\), 0\)/);
    assert.match(source, /onSubmit: \(\) => \{ if \(isRange\) open\.value = false; \}/);
    assert.doesNotMatch(source, /event\.target\.closest\('\.pdp-day'\)/);
    assert.doesNotMatch(source, /value\.value\.filter\(Boolean\)\.length === 2/);
});

test('calendar day selection opens the daily view and month cells render status dots', () => {
    const source = readFileSync(fileURLToPath(new URL('../../resources/js/calendar.js', import.meta.url)), 'utf8');

    assert.match(source, /calendarDay/);
    assert.match(source, /mode = 'day'/);
    assert.match(source, /taskStatusDotClass/);
    assert.doesNotMatch(source, /labels\[eventVisualStatus\(event\)\]/);
    assert.match(source, /taskVisualStatus/);
    assert.doesNotMatch(source, /cell\.append\(eventNode\(event\)\)/);
    assert.match(source, /monthBounds/);
    assert.match(source, /weekdayLabels/);
    assert.match(source, /calendarParts/);
    assert.match(source, /cell\.addEventListener\('click'/);
    assert.match(source, /navigateCalendarTarget/);
    assert.match(source, /node\.setAttribute\('role', 'link'\)/);
    assert.match(source, /node\.addEventListener\('keydown'/);
    assert.match(source, /dayButton\.addEventListener\('click'/);
    assert.match(source, /node\.addEventListener\('click'/);
    assert.match(source, /row\.addEventListener\('click'/);
    assert.match(source, /event\.description/);
    assert.match(source, /data-task-status-accordion-item/);
    assert.match(source, /aria-expanded/);
    assert.doesNotMatch(source, /labels\[eventVisualStatus\(event\)\] \|\| labels\.pending} · \$\{displayStart\}/);
    assert.match(source, /eventNode\(event, mode === 'day'\)/);
    assert.doesNotMatch(source, /date_iso=\$\{encodeURIComponent\(event\.start\)\}/);
    assert.match(source, /calendarTaskId/);
    assert.match(source, /calendarTaskClientUuid/);
    assert.match(source, /dashboardUrl/);
    assert.match(source, /task_id/);
    assert.doesNotMatch(source, /labels\[eventVisualStatus\(event\)\] \|\| labels\.pending/);
});

test('task cards show program notes and dashboard cards include the plant image', () => {
    const calendarSource = readFileSync(fileURLToPath(new URL('../../resources/js/calendar.js', import.meta.url)), 'utf8');
    const dashboardView = readFileSync(fileURLToPath(new URL('../../resources/views/dashboard/index.blade.php', import.meta.url)), 'utf8');

    assert.match(calendarSource, /event\.description/);
    assert.doesNotMatch(calendarSource, /labels\[eventVisualStatus\(event\)\]/);
    assert.match(dashboardView, /\$task->plant->image_path/);
    assert.match(dashboardView, /\$task->notes/);
    assert.doesNotMatch(dashboardView, /در انتظار/);
    assert.doesNotMatch(dashboardView, /data-task-status/);
    assert.match(dashboardView, /partials\.calendar-date-input/);
    assert.match(dashboardView, /postpone_reason/);
});

test('daily calendar supports local task actions and related resource names', () => {
    const calendarSource = readFileSync(fileURLToPath(new URL('../../resources/js/calendar.js', import.meta.url)), 'utf8');
    const localSource = readFileSync(fileURLToPath(new URL('../../resources/js/local-app.js', import.meta.url)), 'utf8');
    assert.match(calendarSource, /plantcare:local-task-action/);
    assert.match(calendarSource, /event\.taskClientUuid/);
    assert.match(localSource, /relatedResource/);
    assert.match(localSource, /text\.causeReject/);
    assert.match(localSource, /export const saveLocalTaskAction/);
});

test('plant list care action always uses a single label with a count badge value', () => {
    assert.deepEqual(careActionLabel(0), { label: 'برنامه‌ها', count: 0 });
    assert.deepEqual(careActionLabel(3), { label: 'برنامه‌ها', count: 3 });
    assert.equal(careActionBadgeClass(0), 'bg-rose-700');
    assert.equal(careActionBadgeClass(3), 'bg-emerald-700');
});

test('task cards use semantic status dots', () => {
    assert.equal(localTaskStatusDotClass('active'), 'bg-emerald-500');
    assert.equal(localTaskStatusDotClass('pending'), 'bg-emerald-500');
    assert.equal(localTaskStatusDotClass('completed'), 'bg-stone-400');
    assert.equal(localTaskStatusDotClass('rejected'), 'bg-rose-500');
    assert.equal(localTaskStatusDotClass('postponed', '2026-11-18', '2026-11-17'), 'bg-amber-400');
    assert.equal(taskVisualStatus('pending', '2026-11-18', '2026-11-17'), 'active');
    assert.equal(taskVisualStatus('pending', '2026-11-16', '2026-11-17'), 'overdue');
    assert.equal(taskVisualStatus('postponed', '2026-11-18', '2026-11-17'), 'postponed');
    assert.equal(taskVisualStatus('postponed', '2026-11-16', '2026-11-17'), 'overdue');
    assert.equal(taskVisualStatus('rejected', '2026-11-20', '2026-11-17'), 'rejected');
    assert.equal(taskVisualStatus('completed', '2026-11-20', '2026-11-17'), 'completed');

    const appSource = readFileSync(fileURLToPath(new URL('../../resources/js/app.js', import.meta.url)), 'utf8');
    const localSource = readFileSync(fileURLToPath(new URL('../../resources/js/local-app.js', import.meta.url)), 'utf8');
    assert.match(appSource, /hydrateTaskStatusDots/);
    assert.match(appSource, /taskStatusDotClass/);
    assert.match(localSource, /taskAction/);
});

test('builds use an automatic version instead of manual module cache-busters', () => {
    const appSource = readFileSync(fileURLToPath(new URL('../../resources/js/app.js', import.meta.url)), 'utf8');
    const viteSource = readFileSync(fileURLToPath(new URL('../../vite.config.js', import.meta.url)), 'utf8');

    assert.doesNotMatch(appSource, /from ['"].*\?v=\d/);
    assert.match(viteSource, /BUILD_VERSION/);
    assert.match(viteSource, /version\.txt/);
    assert.match(viteSource, /__APP_VERSION__/);
});

test('local care rules generate dashboard and calendar events without an account', () => {
    const records = [
        { entityType: 'plant', clientUuid: 'plant-1', payload: { name: 'پتوس' } },
        { entityType: 'care_rule', clientUuid: 'rule-1', payload: { plant_client_uuid: 'plant-1', task_type: 'watering', interval_days_warm: 2, interval_days_cold: 2, start_date: '2026-11-13', is_active: true } },
    ];
    const events = buildLocalCareEvents(records, { timezone: 'Asia/Tehran', calendar_type: 'gregorian', schedule_horizon_days: 3, warm_months: [1, 2, 3, 4, 5, 6] }, new Date('2026-11-13T08:00:00Z'));

    assert.deepEqual(events.map((event) => event.start), ['2026-11-13', '2026-11-15']);
    assert.equal(events[0].title, 'پتوس · آبیاری');
    assert.equal(events[0].clientUuid, 'rule-1');
});

test('local calendar skips care rules whose plant is missing or tombstoned', () => {
    const records = [
        { entityType: 'plant', clientUuid: 'deleted-plant', deletedAt: '2026-11-12T00:00:00Z', payload: { name: 'حذف‌شده' } },
        { entityType: 'plant', clientUuid: 'nameless-legacy-plant', payload: {} },
        { entityType: 'care_rule', clientUuid: 'orphan-deleted', payload: { plant_client_uuid: 'deleted-plant', task_type: 'watering', start_date: '2026-11-13', is_active: true } },
        { entityType: 'care_rule', clientUuid: 'orphan-nameless', payload: { plant_client_uuid: 'nameless-legacy-plant', task_type: 'watering', start_date: '2026-11-13', is_active: true } },
        { entityType: 'care_rule', clientUuid: 'orphan-missing', payload: { plant_client_uuid: 'missing-plant', task_type: 'watering', start_date: '2026-11-13', is_active: true } },
    ];

    const events = buildLocalCareEvents(records, { timezone: 'Asia/Tehran', calendar_type: 'gregorian', schedule_horizon_days: 3 }, new Date('2026-11-13T08:00:00Z'));

    assert.deepEqual(events, []);
});

test('local calendar reconciliation identifies orphaned tasks and care rules for tombstoning', () => {
    const records = [
        { entityType: 'plant', clientUuid: 'plant-live', payload: { id: 7, name: 'پتوس' } },
        { entityType: 'plant', clientUuid: 'plant-deleted', deletedAt: '2026-11-12T00:00:00Z', payload: { id: 8, name: 'حذف‌شده' } },
        { entityType: 'care_rule', clientUuid: 'rule-live', payload: { plant_client_uuid: 'plant-live', is_active: true } },
        { entityType: 'care_rule', clientUuid: 'rule-orphan', payload: { plant_client_uuid: 'plant-deleted', is_active: true } },
        { entityType: 'care_task', clientUuid: 'task-live', payload: { plant_id: 7 } },
        { entityType: 'care_task', clientUuid: 'task-orphan', payload: { care_rule_client_uuid: 'rule-orphan' } },
        { entityType: 'care_task', clientUuid: 'task-unlinked', payload: { id: 9 } },
    ];

    assert.deepEqual(orphanedLocalCareRecords(records).map((record) => record.clientUuid), ['task-orphan', 'task-unlinked', 'rule-orphan']);
});

test('local calendar keeps separate recurring tasks for same plant and task type', () => {
    const records = [
        { entityType: 'plant', clientUuid: 'plant-same-type', payload: { name: 'آرالیا' } },
        { entityType: 'care_rule', clientUuid: 'rule-water-a', payload: { plant_client_uuid: 'plant-same-type', task_type: 'watering', interval_days_warm: 7, interval_days_cold: 7, start_date: '2026-11-17', is_active: true } },
        { entityType: 'care_rule', clientUuid: 'rule-water-b', payload: { plant_client_uuid: 'plant-same-type', task_type: 'watering', interval_days_warm: 14, interval_days_cold: 14, start_date: '2026-11-17', is_active: true } },
    ];
    const events = buildLocalCareEvents(records, { timezone: 'Asia/Tehran', calendar_type: 'gregorian', schedule_horizon_days: 15, warm_months: [1, 2, 3, 4, 5, 6] }, new Date('2026-11-17T08:00:00Z'));

    assert.equal(events.filter((event) => event.start === '2026-11-17').length, 2);
    assert.equal(new Set(events.map((event) => event.careRuleClientUuid)).size, 2);
});

test('local dashboard keeps its today anchor after removing the upcoming dashboard card', () => {
    const source = readFileSync(fileURLToPath(new URL('../../resources/js/local-app.js', import.meta.url)), 'utf8');

    assert.match(source, /const requestedDate = localDashboardDate\(requestedParams\.get\('date'\), root\.dataset\.localDate, preferences\.timezone\)/);
    assert.match(source, /const today = requestedDate/);
});

test('local care rules use the next season interval after the latest due date', () => {
    const records = [
        { entityType: 'plant', clientUuid: 'plant-seasonal', payload: { name: 'فیکوس' } },
        { entityType: 'care_rule', clientUuid: 'rule-seasonal', payload: { plant_client_uuid: 'plant-seasonal', task_type: 'watering', interval_days_warm: 2, interval_days_cold: 5, start_date: '2027-06-28', end_date: '2027-07-15', is_active: true } },
    ];
    const events = buildLocalCareEvents(records, { timezone: 'Asia/Tehran', calendar_type: 'gregorian', schedule_horizon_days: 365, warm_months: [1, 2, 3, 4, 5, 6], cold_months: [7, 8, 9, 10, 11, 12] }, new Date('2027-06-28T08:00:00Z'));

    assert.deepEqual(events.map((event) => event.start), ['2027-06-28', '2027-06-30', '2027-07-05', '2027-07-10', '2027-07-15']);
});

test('local calendar normalizes legacy display-calendar schedule dates before generating recurrences', () => {
    const records = [
        { entityType: 'plant', clientUuid: 'plant-legacy', payload: { name: 'آرالیا' } },
        { entityType: 'care_rule', clientUuid: 'rule-legacy', payload: { plant_client_uuid: 'plant-legacy', task_type: 'watering', interval_days_warm: 2, interval_days_cold: 2, start_date: '1405/08/23', end_date: '1405/08/30', is_active: true } },
    ];
    const events = buildLocalCareEvents(records, { timezone: 'Asia/Tehran', calendar_type: 'solar_hijri', schedule_horizon_days: 10 }, new Date('2026-11-14T08:00:00Z'));

    assert.equal(events[0].start, '2026-11-14');
    assert.ok(events.length > 1);
});

test('local task status overrides only the matching recurring occurrence', () => {
    const records = [
        { entityType: 'plant', clientUuid: 'plant-status', payload: { name: 'پتوس' } },
        { entityType: 'care_rule', clientUuid: 'rule-status', payload: { plant_client_uuid: 'plant-status', task_type: 'watering', interval_days_warm: 2, interval_days_cold: 2, start_date: '2026-11-14', is_active: true } },
        { entityType: 'care_task', clientUuid: 'task-status', payload: { care_rule_client_uuid: 'rule-status', due_date: '2026-11-14', status: 'completed', client_uuid: 'task-status' } },
    ];
    const events = buildLocalCareEvents(records, { timezone: 'Asia/Tehran', calendar_type: 'gregorian', schedule_horizon_days: 4 }, new Date('2026-11-14T08:00:00Z'));

    assert.equal(events[0].status, 'completed');
    assert.equal(events[1].status, 'pending');
});

test('local task actions keep the original scheduled occurrence identity after postponement', () => {
    const source = readFileSync(fileURLToPath(new URL('../../resources/js/local-app.js', import.meta.url)), 'utf8');

    assert.match(source, /scheduled_due_date: event\.scheduledStart/);
});

test('rejecting and postponing a local task write status, date, and reason to the local store', async () => {
    const saved = [];
    const store = {
        async workspaceId() { return 'workspace-task-actions'; },
        async putRecord(record) { saved.push(record); },
    };
    const task = {
        start: '2026-11-24', scheduledStart: '2026-11-24', taskClientUuid: 'rule-1:2026-11-24',
        careRuleClientUuid: 'rule-1', taskType: 'watering', plantName: 'آرلین', title: 'آرلین · آبیاری', description: '',
    };

    await saveLocalTaskAction(store, task, 'rejected', task.start, 'نیازی نبود');
    await saveLocalTaskAction(store, task, 'postponed', '2026-11-26', 'فردا خانه نیستم');

    assert.equal(saved[0].payload.status, 'rejected');
    assert.equal(saved[0].payload.notes, 'علت رد: نیازی نبود');
    assert.equal(saved[1].payload.status, 'postponed');
    assert.equal(saved[1].payload.due_date, '2026-11-26');
    assert.equal(saved[1].payload.notes, 'علت تعویق: فردا خانه نیستم');
});

test('outbox preserves operation identity and does not duplicate retries', async () => {
    const stored = new Map();
    const store = {
        async putOutbox(item) {
            if (!stored.has(item.operationId)) stored.set(item.operationId, item);
            return stored.get(item.operationId);
        },
        async listOutbox() {
            return [...stored.values()];
        },
        async acknowledgeOutbox(operationId) {
            stored.delete(operationId);
        },
    };
    const outbox = new SyncOutbox(store, () => 'operation-fixed');

    const first = await outbox.enqueue({ entityType: 'plant', clientUuid: 'plant-1', operation: 'upsert', payload: { name: 'پتوس' } });
    const second = await outbox.enqueue({ entityType: 'plant', clientUuid: 'plant-1', operation: 'upsert', payload: { name: 'پتوس' }, operationId: first.operationId });

    assert.equal(first.operationId, 'operation-fixed');
    assert.deepEqual(second, first);
    assert.equal((await outbox.pending()).length, 1);

    await outbox.acknowledge(first.operationId);
    assert.equal((await outbox.pending()).length, 0);
});

test('SQLite worker accepts the outbox limit payload sent by LocalStore', () => {
    const worker = readFileSync(fileURLToPath(new URL('../../resources/js/local-db.worker.js', import.meta.url)), 'utf8');

    assert.match(worker, /const listOutbox = async \(\{\s*limit = 50\s*\} = \{\}\) =>/);
});

test('SQLite worker derives outbox timestamps from the saved record when omitted', () => {
    const worker = readFileSync(fileURLToPath(new URL('../../resources/js/local-db.worker.js', import.meta.url)), 'utf8');

    assert.match(worker, /outbox\.clientUpdatedAt\s*\|\|\s*record\.clientUpdatedAt/);
});

test('task mutation contains only sync fields needed by the server', () => {
    const form = {
        dataset: {
            entityType: 'care_task',
            serverId: '42',
            clientUuid: 'task-uuid',
            operation: 'complete',
        },
    };

    assert.deepEqual(taskMutationFromForm(form, '2026-11-12T10:00:00.000Z'), {
        id: 42,
        client_uuid: 'task-uuid',
        status: 'completed',
        updated_at: '2026-11-12T10:00:00.000Z',
        completed_at: '2026-11-12T10:00:00.000Z',
    });
});

test('postpone mutation preserves the new date and optional reason', () => {
    const fields = {
        postpone_date: { value: '2026-11-15' },
        postpone_reason: { value: 'سفر بودم' },
    };
    const form = {
        dataset: {
            operation: 'postpone',
            serverId: '42',
            clientUuid: 'task-uuid',
        },
        querySelector(selector) {
            const name = selector.match(/name="([^"]+)"/)?.[1];
            return fields[name];
        },
    };

    assert.deepEqual(taskMutationFromForm(form, '2026-11-12T10:00:00.000Z'), {
        id: 42,
        client_uuid: 'task-uuid',
        status: 'postponed',
        due_date: '2026-11-15',
        notes: 'سفر بودم',
        updated_at: '2026-11-12T10:00:00.000Z',
        completed_at: null,
    });
});

test('reject mutation preserves task identity and optional reason', () => {
    const form = {
        dataset: { operation: 'reject', serverId: '42', clientUuid: 'task-uuid' },
        querySelector() { return { value: 'برای این گیاه لازم نیست' }; },
    };

    assert.deepEqual(taskMutationFromForm(form, '2026-11-12T10:00:00.000Z'), {
        id: 42,
        client_uuid: 'task-uuid',
        status: 'rejected',
        notes: 'برای این گیاه لازم نیست',
        updated_at: '2026-11-12T10:00:00.000Z',
        completed_at: null,
    });
});

test('settings mutation captures validated preferences without unrelated form fields', () => {
    const fields = {
        locale: { value: 'en' },
        calendar_type: { value: 'gregorian' },
        week_start: { value: 'monday' },
        season_mode: { value: 'custom' },
        timezone: { value: 'Europe/Berlin' },
        schedule_horizon_days: { value: '120' },
    };
    const form = {
        querySelector(selector) {
            const name = selector.match(/name="([^"]+)"/)?.[1];
            return fields[name];
        },
        querySelectorAll(selector) {
            if (selector !== '[name="warm_months[]"]:checked') return [];
            return [{ value: '3' }, { value: '4' }, { value: '5' }];
        },
    };

    assert.deepEqual(settingsMutationFromForm(form, '2026-11-12T10:00:00.000Z'), {
        client_uuid: undefined,
        locale: 'en',
        calendar_type: 'gregorian',
        week_start: 'monday',
        warm_months: [3, 4, 5],
        cold_months: [1, 2, 6, 7, 8, 9, 10, 11, 12],
        season_mode: 'custom',
        timezone: 'Europe/Berlin',
        schedule_horizon_days: 120,
        care_plan_warning_enabled: true,
        updated_at: '2026-11-12T10:00:00.000Z',
    });
});

test('settings horizon supports three years and account settings are not replaced by guest preferences', () => {
    const localSource = readFileSync(fileURLToPath(new URL('../../resources/js/local-app.js', import.meta.url)), 'utf8');
    const preferencesSource = readFileSync(fileURLToPath(new URL('../../resources/js/local-preferences.js', import.meta.url)), 'utf8');
    assert.match(localSource, /page === 'settings' && store\?\.getMeta && document\.body\.dataset\.authenticated !== 'true'/);
    assert.match(preferencesSource, /schedule_horizon_days: 365/);
});

test('guest preferences never replace the authenticated workspace display settings', () => {
    const appSource = readFileSync(fileURLToPath(new URL('../../resources/js/app.js', import.meta.url)), 'utf8');
    const body = { dataset: { calendarType: 'gregorian', locale: 'en' } };
    const guestPreferences = { calendar_type: 'lunar_hijri', locale: 'ar' };

    assert.match(appSource, /applyGuestPreferencesToBody\(document\.body, preferences, isAuthenticated\)/);
    applyGuestPreferencesToBody(body, guestPreferences, true);
    assert.deepEqual(body.dataset, { calendarType: 'gregorian', locale: 'en' });

    applyGuestPreferencesToBody(body, guestPreferences, false);
    assert.deepEqual(body.dataset, { calendarType: 'lunar_hijri', locale: 'ar' });
});

test('plant mutation supports an offline create without an image payload', () => {
    const fields = {
        name: { value: 'پتوس' },
        scientific_name: { value: 'Epipremnum aureum' },
        notes: { value: 'نور غیرمستقیم' },
    };
    const form = {
        dataset: { clientUuid: 'plant-local-uuid' },
        querySelector(selector) {
            const name = selector.match(/name="([^"]+)"/)?.[1];
            return fields[name];
        },
        querySelectorAll() {
            return [];
        },
    };

    assert.deepEqual(plantMutationFromForm(form, '2026-11-12T10:00:00.000Z'), {
        id: null,
        client_uuid: 'plant-local-uuid',
        name: 'پتوس',
        scientific_name: 'Epipremnum aureum',
        notes: 'نور غیرمستقیم',
        is_active: true,
        updated_at: '2026-11-12T10:00:00.000Z',
    });
});

test('plant mutation keeps a locally selected image payload', () => {
    const form = {
        dataset: { clientUuid: 'plant-image-uuid', imageDataUrl: 'data:image/png;base64,abc' },
        querySelector(selector) {
            const name = selector.match(/name="([^"]+)"/)?.[1];
            return { name: { value: 'فیکوس' }, scientific_name: { value: '' }, notes: { value: '' } }[name];
        },
    };

    assert.equal(plantMutationFromForm(form).image_data_url, 'data:image/png;base64,abc');
});

test('care rule deletion stores a tombstone record', async () => {
    const mutations = [];
    const coordinator = new LocalSyncCoordinator({
        store: {
            async workspaceId() { return 'workspace-care-rule-delete-1'; },
            async saveMutation(mutation) { mutations.push(mutation); },
        },
        now: () => '2026-11-13T11:00:00.000Z',
    });
    const form = {
        dataset: { clientUuid: 'rule-delete-1', plantClientUuid: 'plant-1' },
        querySelector(selector) { return selector === '[name="_method"]' ? { value: 'DELETE' } : null; },
    };

    await coordinator.enqueueCareRule(form);

    assert.equal(mutations[0].record.deletedAt, '2026-11-13T11:00:00.000Z');
    assert.equal(mutations[0].outbox.operation, 'delete');
});

test('fertilizer mutation captures safety and application notes', () => {
    const fields = {
        name: { value: 'کود کامل' },
        composition: { value: 'NPK 20-20-20' },
        application_notes: { value: 'یک قاشق در لیتر آب' },
        safety_notes: { value: 'دور از دسترس کودک' },
    };
    const form = {
        dataset: { clientUuid: 'fertilizer-local-uuid' },
        querySelector(selector) {
            const name = selector.match(/name="([^"]+)"/)?.[1];
            return fields[name];
        },
    };

    assert.deepEqual(fertilizerMutationFromForm(form, '2026-11-12T10:00:00.000Z'), {
        id: null,
        client_uuid: 'fertilizer-local-uuid',
        category: 'fertilizer',
        name: 'کود کامل',
        item_type: null,
        composition: 'NPK 20-20-20',
        ph: null,
        drainage: null,
        application_notes: 'یک قاشق در لیتر آب',
        safety_notes: 'دور از دسترس کودک',
        notes: null,
        is_depleted: false,
        updated_at: '2026-11-12T10:00:00.000Z',
    });
});

test('plant fertilizer mutations preserve checked state and usage notes', () => {
    const first = { value: 'fertilizer-uuid-1', dataset: { fertilizerClientUuid: 'fertilizer-uuid-1', relationUuid: 'relation-uuid-1' }, checked: true };
    const second = { value: 'fertilizer-uuid-2', dataset: { fertilizerClientUuid: 'fertilizer-uuid-2', relationUuid: 'relation-uuid-2' }, checked: false };
    const form = {
        querySelectorAll(selector) {
            return selector === '[name="fertilizer_ids[]"]' ? [first, second] : [];
        },
    };
    first.closest = () => ({ querySelector: () => ({ value: 'روی خاک' }) });
    second.closest = () => ({ querySelector: () => ({ value: 'یادداشت قبلی' }) });

    assert.deepEqual(plantFertilizerMutationsFromForm(form, {
        id: 10,
        client_uuid: 'plant-uuid',
    }, '2026-11-12T10:00:00.000Z'), [
        {
            operation: 'upsert', plant_id: 10, plant_client_uuid: 'plant-uuid',
            fertilizer_id: null, fertilizer_client_uuid: 'fertilizer-uuid-1', client_uuid: 'relation-uuid-1',
            usage_notes: 'روی خاک', updated_at: '2026-11-12T10:00:00.000Z',
        },
        {
            operation: 'delete', plant_id: 10, plant_client_uuid: 'plant-uuid',
            fertilizer_id: null, fertilizer_client_uuid: 'fertilizer-uuid-2', client_uuid: 'relation-uuid-2',
            usage_notes: 'یادداشت قبلی', updated_at: '2026-11-12T10:00:00.000Z',
        },
    ]);
});

test('care rule mutation uses canonical dates from the date picker', () => {
    const fields = {
        task_type: { value: 'watering' },
        interval_days_warm: { value: '7' },
        interval_days_cold: { value: '14' },
        fertilizer_id: { value: '' },
        instruction: { value: 'خاک را بررسی کن' },
    };
    const form = {
        dataset: { serverId: '9', clientUuid: 'rule-uuid', plantId: '10', plantClientUuid: 'plant-uuid' },
        querySelector(selector) {
            if (selector.includes('start_date')) return { dataset: { canonicalValue: '2026-03-21' } };
            if (selector.includes('end_date')) return { dataset: { canonicalValue: '2026-09-22' } };
            const name = selector.match(/name="([^"]+)"/)?.[1];
            return fields[name];
        },
    };

    assert.deepEqual(careRuleMutationFromForm(form, '2026-11-12T10:00:00.000Z'), {
        id: 9,
        client_uuid: 'rule-uuid',
        plant_id: 10,
        plant_client_uuid: 'plant-uuid',
        operation: 'upsert',
        task_type: 'watering',
        interval_days_warm: 7,
        interval_days_cold: 14,
        fertilizer_id: null,
        fertilizer_client_uuid: null,
        start_date: '2026-03-21',
        end_date: '2026-09-22',
        instruction: 'خاک را بررسی کن',
        is_active: true,
        updated_at: '2026-11-12T10:00:00.000Z',
    });
});

test('care rule mutation accepts native date inputs on local plant editor', () => {
    const fields = {
        task_type: { value: 'watering' },
        interval_days_warm: { value: '3' },
        interval_days_cold: { value: '5' },
        start_date: { value: '2026-11-14' },
        end_date: { value: '' },
        instruction: { value: '' },
    };
    const form = {
        dataset: { clientUuid: 'rule-local-uuid', plantClientUuid: 'plant-local-uuid' },
        querySelector(selector) {
            if (selector.startsWith('[data-name')) return null;
            const name = selector.match(/name="([^\"]+)"/)?.[1];
            return fields[name];
        },
    };

    assert.equal(careRuleMutationFromForm(form, '2026-11-14T10:00:00.000Z').start_date, '2026-11-14');
});

test('watering rules never persist a fertilizer selection', () => {
    const fields = {
        task_type: { value: 'watering' },
        interval_days_warm: { value: '7' },
        interval_days_cold: { value: '14' },
        fertilizer_id: { value: 'local-fertilizer-uuid' },
        instruction: { value: '' },
    };
    const form = {
        dataset: { clientUuid: 'rule-watering', plantClientUuid: 'plant-local' },
        querySelector(selector) {
            if (selector.includes('start_date')) return { dataset: { canonicalValue: '2026-11-14' } };
            if (selector.includes('end_date')) return { dataset: { canonicalValue: '2027-02-12' } };
            if (selector === '[name="fertilizer_id"]') return { selectedOptions: [{ dataset: { clientUuid: 'local-fertilizer-uuid' } }] };
            const name = selector.match(/name="([^\"]+)"/)?.[1];
            return fields[name];
        },
    };

    const mutation = careRuleMutationFromForm(form, '2026-11-14T10:00:00.000Z');
    assert.equal(mutation.fertilizer_id, null);
    assert.equal(mutation.fertilizer_client_uuid, null);
});

test('care rule range mutation preserves the end date from the shared range picker', () => {
    const form = {
        dataset: { operation: 'upsert', clientUuid: 'rule-range', plantClientUuid: 'plant-1' },
        action: '',
        querySelector(selector) {
            if (selector.includes('interval_days_warm')) return { value: '7' };
            if (selector.includes('interval_days_cold')) return { value: '14' };
            if (selector.includes('start_date') || selector.includes('end_date')) {
                return { dataset: { canonicalValue: '2026-11-17', endCanonicalValue: '2027-02-14' }, value: '' };
            }
            if (selector.includes('task_type')) return { value: 'watering' };
            return null;
        },
    };

    const mutation = careRuleMutationFromForm(form, '2026-11-17T08:00:00.000Z');

    assert.equal(mutation.start_date, '2026-11-17');
    assert.equal(mutation.end_date, '2027-02-14');
});

test('care rule delete mutation contains only identity and merge metadata', () => {
    const form = {
        dataset: { serverId: '9', plantId: '10' },
        action: '/plants/10/care-rules/9',
        querySelector(selector) {
            if (selector.includes('_method')) return { value: 'DELETE' };
            return null;
        },
    };

    assert.deepEqual(careRuleMutationFromForm(form, '2026-11-12T10:00:00.000Z'), {
        id: 9,
        client_uuid: undefined,
        plant_id: 10,
        plant_client_uuid: undefined,
        operation: 'delete',
        updated_at: '2026-11-12T10:00:00.000Z',
    });
});

test('bootstrap snapshot becomes local records without touching the outbox', () => {
    const records = bootstrapSnapshotRecords({
        settings: { client_uuid: 'settings-1', updated_at: '2026-11-12T10:00:00.000Z' },
        plants: [{ client_uuid: 'plant-1', updated_at: '2026-11-12T10:01:00.000Z' }],
        fertilizers: [{ client_uuid: 'fertilizer-1', updated_at: '2026-11-12T10:02:00.000Z' }],
        plant_fertilizers: [{ client_uuid: 'relation-1', updated_at: '2026-11-12T10:03:00.000Z' }],
        care_rules: [{ client_uuid: 'rule-1', updated_at: '2026-11-12T10:04:00.000Z' }],
        tasks: [{ id: 7, updated_at: '2026-11-12T10:05:00.000Z' }],
    }, 'workspace-1');

    assert.equal(records.length, 6);
    assert.deepEqual(records.map(({ entityType }) => entityType), [
        'user_setting', 'plant', 'fertilizer', 'plant_fertilizer', 'care_rule', 'care_task',
    ]);
    assert.equal(records[5].clientUuid, '7');
    assert.equal(records[5].workspaceId, 'workspace-1');
});

test('default sync fetch is bound to the browser global', async () => {
    const originalFetch = globalThis.fetch;
    let receiver = null;
    globalThis.fetch = async function () {
        receiver = this;
        return { ok: true, async json() { return { server_time: '2026-11-12T10:00:00.000Z' }; } };
    };

    try {
        const coordinator = new LocalSyncCoordinator({
            store: {
                async workspaceId() { return 'workspace-default-fetch'; },
                async setMeta() {},
            },
        });

        await coordinator.bootstrap();
        assert.equal(receiver, globalThis);
    } finally {
        globalThis.fetch = originalFetch;
    }
});

test('incremental pull stores server changes and identifies the device', async () => {
    const stored = [];
    const requests = [];
    const coordinator = new LocalSyncCoordinator({
        store: {
            async deviceId() { return 'device-1'; },
            async getMeta() { return null; },
            async setMeta(key, value) { this.lastMeta = [key, value]; },
            async workspaceId() { return 'workspace-1'; },
            async putRecord(record) { stored.push(record); },
            async listOutbox() { return []; },
        },
        fetchImpl: async (url) => {
            requests.push(url);
            return {
                ok: true,
                async json() {
                    return {
                        server_time: '2026-11-12T10:10:00.000Z',
                        plants: [{ client_uuid: 'plant-1', updated_at: '2026-11-12T10:09:00.000Z' }],
                    };
                },
            };
        },
    });

    const result = await coordinator.pullSince('2026-11-12T10:00:00.000Z');

    assert.equal(result.count, 1);
    assert.match(requests[0], /device_id=device-1/);
    assert.match(requests[0], /since=2026-11-12T10%3A00%3A00.000Z/);
    assert.equal(stored[0].clientUuid, 'plant-1');
});

test('account synchronization merges local outbox between server snapshots', async () => {
    const calls = [];
    const stored = [];
    const coordinator = new LocalSyncCoordinator({
        store: {
            async deviceId() { return 'device-merge-1'; },
            async getMeta() { return null; },
            async setMeta() {},
            async workspaceId() { return 'workspace-merge-1'; },
            async putRecord(record) { stored.push(record); },
            async listOutbox() { return []; },
        },
        fetchImpl: async (url) => {
            calls.push(url);
            return {
                ok: true,
                async json() {
                    return url.includes('/bootstrap')
                        ? { server_time: '2026-11-12T10:00:00.000Z', plants: [] }
                        : { server_time: '2026-11-12T10:01:00.000Z', plants: [{ client_uuid: 'plant-after-merge', updated_at: '2026-11-12T10:00:30.000Z' }] };
                },
            };
        },
    });

    const result = await coordinator.syncAccount();

    assert.deepEqual(result, { bootstrapped: 0, pushed: 0, pulled: 1 });
    assert.deepEqual(calls, [
        '/api/v1/sync/bootstrap',
        '/api/v1/sync/pull?device_id=device-merge-1&since=2026-11-12T10%3A00%3A00.000Z',
    ]);
    assert.equal(stored[0].clientUuid, 'plant-after-merge');
});

test('flush stores the server canonical payload before acknowledging local outbox', async () => {
    const stored = [];
    let acknowledged = null;
    globalThis.document = {
        querySelector() {
            return { content: 'csrf-token' };
        },
    };
    const coordinator = new LocalSyncCoordinator({
        store: {
            async deviceId() { return 'device-canonical-1'; },
            async workspaceId() { return 'workspace-canonical-1'; },
            async listOutbox() {
                return [{
                    operationId: 'operation-canonical-1',
                    entityType: 'plant',
                    clientUuid: 'plant-canonical-1',
                    operation: 'upsert',
                    payload: { client_uuid: 'plant-canonical-1', name: 'نسخه محلی', updated_at: '2026-11-13T10:00:00.000Z' },
                }];
            },
            async putRecord(record) { stored.push(record); },
            async acknowledgeOutbox(operationId) { acknowledged = operationId; },
        },
        fetchImpl: async () => ({
            ok: true,
            async json() {
                return {
                    results: [{
                        accepted: true,
                        plant: { id: 8, client_uuid: 'plant-canonical-1', name: 'نسخه canonical', updated_at: '2026-11-13T10:00:01.000Z' },
                    }],
                };
            },
        }),
    });

    await coordinator.flush();

    assert.equal(stored[0].payload.name, 'نسخه canonical');
    assert.equal(stored[0].workspaceId, 'workspace-canonical-1');
    assert.equal(acknowledged, 'operation-canonical-1');
    delete globalThis.document;
});

test('sync retries transient failures with a delayed attempt and exposes queue count', async () => {
    let retry;
    globalThis.document = {
        querySelector() {
            return { content: 'csrf-token' };
        },
    };
    const coordinator = new LocalSyncCoordinator({
        store: {
            async deviceId() { return 'device-retry-1'; },
            async workspaceId() { return 'workspace-retry-1'; },
            async listOutbox() {
                return [{
                    operationId: 'operation-retry-1',
                    entityType: 'plant',
                    clientUuid: 'plant-retry-1',
                    operation: 'upsert',
                    attempts: 0,
                    payload: { client_uuid: 'plant-retry-1', name: 'پتوس', updated_at: '2026-11-13T10:00:00.000Z' },
                }];
            },
            async countOutbox() { return 1; },
            async rescheduleOutbox(operationId, nextAttemptAt) {
                retry = { operationId, nextAttemptAt, attempts: 1 };
            },
        },
        fetchImpl: async () => ({ ok: false, status: 503 }),
    });

    await assert.rejects(() => coordinator.flush(), /sync failed/);
    assert.equal(await coordinator.pendingCount(), 1);
    assert.equal(retry.operationId, 'operation-retry-1');
    assert.equal(retry.attempts, 1);
    assert.ok(Date.parse(retry.nextAttemptAt) > Date.now());
    delete globalThis.document;
});

test('local store opens without a user passphrase', async () => {
    let openPayload;
    globalThis.Worker = class {
        addEventListener(_event, listener) {
            this.listener = listener;
        }

        postMessage(message) {
            openPayload = message.payload;
            this.listener({ data: { requestId: message.requestId, result: { persistent: true } } });
        }

        terminate() {}
    };

    const store = await LocalStore.open();

    assert.deepEqual(openPayload, {});
    store.close();
    delete globalThis.Worker;
});

test('local store can list records for a local app page', async () => {
    let request;
    globalThis.Worker = class {
        addEventListener(_event, listener) {
            this.listener = listener;
        }

        postMessage(message) {
            request = message;
            this.listener({ data: { requestId: message.requestId, result: [{ clientUuid: 'plant-1' }] } });
        }

        terminate() {}
    };

    const store = await LocalStore.open();
    const records = await store.listRecords('plant');

    assert.deepEqual(records, [{ clientUuid: 'plant-1' }]);
    assert.deepEqual(request, { requestId: '2', action: 'listRecords', payload: { entityType: 'plant' } });
    store.close();
    delete globalThis.Worker;
});

test('catalog plant selection creates local plant, fertilizer, relation and care rules', async () => {
    const mutations = [];
    const coordinator = new LocalSyncCoordinator({
        store: {
            async workspaceId() { return 'workspace-catalog-1'; },
            async saveMutation(mutation) { mutations.push(mutation); },
        },
        now: () => '2026-11-13T10:00:00.000Z',
    });

    const result = await coordinator.enqueueCatalogPlant({
        name: 'پتوس',
        scientific_name: 'Epipremnum aureum',
        notes: 'نور غیرمستقیم',
        light: 'روشن و غیرمستقیم',
        humidity: 'متوسط',
        soil: 'خاک زهکش‌دار',
        pet_safety: 'برای حیوانات مضر است',
        watering_interval_warm: 5,
        watering_interval_cold: 10,
        fertilizer: {
            name: 'کود NPK 10-10-10',
            composition: 'NPK 10-10-10',
            application_notes: 'طبق برچسب محصول',
            safety_notes: 'دور از دسترس کودک',
        },
    });

    assert.equal(result.plant.name, 'پتوس');
    assert.equal(result.plant.care_profile.light, 'روشن و غیرمستقیم');
    assert.equal(result.plant.care_profile.soil, 'خاک زهکش‌دار');
    assert.equal(mutations.length, 5);
    assert.deepEqual(mutations.map(({ record }) => record.entityType), ['plant', 'fertilizer', 'plant_fertilizer', 'care_rule', 'care_rule']);
    assert.equal(mutations[0].record.payload.client_uuid, result.plant.client_uuid);
    assert.equal(mutations[3].record.payload.plant_client_uuid, result.plant.client_uuid);
    assert.equal(mutations[3].record.payload.interval_days_warm, 5);
    assert.equal(mutations[3].record.payload.interval_days_cold, 10);
    assert.equal(mutations[4].record.payload.task_type, 'fertilizing');
});

test('catalog fertilizer selection creates one local fertilizer mutation', async () => {
    const mutations = [];
    const coordinator = new LocalSyncCoordinator({
        store: {
            async workspaceId() { return 'workspace-fertilizer-catalog-1'; },
            async saveMutation(mutation) { mutations.push(mutation); },
        },
        now: () => '2026-11-13T10:00:00.000Z',
    });

    const result = await coordinator.enqueueCatalogFertilizer({
        name: 'کود NPK',
        composition: '10-10-10',
        application_notes: 'طبق برچسب',
        safety_notes: 'دور از دسترس کودک',
    });

    assert.equal(result.name, 'کود NPK');
    assert.equal(mutations.length, 1);
    assert.equal(mutations[0].record.entityType, 'fertilizer');
    assert.equal(mutations[0].record.payload.composition, '10-10-10');
});

test('catalog growing medium selection is saved locally as a medium inventory item', async () => {
    const mutations = [];
    const coordinator = new LocalSyncCoordinator({
        store: {
            async workspaceId() { return 'workspace-medium-catalog-1'; },
            async saveMutation(mutation) { mutations.push(mutation); },
        },
        now: () => '2026-11-13T10:00:00.000Z',
    });

    const result = await coordinator.enqueueCatalogGrowingMedium({
        name: 'پرلیت', item_type: 'معدنی', composition: 'سنگ آتشفشانی', ph: '7', drainage: 'سریع', notes: 'نمونهٔ کاتالوگ',
    });

    assert.equal(result.category, 'soil');
    assert.equal(result.name, 'پرلیت');
    assert.equal(mutations[0].record.payload.category, 'soil');
    assert.equal(mutations[0].record.payload.ph, '7');
});

test('growing medium catalog pages use local inventory actions for signed-in and guest users', async () => {
    const catalog = readFileSync(fileURLToPath(new URL('../../resources/views/catalog-soils.blade.php', import.meta.url)), 'utf8');
    const detail = readFileSync(fileURLToPath(new URL('../../resources/views/catalog-soil-show.blade.php', import.meta.url)), 'utf8');
    const application = readFileSync(fileURLToPath(new URL('../../resources/js/app.js', import.meta.url)), 'utf8');

    assert.match(catalog, /data-local-catalog-growing-medium/);
    assert.match(detail, /data-local-catalog-growing-medium/);
    assert.match(application, /localSync\.enqueueCatalogGrowingMedium\(/);
    assert.match(application, /navigator\.onLine && isAuthenticated && syncConsentGranted/);
    assert.match(application, /growingMediumAdded/);
    assert.match(application, /await hydrateLocalPage\(localStore, document\.querySelector\('\[data-local-app-page\]'\), localSync\)/);
});

test('local task action details open a dialog even when their controls are not inside a form', () => {
    const application = readFileSync(fileURLToPath(new URL('../../resources/js/app.js', import.meta.url)), 'utf8');
    const dashboard = readFileSync(fileURLToPath(new URL('../../resources/js/local-app.js', import.meta.url)), 'utf8');
    const clickHandler = application.slice(application.indexOf("document.addEventListener('click'"), application.indexOf("const opener = event.target.closest('[data-open-local-dialog]')"));

    assert.match(dashboard, /data-local-reject-submit/);
    assert.match(dashboard, /data-local-postpone-submit/);
    assert.match(clickHandler, /const contents = \[\.\.\.details\.children\]\.filter\(\(child\) => child !== taskActionSummary\)/);
    assert.match(clickHandler, /dialog\.showModal\(\)/);
    assert.doesNotMatch(clickHandler, /if \(!form\) return/);
    const styles = readFileSync(fileURLToPath(new URL('../../resources/css/app.css', import.meta.url)), 'utf8');
    assert.match(styles, /\.task-action-group\s*\{[^}]*grid-template-columns:\s*repeat\(3, minmax\(0, 1fr\)\)/);
    assert.match(styles, /dialog\[open\]\.task-action-dialog\s*\{[^}]*width:\s*min\(32rem, calc\(100vw - 2rem\)\)/);
    assert.doesNotMatch(dashboard, /window\.confirm\(text\.confirmRejectQuestion\)/);
    assert.match(dashboard, /dialog\?\.close\(\)/);
});

test('fertilizer inventory mutation preserves depleted stock state', () => {
    const fields = {
        name: { value: 'کود کامل' },
        is_depleted: { value: '1', type: 'hidden' },
    };
    const form = {
        dataset: { clientUuid: 'fertilizer-depleted-1' },
        querySelector(selector) {
            const name = selector.match(/name="([^"]+)"/)?.[1];
            return fields[name];
        },
    };

    assert.equal(fertilizerMutationFromForm(form, '2026-11-24T10:00:00.000Z').is_depleted, true);

    assert.equal(uiMessages('fa').markDepleted, 'اتمام موجودی');
    for (const locale of ['fa', 'en', 'ar', 'de', 'fr']) {
        const messages = uiMessages(locale);
        assert.ok(messages.depleted);
        assert.ok(messages.markDepleted);
        assert.ok(messages.markAvailable);
    }
});

test('local inventory renders stock status actions for every inventory record', () => {
    const localApp = readFileSync(fileURLToPath(new URL('../../resources/js/local-app.js', import.meta.url)), 'utf8');
    const inventoryView = readFileSync(fileURLToPath(new URL('../../resources/views/inventory/index.blade.php', import.meta.url)), 'utf8');
    assert.match(localApp, /root\.dataset\.inventoryCategory/);
    assert.match(localApp, /sync\.enqueueFertilizer\(form\)/);
    assert.match(localApp, /record\.payload\?\.is_depleted \? text\.markAvailable : text\.markDepleted/);
    assert.match(localApp, /if \(page === 'inventory'\) \{/);
    assert.match(inventoryView, /route\('inventory\.stock-status', \$item\)/);
});

test('local fertilizer editor supports a tombstone delete action', () => {
    const template = readFileSync(fileURLToPath(new URL('../../resources/views/fertilizers/local-edit.blade.php', import.meta.url)), 'utf8');
    const application = readFileSync(fileURLToPath(new URL('../../resources/js/app.js', import.meta.url)), 'utf8');
    const localApp = readFileSync(fileURLToPath(new URL('../../resources/js/local-app.js', import.meta.url)), 'utf8');
    assert.match(template, /data-local-fertilizer-delete/);
    assert.match(template, /inventory\.delete_short/);
    assert.match(application, /enqueueDelete\('fertilizer', record\)/);
    assert.match(localApp, /const activeRecords = records\.filter\(\(record\) => !record\.deletedAt && record\.payload\?\.operation !== 'delete' && !record\.payload\?\.deleted_at\)/);
});

test('range calendar closes deterministically after the second selected date', () => {
    const picker = readFileSync(fileURLToPath(new URL('../../resources/js/hsanadgol-date-picker.js', import.meta.url)), 'utf8');
    assert.match(picker, /autoSubmit: true/);
    assert.match(picker, /values\.length === 2 && values\.every\(Boolean\)/);
    assert.match(picker, /document\.addEventListener\('pointerdown', closeOnOutsidePointerDown, true\)/);
    assert.match(picker, /onSubmit: \(\) => \{ if \(isRange\) open\.value = false; \}/);
    assert.doesNotMatch(picker, /pdp-day.*open\.value = false/s);
    assert.doesNotMatch(picker, /queueMicrotask\(\(\) => \{ open\.value = false; \}\)/);
});

test('guest local settings use the 365 day default horizon', () => {
    const localApp = readFileSync(fileURLToPath(new URL('../../resources/views/local/app.blade.php', import.meta.url)), 'utf8');
    assert.match(localApp, /name="schedule_horizon_days" value="365"/);
});

test('season settings tiles reflow on narrow mobile screens', () => {
    const view = readFileSync(fileURLToPath(new URL('../../resources/views/settings/edit.blade.php', import.meta.url)), 'utf8');
    const styles = readFileSync(fileURLToPath(new URL('../../resources/css/app.css', import.meta.url)), 'utf8');

    assert.match(view, /grid-cols-2[^\"]*sm:grid-cols-3/);
    assert.match(styles, /@media\s*\(max-width:\s*375px\)[\s\S]*?\.season-month-content[^{]*\{[^}]*flex-wrap:\s*wrap/s);
    assert.doesNotMatch(styles, /\.season-month-content span:first-child \{ overflow-wrap:\s*anywhere; \}/);
});

test('local deletion writes a tombstone mutation instead of removing sync identity', async () => {
    const mutations = [];
    const coordinator = new LocalSyncCoordinator({
        store: {
            async workspaceId() { return 'workspace-delete-1'; },
            async saveMutation(mutation) { mutations.push(mutation); },
        },
        now: () => '2026-11-13T11:00:00.000Z',
    });

    await coordinator.enqueueDelete('plant', {
        clientUuid: 'plant-delete-1',
        payload: { id: null, client_uuid: 'plant-delete-1', name: 'پتوس' },
    });

    assert.equal(mutations.length, 1);
    assert.equal(mutations[0].record.deletedAt, '2026-11-13T11:00:00.000Z');
    assert.equal(mutations[0].record.payload.operation, 'delete');
    assert.equal(mutations[0].record.payload.client_uuid, 'plant-delete-1');
});

test('deleting a local plant tombstones its care tasks and rules first', async () => {
    const mutations = [];
    const records = {
        care_rule: [{ entityType: 'care_rule', clientUuid: 'rule-1', payload: { plant_client_uuid: 'plant-1' } }],
        care_task: [{ entityType: 'care_task', clientUuid: 'task-1', payload: { care_rule_client_uuid: 'rule-1' } }],
    };
    const coordinator = new LocalSyncCoordinator({
        store: {
            async workspaceId() { return 'workspace-delete-cascade'; },
            async listRecords(type) { return records[type] || []; },
            async saveMutation(mutation) { mutations.push(mutation); },
        },
        now: () => '2026-11-13T11:00:00.000Z',
    });

    await coordinator.enqueueDelete('plant', {
        clientUuid: 'plant-1',
        payload: { id: 1, client_uuid: 'plant-1', name: 'پتوس' },
    });

    assert.deepEqual(mutations.map(({ record }) => record.entityType), ['care_task', 'care_rule', 'plant']);
    assert.ok(mutations.every(({ record }) => record.deletedAt === '2026-11-13T11:00:00.000Z'));
});

test('bootstrap records retain server tombstones so deleted tasks stay hidden locally', () => {
    const [record] = bootstrapSnapshotRecords({ tasks: [{ id: 3, client_uuid: 'task-3', deleted_at: '2026-11-13T11:00:00.000Z' }] }, 'workspace-1');

    assert.equal(record.deletedAt, '2026-11-13T11:00:00.000Z');
});

test('local task labels cover all supported interface languages', () => {
    const source = readFileSync(fileURLToPath(new URL('../../resources/js/ui-messages.js', import.meta.url)), 'utf8');

    for (const locale of ['fa', 'en', 'ar', 'de', 'fr']) assert.match(source, new RegExp(`\\n    ${locale}:`));
    assert.match(source, /taskTypes:/);
    assert.match(source, /taskStatuses:/);
});

test('initial onboarding settings accept supported locale and calendar values only', () => {
    const serialized = serializeInitialSettings({ locale: 'fa', calendar_type: 'solar_hijri' });

    assert.deepEqual(deserializeInitialSettings(serialized), { locale: 'fa', calendar_type: 'solar_hijri' });
    assert.equal(deserializeInitialSettings('{"locale":"xx","calendar_type":"solar_hijri"}'), null);
    assert.equal(deserializeInitialSettings('not-json'), null);
});

test('guest preferences keep the selected calendar and fall back safely', () => {
    const serialized = serializeLocalPreferences({ locale: 'en', calendar_type: 'gregorian' });
    assert.deepEqual(deserializeLocalPreferences(serialized), {
        ...defaultLocalPreferences(), locale: 'en', calendar_type: 'gregorian',
    });
    assert.deepEqual(deserializeLocalPreferences('{"locale":"xx","calendar_type":"bad"}'), defaultLocalPreferences());
    assert.equal(deserializeLocalPreferences('{"locale":"fa","calendar_type":"solar_hijri","schedule_horizon_days":90}').schedule_horizon_days, 365);
    assert.equal(deserializeLocalPreferences(serializeLocalPreferences({ schedule_horizon_days: 90 })).schedule_horizon_days, 90);
});

test('guest settings hydration restores both enabled and disabled care-plan warning states', () => {
    for (const [value, expected] of [[true, true], [false, false], [1, true], [0, false], ['true', true], ['false', false], ['1', true], ['0', false]]) {
        const warning = { checked: !expected };
        const form = { querySelector: (selector) => selector === '[name="care_plan_warning_enabled"][type="checkbox"]' ? warning : null };
        applyCarePlanWarningPreference(form, value);
        assert.equal(warning.checked, expected);
        assert.equal(isLocalPreferenceEnabled(value), expected);
    }
});

test('guest settings hydration refreshes season labels for the stored calendar', () => {
    const localAppSource = readFileSync(fileURLToPath(new URL('../../resources/js/local-app.js', import.meta.url)), 'utf8');
    const settingsSource = readFileSync(fileURLToPath(new URL('../../resources/js/settings.js', import.meta.url)), 'utf8');
    const settingsHydration = localAppSource.slice(localAppSource.indexOf("if (page === 'settings'"), localAppSource.indexOf("if (page === 'dashboard')"));
    assert.match(settingsHydration, /plantcare:local-preferences/);
    assert.match(settingsSource, /addEventListener\('plantcare:local-preferences'/);
    assert.match(settingsSource, /updateMonthLabels\(\)/);
});

test('local store terminates its worker when opening the database fails', async () => {
    let terminated = false;
    globalThis.Worker = class {
        addEventListener(_event, listener) {
            this.listener = listener;
        }

        postMessage({ requestId }) {
            this.listener({ data: { requestId, error: 'invalid passphrase' } });
        }

        terminate() {
            terminated = true;
        }
    };

    await assert.rejects(() => LocalStore.open(), /invalid passphrase/);
    assert.equal(terminated, true);
    delete globalThis.Worker;
});

test('interactive tour has localized one-time steps for the shared app shell', () => {
    const steps = getInteractiveTourSteps('en');

    assert.equal(TOUR_KEY, 'onboarding.interactive_tour');
    assert.equal(steps.length, 5);
    assert.deepEqual(steps.map((step) => step.target), [
        '[data-tour="dashboard"]',
        '[data-tour="calendar"]',
        '[data-tour="plants"]',
        '[data-tour="fertilizers"]',
        '[data-tour="settings"]',
    ]);
    assert.equal(steps[0].title, 'Your local dashboard');
    assert.match(steps[0].description, /without signing in/i);
    assert.equal(getInteractiveTourSteps('xx')[0].title, getInteractiveTourSteps('fa')[0].title);
});
