import { createApp, h, onBeforeUnmount, onMounted, ref } from 'vue';
import DatePicker, { PersianDate } from '@h-sanadgol/vue3-multi-calendar-datepicker';

const calendarConfig = {
    jalali: { format: 'jYYYY/jMM/jDD', inputFormat: 'jYYYY/jMM/jDD', displayFormat: 'jYYYY/jMM/jDD', from: '1300', to: '1499' },
    gregorian: { format: 'YYYY-MM-DD', inputFormat: 'YYYY-MM-DD', from: '1900', to: '2100' },
    hijri: { format: 'YYYY-MM-DD', inputFormat: 'YYYY-MM-DD', from: '1300', to: '1500', hijriProvider: 'tabular' },
};

const pad = (value) => String(value).padStart(2, '0');
const isoParts = (value) => {
    const [year, month, day] = String(value || '').split('-').map(Number);
    return Number.isInteger(year) && Number.isInteger(month) && Number.isInteger(day) ? [year, month, day] : null;
};

export const formatCalendarValue = (value, calendar) => {
    const parts = isoParts(value);
    if (!parts) return '';
    if (calendar === 'gregorian') return `${parts[0]}-${pad(parts[1])}-${pad(parts[2])}`;
    if (calendar === 'jalali') {
        const date = new PersianDate().fromGregorian(...parts);
        return `${date.year('jYYYY')}/${pad(date.month('jMM'))}/${pad(date.date('jDD'))}`;
    }
    const formatter = new Intl.DateTimeFormat('en-u-ca-islamic-umalqura-nu-latn', { timeZone: 'UTC', year: 'numeric', month: '2-digit', day: '2-digit' });
    const values = Object.fromEntries(formatter.formatToParts(new Date(Date.UTC(...parts))).map(({ type, value: part }) => [type, part]));
    return `${values.year}-${pad(values.month)}-${pad(values.day)}`;
};

const hijriParts = (date) => {
    const formatter = new Intl.DateTimeFormat('en-u-ca-islamic-umalqura-nu-latn', { timeZone: 'UTC', year: 'numeric', month: '2-digit', day: '2-digit' });
    const values = Object.fromEntries(formatter.formatToParts(date).map(({ type, value }) => [type, value]));
    return [Number(values.year), Number(values.month), Number(values.day)];
};

export const calendarValueToGregorian = (value, calendar) => {
    const parts = String(value || '').replaceAll('/', '-').split('-').map(Number);
    if (parts.length !== 3 || parts.some((part) => !Number.isInteger(part))) return '';
    if (calendar === 'gregorian') return `${parts[0]}-${pad(parts[1])}-${pad(parts[2])}`;
    if (calendar === 'jalali') {
        const date = new PersianDate().fromJalali(...parts).toDate();
        return `${date.getFullYear()}-${pad(date.getMonth() + 1)}-${pad(date.getDate())}`;
    }
    const estimate = Date.UTC(Math.floor((parts[0] - 1) * 0.970224 + 622), parts[1] - 1, parts[2]);
    for (let offset = -900; offset <= 900; offset += 1) {
        const date = new Date(estimate + offset * 86400000);
        const current = hijriParts(date);
        if (current[0] === parts[0] && current[1] === parts[1] && current[2] === parts[2]) return `${date.getUTCFullYear()}-${pad(date.getUTCMonth() + 1)}-${pad(date.getUTCDate())}`;
    }
    return '';
};

const mountDatePicker = (element) => {
    if (element.dataset.pickerMounted === 'true') return;
    element.dataset.pickerMounted = 'true';
    const calendar = element.dataset.calendar || 'gregorian';
    const config = calendarConfig[calendar] || calendarConfig.gregorian;
    const normalizePickerValue = (raw) => calendar === 'jalali' ? String(raw || '').replaceAll('-', '/') : String(raw || '');
    const isRange = element.dataset.range === 'true';
    const value = ref(isRange
        ? [element.dataset.startValue, element.dataset.endValue].map(normalizePickerValue)
        : normalizePickerValue(element.dataset.value || ''));
    const open = ref(false);
    const hidden = document.createElement('input');
    hidden.type = 'hidden';
    hidden.name = isRange ? element.dataset.startName : element.dataset.name;
    hidden.value = isRange ? element.dataset.startCanonicalValue : element.dataset.canonicalValue || calendarValueToGregorian(value.value, calendar);
    element.dataset.canonicalValue = hidden.value;
    const endHidden = isRange ? document.createElement('input') : null;
    if (endHidden) {
        endHidden.type = 'hidden';
        endHidden.name = element.dataset.endName;
        endHidden.value = element.dataset.endCanonicalValue || '';
    }
    createApp({
        setup() {
            const closeOnOutsidePointerDown = (event) => {
                if (!open.value || !(event.target instanceof Element)) return;
                if (event.target.closest('.pdp-picker')) return;
                if (element.contains(event.target) && event.target.closest('.pdp-group, .pdp-icon')) return;
                open.value = false;
            };
            onMounted(() => document.addEventListener('pointerdown', closeOnOutsidePointerDown, true));
            onBeforeUnmount(() => document.removeEventListener('pointerdown', closeOnOutsidePointerDown, true));
            const update = (next) => {
                const values = isRange ? (Array.isArray(next) ? next : [next]) : normalizePickerValue(next || '');
                value.value = isRange ? values.map(normalizePickerValue) : values;
                hidden.value = calendarValueToGregorian(isRange ? value.value[0] : value.value, calendar);
                element.dataset.canonicalValue = hidden.value;
                if (endHidden) {
                    endHidden.value = calendarValueToGregorian(value.value[1] || '', calendar);
                    element.dataset.endCanonicalValue = endHidden.value;
                }
                if (isRange && Array.isArray(values) && values.length === 2 && values.every(Boolean)) {
                    window.setTimeout(() => element.querySelector('.pdp-overlay')?.click(), 0);
                }
            };
            return () => h('div', {
                class: 'multi-calendar-picker',
                onClick: (event) => {
                    if (event.target.closest('.pdp-overlay')) {
                        open.value = false;
                        return;
                    }
                    // Calendar interactions must not be mistaken for a click on
                    // the input that opens the picker.
                    if (event.target.closest('.pdp-picker')) return;
                    if (event.target.closest('.pdp-group, .pdp-icon')) open.value = true;
                },
            }, [
                h(DatePicker, {
                    modelValue: value.value, show: open.value, calendar, hijriProvider: config.hijriProvider,
                    modelCalendar: 'active', type: 'date', mode: isRange ? 'range' : 'single', format: config.format,
                    inputFormat: config.inputFormat, displayFormat: config.displayFormat || config.inputFormat,
                    inputMask: config.inputFormat, from: config.from, to: config.to, locale: 'fa', column: isRange ? 2 : 1,
                    modal: true, autoSubmit: true, color: 'green', clearable: false, iconInside: true, clickOn: 'none',
                    'onUpdate:modelValue': update,
                    onSubmit: () => { if (isRange) open.value = false; },
                    onOpen: () => { open.value = true; },
                    onClose: () => { open.value = false; },
                }),
            ]);
        },
    }).mount(element);
    element.append(hidden);
    if (endHidden) element.append(endHidden);
};

export const mountDatePickers = (root = typeof document !== 'undefined' ? document : null) => root?.querySelectorAll('[data-multi-calendar-datepicker]').forEach(mountDatePicker);
if (typeof document !== 'undefined') mountDatePickers();
