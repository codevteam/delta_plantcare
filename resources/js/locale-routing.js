import { SUPPORTED_LOCALES } from './local-preferences.js';

export const resolveGuestLocaleRedirect = (currentUrl, pageLocale, preferredLocale, isAuthenticated = false) => {
    if (isAuthenticated || !SUPPORTED_LOCALES.has(preferredLocale) || pageLocale === preferredLocale) return null;

    const target = new URL(currentUrl);
    if (target.searchParams.get('lang') === preferredLocale) return null;

    target.searchParams.set('lang', preferredLocale);
    return target.toString();
};
