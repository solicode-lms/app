import { HttpClient } from '../core/HttpClient';
import { IziModalAdapter } from '../core/IziModalAdapter';
import { Notifier } from '../core/Notifier';
import { RichTextAdapter } from '../core/RichTextAdapter';

/**
 * Composant Alpine.js générique pour les formulaires Création / Édition / Édition en masse
 * à l'intérieur d'un conteneur `.iziModal`.
 *
 * Configuration supportée :
 * - afterCreateAction : 'close' (défaut) | 'edit' (bascule automatiquement en mode édition après création)
 */
export function entityFormModal(config = {}) {
    const defaultFields = config.defaultFields || {};

    return {
        entity: config.entity || 'entity',
        urls: config.urls || {},
        createTitle: config.createTitle || 'Ajouter',
        editTitlePrefix: config.editTitlePrefix || 'Modifier',
        bulkTitlePrefix: config.bulkTitlePrefix || 'Édition en masse',
        bulkIdsKey: config.bulkIdsKey || `${config.entity || 'entity'}_ids`,
        afterCreateAction: config.afterCreateAction || 'close',

        modalEl: null,
        mode: 'create', // 'create' | 'edit' | 'bulk'
        entityId: null,
        bulkIds: [],
        bulkFields: [],
        form: { ...defaultFields },
        errors: {},
        generalError: '',
        submitting: false,

        init() {
            this.modalEl = this.$el.closest('.iziModal');
            if (this.modalEl) {
                IziModalAdapter.ensureInit(this.modalEl, {
                    title: this.createTitle,
                    headerColor: config.headerColor || '#17a2b8',
                    width: config.width || 900,
                });

                this.modalEl.addEventListener('gapp:modal-closed', () => {
                    this.resetValidation();
                });
            }

            RichTextAdapter.initIn(this.$el, (fieldName, value) => {
                this.form[fieldName] = value;
            });

            window.addEventListener('gapp:open-create', (event) => {
                if (event.detail?.entity === this.entity) {
                    this.openCreate();
                }
            });

            window.addEventListener('gapp:open-edit', (event) => {
                if (event.detail?.entity === this.entity) {
                    this.openEdit(event.detail);
                }
            });

            window.addEventListener('gapp:open-bulk-edit', (event) => {
                if (event.detail?.entity === this.entity) {
                    this.openBulkEdit(event.detail);
                }
            });
        },

        resetValidation() {
            this.errors = {};
            this.generalError = '';
            this.submitting = false;
            RichTextAdapter.syncErrors(this.$el, {});
        },

        resetForm(values = {}) {
            const next = {};
            Object.keys(defaultFields).forEach((key) => {
                next[key] = values[key] ?? defaultFields[key] ?? '';
            });
            this.form = next;

            this.$nextTick(() => {
                RichTextAdapter.syncFromForm(this.$el, this.form);
            });
        },

        openCreate() {
            this.mode = 'create';
            this.entityId = null;
            this.bulkIds = [];
            this.bulkFields = [];
            this.resetValidation();
            this.resetForm();

            IziModalAdapter.open(this.modalEl, {
                title: this.createTitle,
                headerColor: config.headerColor || '#17a2b8',
                width: config.width || 900,
            });
        },

        async openEdit(detail = {}) {
            this.mode = 'edit';
            this.entityId = detail.item?.id || detail.id;
            this.bulkIds = [];
            this.bulkFields = [];
            this.resetValidation();

            const itemLabel = detail.item?.label || detail.item?.code || `#${this.entityId}`;
            IziModalAdapter.open(this.modalEl, {
                title: `${this.editTitlePrefix} : ${itemLabel}`,
                headerColor: config.headerColor || '#17a2b8',
                width: config.width || 900,
            });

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
                    const loadedLabel = loaded.label || loaded.code || `#${this.entityId}`;
                    IziModalAdapter.setTitle(this.modalEl, `${this.editTitlePrefix} : ${loadedLabel}`);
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

            this.mode = 'bulk';
            this.entityId = null;
            this.bulkIds = ids;
            this.bulkFields = [];
            this.resetValidation();
            this.resetForm();

            IziModalAdapter.open(this.modalEl, {
                title: `${this.bulkTitlePrefix} (${ids.length})`,
                headerColor: config.headerColor || '#17a2b8',
                width: config.width || 900,
            });
        },

        close() {
            IziModalAdapter.close(this.modalEl);
        },

        focusFirstError() {
            this.$nextTick(() => {
                RichTextAdapter.syncErrors(this.$el, this.errors);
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

                window.dispatchEvent(new CustomEvent('gapp:saved', {
                    detail: { entity: this.entity, item: response.item || null, mode: this.mode },
                }));

                // Comportement configurable après création : fermer ('close') ou passer en édition ('edit')
                if (this.mode === 'create' && this.afterCreateAction === 'edit' && response.item?.id) {
                    this.mode = 'edit';
                    this.entityId = response.item.id;
                    this.resetForm(response.item);
                    const itemLabel = response.item.label || response.item.code || `#${this.entityId}`;
                    IziModalAdapter.setTitle(this.modalEl, `${this.editTitlePrefix} : ${itemLabel}`);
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
