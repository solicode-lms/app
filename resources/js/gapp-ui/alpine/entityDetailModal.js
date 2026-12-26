import { HttpClient } from '../core/HttpClient';
import { IziModalAdapter } from '../core/IziModalAdapter';
import { Notifier } from '../core/Notifier';

/**
 * Composant Alpine.js générique pour la consultation (Show) d'une entité dans iziModal.
 * Monté à l'intérieur du conteneur `.iziModal` afin d'éviter la double initialisation d'en-tête.
 */
export function entityDetailModal(config = {}) {
    return {
        entity: config.entity || 'entity',
        channel: config.channel || config.entity || 'entity',
        urls: config.urls || {},
        titlePrefix: config.titlePrefix || 'Détail',
        permissions: config.permissions || {},

        modalEl: null,
        item: {},
        relations: {},
        permissionsByItem: { update: false, delete: false },
        loading: false,

        init() {
            this.modalEl = this.$el.closest('[data-gapp-modal], .iziModal');
            if (this.modalEl) {
                IziModalAdapter.ensureInit(this.modalEl, {
                    title: this.titlePrefix,
                    headerColor: config.headerColor || '#17a2b8',
                    width: config.width || 900,
                });

                this.modalEl.addEventListener('gapp:modal-closed', () => {
                    this.loading = false;
                });
            }

            window.addEventListener('gapp:open-show', (event) => {
                const detail = event.detail || {};
                const matches = detail.channel ? detail.channel === this.channel : detail.entity === this.entity;
                if (matches) {
                    this.openShow(detail);
                }
            });
        },

        async openShow(detail = {}) {
            const id = detail.item?.id || detail.id;
            if (!id) return;

            this.item = detail.item ? { ...detail.item } : { id };
            this.relations = {};
            this.permissionsByItem = { update: false, delete: false };
            this.loading = true;

            const previewLabel = this.item.label || this.item.code || this.item.nom || this.item.titre || `#${id}`;
            IziModalAdapter.open(this.modalEl, {
                title: `${this.titlePrefix} : ${previewLabel}`,
                headerColor: config.headerColor || '#17a2b8',
                width: config.width || 900,
            });
            IziModalAdapter.setLoading(this.modalEl, true);

            try {
                const payload = await HttpClient.get(this.urls.show.replace(':id', id));
                this.item = payload.item || payload;
                this.relations = payload.relations || {};
                this.permissionsByItem = payload.permissions || { update: false, delete: false };

                const label = this.item.label || this.item.code || this.item.nom || this.item.titre || `#${id}`;
                IziModalAdapter.setTitle(this.modalEl, `${this.titlePrefix} : ${label}`);
            } catch (error) {
                Notifier.error(error.message || 'Impossible de charger les détails.');
                this.close();
            } finally {
                this.loading = false;
                IziModalAdapter.setLoading(this.modalEl, false);
            }
        },

        close() {
            IziModalAdapter.close(this.modalEl);
        },

        editCurrent() {
            if (!this.item?.id) return;
            const current = { ...this.item };
            const dispatchEdit = () => {
                window.dispatchEvent(new CustomEvent('gapp:open-edit', {
                    detail: { entity: this.entity, channel: this.channel, item: current, id: current.id },
                }));
            };

            if (this.modalEl) {
                let opened = false;
                const onClosed = () => {
                    if (opened) return;
                    opened = true;
                    dispatchEdit();
                };
                this.modalEl.addEventListener('gapp:modal-closed', onClosed, { once: true });
                this.close();
                setTimeout(onClosed, 220);
            } else {
                this.close();
                dispatchEdit();
            }
        },

        async deleteCurrent() {
            if (!this.item?.id || !this.urls.destroy) return;
            const label = this.item.label || this.item.code || this.item.nom || this.item.titre || `#${this.item.id}`;
            const confirmed = await Notifier.confirmDelete({
                title: 'Confirmer la suppression',
                text: `Voulez-vous vraiment supprimer « ${label} » ?`,
            });

            if (!confirmed) return;

            try {
                const res = await HttpClient.delete(this.urls.destroy.replace(':id', this.item.id));
                this.close();
                Notifier.success(res.message || 'Suppression effectuée avec succès.');
                window.dispatchEvent(new CustomEvent('gapp:deleted', {
                    detail: { entity: this.entity, channel: this.channel, id: this.item.id },
                }));
            } catch (error) {
                Notifier.error(error.message || 'Erreur lors de la suppression.');
            }
        },
    };
}
