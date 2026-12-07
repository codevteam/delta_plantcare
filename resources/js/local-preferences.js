export const LOCAL_PREFERENCES_KEY = 'guest.preferences';
const LOCAL_PREFERENCES_VERSION = 2;
export const SUPPORTED_LOCALES = new Set(['fa', 'en', 'ar', 'de', 'fr']);
export const SUPPORTED_CALENDARS = new Set(['solar_hijri', 'lunar_hijri', 'gregorian']);

export const defaultLocalPreferences = () => ({
    locale: 'fa',
    calendar_type: 'solar_hijri',
    week_start: 'saturday',
    timezone: 'Asia/Tehran',
    schedule_horizon_days: 365,
    care_plan_warning_enabled: true,
});

export const applyGuestPreferencesToBody = (body, preferences, isAuthenticated) => {
    if (isAuthenticated) return;
    body.dataset.calendarType = preferences.calendar_type;
    body.dataset.locale = preferences.locale;
};

export const serializeLocalPreferences = (preferences = {}) => {
    const defaults = defaultLocalPreferences();
    const next = { ...defaults, ...preferences };
    if (!SUPPORTED_LOCALES.has(next.locale) || !SUPPORTED_CALENDARS.has(next.calendar_type)) {
        throw new Error('Unsupported local preferences.');
    }
    if (!['saturday', 'sunday', 'monday'].includes(next.week_start)) next.week_start = defaults.week_start;
    return JSON.stringify({ ...next, preferences_version: LOCAL_PREFERENCES_VERSION });
};

export const deserializeLocalPreferences = (value) => {
    if (typeof value !== 'string' || value.length === 0) return defaultLocalPreferences();
    try {
        const parsed = JSON.parse(value);
        const defaults = defaultLocalPreferences();
        if (!SUPPORTED_LOCALES.has(parsed?.locale) || !SUPPORTED_CALENDARS.has(parsed?.calendar_type)) return defaults;
        const migrated = { ...parsed };
        if (!Number.isInteger(migrated.preferences_version) && Number(migrated.schedule_horizon_days) === 90) {
            migrated.schedule_horizon_days = defaults.schedule_horizon_days;
        }
        delete migrated.preferences_version;
        return { ...defaults, ...migrated };
    } catch {
        return defaultLocalPreferences();
    }
};

export const isLocalPreferenceEnabled = (value) => value === true || value === 1 || value === '1' || value === 'true';

export const applyCarePlanWarningPreference = (settingsForm, enabled) => {
    const warning = settingsForm?.querySelector('[name="care_plan_warning_enabled"][type="checkbox"]');
    if (warning) warning.checked = isLocalPreferenceEnabled(enabled);
};
