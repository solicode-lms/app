import flatpickr from 'flatpickr';
import { French } from 'flatpickr/dist/l10n/fr.js';

/**
 * Adaptateur générique Flatpickr pour les champs `.datetimepicker` dans gapp-ui.
 */
export class DateTimeAdapter {
    /**
     * Initialise Flatpickr sur tous les inputs `.datetimepicker` de `rootEl`.
     * @param {HTMLElement} rootEl
     * @param {(fieldName: string, value: string) => void} onChange
     */
    static initIn(rootEl, onChange) {
        rootEl.querySelectorAll('input.datetimepicker').forEach((inputEl) => {
            const fieldName = inputEl.getAttribute('name');
            if (!fieldName || inputEl._flatpickr) return;

            flatpickr(inputEl, {
                enableTime: true,
                dateFormat: 'Y-m-d H:i',
                time_24hr: true,
                locale: French,
                allowInput: true,
                onChange: (_selectedDates, dateStr) => {
                    onChange(fieldName, dateStr || '');
                },
            });
        });
    }

    /**
     * Pousse les valeurs de `form` vers les instances Flatpickr.
     * @param {HTMLElement} rootEl
     * @param {Record<string, any>} form
     */
    static syncFromForm(rootEl, form = {}) {
        rootEl.querySelectorAll('input.datetimepicker').forEach((inputEl) => {
            const fieldName = inputEl.getAttribute('name');
            const fp = inputEl._flatpickr;
            if (!fieldName || !fp) return;

            const value = form[fieldName];
            if (value) {
                fp.setDate(String(value), false);
            } else {
                fp.clear(false);
            }
        });
    }
}
