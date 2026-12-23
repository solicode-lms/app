import { HttpClient } from '../core/HttpClient';
import { IziModalAdapter } from '../core/IziModalAdapter';
import { Notifier } from '../core/Notifier';
import { RichTextAdapter } from '../core/RichTextAdapter';
import { Select2Adapter } from '../core/Select2Adapter';
import { DateTimeAdapter } from '../core/DateTimeAdapter';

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
        editableFields: Array.isArray(config.editableFields) ? config.editableFields : [],
        editOnFullScreen: Boolean(config.editOnFullScreen),
        localStorageKey: config.localStorageKey || null,
        form: { ...defaultFields },
        errors: {},
        generalError: '',
        submitting: false,
        calculating: false,
        defaultLabels: {},
        _bulkReady: false,
        _calculTimer: null,

        init() {
            this.modalEl = this.$el.closest('.iziModal');
            if (this.modalEl) {
                IziModalAdapter.ensureInit(this.modalEl, {
                    title: this.createTitle,
                    headerColor: config.headerColor || '#17a2b8',
                    width: config.width || 900,
                });

                this.modalEl.addEventListener('gapp:modal-closed', () => {
                    this._bulkReady = false;
                    this.resetValidation();
                    this.activeTab = 'main';
                    this.clearChildScopes();
                });
            }

            const syncField = (fieldName, value) => {
                this.form[fieldName] = value;
                this.markBulkField(fieldName);
            };

            RichTextAdapter.initIn(this.$el, syncField);
            Select2Adapter.initIn(this.$el, syncField);
            DateTimeAdapter.initIn(this.$el, syncField);
            this.bindDataCalculInputs();

            this.$watch('activeTab', () => {
                if (this.modalEl) {
                    IziModalAdapter.scrollToTop(this.modalEl);
                }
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
        },

        matchesChannel(detail = {}) {
            return detail.channel ? detail.channel === this.channel : detail.entity === this.entity;
        },

        isLocked(field) {
            return this.lockedFields.includes(field);
        },

        canEditField(field) {
            if (!Array.isArray(this.editableFields) || this.editableFields.length === 0) {
                return true;
            }

            return this.editableFields.includes(field);
        },

        bindDataCalculInputs() {
            if (!this.urls.dataCalcul) return;

            this.$el.querySelectorAll('[data-calcul="true"]').forEach((el) => {
                const evt = el.tagName === 'SELECT' || el.type === 'checkbox' || el.type === 'radio'
                    ? 'change'
                    : 'input';

                el.addEventListener(evt, () => {
                    clearTimeout(this._calculTimer);
                    this._calculTimer = setTimeout(() => {
                        this.runDataCalcul();
                    }, 500);
                });
            });
        },

        async runDataCalcul() {
            if (!this.urls.dataCalcul || this.mode === 'bulk') return;
            this.calculating = true;
            try {
                const response = await HttpClient.post(this.urls.dataCalcul, {
                    id: this.entityId,
                    ...this.form,
                });
                const computed = response?.entity;
                if (computed && typeof computed === 'object') {
                    Object.keys(defaultFields).forEach((key) => {
                        if (computed[key] !== undefined && computed[key] !== null) {
                            this.form[key] = computed[key];
                        }
                    });
                    this.$nextTick(() => {
                        RichTextAdapter.syncFromForm(this.$el, this.form);
                        Select2Adapter.syncFromForm(this.$el, this.form);
                        DateTimeAdapter.syncFromForm(this.$el, this.form);
                    });
                }
            } catch (_) {
                // Erreur silencieuse sur recalcul temps réel
            } finally {
                this.calculating = false;
            }
        },

        restoreLocalDefaults() {
            if (!this.localStorageKey) return {};
            try {
                const raw = window.localStorage.getItem(this.localStorageKey);
                return raw ? JSON.parse(raw) : {};
            } catch (_) {
                return {};
            }
        },

        saveLocalDefaults() {
            if (!this.localStorageKey || this.mode !== 'create') return;
            try {
                const snapshot = {};
                Object.keys(this.form).forEach((key) => {
                    if (!this.isLocked(key)) {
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
            RichTextAdapter.syncErrors(this.$el, {});
            Select2Adapter.syncErrors(this.$el, {});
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
                RichTextAdapter.syncFromForm(this.$el, this.form);
                Select2Adapter.syncFromForm(this.$el, this.form, 'select.select2', this.defaultLabels || {});
                DateTimeAdapter.syncFromForm(this.$el, this.form);
            });
        },

        openCreate(detail = {}) {
            this._bulkReady = false;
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
            this.resetForm({ ...this.restoreLocalDefaults(), ...(detail.defaults || {}) });

            IziModalAdapter.open(this.modalEl, {
                title: this.createTitle,
                headerColor: config.headerColor || '#17a2b8',
                width: config.width || 900,
                fullscreen: this.editOnFullScreen,
            });
        },

        async openEdit(detail = {}) {
            this._bulkReady = false;
            this.mode = 'edit';
            this.activeTab = 'main';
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
            IziModalAdapter.open(this.modalEl, {
                title: `${this.editTitlePrefix} : ${itemLabel}`,
                headerColor: config.headerColor || '#17a2b8',
                width: config.width || 900,
                fullscreen: this.editOnFullScreen,
            });

            this.notifyChildScopes(this.entityId, itemLabel);

            if (detail.item && Object.keys(defaultFields).every((k) => k in detail.item)) {
                this.resetForm(detail.item);
                return;
            }

            if (this.urls.show && this.entityId) {
                IziModalAdapter.setLoading(this.modalEl, true);
                try {
                    const payload = await HttpClient.get(this.urls.show.replace(':id', this.entityId));
                    const loaded = payload.item || payload;
                    this.resetForm(loaded);
                    const loadedLabel = loaded.label || loaded.code || loaded.nom || loaded.titre || `#${this.entityId}`;
                    IziModalAdapter.setTitle(this.modalEl, `${this.editTitlePrefix} : ${loadedLabel}`);
                    this.notifyChildScopes(this.entityId, loadedLabel);
                } catch (error) {
                    Notifier.error(error.message || "Impossible de charger l'élément.");
                    this.close();
                } finally {
                    IziModalAdapter.setLoading(this.modalEl, false);
                }
            }
        },

        openBulkEdit(detail = {}) {
            const ids = Array.isArray(detail.ids) ? detail.ids : [];
            if (ids.length === 0) return;

            this._bulkReady = false;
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
            IziModalAdapter.close(this.modalEl);
        },

        focusFirstError() {
            this.$nextTick(() => {
                this.activeTab = 'main';
                RichTextAdapter.syncErrors(this.$el, this.errors);
                Select2Adapter.syncErrors(this.$el, this.errors);
                const firstInvalid = this.$el.querySelector('.is-invalid, .richText_is_invalid');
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
            RichTextAdapter.syncErrors(this.$el, {});
            Select2Adapter.syncErrors(this.$el, {});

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
