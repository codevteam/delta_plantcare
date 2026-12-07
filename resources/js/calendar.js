import { taskStatusDotClass, taskVisualStatus } from './task-status.js';
import { formatCalendarValue, mountDatePickers } from './hsanadgol-date-picker.js';
import { calendarEventsForDate, mergeCalendarEvents } from './calendar-events.js';
import { calendarDateIsoAtTimezone, calendarIsoDate, dateFromCalendarIso } from './calendar-dates.js';

const calendarElement = document.querySelector('[data-fullcalendar]');

if (calendarElement) {
    const locale = document.documentElement.lang || 'fa';
    const version = document.querySelector('meta[name="app-version"]')?.content || 'dev';
    let calendarType = calendarElement.dataset.calendarType || 'gregorian';
    let calendarName = { solar_hijri: 'persian', lunar_hijri: 'islamic', gregorian: 'gregory' }[calendarType] || 'gregory';
    let weekStart = { saturday: 6, sunday: 0, monday: 1 }[calendarElement.dataset.weekStart || 'saturday'] ?? 6;
    const labels = JSON.parse(calendarElement.dataset.labels || '{}');
    const intlLocale = locale === 'fa' ? 'fa-IR' : locale === 'ar' ? 'ar-SA' : `${locale}-US`;
    const format = (date, options = {}) => new Intl.DateTimeFormat(`${intlLocale}-u-ca-${calendarName}`, options).format(date);
    const calendarParts = (date) => Object.fromEntries(new Intl.DateTimeFormat(`en-US-u-ca-${calendarName}`, { year: 'numeric', month: 'numeric', day: 'numeric' }).formatToParts(date).filter((part) => part.type !== 'literal').map((part) => [part.type, Number(part.value)]));
    const monthBounds = (anchor) => {
        const target = calendarParts(anchor);
        const scanStart = new Date(anchor.getFullYear(), anchor.getMonth(), anchor.getDate(), 12);
        scanStart.setDate(scanStart.getDate() - 45);
        let first = null;
        let last = null;
        for (let index = 0; index < 100; index += 1) {
            const candidate = addDays(scanStart, index);
            const parts = calendarParts(candidate);
            if (parts.year === target.year && parts.month === target.month) {
                first ||= candidate;
                last = candidate;
            } else if (first) break;
        }
        return { first, last };
    };
    const shiftCalendarMonth = (anchor, amount) => {
        const bounds = monthBounds(anchor);
        return amount < 0 ? addDays(bounds.first, -1) : addDays(bounds.last, 1);
    };
    const weekdayLabels = () => {
        const sunday = new Date(2024, 0, 7, 12);
        return Array.from({ length: 7 }, (_, index) => format(addDays(sunday, (weekStart + index) % 7), { weekday: 'short' }));
    };
    const iso = calendarIsoDate;
    const startOfWeek = (date) => { const result = new Date(date); result.setDate(result.getDate() - ((result.getDay() - weekStart + 7) % 7)); result.setHours(12, 0, 0, 0); return result; };
    const addDays = (date, amount) => { const result = new Date(date); result.setDate(result.getDate() + amount); return result; };
    let mode = 'week';
    let cursor = dateFromCalendarIso(calendarDateIsoAtTimezone(new Date(), calendarElement.dataset.timezone));
    let events = [];
    let localEvents = [];

    const eventsFor = (date) => calendarEventsForDate(events, iso(date));
    const eventStatus = (event) => event.status || event.extendedProps?.status || 'pending';
    const selectDay = (dayValue) => {
        const selected = dateFromCalendarIso(dayValue);
        if (Number.isNaN(selected.getTime())) return;
        cursor = selected;
        mode = 'day';
        render();
    };
    const navigateCalendarTarget = (button) => {
        const taskId = button.dataset.calendarTaskId;
        const taskClientUuid = button.dataset.calendarTaskClientUuid;
        if (taskId || taskClientUuid) {
            const target = new URL(calendarElement.dataset.dashboardUrl, window.location.origin);
            if (taskId) target.searchParams.set('task_id', taskId);
            if (taskClientUuid) target.searchParams.set('client_uuid', taskClientUuid);
            target.searchParams.set('date', button.dataset.calendarDay);
            window.location.assign(target.toString());
            return;
        }
        selectDay(button.dataset.calendarDay);
    };
    const calendarTodayIso = () => calendarDateIsoAtTimezone(new Date(), calendarElement.dataset.timezone);
    const eventVisualStatus = (event) => {
        const status = eventStatus(event);
        const dueDate = event.due_date || event.start;
        return taskVisualStatus(status, dueDate, calendarTodayIso());
    };
    const eventDotClass = (event) => taskStatusDotClass(eventStatus(event), event.due_date || event.start, calendarTodayIso());
    document.querySelectorAll('[data-task-status-legend]').forEach((legend) => {
        legend.classList.add(taskStatusDotClass(legend.dataset.taskStatusLegend));
    });
    document.querySelectorAll('[data-task-status-accordion-item]').forEach((item) => {
        item.addEventListener('click', () => {
            const isOpen = item.getAttribute('aria-expanded') === 'true';
            item.setAttribute('aria-expanded', String(!isOpen));
            item.querySelector('[data-task-status-details]')?.classList.toggle('hidden', isOpen);
        });
    });
    const eventNode = (event, interactive = false) => {
        const node = document.createElement(interactive ? 'article' : 'div');
        node.dataset.calendarDay = event.start;
        if (event.task_id || event.id) node.dataset.calendarTaskId = event.task_id || event.id;
        if (event.taskClientUuid || event.client_uuid || event.clientUuid) node.dataset.calendarTaskClientUuid = event.taskClientUuid || event.client_uuid || event.clientUuid;
        node.className = 'flex w-full min-w-0 flex-wrap items-start gap-2 rounded-lg border border-stone-200 bg-white px-3 py-2 text-start text-sm shadow-sm';
        const dot = document.createElement('span');
        dot.className = `mt-1.5 h-2.5 w-2.5 shrink-0 rounded-full ${eventDotClass(event)}`;
        dot.setAttribute('aria-hidden', 'true');
        const content = document.createElement('span');
        content.className = 'min-w-0';
        const title = document.createElement('span');
        title.className = 'block font-medium';
        title.textContent = event.title;
        const meta = document.createElement('span');
        meta.className = 'mt-1 block text-xs text-stone-500';
        const description = String(event.description || '').trim();
        if (description) {
            meta.textContent = description;
            content.append(title, meta);
        } else content.append(title);
        node.append(dot, content);
        if (interactive && event.plant_image_path) {
            const image = document.createElement('img');
            image.src = `/storage/${event.plant_image_path}`;
            image.alt = `${labels.plant_image}: ${event.title.split(' · ')[0]}`;
            image.className = 'order-last h-16 w-16 shrink-0 rounded-lg object-cover';
            node.append(image);
        }
        node.setAttribute('aria-label', description ? `${event.title}، ${description}` : event.title);
        const taskIdentity = event.task_id || event.id || event.taskClientUuid || event.client_uuid || event.clientUuid;
        if (taskIdentity) {
            node.setAttribute('role', 'link');
            node.tabIndex = 0;
            node.addEventListener('click', (clickEvent) => {
                if (clickEvent.target.closest('button, input, textarea, summary, a')) return;
                clickEvent.stopPropagation();
                navigateCalendarTarget(node);
            });
            node.addEventListener('keydown', (keyEvent) => {
                if (keyEvent.target !== node || !['Enter', ' '].includes(keyEvent.key)) return;
                keyEvent.preventDefault();
                navigateCalendarTarget(node);
            });
        } else if (!interactive) node.addEventListener('click', (clickEvent) => clickEvent.stopPropagation());
        const taskId = event.task_id || event.id;
        const localTask = !taskId && event.taskClientUuid ? event : null;
        if (interactive && (taskId || localTask)) {
            const actions = document.createElement('div');
            actions.className = 'mt-3 flex w-full flex-wrap gap-2';
            const applyLocal = (status, dueDate = event.start, reason = '') => {
                event.status = status;
                event.start = dueDate;
                event.dueDate = dueDate;
                if (reason) event.description = `${status === 'rejected' ? labels.cause_reject : labels.cause_postpone}: ${reason}`;
                window.dispatchEvent(new CustomEvent('plantcare:local-task-action', { detail: { task: event, status, dueDate, reason } }));
            };
            const post = async (endpoint, body = {}) => fetch(`/tasks/${taskId}/${endpoint}`, { method: 'POST', headers: { 'X-CSRF-TOKEN': document.querySelector('meta[name="csrf-token"]')?.content || '', 'Content-Type': 'application/json', Accept: 'application/json' }, body: JSON.stringify(body) });
            const action = (label, endpoint, className, body = {}) => {
                const button = document.createElement('button');
                button.type = 'button';
                button.className = className;
                button.textContent = label;
                button.addEventListener('click', async () => {
                    button.disabled = true;
                    if (localTask) { applyLocal(endpoint === 'complete' ? 'completed' : 'pending'); await render(); return; }
                    const response = await post(endpoint, body);
                    if (response.ok) await render(); else button.disabled = false;
                });
                return button;
            };
            if (!['completed', 'rejected'].includes(event.status)) actions.append(action(labels.complete_action, 'complete', 'min-h-11 rounded-lg bg-emerald-700 px-3 py-2 text-sm font-semibold text-white'));
            if (event.status === 'rejected' && (event.due_date || event.start) >= calendarTodayIso()) actions.append(action(labels.restore_action, 'restore', 'min-h-11 rounded-lg border border-emerald-300 px-3 py-2 text-sm font-semibold text-emerald-800'));
            if (!['completed', 'rejected'].includes(event.status)) {
                const postpone = document.createElement('details');
                postpone.className = 'rounded-lg border border-sky-300 px-3 py-2 text-sm';
                const pickerCalendar = calendarType === 'solar_hijri' ? 'jalali' : calendarType === 'lunar_hijri' ? 'hijri' : 'gregorian';
                const postponeDate = addDays(event.due_date || event.start, 1);
                postpone.innerHTML = `<summary class="min-h-11 cursor-pointer font-semibold text-sky-800">${labels.postpone_action}</summary><div class="mt-2 space-y-2"><div data-multi-calendar-datepicker data-name="postpone_date" data-value="${formatCalendarValue(postponeDate, pickerCalendar)}" data-canonical-value="${postponeDate}" data-calendar="${pickerCalendar}" aria-label="${labels.postpone_date}"></div><textarea data-calendar-postpone-reason rows="2" class="w-full rounded border border-stone-300 px-2 py-1" placeholder="${labels.postpone_note}"></textarea><button type="button" data-calendar-postpone-submit class="min-h-11 rounded bg-sky-700 px-2 py-1 font-semibold text-white">${labels.save_action}</button></div>`;
                mountDatePickers(postpone);
                const postponeSummary = postpone.querySelector('summary');
                const postponeContent = postponeSummary.nextElementSibling;
                const postponeDialog = document.createElement('dialog');
                postponeDialog.className = 'w-[calc(100%-2rem)] max-w-md rounded-2xl border border-stone-200 bg-white p-5 shadow-xl backdrop:bg-stone-900/50';
                postponeDialog.setAttribute('aria-label', labels.postpone_action);
                postponeDialog.append(postponeContent);
                const postponeClose = document.createElement('button');
                postponeClose.type = 'button'; postponeClose.className = 'min-h-11 w-full rounded-lg border border-stone-300 px-3 py-2 font-semibold';
                postponeClose.textContent = labels.cancel_action || labels.close_action || '×';
                postponeClose.addEventListener('click', () => postponeDialog.close());
                postponeDialog.append(postponeClose); postpone.append(postponeDialog);
                postponeSummary.addEventListener('click', (clickEvent) => { clickEvent.preventDefault(); postponeDialog.showModal(); });
                postpone.querySelector('[data-calendar-postpone-submit]').addEventListener('click', async () => {
                    const date = postpone.querySelector('[name="postpone_date"]')?.value?.trim();
                    if (!date || date <= (event.due_date || event.start)) return;
                    const button = postpone.querySelector('[data-calendar-postpone-submit]');
                    button.disabled = true;
                    const reason = postpone.querySelector('[data-calendar-postpone-reason]')?.value?.trim() || '';
                    if (localTask) { applyLocal('postponed', date, reason); await render(); return; }
                    const response = await post('postpone', { calendar: calendarType, postpone_date: date, postpone_reason: reason });
                    if (response.ok) await render(); else button.disabled = false;
                });
                actions.append(postpone);
                const reject = document.createElement('button');
                reject.type = 'button';
                reject.className = 'rounded-lg border border-stone-300 px-3 py-2 text-sm font-semibold text-stone-700';
                reject.textContent = labels.reject_action;
                const rejectDialog = document.createElement('dialog');
                rejectDialog.className = 'w-[calc(100%-2rem)] max-w-md rounded-2xl border border-stone-200 bg-white p-5 shadow-xl backdrop:bg-stone-900/50';
                rejectDialog.setAttribute('aria-label', labels.reject_confirm);
                rejectDialog.innerHTML = `<p class="font-semibold">${labels.reject_confirm}</p><textarea data-reject-reason rows="3" class="mt-3 w-full rounded border border-stone-300 px-3 py-2" placeholder="${labels.reject_note}"></textarea><div class="mt-4 flex gap-2"><button type="button" data-reject-cancel class="min-h-11 flex-1 rounded-lg border border-stone-300 px-3 py-2">${labels.cancel_action || labels.close_action || '×'}</button><button type="button" data-reject-confirm class="min-h-11 flex-1 rounded-lg bg-rose-700 px-3 py-2 font-semibold text-white">${labels.reject_action}</button></div>`;
                node.append(rejectDialog);
                rejectDialog.querySelector('[data-reject-cancel]').addEventListener('click', () => rejectDialog.close());
                reject.addEventListener('click', () => rejectDialog.showModal());
                rejectDialog.querySelector('[data-reject-confirm]').addEventListener('click', async () => {
                    const reason = rejectDialog.querySelector('[data-reject-reason]').value.trim();
                    reject.disabled = true;
                    if (localTask) { rejectDialog.close(); applyLocal('rejected', event.start, reason); await render(); return; }
                    const response = await post('reject', { reject_reason: reason });
                    if (response.ok) { rejectDialog.close(); await render(); } else reject.disabled = false;
                });
                actions.append(reject);
            }
            node.append(actions);
        }
        return node;
    };
    const fetchEvents = async (start, end) => {
        if (calendarElement.dataset.guestCalendar === 'true') {
            return;
        }
        const url = new URL(calendarElement.dataset.eventsUrl, window.location.origin);
        url.searchParams.set('start', iso(start));
        url.searchParams.set('end', iso(end));
        url.searchParams.set('_v', version);
        const response = await fetch(url, { headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' }, cache: 'no-store' });
        if (!response.ok) throw new Error('Calendar events failed');
        events = mergeCalendarEvents(await response.json(), localEvents);
    };

    const render = async () => {
        const month = mode === 'month' ? monthBounds(cursor) : null;
        const rangeStart = mode === 'week' ? startOfWeek(cursor) : mode === 'day' ? cursor : month.first;
        const rangeEnd = mode === 'week' ? addDays(rangeStart, 6) : mode === 'day' ? cursor : month.last;
        calendarElement.replaceChildren();
        const shell = document.createElement('div');
        shell.className = 'space-y-4';
        shell.innerHTML = `<div class="flex flex-wrap items-center justify-between gap-3"><div class="flex flex-wrap gap-2"><button type="button" data-calendar-previous class="rounded-lg border border-stone-300 px-3 py-2">‹ ${labels.previous}</button><button type="button" data-calendar-today class="rounded-lg border border-stone-300 px-3 py-2">${labels.today}</button><button type="button" data-calendar-next class="rounded-lg border border-stone-300 px-3 py-2">${labels.next} ›</button></div><div class="flex gap-2" role="group" aria-label="${labels.week} / ${labels.month} / ${labels.day}"><button type="button" data-calendar-view="week" aria-pressed="${mode === 'week'}" class="rounded-lg border px-3 py-2">${labels.week}</button><button type="button" data-calendar-view="month" aria-pressed="${mode === 'month'}" class="rounded-lg border px-3 py-2">${labels.month}</button><button type="button" data-calendar-view="day" aria-pressed="${mode === 'day'}" class="rounded-lg border px-3 py-2">${labels.day}</button></div></div><h2 class="text-xl font-semibold">${mode === 'day' ? format(cursor, { dateStyle: 'full' }) : mode === 'week' ? `${format(rangeStart, { dateStyle: 'medium' })} — ${format(rangeEnd, { dateStyle: 'medium' })}` : format(cursor, { year: 'numeric', month: 'long' })}</h2>`;
        const content = document.createElement('div');
        content.className = 'space-y-2';
        content.setAttribute('aria-live', 'polite');
        content.innerHTML = `<p class="rounded-lg border border-stone-200 bg-stone-50 p-6 text-center text-sm text-stone-500">${labels.loading}</p>`;
        shell.append(content);
        calendarElement.append(shell);

        try {
            await fetchEvents(rangeStart, rangeEnd);
            content.replaceChildren();
            if (mode === 'month') {
                const grid = document.createElement('div');
                grid.className = 'grid grid-cols-7 gap-2';
                weekdayLabels().forEach((label) => {
                    const weekday = document.createElement('div');
                    weekday.className = 'px-2 py-1 text-center text-xs font-semibold text-stone-500';
                    weekday.textContent = label;
                    grid.append(weekday);
                });
                const leadingDays = (rangeStart.getDay() - weekStart + 7) % 7;
                for (let day = 0; day < leadingDays; day += 1) grid.append(document.createElement('div'));
                const dayCount = Math.round((rangeEnd - rangeStart) / 86400000) + 1;
                for (let day = 0; day < dayCount; day += 1) {
                    const date = addDays(rangeStart, day);
                    const cell = document.createElement('div');
                    cell.dataset.calendarDay = iso(date);
                    cell.dataset.calendarCell = 'true';
                    cell.className = `min-h-28 rounded-lg border p-2 ${iso(date) === calendarTodayIso() ? 'border-emerald-400 bg-emerald-50' : 'border-stone-200 bg-stone-50'}`;
                    cell.classList.add('cursor-pointer');
                    cell.addEventListener('click', () => selectDay(cell.dataset.calendarDay));
                    const heading = document.createElement('div');
                    heading.className = 'mb-2 text-sm font-semibold text-stone-600';
                    const dayButton = document.createElement('button');
                    dayButton.type = 'button';
                    dayButton.dataset.calendarDay = iso(date);
                    dayButton.className = 'rounded px-1 hover:bg-stone-200 focus:outline-none focus:ring-2 focus:ring-emerald-500';
                    dayButton.textContent = format(date, { day: 'numeric' });
                    dayButton.addEventListener('click', (event) => {
                        event.stopPropagation();
                        selectDay(dayButton.dataset.calendarDay);
                    });
                    heading.append(dayButton);
                    cell.append(heading);
                    const dots = document.createElement('div');
                    dots.className = 'flex flex-wrap gap-1';
                    eventsFor(date).forEach((event) => {
                        const dot = document.createElement('button');
                        dot.type = 'button';
                        dot.dataset.calendarDay = iso(date);
                        if (event.task_id || event.id) dot.dataset.calendarTaskId = event.task_id || event.id;
                        if (event.taskClientUuid || event.client_uuid || event.clientUuid) dot.dataset.calendarTaskClientUuid = event.taskClientUuid || event.client_uuid || event.clientUuid;
                        dot.className = `h-2.5 w-2.5 rounded-full focus:outline-none focus:ring-2 focus:ring-emerald-500 ${eventDotClass(event)}`;
                        dot.title = event.title;
                        dot.setAttribute('aria-label', event.title);
                        dot.addEventListener('click', (clickEvent) => {
                            clickEvent.stopPropagation();
                            // A month view only selects a day; task dots are indicators.
                        });
                        dots.append(dot);
                    });
                    cell.append(dots);
                    grid.append(cell);
                }
                content.append(grid);
            } else {
                const days = mode === 'day' ? [cursor] : Array.from({ length: 7 }, (_, index) => addDays(rangeStart, index));
                days.forEach((date) => {
                    const row = document.createElement('section');
                    row.className = `rounded-lg border p-3 ${iso(date) === calendarTodayIso() ? 'border-emerald-300 bg-emerald-50' : 'border-stone-200 bg-stone-50'}`;
                    row.classList.add('cursor-pointer');
                    row.addEventListener('click', (clickEvent) => {
                        if (clickEvent.target.closest('button')) return;
                        selectDay(iso(date));
                    });
                    const heading = document.createElement('h3');
                    heading.className = 'mb-2 font-semibold';
                    const dayButton = document.createElement('button');
                    dayButton.type = 'button';
                    dayButton.dataset.calendarDay = iso(date);
                    dayButton.className = 'rounded px-1 text-start hover:bg-stone-200 focus:outline-none focus:ring-2 focus:ring-emerald-500';
                    dayButton.textContent = format(date, { dateStyle: 'full' });
                    dayButton.addEventListener('click', () => selectDay(dayButton.dataset.calendarDay));
                    heading.append(dayButton);
                    row.append(heading);
                    const dayEvents = eventsFor(date);
                    if (!dayEvents.length) {
                        const empty = document.createElement('p');
                        empty.className = 'text-sm text-stone-500';
                        empty.textContent = labels.empty;
                        row.append(empty);
                    } else dayEvents.forEach((event) => row.append(eventNode(event, mode === 'day')));
                    content.append(row);
                });
            }
        } catch (error) {
            console.error('Calendar events failed', error);
            content.replaceChildren();
            const errorState = document.createElement('div');
            errorState.className = 'rounded-lg border border-rose-200 bg-rose-50 p-6 text-center text-rose-800';
            errorState.innerHTML = `<p>${labels.error}</p><button type="button" data-calendar-retry class="mt-3 rounded-lg border border-rose-300 px-3 py-2 text-sm font-semibold">${labels.retry}</button>`;
            content.append(errorState);
            errorState.querySelector('[data-calendar-retry]').addEventListener('click', render);
        }

        shell.querySelector('[data-calendar-previous]').addEventListener('click', () => { cursor = mode === 'month' ? shiftCalendarMonth(cursor, -1) : addDays(cursor, mode === 'week' ? -7 : -1); render(); });
        shell.querySelector('[data-calendar-today]').addEventListener('click', () => { cursor = dateFromCalendarIso(calendarTodayIso()); render(); });
        shell.querySelector('[data-calendar-next]').addEventListener('click', () => { cursor = mode === 'month' ? shiftCalendarMonth(cursor, 1) : addDays(cursor, mode === 'week' ? 7 : 1); render(); });
        shell.querySelectorAll('[data-calendar-view]').forEach((button) => button.addEventListener('click', () => { mode = button.dataset.calendarView; render(); }));
        shell.querySelector(`[data-calendar-view="${mode}"]`)?.classList.add('border-emerald-600', 'bg-emerald-50', 'text-emerald-800');
    };

    window.addEventListener('plantcare:local-events', (event) => {
        localEvents = event.detail?.events || [];
        events = calendarElement.dataset.guestCalendar === 'true'
            ? localEvents
            : mergeCalendarEvents(events, localEvents);
        render();
    });
    window.addEventListener('plantcare:local-preferences', (event) => {
        if (calendarElement.dataset.guestCalendar !== 'true') return;
        const preferences = event.detail || {};
        calendarType = preferences.calendar_type || calendarType;
        calendarName = { solar_hijri: 'persian', lunar_hijri: 'islamic', gregorian: 'gregory' }[calendarType] || 'gregory';
        weekStart = { saturday: 6, sunday: 0, monday: 1 }[preferences.week_start || 'saturday'] ?? 6;
        render();
    });
    render();
}
