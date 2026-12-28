/**
 * Composant Alpine principal de `VS Directives` (Gapp Studio V2).
 * Strictement isolé de `resources/js/pkg-gapp/` (Studio V1) ; consomme les routes `vsDirectives.*`.
 */
const VSD_UI_STORAGE_KEY = 'vsd-workspace-ui-v1';
const VSD_CTX_STORAGE_KEY = 'vsd-workspace-context-v1';

function readStoredJson(key, fallback = {}) {
    try {
        const raw = window.localStorage.getItem(key);
        if (!raw) return fallback;
        const parsed = JSON.parse(raw);
        return parsed && typeof parsed === 'object' ? parsed : fallback;
    } catch (_) {
        return fallback;
    }
}

function writeStoredJson(key, payload) {
    try {
        window.localStorage.setItem(key, JSON.stringify(payload));
    } catch (_) {
        // Ignorer les erreurs de stockage privé
    }
}

export function registerVsDirectives(Alpine) {
    Alpine.data('vsDirectivesWorkbench', (bootConfig) => ({
        packages: bootConfig.packages || [],
        entities: bootConfig.entities || [],
        mixins: bootConfig.mixins || [],
        catalogue: bootConfig.catalogue || [],
        projectDirectives: bootConfig.projectDirectives || [],
        pendingChanges: bootConfig.pendingChanges || { total_changes: 0, total_entities: 0, dirty_entity_ids: [], project_changes: [], groups: [] },
        fichesIa: bootConfig.fichesIa || [],
        urls: bootConfig.urls || {},
        appEnv: bootConfig.appEnv || 'local',
        csrf: document.querySelector('meta[name="csrf-token"]')?.content || '',

        // Mise en page IDE (volets & tailles)
        leftVisible: true,
        rightVisible: true,
        bottomVisible: true,
        isFullscreen: typeof document !== 'undefined' && Boolean(document.fullscreenElement),
        leftWidth: Number(localStorage.getItem('vsd-left-w') || 280),
        rightWidth: Number(localStorage.getItem('vsd-right-w') || 375),
        bottomHeight: Number(localStorage.getItem('vsd-bottom-h') || 195),
        leftView: 'explorer',
        rightTab: 'ai',
        bottomTab: 'console',

        // Onglets multi-entités & cache léger de snapshots
        openTabs: [],
        activeTabKey: '',
        activeSubtab: 'directives',
        snapshots: {},
        loadingSnapshot: false,

        // Filtres Explorateur & Palette
        explorerSearch: '',
        explorerFilter: 'all',
        explorerPinnedPkg: localStorage.getItem('vsd-pinned-pkg') || '',
        collapsedPkgs: {},
        paletteSearch: '',
        paletteCategory: 'all',
        paletteScope: 'all',
        paletteImplFilter: 'all',
        paletteFiltersCollapsed: false,
        guideTooltip: { visible: false, def: null, top: 0, left: 0 },

        // Filtres Éditeur Directives Actives (Vue Table / Vue Widget + Formulaire Ajout)
        dirViewMode: 'table',
        dirSearch: '',
        dirScopeFilter: 'all',
        dirTargetFilter: '',
        dirCatFilter: 'all',
        focusedDirectiveSlug: 'generation',
        addingDirective: null,
        draftValues: {},
        savingKey: null,

        // Attributs Drag & Drop
        dragAttrId: null,
        newAttrOpen: false,
        newAttrForm: { name: '', data_type: 'String', calculable: true, calculable_sql: '' },

        // Audit lecture seule
        selectedAuditPath: '',
        auditFileData: null,
        auditFileLoading: false,
        auditWrap: false,

        // Panneau Droit Fiches IA
        aiFilterStatus: 'all',
        aiOnlyCurrentEntity: false,
        aiComposerType: 'mixte',
        aiComposerMsg: '',
        aiSubmitting: false,
        aiBusyId: null,

        // Console CLI & Quick Open
        cliRunning: false,
        cliLogs: [],
        quickOpenVisible: false,
        quickOpenQuery: '',
        _persistReady: false,
        _persistTimer: null,

        categoriesMeta: [
            { key: 'all', label: 'Toutes', svg: 'group-identity', accent: 'var(--aui-brand)' },
            { key: 'identite', label: 'Identité', svg: 'group-identity', accent: '#14b8a6' },
            { key: 'tableau', label: 'Tableau', svg: 'group-table', accent: '#38bdf8' },
            { key: 'formulaire', label: 'Formulaire', svg: 'group-form', accent: '#10b981' },
            { key: 'validation', label: 'Validation', svg: 'group-dynamic', accent: '#f59e0b' },
            { key: 'detail', label: 'Détail', svg: 'group-show', accent: '#a78bfa' },
            { key: 'relations', label: 'Relations', svg: 'group-relations', accent: '#f472b6' },
        ],

        async init() {
            const initId = Number(bootConfig.initialEntityId || 0);
            if (initId > 0 && bootConfig.initialSnapshot) {
                this.snapshots[initId] = bootConfig.initialSnapshot;
                this.syncDraftsFromSnapshot(bootConfig.initialSnapshot);
            }

            // 1. Restaurer la personnalisation de l'interface Workspace
            this.restoreWorkspaceUi();

            // 2. Restaurer le contexte de travail (onglets, entité active, portée, cible, catégorie)
            const urlEntityId = Number(new URLSearchParams(window.location.search).get('entity_id') || 0);
            const restoredTarget = this.restoreWorkingContext(initId, urlEntityId);

            // Charger le snapshot si l'entité restaurée diffère du boot serveur
            const activeEntId = this.activeEntityId;
            if (activeEntId && !this.snapshots[activeEntId]) {
                await this.refreshEntitySnapshot(activeEntId);
            }
            if (restoredTarget && this.currentSnapshot) {
                const validTarget = (this.currentSnapshot.attributes || []).some((a) => a.name === restoredTarget)
                    || (this.currentSnapshot.relations || []).some((r) => r.key === restoredTarget);
                this.dirTargetFilter = validTarget ? restoredTarget : '';
            }

            // 3. Activer la persistance automatique sur toutes les évolutions UI & contexte
            this._persistReady = true;
            this.bindWorkspacePersistence();

            this.appendLog('VS Directives prêt · Contexte et workspace mémorisés automatiquement.');
            document.addEventListener('fullscreenchange', () => {
                this.isFullscreen = Boolean(document.fullscreenElement);
            });
            window.addEventListener('beforeunload', () => this.persistWorkspaceState(true));
        },

        restoreWorkspaceUi() {
            const ui = readStoredJson(VSD_UI_STORAGE_KEY, {});
            if (typeof ui.leftVisible === 'boolean') this.leftVisible = ui.leftVisible;
            if (typeof ui.rightVisible === 'boolean') this.rightVisible = ui.rightVisible;
            if (typeof ui.bottomVisible === 'boolean') this.bottomVisible = ui.bottomVisible;
            if (Number(ui.leftWidth) >= 210 && Number(ui.leftWidth) <= 480) this.leftWidth = Number(ui.leftWidth);
            if (Number(ui.rightWidth) >= 280 && Number(ui.rightWidth) <= 540) this.rightWidth = Number(ui.rightWidth);
            if (Number(ui.bottomHeight) >= 110 && Number(ui.bottomHeight) <= 460) this.bottomHeight = Number(ui.bottomHeight);
            if (['explorer', 'palette', 'changes'].includes(ui.leftView)) this.leftView = ui.leftView;
            if (['ai', 'guide'].includes(ui.rightTab)) this.rightTab = ui.rightTab;
            if (['console', 'problems', 'yaml'].includes(ui.bottomTab)) this.bottomTab = ui.bottomTab;
            if (['all', 'dirty', 'crud', 'yaml', 'custom'].includes(ui.explorerFilter)) this.explorerFilter = ui.explorerFilter;
            if (typeof ui.explorerPinnedPkg === 'string') {
                const validPkg = !ui.explorerPinnedPkg || this.entities.some((e) => (e.package_name || 'Autre') === ui.explorerPinnedPkg);
                this.explorerPinnedPkg = validPkg ? ui.explorerPinnedPkg : '';
            }
            if (ui.collapsedPkgs && typeof ui.collapsedPkgs === 'object' && !Array.isArray(ui.collapsedPkgs)) {
                this.collapsedPkgs = { ...ui.collapsedPkgs };
            }
            if (['all', 'impl', 'todo'].includes(ui.paletteImplFilter)) this.paletteImplFilter = ui.paletteImplFilter;
            if (typeof ui.paletteFiltersCollapsed === 'boolean') this.paletteFiltersCollapsed = ui.paletteFiltersCollapsed;
            if (['table', 'widgets'].includes(ui.dirViewMode)) this.dirViewMode = ui.dirViewMode;
            if (typeof ui.auditWrap === 'boolean') this.auditWrap = ui.auditWrap;
            if (['all', 'en_attente_ia', 'repondue', 'appliquee'].includes(ui.aiFilterStatus)) this.aiFilterStatus = ui.aiFilterStatus;
            if (typeof ui.aiOnlyCurrentEntity === 'boolean') this.aiOnlyCurrentEntity = ui.aiOnlyCurrentEntity;
        },

        restoreWorkingContext(initId, urlEntityId) {
            const ctx = readStoredJson(VSD_CTX_STORAGE_KEY, {});
            const entityById = new Map(this.entities.map((e) => [Number(e.id), e]));
            const mixinById = new Map(this.mixins.map((m) => [Number(m.id), m]));

            const restoredTabs = [];
            const seenKeys = new Set();
            if (Array.isArray(ctx.openTabs)) {
                ctx.openTabs.forEach((t) => {
                    if (!t || typeof t !== 'object') return;
                    if (t.kind === 'project' && !seenKeys.has('project')) {
                        seenKeys.add('project');
                        restoredTabs.push({ key: 'project', kind: 'project', id: null, label: 'Projet Global' });
                    } else if (t.kind === 'entity') {
                        const id = Number(t.id);
                        const ent = entityById.get(id);
                        const key = `entity:${id}`;
                        if (ent && !seenKeys.has(key)) {
                            seenKeys.add(key);
                            restoredTabs.push({ key, kind: 'entity', id, label: ent.name });
                        }
                    } else if (t.kind === 'mixin') {
                        const id = Number(t.id);
                        const mx = mixinById.get(id);
                        const key = `mixin:${id}`;
                        if (mx && !seenKeys.has(key)) {
                            seenKeys.add(key);
                            restoredTabs.push({ key, kind: 'mixin', id, label: 'Mixin · ' + mx.slug });
                        }
                    }
                });
            }

            if (urlEntityId > 0 && entityById.has(urlEntityId)) {
                const urlKey = `entity:${urlEntityId}`;
                if (!seenKeys.has(urlKey)) {
                    restoredTabs.push({ key: urlKey, kind: 'entity', id: urlEntityId, label: entityById.get(urlEntityId).name });
                    seenKeys.add(urlKey);
                }
                this.openTabs = restoredTabs;
                this.activeTabKey = urlKey;
            } else if (restoredTabs.length > 0) {
                this.openTabs = restoredTabs;
                this.activeTabKey = seenKeys.has(ctx.activeTabKey) ? ctx.activeTabKey : restoredTabs[0].key;
            } else if (initId > 0 && bootConfig.initialSnapshot) {
                this.openTabs = [{ key: `entity:${initId}`, kind: 'entity', id: initId, label: bootConfig.initialSnapshot.entity?.name || `#${initId}` }];
                this.activeTabKey = `entity:${initId}`;
            } else {
                this.openTabs = [{ key: 'project', kind: 'project', id: null, label: 'Projet Global' }];
                this.activeTabKey = 'project';
            }

            if (['directives', 'attributes', 'relations', 'audit'].includes(ctx.activeSubtab)) {
                this.activeSubtab = ctx.activeSubtab;
            }
            if (['all', 'entity', 'attribute', 'relation'].includes(ctx.dirScopeFilter)) {
                this.dirScopeFilter = ctx.dirScopeFilter;
            }
            if (['all', 'entity', 'attribute', 'relation', 'project'].includes(ctx.paletteScope)) {
                this.paletteScope = ctx.paletteScope;
            }
            if (this.activeTab?.kind === 'project') {
                this.paletteScope = 'project';
            }
            const validCats = this.categoriesMeta.map((c) => c.key);
            if (validCats.includes(ctx.dirCatFilter)) {
                this.dirCatFilter = ctx.dirCatFilter;
                this.paletteCategory = ctx.dirCatFilter;
            } else if (validCats.includes(ctx.paletteCategory)) {
                this.paletteCategory = ctx.paletteCategory;
                this.dirCatFilter = ctx.paletteCategory;
            }
            if (typeof ctx.focusedDirectiveSlug === 'string' && ctx.focusedDirectiveSlug) {
                this.focusedDirectiveSlug = ctx.focusedDirectiveSlug;
            }

            return typeof ctx.dirTargetFilter === 'string' ? ctx.dirTargetFilter : '';
        },

        bindWorkspacePersistence() {
            const watchedProps = [
                'leftVisible', 'rightVisible', 'bottomVisible',
                'leftWidth', 'rightWidth', 'bottomHeight',
                'leftView', 'rightTab', 'bottomTab',
                'explorerFilter', 'explorerPinnedPkg', 'collapsedPkgs',
                'paletteImplFilter', 'paletteFiltersCollapsed', 'dirViewMode', 'auditWrap', 'aiFilterStatus', 'aiOnlyCurrentEntity',
                'openTabs', 'activeTabKey', 'activeSubtab',
                'dirScopeFilter', 'paletteScope', 'dirTargetFilter',
                'dirCatFilter', 'paletteCategory', 'focusedDirectiveSlug',
            ];
            watchedProps.forEach((prop) => {
                this.$watch(prop, () => this.persistWorkspaceState(false));
            });
        },

        persistWorkspaceState(immediate = false) {
            if (!this._persistReady) return;
            const flush = () => {
                this._persistTimer = null;
                writeStoredJson(VSD_UI_STORAGE_KEY, {
                    leftVisible: Boolean(this.leftVisible),
                    rightVisible: Boolean(this.rightVisible),
                    bottomVisible: Boolean(this.bottomVisible),
                    leftWidth: Number(this.leftWidth),
                    rightWidth: Number(this.rightWidth),
                    bottomHeight: Number(this.bottomHeight),
                    leftView: this.leftView,
                    rightTab: this.rightTab,
                    bottomTab: this.bottomTab,
                    explorerFilter: this.explorerFilter,
                    explorerPinnedPkg: this.explorerPinnedPkg,
                    collapsedPkgs: { ...(this.collapsedPkgs || {}) },
                    paletteImplFilter: this.paletteImplFilter,
                    paletteFiltersCollapsed: Boolean(this.paletteFiltersCollapsed),
                    dirViewMode: this.dirViewMode,
                    auditWrap: Boolean(this.auditWrap),
                    aiFilterStatus: this.aiFilterStatus,
                    aiOnlyCurrentEntity: Boolean(this.aiOnlyCurrentEntity),
                });
                writeStoredJson(VSD_CTX_STORAGE_KEY, {
                    openTabs: (this.openTabs || []).map((t) => ({ key: t.key, kind: t.kind, id: t.id, label: t.label })),
                    activeTabKey: this.activeTabKey,
                    activeSubtab: this.activeSubtab,
                    dirScopeFilter: this.dirScopeFilter,
                    paletteScope: this.paletteScope,
                    dirTargetFilter: this.dirTargetFilter,
                    dirCatFilter: this.dirCatFilter,
                    paletteCategory: this.paletteCategory,
                    focusedDirectiveSlug: this.focusedDirectiveSlug,
                });
            };
            if (immediate) {
                if (this._persistTimer) clearTimeout(this._persistTimer);
                flush();
                return;
            }
            if (this._persistTimer) clearTimeout(this._persistTimer);
            this._persistTimer = setTimeout(flush, 80);
        },

        // --- Getters ---
        get activeTab() {
            return this.openTabs.find((t) => t.key === this.activeTabKey) || this.openTabs[0] || null;
        },
        get activeEntityId() {
            return this.activeTab?.kind === 'entity' ? Number(this.activeTab.id) : null;
        },
        get currentSnapshot() {
            return this.activeEntityId ? (this.snapshots[this.activeEntityId] || null) : null;
        },
        get currentEntity() {
            return this.currentSnapshot?.entity || null;
        },
        get dirtyEntityIds() {
            return (this.pendingChanges?.dirty_entity_ids || []).map(Number);
        },
        isEntityDirty(id) {
            return this.dirtyEntityIds.includes(Number(id));
        },
        get availableExplorerPackages() {
            const set = new Set();
            this.entities.forEach((e) => set.add(e.package_name || 'Autre'));
            return Array.from(set).sort((a, b) => a.localeCompare(b));
        },
        get filteredExplorerPackages() {
            const q = this.explorerSearch.trim().toLowerCase();
            const pinned = this.explorerPinnedPkg.trim();
            const byPkg = {};
            this.entities.forEach((e) => {
                const pkg = e.package_name || 'Autre';
                if (pinned && pkg !== pinned) return;
                if (q && !String(e.name).toLowerCase().includes(q) && !String(pkg).toLowerCase().includes(q)) return;
                if (this.explorerFilter === 'dirty' && !this.isEntityDirty(e.id)) return;
                if (this.explorerFilter === 'yaml' && e.storage_driver !== 'yaml') return;
                if (this.explorerFilter === 'crud' && e.generation !== 'full_crud') return;
                if (this.explorerFilter === 'custom' && String(e.custom_status || '').includes('100 % Natif')) return;
                (byPkg[pkg] = byPkg[pkg] || []).push(e);
            });
            return Object.entries(byPkg).map(([name, items]) => ({ name, items }));
        },
        pinExplorerPackage(pkgName) {
            const next = String(pkgName || '').trim();
            this.explorerPinnedPkg = next;
            if (next) {
                this.explorerSearch = '';
                this.collapsedPkgs = { ...this.collapsedPkgs, [next]: false };
            }
            try {
                if (next) localStorage.setItem('vsd-pinned-pkg', next);
                else localStorage.removeItem('vsd-pinned-pkg');
            } catch (_) {}
            this.persistWorkspaceState(true);
        },
        togglePackageCollapse(pkgName) {
            this.collapsedPkgs = {
                ...this.collapsedPkgs,
                [pkgName]: !this.collapsedPkgs[pkgName],
            };
        },
        unpinExplorerPackage() {
            this.pinExplorerPackage('');
        },
        get activeRadTargetLabel() {
            if (this.activeTab?.kind === 'project' || this.paletteScope === 'project') {
                return 'Projet Global (Niv. 0)';
            }
            if (!this.currentEntity) {
                return 'Aucune entité ouverte';
            }
            const name = this.currentEntity.name;
            if (this.paletteScope === 'attribute') {
                const attr = this.dirTargetFilter || this.currentSnapshot?.attributes?.[0]?.name || '—';
                return `${name} · ${attr} (Attribut)`;
            }
            if (this.paletteScope === 'relation') {
                const rel = this.dirTargetFilter || this.currentSnapshot?.relations?.[0]?.key || '—';
                return `${name} · ${rel} (Relation)`;
            }
            if (this.paletteScope === 'entity') {
                return `${name} (Entité)`;
            }
            return this.dirTargetFilter ? `${name} · ${this.dirTargetFilter}` : `${name} (Toutes portées)`;
        },
        get activePaletteSummaryLabel() {
            const scopeLabels = { all: 'Toutes portées', entity: 'Entité', attribute: 'Attribut', relation: 'Relation', project: 'Projet' };
            const cat = this.categoriesMeta.find((c) => c.key === this.paletteCategory);
            const parts = [scopeLabels[this.paletteScope] || this.paletteScope, cat?.label || 'Toutes'];
            if (this.paletteImplFilter === 'impl') parts.push('Impl.');
            else if (this.paletteImplFilter === 'todo') parts.push('Non impl.');
            return parts.join(' · ');
        },
        selectPaletteCategory(catKey) {
            this.syncCategory(catKey);
            if (catKey !== 'all') {
                this.paletteFiltersCollapsed = true;
            }
        },
        syncCategory(catKey) {
            this.dirCatFilter = catKey;
            this.paletteCategory = catKey;
        },
        syncScope(scopeKey) {
            if (scopeKey === 'project') {
                this.paletteScope = 'project';
                this.openSpecialTab('project', null, 'Projet Global');
                return;
            }
            this.paletteScope = scopeKey;
            this.dirScopeFilter = scopeKey;
            if (this.activeTab?.kind === 'project') {
                const entTab = this.openTabs.find((t) => t.kind === 'entity');
                if (entTab) {
                    this.activeTabKey = entTab.key;
                } else if (this.entities.length > 0) {
                    this.openEntity(this.entities[0].id, this.entities[0].name);
                }
            }
            if (scopeKey === 'entity') {
                this.dirTargetFilter = '';
            } else if (scopeKey === 'attribute') {
                const attrs = this.currentSnapshot?.attributes || [];
                if (!attrs.some((a) => a.name === this.dirTargetFilter)) {
                    this.dirTargetFilter = attrs[0]?.name || '';
                }
            } else if (scopeKey === 'relation') {
                const rels = this.currentSnapshot?.relations || [];
                if (!rels.some((r) => r.key === this.dirTargetFilter)) {
                    this.dirTargetFilter = rels[0]?.key || '';
                }
            }
        },
        switchSubtab(subtab) {
            this.addingDirective = null;
            this.activeSubtab = subtab;
            if (subtab === 'attributes') {
                this.syncScope('attribute');
            } else if (subtab === 'relations') {
                this.syncScope('relation');
            }
        },
        selectTargetForDirectives(scope, targetKey) {
            this.addingDirective = null;
            this.activeSubtab = 'directives';
            this.dirScopeFilter = scope;
            this.paletteScope = scope;
            this.dirTargetFilter = targetKey || '';
        },
        onCenterTargetChange() {
            if (!this.dirTargetFilter) {
                this.dirScopeFilter = 'all';
                this.paletteScope = 'all';
                return;
            }
            const isAttr = (this.currentSnapshot?.attributes || []).some((a) => a.name === this.dirTargetFilter);
            if (isAttr) {
                this.dirScopeFilter = 'attribute';
                this.paletteScope = 'attribute';
                return;
            }
            const isRel = (this.currentSnapshot?.relations || []).some((r) => r.key === this.dirTargetFilter);
            if (isRel) {
                this.dirScopeFilter = 'relation';
                this.paletteScope = 'relation';
            }
        },
        get hasActiveEditContext() {
            return Boolean(
                this.dirTargetFilter
                || this.dirScopeFilter !== 'all'
                || this.dirCatFilter !== 'all'
                || this.paletteScope !== 'all'
                || this.paletteCategory !== 'all'
                || this.dirSearch.trim()
                || this.paletteSearch.trim()
            );
        },
        clearTargetContext() {
            this.dirTargetFilter = '';
            this.dirScopeFilter = 'all';
            this.paletteScope = 'all';
        },
        clearAllContext() {
            this.addingDirective = null;
            this.dirTargetFilter = '';
            this.dirScopeFilter = 'all';
            this.paletteScope = 'all';
            this.dirCatFilter = 'all';
            this.paletteCategory = 'all';
            this.dirSearch = '';
            this.paletteSearch = '';
            if (this.activeTab?.kind === 'project') {
                const entTab = this.openTabs.find((t) => t.kind === 'entity');
                if (entTab) {
                    this.activeTabKey = entTab.key;
                }
            }
        },
        toggleFullscreen() {
            window.Alpine?.store('activeUi')?.toggleFullscreen();
        },
        isPaletteDirectiveApplied(def, forcedTarget = null) {
            if (!def) return false;
            if (def.scope !== 'project' && !this.activeEntityId) return false;
            return Boolean(this.findAppliedDirective(def, forcedTarget));
        },
        focusAppliedDirective(def) {
            if (!def) return;
            this.addingDirective = null;
            this.activeSubtab = 'directives';
            this.focusedDirectiveSlug = def.slug;
            if (def.scope === 'project') {
                this.openSpecialTab('project', null, 'Projet Global');
            } else if (this.dirScopeFilter !== 'all' && this.dirScopeFilter !== def.scope) {
                this.dirScopeFilter = def.scope;
                this.paletteScope = def.scope;
            }
            if (def.category_group && this.dirCatFilter !== 'all' && this.dirCatFilter !== def.category_group) {
                this.syncCategory(def.category_group);
            }
        },
        showGuideTooltip(ev, def) {
            if (!def || !ev?.currentTarget) return;
            const rect = ev.currentTarget.getBoundingClientRect();
            const tooltipWidth = 300;
            const left = Math.max(8, Math.min(rect.right + 10, window.innerWidth - tooltipWidth - 12));
            const top = Math.max(44, Math.min(rect.top - 10, window.innerHeight - 190));
            this.guideTooltip = { visible: true, def, top, left };
        },
        hideGuideTooltip() {
            this.guideTooltip.visible = false;
        },
        paletteMatchesBase(def) {
            const q = this.paletteSearch.trim().toLowerCase();
            if (q && !String(def.slug).toLowerCase().includes(q) && !String(def.title_fr).toLowerCase().includes(q) && !String(def.description || '').toLowerCase().includes(q)) return false;
            if (this.paletteScope !== 'all' && def.scope !== this.paletteScope) return false;
            if (this.paletteImplFilter === 'impl' && !def.is_implemented) return false;
            if (this.paletteImplFilter === 'todo' && def.is_implemented) return false;
            return true;
        },
        categoryPaletteCount(catKey) {
            return this.catalogue.filter((d) => this.paletteMatchesBase(d) && (catKey === 'all' || d.category_group === catKey)).length;
        },
        get filteredPalette() {
            return this.catalogue.filter((d) => this.paletteMatchesBase(d) && (this.paletteCategory === 'all' || d.category_group === this.paletteCategory));
        },
        get allActiveDirectiveEntries() {
            const isProject = this.activeTab?.kind === 'project';
            const rawList = isProject ? this.projectDirectives : (this.currentSnapshot?.directives || []);
            const byId = new Map(this.catalogue.map((c) => [Number(c.id), c]));
            return rawList
                .map((applied) => {
                    const def = byId.get(Number(applied.catalogue_directive_id));
                    if (!def) return null;
                    return {
                        id: applied.id,
                        applied,
                        def,
                        scope: applied.scope || def.scope,
                        target: String(applied.target_key || ''),
                    };
                })
                .filter(Boolean);
        },
        activeMatchesBase(entry) {
            const isProject = this.activeTab?.kind === 'project';
            const q = this.dirSearch.trim().toLowerCase();
            if (!isProject) {
                if (this.dirScopeFilter !== 'all' && entry.scope !== this.dirScopeFilter) return false;
                if (this.dirTargetFilter && entry.target !== this.dirTargetFilter) return false;
            }
            if (q) {
                const hay = `${entry.def.slug} ${entry.def.title_fr || ''} ${entry.def.description || ''} ${entry.target}`.toLowerCase();
                if (!hay.includes(q)) return false;
            }
            return true;
        },
        activeCategoryCount(catKey) {
            return this.allActiveDirectiveEntries.filter((e) => this.activeMatchesBase(e) && (catKey === 'all' || e.def.category_group === catKey)).length;
        },
        get visibleActiveDirectives() {
            return this.allActiveDirectiveEntries.filter((e) => this.activeMatchesBase(e) && (this.dirCatFilter === 'all' || e.def.category_group === this.dirCatFilter));
        },
        get focusedDirectiveDef() {
            return this.catalogue.find((d) => d.slug === this.focusedDirectiveSlug) || this.catalogue[0] || null;
        },
        get filteredFichesIa() {
            return this.fichesIa.filter((f) => {
                if (this.aiOnlyCurrentEntity && this.activeEntityId && Number(f.gapp_entity_id) !== this.activeEntityId) return false;
                if (this.aiFilterStatus !== 'all' && f.statut !== this.aiFilterStatus) return false;
                return true;
            });
        },
        get aiWaitingCount() {
            return this.fichesIa.filter((f) => f.statut === 'en_attente_ia').length;
        },
        get aiAnsweredCount() {
            return this.fichesIa.filter((f) => f.statut === 'repondue').length;
        },
        get problemsList() {
            const list = [];
            const snap = this.currentSnapshot;
            if (snap) {
                (snap.directives || []).forEach((d) => {
                    if (!d.is_implemented) {
                        const def = this.catalogue.find((c) => Number(c.id) === Number(d.catalogue_directive_id));
                        list.push({
                            severity: 'amber',
                            label: `${snap.entity.name} · ${def?.slug || d.reference} utilisée mais non encore implémentée dans gapp3`,
                            action: () => { this.activeSubtab = 'directives'; this.focusedDirectiveSlug = def?.slug || ''; },
                        });
                    }
                });
                (snap.audit?.files || []).forEach((f) => {
                    if (f.category === 'unlocked' || f.replaces_parent) {
                        list.push({
                            severity: f.category === 'unlocked' ? 'danger' : 'warning',
                            label: `${snap.entity.name} · ${f.path} (${f.badge_label})`,
                            action: () => { this.activeSubtab = 'audit'; this.loadAuditFile(f.path); },
                        });
                    }
                });
            }
            return list;
        },
        get consolidatedPreview() {
            const snap = this.currentSnapshot;
            if (!snap) return '# Sélectionnez une entité pour afficher son aperçu consolidé.';
            const lines = [
                `# Aperçu consolidé (via Couche Services CRUD Native)`,
                `entity: ${snap.entity.name} (${snap.entity.package_name})`,
                `storage_driver: ${snap.entity.storage_driver}`,
                `generation: ${snap.entity.generation}`,
                `directives:`,
            ];
            (snap.directives || []).forEach((d) => {
                const def = this.catalogue.find((c) => Number(c.id) === Number(d.catalogue_directive_id));
                const key = d.target_key ? `${d.scope}.${d.target_key}.${def?.slug || d.reference}` : `${d.scope}.${def?.slug || d.reference}`;
                lines.push(`  - ${key}: ${typeof d.value === 'object' ? JSON.stringify(d.value) : String(d.value ?? '')}`);
            });
            return lines.join('\n');
        },
        get quickOpenItems() {
            const q = this.quickOpenQuery.trim().toLowerCase();
            const items = [];
            this.entities.forEach((e) => {
                if (!q || String(e.name).toLowerCase().includes(q) || String(e.package_name).toLowerCase().includes(q)) {
                    items.push({ kind: 'Entité', label: e.name, sub: e.package_name, run: () => this.openEntity(e.id, e.name) });
                }
            });
            this.catalogue.forEach((d) => {
                if (!q || String(d.slug).toLowerCase().includes(q) || String(d.title_fr).toLowerCase().includes(q)) {
                    items.push({ kind: 'Directive', label: d.slug, sub: d.title_fr, run: () => { this.inspectGuide(d.slug); } });
                }
            });
            return items.slice(0, 14);
        },

        // --- Navigation & Onglets ---
        async openEntity(id, label = '') {
            const key = `entity:${id}`;
            if (!this.openTabs.some((t) => t.key === key)) {
                const ent = this.entities.find((e) => Number(e.id) === Number(id));
                this.openTabs.push({ key, kind: 'entity', id: Number(id), label: label || ent?.name || `#${id}` });
            }
            this.addingDirective = null;
            this.activeTabKey = key;
            this.dirTargetFilter = '';
            this.selectedAuditPath = '';
            this.auditFileData = null;
            if (this.paletteScope === 'project') {
                this.paletteScope = this.dirScopeFilter || 'all';
            }
            await this.refreshEntitySnapshot(id);
        },
        openSpecialTab(kind, id = null, label = 'Projet Global') {
            const key = kind === 'project' ? 'project' : `mixin:${id}`;
            if (!this.openTabs.some((t) => t.key === key)) {
                this.openTabs.push({ key, kind, id, label });
            }
            this.addingDirective = null;
            this.activeTabKey = key;
            if (kind === 'project') {
                this.paletteScope = 'project';
            }
        },
        closeTab(key) {
            this.addingDirective = null;
            this.openTabs = this.openTabs.filter((t) => t.key !== key);
            if (!this.openTabs.length) {
                this.openTabs.push({ key: 'project', kind: 'project', id: null, label: 'Projet Global' });
            }
            if (this.activeTabKey === key) {
                this.activeTabKey = this.openTabs[0].key;
            }
        },
        async refreshEntitySnapshot(id) {
            this.loadingSnapshot = true;
            try {
                const url = this.urls.snapshot.replace(':id', String(id));
                const data = await this.apiJson(url);
                if (data.snapshot) {
                    this.snapshots[id] = data.snapshot;
                    this.syncDraftsFromSnapshot(data.snapshot);
                }
                if (data.catalogue) this.catalogue = data.catalogue;
                if (data.pending_changes) this.pendingChanges = data.pending_changes;
            } finally {
                this.loadingSnapshot = false;
            }
        },

        // --- Directives Settings UI & Palette Drag & Drop ---
        resolveTargetForDef(def) {
            if (def.scope === 'project' || def.scope === 'entity') return '';
            if (def.scope === 'attribute') {
                return this.dirTargetFilter || this.currentSnapshot?.attributes?.[0]?.name || '';
            }
            if (def.scope === 'relation') {
                return this.dirTargetFilter || this.currentSnapshot?.relations?.[0]?.key || '';
            }
            return '';
        },
        draftKey(def, forcedTarget = null) {
            const target = forcedTarget !== null ? forcedTarget : this.resolveTargetForDef(def);
            return `${this.activeEntityId || 0}:${def.scope}:${target}:${def.id}`;
        },
        findAppliedDirective(def, forcedTarget = null) {
            const target = forcedTarget !== null ? forcedTarget : this.resolveTargetForDef(def);
            const list = def.scope === 'project' ? this.projectDirectives : (this.currentSnapshot?.directives || []);
            return list.find((d) => Number(d.catalogue_directive_id) === Number(def.id) && String(d.target_key || '') === String(target || '')) || null;
        },
        syncDraftsFromSnapshot(snap) {
            const entId = Number(snap?.entity?.id || 0);
            (snap?.directives || []).forEach((d) => {
                const key = `${entId}:${d.scope}:${d.target_key || ''}:${d.catalogue_directive_id}`;
                this.draftValues[key] = typeof d.value === 'object' && d.value !== null ? JSON.stringify(d.value) : String(d.value ?? '');
            });
        },
        getDraftValue(def, forcedTarget = null) {
            const k = this.draftKey(def, forcedTarget);
            if (Object.prototype.hasOwnProperty.call(this.draftValues, k)) return this.draftValues[k];
            const applied = this.findAppliedDirective(def, forcedTarget);
            return applied ? (typeof applied.value === 'object' ? JSON.stringify(applied.value) : String(applied.value ?? '')) : '';
        },
        setDraftValue(def, val, forcedTarget = null) {
            this.draftValues[this.draftKey(def, forcedTarget)] = val;
        },
        isMultiChipSelected(def, opt, forcedTarget = null) {
            try {
                const arr = JSON.parse(this.getDraftValue(def, forcedTarget) || '[]');
                return Array.isArray(arr) && arr.map(String).includes(String(opt));
            } catch {
                return false;
            }
        },
        async toggleMultiChip(def, opt, forcedTarget = null) {
            let arr = [];
            try {
                const parsed = JSON.parse(this.getDraftValue(def, forcedTarget) || '[]');
                if (Array.isArray(parsed)) arr = parsed.map(String);
            } catch { arr = []; }
            const sOpt = String(opt);
            arr = arr.includes(sOpt) ? arr.filter((x) => x !== sOpt) : [...arr, sOpt];
            const val = JSON.stringify(arr);
            this.setDraftValue(def, val, forcedTarget);
            await this.saveDirective(def, val, forcedTarget);
        },
        async saveDirective(def, explicitVal = undefined, forcedTarget = null) {
            const target = forcedTarget !== null ? forcedTarget : this.resolveTargetForDef(def);
            const value = explicitVal !== undefined ? explicitVal : this.getDraftValue(def, target);
            const key = this.draftKey(def, target);
            this.savingKey = key;
            try {
                const res = await this.apiJson(this.urls.saveDirective, 'POST', {
                    scope: def.scope,
                    gapp_entity_id: def.scope === 'project' ? null : this.activeEntityId,
                    target_key: target,
                    catalogue_directive_id: def.id,
                    value,
                });
                if (res.pending_changes) this.pendingChanges = res.pending_changes;
                this.draftValues[key] = typeof value === 'boolean' ? String(value) : String(value ?? '');
                if (def.scope === 'project' && res.directive) {
                    const idx = this.projectDirectives.findIndex((d) => Number(d.id) === Number(res.directive.id));
                    if (idx >= 0) this.projectDirectives.splice(idx, 1, res.directive);
                    else this.projectDirectives.push(res.directive);
                } else if (this.activeEntityId) {
                    await this.refreshEntitySnapshot(this.activeEntityId);
                }
                this.appendLog(`GappAppliedDirectiveService::save(${def.scope}${target ? '.' + target : ''}.${def.slug})`);
                this.toast('success', `Directive ${def.slug} enregistrée`);
            } finally {
                this.savingKey = null;
            }
        },
        async deleteDirective(def, forcedTarget = null) {
            const applied = this.findAppliedDirective(def, forcedTarget);
            if (!applied) return;
            const url = this.urls.deleteDirective.replace(':id', String(applied.id));
            const res = await this.apiJson(url, 'DELETE');
            if (res.pending_changes) this.pendingChanges = res.pending_changes;
            delete this.draftValues[this.draftKey(def, forcedTarget)];
            if (def.scope === 'project') {
                this.projectDirectives = this.projectDirectives.filter((d) => Number(d.id) !== Number(applied.id));
            } else if (this.activeEntityId) {
                await this.refreshEntitySnapshot(this.activeEntityId);
            }
            this.appendLog(`GappAppliedDirectiveService::destroy(${def.slug})`);
            this.toast('info', `Directive ${def.slug} retirée`);
        },

        // --- Formulaire d'ajout depuis la Palette (remplace Drag & Drop) ---
        openAddDirectiveForm(def, explicitValue = null) {
            if (!def) return;
            if (def.scope !== 'project' && !this.activeEntityId) {
                this.toast('warning', 'Ouvrez d\'abord une entité au centre.');
                return;
            }
            if (def.scope === 'project') {
                this.openSpecialTab('project', null, 'Projet Global');
            }
            const defaultTarget = this.resolveTargetForDef(def);
            if (this.findAppliedDirective(def, defaultTarget)) {
                this.focusAppliedDirective(def);
                this.toast('info', `Directive ${def.slug} déjà ajoutée sur cette cible.`);
                return;
            }
            let initialVal = '';
            if (explicitValue !== null && explicitValue !== undefined) {
                initialVal = String(explicitValue);
            } else if (def.value_ui === 'boolean') {
                initialVal = String(def.default_value) === 'false' ? 'false' : 'true';
            } else if (def.value_ui === 'chips_multi') {
                initialVal = def.example_value || def.default_value || '[]';
            } else {
                initialVal = String(def.example_value || def.default_value || '');
            }
            this.activeSubtab = 'directives';
            this.focusedDirectiveSlug = def.slug;
            this.addingDirective = {
                mode: 'create',
                def,
                target: defaultTarget,
                value: initialVal,
            };
        },
        openEditDirectiveForm(entry) {
            if (!entry || !entry.def) return;
            const currentVal = this.getDraftValue(entry.def, entry.target);
            this.activeSubtab = 'directives';
            this.focusedDirectiveSlug = entry.def.slug;
            this.addingDirective = {
                mode: 'edit',
                def: entry.def,
                target: entry.target || '',
                value: currentVal,
            };
        },
        cancelAddDirective() {
            this.addingDirective = null;
        },
        isAddingDirectiveDuplicate() {
            if (!this.addingDirective || this.addingDirective.mode === 'edit') return false;
            return Boolean(this.findAppliedDirective(this.addingDirective.def, this.addingDirective.target));
        },
        isAddingMultiChipSelected(opt) {
            if (!this.addingDirective) return false;
            try {
                const arr = JSON.parse(this.addingDirective.value || '[]');
                return Array.isArray(arr) && arr.map(String).includes(String(opt));
            } catch {
                return false;
            }
        },
        toggleAddingMultiChip(opt) {
            if (!this.addingDirective) return;
            let arr = [];
            try {
                const parsed = JSON.parse(this.addingDirective.value || '[]');
                if (Array.isArray(parsed)) arr = parsed.map(String);
            } catch { arr = []; }
            const sOpt = String(opt);
            arr = arr.includes(sOpt) ? arr.filter((x) => x !== sOpt) : [...arr, sOpt];
            this.addingDirective.value = JSON.stringify(arr);
        },
        async submitAddDirective() {
            if (!this.addingDirective) return;
            const { mode, def, target, value } = this.addingDirective;
            if ((def.scope === 'attribute' || def.scope === 'relation') && !target) {
                this.toast('warning', 'Sélectionnez une cible avant d\'enregistrer.');
                return;
            }
            if (mode !== 'edit' && this.findAppliedDirective(def, target)) {
                this.toast('info', `Directive ${def.slug} déjà ajoutée sur cette cible.`);
                return;
            }
            const payloadVal = def.value_ui === 'boolean'
                ? (value === true || value === 'true' || value === '1')
                : value;
            await this.saveDirective(def, payloadVal, target);
            this.addingDirective = null;
            this.activeSubtab = 'directives';
            this.focusedDirectiveSlug = def.slug;
        },
        async onAttributeRowDrop(ev, attrIdForReorder) {
            ev.preventDefault();
            if (attrIdForReorder !== null && this.dragAttrId && this.dragAttrId !== attrIdForReorder) {
                await this.reorderAttribute(this.dragAttrId, attrIdForReorder);
            }
            this.dragAttrId = null;
        },

        // --- Attributs & Relations ---
        async toggleAttributeFlag(attr, flag) {
            const url = this.urls.toggleAttribute.replace(':id', String(attr.id));
            const nextVal = !Boolean(attr[flag]);
            await this.apiJson(url, 'POST', { flag, value: nextVal });
            attr[flag] = nextVal;
            if (this.activeEntityId) await this.refreshEntitySnapshot(this.activeEntityId);
            this.appendLog(`GappAttributeService::update(${attr.name}.${flag} = ${nextVal})`);
        },
        async reorderAttribute(fromId, toId) {
            const attrs = [...(this.currentSnapshot?.attributes || [])];
            const fromIdx = attrs.findIndex((a) => Number(a.id) === Number(fromId));
            const toIdx = attrs.findIndex((a) => Number(a.id) === Number(toId));
            if (fromIdx < 0 || toIdx < 0) return;
            const [moved] = attrs.splice(fromIdx, 1);
            attrs.splice(toIdx, 0, moved);
            this.currentSnapshot.attributes = attrs;
            await this.apiJson(this.urls.reorderAttributes, 'POST', { ordered_ids: attrs.map((a) => a.id) });
            this.appendLog(`GappAttributeService::reorder(${moved.name} ➔ #${toIdx + 1})`);
            this.toast('success', `Ordre mis à jour : ${moved.name}`);
        },
        async submitNewAttribute() {
            if (!this.activeEntityId || !this.newAttrForm.name.trim()) return;
            await this.apiJson(this.urls.createAttribute, 'POST', {
                gapp_entity_id: this.activeEntityId,
                ...this.newAttrForm,
            });
            this.newAttrForm = { name: '', data_type: 'String', calculable: true, calculable_sql: '' };
            this.newAttrOpen = false;
            await this.refreshEntitySnapshot(this.activeEntityId);
            this.toast('success', 'Attribut créé via GappAttributeService');
        },
        async updateRelationDisplay(rel, display) {
            const url = this.urls.updateRelationDisplay.replace(':id', String(rel.id));
            await this.apiJson(url, 'PATCH', { display });
            rel.display = display;
            this.appendLog(`GappRelationService::update(${rel.key}.display = ${display || 'défaut'})`);
            this.toast('success', `Relation ${rel.key} mise à jour`);
        },

        // --- Audit Custom ---
        async loadAuditFile(path) {
            if (!this.activeEntityId) return;
            this.selectedAuditPath = path;
            this.auditFileLoading = true;
            try {
                const url = this.urls.auditFile.replace(':id', String(this.activeEntityId)) + '?path=' + encodeURIComponent(path);
                const res = await this.apiJson(url);
                this.auditFileData = res.file || null;
            } finally {
                this.auditFileLoading = false;
            }
        },

        // --- Fiches IA Directives (8e CRUD Asynchrone) ---
        async refreshFichesIa() {
            const res = await this.apiJson(this.urls.fichesIndex);
            if (res.fiches) this.fichesIa = res.fiches;
        },
        async sendFicheIa() {
            const msg = this.aiComposerMsg.trim();
            if (!msg) return;
            this.aiSubmitting = true;
            try {
                const scope = this.activeTab?.kind === 'project' ? 'project' : (this.dirTargetFilter ? 'attribute' : 'entity');
                const res = await this.apiJson(this.urls.fichesStore, 'POST', {
                    gapp_entity_id: this.activeEntityId,
                    scope,
                    target_key: this.dirTargetFilter || '',
                    type_demande: this.aiComposerType,
                    demande_concepteur: msg,
                });
                if (res.fiches) this.fichesIa = res.fiches;
                this.aiComposerMsg = '';
                this.appendLog(`FicheIaDirectiveService::create(${res.fiche?.reference || 'Fiche'}) — envoyée (supprimable à tout moment)`);
                this.toast('success', `Fiche ${res.fiche?.reference || ''} envoyée`);
            } finally {
                this.aiSubmitting = false;
            }
        },
        async deleteFicheIa(fiche) {
            this.aiBusyId = fiche.id;
            try {
                const url = this.urls.fichesDestroy.replace(':id', String(fiche.id));
                const res = await this.apiJson(url, 'DELETE');
                if (res.fiches) this.fichesIa = res.fiches;
                this.appendLog(`FicheIaDirectiveService::destroy(${fiche.reference})`);
                this.toast('info', `Fiche ${fiche.reference} supprimée`);
            } finally {
                this.aiBusyId = null;
            }
        },
        async applyFicheIa(fiche) {
            this.aiBusyId = fiche.id;
            try {
                const url = this.urls.fichesApply.replace(':id', String(fiche.id));
                const res = await this.apiJson(url, 'POST');
                if (res.fiches) this.fichesIa = res.fiches;
                if (res.pending_changes) this.pendingChanges = res.pending_changes;
                if (this.activeEntityId) await this.refreshEntitySnapshot(this.activeEntityId);
                this.appendLog(`IaDirectiveProcessorService::apply(${fiche.reference}) : ${res.applied_count || 0} posée(s), ${res.removed_count || 0} retirée(s).`);
                this.toast('success', `Directives de ${fiche.reference} appliquées`);
            } finally {
                this.aiBusyId = null;
            }
        },
        async toggleCustomWorkApproval(fiche, cwKey) {
            const map = { ...(fiche.approvals_map || {}) };
            map[cwKey] = map[cwKey] === false ? true : false;
            fiche.approvals_map = map;
            const url = this.urls.fichesUpdate.replace(':id', String(fiche.id));
            await this.apiJson(url, 'PATCH', { approvals_map: map });
        },
        copyAgentInstruction(fiche) {
            const cmd = `Traite la fiche IA Gapp gapp/fiches-ia/${fiche.reference}.yaml (${fiche.entity_name}) et complète le champ reponse_ia (format 6 sections).`;
            navigator.clipboard?.writeText(cmd).catch(() => {});
            this.toast('info', `Instruction copiée pour Antigravity (${fiche.reference})`);
        },

        // --- Pending Revert & CLI Console ---
        async revertPending(changeKey) {
            const res = await this.apiJson(this.urls.revertPending, 'POST', { change_key: changeKey });
            if (res.pending_changes) this.pendingChanges = res.pending_changes;
            if (this.activeEntityId) await this.refreshEntitySnapshot(this.activeEntityId);
            this.appendLog(`PendingGenerationService::revert(${changeKey})`);
            this.toast('info', 'Modification annulée');
        },
        async runCli(action, extra = {}) {
            this.bottomVisible = true;
            this.bottomTab = 'console';
            this.cliRunning = true;
            this.appendLog(`$ gapp ${action}...`);
            try {
                const payload = { action, entity_id: extra.entity_id ?? this.activeEntityId, ...extra };
                const res = await this.apiJson(this.urls.runCli, 'POST', payload);
                if (res.command) this.appendLog(`> ${res.command}`);
                if (res.output) this.appendLog(res.output);
                if (res.error_output) this.appendLog(res.error_output);
                if (res.pending_changes) this.pendingChanges = res.pending_changes;
                if (this.activeEntityId) await this.refreshEntitySnapshot(this.activeEntityId);
                this.toast(res.success ? 'success' : 'danger', res.success ? `Commande ${action} terminée` : `Erreur CLI ${action}`);
            } finally {
                this.cliRunning = false;
            }
        },
        async runBatchDirty() {
            if (!this.dirtyEntityIds.length) return;
            await this.runCli('batch', { entity_ids: this.dirtyEntityIds });
        },

        // --- Utilitaires IDE ---
        inspectGuide(slug) {
            this.focusedDirectiveSlug = slug;
            this.rightVisible = true;
            this.rightTab = 'guide';
        },
        startResize(which, ev) {
            ev.preventDefault();
            const startX = ev.clientX;
            const startY = ev.clientY;
            const startVal = which === 'left' ? this.leftWidth : (which === 'right' ? this.rightWidth : this.bottomHeight);
            const onMove = (m) => {
                if (which === 'left') {
                    this.leftWidth = Math.max(210, Math.min(480, startVal + (m.clientX - startX)));
                    localStorage.setItem('vsd-left-w', String(this.leftWidth));
                } else if (which === 'right') {
                    this.rightWidth = Math.max(280, Math.min(540, startVal - (m.clientX - startX)));
                    localStorage.setItem('vsd-right-w', String(this.rightWidth));
                } else {
                    this.bottomHeight = Math.max(110, Math.min(460, startVal - (m.clientY - startY)));
                    localStorage.setItem('vsd-bottom-h', String(this.bottomHeight));
                }
            };
            const onUp = () => {
                window.removeEventListener('mousemove', onMove);
                window.removeEventListener('mouseup', onUp);
                this.persistWorkspaceState(true);
            };
            window.addEventListener('mousemove', onMove);
            window.addEventListener('mouseup', onUp);
        },
        handleKeydown(ev) {
            if ((ev.ctrlKey || ev.metaKey) && ev.key.toLowerCase() === 'p') { ev.preventDefault(); this.quickOpenVisible = true; this.quickOpenQuery = ''; }
            else if ((ev.ctrlKey || ev.metaKey) && !ev.altKey && ev.key.toLowerCase() === 'b') { ev.preventDefault(); this.leftVisible = !this.leftVisible; }
            else if ((ev.ctrlKey || ev.metaKey) && ev.altKey && ev.key.toLowerCase() === 'b') { ev.preventDefault(); this.rightVisible = !this.rightVisible; }
            else if ((ev.ctrlKey || ev.metaKey) && ev.key.toLowerCase() === 'j') { ev.preventDefault(); this.bottomVisible = !this.bottomVisible; }
            else if (ev.key === 'Escape') { this.quickOpenVisible = false; this.addingDirective = null; }
        },
        appendLog(line) {
            const ts = new Date().toTimeString().slice(0, 8);
            this.cliLogs.push(`[${ts}] ${line}`);
        },
        toast(type, message) {
            window.Alpine?.store('activeUi')?.notify({ type, message });
        },
        async apiJson(url, method = 'GET', body = null) {
            const opts = {
                method,
                headers: {
                    Accept: 'application/json',
                    'X-Requested-With': 'XMLHttpRequest',
                    'X-CSRF-TOKEN': this.csrf,
                },
            };
            if (body !== null) {
                opts.headers['Content-Type'] = 'application/json';
                opts.body = JSON.stringify(body);
            }
            const res = await fetch(url, opts);
            const data = await res.json().catch(() => ({}));
            if (!res.ok || data.success === false) {
                const msg = data.message || `Erreur HTTP ${res.status}`;
                this.toast('danger', msg);
                this.appendLog(`ERREUR : ${msg}`);
                throw new Error(msg);
            }
            return data;
        },
    }));
}
