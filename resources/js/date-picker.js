const pad = (value) => String(value).padStart(2, '0');
const iso = (date) => `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}`;
const fromIso = (value) => value ? new Date(`${value}T12:00:00`) : new Date();
const calendarName = { solar_hijri: 'persian', lunar_hijri: 'islamic', gregorian: 'gregory' };
const locale = document.documentElement.lang || 'fa';

const formatDate = (date, calendar, options = {}) => new Intl.DateTimeFormat(`${locale}-${locale === 'fa' ? 'IR' : locale === 'ar' ? 'SA' : 'US'}-u-ca-${calendarName[calendar] || 'gregory'}`, { dateStyle: 'medium', ...options }).format(date);

document.querySelectorAll('input[type="date"]').forEach((input) => {
    if (!input.value && input.dataset.defaultToday !== 'false') input.value = iso(new Date());
    input.dataset.calendarReady = 'true';
    const calendar = input.dataset.calendarType || document.body.dataset.calendarType || 'gregorian';
    const wrapper = document.createElement('div');
    wrapper.className = 'date-picker-wrapper';
    input.parentNode.insertBefore(wrapper, input);
    wrapper.appendChild(input);
    input.classList.add('date-picker-native');
    const trigger = document.createElement('button');
    trigger.type = 'button';
    trigger.className = 'date-picker-trigger';
    trigger.setAttribute('aria-label', input.getAttribute('aria-label') || uiMessages().datePicker);
    wrapper.appendChild(trigger);
    const popup = document.createElement('div');
    popup.className = 'date-picker-popup hidden';
    wrapper.appendChild(popup);
    let month = new Date(fromIso(input.value)); month.setDate(1);
    const render = () => {
        const current = fromIso(input.value);
        trigger.textContent = formatDate(current, calendar);
        popup.replaceChildren();
        const header = document.createElement('div'); header.className = 'date-picker-header';
        const previous = document.createElement('button'); previous.type = 'button'; previous.textContent = '‹';
        const next = document.createElement('button'); next.type = 'button'; next.textContent = '›';
        const title = document.createElement('strong'); title.textContent = formatDate(month, calendar, { day: undefined });
        previous.onclick = () => { month.setMonth(month.getMonth() - 1); render(); };
        next.onclick = () => { month.setMonth(month.getMonth() + 1); render(); };
        header.append(previous, title, next); popup.appendChild(header);
        const grid = document.createElement('div'); grid.className = 'date-picker-grid';
        for (let day = 1; day <= new Date(month.getFullYear(), month.getMonth() + 1, 0).getDate(); day += 1) {
            const date = new Date(month.getFullYear(), month.getMonth(), day, 12);
            const button = document.createElement('button'); button.type = 'button'; button.textContent = new Intl.DateTimeFormat(`${locale}-u-ca-${calendarName[calendar] || 'gregory'}`, { day: 'numeric' }).format(date);
            if (iso(date) === input.value) button.classList.add('selected');
            button.onclick = () => { input.value = iso(date); input.dispatchEvent(new Event('change', { bubbles: true })); popup.classList.add('hidden'); render(); };
            grid.appendChild(button);
        }
        popup.appendChild(grid);
    };
    trigger.onclick = () => { document.querySelectorAll('.date-picker-popup').forEach((item) => item.classList.add('hidden')); popup.classList.toggle('hidden'); render(); };
    render();
});
import { uiMessages } from './ui-messages.js';

