import { HttpClient } from '../core/HttpClient';
import { IziModalAdapter } from '../core/IziModalAdapter';
import { Notifier } from '../core/Notifier';
import { RichTextAdapter } from '../core/RichTextAdapter';
import { Select2Adapter } from '../core/Select2Adapter';
import { DateTimeAdapter } from '../core/DateTimeAdapter';
import { FieldHandlerRegistry } from '../core/FieldHandlerRegistry';

/**
 * Composant Alpine.js générique pour les formulaires Création / Édition / Édition en masse
 * à l'intérieur d'un conteneur `.iziModal`, avec support natif du `edit_has_many` récursif.
 */
export function entityFormModal(config = {}) {
    const defaultFields = config.defaultFields || {};

    return {
        entity: config.entity || 'entity',
        channel: config.channel || config.entity || 'entity',
        urls: config.urls || {},
        createTitle: config.createTitle || 'Ajouter',
        editTitlePrefix: config.editTitlePrefix || 'Modifier',
        bulkTitlePrefix: config.bulkTitlePrefix || 'Édition en masse',
        bulkIdsKey: config.bulkIdsKey || `${config.entity || 'entity'}_ids`,
        afterCreateAction: config.afterCreateAction || 'close', // 'close' | 'edit'
        editHasMany: Boolean(config.editHasMany),
        hasMany: Array.isArray(config.hasMany) ? config.hasMany : [],

        modalEl: null,
        mode: 'create', // 'create' | 'edit' | 'bulk'
        activeTab: 'main',
        entityId: null,
        bulkIds: [],
        bulkFields: [],
        lockedFields: Array.isArray(config.lockedFields) ? config.lockedFields : [],
        immutableFields: Array.isArray(config.immutableFields) ? config.immutableFields : [],
        readOnlyFields: Array.isArray(config.readOnlyFields) ? config.readOnlyFields : [],
        computedFields: (config.computedFields && typeof config.computedFields === 'object' && !Array.isArray(config.computedFields)) ? config.computedFields : {},
        optionDefaults: (config.optionDefaults && typeof config.optionDefaults === 'object') ? config.optionDefaults : {},
        editableFields: Array.isArray(config.editableFields) ? config.editableFields : [],
        editOnFullScreen: Boolean(config.editOnFullScreen),
        localStorageKey: config.localStorageKey || null,
        localStorageFields: Array.isArray(config.localStorageFields) ? config.localStorageFields : null,
        form: { ...defaultFields },
        errors: {},
        generalError: '',
        isOpen: false,
        submitting: false,
        calculating: false,
        defaultLabels: {},
        _bulkReady: false,
        _calculTimer: null,
        _calculGeneration: 0,
        _lastComputedSig: null,
        _dropdownGenerations: {},
        _rootEl: null,

        init() {
            this._rootEl = this.$el;
            this.modalEl = this.$el.closest('[data-gapp-modal], .iziModal');
            if (this.modalEl) {
                IziModalAdapter.ensureInit(this.modalEl, {
                    title: this.createTitle,
                    headerColor: config.headerColor || '#17a2b8',
                    width: config.width || 900,
                });

                this.modalEl.addEventListener('gapp:modal-closed', () => {
                    RichTextAdapter.exitAllFullscreen();
                    this.isOpen = false;
                    this._bulkReady = false;
                    this._calculGeneration += 1;
                    clearTimeout(this._calculTimer);
                    this.calculating = false;
                    this.resetValidation();
                    this.activeTab = 'main';
                    this.clearChildScopes();
                    IziModalAdapter.setLoading(this.modalEl, false);
                });
            }

            const syncField = (fieldName, value) => {
                this.form[fieldName] = value;
                this.markBulkField(fieldName);
                if (this.isOpen && this.mode === 'create') {
                    this.handleDynamicDropdowns(fieldName, value);
                }
                if (this.isOpen && (this.mode === 'create' || this.mode === 'edit')) {
                    this.handleScopeEditContexts(fieldName, value);
                    const fieldEl = this.formRootEl()?.querySelector(`[name="${fieldName}"], [name="${fieldName}[]"]`);
                    const onChangeHandler = fieldEl?.dataset?.gappOnChange;
                    if (onChangeHandler) {
                        this.triggerFieldHandler(onChangeHandler, fieldName, value);
                    }
                }
            };

            const formRoot = this.formRootEl();
            RichTextAdapter.initIn(formRoot, syncField);
            Select2Adapter.initIn(formRoot, syncField, 'select.select2:not([data-gapp-filter])');
            DateTimeAdapter.initIn(formRoot, syncField);
            formRoot?.querySelectorAll('[data-target-dynamic-dropdown]').forEach((sourceEl) => {
                this.parseDynamicDropdownTargets(sourceEl).forEach((tgt) => {
                    const targetEl = this.resolveDynamicTargetElement(tgt.selector);
                    if (targetEl) {
                        Select2Adapter.cacheInitialOptions(targetEl);
                    }
                });
            });
            formRoot?.querySelectorAll('[data-scope-edit-source-field]').forEach((targetEl) => {
                Select2Adapter.cacheInitialOptions(targetEl);
            });
            this.bindDataCalculInputs();

            this.$watch('submitting', (val) => {
                if (this.modalEl) {
                    IziModalAdapter.setLoading(this.modalEl, Boolean(val || this.calculating));
                }
            });
            this.$watch('calculating', (val) => {
                if (this.modalEl) {
                    IziModalAdapter.setLoading(this.modalEl, Boolean(this.submitting || val));
                }
            });

            this.$watch('activeTab', () => {
                if (this.modalEl) {
                    IziModalAdapter.scrollToTop(this.modalEl);
                }
            });

            this.$watch('mode', () => {
                this.$nextTick(() => {
                    Select2Adapter.syncDisabled(this.formRootEl(), 'select.select2:not([data-gapp-filter])');
                });
            });

            window.addEventListener('gapp:open-create', (event) => {
                if (this.matchesChannel(event.detail)) {
                    this.openCreate(event.detail);
                }
            });

            window.addEventListener('gapp:open-edit', (event) => {
                if (this.matchesChannel(event.detail)) {
                    this.openEdit(event.detail);
                }
            });

            window.addEventListener('gapp:open-bulk-edit', (event) => {
                if (this.matchesChannel(event.detail)) {
                    this.openBulkEdit(event.detail);
                }
            });

            window.addEventListener('keydown', (event) => {
                if (!(event.ctrlKey || event.metaKey) || event.key.toLowerCase() !== 's') {
                    return;
                }
                if (!this.isOpen || this.activeTab !== 'main') {
                    return;
                }
                const auiModalName = this.modalEl?.dataset?.auiModalName;
                if (auiModalName && window.Alpine?.store?.('activeUi')) {
                    if (!window.Alpine.store('activeUi').isTopModal(auiModalName)) {
                        return;
                    }
                } else if (IziModalAdapter.activeStack.length > 0) {
                    const topEntry = IziModalAdapter.activeStack[IziModalAdapter.activeStack.length - 1];
                    if (topEntry?.element && topEntry.element !== this.modalEl) {
                        return;
                    }
                }
                event.preventDefault();
                this.submit();
            });
        },

        formRootEl() {
            const root = this._rootEl || this.$el;
            return root?.querySelector('form.crud-form') || root;
        },

        matchesChannel(detail = {}) {
            return detail.channel ? detail.channel === this.channel : detail.entity === this.entity;
        },

        isLocked(field) {
            return this.lockedFields.includes(field)
                || ((this.mode === 'edit' || this.mode === 'bulk') && this.immutableFields.includes(field));
        },

        isReadOnly(field) {
            return this.mode !== 'bulk' && this.readOnlyFields.includes(field);
        },

        setOptionDefaults(field, map) {
            if (!field) return;
            this.optionDefaults[field] = (map && typeof map === 'object') ? map : {};
        },

        syncFormAdapters() {
            this.$nextTick(() => {
                const formRoot = this.formRootEl();
                RichTextAdapter.syncFromForm(formRoot, this.form);
                Select2Adapter.syncFromForm(formRoot, this.form, 'select.select2:not([data-gapp-filter])', this.defaultLabels || {});
                DateTimeAdapter.syncFromForm(formRoot, this.form);
            });
        },

        canEditField(field) {
            if (!Array.isArray(this.editableFields) || this.editableFields.length === 0) {
                return true;
            }

            if (this.mode !== 'bulk' && this.isLocked(field)) {
                return true;
            }

            return this.editableFields.includes(field);
        },

        resolveComputedTargets(triggerField) {
            const cfg = this.computedFields?.[triggerField];
            if (Array.isArray(cfg)) return cfg;
            if (cfg && Array.isArray(cfg.targets)) return cfg.targets;
            return [];
        },

        parseDynamicDropdownTargets(sourceEl) {
            if (!sourceEl) return [];
            const rawSelectors = sourceEl.dataset.targetDynamicDropdown || '';
            const rawUrls = sourceEl.dataset.targetDynamicDropdownApiUrl || '';
            const rawFilters = sourceEl.dataset.targetDynamicDropdownFilter || '';
            if (!rawSelectors || !rawUrls || !rawFilters) return [];

            const selectors = rawSelectors.split(',').map((s) => s.trim()).filter(Boolean);
            const urls = rawUrls.split(',').map((u) => u.trim()).filter(Boolean);
            const filters = rawFilters.split(',').map((f) => f.trim()).filter(Boolean);
            if (!selectors.length || !urls.length || !filters.length) return [];

            return selectors.map((selector, idx) => ({
                selector,
                apiUrl: urls[idx] || urls[0],
                filterParam: filters[idx] || filters[0],
            }));
        },

        resolveDynamicTargetElement(selector) {
            const formRoot = this.formRootEl();
            if (!formRoot || !selector) return null;
            try {
                const direct = formRoot.querySelector(selector);
                if (direct) return direct;
            } catch (_) {
                // Sélecteur non standard
            }
            if (selector.startsWith('#')) {
                const rawName = selector.slice(1).trim();
                if (rawName) {
                    return formRoot.querySelector(`[name="${rawName}"], [name="${rawName}[]"]`);
                }
            }
            return null;
        },

        restoreAllDynamicDropdownInitialOptions() {
            const formRoot = this.formRootEl();
            if (!formRoot) return;
            formRoot.querySelectorAll('[data-target-dynamic-dropdown]').forEach((sourceEl) => {
                this.parseDynamicDropdownTargets(sourceEl).forEach((tgt) => {
                    const targetEl = this.resolveDynamicTargetElement(tgt.selector);
                    if (!targetEl) return;
                    const targetField = (targetEl.getAttribute('name') || '').replace(/\[\]$/, '');
                    Select2Adapter.restoreInitialOptions(targetEl, targetField ? this.form[targetField] : '');
                });
            });
            formRoot.querySelectorAll('[data-scope-edit-source-field]').forEach((targetEl) => {
                const targetField = (targetEl.getAttribute('name') || '').replace(/\[\]$/, '');
                Select2Adapter.restoreInitialOptions(targetEl, targetField ? this.form[targetField] : '');
            });
        },

        async handleScopeEditContexts(sourceField, value, options = {}) {
            const formRoot = this.formRootEl();
            if (!formRoot || !sourceField) return;

            const targets = Array.from(formRoot.querySelectorAll('[data-scope-edit-source-field]'))
                .filter((el) => (el.dataset.scopeEditSourceField || '').trim() === sourceField);
            if (!targets.length) return;

            const normalizedSource = value === null || value === undefined ? '' : String(value).trim();

            await Promise.all(targets.map(async (targetEl) => {
                const targetField = (targetEl.getAttribute('name') || '').replace(/\[\]$/, '');
                const apiUrl = (targetEl.dataset.scopeEditApiUrl || '').trim();
                const filterParam = (targetEl.dataset.scopeEditFilter || sourceField).trim();
                if (!targetField || !apiUrl || this.isLocked(targetField)) {
                    return;
                }

                Select2Adapter.cacheInitialOptions(targetEl);
                const isMultiple = targetEl.hasAttribute('multiple');

                if (normalizedSource === '') {
                    this._dropdownGenerations[targetField] = (this._dropdownGenerations[targetField] || 0) + 1;
                    this.form[targetField] = isMultiple ? [] : '';
                    Select2Adapter.updateOptions(targetEl, [], this.form[targetField]);
                    return;
                }

                const gen = (this._dropdownGenerations[targetField] || 0) + 1;
                this._dropdownGenerations[targetField] = gen;

                const preservedValue = options.preserveTargetValue ? this.form[targetField] : (isMultiple ? [] : '');
                if (!options.preserveTargetValue) {
                    this.form[targetField] = isMultiple ? [] : '';
                    Select2Adapter.updateOptions(targetEl, [], this.form[targetField]);
                }

                try {
                    const response = await HttpClient.get(apiUrl, {
                        filter: filterParam,
                        value: normalizedSource,
                    });
                    if (gen !== this._dropdownGenerations[targetField] || !this.isOpen || (this.mode !== 'create' && this.mode !== 'edit')) {
                        return;
                    }
                    const items = Array.isArray(response)
                        ? response
                        : (Array.isArray(response?.data) ? response.data : []);
                    const applied = Select2Adapter.updateOptions(targetEl, items, preservedValue);
                    this.form[targetField] = isMultiple
                        ? applied
                        : (applied === '' ? '' : (/^\d+$/.test(String(applied)) ? Number(applied) : applied));
                } catch (_) {
                    if (gen === this._dropdownGenerations[targetField]) {
                        this.form[targetField] = isMultiple ? [] : '';
                        Select2Adapter.updateOptions(targetEl, [], this.form[targetField]);
                    }
                }
            }));
        },

        initializeScopeEditContexts() {
            const formRoot = this.formRootEl();
            if (!formRoot) return;
            const seenSources = new Set();
            formRoot.querySelectorAll('[data-scope-edit-source-field]').forEach((targetEl) => {
                const sourceField = (targetEl.dataset.scopeEditSourceField || '').trim();
                if (!sourceField || seenSources.has(sourceField)) return;
                seenSources.add(sourceField);
                this.handleScopeEditContexts(sourceField, this.form[sourceField], {
                    initial: true,
                    preserveTargetValue: true,
                });
            });
        },

        async handleDynamicDropdowns(sourceField, value, options = {}) {
            const formRoot = this.formRootEl();
            if (!formRoot || !sourceField) return;
            const sourceEl = formRoot.querySelector(`[name="${sourceField}"], [name="${sourceField}[]"]`);
            if (!sourceEl || !sourceEl.dataset?.targetDynamicDropdown) return;

            const targets = this.parseDynamicDropdownTargets(sourceEl);
            if (!targets.length) return;

            const normalizedSource = value === null || value === undefined ? '' : String(value).trim();
            const isInitialLockedSource = Boolean(options.initial && this.isLocked(sourceField));

            await Promise.all(targets.map(async (tgt) => {
                const targetEl = this.resolveDynamicTargetElement(tgt.selector);
                if (!targetEl) return;

                const targetField = (targetEl.getAttribute('name') || '').replace(/\[\]$/, '');
                if (!targetField || this.isLocked(targetField)) {
                    return;
                }

                Select2Adapter.cacheInitialOptions(targetEl);
                const isMultiple = targetEl.hasAttribute('multiple');

                if (normalizedSource === '') {
                    this._dropdownGenerations[targetField] = (this._dropdownGenerations[targetField] || 0) + 1;
                    this.form[targetField] = isMultiple ? [] : '';
                    Select2Adapter.updateOptions(targetEl, [], this.form[targetField]);
                    return;
                }

                if (isInitialLockedSource && Array.isArray(targetEl._gappInitialOptions) && targetEl._gappInitialOptions.length > 0) {
                    Select2Adapter.restoreInitialOptions(targetEl, this.form[targetField]);
                    return;
                }

                const gen = (this._dropdownGenerations[targetField] || 0) + 1;
                this._dropdownGenerations[targetField] = gen;

                const preservedValue = options.preserveTargetValue ? this.form[targetField] : (isMultiple ? [] : '');
                if (!options.preserveTargetValue) {
                    this.form[targetField] = isMultiple ? [] : '';
                    Select2Adapter.updateOptions(targetEl, [], this.form[targetField]);
                }

                try {
                    const response = await HttpClient.get(tgt.apiUrl, {
                        filter: tgt.filterParam,
                        value: normalizedSource,
                    });
                    if (gen !== this._dropdownGenerations[targetField] || !this.isOpen || this.mode !== 'create') {
                        return;
                    }
                    const items = Array.isArray(response)
                        ? response
                        : (Array.isArray(response?.data) ? response.data : []);
                    const applied = Select2Adapter.updateOptions(targetEl, items, preservedValue);
                    this.form[targetField] = isMultiple
                        ? applied
                        : (applied === '' ? '' : (/^\d+$/.test(String(applied)) ? Number(applied) : applied));

                    window.dispatchEvent(new CustomEvent('gapp:dynamic-dropdown-updated', {
                        detail: {
                            entity: this.entity,
                            channel: this.channel,
                            sourceField,
                            targetField,
                            items,
                        },
                    }));
                } catch (_) {
                    if (gen === this._dropdownGenerations[targetField]) {
                        this.form[targetField] = isMultiple ? [] : '';
                        Select2Adapter.updateOptions(targetEl, [], this.form[targetField]);
                    }
                }
            }));
        },

        initializeCreateDynamicDropdowns() {
            const formRoot = this.formRootEl();
            if (!formRoot) return;
            formRoot.querySelectorAll('[data-target-dynamic-dropdown]').forEach((sourceEl) => {
                const sourceField = (sourceEl.getAttribute('name') || '').replace(/\[\]$/, '');
                if (!sourceField) return;
                this.handleDynamicDropdowns(sourceField, this.form[sourceField], {
                    initial: true,
                    preserveTargetValue: true,
                });
            });
        },

        handleComputedTrigger(triggerField, rawValue) {
            if (this.mode === 'bulk') return;
            const targets = this.resolveComputedTargets(triggerField);
            if (targets.length === 0) return;

            const normalizedVal = (rawValue === null || rawValue === undefined) ? '' : rawValue;
            const sig = `${triggerField}::${String(normalizedVal)}`;
            if (this._lastComputedSig === sig) {
                return;
            }
            this._lastComputedSig = sig;
            queueMicrotask(() => {
                if (this._lastComputedSig === sig) {
                    this._lastComputedSig = null;
                }
            });

            if (String(normalizedVal) === '') {
                this._calculGeneration += 1;
                targets.forEach((target) => {
                    const fallback = defaultFields[target];
                    this.form[target] = Array.isArray(fallback) ? [...fallback] : (fallback ?? '');
                });
                this.syncFormAdapters();
                return;
            }

            const preset = this.optionDefaults?.[triggerField]?.[String(normalizedVal)];
            if (preset && typeof preset === 'object') {
                this._calculGeneration += 1;
                targets.forEach((target) => {
                    if (preset[target] !== undefined) {
                        this.form[target] = preset[target];
                    }
                });
                this.syncFormAdapters();
                return;
            }

            this.runDataCalcul(targets);
        },

        bindDataCalculInputs() {
            const $ = window.jQuery;
            const formRoot = this.formRootEl();
            if (!formRoot) return;
            Object.keys(this.computedFields || {}).forEach((triggerField) => {
                const el = formRoot.querySelector(`[name="${triggerField}"], [name="${triggerField}[]"]`);
                if (!el) return;

                const readValue = () => {
                    if ($ && $.fn && $.fn.select2 && $(el).hasClass('select2-hidden-accessible')) {
                        return $(el).val();
                    }
                    if (el.type === 'checkbox') return el.checked;
                    return el.value;
                };

                const onTrigger = () => {
                    if (el.dataset.gappSyncing === '1') return;
                    const val = readValue();
                    const normalized = (val === '' || val === null || val === undefined)
                        ? ''
                        : (/^\d+$/.test(String(val)) ? Number(val) : val);
                    this.form[triggerField] = normalized;
                    this.handleComputedTrigger(triggerField, normalized);
                };

                if ($ && el.tagName === 'SELECT') {
                    $(el).on('change.gappComputed select2:select.gappComputed select2:clear.gappComputed', onTrigger);
                } else {
                    const evt = el.tagName === 'SELECT' || el.type === 'checkbox' || el.type === 'radio'
                        ? 'change'
                        : 'input';
                    el.addEventListener(evt, onTrigger);
                }
            });

            if (!this.urls.dataCalcul) return;

            formRoot.querySelectorAll('[data-calcul="true"]').forEach((el) => {
                const fieldName = (el.getAttribute('name') || '').replace(/\[\]$/, '');
                if (fieldName && Object.prototype.hasOwnProperty.call(this.computedFields || {}, fieldName)) {
                    return;
                }

                const evt = el.tagName === 'SELECT' || el.type === 'checkbox' || el.type === 'radio'
                    ? 'change'
                    : 'input';

                el.addEventListener(evt, () => {
                    clearTimeout(this._calculTimer);
                    this._calculTimer = setTimeout(() => {
                        this.runDataCalcul(null);
                    }, 500);
                });
            });
        },

        async triggerFieldHandler(handlerName, field, value) {
            const name = typeof handlerName === 'string' ? handlerName.trim() : '';
            if (!name) return;

            if (name.startsWith('server:')) {
                const serverHandler = name.slice('server:'.length).trim();
                if (serverHandler) {
                    await this.callServerHandler(serverHandler, { __field: field });
                }
                return;
            }

            if (FieldHandlerRegistry.has(name)) {
                await FieldHandlerRegistry.invoke(name, {
                    entity: this.entity,
                    channel: this.channel,
                    mode: this.mode,
                    field,
                    value,
                    form: this.form,
                    modal: this,
                    callServerHandler: (srv, extra = {}) => this.callServerHandler(srv, extra),
                });
                this.syncFormAdapters();
            }
        },

        async callServerHandler(handlerName, extra = {}) {
            if (!this.urls.dataCalcul || this.mode === 'bulk' || !handlerName) return;
            const generation = ++this._calculGeneration;
            this.calculating = true;
            try {
                const response = await HttpClient.post(this.urls.dataCalcul, {
                    id: this.entityId,
                    ...this.form,
                    ...extra,
                    __handler: handlerName,
                });
                if (generation !== this._calculGeneration || !this.isOpen) {
                    return;
                }
                const computed = response?.entity;
                if (computed && typeof computed === 'object') {
                    Object.keys(defaultFields).forEach((key) => {
                        if (computed[key] !== undefined && computed[key] !== null) {
                            this.form[key] = computed[key];
                        }
                    });
                    this.syncFormAdapters();
                }
            } catch (_) {
                // Erreur silencieuse sur traitement nommé
            } finally {
                if (generation === this._calculGeneration) {
                    this.calculating = false;
                }
            }
        },

        async runDataCalcul(targetKeys = null) {
            if (!this.urls.dataCalcul || this.mode === 'bulk') return;
            const generation = ++this._calculGeneration;
            this.calculating = true;
            try {
                const response = await HttpClient.post(this.urls.dataCalcul, {
                    id: this.entityId,
                    ...this.form,
                });
                if (generation !== this._calculGeneration || !this.isOpen) {
                    return;
                }
                const computed = response?.entity;
                if (computed && typeof computed === 'object') {
                    const keys = Array.isArray(targetKeys) ? targetKeys : Object.keys(defaultFields);
                    keys.forEach((key) => {
                        if (computed[key] !== undefined && computed[key] !== null) {
                            this.form[key] = computed[key];
                        }
                    });
                    this.syncFormAdapters();
                }
            } catch (_) {
                // Erreur silencieuse sur recalcul temps réel
            } finally {
                if (generation === this._calculGeneration) {
                    this.calculating = false;
                }
            }
        },

        restoreLocalDefaults() {
            if (!this.localStorageKey) return {};
            try {
                const raw = window.localStorage.getItem(this.localStorageKey);
                const parsed = raw ? JSON.parse(raw) : {};
                if (!parsed || typeof parsed !== 'object' || Array.isArray(parsed)) {
                    return {};
                }
                if (!Array.isArray(this.localStorageFields)) {
                    return parsed;
                }
                const filtered = {};
                this.localStorageFields.forEach((key) => {
                    if (Object.prototype.hasOwnProperty.call(parsed, key)) {
                        filtered[key] = parsed[key];
                    }
                });
                return filtered;
            } catch (_) {
                return {};
            }
        },

        saveLocalDefaults() {
            if (!this.localStorageKey || this.mode !== 'create') return;
            try {
                const allowedKeys = Array.isArray(this.localStorageFields)
                    ? this.localStorageFields
                    : Object.keys(this.form);
                const snapshot = {};
                allowedKeys.forEach((key) => {
                    if (Object.prototype.hasOwnProperty.call(this.form, key) && !this.isLocked(key)) {
                        snapshot[key] = this.form[key];
                    }
                });
                window.localStorage.setItem(this.localStorageKey, JSON.stringify(snapshot));
            } catch (_) {
                // localStorage indisponible
            }
        },

        markBulkField(field) {
            if (this.mode !== 'bulk' || !this._bulkReady || this.isLocked(field)) {
                return;
            }
            if (!this.bulkFields.includes(field)) {
                this.bulkFields.push(field);
            }
        },

        notifyChildScopes(parentId, explicitLabel = null) {
            if (!this.editHasMany || !this.hasMany.length) return;
            const resolvedLabel = explicitLabel
                || this.form?.label
                || this.form?.titre
                || this.form?.nom
                || this.form?.code
                || (parentId ? `#${parentId}` : '');

            window.__gappLastChildScopes = window.__gappLastChildScopes || {};

            this.hasMany.forEach((child) => {
                const scope = parentId ? { [child.foreignKey]: parentId } : {};
                const scopeLabels = parentId && resolvedLabel ? { [child.foreignKey]: String(resolvedLabel) } : {};
                window.__gappLastChildScopes[child.channel] = { scope, scopeLabels };

                window.dispatchEvent(new CustomEvent('gapp:scope-changed', {
                    detail: {
                        channel: child.channel,
                        scope,
                        scopeLabels,
                    },
                }));
            });
        },

        clearChildScopes() {
            if (!this.editHasMany || !this.hasMany.length) return;
            this.notifyChildScopes(null);
        },

        resetValidation() {
            this.errors = {};
            this.generalError = '';
            this.submitting = false;
            const formRoot = this.formRootEl();
            RichTextAdapter.syncErrors(formRoot, {});
            Select2Adapter.syncErrors(formRoot, {}, 'select.select2:not([data-gapp-filter])');
        },

        resetForm(values = {}) {
            const next = {};
            Object.keys(defaultFields).forEach((key) => {
                const fallback = defaultFields[key];
                if (Array.isArray(fallback)) {
                    next[key] = Array.isArray(values[key]) ? [...values[key]] : [...fallback];
                } else {
                    next[key] = values[key] !== undefined && values[key] !== null ? values[key] : (fallback ?? '');
                }
            });
            this.form = next;

            this.$nextTick(() => {
                const formRoot = this.formRootEl();
                RichTextAdapter.syncFromForm(formRoot, this.form);
                Select2Adapter.syncFromForm(formRoot, this.form, 'select.select2:not([data-gapp-filter])', this.defaultLabels || {});
                DateTimeAdapter.syncFromForm(formRoot, this.form);
            });
        },

        openCreate(detail = {}) {
            this._bulkReady = false;
            this.isOpen = true;
            this.mode = 'create';
            this.activeTab = 'main';
            this.entityId = null;
            this.bulkIds = [];
            this.bulkFields = [];
            this.defaultLabels = detail.defaultLabels && typeof detail.defaultLabels === 'object' ? { ...detail.defaultLabels } : {};
            this.lockedFields = [...new Set([
                ...(Array.isArray(config.lockedFields) ? config.lockedFields : []),
                ...(Array.isArray(detail.lockedFields) ? detail.lockedFields : []),
            ])];
            if (Array.isArray(detail.editableFields)) {
                this.editableFields = [...detail.editableFields];
            }
            this.resetValidation();
            this.restoreAllDynamicDropdownInitialOptions();
            const explicitDefaults = detail.defaults && typeof detail.defaults === 'object' ? detail.defaults : {};
            this.resetForm({ ...this.restoreLocalDefaults(), ...explicitDefaults });

            this.$nextTick(() => {
                this.initializeCreateDynamicDropdowns();
                this.initializeScopeEditContexts();
            });

            IziModalAdapter.open(this.modalEl, {
                title: this.createTitle,
                headerColor: config.headerColor || '#17a2b8',
                width: config.width || 900,
                fullscreen: this.editOnFullScreen,
            });
        },

        async openEdit(detail = {}) {
            this._bulkReady = false;
            this.isOpen = true;
            this.mode = 'edit';
            const requestedTab = detail.tab && this.editHasMany
                && this.hasMany.some((child) => (child.tab || child.channel?.split('.').pop()) === detail.tab)
                ? detail.tab
                : 'main';
            this.activeTab = requestedTab;
            this.entityId = detail.item?.id || detail.id;
            this.bulkIds = [];
            this.bulkFields = [];
            this.defaultLabels = {};
            this.lockedFields = [...new Set([
                ...(Array.isArray(config.lockedFields) ? config.lockedFields : []),
                ...(Array.isArray(detail.lockedFields) ? detail.lockedFields : []),
            ])];
            if (Array.isArray(detail.editableFields)) {
                this.editableFields = [...detail.editableFields];
            }
            this.resetValidation();

            const itemLabel = detail.item?.label || detail.item?.code || detail.item?.nom || detail.item?.titre || `#${this.entityId}`;
            this.restoreAllDynamicDropdownInitialOptions();
            IziModalAdapter.open(this.modalEl, {
                title: `${this.editTitlePrefix} : ${itemLabel}`,
                headerColor: config.headerColor || '#17a2b8',
                width: config.width || 900,
                fullscreen: this.editOnFullScreen,
            });

            this.notifyChildScopes(this.entityId, itemLabel);

            if (detail.item && Object.keys(defaultFields).every((k) => k in detail.item)) {
                this.resetForm(detail.item);
                this.$nextTick(() => this.initializeScopeEditContexts());
                return;
            }

            if (this.urls.show && this.entityId) {
                IziModalAdapter.setLoading(this.modalEl, true);
                try {
                    const payload = await HttpClient.get(this.urls.show.replace(':id', this.entityId));
                    const loaded = payload.item || payload;
                    this.resetForm(loaded);
                    this.$nextTick(() => this.initializeScopeEditContexts());
                    const loadedLabel = loaded.label || loaded.code || loaded.nom || loaded.titre || `#${this.entityId}`;
                    IziModalAdapter.setTitle(this.modalEl, `${this.editTitlePrefix} : ${loadedLabel}`);
                    this.notifyChildScopes(this.entityId, loadedLabel);
                } catch (error) {
                    Notifier.error(error.message || "Impossible de charger l'élément.");
                    this.close();
                } finally {
                    IziModalAdapter.setLoading(this.modalEl, Boolean(this.submitting || this.calculating));
                }
            }
        },

        openBulkEdit(detail = {}) {
            const ids = Array.isArray(detail.ids) ? detail.ids : [];
            if (ids.length === 0) return;

            this._bulkReady = false;
            this.isOpen = true;
            this.mode = 'bulk';
            this.activeTab = 'main';
            this.entityId = null;
            this.bulkIds = ids;
            this.bulkFields = [];
            this.lockedFields = [...new Set([
                ...(Array.isArray(config.lockedFields) ? config.lockedFields : []),
                ...(Array.isArray(detail.lockedFields) ? detail.lockedFields : []),
            ])];
            if (Array.isArray(detail.editableFields)) {
                this.editableFields = [...detail.editableFields];
            }
            this.resetValidation();
            this.resetForm();

            this.$nextTick(() => {
                this._bulkReady = true;
            });

            IziModalAdapter.open(this.modalEl, {
                title: `${this.bulkTitlePrefix} (${ids.length})`,
                headerColor: config.headerColor || '#17a2b8',
                width: config.width || 900,
                fullscreen: this.editOnFullScreen,
            });
        },

        close() {
            RichTextAdapter.exitAllFullscreen();
            IziModalAdapter.close(this.modalEl);
        },

        focusFirstError() {
            this.$nextTick(() => {
                this.activeTab = 'main';
                const formRoot = this.formRootEl();
                RichTextAdapter.syncErrors(formRoot, this.errors);
                Select2Adapter.syncErrors(formRoot, this.errors, 'select.select2:not([data-gapp-filter])');
                const firstInvalid = formRoot?.querySelector('.is-invalid, .richText_is_invalid, .aui-input-error, .aui-richtext-error');
                if (firstInvalid) {
                    firstInvalid.scrollIntoView({ behavior: 'smooth', block: 'center' });
                    if (typeof firstInvalid.focus === 'function') {
                        firstInvalid.focus();
                    }
                }
            });
        },

        async submit() {
            if (this.submitting) return;
            this.errors = {};
            this.generalError = '';
            const formRoot = this.formRootEl();
            RichTextAdapter.syncErrors(formRoot, {});
            Select2Adapter.syncErrors(formRoot, {}, 'select.select2:not([data-gapp-filter])');

            if (this.mode === 'bulk' && this.bulkFields.length === 0) {
                this.generalError = 'Veuillez cocher au moins un champ à modifier.';
                return;
            }

            this.submitting = true;

            try {
                let response;

                if (this.mode === 'bulk') {
                    const payload = {
                        [this.bulkIdsKey]: this.bulkIds,
                        fields_modifiables: this.bulkFields,
                    };
                    this.bulkFields.forEach((field) => {
                        payload[field] = this.form[field] ?? null;
                    });
                    response = await HttpClient.post(this.urls.bulkUpdate, payload);
                } else if (this.mode === 'edit' && this.entityId) {
                    response = await HttpClient.put(
                        this.urls.update.replace(':id', this.entityId),
                        this.form
                    );
                } else {
                    response = await HttpClient.post(this.urls.store, this.form);
                }

                Notifier.success(response.message || 'Enregistrement effectué avec succès.');
                this.saveLocalDefaults();

                window.dispatchEvent(new CustomEvent('gapp:saved', {
                    detail: {
                        entity: this.entity,
                        channel: this.channel,
                        item: response.item || null,
                        mode: this.mode,
                        traitement_token: response.traitement_token || null,
                    },
                }));

                // Comportement configurable après création : basculer en édition ('edit') ou fermer ('close')
                if (!this.isOpen) {
                    return;
                }
                if (this.mode === 'create' && this.afterCreateAction === 'edit' && response.item?.id) {
                    this.mode = 'edit';
                    this.entityId = response.item.id;
                    this.resetForm(response.item);
                    const itemLabel = response.item.label || response.item.code || response.item.nom || response.item.titre || `#${this.entityId}`;
                    IziModalAdapter.setTitle(this.modalEl, `${this.editTitlePrefix} : ${itemLabel}`);
                    this.notifyChildScopes(this.entityId);
                    if (this.editHasMany && this.hasMany.length > 0) {
                        this.activeTab = this.hasMany[0].tab || 'articles';
                    }
                } else {
                    this.close();
                }
            } catch (error) {
                if (error.isValidation) {
                    this.errors = error.errors;
                    this.focusFirstError();
                } else {
                    this.generalError = error.message || "Une erreur s'est produite.";
                    Notifier.error(this.generalError);
                }
            } finally {
                this.submitting = false;
            }
        },
    };
}
