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
        openComboboxKey: null,
        rawJsonToggle: {},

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

        directiveValueUi(def) {
            if (!def) return null;
            if (def.type === 'Boolean') return 'boolean';
            return def.value_ui || null;
        },

        resolveDirectiveOptions(def) {
            if (!def) return [];
            const store = this.$store.gappStudio;
            const out = [];
            const seen = new Set();

            const pushOpt = (rawOpt) => {
                if (rawOpt === null || rawOpt === undefined) return;
                const obj = typeof rawOpt === 'object'
                    ? { ...rawOpt, value: String(rawOpt.value ?? ''), label: String(rawOpt.label ?? rawOpt.value ?? '') }
                    : { value: String(rawOpt), label: String(rawOpt), raw: rawOpt };
                if (obj.value === '' || seen.has(obj.value)) return;
                seen.add(obj.value);
                out.push(obj);
            };

            if (Array.isArray(def.value_options)) {
                def.value_options.forEach(pushOpt);
            }

            const src = def.value_source || '';
            const dynRoot = store.workspace?.directive_options || {};
            if (src === 'target_entity_columns') {
                const relKey = store.currentField?.key || store.currentField?.relation || '';
                const cols = dynRoot.relation_target_columns?.[relKey] || [];
                cols.forEach(pushOpt);
            } else if (src && Array.isArray(dynRoot[src])) {
                dynRoot[src].forEach(pushOpt);
            }

            return out;
        },

        filteredDirectiveOptions(def) {
            const opts = this.resolveDirectiveOptions(def);
            const store = this.$store.gappStudio;
            const key = store.draftKey(def.scope, def.reference);
            const q = String(store.draftMetaValues[key] ?? '').trim().toLowerCase();
            if (!q || opts.some((o) => o.value.toLowerCase() === q)) {
                return opts;
            }
            const filtered = opts.filter((o) =>
                o.value.toLowerCase().includes(q) || o.label.toLowerCase().includes(q)
            );
            return filtered.length > 0 ? filtered : opts;
        },

        selectSingleOption(def, val) {
            const store = this.$store.gappStudio;
            const key = store.draftKey(def.scope, def.reference);
            const nextVal = String(def.type || '').toLowerCase() === 'integer' ? Number(val) : String(val);
            store.draftMetaValues[key] = nextVal;
            store.markDraftDirty(def.scope, def.reference);
            this.openComboboxKey = null;
        },

        parseMultiDraft(def) {
            const store = this.$store.gappStudio;
            const key = store.draftKey(def.scope, def.reference);
            const raw = store.draftMetaValues[key];
            if (Array.isArray(raw)) return raw;
            const text = String(raw ?? '').trim();
            if (!text) return [];
            try {
                const parsed = JSON.parse(text);
                return Array.isArray(parsed) ? parsed : [];
            } catch (e) {
                return [];
            }
        },

        isMultiSelected(def, val) {
            return this.parseMultiDraft(def).map(String).includes(String(val));
        },

        toggleMultiOption(def, opt) {
            const store = this.$store.gappStudio;
            const key = store.draftKey(def.scope, def.reference);
            const current = this.parseMultiDraft(def);
            const strVal = String(opt.value);
            const isNumericList = def.reference === 'per_page_options';
            const typedItem = isNumericList && /^\d+$/.test(strVal) ? Number(strVal) : strVal;

            const exists = current.map(String).includes(strVal);
            const next = exists
                ? current.filter((x) => String(x) !== strVal)
                : [...current, typedItem];

            store.draftMetaValues[key] = JSON.stringify(next, null, 2);
            store.markDraftDirty(def.scope, def.reference);
        },

        toggleRawJson(def) {
            const key = this.$store.gappStudio.draftKey(def.scope, def.reference);
            this.rawJsonToggle = { ...this.rawJsonToggle, [key]: !this.rawJsonToggle[key] };
        },

        isRawJsonOpen(def) {
            const key = this.$store.gappStudio.draftKey(def.scope, def.reference);
            return Boolean(this.rawJsonToggle[key]);
        },

        applyJsonQuickSuggestion(def, opt) {
            const store = this.$store.gappStudio;
            const key = store.draftKey(def.scope, def.reference);
            const slug = def.reference;
            const rawText = String(store.draftMetaValues[key] ?? '').trim();
            let parsed = null;
            if (rawText) {
                try { parsed = JSON.parse(rawText); } catch (e) { parsed = null; }
            }

            let nextValue;
            if (slug === 'slots') {
                const obj = (parsed && typeof parsed === 'object' && !Array.isArray(parsed)) ? { ...parsed } : {};
                obj[opt.value] = opt.view || `${store.currentModel?.package_name || 'Pkg'}::${(store.currentModel?.name || 'model').toLowerCase()}.custom.slots.${opt.value}`;
                nextValue = JSON.stringify(obj, null, 2);
            } else if (slug === 'custom_blocks') {
                const arr = Array.isArray(parsed) ? [...parsed] : [];
                if (!arr.some((b) => b?.view === opt.value)) {
                    arr.push({ key: opt.key || 'custom_block', view: opt.value, col_span: 12, order: 99 });
                }
                nextValue = JSON.stringify(arr, null, 2);
            } else if (slug === 'editable_for') {
                const obj = (parsed && typeof parsed === 'object' && !Array.isArray(parsed)) ? { ...parsed } : {};
                const roles = String(obj.roles || '').split(',').map((r) => r.trim()).filter(Boolean);
                const idx = roles.indexOf(opt.value);
                if (idx === -1) roles.push(opt.value); else roles.splice(idx, 1);
                obj.roles = roles.join(',');
                nextValue = JSON.stringify(obj, null, 2);
            } else if (slug === 'default_sort') {
                nextValue = JSON.stringify({ field: opt.value, direction: 'desc' }, null, 2);
            } else if (slug === 'order_by') {
                nextValue = JSON.stringify({ field: opt.value, direction: 'asc' }, null, 2);
            } else if (slug === 'reorderable') {
                nextValue = JSON.stringify({ field: opt.value }, null, 2);
            } else if (slug === 'computed') {
                const obj = (parsed && typeof parsed === 'object' && !Array.isArray(parsed)) ? { ...parsed } : {};
                const targets = Array.isArray(obj.targets) ? [...obj.targets] : [];
                const idx = targets.indexOf(opt.value);
                if (idx === -1) targets.push(opt.value); else targets.splice(idx, 1);
                obj.targets = targets;
                nextValue = JSON.stringify(obj, null, 2);
            } else if (slug === 'views') {
                const arr = Array.isArray(parsed) ? [...parsed] : [];
                if (!arr.some((v) => v?.type === opt.value)) {
                    const icons = { table: 'fas fa-table', widgets: 'fas fa-th-large', cards: 'fas fa-id-card', kanban: 'fas fa-columns', calendar: 'fas fa-calendar-alt' };
                    arr.push({ type: opt.value, label: `Vue ${opt.value}`, icon: icons[opt.value] || 'fas fa-table' });
                }
                nextValue = JSON.stringify(arr, null, 2);
            } else if (slug === 'badge_colors') {
                nextValue = opt.value;
            } else if (slug === 'nature') {
                nextValue = JSON.stringify({ nature: opt.value }, null, 2);
            } else if (slug === 'permissions') {
                const obj = (parsed && typeof parsed === 'object' && !Array.isArray(parsed)) ? { ...parsed } : { prefix: (store.currentModel?.name || 'entity').toLowerCase(), roles: [] };
                const roles = Array.isArray(obj.roles) ? [...obj.roles] : [];
                const idx = roles.indexOf(opt.value);
                if (idx === -1) roles.push(opt.value); else roles.splice(idx, 1);
                obj.roles = roles;
                nextValue = JSON.stringify(obj, null, 2);
            } else {
                nextValue = opt.value;
            }

            store.draftMetaValues[key] = nextValue;
            store.markDraftDirty(def.scope, def.reference);
        },

        validateDirectiveDraft(def) {
            if (!def) return { valid: true, empty: true, message: '' };
            if (def.type === 'Boolean') return { valid: true, empty: false, message: '' };

            const store = this.$store.gappStudio;
            const key = store.draftKey(def.scope, def.reference);
            const rawVal = store.draftMetaValues[key];
            const raw = String(rawVal ?? '').trim();
            const slug = def.reference;
            const ui = this.directiveValueUi(def);
            const strict = Boolean(def.strict_values);
            const pattern = def.value_pattern || '';
            const options = this.resolveDirectiveOptions(def);
            const allowedSet = new Set(options.map((o) => o.value));

            if (!raw) {
                if (strict || pattern || def.type === 'Integer' || def.type === 'Float') {
                    if (strict && options.length === 0 && def.value_source) {
                        return { valid: false, empty: true, message: `Aucune option disponible (${def.value_source}).` };
                    }
                    return { valid: false, empty: true, message: 'Choisissez une valeur valide.' };
                }
                return { valid: true, empty: true, message: '' };
            }

            if (slug === 'col_span' || slug === 'grid_columns') {
                const n = Number(raw);
                if (!Number.isInteger(n) || n < 1 || n > 12) {
                    return { valid: false, empty: false, message: 'Un entier entre 1 et 12 est requis.' };
                }
                return { valid: true, empty: false, message: '' };
            }

            if (slug === 'slots') {
                try {
                    const obj = JSON.parse(raw);
                    if (!obj || typeof obj !== 'object' || Array.isArray(obj)) {
                        return { valid: false, empty: false, message: 'Objet JSON { slot: vue } requis.' };
                    }
                    const official = new Set(['header_actions', 'before_table', 'after_table', 'modals', 'row_actions', 'form_top', 'form_bottom', 'show_bottom']);
                    for (const [k, v] of Object.entries(obj)) {
                        if (!official.has(k)) {
                            return { valid: false, empty: false, message: `Slot inconnu « ${k} ».` };
                        }
                        if (typeof v !== 'string' || !/^[A-Za-z0-9_.:-]+$/.test(v.trim())) {
                            return { valid: false, empty: false, message: `Vue Blade invalide pour « ${k} ».` };
                        }
                    }
                    return { valid: true, empty: false, message: '' };
                } catch (e) {
                    return { valid: false, empty: false, message: e.message || 'JSON invalide' };
                }
            }

            if (slug === 'badge_colors') {
                const colors = new Set(['brand', 'success', 'info', 'warning', 'danger', 'neutral']);
                if (colors.has(raw)) return { valid: true, empty: false, message: '' };
                try {
                    const obj = JSON.parse(raw);
                    if (obj && typeof obj === 'object' && !Array.isArray(obj)) {
                        for (const [k, c] of Object.entries(obj)) {
                            if (!colors.has(String(c))) {
                                return { valid: false, empty: false, message: `Couleur invalide « ${c} » pour « ${k} ».` };
                            }
                        }
                        return { valid: true, empty: false, message: '' };
                    }
                } catch (e) {}
                return { valid: false, empty: false, message: 'Couleur autorisée : brand, success, info, warning, danger, neutral.' };
            }

            if (slug === 'on_change') {
                if (pattern && !(new RegExp(pattern)).test(raw)) {
                    return { valid: false, empty: false, message: 'Format de handler invalide.' };
                }
                if (raw.startsWith('server:') && !allowedSet.has(raw)) {
                    return { valid: false, empty: false, message: `Handler serveur « ${raw} » introuvable dans $namedHandlers.` };
                }
                return { valid: true, empty: false, message: '' };
            }

            if (ui === 'chips_multi' || (strict && String(def.type || '').toLowerCase() === 'json')) {
                try {
                    const arr = JSON.parse(raw);
                    if (!Array.isArray(arr)) {
                        return { valid: false, empty: false, message: 'Tableau JSON attendu.' };
                    }
                    if (strict) {
                        if (options.length === 0) {
                            return { valid: false, empty: false, message: `Aucune option disponible (${def.value_source || 'catalogue'}).` };
                        }
                        for (const item of arr) {
                            if (!allowedSet.has(String(item))) {
                                return { valid: false, empty: false, message: `Valeur non autorisée : « ${item} ».` };
                            }
                        }
                    }
                    return { valid: true, empty: false, message: '' };
                } catch (e) {
                    return { valid: false, empty: false, message: e.message || 'JSON invalide' };
                }
            }

            if (strict) {
                if (options.length === 0) {
                    return { valid: false, empty: false, message: `Aucune option disponible (${def.value_source || 'catalogue'}).` };
                }
                if (!allowedSet.has(raw)) {
                    return { valid: false, empty: false, message: `Valeur « ${raw} » non autorisée.` };
                }
                return { valid: true, empty: false, message: '' };
            }

            if (pattern) {
                if (!(new RegExp(pattern)).test(raw)) {
                    return { valid: false, empty: false, message: 'Format invalide pour cette directive.' };
                }
            }

            if (String(def.type || '').toLowerCase() === 'json') {
                return this.jsonValidation(def);
            }

            return { valid: true, empty: false, message: '' };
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
                const check = this.validateDirectiveDraft(d);
                if (!check.valid) {
                    Notifier.error(`Valeur invalide sur ${d.reference} : ${check.message}`);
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
