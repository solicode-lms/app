import { AuiSelectBridge } from './AuiSelectBridge';

/**
 * Adaptateur générique Select2 pour les champs `.select2` (simple ou multiple)
 * dans les modales Alpine.js de gapp-ui (avec pont natif ActiveUI sans jQuery sur admin-tw).
 */
export class Select2Adapter {
    /**
     * Formateur visuel Select2 pour les options portant `data-color` ou `.select2Color`.
     * @param {object} option
     * @returns {any}
     */
    static formatColorOption(option) {
        if (!option || !option.id) {
            return option?.text ?? '';
        }

        const $ = window.jQuery;
        const el = option.element;
        const color = el ? (el.dataset?.color || el.getAttribute('data-color')) : option.color;
        if (!color || !$) {
            return option.text;
        }

        const wrapper = document.createElement('span');
        wrapper.style.display = 'inline-flex';
        wrapper.style.alignItems = 'center';
        wrapper.style.borderLeft = `4px solid ${color}`;
        wrapper.style.paddingLeft = '8px';
        wrapper.style.margin = '1px 0';

        const label = document.createElement('span');
        label.style.fontWeight = '500';
        label.textContent = option.text;
        wrapper.appendChild(label);

        return $(wrapper);
    }

    /**
     * Résout de manière sûre le libellé d'une option (évite `Object.prototype.toString`).
     * @param {Record<string, any>} item
     * @param {string} fallback
     * @returns {string}
     */
    static resolveOptionLabel(item, fallback = '') {
        if (typeof item?.toString === 'string' && item.toString.trim() !== '') {
            return item.toString;
        }
        const candidate = item?.label ?? item?.nom ?? item?.titre ?? item?.name ?? fallback;
        return candidate !== null && candidate !== undefined ? String(candidate) : '';
    }

    /**
     * Exclut les filtres `data-gapp-filter` lorsque le sélecteur formulaire générique est utilisé.
     * @param {string} selector
     * @returns {string}
     */
    static resolveSelector(selector = 'select.select2') {
        return selector === 'select.select2'
            ? 'select.select2:not([data-gapp-filter])'
            : selector;
    }

    /**
     * Ferme proprement toutes les instances Select2 ouvertes dans `rootEl`.
     * @param {Document | HTMLElement} rootEl
     */
    static closeAll(rootEl = document) {
        if (AuiSelectBridge.isActive()) {
            AuiSelectBridge.closeAll(rootEl);
            return;
        }

        const $ = window.jQuery;
        if (!$ || !$.fn || typeof $.fn.select2 !== 'function' || !rootEl || typeof rootEl.querySelectorAll !== 'function') {
            return;
        }

        rootEl.querySelectorAll('select.select2-hidden-accessible').forEach((selectEl) => {
            try {
                const $el = $(selectEl);
                if ($el.data('select2') && typeof $el.select2 === 'function') {
                    $el.select2('close');
                }
            } catch (_) {
                // Ignorer une instance Select2 déjà détruite ou détachée
            }
        });
    }

