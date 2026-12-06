/**
 * Sets flatpickr's global default locale from <html lang>, so every picker in the panel
 * (shared component and hand-initialised ones) shows Arabic months/weekdays.
 */
import flatpickr from 'flatpickr';
import { Arabic } from 'flatpickr/dist/esm/l10n/ar.js';

if ((document.documentElement.lang || 'en').startsWith('ar')) {
    flatpickr.localize(Arabic);
}
