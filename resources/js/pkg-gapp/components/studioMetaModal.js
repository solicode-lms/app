import { Notifier } from '../../gapp-ui/core/Notifier';

/**
 * Composant Alpine Modale Plein Écran d'édition du Catalogue de Directives Gapp (4 portées : project, entity, attribute, relation).
 * Filtres d'état binaires : Toutes / Implémentées / Non implémentées.
 */
export function studioMetaModal() {
    return {
        isOpen: false,
        metaModalScope: 'attribute',
        metaModalTab: 'form',
        metaModalSubgroup: 'active',
        metaModalFilterMode: 'all', // 'all' | 'implemented' | 'unimplemented'
        metaModalSearch: '',
        focusedMetaRef: 'table_visible',
        isFullscreen: true,

        init() {
            try {
                const fs = localStorage.getItem('gapp_studio_meta_fullscreen');
                if (fs === '0' || fs === 'false') this.isFullscreen = false;
            } catch (e) {}

            window.addEventListener('gapp-open-meta-modal', (ev) => {
                const detail = ev?.detail || {};
                this.open(detail.scope || 'attribute', detail.tab || null, detail.focusRef || null);
            });

            this.$watch('$store.gappStudio.selectedFieldId', () => {
                this.$nextTick(() => this.syncFieldSelect());
            });
        },

        defaultTabForScope(scope) {
            if (scope === 'project' || scope === 'entity') return 'identity';
            if (scope === 'relation') return 'relations';
            return 'form';
        },

        open(scope = 'attribute', initialTab = null, focusRef = null) {
            this.metaModalScope = scope;
            this.metaModalSearch = '';
            this.metaModalTab = initialTab || (focusRef ? this.findTabForRef(scope, focusRef) : this.defaultTabForScope(scope));
            this.metaModalSubgroup = scope === 'project' ? 'all' : 'active';
            this.focusedMetaRef = focusRef || (this.visibleMetaModalDefinitions[0]?.reference || (scope === 'entity' ? 'generation' : (scope === 'project' ? 'locale' : 'table_visible')));
            this.isOpen = true;

            if (window.Alpine?.store('activeUi')) {
                window.Alpine.store('activeUi').openModal('gapp-studio-meta-modal');
            }

            this.$nextTick(() => {
                this.initFieldSelect();
            });
        },

        close() {
            this.isOpen = false;
            window.GappUI?.Select2Adapter?.closeAll?.();
            if (window.Alpine?.store('activeUi')) {
                window.Alpine.store('activeUi').closeModal('gapp-studio-meta-modal');
            }
        },

        selectTab(tabKey) {
            this.metaModalSearch = '';
            this.metaModalTab = tabKey;
            this.metaModalSubgroup = 'active';
        },

        selectSubgroup(sgKey) {
            this.metaModalSearch = '';
            this.metaModalSubgroup = sgKey;
        },

        toggleFullscreen() {
            this.isFullscreen = !this.isFullscreen;
            try { localStorage.setItem('gapp_studio_meta_fullscreen', this.isFullscreen ? '1' : '0'); } catch (e) {}
        },

        initFieldSelect() {
            if (this.metaModalScope !== 'attribute' && this.metaModalScope !== 'relation') return;
            const el = this.$refs?.modalFieldSelect2;
            if (!el) return;

            el.value = String(this.$store.gappStudio.selectedFieldId || '');
            if (window.GappUI?.Select2Adapter?.init) {
                window.GappUI.Select2Adapter.init(el, {
                    placeholder: 'Choisir un attribut ou une relation...',
                    allowClear: false,
                });
            }
            if (el._auiBridge && typeof el._auiBridge.refresh === 'function') {
                el._auiBridge.refresh();
            }

            if (el.dataset.gappFieldBound !== '1') {
                el.dataset.gappFieldBound = '1';
                el.addEventListener('change', () => {
                    const fieldId = Number(el.value || 0);
                    const field = (this.$store.gappStudio.workspace?.fields || []).find((f) => Number(f.id) === fieldId);
                    if (field) {
                        this.$store.gappStudio.selectField(field);
                        const nextScope = field.is_relation ? 'relation' : 'attribute';
                        if (nextScope !== this.metaModalScope) {
                            this.metaModalScope = nextScope;
                            this.metaModalTab = this.defaultTabForScope(nextScope);
                        }
                    }
                });
            }
        },

        syncFieldSelect() {
            const el = this.$refs?.modalFieldSelect2;
            if (!el) return;
            el.value = String(this.$store.gappStudio.selectedFieldId || '');
            if (el._auiBridge && typeof el._auiBridge.refresh === 'function') {
                el._auiBridge.refresh();
            }
        },

        findTabForRef(scope, ref) {
            const match = (this.$store.gappStudio.definitionsCatalog || []).find((d) => d.scope === scope && d.reference === ref);
            return match?.ui_tab || this.defaultTabForScope(scope);
        },

        get scopeBadgeLabel() {
            return {
                project: 'Projet (project.yaml)',
                entity: 'Entité',
                attribute: 'Attribut',
                relation: 'Relation',
            }[this.metaModalScope] || this.metaModalScope;
        },

        get metaModalTabs() {
            const store = this.$store.gappStudio;
            const cfg = store.uiTabsConfig || {};
            const tabDefs = this.metaModalScope === 'project'
                ? (cfg.project_tabs || {})
                : (this.metaModalScope === 'entity'
                    ? (cfg.model_tabs || {})
                    : (this.metaModalScope === 'relation' ? (cfg.relation_tabs || {}) : (cfg.field_tabs || {})));
            const defs = (store.definitionsCatalog || []).filter((d) => d.scope === this.metaModalScope);

            return Object.entries(tabDefs)
                .sort((a, b) => (a[1].order || 0) - (b[1].order || 0))
                .map(([key, info]) => {
                    const tabItems = defs.filter((d) => d.ui_tab === key);
                    const activeCount = tabItems.filter((d) => Boolean(store.findActiveMetadatum(d.scope, d.reference))).length;
                    return {
                        key,
                        label: info.label || key,
                        short: info.short || info.label || key,
                        accent: info.accent || 'var(--aui-brand)',
                        description: info.description || '',
                        totalCount: tabItems.length,
                        activeCount,
                    };
                });
        },

        get activeMetaTabInfo() {
            return this.metaModalTabs.find((t) => t.key === this.metaModalTab) || this.metaModalTabs[0] || null;
        },

        get availableSubgroups() {
            const store = this.$store.gappStudio;
            const cfg = store.uiTabsConfig || {};
            const mapRoot = this.metaModalScope === 'project'
                ? (cfg.project_subgroups || {})
                : (this.metaModalScope === 'entity'
                    ? (cfg.model_subgroups || {})
                    : (this.metaModalScope === 'relation' ? (cfg.relation_subgroups || {}) : (cfg.field_subgroups || {})));
            const map = mapRoot[this.metaModalTab] || {};
            const tabDefs = (store.definitionsCatalog || []).filter(
                (d) => d.scope === this.metaModalScope && d.ui_tab === this.metaModalTab
            );

            return Object.entries(map)
                .sort((a, b) => (a[1].order || 0) - (b[1].order || 0))
                .map(([key, info]) => {
                    const items = tabDefs.filter((d) => d.ui_subgroup === key);
                    const activeCount = items.filter((d) => Boolean(store.findActiveMetadatum(d.scope, d.reference))).length;
                    return {
                        key,
                        label: info.label || key,
                        svg: info.svg || 'sub-identite',
                        totalCount: items.length,
                        activeCount,
                    };
                });
        },

        get activeTabActiveCount() {
            return this.activeMetaTabInfo?.activeCount || 0;
        },

        get activeTabTotalCount() {
            return this.activeMetaTabInfo?.totalCount || 0;
        },

        matchesImplementationFilter(def, isActive) {
            if (this.metaModalFilterMode === 'implemented') return Boolean(def.is_implemented);
            if (this.metaModalFilterMode === 'unimplemented') return !Boolean(def.is_implemented);
            return true;
        },

        get visibleMetaModalDefinitions() {
            const store = this.$store.gappStudio;
            const q = (this.metaModalSearch || '').trim().toLowerCase();

            return (store.definitionsCatalog || []).filter((d) => {
                if (d.scope !== this.metaModalScope) return false;
                const isActive = Boolean(store.findActiveMetadatum(d.scope, d.reference));

                if (!this.matchesImplementationFilter(d, isActive)) return false;

                if (q) {
                    const hay = `${d.title_fr || ''} ${d.reference} ${d.description} ${d.category || ''} ${d.ui_tab_label || ''} ${d.ui_subgroup_label || ''}`.toLowerCase();
                    return hay.includes(q);
                }

                if (d.ui_tab !== this.metaModalTab) return false;
                if (this.metaModalSubgroup === 'active') return isActive;
                if (this.metaModalSubgroup !== 'all' && d.ui_subgroup !== this.metaModalSubgroup) return false;

                return true;
            });
        },

        get focusedMetaDef() {
            const defs = this.$store.gappStudio.definitionsCatalog || [];
            return (
                defs.find((d) => d.scope === this.metaModalScope && d.reference === this.focusedMetaRef) ||
                this.visibleMetaModalDefinitions[0] ||
                null
            );
        },

        get dirtyModalDraftCount() {
            const store = this.$store.gappStudio;
            const prefix = this.metaModalScope === 'project'
                ? 'project:'
                : (this.metaModalScope === 'entity' ? 'entity:' : `${this.metaModalScope}:${store.selectedFieldId}:`);
            return (store.dirtyDraftKeys || []).filter((k) => k.startsWith(prefix)).length;
        },

        canNavigateField(delta) {
            const store = this.$store.gappStudio;
            const fields = store.workspace?.fields || [];
            const idx = fields.findIndex((f) => Number(f.id) === Number(store.selectedFieldId));
            return idx !== -1 && idx + delta >= 0 && idx + delta < fields.length;
        },

        navigateFieldModal(delta) {
            const store = this.$store.gappStudio;
            const fields = store.workspace?.fields || [];
            const idx = fields.findIndex((f) => Number(f.id) === Number(store.selectedFieldId));
            if (idx !== -1 && fields[idx + delta]) {
                const target = fields[idx + delta];
                store.selectField(target);
                const nextScope = target.is_relation ? 'relation' : 'attribute';
                if (nextScope !== this.metaModalScope) {
                    this.metaModalScope = nextScope;
                    this.metaModalTab = this.defaultTabForScope(nextScope);
                }
            }
        },

        focusMetaDef(def) {
            if (def) this.focusedMetaRef = def.reference;
        },

        resolveMetaSvgId(def) {
            if (!def) return 'arch-text';
            if (def.svg_key) return `meta-${def.svg_key}`;
            const t = String(def.type || '').toLowerCase();
            if (t === 'boolean') return 'arch-boolean';
            if (t === 'integer' || t === 'float') return 'arch-number';
            if (t === 'json') return 'arch-json';
            return 'arch-text';
        },

        jsonValidation(def) {
            if (!def || String(def.type || '').toLowerCase() !== 'json') {
                return { valid: true, empty: true, message: '' };
            }
            const store = this.$store.gappStudio;
            const key = store.draftKey(def.scope, def.reference);
            const raw = String(store.draftMetaValues[key] ?? '').trim();
            if (!raw) return { valid: true, empty: true, message: '' };
            try {
                JSON.parse(raw);
                return { valid: true, empty: false, message: '' };
            } catch (e) {
                return { valid: false, empty: false, message: e.message || 'JSON invalide' };
            }
        },

        formatJsonDraft(def) {
            const store = this.$store.gappStudio;
            const key = store.draftKey(def.scope, def.reference);
            const raw = String(store.draftMetaValues[key] ?? '').trim();
            if (!raw) return;
            try {
                store.draftMetaValues[key] = JSON.stringify(JSON.parse(raw), null, 2);
                store.markDraftDirty(def.scope, def.reference);
                Notifier.success('JSON formaté.');
            } catch (e) {
                Notifier.error(`JSON invalide : ${e.message}`);
            }
        },

        async saveActiveModalTabBatch() {
            const store = this.$store.gappStudio;
            const dirtyDefs = this.visibleMetaModalDefinitions.filter((d) => store.isDraftDirty(d.scope, d.reference));
            if (dirtyDefs.length === 0) {
                Notifier.info('Aucune modification en attente sur cet onglet.');
                return;
            }
            for (const d of dirtyDefs) {
                if (d.type === 'Json' && !this.jsonValidation(d).valid) {
                    Notifier.error(`JSON invalide sur ${d.reference}.`);
                    return;
                }
            }
            store.savingKey = 'modal-batch';
            try {
                for (const d of dirtyDefs) {
                    await store.saveDefinitionValue(d);
                }
                Notifier.success(`${dirtyDefs.length} directive(s) enregistrée(s) dans YAML.`);
            } finally {
                store.savingKey = '';
            }
        },
    };
}