    /**
     * Initialise Select2 sur tous les `<select class="select2">` correspondant au sélecteur dans `rootEl`.
     * @param {HTMLElement} rootEl
     * @param {(fieldName: string, value: any) => void} onChange
     * @param {string} selector
     */
    static initIn(rootEl, onChange, selector = 'select.select2') {
        const resolvedSelector = Select2Adapter.resolveSelector(selector);

        if (AuiSelectBridge.isActive()) {
            AuiSelectBridge.initIn(rootEl, onChange, resolvedSelector);
            return;
        }

        const $ = window.jQuery;
        if (!$ || !$.fn || typeof $.fn.select2 !== 'function' || !rootEl || typeof rootEl.querySelectorAll !== 'function') {
            return;
        }

        rootEl.querySelectorAll(resolvedSelector).forEach((selectEl) => {
            const $select = $(selectEl);
            const rawName = selectEl.dataset.gappFilter || selectEl.getAttribute('name') || '';
            const fieldName = rawName.replace(/\[\]$/, '');
            if (!fieldName) return;

            if ($select.hasClass('select2-hidden-accessible')) {
                return;
            }

            const $modal = $select.closest('.iziModal, .modal');
            const isMultiple = selectEl.hasAttribute('multiple');
            const placeholder = selectEl.dataset.placeholder || 'Sélectionnez une option';
            const usesColor = selectEl.classList.contains('select2Color')
                || Boolean(selectEl.querySelector('option[data-color]'));

            $select.select2({
                placeholder: { id: '', text: placeholder },
                width: '100%',
                allowClear: !isMultiple && !selectEl.hasAttribute('required'),
                dropdownParent: $modal.length ? $modal : $(document.body),
                ...(usesColor ? {
                    templateResult: Select2Adapter.formatColorOption,
                    templateSelection: Select2Adapter.formatColorOption,
                } : {}),
            });

            $select.off('select2:open.gappSelect2Z select2:opening.gappSelect2 select2:unselecting.gappSelect2 select2:clear.gappSelect2 change.gappSelect2');

            $select.on('select2:unselecting.gappSelect2', () => {
                $select.data('gappUnselecting', true);
            });

            $select.on('select2:opening.gappSelect2', (event) => {
                if ($select.data('gappUnselecting')) {
                    $select.removeData('gappUnselecting');
                    event.preventDefault();
                }
            });

            $select.on('select2:clear.gappSelect2', () => {
                $select.data('gappUnselecting', true);
                if (!isMultiple) {
                    selectEl.value = '';
                }
                const s2Instance = $select.data('select2');
                if (s2Instance && typeof s2Instance.trigger === 'function') {
                    s2Instance.trigger('selection:update', { data: [] });
                }
                setTimeout(() => {
                    $select.removeData('gappUnselecting');
                    try {
                        if ($select.data('select2')) {
                            $select.select2('close');
                        }
                    } catch (_) {
                        // Ignorer si détruit
                    }
                }, 0);
            });

            $select.on('select2:open.gappSelect2Z', () => {
                const $activeModal = $select.closest('.iziModal, .modal');
                const s2Data = $select.data('select2');
                const $dropdown = s2Data?.$dropdown;
                const $target = ($dropdown && $dropdown.length)
                    ? $dropdown
                    : (s2Data?.$container?.filter('.select2-container--open')?.length
                        ? s2Data.$container
                        : $('.select2-container--open'));

                if ($activeModal.length) {
                    const modalZ = parseInt(window.getComputedStyle($activeModal[0]).zIndex || '1050', 10) || 1050;
                    $target.css('z-index', modalZ + 10);
                } else {
                    $target.css('z-index', 1040);
                }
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
     * @param {Record<string, string>} labels
     */
    static syncFromForm(rootEl, form = {}, selector = 'select.select2', labels = {}) {
        const resolvedSelector = Select2Adapter.resolveSelector(selector);

        if (AuiSelectBridge.isActive()) {
            AuiSelectBridge.syncFromForm(rootEl, form, resolvedSelector, labels);
            return;
        }

        const $ = window.jQuery;
        if (!$ || !$.fn || typeof $.fn.select2 !== 'function' || !rootEl || typeof rootEl.querySelectorAll !== 'function') {
            return;
        }

        rootEl.querySelectorAll(resolvedSelector).forEach((selectEl) => {
            const $select = $(selectEl);
            const rawName = selectEl.dataset.gappFilter || selectEl.getAttribute('name') || '';
            const fieldName = rawName.replace(/\[\]$/, '');
            if (!fieldName || !$select.hasClass('select2-hidden-accessible')) return;

            const isMultiple = selectEl.hasAttribute('multiple');
            const rawValue = form[fieldName];
            const targetValue = isMultiple
                ? (Array.isArray(rawValue) ? rawValue.map(String) : [])
                : (rawValue !== null && rawValue !== undefined ? String(rawValue) : '');

            if (!isMultiple && targetValue !== '') {
                const exists = Array.from(selectEl.options).some((opt) => String(opt.value) === targetValue);
                if (!exists) {
                    const dynamicOption = document.createElement('option');
                    dynamicOption.value = targetValue;
                    dynamicOption.textContent = String(labels[fieldName] ?? `#${targetValue}`);
                    selectEl.appendChild(dynamicOption);
                }
            }

            selectEl.dataset.gappSyncing = '1';
            if (!isMultiple && targetValue === '') {
                let emptyOpt = Array.from(selectEl.options).find((opt) => opt.value === '');
                if (!emptyOpt) {
                    emptyOpt = document.createElement('option');
                    emptyOpt.value = '';
                    emptyOpt.textContent = '';
                    selectEl.insertBefore(emptyOpt, selectEl.firstChild);
                } else {
                    emptyOpt.textContent = '';
                }
                Array.from(selectEl.options).forEach((opt) => {
                    opt.removeAttribute('selected');
                    opt.selected = (opt.value === '');
                });
                selectEl.value = '';
                $select.val(null).trigger('change.select2');
                const s2Instance = $select.data('select2');
                if (s2Instance) {
                    s2Instance.$dropdown?.find('.select2-search__field')?.val('');
                    if (typeof s2Instance.trigger === 'function') {
                        s2Instance.trigger('selection:update', { data: [] });
                    }
                }
            } else {
                $select.val(targetValue).trigger('change.select2');
            }
            delete selectEl.dataset.gappSyncing;
        });

        Select2Adapter.syncDisabled(rootEl, resolvedSelector);
    }

    /**
     * Synchronise l'état `disabled` entre `<select class="select2">` et son conteneur visuel Select2.
     * @param {HTMLElement} rootEl
     * @param {string} selector
     */
    static syncDisabled(rootEl, selector = 'select.select2') {
        const resolvedSelector = Select2Adapter.resolveSelector(selector);

        if (AuiSelectBridge.isActive()) {
            AuiSelectBridge.syncDisabled(rootEl, resolvedSelector);
            return;
        }

        const $ = window.jQuery;
        if (!$ || !$.fn || typeof $.fn.select2 !== 'function' || !rootEl || typeof rootEl.querySelectorAll !== 'function') {
            return;
        }

        rootEl.querySelectorAll(resolvedSelector).forEach((selectEl) => {
            const $select = $(selectEl);
            if (!$select.hasClass('select2-hidden-accessible')) return;

            const isDisabled = Boolean(selectEl.disabled);
            $select.prop('disabled', isDisabled);

            const select2Instance = $select.data('select2');
            if (select2Instance?.options && typeof select2Instance.options.set === 'function') {
                select2Instance.options.set('disabled', isDisabled);
            }

            const container = selectEl.nextElementSibling;
            if (container && container.classList.contains('select2-container')) {
                container.classList.toggle('select2-container--disabled', isDisabled);
                const selection = container.querySelector('.select2-selection');
                if (selection) {
                    selection.setAttribute('aria-disabled', isDisabled ? 'true' : 'false');
                }
            }
        });
    }

    /**
     * Applique l'état `.is-invalid` sur les conteneurs Select2 en cas d'erreur 422.
     * @param {HTMLElement} rootEl
     * @param {Record<string, any>} errors
     * @param {string} selector
     */
    static syncErrors(rootEl, errors = {}, selector = 'select.select2') {
        if (!rootEl || typeof rootEl.querySelectorAll !== 'function') {
            return;
        }

        const resolvedSelector = Select2Adapter.resolveSelector(selector);

        if (AuiSelectBridge.isActive()) {
            AuiSelectBridge.syncErrors(rootEl, errors, resolvedSelector);
            return;
        }

        rootEl.querySelectorAll(resolvedSelector).forEach((selectEl) => {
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
     * Mémorise les options initiales d'un `<select>` avant tout filtrage dynamique côté client.
     * @param {HTMLSelectElement} selectEl
     */
    static cacheInitialOptions(selectEl) {
        if (!selectEl || Array.isArray(selectEl._gappInitialOptions)) {
            return;
        }
        selectEl._gappInitialOptions = Array.from(selectEl.options)
            .filter((opt) => opt.value !== '')
            .map((opt) => ({
                id: opt.value,
                toString: opt.textContent.trim(),
                ...(opt.dataset?.color ? { color: opt.dataset.color } : {}),
                ...(opt.dataset?.syscolor ? { color_slug: opt.dataset.syscolor } : {}),
            }));
    }

    /**
     * Restaure les options initiales mémorisées sur un `<select>` (utile en ouverture Édition après Création).
     * @param {HTMLSelectElement} selectEl
     * @param {any} selectedValue
     */
    static restoreInitialOptions(selectEl, selectedValue = '') {
        if (!selectEl || !Array.isArray(selectEl._gappInitialOptions)) {
            return selectedValue;
        }
        return Select2Adapter.updateOptions(selectEl, selectEl._gappInitialOptions, selectedValue);
    }

    /**
     * Met à jour dynamiquement les options d'un `<select class="select2">` lors d'une cascade filtre ou formulaire.
     * @param {HTMLSelectElement} selectEl
     * @param {Array<Record<string, any>>} items
     * @param {any} selectedValue
     * @returns {string | string[]}
     */
    static updateOptions(selectEl, items = [], selectedValue = '') {
        if (!selectEl) {
            return selectEl?.hasAttribute?.('multiple') ? [] : '';
        }

        Select2Adapter.cacheInitialOptions(selectEl);

        const $ = window.jQuery;
        const isMultiple = selectEl.hasAttribute('multiple');
        const fragment = document.createDocumentFragment();

        if (!isMultiple) {
            const emptyOpt = document.createElement('option');
            emptyOpt.value = '';
            emptyOpt.textContent = '';
            fragment.appendChild(emptyOpt);
        }

        const validValues = new Set();
        const desiredList = Array.isArray(selectedValue)
            ? selectedValue.map(String)
            : (selectedValue !== null && selectedValue !== undefined && selectedValue !== '' ? [String(selectedValue)] : []);

        items.forEach((item) => {
            const val = String(item.id ?? item.value ?? '');
            if (val === '') return;
            validValues.add(val);
            const option = document.createElement('option');
            option.value = val;
            option.textContent = Select2Adapter.resolveOptionLabel(item, val);
            const color = item.color ?? item.hex ?? item.sysColor_hex ?? item.sys_color_hex ?? item.sys_color?.hex ?? null;
            if (color) {
                option.dataset.color = String(color);
            }
            const colorSlug = item.color_slug ?? item.sysColor_color_slug ?? item.sys_color_color_slug ?? item.sys_color?.reference ?? item.sys_color?.name ?? null;
            if (colorSlug) {
                option.dataset.syscolor = String(colorSlug);
            }
            if (isMultiple && desiredList.includes(val)) {
                option.selected = true;
            }
            fragment.appendChild(option);
        });

        const nextVal = isMultiple
            ? desiredList.filter((v) => validValues.has(v))
            : (desiredList[0] && validValues.has(desiredList[0]) ? desiredList[0] : '');

        selectEl.dataset.gappSyncing = '1';
        selectEl.innerHTML = '';
        selectEl.appendChild(fragment);
        if (!isMultiple) {
            selectEl.value = nextVal;
        }
        if ($ && $(selectEl).hasClass('select2-hidden-accessible')) {
            const $select = $(selectEl);
            if (!isMultiple && nextVal === '') {
                $select.val(null).trigger('change.select2');
                const s2Instance = $select.data('select2');
                if (s2Instance && typeof s2Instance.trigger === 'function') {
                    s2Instance.trigger('selection:update', { data: [] });
                }
            } else {
                $select.val(nextVal).trigger('change.select2');
            }
        }
        delete selectEl.dataset.gappSyncing;

        if (AuiSelectBridge.isActive()) {
            AuiSelectBridge.refresh(selectEl);
        }

        const rootScope = selectEl.parentElement || selectEl.closest('[data-gapp-modal], .iziModal, .modal');
        if (rootScope) {
            const scopeSelector = selectEl.hasAttribute('data-gapp-filter')
                ? 'select.select2[data-gapp-filter]'
                : 'select.select2';
            Select2Adapter.syncDisabled(rootScope, scopeSelector);
        }

        return nextVal;
    }
}
