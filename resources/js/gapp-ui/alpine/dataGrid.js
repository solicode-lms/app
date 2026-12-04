import { HttpClient } from '../core/HttpClient';
import { Notifier } from '../core/Notifier';
import { Select2Adapter } from '../core/Select2Adapter';
import { UrlQuerySync } from '../core/UrlQuerySync';

/**
 * Composant Alpine.js générique pour les tableaux CRUD (autonomes ou imbriqués `isMany`).
 * Supporte canaux isolés (`channel`) et scopes parent/enfant récursifs (`gapp:scope-changed`).
 */
export function dataGrid(config = {}) {
    const isMany = Boolean(config.isMany);

    return {
        entity: config.entity || 'entity',
        channel: config.channel || config.entity || 'entity',
        isMany,
        syncUrl: config.syncUrl ?? !isMany,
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
        scope: config.scope || {},
        initialFilters: config.initialFilters || {},
        filters: { ...(config.initialFilters || {}), ...(config.scope || {}) },

        selectedIds: [],
        loading: false,
        showFilters: true,
        _searchTimer: null,
        _initialized: false,

        get hasActiveFilters() {
            const hasSearch = Boolean(this.search && this.search.trim().length > 0);
            const scopeKeys = new Set(Object.keys(this.scope || {}));
            const hasExtra = Object.entries(this.filters || {}).some(
                ([key, value]) => !scopeKeys.has(key) && value !== null && value !== undefined && value !== ''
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
            let urlState = { modal: null, modalId: null };

            if (this.syncUrl) {
                urlState = UrlQuerySync.read({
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
            }

            this.$watch('search', () => {
                if (!this._initialized) return;
                clearTimeout(this._searchTimer);
                this._searchTimer = setTimeout(() => {
                    this.page = 1;
                    this.fetchItems();
                }, 350);
            });

            // Réception d'un nouveau scope parent (mode hasMany récursif)
            window.addEventListener('gapp:scope-changed', (event) => {
                if (event.detail?.channel !== this.channel) return;

                this.scope = event.detail.scope || {};
                this.search = '';
                this.filters = { ...this.initialFilters, ...this.scope };
                this.page = 1;
                this.selectedIds = [];
                Select2Adapter.syncFromForm(this.$el, this.filters, 'select.select2[data-gapp-filter]');

                const hasValidScope = Object.values(this.scope).some(
                    (v) => v !== null && v !== undefined && v !== ''
                );

                if (hasValidScope) {
                    this.fetchItems(false);
                } else {
                    this.items = [];
                    this.meta = { ...this.meta, total: 0, from: 0, to: 0, current_page: 1, last_page: 1 };
                }
            });

            window.addEventListener('gapp:saved', (event) => {
                const detail = event.detail || {};
                const matches = detail.channel ? detail.channel === this.channel : detail.entity === this.entity;
                if (!matches) return;

                if (detail.mode === 'bulk') {
                    this.selectedIds = [];
                }
                this.fetchItems(false);
            });

            window.addEventListener('gapp:deleted', (event) => {
                const detail = event.detail || {};
                const matches = detail.channel ? detail.channel === this.channel : detail.entity === this.entity;
                if (matches) {
                    this.fetchItems(false);
                }
            });

            this.$nextTick(() => {
                this._initialized = true;
                Select2Adapter.initIn(
                    this.$el,
                    (filterKey, value) => {
                        this.filters[filterKey] = value;
                        this.applyFilters();
                    },
                    'select.select2[data-gapp-filter]'
                );
                if (this.syncUrl) {
                    this.handleInitialModalIntent(urlState);
                }
            });
        },

        handleInitialModalIntent(urlState) {
            if (!urlState.modal) return;

            if (urlState.modal === 'create' && this.permissions.create) {
                this.openCreate();
            } else if (urlState.modal === 'edit' && urlState.modalId && this.permissions.edit) {
                window.dispatchEvent(new CustomEvent('gapp:open-edit', {
                    detail: { entity: this.entity, channel: this.channel, id: urlState.modalId },
                }));
            } else if (urlState.modal === 'show' && urlState.modalId && this.permissions.show) {
                window.dispatchEvent(new CustomEvent('gapp:open-show', {
                    detail: { entity: this.entity, channel: this.channel, id: urlState.modalId },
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

        async fetchItems(syncUrl = this.syncUrl) {
            if (this.isMany) {
                const hasScope = Object.values(this.scope || {}).some(
                    (v) => v !== null && v !== undefined && v !== ''
                );
                if (!hasScope) {
                    this.items = [];
                    return;
                }
            }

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

                const visibleIds = new Set(this.items.map((item) => item.id));
                this.selectedIds = this.selectedIds.filter((id) => visibleIds.has(id));

                if (syncUrl && this.syncUrl) {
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

        applyFilters() {
            this.page = 1;
            this.fetchItems();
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
            const scopeKeys = new Set(Object.keys(this.scope || {}));
            Object.keys(this.filters || {}).forEach((key) => {
                if (!scopeKeys.has(key)) {
                    this.filters[key] = '';
                }
            });
            Select2Adapter.syncFromForm(this.$el, this.filters, 'select.select2[data-gapp-filter]');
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
                detail: {
                    entity: this.entity,
                    channel: this.channel,
                    defaults: { ...this.scope },
                    lockedFields: Object.keys(this.scope || {}),
                },
            }));
        },

        openEdit(item) {
            window.dispatchEvent(new CustomEvent('gapp:open-edit', {
                detail: {
                    entity: this.entity,
                    channel: this.channel,
                    item,
                    id: item.id,
                    lockedFields: Object.keys(this.scope || {}),
                },
            }));
        },

        openBulkEdit() {
            if (this.selectedIds.length === 0) return;
            window.dispatchEvent(new CustomEvent('gapp:open-bulk-edit', {
                detail: {
                    entity: this.entity,
                    channel: this.channel,
                    ids: [...this.selectedIds],
                    lockedFields: Object.keys(this.scope || {}),
                },
            }));
        },

        openShow(item) {
            window.dispatchEvent(new CustomEvent('gapp:open-show', {
                detail: {
                    entity: this.entity,
                    channel: this.channel,
                    item,
                    id: item.id,
                },
            }));
        },

        async deleteItem(item) {
            const label = item.label || item.code || item.nom || item.titre || `#${item.id}`;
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
