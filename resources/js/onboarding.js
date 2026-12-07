export const INITIAL_SETTINGS_KEY = 'onboarding.initial_settings';
export const INITIAL_PLANTS_KEY = 'onboarding.initial_plants';
export const TOUR_KEY = 'onboarding.interactive_tour';

const SUPPORTED_LOCALES = new Set(['fa', 'en', 'ar', 'de', 'fr']);
const SUPPORTED_CALENDARS = new Set(['solar_hijri', 'lunar_hijri', 'gregorian']);

const ONBOARDING_MESSAGES = {
    fa: { settingsSaveFailed: 'تنظیمات اولیه ذخیره نشد. دوباره تلاش کنید.', noPlantsFound: 'گیاهی با این عبارت پیدا نشد.', scientificNameMissing: 'نام علمی ثبت نشده است', loadingPlants: 'در حال دریافت فهرست گیاهان…', catalogLoadFailed: 'دریافت فهرست گیاهان انجام نشد. اتصال اینترنت را بررسی کنید.', savePlantsFailed: 'ذخیره گیاه‌ها انجام نشد. دوباره تلاش کنید.' },
    en: { settingsSaveFailed: 'Initial settings could not be saved. Try again.', noPlantsFound: 'No plants match this search.', scientificNameMissing: 'Scientific name not provided', loadingPlants: 'Loading plants…', catalogLoadFailed: 'Could not load plants. Check your internet connection.', savePlantsFailed: 'Could not save the selected plants. Try again.' },
    ar: { settingsSaveFailed: 'تعذر حفظ الإعدادات الأولية. حاول مرة أخرى.', noPlantsFound: 'لا توجد نباتات تطابق هذا البحث.', scientificNameMissing: 'الاسم العلمي غير متوفر', loadingPlants: 'جارٍ تحميل النباتات…', catalogLoadFailed: 'تعذر تحميل النباتات. تحقق من اتصال الإنترنت.', savePlantsFailed: 'تعذر حفظ النباتات المحددة. حاول مرة أخرى.' },
    de: { settingsSaveFailed: 'Die Grundeinstellungen konnten nicht gespeichert werden. Bitte erneut versuchen.', noPlantsFound: 'Keine Pflanzen für diese Suche gefunden.', scientificNameMissing: 'Wissenschaftlicher Name nicht angegeben', loadingPlants: 'Pflanzen werden geladen…', catalogLoadFailed: 'Pflanzen konnten nicht geladen werden. Prüfe deine Internetverbindung.', savePlantsFailed: 'Die ausgewählten Pflanzen konnten nicht gespeichert werden. Bitte erneut versuchen.' },
    fr: { settingsSaveFailed: 'Impossible d’enregistrer les réglages initiaux. Réessayez.', noPlantsFound: 'Aucune plante ne correspond à cette recherche.', scientificNameMissing: 'Nom scientifique non renseigné', loadingPlants: 'Chargement des plantes…', catalogLoadFailed: 'Impossible de charger les plantes. Vérifiez votre connexion Internet.', savePlantsFailed: 'Impossible d’enregistrer les plantes sélectionnées. Réessayez.' },
};

