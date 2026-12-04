import { HttpClient } from '../core/HttpClient';
import { IziModalAdapter } from '../core/IziModalAdapter';
import { Notifier } from '../core/Notifier';

/**
 * Composant Alpine.js générique pour les formulaires Création / Édition dans iziModal.
 * Doit être monté directement sur l'élément .iziModal afin de préserver la portée Alpine
 * lorsque iziModal déplace le nœud dans <body>.
 */
export function entityFormModal(config = {}) {
    const defaultFields = config.defaultFields || {};

    return {
        entity: config.entity || 'entity',
        urls: config.urls || {},
        createTitle: config.createTitle || 'Ajouter',
        editTitlePrefix: config.editTitlePrefix || 'Modifier',

        mode: 'create',
        entityId: null,
        form: { ...defaultFields },
        errors: {},
        generalError: '',
        submitting: false,

        init() {
            IziModalAdapter.ensureInit(this.$el, {
                title: this.createTitle,
                headerColor: config.headerColor || '#17a2b8',
                width: config.width || 900,
                onClosed: () => {
                    this.resetValidation();
                },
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
        },

        resetValidation() {
            this.errors = {};
            this.generalError = '';
            this.submitting = false;
        },

        resetForm(values = {}) {
            const next = {};
            Object.keys(defaultFields).forEach((key) => {
                next[key] = values[key] ?? defaultFields[key] ?? '';
            });
            this.form = next;
        },

        openCreate() {
            this.mode = 'create';
            this.entityId = null;
            this.resetValidation();
            this.resetForm();

            IziModalAdapter.open(this.$el, {
                title: this.createTitle,
                headerColor: config.headerColor || '#17a2b8',
                width: config.width || 900,
            });
        },

        async openEdit(detail = {}) {
            this.mode = 'edit';
            this.entityId = detail.item?.id || detail.id;
            this.resetValidation();

            const itemLabel = detail.item?.label || detail.item?.code || `#${this.entityId}`;
            IziModalAdapter.open(this.$el, {
                title: `${this.editTitlePrefix} : ${itemLabel}`,
                headerColor: config.headerColor || '#17a2b8',
                width: config.width || 900,
            });

            if (detail.item && Object.keys(defaultFields).every((k) => k in detail.item)) {
                this.resetForm(detail.item);
                return;
            }

            // Chargement depuis l'API si ouverture directe par URL (?modal=edit&id=...)
            if (this.urls.show && this.entityId) {
                IziModalAdapter.setLoading(this.$el, true);
                try {
                    const payload = await HttpClient.get(this.urls.show.replace(':id', this.entityId));
                    const loaded = payload.item || payload;
                    this.resetForm(loaded);
                    const loadedLabel = loaded.label || loaded.code || `#${this.entityId}`;
                    IziModalAdapter.setTitle(this.$el, `${this.editTitlePrefix} : ${loadedLabel}`);
                } catch (error) {
                    Notifier.error(error.message || "Impossible de charger l'élément.");
                    this.close();
                } finally {
                    IziModalAdapter.setLoading(this.$el, false);
                }
            }
        },

        close() {
            IziModalAdapter.close(this.$el);
        },

        focusFirstError() {
            this.$nextTick(() => {
                const firstInvalid = this.$el.querySelector('.is-invalid');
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
            this.submitting = true;
            this.errors = {};
            this.generalError = '';

            try {
                const response =
                    this.mode === 'edit' && this.entityId
                        ? await HttpClient.put(this.urls.update.replace(':id', this.entityId), this.form)
                        : await HttpClient.post(this.urls.store, this.form);

                this.close();
                Notifier.success(response.message || 'Enregistrement effectué avec succès.');

                window.dispatchEvent(new CustomEvent('gapp:saved', {
                    detail: { entity: this.entity, item: response.item || null, mode: this.mode },
                }));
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
