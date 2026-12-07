const seasonControl = document.querySelector('[data-season-control]');

if (seasonControl) {
    const seasonMode = document.querySelector('#season_mode');
    const calendarSelect = document.querySelector('#calendar_type');
    const timezoneSelect = document.querySelector('#timezone');
    const locale = document.documentElement.lang || 'fa';
    const labels = {
        fa: {
            solar_hijri: ['فروردین', 'اردیبهشت', 'خرداد', 'تیر', 'مرداد', 'شهریور', 'مهر', 'آبان', 'آذر', 'دی', 'بهمن', 'اسفند'],
            lunar_hijri: ['محرم', 'صفر', 'ربیع‌الاول', 'ربیع‌الثانی', 'جمادی‌الاول', 'جمادی‌الثانی', 'رجب', 'شعبان', 'رمضان', 'شوال', 'ذیقعده', 'ذیحجه'],
            gregorian: ['ژانویه', 'فوریه', 'مارس', 'آوریل', 'مه', 'ژوئن', 'ژوئیه', 'اوت', 'سپتامبر', 'اکتبر', 'نوامبر', 'دسامبر'],
        },
        en: { solar_hijri: ['Farvardin', 'Ordibehesht', 'Khordad', 'Tir', 'Mordad', 'Shahrivar', 'Mehr', 'Aban', 'Azar', 'Dey', 'Bahman', 'Esfand'], lunar_hijri: ['Muharram', 'Safar', 'Rabi I', 'Rabi II', 'Jumada I', 'Jumada II', 'Rajab', 'Sha’ban', 'Ramadan', 'Shawwal', 'Dhu al-Qidah', 'Dhu al-Hijjah'], gregorian: ['January', 'February', 'March', 'April', 'May', 'June', 'July', 'August', 'September', 'October', 'November', 'December'] },
        ar: { solar_hijri: ['فروردين', 'أرديبهشت', 'خرداد', 'تير', 'مرداد', 'شهريور', 'مهر', 'آبان', 'آذر', 'دي', 'بهمن', 'إسفند'], lunar_hijri: ['محرم', 'صفر', 'ربيع الأول', 'ربيع الثاني', 'جمادى الأولى', 'جمادى الثانية', 'رجب', 'شعبان', 'رمضان', 'شوال', 'ذو القعدة', 'ذو الحجة'], gregorian: ['يناير', 'فبراير', 'مارس', 'أبريل', 'مايو', 'يونيو', 'يوليو', 'أغسطس', 'سبتمبر', 'أكتوبر', 'نوفمبر', 'ديسمبر'] },
        de: { solar_hijri: ['Farvardin', 'Ordibehesht', 'Khordad', 'Tir', 'Mordad', 'Shahrivar', 'Mehr', 'Aban', 'Azar', 'Dey', 'Bahman', 'Esfand'], lunar_hijri: ['Muharram', 'Safar', 'Rabi I', 'Rabi II', 'Dschumada I', 'Dschumada II', 'Radschab', 'Schaʿbān', 'Ramadan', 'Schawwal', 'Dhu l-Qaʿda', 'Dhu l-Hiddscha'], gregorian: ['Januar', 'Februar', 'März', 'April', 'Mai', 'Juni', 'Juli', 'August', 'September', 'Oktober', 'November', 'Dezember'] },
        fr: { solar_hijri: ['Farvardin', 'Ordibehesht', 'Khordad', 'Tir', 'Mordad', 'Shahrivar', 'Mehr', 'Aban', 'Azar', 'Dey', 'Bahman', 'Esfand'], lunar_hijri: ['Mouharram', 'Safar', 'Rabi I', 'Rabi II', 'Joumada I', 'Joumada II', 'Rajab', 'Chaabane', 'Ramadan', 'Chawwal', 'Dhou al-Qi’da', 'Dhou al-Hijja'], gregorian: ['Janvier', 'Février', 'Mars', 'Avril', 'Mai', 'Juin', 'Juillet', 'Août', 'Septembre', 'Octobre', 'Novembre', 'Décembre'] },
    }[locale] || null;
    const monthLabels = labels || { solar_hijri: [], lunar_hijri: [], gregorian: [] };
    const getDefaults = () => {
        const calendar = calendarSelect?.value || 'solar_hijri';
        const southern = JSON.parse(seasonControl.dataset.southernTimezones || '[]').includes(timezoneSelect?.value);
        const northernWarm = calendar === 'solar_hijri' ? [1, 2, 3, 4, 5, 6] : [4, 5, 6, 7, 8, 9];
        const warm = southern ? (calendar === 'solar_hijri' ? [7, 8, 9, 10, 11, 12] : [10, 11, 12, 1, 2, 3]) : northernWarm;
        return { warm, cold: Array.from({ length: 12 }, (_, i) => i + 1).filter((month) => !warm.includes(month)) };
    };
    const setSeason = (month, season) => {
        const input = seasonControl.querySelector(`[data-season-checkbox][data-month="${month}"]`);
        const wrapper = input?.closest('.season-month');
        if (!wrapper || !input) return;
        input.checked = season === 'warm';
        wrapper.setAttribute('aria-checked', input.checked ? 'true' : 'false');
        wrapper.classList.toggle('season-warm', input.checked);
        wrapper.classList.toggle('season-cold', !input.checked);
        wrapper.querySelector('[data-season-label]').textContent = input.checked ? seasonControl.dataset.warmLabel : seasonControl.dataset.coldLabel;
    };
    const updateMonthLabels = () => seasonControl.querySelectorAll('[data-month-label]').forEach((label) => { label.textContent = monthLabels[calendarSelect?.value || 'solar_hijri']?.[Number(label.closest('.season-month').querySelector('[data-season-checkbox]').dataset.month) - 1] || label.textContent; });
    window.addEventListener('plantcare:local-preferences', () => updateMonthLabels());
    const applyDefaults = () => { const defaults = getDefaults(); seasonControl.querySelectorAll('[data-season-checkbox]').forEach((input) => setSeason(input.dataset.month, defaults.warm.includes(Number(input.dataset.month)) ? 'warm' : 'cold')); if (seasonMode) seasonMode.value = 'system'; updateMonthLabels(); };
    seasonControl.querySelectorAll('[data-season-checkbox]').forEach((input) => input.addEventListener('change', () => {
        if (seasonMode) seasonMode.value = 'custom';
        setSeason(input.dataset.month, input.checked ? 'warm' : 'cold');
    }));
    seasonControl.querySelector('[data-season-reset]')?.addEventListener('click', applyDefaults);
    calendarSelect?.addEventListener('change', () => { updateMonthLabels(); if (seasonMode?.value === 'system') applyDefaults(); });
    timezoneSelect?.addEventListener('change', () => { if (seasonMode?.value === 'system') applyDefaults(); });
    seasonControl.querySelectorAll('[data-season-checkbox]').forEach((input) => setSeason(input.dataset.month, input.checked ? 'warm' : 'cold'));
    updateMonthLabels();
}