const TOUR_COPY = {
    fa: {
        next: 'بعدی', back: 'قبلی', skip: 'رد کردن راهنما', done: 'تمام شد',
        steps: [
            ['داشبورد محلی شما', 'از همین‌جا وضعیت امروز و داده‌های ذخیره‌شده روی این دستگاه را می‌بینید. برنامه بدون ورود هم کار می‌کند.'],
            ['تقویم', 'برنامه‌های مراقبت را بر اساس تقویمی که انتخاب کرده‌اید در یک نگاه ببینید.'],
            ['گیاهان', 'گیاه‌های خود را اضافه و اطلاعات آن‌ها را روی همین دستگاه مدیریت کنید.'],
            ['کودها', 'کودها و نکات مصرف آن‌ها را ثبت کنید تا همیشه در دسترس باشند.'],
            ['تنظیمات', 'زبان، تقویم و تنظیمات برنامه را هر زمان خواستید تغییر دهید.'],
        ],
    },
    en: {
        next: 'Next', back: 'Back', skip: 'Skip tour', done: 'Done',
        steps: [
            ['Your local dashboard', 'See today’s status and data saved on this device. The app works without signing in.'],
            ['Calendar', 'Review care plans at a glance using the calendar you selected.'],
            ['Plants', 'Add your plants and manage their information on this device.'],
            ['Fertilizers', 'Keep fertilizers and application notes available whenever you need them.'],
            ['Settings', 'Change the language, calendar, and app preferences whenever you like.'],
        ],
    },
    ar: {
        next: 'التالي', back: 'السابق', skip: 'تخطي الجولة', done: 'تم',
        steps: [
            ['لوحة التحكم المحلية', 'شاهد حالة اليوم والبيانات المحفوظة على هذا الجهاز. يعمل التطبيق دون تسجيل الدخول.'],
            ['التقويم', 'راجع خطط العناية باستخدام التقويم الذي اخترته.'],
            ['النباتات', 'أضف نباتاتك وأدر معلوماتها على هذا الجهاز.'],
            ['الأسمدة', 'احتفظ بالأسمدة وملاحظات الاستخدام في متناولك.'],
            ['الإعدادات', 'غيّر اللغة والتقويم وتفضيلات التطبيق متى شئت.'],
        ],
    },
    de: {
        next: 'Weiter', back: 'Zurück', skip: 'Tour überspringen', done: 'Fertig',
        steps: [
            ['Dein lokales Dashboard', 'Sieh den heutigen Status und die auf diesem Gerät gespeicherten Daten. Die App funktioniert ohne Anmeldung.'],
            ['Kalender', 'Prüfe Pflegepläne mit dem von dir ausgewählten Kalender.'],
            ['Pflanzen', 'Füge Pflanzen hinzu und verwalte ihre Informationen auf diesem Gerät.'],
            ['Dünger', 'Bewahre Dünger und Anwendungshinweise griffbereit auf.'],
            ['Einstellungen', 'Ändere Sprache, Kalender und App-Einstellungen jederzeit.'],
        ],
    },
    fr: {
        next: 'Suivant', back: 'Précédent', skip: 'Ignorer la visite', done: 'Terminé',
        steps: [
            ['Votre tableau de bord local', 'Consultez le statut du jour et les données enregistrées sur cet appareil. L’application fonctionne sans connexion.'],
            ['Calendrier', 'Consultez vos soins avec le calendrier sélectionné.'],
            ['Plantes', 'Ajoutez vos plantes et gérez leurs informations sur cet appareil.'],
            ['Engrais', 'Gardez les engrais et les conseils d’utilisation à portée de main.'],
            ['Paramètres', 'Modifiez la langue, le calendrier et les préférences quand vous le souhaitez.'],
        ],
    },
};

export const getInteractiveTourSteps = (locale = 'fa') => {
    const copy = TOUR_COPY[locale] || TOUR_COPY.fa;
    return copy.steps.map(([title, description], index) => ({
        target: ['[data-tour="dashboard"]', '[data-tour="calendar"]', '[data-tour="plants"]', '[data-tour="fertilizers"]', '[data-tour="settings"]'][index],
        title,
        description,
        next: copy.next,
        back: copy.back,
        skip: copy.skip,
        done: copy.done,
    }));
};

