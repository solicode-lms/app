import { AutoRefreshController } from '../core/AutoRefreshController';
import { shouldRefreshFromChildEvent } from '../core/GridEventPropagation';
import { HttpClient } from '../core/HttpClient';
import { InlineCellEditor } from '../core/InlineCellEditor';
import { Notifier } from '../core/Notifier';
import { AuiSelectBridge } from '../core/AuiSelectBridge';
import { Select2Adapter } from '../core/Select2Adapter';
import { TraitementPoller } from '../core/TraitementPoller';
import { UrlQuerySync } from '../core/UrlQuerySync';

/**
 * Composant Alpine.js générique pour les tableaux CRUD V3 (autonomes ou imbriqués `isMany`).
 * Gère canaux isolés, édition inline ETag, statistiques avec troncature `...`,
 * filtres dynamiques/cascades, vues `table`/`widgets` et suivi asynchrone `traitement_token`.
 */
export function dataGrid(config = {}) {
    const isMany = Boolean(config.isMany);
    let uiContext = {};
    if (typeof document !== 'undefined') {
        try {
            const ctxEl = document.getElementById('gapp-ui-context');
            if (ctxEl && ctxEl.textContent) {
                uiContext = JSON.parse(ctxEl.textContent);
            }
        } catch (_) {
            uiContext = {};
        }
    }

    const resolvedRefreshInterval = config.refreshInterval !== undefined
        ? config.refreshInterval
        : (!isMany && uiContext.refreshInterval !== undefined ? uiContext.refreshInterval : null);

    const resolvedInitialVersion = config.initialVersion !== undefined
        ? config.initialVersion
        : (!isMany && uiContext.initialVersion !== undefined ? uiContext.initialVersion : null);

    const resolvedPinFilterUrl = config.pinFilterUrl ?? (!isMany ? (uiContext.pinFilterUrl ?? null) : null);
    const resolvedUnpinFilterUrl = config.unpinFilterUrl ?? (!isMany ? (uiContext.unpinFilterUrl ?? null) : null);
    const resolvedIsFilterPinned = !isMany && Boolean(config.isFilterPinned ?? uiContext.isFilterPinned);

    return {
        entity: config.entity || 'entity',
        channel: config.channel || config.entity || 'entity',
        isMany,
        syncUrl: config.syncUrl ?? !isMany,
        syncFiltersInUrl: Boolean(config.syncFiltersInUrl),
        pinFilterUrl: resolvedPinFilterUrl,
        unpinFilterUrl: resolvedUnpinFilterUrl,
        isFilterPinned: resolvedIsFilterPinned,
        autoPinFilters: !isMany && Boolean(resolvedPinFilterUrl),
        reloadOnViewTypeChange: Boolean(config.reloadOnViewTypeChange),
        dragItemKey: config.dragItemKey || 'id',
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
        stats: Array.isArray(config.initialStats) ? config.initialStats : [],
        hiddenWidgets: Array.isArray(config.initialHiddenWidgets) ? config.initialHiddenWidgets : [],
        maxVisibleStats: Number(config.maxVisibleStats || 4),
        viewportWidth: typeof window !== 'undefined' ? window.innerWidth : 1200,
        permissions: config.permissions || {},
        permissionsByItem: config.initialPermissionsByItem || { update: {}, delete: {}, view: {} },
        inlineFields: Array.isArray(config.inlineFields) ? config.inlineFields : [],
        editableFields: Array.isArray(config.editableFields) ? config.editableFields : [],
        viewTypes: Array.isArray(config.viewTypes) && config.viewTypes.length > 0
            ? config.viewTypes
            : [{ type: 'table', label: 'Vue Tableau', icon: 'fas fa-table' }],
        defaultViewType: config.defaultViewType || ((Array.isArray(config.viewTypes) && config.viewTypes[0]?.type) ? config.viewTypes[0].type : 'table'),
        viewType: config.viewType || 'table',
        widgetViewConfig: config.widgetViewConfig ?? (!isMany ? (uiContext.widgetViewConfig ?? null) : null),

        search: '',
        sort: config.defaultSort || 'updated_at',
        dir: config.defaultDir || 'desc',
        page: 1,
        perPage: config.perPage || 25,
        scope: config.scope || {},
        scopeLabels: {},
        ownedDefaults: config.ownedDefaults || {},
        lockedFields: Array.isArray(config.lockedFields) ? config.lockedFields : [],
        initialFilters: config.initialFilters || {},
        nonPinnedFilterFields: Array.isArray(config.nonPinnedFilterFields) ? config.nonPinnedFilterFields : [],
        filters: { ...(config.initialFilters || {}), ...(config.scope || {}) },

        selectedIds: [],
        loading: false,
        showFilters: true,
        refreshInterval: resolvedRefreshInterval ? Number(resolvedRefreshInterval) : null,
        lastVersion: resolvedInitialVersion || null,
        _autoRefresh: null,
        jobProgress: { active: false, label: '', progress: 0 },
        activeJobTokens: [],
        inlineSavingIds: [],
        _inlineOpenGen: 0,
        isRowSaving(itemId) {
            return Array.isArray(this.inlineSavingIds) && this.inlineSavingIds.includes(itemId);
        },
        inlineEdit: {
            itemId: null,
            field: null,
            type: 'string',
            value: '',
            etag: null,
            options: [],
            saving: false,
            error: '',
        },
        dragOrdre: {
            draggedId: null,
            overId: null,
            saving: false,
        },
        _searchTimer: null,
        _fetchGeneration: 0,
        _initialized: false,
        _rootEl: null,
        _inlineSelectEl: null,

        gridRootEl() {
            return this._rootEl || this.$el;
        },

        get effectiveMaxVisibleStats() {
            if (this.viewportWidth < 768) {
                return Math.min(this.maxVisibleStats, 2);
            }
            if (this.viewportWidth < 1200) {
                return Math.min(this.maxVisibleStats, 3);
            }
            return this.maxVisibleStats;
        },

        get visibleStats() {
            const list = Array.isArray(this.stats) ? this.stats : [];
            const limit = Math.max(1, this.effectiveMaxVisibleStats);
            return list.slice(0, limit);
        },

        get overflowStats() {
            const list = Array.isArray(this.stats) ? this.stats : [];
            const limit = Math.max(1, this.effectiveMaxVisibleStats);
            return list.length > limit ? list.slice(limit) : [];
        },

        get hasActiveFilters() {
            const hasSearch = Boolean(this.search && this.search.trim().length > 0);
            const scopeKeys = new Set(Object.keys(this.scope || {}));
            const hasExtra = Object.entries(this.filters || {}).some(
                ([key, value]) => !scopeKeys.has(key) && value !== null && value !== undefined && value !== ''
            );
            return hasSearch || hasExtra;
        },

        get activeFilterChips() {
            // Dépendance réactive légère pour rafraîchir après synchro Select2 / cascades
            void this._filterChipVersion;
            const chips = [];
            const root = this.gridRootEl();
            const scopeKeys = new Set(Object.keys(this.scope || {}));
            const serverLabels = (uiContext.initialFilterLabels && typeof uiContext.initialFilterLabels === 'object')
                ? uiContext.initialFilterLabels
                : {};

            const cleanSearch = String(this.search || '').trim();
            if (cleanSearch !== '') {
                chips.push({
                    key: '__search__',
                    label: 'Recherche',
                    valueLabel: cleanSearch,
                    value: cleanSearch,
                    icon: 'fas fa-search',
                });
            }

            Object.entries(this.filters || {}).forEach(([key, rawValue]) => {
                if (scopeKeys.has(key)) return;
                if (rawValue === null || rawValue === undefined || String(rawValue).trim() === '') return;

                const valueStr = String(rawValue);
                const selectEl = root?.querySelector(`select[data-gapp-filter="${CSS.escape(key)}"]`) || null;

                let label = selectEl?.dataset?.chipLabel
                    || selectEl?.dataset?.placeholder
                    || this.filterChipLabels?.[key]
                    || key;
                label = String(label).replace(/\.\.\.$/, '').trim();

                let valueLabel = '';
                if (selectEl) {
                    const matchedOption = Array.from(selectEl.options || []).find(
                        (opt) => String(opt.value) === valueStr
                    );
                    if (matchedOption && matchedOption.textContent) {
                        valueLabel = matchedOption.textContent.trim();
                    }
                }
                if (!valueLabel && serverLabels[key]) {
                    valueLabel = String(serverLabels[key]).trim();
                }
                if (!valueLabel) {
                    valueLabel = valueStr;
                }

                chips.push({
                    key,
                    label,
                    valueLabel,
                    value: valueStr,
                    icon: selectEl?.dataset?.chipIcon || null,
                });
            });

            return chips;
        },

        get hasCustomSort() {
            return this.sort !== this.defaultSort || this.dir !== this.defaultDir;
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
            this._rootEl = this.$el;
            let urlState = { modal: null, modalId: null };

            window.addEventListener('resize', () => {
                this.viewportWidth = window.innerWidth;
            });

            if (this.syncUrl) {
                const serverFilters = !this.isMany && uiContext.initialFilters && typeof uiContext.initialFilters === 'object'
                    ? uiContext.initialFilters
                    : {};
                const serverSearch = !this.isMany && typeof uiContext.initialSearch === 'string'
                    ? uiContext.initialSearch
                    : '';
                const statFilterKeys = (Array.isArray(this.stats) ? this.stats : [])
                    .map((stat) => stat?.filterField)
                    .filter(Boolean);
                const domFilterKeys = Array.from(this.$el?.querySelectorAll?.('select[data-gapp-filter]') || [])
                    .map((el) => el.dataset?.gappFilter)
                    .filter(Boolean);
                const filterKeys = [...new Set([
                    ...Object.keys(this.initialFilters || {}),
                    ...domFilterKeys,
                    ...statFilterKeys,
                    ...Object.keys(serverFilters),
                ])];
                urlState = UrlQuerySync.read({
                    sort: this.defaultSort,
                    dir: this.defaultDir,
                    per_page: this.perPage,
                    view_type: this.viewType || this.defaultViewType,
                }, filterKeys);

                this.search = urlState.search || serverSearch;
                this.sort = urlState.sort || this.defaultSort;
                this.dir = urlState.dir || this.defaultDir;
                this.page = urlState.page;
                this.perPage = urlState.per_page;
                if (urlState.view_type && this.viewTypes.some((vt) => vt.type === urlState.view_type)) {
                    this.viewType = urlState.view_type;
                }

                if (this.syncFiltersInUrl || Object.keys(serverFilters).length > 0 || Object.keys(urlState.filters || {}).length > 0) {
                    this.filters = {
                        ...this.initialFilters,
                        ...serverFilters,
                        ...(urlState.filters || {}),
                        ...this.scope,
                    };
                }

                const needsInitialFetch =
                    Boolean(urlState.search && urlState.search !== serverSearch) ||
                    this.page > 1 ||
                    this.sort !== this.defaultSort ||
                    this.dir !== this.defaultDir ||
                    this.perPage !== (config.perPage || 25);

                if (needsInitialFetch) {
                    this.fetchItems(false);
                }
            }

            // [START] Compatibilité V1 -> V3 : bloc à supprimer après migration complète de V1 vers V3
            if (!this.syncUrl && this.isMany && this.items.length === 0) {
                const cached = window.__gappLastChildScopes?.[this.channel];
                if (cached && cached.scope && Object.keys(cached.scope).length > 0) {
                    this.scope = cached.scope;
                    this.scopeLabels = cached.scopeLabels || {};
                    this.filters = { ...this.initialFilters, ...this.scope };
                }
                const hasInitialScope = Object.values(this.scope || {}).some(
                    (v) => v !== null && v !== undefined && v !== ''
                );
                if (hasInitialScope) {
                    this.fetchItems(false);
                }
            }
            // [END] Compatibilité V1 -> V3

            this.ensureLoadingOverlay();
            this.$watch('loading', (value) => this.syncLoadingOverlay(value));

            this.$watch('search', () => {
                if (!this._initialized) return;
                clearTimeout(this._searchTimer);
                this._searchTimer = setTimeout(() => {
                    this.page = 1;
                    this.fetchItems(this.syncUrl);
                    if (!this.isMany && this.autoPinFilters) {
                        this.syncPinnedFilters();
                    }
                }, 350);
            });

            window.addEventListener('gapp:scope-changed', (event) => {
                if (event.detail?.channel !== this.channel) return;

                const nextScope = event.detail.scope || {};
                const forceFetch = Boolean(event.detail.forceFetch);
                const scopeChanged = JSON.stringify(this.scope || {}) !== JSON.stringify(nextScope);
                this.scope = nextScope;
                this.scopeLabels = event.detail.scopeLabels || {};
                this.search = '';
                this.filters = { ...this.initialFilters, ...this.scope };
                this.page = 1;
                this.selectedIds = [];
                this.cancelInlineEdit();
                Select2Adapter.syncFromForm(this.gridRootEl(), this.filters, 'select.select2[data-gapp-filter]');

                const hasValidScope = Object.values(this.scope).some(
                    (v) => v !== null && v !== undefined && v !== ''
                );

                if (hasValidScope || forceFetch) {
                    if (scopeChanged || forceFetch) {
                        this.items = [];
                        this.meta = { ...this.meta, total: 0, from: 0, to: 0, current_page: 1, last_page: 1 };
                        this.fetchItems(false);
                    }
                } else {
                    this.items = [];
                    this.meta = { ...this.meta, total: 0, from: 0, to: 0, current_page: 1, last_page: 1 };
                    this.stats = [{ icon: 'fas fa-database', label: 'Total', code: 'total', value: 0 }];
                }
            });

            window.addEventListener('gapp:filters-changed', (event) => {
                if (event.detail?.channel !== this.channel) return;

                const nextFilters = event.detail.filters || {};
                const nextLabels = event.detail.filterLabels || {};
                this.scope = {};
                this.scopeLabels = {};
                this.search = '';
                this.filters = { ...this.initialFilters, ...nextFilters };
                if (event.detail.viewType && this.viewTypes.some((vt) => vt.type === event.detail.viewType)) {
                    this.viewType = event.detail.viewType;
                }
                this.page = 1;
                this.selectedIds = [];
                this.cancelInlineEdit();
                Select2Adapter.syncFromForm(
                    this.gridRootEl(),
                    this.filters,
                    'select.select2[data-gapp-filter]',
                    nextLabels
                );
                this._filterChipVersion += 1;
                this.items = [];
                this.meta = { ...this.meta, total: 0, from: 0, to: 0, current_page: 1, last_page: 1 };
                this.fetchItems(false);
            });

            window.addEventListener('gapp:saved', async (event) => {
                const detail = event.detail || {};
                const relation = shouldRefreshFromChildEvent(detail, {
                    entity: this.entity,
                    channel: this.channel,
                    isMany: this.isMany,
                    scope: this.scope,
                });
                if (!relation) return;

                if (relation === 'self' && detail.mode === 'bulk') {
                    this.selectedIds = [];
                }

                if (relation === 'self' && detail.skipSelfFetch) {
                    return;
                }

                if (relation === 'self' && detail.traitement_token) {
                    await this.trackJobIfNeeded(detail, 'gapp:saved');
                } else {
                    this.lastVersion = null;
                    await this.fetchItems(false, { silent: true }).catch(() => {});
                    if (relation === 'self') {
                        await this.refreshNotifications();
                    }
                }
            });

            window.addEventListener('gapp:deleted', async (event) => {
                const detail = event.detail || {};
                const relation = shouldRefreshFromChildEvent(detail, {
                    entity: this.entity,
                    channel: this.channel,
                    isMany: this.isMany,
                    scope: this.scope,
                });
                if (!relation) return;

                this.lastVersion = null;
                await this.fetchItems(false, { silent: true }).catch(() => {});
                if (relation === 'self') {
                    await this.refreshNotifications();
                }
            });

            window.addEventListener('gapp-widget-pref-changing', () => {
                this._fetchGeneration += 1;
            });

            window.addEventListener('gapp-widget-pref-saved', () => {
                this._fetchGeneration += 1;
                this.lastVersion = null;
            });

            this.$nextTick(() => {
                this._initialized = true;
                const root = this.gridRootEl();
                Select2Adapter.initIn(
                    root,
                    async (filterKey, value) => {
                        this.filters[filterKey] = value;
                        await this.handleFilterCascade(filterKey, value);
                        this.applyFilters();
                    },
                    'select.select2[data-gapp-filter]'
                );
                if (!this.isMany) {
                    const serverFilterLabels = (uiContext.initialFilterLabels && typeof uiContext.initialFilterLabels === 'object')
                        ? uiContext.initialFilterLabels
                        : {};
                    Select2Adapter.syncFromForm(root, this.filters, 'select.select2[data-gapp-filter]', serverFilterLabels);
                    this._filterChipVersion += 1;
                }
                if (this.syncUrl) {
                    this.handleInitialModalIntent(urlState);
                }

                this.initAutoRefresh();
            });
        },

        destroy() {
            if (this._autoRefresh) {
                this._autoRefresh.destroy();
                this._autoRefresh = null;
            }
        },

        initAutoRefresh() {
            if (this._autoRefresh) {
                this._autoRefresh.destroy();
                this._autoRefresh = null;
            }
            if (!this.refreshInterval || Number(this.refreshInterval) <= 0) {
                return;
            }

            this._autoRefresh = new AutoRefreshController({
                intervalMs: Number(this.refreshInterval),
                shouldPause: () => this.shouldPauseAutoRefresh(),
                onTick: () => this.fetchItems(false, { silent: true, rethrow: true }),
            });
            this._autoRefresh.start();
        },

        shouldPauseAutoRefresh() {
            const root = this.gridRootEl();
            if (this.loading || this.inlineEdit?.itemId !== null) {
                return true;
            }
            if (this.dragOrdre?.draggedId !== null || this.dragOrdre?.saving) {
                return true;
            }
            if (root && root.offsetParent === null) {
                return true;
            }
            if (document.querySelector('.iziModal.isOpen, .iziModal[style*="display: block"]')
                || (window.Alpine?.store?.('activeUi')?.modalStack?.length || 0) > 0) {
                return true;
            }
            if (document.querySelector('.select2-container--open, .aui-select-bridge-open')
                || root?.querySelector('.dropdown-menu.show')) {
                return true;
            }
            if (root?.querySelector('[data-widget-literacy-box="1"]:not([style*="display: none"])')) {
                return true;
            }
            if (document.activeElement?.closest('[data-widget-filter-input]')) {
                return true;
            }
            if (root && Array.from(root.querySelectorAll('[data-widget-filter-input]')).some((el) => el.value.trim() !== '')) {
                return true;
            }
            return false;
        },

        resolveFilterCascadeTarget(targetSelector) {
            const root = this.gridRootEl();
            if (!root || !targetSelector) return null;
            const clean = String(targetSelector).trim();
            if (!clean) return null;

            const directFilter = root.querySelector(`select[data-gapp-filter="${clean}"]`);
            if (directFilter) return directFilter;

            try {
                const bySelector = root.querySelector(clean);
                if (bySelector) return bySelector;
            } catch (_) {
                // Sélecteur CSS non standard
            }

            const nameMatch = clean.match(/\[name=['"]([^'"]+)['"]\]/);
            if (nameMatch?.[1]) {
                return root.querySelector(`select[data-gapp-filter="${nameMatch[1]}"]`);
            }

            return null;
        },

        async handleFilterCascade(filterKey, value) {
            const root = this.gridRootEl();
            const sourceEl = root?.querySelector(`select[data-gapp-filter="${filterKey}"]`);
            if (!sourceEl) return;

            const rawTargets = sourceEl.dataset.targetDropdown || '';
            const rawApiUrls = sourceEl.dataset.targetApiUrl || '';
            const rawFilters = sourceEl.dataset.targetFilter || filterKey;
            if (!rawTargets || !rawApiUrls) return;

            const targets = rawTargets.split(',').map((s) => s.trim()).filter(Boolean);
            const apiUrls = rawApiUrls.split(',').map((u) => u.trim()).filter(Boolean);
            const cascadeParams = rawFilters.split(',').map((f) => f.trim()).filter(Boolean);
            if (!targets.length || !apiUrls.length) return;

            await Promise.all(targets.map(async (targetSelector, idx) => {
                const targetEl = this.resolveFilterCascadeTarget(targetSelector);
                if (!targetEl) return;

                const targetField = targetEl.dataset?.gappFilter
                    || (targetEl.getAttribute('name') || '').replace(/\[\]$/, '');
                if (!targetField) return;

                const apiUrl = apiUrls[idx] || apiUrls[0];
                const cascadeParam = cascadeParams[idx] || cascadeParams[0] || filterKey;

                Select2Adapter.cacheInitialOptions(targetEl);
                this.filters[targetField] = '';

                if (!value) {
                    Select2Adapter.restoreInitialOptions(targetEl, '');
                    return;
                }

                try {
                    const response = await HttpClient.get(apiUrl, { filter: cascadeParam, value });
                    const items = Array.isArray(response)
                        ? response
                        : (Array.isArray(response?.data) ? response.data : []);
                    Select2Adapter.updateOptions(targetEl, items);
                } catch (_) {
                    Select2Adapter.updateOptions(targetEl, []);
                }
            }));
        },

        handleInitialModalIntent(urlState) {
            if (!urlState.modal) return;

            if (urlState.modal === 'create' && this.permissions.create) {
                this.openCreate();
            } else if (urlState.modal === 'edit' && urlState.modalId && this.permissions.edit) {
                window.dispatchEvent(new CustomEvent('gapp:open-edit', {
                    detail: {
                        entity: this.entity,
                        channel: this.channel,
                        id: urlState.modalId,
                        tab: urlState.tab || null,
                        editableFields: this.editableFields,
                    },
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
            const state = {
                search: this.search,
                sort: this.sort,
                dir: this.dir,
                page: this.page,
                per_page: this.perPage,
            };
            if (this.viewTypes.length > 1) {
                state.view_type = this.viewType;
            }
            if (this.syncFiltersInUrl) {
                state.filters = this.filters;
            }
            return state;
        },

        async fetchItems(syncUrl = this.syncUrl, options = {}) {
            const silent = Boolean(options?.silent);
            if (this.isMany) {
                if (this.permissions && this.permissions.index === false) {
                    this.items = [];
                    return;
                }
                const hasScope = Object.values(this.scope || {}).some(
                    (v) => v !== null && v !== undefined && v !== ''
                );
                if (!hasScope) {
                    this.items = [];
                    return;
                }
            }

            if (!silent) {
                this.loading = true;
            }
            try {
                const queryParams = {
                    search: this.search.trim(),
                    sort: this.sort,
                    dir: this.dir,
                    page: this.page,
                    per_page: this.perPage,
                    view_type: this.viewTypes.length > 1 ? this.viewType : (this.viewType !== 'table' ? this.viewType : ''),
                    ...this.filters,
                };
                if (silent && this.lastVersion) {
                    queryParams._known_version = this.lastVersion;
                }

                const requestGen = this._fetchGeneration;
                const payload = await HttpClient.get(this.urls.index, queryParams);

                if (silent && (requestGen !== this._fetchGeneration || (options?.rethrow && (this.dragOrdre.saving || this.dragOrdre.draggedId !== null)))) {
                    return;
                }

                if (payload?.version !== undefined && payload.version !== null) {
                    this.lastVersion = payload.version;
                }
                if (payload?.statsUpdatedAt) {
                    this.statsUpdatedAt = payload.statsUpdatedAt;
                }
                if (payload?.refreshInterval !== undefined) {
                    this.refreshInterval = payload.refreshInterval ? Number(payload.refreshInterval) : null;
                    this._autoRefresh?.setIntervalMs(this.refreshInterval || 0);
                }
                if (payload?.unchanged) {
                    return;
                }

                const incoming = payload.data || [];
                if (silent && this.viewType === 'widgets' && this.items.length > 0 && this.items.length === incoming.length) {
                    this.items = incoming.map((nextItem, idx) => {
                        const prev = this.items[idx];
                        if (
                            prev &&
                            prev.widget_id === nextItem.widget_id &&
                            prev.widget_html === nextItem.widget_html &&
                            prev.ordre === nextItem.ordre &&
                            prev.visible === nextItem.visible &&
                            prev.titre === nextItem.titre
                        ) {
                            return prev;
                        }
                        return nextItem;
                    });
                } else if (silent && (this.inlineEdit.itemId !== null || this.inlineSavingIds.length > 0)) {
                    const currentById = new Map(this.items.map((row) => [row.id, row]));
                    this.items = incoming.map((nextRow) => {
                        if (nextRow.id === this.inlineEdit.itemId || this.inlineSavingIds.includes(nextRow.id)) {
                            return currentById.get(nextRow.id) || nextRow;
                        }
                        return nextRow;
                    });
                } else {
                    this.items = incoming;
                }

                this.meta = payload.meta || this.meta;
                if (Array.isArray(payload.stats)) {
                    this.stats = payload.stats;
                }
                if (payload.widgetViewConfig && typeof payload.widgetViewConfig === 'object') {
                    this.widgetViewConfig = payload.widgetViewConfig;
                }
                if (Array.isArray(payload.hiddenWidgets)) {
                    this.hiddenWidgets = payload.hiddenWidgets;
                }
                if (payload.permissions) {
                    this.permissions = payload.permissions;
                }
                if (payload.permissionsByItem) {
                    this.permissionsByItem = payload.permissionsByItem;
                }
                if (Array.isArray(payload.inlineFields)) {
                    this.inlineFields = payload.inlineFields;
                }
                if (Array.isArray(payload.editableFields)) {
                    this.editableFields = payload.editableFields;
                }
                if (payload.ownedDefaults && typeof payload.ownedDefaults === 'object') {
                    this.ownedDefaults = payload.ownedDefaults;
                }
                if (Array.isArray(payload.lockedFields)) {
                    this.lockedFields = payload.lockedFields;
                }

                const visibleIds = new Set(this.items.map((item) => item.id ?? (item.widget_id ? -1 * item.widget_id : item.id)));
                this.selectedIds = this.selectedIds.filter((id) => visibleIds.has(id));

                if (syncUrl && this.syncUrl) {
                    UrlQuerySync.write(this.currentUrlState(), {
                        sort: this.defaultSort,
                        dir: this.defaultDir,
                        per_page: config.perPage || 25,
                        view_type: this.defaultViewType,
                    });
                }

                if (!silent) {
                    this._autoRefresh?.markSynced();
                }
            } catch (error) {
                if (silent) {
                    if (options?.rethrow) {
                        throw error;
                    }
                    return;
                }
                Notifier.error(error.message || 'Impossible de charger les données.');
            } finally {
                if (!silent) {
                    this.loading = false;
                }
            }
        },

        canInlineEdit(item, field) {
            return Boolean(
                item &&
                this.permissions.edit &&
                this.canItem('update', item.id) &&
                this.inlineFields.includes(field) &&
                this.urls.fieldMeta &&
                this.urls.patchInline
            );
        },

        isInlineEditing(itemId, field) {
            return this.inlineEdit.itemId === itemId && this.inlineEdit.field === field;
        },

        async startInlineEdit(item, field) {
            if (!this.canInlineEdit(item, field)) {
                return;
            }
            if (this.isInlineEditing(item.id, field)) {
                return;
            }

            this._fetchGeneration += 1;
            const openGen = ++this._inlineOpenGen;
            this.cancelInlineEdit();

            try {
                const meta = await InlineCellEditor.fetchMeta(this.urls.fieldMeta, item.id, field);
                if (openGen !== this._inlineOpenGen || !meta?.writable) {
                    return;
                }

                const type = meta.type || 'string';
                const normalizedValue = type === 'boolean'
                    ? Boolean(meta.value === true || meta.value === 1 || meta.value === '1' || meta.value === 'true')
                    : (meta.value ?? '');

                this.inlineEdit = {
                    itemId: item.id,
                    field,
                    type,
                    value: normalizedValue,
                    etag: meta.etag || null,
                    options: Array.isArray(meta.options) ? meta.options : [],
                    saving: false,
                    error: '',
                };

                this.$nextTick(() => {
                    const input = this.gridRootEl()?.querySelector(`[data-gapp-inline-input="${item.id}-${field}"]`);
                    if (!input) return;

                    if (
                        type === 'select'
                        && input.tagName === 'SELECT'
                        && this.inlineEdit.options.some((o) => o?.color || o?.color_slug)
                        && AuiSelectBridge.isActive()
                    ) {
                        const optMap = new Map(this.inlineEdit.options.map((o) => [String(o.value), o]));
                        Array.from(input.options).forEach((optEl) => {
                            const metaOpt = optMap.get(String(optEl.value));
                            if (!metaOpt) return;
                            if (metaOpt.color) optEl.dataset.color = String(metaOpt.color);
                            if (metaOpt.color_slug) optEl.dataset.syscolor = String(metaOpt.color_slug);
                        });
                        input.value = String(this.inlineEdit.value ?? '');
                        input.classList.add('select2Color');
                        input.dataset.gappInlineBridge = '1';
                        if (!input.getAttribute('name')) {
                            input.setAttribute('name', field);
                        }
                        AuiSelectBridge.initIn(input.parentElement, null, 'select[data-gapp-inline-bridge="1"]');
                        this._inlineSelectEl = input;
                        input._auiBridge?.open();
                        return;
                    }

                    if (typeof input.focus === 'function') {
                        input.focus();
                    }
                });
            } catch (error) {
                Notifier.error(error.message || 'Impossible d’ouvrir l’édition inline.');
            }
        },

        async commitInlineEdit() {
            const { itemId, field, value, etag, saving } = this.inlineEdit;
            if (!itemId || !field || saving) return;

            this._fetchGeneration += 1;
            this._inlineOpenGen += 1;
            this.cancelInlineEdit();

            const rowIdx = this.items.findIndex((row) => row.id === itemId);
            const previousRow = rowIdx !== -1 ? { ...this.items[rowIdx] } : null;
            if (rowIdx !== -1) {
                const optimisticRow = { ...this.items[rowIdx], [field]: value };
                if (field === 'note') {
                    const isCleared = value === '' || value === null || value === undefined;
                    optimisticRow.note_fmt = isCleared ? null : Number(value).toFixed(2);
                }
                this.items.splice(rowIdx, 1, optimisticRow);
            }

            if (!this.inlineSavingIds.includes(itemId)) {
                this.inlineSavingIds.push(itemId);
            }

            try {
                const res = await InlineCellEditor.patch(this.urls.patchInline, itemId, field, value, etag);
                this.inlineSavingIds = this.inlineSavingIds.filter((id) => id !== itemId);

                if (res?.item) {
                    const idx = this.items.findIndex((row) => row.id === itemId);
                    if (idx !== -1 && this.inlineEdit.itemId !== itemId) {
                        this.items.splice(idx, 1, res.item);
                    }
                }
                Notifier.success('Modification enregistrée.');
                window.dispatchEvent(new CustomEvent('gapp:saved', {
                    detail: {
                        entity: this.entity,
                        channel: this.channel,
                        item: res?.item || null,
                        mode: 'inline',
                        skipSelfFetch: true,
                    },
                }));

                if (res?.traitement_token) {
                    this.trackJobIfNeeded(res, 'gapp:saved').catch(() => {});
                }
            } catch (error) {
                this.inlineSavingIds = this.inlineSavingIds.filter((id) => id !== itemId);
                if (previousRow) {
                    const idx = this.items.findIndex((row) => row.id === itemId);
                    if (idx !== -1) {
                        this.items.splice(idx, 1, previousRow);
                    }
                }
                if (error.status === 409) {
                    Notifier.warning('Conflit de version détecté. Rechargement des données.');
                    this.fetchItems(false, { silent: true }).catch(() => {});
                    return;
                }
                const fieldErr = error.errors?.[field]?.[0];
                Notifier.error(fieldErr || error.message || 'Erreur de validation.');
                if (this.inlineEdit.itemId === null) {
                    this.fetchItems(false, { silent: true }).catch(() => {});
                }
            }
        },

        cancelInlineEdit() {
            if (this._inlineSelectEl) {
                AuiSelectBridge.destroy(this._inlineSelectEl);
                this._inlineSelectEl = null;
            }
            this.inlineEdit = {
                itemId: null,
                field: null,
                type: 'string',
                value: '',
                etag: null,
                options: [],
                saving: false,
                error: '',
            };
        },

        setViewType(nextType) {
            if (!nextType || this.viewType === nextType) return;
            this.viewType = nextType;
            this.cancelInlineEdit();
            this.$dispatch('gapp:view-type-changed', {
                viewType: nextType,
                channel: this.channel,
                entity: this.entity,
            });
            if (this.reloadOnViewTypeChange) {
                this.page = 1;
                this.fetchItems();
            } else if (this.syncUrl) {
                UrlQuerySync.write(this.currentUrlState(), {
                    sort: this.defaultSort,
                    dir: this.defaultDir,
                    per_page: config.perPage || 25,
                    view_type: this.defaultViewType,
                });
            }
        },

        widgetCardMeta(item) {
            const isActiveUi = Boolean(window.Alpine?.store?.('activeUi'));
            const defaultAccent = isActiveUi ? 'var(--aui-brand)' : '#17a2b8';
            const badgeInfo = isActiveUi ? 'aui-badge-info' : 'badge-info';
            const badgeLight = isActiveUi ? 'aui-badge-neutral' : 'badge-light border';
            const badgeSuccess = isActiveUi ? 'aui-badge-success' : 'badge-success';
            const badgeSecondary = isActiveUi ? 'aui-badge-neutral' : 'badge-secondary';

            if (!item || typeof item !== 'object') {
                return { title: '—', toString: '—', subtitle: '', accentColor: defaultAccent, icon: 'fas fa-layer-group', badges: [], meta: [] };
            }

            const cfg = this.widgetViewConfig || {};
            const titleKey = cfg.title_field || 'label';
            const rawToString = (typeof item.toString === 'string' && item.toString.trim() !== '') ? item.toString : null;
            const title = String(item[titleKey] ?? rawToString ?? item.name ?? item.titre ?? item.nom ?? item.code ?? `#${item.id ?? ''}`);
            const toString = rawToString !== null ? rawToString : title;

            const stripHtml = (raw) => {
                if (raw === null || raw === undefined) return '';
                return String(raw).replace(/<[^>]*>/g, ' ').replace(/\s+/g, ' ').trim();
            };

            let subtitle = '';
            const subtitleCandidates = [cfg.subtitle_field, 'label', 'sous_titre', 'description', 'contenu', 'reference'].filter(Boolean);
            for (const key of subtitleCandidates) {
                if (key === titleKey) continue;
                const txt = stripHtml(item[key]);
                if (txt && txt !== title) {
                    subtitle = txt.length > 120 ? `${txt.slice(0, 117)}...` : txt;
                    break;
                }
            }

            const colorCandidates = [cfg.color_field, 'sysColor_color', 'sysColor_hex', 'hex'].filter(Boolean);
            let accentColor = defaultAccent;
            for (const cKey of colorCandidates) {
                if (item[cKey]) {
                    accentColor = String(item[cKey]);
                    break;
                }
            }

            const icon = (cfg.icon_field && item[cfg.icon_field]) ? String(item[cfg.icon_field]) : (cfg.default_icon || 'fas fa-layer-group');
            const badges = [];

            if (Array.isArray(cfg.badges) && cfg.badges.length > 0) {
                cfg.badges.forEach((b) => {
                    if (b.kind === 'relation' && item[b.key]) {
                        badges.push({ text: String(item[b.key]), color: b.color_key ? item[b.color_key] : null, style: badgeInfo });
                    } else if (b.kind === 'items' && Array.isArray(item[b.key])) {
                        item[b.key].slice(0, 4).forEach((rel) => {
                            const relLabel = rel?.[b.display || 'nom'] || rel?.label || rel?.titre;
                            if (relLabel) badges.push({ text: String(relLabel), color: null, style: badgeLight });
                        });
                    } else if (b.kind === 'boolean' && item[b.key] !== undefined && item[b.key] !== null) {
                        const val = Boolean(item[b.key]);
                        badges.push({ text: val ? (b.label || 'Oui') : `Non ${b.label || ''}`.trim(), color: null, style: val ? badgeSuccess : badgeSecondary });
                    } else if (b.kind === 'enum' && item[b.key]) {
                        badges.push({ text: String(item[b.key]), color: null, style: badgeSecondary });
                    }
                });
            } else {
                Object.entries(item).forEach(([k, v]) => {
                    if (k.endsWith('_items') && Array.isArray(v)) {
                        v.slice(0, 4).forEach((rel) => {
                            const relLabel = rel?.nom || rel?.titre || rel?.name || rel?.label;
                            if (relLabel) badges.push({ text: String(relLabel), color: null, style: badgeLight });
                        });
                    } else if ((k.endsWith('_nom') || k.endsWith('_name') || k.endsWith('_titre')) && v) {
                        badges.push({ text: String(v), color: null, style: badgeInfo });
                    }
                });
            }

            const meta = [];
            const metaKeys = Array.isArray(cfg.meta_fields) ? cfg.meta_fields : ['ordre', 'date_publication', 'reference'];
            metaKeys.forEach((mKey) => {
                if (item[mKey] !== null && item[mKey] !== undefined && item[mKey] !== '') {
                    meta.push(String(item[mKey]));
                }
            });

            return { title, toString, subtitle, accentColor, icon, badges, meta };
        },

        async updateItemAttributes(item, attributes = {}) {
            if (!item?.id || !this.urls.updateAttributes) return false;
            try {
                const res = await HttpClient.post(this.urls.updateAttributes, {
                    id: item.id,
                    ...attributes,
                });
                Notifier.success(res.message || 'Mise à jour réussie.');
                if (res?.traitement_token) {
                    await this.trackJobIfNeeded(res, 'gapp:saved');
                } else {
                    await this.fetchItems(false, { silent: true }).catch(() => {});
                }
                return true;
            } catch (error) {
                Notifier.error(error.message || 'Impossible de mettre à jour les attributs.');
                return false;
            }
        },

        getDragKey(item) {
            if (!item) return null;
            return item[this.dragItemKey] ?? item.id ?? null;
        },

        canDragOrdre(item) {
            const key = this.getDragKey(item);
            const allowedByItem = item?.id ? this.canItem('update', item.id) : true;
            return Boolean(
                item &&
                key !== null &&
                key !== undefined &&
                !this.dragOrdre.saving &&
                (!item.id || !this.isInlineEditing(item.id, 'ordre')) &&
                this.permissions.edit &&
                allowedByItem &&
                (this.urls.reorder || this.urls.updateAttributes)
            );
        },

        dragStartOrdre(event, item) {
            if (!this.canDragOrdre(item)) {
                event.preventDefault();
                return;
            }
            this._fetchGeneration += 1;
            const key = this.getDragKey(item);
            this.dragOrdre.draggedId = key;
            this.dragOrdre.overId = key;
            if (event.dataTransfer) {
                event.dataTransfer.effectAllowed = 'move';
                event.dataTransfer.setData('text/plain', String(key));
                const rowEl = event.currentTarget?.closest('[data-gapp-drag-item], tr');
                if (rowEl && typeof event.dataTransfer.setDragImage === 'function') {
                    event.dataTransfer.setDragImage(rowEl, 16, 16);
                }
            }
        },

        dragOverOrdre(event, item) {
            const key = this.getDragKey(item);
            if (!this.dragOrdre.draggedId || key === null || key === undefined) return;
            event.preventDefault();
            if (event.dataTransfer) {
                event.dataTransfer.dropEffect = 'move';
            }
            if (this.dragOrdre.draggedId !== key) {
                this.dragOrdre.overId = key;
            }
        },

        async dropOrdre(event, targetItem) {
            event.preventDefault();
            const draggedKey = this.dragOrdre.draggedId;
            const targetKey = this.getDragKey(targetItem);
            this.dragOrdre.overId = null;
            this.dragOrdre.draggedId = null;

            if (!draggedKey || targetKey === null || targetKey === undefined || draggedKey === targetKey || this.dragOrdre.saving) {
                return;
            }

            const draggedItem = this.items.find((row) => this.getDragKey(row) === draggedKey);
            if (!draggedItem || !this.canDragOrdre(draggedItem)) {
                return;
            }

            const draggedIndex = this.items.findIndex((row) => this.getDragKey(row) === draggedKey);
            const targetIndex = this.items.findIndex((row) => this.getDragKey(row) === targetKey);
            const parsedTargetOrdre = Number(targetItem.ordre);
            const targetOrdre = Number.isFinite(parsedTargetOrdre) && parsedTargetOrdre > 0
                ? parsedTargetOrdre
                : ((this.meta.current_page || 1) - 1) * (this.meta.per_page || 25) + targetIndex + 1;

            if (this.urls.reorder && draggedIndex !== -1 && targetIndex !== -1) {
                const previousItems = [...this.items];
                const reordered = [...this.items];
                const [moved] = reordered.splice(draggedIndex, 1);
                reordered.splice(targetIndex, 0, moved);
                const orderedKeys = reordered.map((row) => this.getDragKey(row)).filter((v) => v !== null && v !== undefined);
                reordered.forEach((row, idx) => {
                    row.ordre = idx + 1;
                });

                this._fetchGeneration += 1;
                this.lastVersion = null;
                this.items = reordered;
                this.dragOrdre.saving = true;
                try {
                    const res = await HttpClient.post(this.urls.reorder, {
                        ordered_keys: orderedKeys,
                        dragged_key: draggedKey,
                        target_ordre: targetOrdre,
                    });
                    this._fetchGeneration += 1;
                    this.lastVersion = null;
                    this.dragOrdre.saving = false;
                    Notifier.success(res.message || 'Ordre mis à jour.');
                    await this.fetchItems(false, { silent: true }).catch(() => {});
                    this._autoRefresh?.markSynced();
                    window.dispatchEvent(new CustomEvent('gapp:saved', {
                        detail: { entity: this.entity, channel: this.channel, mode: 'inline', skipSelfFetch: true },
                    }));
                } catch (error) {
                    this.items = previousItems;
                    Notifier.error(error.message || 'Impossible de réordonner les éléments.');
                } finally {
                    this.dragOrdre.saving = false;
                }
                return;
            }

            if (Number(draggedItem.ordre) === targetOrdre) {
                return;
            }

            const previousItems = [...this.items];
            if (draggedIndex !== -1 && targetIndex !== -1) {
                const reordered = [...this.items];
                const [moved] = reordered.splice(draggedIndex, 1);
                reordered.splice(targetIndex, 0, moved);
                this.items = reordered;
            }

            this._fetchGeneration += 1;
            this.lastVersion = null;
            this.dragOrdre.saving = true;
            try {
                const updated = await this.updateItemAttributes(draggedItem, { ordre: targetOrdre });
                if (updated) {
                    this._autoRefresh?.markSynced();
                    window.dispatchEvent(new CustomEvent('gapp:saved', {
                        detail: { entity: this.entity, channel: this.channel, mode: 'inline', skipSelfFetch: true },
                    }));
                } else {
                    this.items = previousItems;
                }
            } catch (_) {
                this.items = previousItems;
            } finally {
                this.dragOrdre.saving = false;
            }
        },

        dragEndOrdre() {
            this.dragOrdre.draggedId = null;
            this.dragOrdre.overId = null;
        },

        dragRowClass(item) {
            const key = this.getDragKey(item);
            if (!this.dragOrdre.draggedId || key === null || key === undefined) return '';
            if (this.dragOrdre.draggedId === key) return 'gapp-drag-source';
            if (this.dragOrdre.overId === key) return 'gapp-drag-over';
            return '';
        },

        async trackJobIfNeeded(response, eventName = 'gapp:saved') {
            const token = response?.traitement_token;
            if (!token) return;

            if (!this.activeJobTokens.includes(token)) {
                this.activeJobTokens.push(token);
            }
            this.jobProgress = { active: true, label: 'Traitement en cours...', progress: 0 };
            try {
                await TraitementPoller.track(token, {
                    startUrl: this.urls.traitementStart || '/admin/traitement/start',
                    statusUrl: this.urls.traitementStatus || '/admin/traitement/status/:token',
                    onProgress: ({ label, progress }) => {
                        this.jobProgress = { active: true, label, progress };
                    },
                    onDone: async () => {
                        this.activeJobTokens = this.activeJobTokens.filter((t) => t !== token);
                        if (this.activeJobTokens.length === 0) {
                            this.jobProgress = { active: false, label: '', progress: 100 };
                        }
                        await this.fetchItems(false, { silent: true }).catch(() => {});
                        await this.refreshNotifications();
                        window.dispatchEvent(new CustomEvent(eventName, {
                            detail: { entity: this.entity, channel: this.channel, mode: 'inline', skipSelfFetch: true },
                        }));
                    },
                    onError: (msg) => {
                        this.activeJobTokens = this.activeJobTokens.filter((t) => t !== token);
                        if (this.activeJobTokens.length === 0) {
                            this.jobProgress = { active: false, label: '', progress: 0 };
                        }
                        Notifier.error(msg);
                    },
                });
            } catch (_) {
                this.activeJobTokens = this.activeJobTokens.filter((t) => t !== token);
                if (this.activeJobTokens.length === 0) {
                    this.jobProgress = { active: false, label: '', progress: 0 };
                }
                await this.fetchItems(false, { silent: true }).catch(() => {});
            }
        },

        async refreshNotifications() {
            if (!this.urls.notifications) return;
            try {
                const payload = await HttpClient.get(this.urls.notifications);
                window.dispatchEvent(new CustomEvent('gapp:notifications-updated', { detail: payload }));
            } catch (_) {
                // Notification polling best-effort
            }
        },

        applyFilterStat(filterField, filterValue) {
            if (!filterField) return;
            this.filters[filterField] = String(filterValue ?? '');
            Select2Adapter.syncFromForm(this.gridRootEl(), this.filters, 'select.select2[data-gapp-filter]');
            this.applyFilters();
        },

        persistedFiltersPayload() {
            const scopeKeys = new Set(Object.keys(this.scope || {}));
            const nonPinnedKeys = new Set(this.nonPinnedFilterFields || []);
            const payload = {};
            Object.entries(this.filters || {}).forEach(([key, value]) => {
                if (!scopeKeys.has(key) && !nonPinnedKeys.has(key) && value !== null && value !== undefined && value !== '') {
                    payload[key] = value;
                }
            });
            if (this.search && this.search.trim() !== '') {
                payload.__search = this.search.trim();
            }
            return payload;
        },

        async syncPinnedFilters() {
            if (this.isMany || !this.pinFilterUrl) return;
            const payload = this.persistedFiltersPayload();
            if (Object.keys(payload).length === 0) {
                await this.unpinFilters();
                return;
            }
            await this.pinFilters(payload, { silent: true });
        },

        async pinFilters(customPayload = null, options = {}) {
            if (this.isMany || !this.pinFilterUrl) return;
            const payload = customPayload ?? this.persistedFiltersPayload();
            if (Object.keys(payload).length === 0) {
                await this.unpinFilters(options);
                return;
            }
            try {
                const res = await HttpClient.post(this.pinFilterUrl, {
                    model_name: this.entity,
                    context_key: this.channel,
                    filters: payload,
                });
                this.isFilterPinned = Boolean(res?.pinned ?? true);
                this.autoPinFilters = true;
                if (!options.silent) {
                    Notifier.success('Filtre fixé pour vos prochaines visites.');
                }
            } catch (_) {
                // Persistence best-effort
            }
        },

        async unpinFilters(options = {}) {
            if (this.isMany || !this.unpinFilterUrl) return;
            try {
                await HttpClient.delete(this.unpinFilterUrl, {
                    model_name: this.entity,
                    context_key: this.channel,
                });
                this.isFilterPinned = false;
                if (options.disableAutoPin) {
                    this.autoPinFilters = false;
                }
                if (!options.silent) {
                    Notifier.info('Filtre détaché.');
                }
            } catch (_) {
                // Persistence best-effort
            }
        },

        async togglePinFilters() {
            if (this.isFilterPinned) {
                await this.unpinFilters({ disableAutoPin: true });
            } else {
                await this.pinFilters();
            }
        },

        _filterChipVersion: 0,
        filterChipLabels: config.filterChipLabels || {},

        applyFilters(options = {}) {
            this._filterChipVersion += 1;
            this.page = 1;
            this.fetchItems(this.syncUrl);
            if (!this.isMany && this.autoPinFilters && options.pin !== false) {
                this.syncPinnedFilters();
            }
        },

        async removeFilterChip(key) {
            if (!key) return;
            if (key === '__search__') {
                this.clearSearch();
                return;
            }
            const root = this.gridRootEl();
            const scopeKeys = new Set(Object.keys(this.scope || {}));
            if (scopeKeys.has(key)) return;

            this.filters[key] = '';
            if (typeof this.handleFilterCascade === 'function') {
                await this.handleFilterCascade(key, '');
            }
            Select2Adapter.syncFromForm(root, this.filters, 'select.select2[data-gapp-filter]');
            this._filterChipVersion += 1;
            window.dispatchEvent(new CustomEvent('gapp:filter-chip-removed', {
                detail: { channel: this.channel, key },
            }));
            this.applyFilters();
        },

        clearSearch() {
            if (!this.search) return;
            clearTimeout(this._searchTimer);
            this.search = '';
            this.page = 1;
            this.fetchItems(this.syncUrl);
            if (!this.isMany && this.autoPinFilters) {
                this.syncPinnedFilters();
            }
        },

        async resetFilters() {
            const root = this.gridRootEl();
            clearTimeout(this._searchTimer);
            this.search = '';
            root?.querySelectorAll('select.select2[data-gapp-filter]').forEach((el) => {
                Select2Adapter.restoreInitialOptions(el, '');
            });
            const scopeKeys = new Set(Object.keys(this.scope || {}));
            Object.keys(this.filters || {}).forEach((key) => {
                if (!scopeKeys.has(key)) {
                    this.filters[key] = '';
                }
            });
            Select2Adapter.syncFromForm(root, this.filters, 'select.select2[data-gapp-filter]');
            this.sort = this.defaultSort;
            this.dir = this.defaultDir;
            this.page = 1;
            window.dispatchEvent(new CustomEvent('gapp:context-filters-reset', {
                detail: { channel: this.channel },
            }));
            await this.unpinFilters({ silent: true });
            await this.fetchItems(this.syncUrl);
            this.$nextTick(() => {
                Select2Adapter.syncFromForm(root, this.filters, 'select.select2[data-gapp-filter]');
            });
        },

        resetSort() {
            this.sort = this.defaultSort;
            this.dir = this.defaultDir;
            this.page = 1;
            this.fetchItems();
        },

        toggleSort(field) {
            if (!this.hasCustomSort && field === this.defaultSort) {
                this.dir = this.defaultDir === 'asc' ? 'desc' : 'asc';
            } else if (this.sort === field) {
                if (this.dir === 'asc') {
                    this.dir = 'desc';
                } else {
                    this.sort = this.defaultSort;
                    this.dir = this.defaultDir;
                }
            } else {
                this.sort = field;
                this.dir = 'asc';
            }
            this.page = 1;
            this.fetchItems();
        },

        sortClass(field) {
            const isActiveUi = Boolean(window.Alpine?.store?.('activeUi'));
            if (isActiveUi) {
                if (this.sort !== field) return 'aui-sortable';
                return `aui-sortable ${this.dir}`;
            }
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

        ensureLoadingOverlay() {
            const root = this.gridRootEl();
            if (!root) return;
            const host = root.querySelector('.data-container') || root.querySelector('.crud-card-body');
            if (!host || host.querySelector(':scope > .gapp-loading-overlay, :scope > .aui-loading-overlay')) return;

            const isActiveUi = Boolean(window.Alpine?.store?.('activeUi'));
            const overlay = document.createElement('div');
            if (isActiveUi) {
                overlay.className = 'aui-loading-overlay hidden';
                overlay.setAttribute('aria-hidden', 'true');
                overlay.innerHTML = '<span class="aui-spinner"></span><span>Mise à jour...</span>';
            } else {
                overlay.className = 'gapp-loading-overlay d-none';
                overlay.setAttribute('aria-hidden', 'true');
                overlay.innerHTML = '<span class="text-info d-inline-flex align-items-center small font-weight-bold"><i class="fas fa-spinner fa-spin mr-1"></i><span>Mise à jour...</span></span>';
            }
            host.appendChild(overlay);
        },

        syncLoadingOverlay(isLoading) {
            const root = this.gridRootEl();
            if (!root) return;
            const overlay = root.querySelector('.aui-loading-overlay, .gapp-loading-overlay');
            if (!overlay) return;
            const hideClass = overlay.classList.contains('aui-loading-overlay') ? 'hidden' : 'd-none';
            if (isLoading) {
                overlay.classList.remove(hideClass);
            } else {
                overlay.classList.add(hideClass);
            }
        },

        openCreate() {
            window.dispatchEvent(new CustomEvent('gapp:open-create', {
                detail: {
                    entity: this.entity,
                    channel: this.channel,
                    defaults: { ...this.ownedDefaults, ...this.scope },
                    defaultLabels: { ...(this.scopeLabels || {}) },
                    lockedFields: [...new Set([...this.lockedFields, ...Object.keys(this.scope || {})])],
                    editableFields: this.editableFields,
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
                    lockedFields: [...new Set([...this.lockedFields, ...Object.keys(this.scope || {})])],
                    editableFields: this.editableFields,
                },
            }));
        },

        openBulkEdit() {
            if (this.selectedIds.length === 0) return;
            const selectedSet = new Set(this.selectedIds.map(String));
            const selectedItems = Array.isArray(this.items)
                ? this.items.filter((item) => selectedSet.has(String(item.id)))
                : [];
            window.dispatchEvent(new CustomEvent('gapp:open-bulk-edit', {
                detail: {
                    entity: this.entity,
                    channel: this.channel,
                    ids: [...this.selectedIds],
                    items: selectedItems,
                    lockedFields: [...new Set([...this.lockedFields, ...Object.keys(this.scope || {})])],
                    editableFields: this.editableFields,
                },
            }));
        },

        openShow(item) {
            window.dispatchEvent(new CustomEvent('gapp:open-show', {
                detail: { entity: this.entity, channel: this.channel, item, id: item.id },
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
                if (res?.traitement_token) {
                    await this.trackJobIfNeeded(res, 'gapp:deleted');
                } else {
                    window.dispatchEvent(new CustomEvent('gapp:deleted', {
                        detail: { entity: this.entity, channel: this.channel },
                    }));
                }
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
                if (res?.traitement_token) {
                    await this.trackJobIfNeeded(res, 'gapp:deleted');
                } else {
                    window.dispatchEvent(new CustomEvent('gapp:deleted', {
                        detail: { entity: this.entity, channel: this.channel },
                    }));
                }
            } catch (error) {
                Notifier.error(error.message || 'Erreur lors de la suppression groupée.');
            }
        },
    };
}
