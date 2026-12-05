/**
 * Adaptateur générique Select2 pour les champs `.select2` (simple ou multiple)
 * dans les modales Alpine.js de gapp-ui.
 */
export class Select2Adapter {
    /**
     * Initialise Select2 sur tous les `<select class="select2">` correspondant au sélecteur dans `rootEl`.
     * @param {HTMLElement} rootEl
     * @param {(fieldName: string, value: any) => void} onChange
     * @param {string} selector
     */
    static initIn(rootEl, onChange, selector = 'select.select2') {
        const $ = window.jQuery;
        if (!$ || !$.fn || typeof $.fn.select2 !== 'function') {
            return;
        }

        const $modal = $(rootEl).closest('.iziModal');

        rootEl.querySelectorAll(selector).forEach((selectEl) => {
            const $select = $(selectEl);
            const rawName = selectEl.dataset.gappFilter || selectEl.getAttribute('name') || '';
            const fieldName = rawName.replace(/\[\]$/, '');
            if (!fieldName) return;

            if ($select.hasClass('select2-hidden-accessible')) {
                return;
            }

            const isMultiple = selectEl.hasAttribute('multiple');
            const placeholder = selectEl.dataset.placeholder || 'Sélectionnez une option';

            $select.select2({
                placeholder,
                width: '100%',
                allowClear: !isMultiple && !selectEl.hasAttribute('required'),
                dropdownParent: $modal.length ? $modal : $(document.body),
            });

            $select.on('change.gappSelect2', () => {
                if (selectEl.dataset.gappSyncing === '1') {
                    return;
                }
                const val = $select.val();
                if (isMultiple) {
                    const normalized = Array.isArray(val) ? val.map((v) => (/^\d+$/.test(String(v)) ? Number(v) : v)) : [];
                    onChange(fieldName, normalized);
                } else {
                    const scalar = val === '' || val === null || val === undefined
                        ? ''
                        : (/^\d+$/.test(String(val)) ? Number(val) : val);
                    onChange(fieldName, scalar);
                }
            });
        });
    }

    /**
     * Pousse les valeurs actuelles de `form` (ou `filters`) vers les instances Select2.
     * @param {HTMLElement} rootEl
     * @param {Record<string, any>} form
     * @param {string} selector
     */
    static syncFromForm(rootEl, form = {}, selector = 'select.select2') {
        const $ = window.jQuery;
        if (!$ || !$.fn || typeof $.fn.select2 !== 'function') {
            return;
        }

        rootEl.querySelectorAll(selector).forEach((selectEl) => {
            const $select = $(selectEl);
            const rawName = selectEl.dataset.gappFilter || selectEl.getAttribute('name') || '';
            const fieldName = rawName.replace(/\[\]$/, '');
            if (!fieldName || !$select.hasClass('select2-hidden-accessible')) return;

            const isMultiple = selectEl.hasAttribute('multiple');
            const rawValue = form[fieldName];
            const targetValue = isMultiple
                ? (Array.isArray(rawValue) ? rawValue.map(String) : [])
                : (rawValue !== null && rawValue !== undefined ? String(rawValue) : '');

            selectEl.dataset.gappSyncing = '1';
            $select.val(targetValue).trigger('change.select2');
            delete selectEl.dataset.gappSyncing;
        });
    }

    /**
     * Applique l'état `.is-invalid` sur les conteneurs Select2 en cas d'erreur 422.
     * @param {HTMLElement} rootEl
     * @param {Record<string, any>} errors
     */
    static syncErrors(rootEl, errors = {}) {
        rootEl.querySelectorAll('select.select2').forEach((selectEl) => {
            const rawName = selectEl.getAttribute('name') || '';
            const fieldName = rawName.replace(/\[\]$/, '');
            const container = selectEl.nextElementSibling;
            if (!fieldName || !container || !container.classList.contains('select2-container')) return;

            const selection = container.querySelector('.select2-selection');
            if (!selection) return;

            if (errors[fieldName]) {
                selection.classList.add('is-invalid', 'border-danger');
            } else {
                selection.classList.remove('is-invalid', 'border-danger');
            }
        });
    }

    /**
     * Met à jour dynamiquement les options d'un `<select class="select2">` lors d'une cascade filtre.
     * @param {HTMLSelectElement} selectEl
     * @param {Array<Record<string, any>>} items
     */
    static updateOptions(selectEl, items = []) {
        if (!selectEl) return;

        const $ = window.jQuery;
        const placeholder = selectEl.dataset.placeholder || '';
        const fragment = document.createDocumentFragment();

        const emptyOpt = document.createElement('option');
        emptyOpt.value = '';
        emptyOpt.textContent = placeholder;
        fragment.appendChild(emptyOpt);

        items.forEach((item) => {
            const option = document.createElement('option');
            option.value = String(item.id ?? item.value ?? '');
            option.textContent = String(item.toString ?? item.label ?? item.nom ?? item.titre ?? option.value);
            fragment.appendChild(option);
        });

        selectEl.dataset.gappSyncing = '1';
        selectEl.innerHTML = '';
        selectEl.appendChild(fragment);
        if ($ && $(selectEl).hasClass('select2-hidden-accessible')) {
            $(selectEl).val('').trigger('change.select2');
        } else {
            selectEl.value = '';
        }
        delete selectEl.dataset.gappSyncing;
    }
}