export const mountInteractiveTour = async ({ store, locale = 'fa', root = document.body }) => {
    if (await store.getMeta(TOUR_KEY)) return false;

    const steps = getInteractiveTourSteps(locale);
    const visibleTarget = (selector) => [...document.querySelectorAll(selector)].find((element) => {
        const rect = element.getBoundingClientRect();
        return rect.width > 0 && rect.height > 0;
    });
    if (!steps.some((step) => visibleTarget(step.target))) return false;

    let index = 0;
    let target;
    let previousFocus = document.activeElement;
    const overlay = document.createElement('div');
    overlay.id = 'interactive-tour';
    overlay.className = 'fixed inset-0 z-[70] pointer-events-none';
    const backdrop = document.createElement('div');
    backdrop.className = 'absolute inset-0 bg-stone-950/35 pointer-events-auto';
    const popover = document.createElement('section');
    popover.className = 'absolute w-[min(90vw,22rem)] rounded-xl border border-stone-200 bg-white p-5 text-stone-900 shadow-2xl pointer-events-auto';
    popover.setAttribute('role', 'dialog');
    popover.setAttribute('aria-modal', 'true');
    const title = document.createElement('h2');
    title.className = 'text-base font-bold';
    const description = document.createElement('p');
    description.className = 'mt-2 text-sm leading-6 text-stone-600';
    const counter = document.createElement('p');
    counter.className = 'mt-3 text-xs text-stone-500';
    const actions = document.createElement('div');
    actions.className = 'mt-4 flex items-center justify-between gap-2';
    const skip = document.createElement('button');
    skip.type = 'button';
    skip.className = 'rounded-lg px-2 py-2 text-xs font-semibold text-stone-500 hover:bg-stone-100';
    const navigation = document.createElement('div');
    navigation.className = 'flex gap-2';
    const back = document.createElement('button');
    back.type = 'button';
    back.className = 'rounded-lg border border-stone-300 px-3 py-2 text-sm font-semibold text-stone-700 hover:bg-stone-50';
    const next = document.createElement('button');
    next.type = 'button';
    next.className = 'rounded-lg bg-emerald-700 px-3 py-2 text-sm font-semibold text-white hover:bg-emerald-800';
    navigation.append(back, next);
    actions.append(skip, navigation);
    popover.append(title, description, counter, actions);
    overlay.append(backdrop, popover);
    root.append(overlay);

    const clearTarget = () => {
        target?.classList.remove('interactive-tour-target');
        target = undefined;
    };
    const close = async () => {
        clearTarget();
        overlay.remove();
        window.removeEventListener('resize', reposition);
        window.removeEventListener('scroll', reposition, true);
        await store.setMeta(TOUR_KEY, JSON.stringify({ completedAt: new Date().toISOString() }));
        previousFocus?.focus?.();
    };
    const reposition = () => {
        if (!target) return;
        const rect = target.getBoundingClientRect();
        const margin = 12;
        const maxLeft = window.innerWidth - popover.offsetWidth - margin;
        const left = Math.max(margin, Math.min(rect.left, maxLeft));
        const below = rect.bottom + margin;
        const top = below + popover.offsetHeight <= window.innerHeight - margin
            ? below
            : Math.max(margin, rect.top - popover.offsetHeight - margin);
        popover.style.left = `${left}px`;
        popover.style.top = `${top}px`;
    };
    const render = () => {
        clearTarget();
        const step = steps[index];
        target = visibleTarget(step.target) || document.querySelector('main');
        target?.classList.add('interactive-tour-target');
        title.textContent = step.title;
        description.textContent = step.description;
        counter.textContent = `${index + 1} / ${steps.length}`;
        skip.textContent = step.skip;
        back.textContent = step.back;
        next.textContent = index === steps.length - 1 ? step.done : step.next;
        back.disabled = index === 0;
        back.classList.toggle('opacity-50', back.disabled);
        target?.scrollIntoView({ block: 'center', inline: 'nearest', behavior: 'smooth' });
        requestAnimationFrame(reposition);
        next.focus();
    };
    skip.addEventListener('click', close);
    backdrop.addEventListener('click', close);
    back.addEventListener('click', () => { if (index > 0) { index -= 1; render(); } });
    next.addEventListener('click', () => { if (index === steps.length - 1) close(); else { index += 1; render(); } });
    window.addEventListener('resize', reposition);
    window.addEventListener('scroll', reposition, true);
    render();
    return true;
};

export const serializeInitialSettings = ({ locale, calendar_type: calendarType }) => {
    if (!SUPPORTED_LOCALES.has(locale) || !SUPPORTED_CALENDARS.has(calendarType)) {
        throw new Error('Unsupported initial settings.');
    }

    return JSON.stringify({ locale, calendar_type: calendarType });
};

export const deserializeInitialSettings = (value) => {
    if (typeof value !== 'string' || value.length === 0) return null;

    try {
        const parsed = JSON.parse(value);
        if (!SUPPORTED_LOCALES.has(parsed?.locale) || !SUPPORTED_CALENDARS.has(parsed?.calendar_type)) return null;
        return { locale: parsed.locale, calendar_type: parsed.calendar_type };
    } catch {
        return null;
    }
};

