import { HttpClient } from '../core/HttpClient';
import { Notifier } from '../core/Notifier';
import { UrlQuerySync } from '../core/UrlQuerySync';

/**
 * Composant Alpine.js générique pour les tableaux CRUD (liste, recherche, tri, pagination,
 * sélection multiple, suppression unitaire/groupée).
 */
export function dataGrid(config = {}) {
    return {
        entity: config.entity || 'entity',
        urls: config.urls || {},
        defaultSort: config.defaultSort || 'updated_at',
        defaultDir: config.defaultDir || 'desc',
        perPageOptions: config.perPageOptions || [10, 25, 50],

        items: Array.isArray(config.initialData) ? config.initialData : [],
        meta: config.initialMeta || {
            current_page: 1,
            last_page: 1,
            per_page: config.perPage || 25,
            total: 0,
            from: 0,
            to: 0,
        },
        permissions: config.permissions || {},
        permissionsByItem: config.initialPermissionsByItem || { update: {}, delete: {}, view: {} },

        search: '',
        sort: config.defaultSort || 'updated_at',
        dir: config.defaultDir || 'desc',
        page: 1,
        perPage: config.perPage || 25,
        filters: config.initialFilters || {},

        selectedIds: [],
        loading: false,
        showFilters: true,
        _searchTimer: null,
        _initialized: false,

        get hasActiveFilters() {
            const hasSearch = Boolean(this.search && this.search.trim().length > 0);
            const hasExtra = Object.values(this.filters || {}).some(
                (v) => v !== null && v !== undefined && v !== ''
            );
            return hasSearch || hasExtra;
        },

        get isAllSelected() {
            return this.items.length > 0 && this.items.every((item) => this.selectedIds.includes(item.id));
        },

        get paginationPages() {
            const totalPages = this.meta.last_page || 1;
            const current = this.meta.current_page || 1;
            if (totalPages <= 7) {
                return Array.from({ length: totalPages }, (_, i) => i + 1);
            }

            const pages = [1];
            const start = Math.max(2, current - 1);
            const end = Math.min(totalPages - 1, current + 1);

            if (start > 2) pages.push('...');
            for (let p = start; p <= end; p++) pages.push(p);
            if (end < totalPages - 1) pages.push('...');
            pages.push(totalPages);

            return pages;
        },

        init() {
            const urlState = UrlQuerySync.read({
                sort: this.defaultSort,
                dir: this.defaultDir,
                per_page: this.perPage,
            });

            this.search = urlState.search;
            this.sort = urlState.sort || this.defaultSort;
            this.dir = urlState.dir || this.defaultDir;
            this.page = urlState.page;
            this.perPage = urlState.per_page;

            const needsInitialFetch =
                Boolean(this.search) ||
                this.page > 1 ||
                this.sort !== this.defaultSort ||
                this.dir !== this.defaultDir ||
                this.perPage !== (config.perPage || 25);

            if (needsInitialFetch) {
                this.fetchItems(false);
            }

            this.$watch('search', () => {
                if (!this._initialized) return;
                clearTimeout(this._searchTimer);
                this._searchTimer = setTimeout(() => {
                    this.page = 1;
                    this.fetchItems();
                }, 350);
            });

            window.addEventListener('gapp:saved', (event) => {
                if (event.detail?.entity === this.entity) {
                    if (event.detail?.mode === 'bulk') {
                        this.selectedIds = [];
                    }
                    this.fetchItems(false);
                }
            });

            window.addEventListener('gapp:deleted', (event) => {
                if (event.detail?.entity === this.entity) {
                    this.fetchItems(false);
                }
            });

            this.$nextTick(() => {
                this._initialized = true;
                this.handleInitialModalIntent(urlState);
            });
        },

        handleInitialModalIntent(urlState) {
            if (!urlState.modal) return;

            if (urlState.modal === 'create' && this.permissions.create) {
                this.openCreate();
            } else if (urlState.modal === 'edit' && urlState.modalId && this.permissions.edit) {
                window.dispatchEvent(new CustomEvent('gapp:open-edit', {
                    detail: { entity: this.entity, id: urlState.modalId },
                }));
            } else if (urlState.modal === 'show' && urlState.modalId && this.permissions.show) {
                window.dispatchEvent(new CustomEvent('gapp:open-show', {
                    detail: { entity: this.entity, id: urlState.modalId },
                }));
            }

            UrlQuerySync.write(this.currentUrlState(), {
                sort: this.defaultSort,
                dir: this.defaultDir,
                per_page: config.perPage || 25,
            });
        },

        currentUrlState() {
            return {
                search: this.search,
                sort: this.sort,
                dir: this.dir,
                page: this.page,
                per_page: this.perPage,
            };
        },

        async fetchItems(syncUrl = true) {
            this.loading = true;
            try {
                const payload = await HttpClient.get(this.urls.index, {
                    search: this.search.trim(),
                    sort: this.sort,
                    dir: this.dir,
                    page: this.page,
                    per_page: this.perPage,
                    ...this.filters,
                });

                this.items = payload.data || [];
                this.meta = payload.meta || this.meta;
                if (payload.permissions) {
                    this.permissions = payload.permissions;
                }
                if (payload.permissionsByItem) {
                    this.permissionsByItem = payload.permissionsByItem;
                }

                // Conserver uniquement les IDs toujours visibles dans la page courante
                const visibleIds = new Set(this.items.map((item) => item.id));
                this.selectedIds = this.selectedIds.filter((id) => visibleIds.has(id));

                if (syncUrl) {
                    UrlQuerySync.write(this.currentUrlState(), {
                        sort: this.defaultSort,
                        dir: this.defaultDir,
                        per_page: config.perPage || 25,
                    });
                }
            } catch (error) {
                Notifier.error(error.message || 'Impossible de charger les données.');
            } finally {
                this.loading = false;
            }
        },

        clearSearch() {
            if (!this.search) return;
            clearTimeout(this._searchTimer);
            this.search = '';
            this.page = 1;
            this.fetchItems();
        },

        resetFilters() {
            clearTimeout(this._searchTimer);
            this.search = '';
            Object.keys(this.filters || {}).forEach((k) => {
                this.filters[k] = '';
            });
            this.sort = this.defaultSort;
            this.dir = this.defaultDir;
            this.page = 1;
            this.fetchItems();
        },

        toggleSort(field) {
            if (this.sort === field) {
                this.dir = this.dir === 'asc' ? 'desc' : 'asc';
            } else {
                this.sort = field;
                this.dir = 'asc';
            }
            this.page = 1;
            this.fetchItems();
        },

        sortClass(field) {
            if (this.sort !== field) return 'sortable';
            return `sortable ${this.dir} text-info`;
        },

        setPerPage(value) {
            this.perPage = parseInt(value, 10) || 25;
            this.page = 1;
            this.fetchItems();
        },

        goToPage(targetPage) {
            if (targetPage === '...' || targetPage < 1 || targetPage > (this.meta.last_page || 1)) {
                return;
            }
            if (targetPage === this.meta.current_page) return;
            this.page = targetPage;
            this.fetchItems();
        },

        toggleAll() {
            if (this.isAllSelected) {
                this.selectedIds = [];
            } else {
                this.selectedIds = this.items.map((item) => item.id);
            }
        },

        canItem(ability, id) {
            return Boolean(this.permissionsByItem?.[ability]?.[id]);
        },

        openCreate() {
            window.dispatchEvent(new CustomEvent('gapp:open-create', {
                detail: { entity: this.entity },
            }));
        },

        openEdit(item) {
            window.dispatchEvent(new CustomEvent('gapp:open-edit', {
                detail: { entity: this.entity, item, id: item.id },
            }));
        },

        openBulkEdit() {
            if (this.selectedIds.length === 0) return;
            window.dispatchEvent(new CustomEvent('gapp:open-bulk-edit', {
                detail: { entity: this.entity, ids: [...this.selectedIds] },
            }));
        },

        openShow(item) {
            window.dispatchEvent(new CustomEvent('gapp:open-show', {
                detail: { entity: this.entity, item, id: item.id },
            }));
        },

        async deleteItem(item) {
            const label = item.label || item.code || item.nom || `#${item.id}`;
            const confirmed = await Notifier.confirmDelete({
                title: 'Confirmer la suppression',
                text: `Voulez-vous vraiment supprimer « ${label} » ?`,
            });

            if (!confirmed) return;

            try {
                const url = this.urls.destroy.replace(':id', item.id);
                const res = await HttpClient.delete(url);
                Notifier.success(res.message || 'Suppression effectuée avec succès.');
                await this.fetchItems(false);
            } catch (error) {
                Notifier.error(error.message || 'Erreur lors de la suppression.');
            }
        },

        async bulkDelete() {
            if (this.selectedIds.length === 0) return;

            const confirmed = await Notifier.confirmDelete({
                title: 'Suppression groupée',
                text: `Confirmez-vous la suppression des ${this.selectedIds.length} élément(s) sélectionné(s) ?`,
            });

            if (!confirmed) return;

            try {
                const res = await HttpClient.post(this.urls.bulkDelete, {
                    ids: this.selectedIds,
                });
                Notifier.success(res.message || 'Éléments supprimés avec succès.');
                this.selectedIds = [];
                await this.fetchItems(false);
            } catch (error) {
                Notifier.error(error.message || 'Erreur lors de la suppression groupée.');
            }
        },
    };
}
