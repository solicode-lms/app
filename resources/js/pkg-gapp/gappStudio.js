import { HttpClient } from '../gapp-ui/core/HttpClient';
import { Notifier } from '../gapp-ui/core/Notifier';

/**
 * Orchestrateur Alpine.js de Gapp Studio V2 :
 * Select2 header, Explorer avec états Modifiés, Drag&Drop champs, éditeur 97 métadonnées,
 * modale Batch multi-modèles, création de champs et console CLI redimensionnable ancrée en bas.
 */
export function gappStudio(config = {}) {
    return {
        catalog: Array.isArray(config.catalog) ? config.catalog : [],
        workspace: config.initialWorkspace || null,
        definitionsCatalog: Array.isArray(config.definitionsCatalog) ? config.definitionsCatalog : [],
        uiTabsConfig: config.uiTabsConfig || { field_tabs: {}, model_tabs: {} },
        metadataGuides: config.metadataGuides || {},
        urls: config.urls || {},
        canExecuteCli: Boolean(config.canExecuteCli),
        appEnv: config.appEnv || 'production',
        allowedGenerationModes: Array.isArray(config.allowedGenerationModes)
            ? config.allowedGenerationModes
            : ['business_only', 'full_crud', 'embedded_crud', 'none'],
        fieldTypes: Array.isArray(config.fieldTypes) ? config.fieldTypes : ['String', 'Integer', 'Float', 'Boolean', 'Date', 'Datetime', 'Enum', 'Json', 'Text'],

        selectedModelId: config.initialWorkspace?.model?.id || null,
        selectedFieldId: config.initialWorkspace?.fields?.[0]?.id || null,
        activeTab: 'fields',
        search: '',
        explorerFilter: 'all',
        fieldSearch: '',
        collapsedPackages: {},

        explorerOpen: true,
        drawerOpen: false,
        drawerMode: 'field',
        consoleOpen: false,
        consoleHeight: 240,
        _resizingConsole: false,

        dirtyModelIds: [],
        loadingWorkspace: false,
        savingKey: '',
        cliRunning: false,
        cliLogs: '$ gapp meta:status .\n[OK] Studio V2 prêt — modifications différées jusqu’à génération / export.',

        activeGuideRef: 'displayInTable',
        pendingCliAction: null,

        // Drag & Drop displayOrder
        dragFieldId: null,
        dragOverFieldId: null,

        // Modale grand format à onglets SVG (Champ & Modèle)
        metaModalScope: 'field',
        metaModalTab: 'form',
        metaModalFilterMode: 'v3',
        metaModalSearch: '',
        focusedMetaRef: 'displayInForm',
        dirtyDraftKeys: [],
        draftMetaValues: {},
        entityForm: {
            generation_mode: 'business_only',
            icon_model: '',
            is_pivot_table: false,
            description: '',
        },
        fieldForm: {
            name: '',
            data_type: 'String',
            default_value: '',
            db_nullable: true,
            db_unique: false,
            calculable: false,
            calculable_sql: '',
            description: '',
        },
        newFieldForm: {
            name: '',
            column_name: '',
            data_type: 'String',
            default_value: '',
            db_nullable: true,
            db_unique: false,
            calculable: false,
            calculable_sql: '',
            description: '',
            displayInTable: true,
            displayInForm: true,
            required: false,
        },

        // Batch multi-modèles
        selectedBatchModelIds: [],
        exportAfterGenerate: true,

        init() {
            if (typeof document !== 'undefined' && document.body) {
                document.body.classList.add('sidebar-collapse');
            }
            this.restoreUiPreferences();
            this.syncDraftsFromWorkspace();
            this.$nextTick(() => this.initHeaderSelect2());
        },

        restoreUiPreferences() {
            try {
                const exp = localStorage.getItem('gapp_studio_explorer_open');
                if (exp === '0' || exp === 'false') this.explorerOpen = false;
                const h = Number(localStorage.getItem('gapp_studio_console_height'));
                if (Number.isFinite(h) && h >= 120 && h <= 620) this.consoleHeight = h;
                const dirty = JSON.parse(localStorage.getItem('gapp_studio_dirty_models') || '[]');
                if (Array.isArray(dirty)) {
                    this.dirtyModelIds = dirty.map((x) => Number(x)).filter((x) => x > 0);
                }
            } catch (e) {
                // Ignore localStorage restrictions
            }
        },

        persistDirtyModels() {
            try {
                localStorage.setItem('gapp_studio_dirty_models', JSON.stringify(this.dirtyModelIds));
            } catch (e) {
                // Ignore localStorage restrictions
            }
        },

        initHeaderSelect2() {
            const el = this.$refs?.modelSelect2;
            const $ = typeof window !== 'undefined' ? window.jQuery : null;
            if (!el || !$ || !$.fn?.select2) return;

            const $el = $(el);
            if ($el.hasClass('select2-hidden-accessible')) {
                $el.select2('destroy');
            }
            $el.select2({
                theme: 'bootstrap4',
                width: '260px',
                placeholder: 'Rechercher un modèle...',
            });
            $el.val(String(this.selectedModelId || '')).trigger('change.select2');
            $el.off('select2:select.gappstudio').on('select2:select.gappstudio', (e) => {
                const chosenId = Number(e?.params?.data?.id || 0);
                if (chosenId > 0) this.selectModel(chosenId);
            });
        },

        syncHeaderSelect2() {
            const el = this.$refs?.modelSelect2;
            const $ = typeof window !== 'undefined' ? window.jQuery : null;
            if (!el || !$ || !$elReady($, el)) return;
            $(el).val(String(this.selectedModelId || '')).trigger('change.select2');
        },

        toggleExplorer() {
            this.explorerOpen = !this.explorerOpen;
            try {
                localStorage.setItem('gapp_studio_explorer_open', this.explorerOpen ? '1' : '0');
            } catch (e) {
                // Ignore
            }
        },

        get dirtyCount() {
            return this.dirtyModelIds.length;
        },

        isModelDirty(modelId) {
            return this.dirtyModelIds.includes(Number(modelId));
        },

        markModelDirty(modelId, note) {
            const id = Number(modelId || this.selectedModelId || 0);
            if (id > 0 && !this.dirtyModelIds.includes(id)) {
                this.dirtyModelIds = [...this.dirtyModelIds, id];
                this.persistDirtyModels();
            }
            if (note) {
                this.appendLog(`[DEFER] ${note}`);
            }
        },

        clearDirtyModels(ids = null) {
            if (ids === null) {
                this.dirtyModelIds = [];
            } else {
                const removeSet = new Set(ids.map((x) => Number(x)));
                this.dirtyModelIds = this.dirtyModelIds.filter((x) => !removeSet.has(x));
            }
            this.persistDirtyModels();
        },

        get currentModel() {
            return this.workspace?.model || null;
        },

        get currentField() {
            const fields = this.workspace?.fields || [];
            return fields.find((f) => Number(f.id) === Number(this.selectedFieldId)) || null;
        },

        get currentAudit() {
            return this.workspace?.audit || {
                gapp_mode: 'NONE',
                gapp_version: null,
                affichage_custom: false,
                affichage_count: 0,
                affichage_files: [],
                traitement_custom: false,
                traitement_count: 0,
                traitement_files: [],
                unlocked_base_files: [],
            };
        },

        get currentGuide() {
            const guides = Object.values(this.metadataGuides || {});
            return (
                guides.find((g) => g.reference === this.activeGuideRef || g.name === this.activeGuideRef) ||
                guides[0] ||
                null
            );
        },

        get filteredCatalog() {
            const q = (this.search || '').trim().toLowerCase();
            return (this.catalog || [])
                .map((pkg) => {
                    const pkgMatches = pkg.name.toLowerCase().includes(q);
                    const models = (pkg.models || []).filter((m) => {
                        const isCustom = m.affichage_custom || m.traitement_custom;
                        if (this.explorerFilter === 'V3' && m.gapp_mode !== 'V3') return false;
                        if (this.explorerFilter === 'V1' && m.gapp_mode !== 'V1') return false;
                        if (this.explorerFilter === 'custom' && !isCustom) return false;
                        if (this.explorerFilter === 'dirty' && !this.isModelDirty(m.id)) return false;
                        if (q && !pkgMatches && !m.name.toLowerCase().includes(q)) return false;
                        return true;
                    });
                    return { ...pkg, models };
                })
                .filter((pkg) => pkg.models.length > 0);
        },

        get filteredFields() {
            const fields = this.workspace?.fields || [];
            const q = (this.fieldSearch || '').trim().toLowerCase();
            if (!q) return fields;
            return fields.filter((f) =>
                String(f.name || '').toLowerCase().includes(q) ||
                String(f.translated_label || '').toLowerCase().includes(q) ||
                String(f.data_type || '').toLowerCase().includes(q)
            );
        },

        get metaModalTabs() {
            const tabDefs = this.metaModalScope === 'model'
                ? (this.uiTabsConfig?.model_tabs || {})
                : (this.uiTabsConfig?.field_tabs || {});
            const defs = this.definitionsCatalog.filter((d) => d.scope === this.metaModalScope);

            return Object.entries(tabDefs)
                .sort((a, b) => (a[1].order || 0) - (b[1].order || 0))
                .map(([key, info]) => {
                    const tabItems = defs.filter((d) => d.ui_tab === key);
                    const activeCount = tabItems.filter((d) => Boolean(this.findActiveMetadatum(d.scope, d.reference))).length;
                    return {
                        key,
                        label: info.label || key,
                        short: info.short || info.label || key,
                        accent: info.accent || '#0ea5e9',
                        description: info.description || '',
                        totalCount: tabItems.length,
                        activeCount,
                    };
                });
        },

        get activeMetaTabInfo() {
            return this.metaModalTabs.find((t) => t.key === this.metaModalTab) || this.metaModalTabs[0] || null;
        },

        get visibleMetaModalDefinitions() {
            const q = (this.metaModalSearch || '').trim().toLowerCase();
            return this.definitionsCatalog.filter((d) => {
                if (d.scope !== this.metaModalScope) return false;
                if (!q && d.ui_tab !== this.metaModalTab) return false;
                const isActive = Boolean(this.findActiveMetadatum(d.scope, d.reference));
                if (this.metaModalFilterMode === 'v3' && !d.supported_v3 && !isActive) return false;
                if (this.metaModalFilterMode === 'active' && !isActive) return false;
                if (q) {
                    const hay = `${d.reference} ${d.description} ${d.groupe} ${d.ui_tab_label || ''}`.toLowerCase();
                    if (!hay.includes(q)) return false;
                }
                return true;
            });
        },

        get visibleMetaModalBooleans() {
            return this.visibleMetaModalDefinitions.filter((d) => d.type === 'Boolean');
        },

        get visibleMetaModalInputs() {
            return this.visibleMetaModalDefinitions.filter((d) => d.type !== 'Boolean');
        },

        get focusedMetaDef() {
            return (
                this.definitionsCatalog.find((d) => d.scope === this.metaModalScope && d.reference === this.focusedMetaRef) ||
                this.visibleMetaModalDefinitions[0] ||
                null
            );
        },

        get dirtyModalDraftCount() {
            const prefix = this.metaModalScope === 'field' ? `field:${this.selectedFieldId}:` : 'model:';
            return this.dirtyDraftKeys.filter((k) => k.startsWith(prefix)).length;
        },

        togglePackageCollapse(pkgId) {
            this.collapsedPackages[pkgId] = !this.collapsedPackages[pkgId];
        },

        async selectModel(modelId) {
            const numericId = Number(modelId || 0);
            if (!numericId || numericId === Number(this.selectedModelId)) return;
            this.loadingWorkspace = true;
            try {
                const url = String(this.urls.workspace || '').replace(':id', String(numericId));
                const res = await HttpClient.request(url, { method: 'GET' });
                if (res?.workspace) {
                    this.workspace = res.workspace;
                    this.selectedModelId = numericId;
                    this.selectedFieldId = res.workspace.fields?.[0]?.id || null;
                    this.syncDraftsFromWorkspace();
                    this.syncHeaderSelect2();
                    if (typeof window !== 'undefined' && window.history?.replaceState) {
                        const nextUrl = new URL(window.location.href);
                        nextUrl.searchParams.set('e_model_id', String(numericId));
                        window.history.replaceState({}, '', nextUrl.toString());
                    }
                }
            } catch (e) {
                Notifier.error(e.message || 'Erreur lors du chargement du modèle.');
            } finally {
                this.loadingWorkspace = false;
            }
        },

        selectField(field) {
            if (!field) return;
            this.selectedFieldId = field.id;
            this.syncFieldForm(field);
            this.syncFieldMetaDrafts(field);
        },

        openFieldMetaModal(field, initialTab = null, focusRef = null) {
            this.selectField(field);
            this.metaModalScope = 'field';
            this.metaModalSearch = '';
            this.metaModalTab = initialTab || (focusRef ? this.findTabForRef('field', focusRef) : 'form');
            this.focusedMetaRef = focusRef || (this.visibleMetaModalDefinitions[0]?.reference || 'displayInForm');
            if (window.jQuery) {
                window.jQuery('#gapp-studio-meta-modal').modal('show');
            }
        },

        openModelMetaModal(initialTab = null, focusRef = null) {
            if (!this.currentModel) return;
            this.metaModalScope = 'model';
            this.metaModalSearch = '';
            this.metaModalTab = initialTab || (focusRef ? this.findTabForRef('model', focusRef) : 'identity');
            this.focusedMetaRef = focusRef || (this.visibleMetaModalDefinitions[0]?.reference || 'generationMode');
            if (window.jQuery) {
                window.jQuery('#gapp-studio-meta-modal').modal('show');
            }
        },

        findTabForRef(scope, ref) {
            const match = this.definitionsCatalog.find((d) => d.scope === scope && d.reference === ref);
            return match?.ui_tab || (scope === 'model' ? 'identity' : 'form');
        },

        canNavigateField(delta) {
            const fields = this.workspace?.fields || [];
            const idx = fields.findIndex((f) => Number(f.id) === Number(this.selectedFieldId));
            return idx !== -1 && idx + delta >= 0 && idx + delta < fields.length;
        },

        navigateFieldModal(delta) {
            const fields = this.workspace?.fields || [];
            const idx = fields.findIndex((f) => Number(f.id) === Number(this.selectedFieldId));
            const next = idx !== -1 ? fields[idx + delta] : null;
            if (next) {
                this.selectField(next);
            }
        },

        focusMetaDef(def) {
            if (!def) return;
            this.focusedMetaRef = def.reference;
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

        markDraftDirty(scope, defRef) {
            const key = this.draftKey(scope, defRef);
            if (!this.dirtyDraftKeys.includes(key)) {
                this.dirtyDraftKeys = [...this.dirtyDraftKeys, key];
            }
        },

        clearDraftDirty(scope, defRef) {
            const key = this.draftKey(scope, defRef);
            this.dirtyDraftKeys = this.dirtyDraftKeys.filter((k) => k !== key);
        },

        isDraftDirty(scope, defRef) {
            return this.dirtyDraftKeys.includes(this.draftKey(scope, defRef));
        },

        formatJsonDraft(def) {
            const key = this.draftKey(def.scope, def.reference);
            const raw = String(this.draftMetaValues[key] || '').trim();
            if (!raw) return;
            try {
                this.draftMetaValues[key] = JSON.stringify(JSON.parse(raw), null, 2);
                this.markDraftDirty(def.scope, def.reference);
            } catch (e) {
                Notifier.warning(`JSON invalide sur ${def.reference} : ${e.message}`);
            }
        },

        async saveActiveModalTabBatch() {
            this.savingKey = 'modal-batch';
            try {
                if (this.metaModalScope === 'field' && this.metaModalTab === 'base_sql' && this.currentField) {
                    await this.saveFieldProps();
                } else if (this.metaModalScope === 'model' && this.metaModalTab === 'identity' && this.currentModel) {
                    await this.saveEntityProps();
                }

                const prefix = this.metaModalScope === 'field' ? `field:${this.selectedFieldId}:` : 'model:';
                const pendingRefs = this.dirtyDraftKeys
                    .filter((k) => k.startsWith(prefix))
                    .map((k) => k.slice(prefix.length));

                for (const ref of pendingRefs) {
                    const def = this.definitionsCatalog.find((d) => d.scope === this.metaModalScope && d.reference === ref);
                    if (def) {
                        await this.saveDefinitionValue(def);
                    }
                }
                if (pendingRefs.length === 0) {
                    Notifier.success('Onglet enregistré.');
                }
            } finally {
                this.savingKey = '';
            }
        },

        openGuide(ref = null) {
            if (ref) this.activeGuideRef = ref;
            this.drawerOpen = true;
        },

        closeDrawer() {
            this.drawerOpen = false;
        },

        syncDraftsFromWorkspace() {
            if (this.workspace?.model) {
                const m = this.workspace.model;
                this.entityForm = {
                    generation_mode: m.generation_mode || 'business_only',
                    icon_model: m.icon_model || '',
                    is_pivot_table: Boolean(m.is_pivot_table),
                    description: m.description || '',
                };
            }
            const nextDrafts = { ...this.draftMetaValues };
            for (const d of this.definitionsCatalog.filter((x) => x.scope === 'model')) {
                const active = (this.workspace?.model_metadata || []).find((m) => m.definition_reference === d.reference);
                nextDrafts[`model:${d.reference}`] = active ? this.normalizeDraftValue(d.type, active.value) : this.emptyDraftValue(d.type);
            }
            this.draftMetaValues = nextDrafts;

            if (this.currentField) {
                this.syncFieldForm(this.currentField);
                this.syncFieldMetaDrafts(this.currentField);
            }
        },

        syncFieldForm(field) {
            this.fieldForm = {
                name: field.name || '',
                data_type: field.data_type || 'String',
                default_value: field.default_value ?? '',
                db_nullable: Boolean(field.db_nullable),
                db_unique: Boolean(field.db_unique),
                calculable: Boolean(field.calculable),
                calculable_sql: field.calculable_sql || '',
                description: field.description || '',
            };
        },

        syncFieldMetaDrafts(field) {
            const nextDrafts = { ...this.draftMetaValues };
            for (const d of this.definitionsCatalog.filter((x) => x.scope === 'field')) {
                const active = (field.metadata || []).find((m) => m.definition_reference === d.reference);
                nextDrafts[`field:${field.id}:${d.reference}`] = active
                    ? this.normalizeDraftValue(d.type, active.value)
                    : this.emptyDraftValue(d.type);
            }
            this.draftMetaValues = nextDrafts;
        },

        normalizeDraftValue(type, val) {
            const t = String(type || '').toLowerCase();
            if (t === 'boolean') return Boolean(val);
            if (t === 'json' && val && typeof val === 'object') return JSON.stringify(val, null, 2);
            return val ?? '';
        },

        emptyDraftValue(type) {
            return String(type || '').toLowerCase() === 'boolean' ? false : '';
        },

        draftKey(scope, defRef) {
            return scope === 'field' ? `field:${this.selectedFieldId}:${defRef}` : `model:${defRef}`;
        },

        findActiveMetadatum(scope, defRef) {
            if (scope === 'field') {
                return (this.currentField?.metadata || []).find((m) => m.definition_reference === defRef) || null;
            }
            return (this.workspace?.model_metadata || []).find((m) => m.definition_reference === defRef) || null;
        },

        async saveDefinitionValue(def, valueOverride = undefined) {
            if (!this.currentModel) return;
            const scope = def.scope;
            if (scope === 'field' && !this.selectedFieldId) return;

            const key = this.draftKey(scope, def.reference);
            let value = valueOverride !== undefined ? valueOverride : this.draftMetaValues[key];
            if (def.type.toLowerCase() === 'boolean') {
                value = Boolean(value);
                this.draftMetaValues[key] = value;
            }

            this.savingKey = key;
            try {
                await HttpClient.request(this.urls.toggleMetadata, {
                    method: 'POST',
                    body: JSON.stringify({
                        definition_reference: def.reference,
                        e_model_id: scope === 'model' ? this.currentModel.id : null,
                        e_data_field_id: scope === 'field' ? this.selectedFieldId : null,
                        value,
                    }),
                });
                this.clearDraftDirty(scope, def.reference);
                this.markModelDirty(this.currentModel.id, `${this.currentModel.name}.${def.reference} mis à jour`);
                await this.reloadCurrentWorkspace();
                Notifier.success(`${def.reference} enregistré.`);
            } catch (e) {
                Notifier.error(e.message || `Erreur sur ${def.reference}.`);
            } finally {
                this.savingKey = '';
            }
        },

        async deleteMetadatum(metadatumId, label = '') {
            if (!metadatumId) return;
            const url = String(this.urls.deleteMetadata || '').replace(':id', String(metadatumId));
            try {
                await HttpClient.request(url, { method: 'DELETE' });
                this.markModelDirty(this.currentModel?.id, `Métadonnée ${label || metadatumId} supprimée`);
                await this.reloadCurrentWorkspace();
                Notifier.success('Métadonnée effacée.');
            } catch (e) {
                Notifier.error(e.message || 'Impossible de supprimer la métadonnée.');
            }
        },

        async toggleFieldBool(field, defRef) {
            if (!field || !field.toggles) return;
            const prev = Boolean(field.toggles[defRef]);
            const next = !prev;
            field.toggles[defRef] = next;
            this.selectedFieldId = field.id;
            this.activeGuideRef = defRef;
            this.savingKey = `${field.id}:${defRef}`;

            try {
                await HttpClient.request(this.urls.toggleMetadata, {
                    method: 'POST',
                    body: JSON.stringify({
                        definition_reference: defRef,
                        e_data_field_id: field.id,
                        value: next,
                    }),
                });
                this.draftMetaValues[`field:${field.id}:${defRef}`] = next;
                this.markModelDirty(this.currentModel?.id, `${this.currentModel?.name}.${field.name}.${defRef} = ${next}`);
                await this.reloadCurrentWorkspace();
                Notifier.success(`${field.translated_label || field.name} · ${defRef} = ${next ? 'Oui' : 'Non'}`);
            } catch (e) {
                field.toggles[defRef] = prev;
                Notifier.error(e.message || 'Échec de la mise à jour.');
            } finally {
                this.savingKey = '';
            }
        },

        async setGenerationMode(mode) {
            if (!this.currentModel || !this.allowedGenerationModes.includes(mode)) return;
            const prev = this.currentModel.generation_mode;
            if (prev === mode) return;
            this.currentModel.generation_mode = mode;
            this.entityForm.generation_mode = mode;
            this.activeGuideRef = 'generationMode';

            try {
                await HttpClient.request(this.urls.toggleMetadata, {
                    method: 'POST',
                    body: JSON.stringify({
                        definition_reference: 'generationMode',
                        e_model_id: this.currentModel.id,
                        value: mode,
                    }),
                });
                this.syncTreeModelMode(this.currentModel.id, mode);
                this.markModelDirty(this.currentModel.id, `${this.currentModel.name}.generationMode = ${mode}`);
                await this.reloadCurrentWorkspace();
                Notifier.success(`generationMode : ${mode}`);
            } catch (e) {
                this.currentModel.generation_mode = prev;
                this.entityForm.generation_mode = prev;
                Notifier.error(e.message || 'Impossible de modifier generationMode.');
            }
        },

        async saveEntityProps() {
            if (!this.currentModel) return;
            const url = String(this.urls.saveEntity || '').replace(':id', String(this.currentModel.id));
            this.savingKey = 'entity:props';
            try {
                await HttpClient.request(url, {
                    method: 'POST',
                    body: JSON.stringify(this.entityForm),
                });
                this.syncTreeModelMode(this.currentModel.id, this.entityForm.generation_mode);
                this.markModelDirty(this.currentModel.id, `Entité ${this.currentModel.name} mise à jour`);
                await this.reloadCurrentWorkspace();
                Notifier.success('Propriétés du modèle enregistrées.');
            } catch (e) {
                Notifier.error(e.message || "Erreur lors de l'enregistrement de l'entité.");
            } finally {
                this.savingKey = '';
            }
        },

        async saveFieldProps() {
            const field = this.currentField;
            if (!field) return;
            const url = String(this.urls.saveField || '').replace(':id', String(field.id));
            this.savingKey = `field-sql:${field.id}`;
            try {
                await HttpClient.request(url, {
                    method: 'POST',
                    body: JSON.stringify(this.fieldForm),
                });
                this.markModelDirty(this.currentModel?.id, `Champ ${field.name} (SQL/Eloquent) mis à jour`);
                await this.reloadCurrentWorkspace();
                Notifier.success(`Champ ${this.fieldForm.name} enregistré.`);
            } catch (e) {
                Notifier.error(e.message || 'Erreur lors de la mise à jour du champ.');
            } finally {
                this.savingKey = '';
            }
        },

        openNewFieldModal() {
            this.newFieldForm = {
                name: '',
                column_name: '',
                data_type: 'String',
                default_value: '',
                db_nullable: true,
                db_unique: false,
                calculable: false,
                calculable_sql: '',
                description: '',
                displayInTable: true,
                displayInForm: true,
                required: false,
            };
            if (window.jQuery) {
                window.jQuery('#gapp-studio-field-modal').modal('show');
            }
        },

        async createNewField() {
            if (!this.currentModel) return;
            const url = String(this.urls.createField || '').replace(':modelId', String(this.currentModel.id));
            this.savingKey = 'create-field';
            try {
                const res = await HttpClient.request(url, {
                    method: 'POST',
                    body: JSON.stringify(this.newFieldForm),
                });
                if (window.jQuery) {
                    window.jQuery('#gapp-studio-field-modal').modal('hide');
                }
                this.markModelDirty(this.currentModel.id, `Nouveau champ ${this.newFieldForm.name} créé`);
                await this.reloadCurrentWorkspace();
                if (res?.data?.e_data_field_id) {
                    this.selectedFieldId = res.data.e_data_field_id;
                    if (this.currentField) {
                        this.syncFieldForm(this.currentField);
                        this.syncFieldMetaDrafts(this.currentField);
                    }
                }
                Notifier.success(`Champ « ${this.newFieldForm.name} » ajouté.`);
            } catch (e) {
                Notifier.error(e.message || 'Impossible de créer le champ.');
            } finally {
                this.savingKey = '';
            }
        },

        async applyGuideExample(defOrGuide = null) {
            const target = defOrGuide || this.currentGuide;
            if (!target || !this.currentModel) return;
            const scope = String(target.scope || '').toLowerCase();
            if (scope === 'field' && !this.selectedFieldId) {
                Notifier.warning('Sélectionnez un champ dans la liste.');
                return;
            }

            let val = target.example_value ?? target.default_value ?? '';
            if (String(target.type || '').toLowerCase() === 'boolean') {
                val = ['1', 'true', 'oui', 'yes'].includes(String(val).trim().toLowerCase());
            }

            try {
                await HttpClient.request(this.urls.toggleMetadata, {
                    method: 'POST',
                    body: JSON.stringify({
                        definition_reference: target.reference || target.name,
                        e_model_id: scope === 'field' ? null : this.currentModel.id,
                        e_data_field_id: scope === 'field' ? this.selectedFieldId : null,
                        value: val,
                    }),
                });
                this.markModelDirty(this.currentModel.id, `Exemple ${target.reference || target.name} appliqué.`);
                await this.reloadCurrentWorkspace();
                Notifier.success(`Exemple "${target.reference || target.name}" appliqué.`);
            } catch (e) {
                Notifier.error(e.message || "Erreur lors de l'application de l'exemple.");
            }
        },

        // HTML5 Drag & Drop sur la liste des champs
        onFieldDragStart(event, field) {
            this.dragFieldId = field.id;
            if (event?.dataTransfer) {
                event.dataTransfer.effectAllowed = 'move';
                event.dataTransfer.setData('text/plain', String(field.id));
            }
        },

        onFieldDragOver(event, targetField) {
            if (!this.dragFieldId || Number(this.dragFieldId) === Number(targetField.id)) return;
            this.dragOverFieldId = targetField.id;
        },

        onFieldDragLeave(targetField) {
            if (Number(this.dragOverFieldId) === Number(targetField.id)) {
                this.dragOverFieldId = null;
            }
        },

        async onFieldDrop(event, targetField) {
            const draggedId = Number(this.dragFieldId || event?.dataTransfer?.getData('text/plain') || 0);
            this.dragOverFieldId = null;
            this.dragFieldId = null;
            if (!draggedId || draggedId === Number(targetField.id)) return;

            const fields = [...(this.workspace?.fields || [])];
            const fromIdx = fields.findIndex((f) => Number(f.id) === draggedId);
            const toIdx = fields.findIndex((f) => Number(f.id) === Number(targetField.id));
            if (fromIdx === -1 || toIdx === -1) return;

            const [moved] = fields.splice(fromIdx, 1);
            fields.splice(toIdx, 0, moved);
            this.workspace.fields = fields.map((f, i) => ({ ...f, display_order: i + 1 }));

            const newOrdre = toIdx + 1;
            try {
                await HttpClient.request(this.urls.reorderField, {
                    method: 'POST',
                    body: JSON.stringify({ id: draggedId, ordre: newOrdre }),
                });
                this.markModelDirty(this.currentModel?.id, `${this.currentModel?.name}.${moved.name}.displayOrder = ${newOrdre}`);
                await this.reloadCurrentWorkspace();
                Notifier.success(`Ordre mis à jour (${moved.translated_label || moved.name} #${newOrdre}).`);
            } catch (e) {
                await this.reloadCurrentWorkspace();
                Notifier.error(e.message || 'Erreur lors du réordonnancement.');
            }
        },

        onFieldDragEnd() {
            this.dragFieldId = null;
            this.dragOverFieldId = null;
        },

        async reloadCurrentWorkspace() {
            if (!this.selectedModelId) return;
            const url = String(this.urls.workspace || '').replace(':id', String(this.selectedModelId));
            const res = await HttpClient.request(url, { method: 'GET' });
            if (res?.workspace) {
                this.workspace = res.workspace;
                this.syncDraftsFromWorkspace();
            }
        },

        requestCli(action) {
            if (!this.canExecuteCli || this.cliRunning) return;
            const audit = this.currentAudit;
            const customList = [
                ...(audit.affichage_files || []),
                ...(audit.traitement_files || []),
                ...(audit.unlocked_base_files || []),
            ];

            if (action === 'make:crud' && customList.length > 0 && window.jQuery) {
                this.pendingCliAction = action;
                window.jQuery('#gapp-studio-custom-warn-modal').modal('show');
                return;
            }

            this.runCli(action);
        },

        confirmPendingCli() {
            const action = this.pendingCliAction || 'make:crud';
            this.pendingCliAction = null;
            if (window.jQuery) {
                window.jQuery('#gapp-studio-custom-warn-modal').modal('hide');
            }
            this.runCli(action);
        },

        async runCli(action) {
            if (!this.canExecuteCli || this.cliRunning) return;
            this.cliRunning = true;
            this.consoleOpen = true;
            this.appendLog(`$ gapp ${action}${action === 'make:crud' ? ' ' + (this.currentModel?.name || '') : ''} .`);

            try {
                const res = await HttpClient.request(this.urls.runCommand, {
                    method: 'POST',
                    body: JSON.stringify({
                        action,
                        e_model_id: this.currentModel?.id || null,
                    }),
                });
                const result = res?.result || {};
                if (result.output) this.appendLog(result.output);
                if (result.error_output) this.appendLog(`[ERR] ${result.error_output}`);
                if (action === 'meta:export' && res?.success) {
                    this.clearDirtyModels(null);
                }
                if (result.audit && this.workspace) {
                    this.workspace.audit = result.audit;
                }
                if (res?.success) {
                    Notifier.success(res?.message || `Commande ${action} terminée.`);
                } else {
                    Notifier.warning(res?.message || `Commande ${action} terminée avec avertissement.`);
                }
            } catch (e) {
                this.appendLog(`[FAIL] ${e.message || 'Erreur exécution CLI.'}`);
                Notifier.error(e.message || 'Échec de la commande CLI.');
            } finally {
                this.cliRunning = false;
            }
        },

        // Batch génération multi-modèles
        openBatchModal() {
            if (this.dirtyModelIds.length > 0) {
                this.selectedBatchModelIds = [...this.dirtyModelIds];
                this.exportAfterGenerate = true;
            } else if (this.selectedModelId) {
                this.selectedBatchModelIds = [Number(this.selectedModelId)];
                this.exportAfterGenerate = false;
            } else {
                this.selectedBatchModelIds = [];
            }
            if (window.jQuery) {
                window.jQuery('#gapp-studio-batch-modal').modal('show');
            }
        },

        selectBatchPreset(preset) {
            if (preset === 'dirty') {
                this.selectedBatchModelIds = [...this.dirtyModelIds];
                this.exportAfterGenerate = true;
            } else if (preset === 'v3') {
                const v3 = [];
                for (const pkg of this.catalog) {
                    for (const m of pkg.models || []) {
                        if (m.gapp_mode === 'V3') v3.push(Number(m.id));
                    }
                }
                this.selectedBatchModelIds = v3;
            } else {
                this.selectedBatchModelIds = [];
            }
        },

        toggleBatchModel(modelId) {
            const id = Number(modelId);
            if (this.selectedBatchModelIds.includes(id)) {
                this.selectedBatchModelIds = this.selectedBatchModelIds.filter((x) => x !== id);
            } else {
                this.selectedBatchModelIds = [...this.selectedBatchModelIds, id];
            }
        },

        async runBatchGenerate() {
            if (!this.canExecuteCli || this.cliRunning || this.selectedBatchModelIds.length === 0) return;
            if (window.jQuery) {
                window.jQuery('#gapp-studio-batch-modal').modal('hide');
            }

            this.cliRunning = true;
            this.consoleOpen = true;
            this.appendLog(`$ batch make:crud (${this.selectedBatchModelIds.length} modèles)${this.exportAfterGenerate ? ' + meta:export' : ''}`);

            try {
                const res = await HttpClient.request(this.urls.runBatch, {
                    method: 'POST',
                    body: JSON.stringify({
                        e_model_ids: this.selectedBatchModelIds,
                        export_after: this.exportAfterGenerate,
                    }),
                });
                const result = res?.result || {};
                if (result.output) this.appendLog(result.output);
                if (result.exported && res?.success) {
                    this.clearDirtyModels(null);
                }
                await this.reloadCurrentWorkspace();
                if (res?.success) {
                    Notifier.success(res?.message || 'Génération par lot terminée.');
                } else {
                    Notifier.warning(res?.message || 'Génération par lot terminée avec erreurs.');
                }
            } catch (e) {
                this.appendLog(`[FAIL] ${e.message || 'Erreur batch CLI.'}`);
                Notifier.error(e.message || 'Échec de la génération par lot.');
            } finally {
                this.cliRunning = false;
            }
        },

        // Console dockée redimensionnable
        setConsoleHeight(px) {
            this.consoleHeight = Math.max(120, Math.min(620, Number(px)));
            this.consoleOpen = true;
            try {
                localStorage.setItem('gapp_studio_console_height', String(this.consoleHeight));
            } catch (e) {
                // Ignore
            }
        },

        startConsoleResize(event) {
            this._resizingConsole = true;
            const startY = event.clientY;
            const startH = this.consoleHeight;

            const onMove = (ev) => {
                if (!this._resizingConsole) return;
                const maxH = typeof window !== 'undefined' ? Math.floor(window.innerHeight * 0.65) : 620;
                const nextH = Math.max(120, Math.min(maxH, startH + (startY - ev.clientY)));
                this.consoleHeight = nextH;
            };

            const onUp = () => {
                this._resizingConsole = false;
                window.removeEventListener('mousemove', onMove);
                window.removeEventListener('mouseup', onUp);
                try {
                    localStorage.setItem('gapp_studio_console_height', String(this.consoleHeight));
                } catch (e) {
                    // Ignore
                }
            };

            window.addEventListener('mousemove', onMove);
            window.addEventListener('mouseup', onUp);
        },

        syncTreeModelMode(modelId, mode) {
            for (const pkg of this.catalog || []) {
                const m = (pkg.models || []).find((x) => x.id === modelId);
                if (m) {
                    m.generation_mode = mode;
                    break;
                }
            }
        },

        appendLog(text) {
            this.cliLogs = `${this.cliLogs}\n${text}`;
            this.$nextTick(() => {
                const el = this.$refs?.cliConsole;
                if (el) el.scrollTop = el.scrollHeight;
            });
        },
    };
}

function $elReady($, el) {
    return $.fn?.select2 && $(el).hasClass('select2-hidden-accessible');
}