export const mountInitialSettings = async ({ store, dialog, form, error, onComplete, locale = 'fa' }) => {
    const message = ONBOARDING_MESSAGES[locale] || ONBOARDING_MESSAGES.fa;
    const saved = deserializeInitialSettings(await store.getMeta(INITIAL_SETTINGS_KEY));
    if (saved) return false;

    dialog.showModal();
    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        error.classList.add('hidden');

        try {
            const settings = {
                locale: form.elements.locale.value,
                calendar_type: form.elements.calendar_type.value,
            };
            await store.setMeta(INITIAL_SETTINGS_KEY, serializeInitialSettings(settings));
            await store.setMeta('guest.preferences', JSON.stringify({
                locale: settings.locale,
                calendar_type: settings.calendar_type,
                week_start: 'saturday',
                timezone: 'Asia/Tehran',
                schedule_horizon_days: 365,
            }));
            dialog.close();
            onComplete(settings);
        } catch {
            error.textContent = message.settingsSaveFailed;
            error.classList.remove('hidden');
        }
    }, { once: true });

    return true;
};

export const mountPlantSelection = async ({ store, sync, dialog, form, optionsContainer, status, error, saveButton, skipButton, onComplete, locale = 'fa' }) => {
    const message = ONBOARDING_MESSAGES[locale] || ONBOARDING_MESSAGES.fa;
    if (await store.getMeta(INITIAL_PLANTS_KEY)) return false;

    const selected = new Map();
    const renderOptions = (options) => {
        optionsContainer.replaceChildren();
        if (!options.length) {
            status.textContent = message.noPlantsFound;
            status.classList.remove('hidden');
            saveButton.disabled = true;
            return;
        }
        status.classList.add('hidden');
        for (const option of options) {
            const label = document.createElement('label');
            label.className = 'flex cursor-pointer items-start gap-3 rounded-lg border border-stone-200 p-3 hover:border-emerald-400';
            const checkbox = document.createElement('input');
            checkbox.type = 'checkbox';
            checkbox.className = 'mt-1 rounded border-stone-300';
            checkbox.checked = selected.has(option.id);
            checkbox.addEventListener('change', () => {
                if (checkbox.checked) selected.set(option.id, option);
                else selected.delete(option.id);
                saveButton.disabled = selected.size === 0;
            });
            const content = document.createElement('span');
            const name = document.createElement('strong');
            name.className = 'block text-sm';
            name.textContent = option.name;
            const scientificName = document.createElement('span');
            scientificName.className = 'mt-1 block text-xs text-stone-500';
            scientificName.textContent = option.scientific_name || message.scientificNameMissing;
            content.append(name, scientificName);
            label.append(checkbox, content);
            optionsContainer.append(label);
        }
    };

    const search = async () => {
        status.textContent = message.loadingPlants;
        status.classList.remove('hidden');
        try {
            const query = new URLSearchParams({ search: form.elements.search.value.trim() });
            const response = await fetch(`/api/v1/catalog/plants?${query}`);
            if (!response.ok) throw new Error('catalog request failed');
            renderOptions(await response.json());
        } catch {
            status.classList.add('hidden');
            error.textContent = message.catalogLoadFailed;
            error.classList.remove('hidden');
        }
    };

    dialog.showModal();
    form.addEventListener('submit', async (event) => {
        event.preventDefault();
        error.classList.add('hidden');
        await search();
    }, { once: true });
    skipButton.addEventListener('click', async () => {
        await store.setMeta(INITIAL_PLANTS_KEY, JSON.stringify({ skipped: true }));
        dialog.close();
        onComplete();
    }, { once: true });
    saveButton.addEventListener('click', async () => {
        saveButton.disabled = true;
        error.classList.add('hidden');
        try {
            for (const option of selected.values()) await sync.enqueueCatalogPlant(option);
            await store.setMeta(INITIAL_PLANTS_KEY, JSON.stringify({ selected: [...selected.keys()] }));
            dialog.close();
            onComplete();
        } catch {
            error.textContent = message.savePlantsFailed;
            error.classList.remove('hidden');
            saveButton.disabled = false;
        }
    }, { once: true });
    await search();
    return true;
};
