import { HttpClient } from '../gapp-ui/core/HttpClient';
import { Notifier } from '../gapp-ui/core/Notifier';

/**
 * Store Alpine partagé entre les composants de Gapp Studio (YAML-First SSOT · 4 portées : project, entity, attribute, relation).
 */
export function createStudioStore() {
    return {
        _bootstrapped: false,
        catalog: [],
        workspace: null,
        projectMetadata: [],
        definitionsCatalog: [],
        uiTabsConfig: { project_tabs: {}, model_tabs: {}, field_tabs: {}, relation_tabs: {} },
        metadataGuides: {},
        urls: {},
        canExecuteCli: false,
        appEnv: 'production',
        allowedGenerationModes: ['business_only', 'full_crud', 'embedded_crud', 'none'],
        fieldTypes: ['String', 'Integer', 'Float', 'Boolean', 'Date', 'Datetime', 'Enum', 'Json', 'Text'],

        selectedModelId: null,
        selectedFieldId: null,
        explorerOpen: true,
        drawerOpen: false,
        pendingDrawerOpen: false,
        pendingFilterMode: 'all', // 'all' | 'current'
        pendingSummary: { total_changes: 0, total_models: 0, dirty_model_ids: [], project_changes: [], groups: [] },
        loadingPending: false,
        revertingChangeKey: '',
        activeGuideRef: 'table_visible',
        consoleOpen: false,
        consoleHeight: 240,

        dirtyModelIds: [],
        loadingWorkspace: false,
        savingKey: '',
        cliRunning: false,
        cliLogs: '$ gapp sync .\n[OK] Gapp Studio YAML-First prêt — modifications enregistrées directement dans gapp/.',

        draftMetaValues: {},
        dirtyDraftKeys: [],
        entityForm: { generation_mode: 'business_only', icon_model: '', is_pivot_table: false, description: '' },
        fieldForm: { name: '', data_type: 'String', default_value: '', db_nullable: true, db_unique: false, calculable: false, calculable_sql: '', description: '' },

        bootstrap(config = {}) {
            if (this._bootstrapped) return;
            this._bootstrapped = true;

            this.catalog = Array.isArray(config.catalog) ? config.catalog : [];
            this.workspace = config.initialWorkspace || null;
            this.projectMetadata = Array.isArray(config.projectMetadata)
                ? config.projectMetadata
                : (Array.isArray(config.initialWorkspace?.project_metadata) ? config.initialWorkspace.project_metadata : []);
            this.definitionsCatalog = Array.isArray(config.definitionsCatalog) ? config.definitionsCatalog : [];
            this.uiTabsConfig = config.uiTabsConfig || { project_tabs: {}, model_tabs: {}, field_tabs: {}, relation_tabs: {} };
            this.metadataGuides = config.metadataGuides || {};
            this.urls = config.urls || {};
            this.canExecuteCli = Boolean(config.canExecuteCli);
            this.appEnv = config.appEnv || 'production';
            if (Array.isArray(config.allowedGenerationModes)) this.allowedGenerationModes = config.allowedGenerationModes;
            if (Array.isArray(config.fieldTypes)) this.fieldTypes = config.fieldTypes;

            this.selectedModelId = this.workspace?.model?.id || null;
            this.selectedFieldId = this.workspace?.fields?.[0]?.id || null;

            this.restorePreferences();
            if (config.initialPendingChanges) {
                this.applyPendingSummary(config.initialPendingChanges);
            }
            this.syncDraftsFromWorkspace();
        },

        restorePreferences() {
            try {
                const exp = localStorage.getItem('gapp_studio_explorer_open');
                if (exp === '0' || exp === 'false') this.explorerOpen = false;
                const h = Number(localStorage.getItem('gapp_studio_console_height'));
                if (Number.isFinite(h) && h >= 120 && h <= 620) this.consoleHeight = h;
                const dirty = JSON.parse(localStorage.getItem('gapp_studio_dirty_models') || '[]');
                if (Array.isArray(dirty)) this.dirtyModelIds = dirty.map((x) => Number(x)).filter((x) => x > 0);
            } catch (e) {
                // Ignore localStorage restrictions
            }
        },

        get currentModel() {
            return this.workspace?.model || null;
        },

        get currentField() {
            return (this.workspace?.fields || []).find((f) => Number(f.id) === Number(this.selectedFieldId)) || null;
        },

        get currentAudit() {
            return this.workspace?.audit || {
                gapp_mode: 'NONE', gapp_version: null,
                affichage_custom: false, affichage_count: 0, affichage_files: [],
                traitement_custom: false, traitement_count: 0, traitement_files: [],
                unlocked_base_files: [],
            };
        },

        get currentGuide() {
            const guides = Object.values(this.metadataGuides || {});
            return guides.find((g) => g.reference === this.activeGuideRef || g.slug === this.activeGuideRef || g.name === this.activeGuideRef) || guides[0] || null;
        },

        get dirtyCount() {
            return this.dirtyModelIds.length;
        },

        get pendingTotalCount() {
            return Number(this.pendingSummary?.total_changes || 0);
        },

        get filteredPendingGroups() {
            const groups = Array.isArray(this.pendingSummary?.groups) ? this.pendingSummary.groups : [];
            if (this.pendingFilterMode === 'current' && this.selectedModelId) {
                return groups.filter((g) => Number(g.model_id) === Number(this.selectedModelId));
            }
            return groups;
        },

        applyPendingSummary(summary) {
            if (!summary || typeof summary !== 'object') return;
            this.pendingSummary = {
                total_changes: Number(summary.total_changes || 0),
                total_models: Number(summary.total_models || 0),
                dirty_model_ids: Array.isArray(summary.dirty_model_ids) ? summary.dirty_model_ids.map(Number) : [],
                project_changes: Array.isArray(summary.project_changes) ? summary.project_changes : [],
                groups: Array.isArray(summary.groups) ? summary.groups : [],
            };
            this.dirtyModelIds = [...this.pendingSummary.dirty_model_ids];
            try { localStorage.setItem('gapp_studio_dirty_models', JSON.stringify(this.dirtyModelIds)); } catch (e) {}
        },

        openPendingDrawer() {
            this.drawerOpen = false;
            this.pendingDrawerOpen = true;
            this.refreshPendingChanges();
        },

        closePendingDrawer() {
            this.pendingDrawerOpen = false;
        },

        async refreshPendingChanges() {
            if (!this.urls.pendingChanges) return;
            this.loadingPending = true;
            try {
                const res = await HttpClient.request(this.urls.pendingChanges, { method: 'GET' });
                if (res?.pending_changes) this.applyPendingSummary(res.pending_changes);
            } catch (e) {
                // Silencieux au rafraîchissement
            } finally {
                this.loadingPending = false;
            }
        },

        async revertPendingChange(changeKey) {
            if (!changeKey || !this.urls.revertPendingChange) return;
            this.revertingChangeKey = changeKey;
            try {
                const res = await HttpClient.request(this.urls.revertPendingChange, {
                    method: 'POST',
                    body: JSON.stringify({ change_key: changeKey }),
                });
                if (res?.pending_changes) this.applyPendingSummary(res.pending_changes);
                await this.reloadWorkspace();
                Notifier.success(res?.message || 'Modification annulée.');
            } catch (e) {
                Notifier.error(e.message || "Impossible d'annuler cette modification.");
            } finally {
                this.revertingChangeKey = '';
            }
        },

        async clearAllPendingChanges() {
            if (!this.urls.clearPendingChanges) return;
            try {
                const res = await HttpClient.request(this.urls.clearPendingChanges, { method: 'DELETE' });
                if (res?.pending_changes) this.applyPendingSummary(res.pending_changes);
                Notifier.success(res?.message || 'Liste vidée.');
            } catch (e) {
                Notifier.error(e.message || 'Impossible de vider la liste.');
            }
        },

        async openDirectiveFromPending(group, change) {
            this.closePendingDrawer();
            if (change.scope === 'project') {
                this.openProjectMetaModal(change.slug);
                return;
            }
            const targetModelId = Number(group?.model_id || change?.model_id || 0);
            if (targetModelId > 0 && targetModelId !== Number(this.selectedModelId)) {
                await this.selectModel(targetModelId);
            }
            if (change.action === 'external_yaml' || change.scope === 'entity') {
                this.openModelMetaModal(null, change.action === 'external_yaml' ? null : change.slug);
                return;
            }
            const field = (this.workspace?.fields || []).find((f) =>
                (change.field_id && Number(f.id) === Number(change.field_id))
                || (change.target_key && f.key === change.target_key)
            );
            if (field) {
                this.openFieldMetaModal(field, null, change.slug);
            } else {
                this.openModelMetaModal(null, null);
            }
        },

        generateEntityFromPending(modelId, modelName = '') {
            if (!modelId) return;
            this.closePendingDrawer();
            window.dispatchEvent(new CustomEvent('gapp-run-cli', {
                detail: { action: 'make:crud', modelId: Number(modelId), modelName },
            }));
        },

        generateAllPending() {
            const ids = [...(this.pendingSummary?.dirty_model_ids || [])];
            if (ids.length === 0) return;
            this.closePendingDrawer();
            if (ids.length === 1) {
                const g = (this.pendingSummary?.groups || []).find((x) => Number(x.model_id) === Number(ids[0]));
                this.generateEntityFromPending(ids[0], g?.model_name || '');
                return;
            }
            this.openBatchModal();
        },

        isModelDirty(modelId) {
            return this.dirtyModelIds.includes(Number(modelId));
        },

        markModelDirty(modelId, note = '') {
            const id = Number(modelId || this.selectedModelId || 0);
            if (id > 0 && !this.dirtyModelIds.includes(id)) {
                this.dirtyModelIds = [...this.dirtyModelIds, id];
                try { localStorage.setItem('gapp_studio_dirty_models', JSON.stringify(this.dirtyModelIds)); } catch (e) {}
            }
            if (note) this.appendLog(`[YAML] ${note}`);
        },

        clearDirtyModels(ids = null) {
            this.dirtyModelIds = ids === null ? [] : this.dirtyModelIds.filter((x) => !ids.map(Number).includes(x));
            try { localStorage.setItem('gapp_studio_dirty_models', JSON.stringify(this.dirtyModelIds)); } catch (e) {}
        },

        toggleExplorer() {
            this.explorerOpen = !this.explorerOpen;
            try { localStorage.setItem('gapp_studio_explorer_open', this.explorerOpen ? '1' : '0'); } catch (e) {}
        },

        openGuide(ref = null) {
            if (ref) this.activeGuideRef = ref;
            this.pendingDrawerOpen = false;
            this.drawerOpen = true;
        },

        closeDrawer() {
            this.drawerOpen = false;
            this.pendingDrawerOpen = false;
        },

        openProjectMetaModal(focusRef = null) {
            window.dispatchEvent(new CustomEvent('gapp-open-meta-modal', {
                detail: { scope: 'project', tab: 'identity', focusRef },
            }));
        },

        openFieldMetaModal(field, tab = null, focusRef = null) {
            if (field) this.selectField(field);
            const targetScope = field?.is_relation ? 'relation' : 'attribute';
            window.dispatchEvent(new CustomEvent('gapp-open-meta-modal', {
                detail: { scope: targetScope, tab, focusRef },
            }));
        },

        openRelationMetaModal(rel, focusRef = null) {
            if (rel?.id) {
                const match = (this.workspace?.fields || []).find((f) => Number(f.id) === Number(rel.id));
                if (match) this.selectField(match);
            }
            window.dispatchEvent(new CustomEvent('gapp-open-meta-modal', {
                detail: { scope: 'relation', tab: 'relations', focusRef },
            }));
        },

        openModelMetaModal(tab = null, focusRef = null) {
            if (!this.currentModel) return;
            window.dispatchEvent(new CustomEvent('gapp-open-meta-modal', {
                detail: { scope: 'entity', tab, focusRef },
            }));
        },

        requestCli(action) {
            window.dispatchEvent(new CustomEvent('gapp-run-cli', { detail: { action } }));
        },

        openBatchModal() {
            window.dispatchEvent(new CustomEvent('gapp-open-batch-modal'));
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
                    if (Array.isArray(res.workspace.project_metadata)) {
                        this.projectMetadata = res.workspace.project_metadata;
                    }
                    if (res?.pending_changes) {
                        this.applyPendingSummary(res.pending_changes);
                    }
                    this.selectedModelId = numericId;
                    this.selectedFieldId = res.workspace.fields?.[0]?.id || null;
                    this.syncDraftsFromWorkspace();
                    if (window.history?.replaceState) {
                        const nextUrl = new URL(window.location.href);
                        nextUrl.searchParams.set('e_model_id', String(numericId));
                        window.history.replaceState({}, '', nextUrl.toString());
                    }
                }
            } catch (e) {
                Notifier.error(e.message || 'Erreur lors du chargement de l’entité.');
            } finally {
                this.loadingWorkspace = false;
            }
        },

        async reloadWorkspace() {
            if (!this.selectedModelId) return;
            const url = String(this.urls.workspace || '').replace(':id', String(this.selectedModelId));
            const res = await HttpClient.request(url, { method: 'GET' });
            if (res?.workspace) {
                this.workspace = res.workspace;
                if (Array.isArray(res.workspace.project_metadata)) {
                    this.projectMetadata = res.workspace.project_metadata;
                }
                if (res?.pending_changes) {
                    this.applyPendingSummary(res.pending_changes);
                }
                this.syncDraftsFromWorkspace();
            }
        },

        selectField(field) {
            if (!field) return;
            this.selectedFieldId = field.id;
            this.syncFieldForm(field);
            this.syncFieldMetaDrafts(field);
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
            const next = { ...this.draftMetaValues };
            for (const d of this.definitionsCatalog.filter((x) => x.scope === 'project')) {
                const active = (this.projectMetadata || []).find((m) => m.definition_reference === d.reference);
                next[`project:${d.reference}`] = active ? this.normalizeVal(d.type, active.value) : (d.type === 'Boolean' ? false : '');
            }
            for (const d of this.definitionsCatalog.filter((x) => x.scope === 'entity')) {
                const active = (this.workspace?.model_metadata || []).find((m) => m.definition_reference === d.reference);
                next[`entity:${d.reference}`] = active ? this.normalizeVal(d.type, active.value) : (d.type === 'Boolean' ? false : '');
            }
            this.draftMetaValues = next;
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
            const next = { ...this.draftMetaValues };
            for (const d of this.definitionsCatalog.filter((x) => x.scope === 'attribute' || x.scope === 'relation')) {
                const active = (field.metadata || []).find((m) => m.definition_reference === d.reference);
                next[`${d.scope}:${field.id}:${d.reference}`] = active ? this.normalizeVal(d.type, active.value) : (d.type === 'Boolean' ? false : '');
            }
            this.draftMetaValues = next;
        },

        normalizeVal(type, val) {
            const t = String(type || '').toLowerCase();
            if (t === 'boolean') return Boolean(val);
            if (t === 'json') {
                if (val === null || val === undefined || val === '') return '';
                if (typeof val === 'object') return JSON.stringify(val, null, 2);
                const raw = String(val).trim();
                if (!raw) return '';
                try {
                    return JSON.stringify(JSON.parse(raw), null, 2);
                } catch (e) {
                    return raw;
                }
            }
            return val ?? '';
        },

        draftKey(scope, ref) {
            if (scope === 'project') return `project:${ref}`;
            if (scope === 'entity' || scope === 'model') return `entity:${ref}`;
            return `${scope}:${this.selectedFieldId}:${ref}`;
        },

        findActiveMetadatum(scope, ref) {
            if (scope === 'project') {
                return (this.projectMetadata || []).find((m) => m.definition_reference === ref) || null;
            }
            if (scope === 'entity' || scope === 'model') {
                return (this.workspace?.model_metadata || []).find((m) => m.definition_reference === ref) || null;
            }
            return (this.currentField?.metadata || []).find((m) => m.definition_reference === ref) || null;
        },

        markDraftDirty(scope, ref) {
            const k = this.draftKey(scope, ref);
            if (!this.dirtyDraftKeys.includes(k)) this.dirtyDraftKeys = [...this.dirtyDraftKeys, k];
        },

        clearDraftDirty(scope, ref) {
            const k = this.draftKey(scope, ref);
            this.dirtyDraftKeys = this.dirtyDraftKeys.filter((x) => x !== k);
        },

        isDraftDirty(scope, ref) {
            return this.dirtyDraftKeys.includes(this.draftKey(scope, ref));
        },

        async saveDefinitionValue(def, valueOverride = undefined) {
            const scope = def.scope;
            if (scope !== 'project' && !this.currentModel) return;
            if ((scope === 'attribute' || scope === 'relation') && !this.selectedFieldId) return;

            const key = this.draftKey(scope, def.reference);
            let value = valueOverride !== undefined ? valueOverride : this.draftMetaValues[key];
            if (String(def.type || '').toLowerCase() === 'boolean') {
                value = Boolean(value);
                this.draftMetaValues[key] = value;
            }
            this.savingKey = key;
            try {
                const res = await HttpClient.request(this.urls.toggleMetadata, {
                    method: 'POST',
                    body: JSON.stringify({
                        definition_reference: def.reference,
                        scope,
                        e_model_id: scope === 'entity' ? this.currentModel.id : null,
                        e_data_field_id: (scope === 'attribute' || scope === 'relation') ? this.selectedFieldId : null,
                        value,
                    }),
                });
                this.clearDraftDirty(scope, def.reference);
                if (res?.data?.pending_changes) {
                    this.applyPendingSummary(res.data.pending_changes);
                }
                this.appendLog(scope !== 'project'
                    ? `[YAML] ${this.currentModel.name}.${def.reference} enregistré dans YAML`
                    : `[YAML] project.${def.reference} enregistré dans gapp/project.yaml`);
                await this.reloadWorkspace();
                Notifier.success(`Directive ${def.reference} enregistrée dans YAML.`);
            } catch (e) {
                Notifier.error(e.message || `Erreur sur ${def.reference}.`);
            } finally {
                this.savingKey = '';
            }
        },

        async deleteMetadatum(metadatumId, label = '') {
            if (!metadatumId) return;
            try {
                const res = await HttpClient.request(String(this.urls.deleteMetadata || '').replace(':id', String(metadatumId)), { method: 'DELETE' });
                if (res?.data?.pending_changes) {
                    this.applyPendingSummary(res.data.pending_changes);
                }
                this.appendLog(`[YAML] Directive ${label || metadatumId} retirée du YAML`);
                await this.reloadWorkspace();
                Notifier.success('Directive effacée du fichier YAML.');
            } catch (e) {
                Notifier.error(e.message || 'Impossible de supprimer la directive.');
            }
        },

        async toggleFieldBool(field, defRef) {
            if (!field?.toggles) return;
            const prev = Boolean(field.toggles[defRef]);
            const next = !prev;
            field.toggles[defRef] = next;
            this.selectedFieldId = field.id;
            this.activeGuideRef = defRef === 'in_form' ? 'hidden_on' : defRef;
            this.savingKey = `${field.id}:${defRef}`;
            try {
                const res = await HttpClient.request(this.urls.toggleMetadata, {
                    method: 'POST',
                    body: JSON.stringify({
                        definition_reference: defRef,
                        scope: field.is_relation ? 'relation' : 'attribute',
                        e_data_field_id: field.id,
                        value: next,
                    }),
                });
                this.draftMetaValues[`${field.is_relation ? 'relation' : 'attribute'}:${field.id}:${defRef}`] = next;
                if (res?.data?.pending_changes) {
                    this.applyPendingSummary(res.data.pending_changes);
                }
                this.appendLog(`[YAML] ${this.currentModel?.name}.${field.key || field.name}.${defRef} = ${next}`);
                await this.reloadWorkspace();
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
            try {
                const res = await HttpClient.request(this.urls.toggleMetadata, {
                    method: 'POST',
                    body: JSON.stringify({
                        definition_reference: 'generation',
                        scope: 'entity',
                        e_model_id: this.currentModel.id,
                        value: mode,
                    }),
                });
                this.syncTreeModelMode(this.currentModel.id, mode);
                if (res?.data?.pending_changes) {
                    this.applyPendingSummary(res.data.pending_changes);
                }
                this.appendLog(`[YAML] ${this.currentModel.name}.generation = ${mode}`);
                await this.reloadWorkspace();
                Notifier.success(`generation : ${mode}`);
            } catch (e) {
                this.currentModel.generation_mode = prev;
                this.entityForm.generation_mode = prev;
                Notifier.error(e.message || 'Impossible de modifier generation.');
            }
        },

        async saveEntityProps() {
            if (!this.currentModel) return;
            this.savingKey = 'entity:props';
            try {
                const res = await HttpClient.request(String(this.urls.saveEntity || '').replace(':id', String(this.currentModel.id)), {
                    method: 'POST',
                    body: JSON.stringify(this.entityForm),
                });
                this.syncTreeModelMode(this.currentModel.id, this.entityForm.generation_mode);
                if (res?.data?.pending_changes) {
                    this.applyPendingSummary(res.data.pending_changes);
                }
                this.appendLog(`[YAML] Entité ${this.currentModel.name} enregistrée dans YAML`);
                await this.reloadWorkspace();
                Notifier.success('Propriétés de l’entité enregistrées.');
            } catch (e) {
                Notifier.error(e.message || "Erreur lors de l'enregistrement de l'entité.");
            } finally {
                this.savingKey = '';
            }
        },

        async saveFieldProps() {
            const field = this.currentField;
            if (!field) return;
            this.savingKey = `field-sql:${field.id}`;
            try {
                await HttpClient.request(String(this.urls.saveField || '').replace(':id', String(field.id)), {
                    method: 'POST',
                    body: JSON.stringify(this.fieldForm),
                });
                this.markModelDirty(this.currentModel?.id, `Champ ${field.name} mis à jour dans YAML`);
                await this.reloadWorkspace();
                Notifier.success(`Champ ${this.fieldForm.name} enregistré.`);
            } catch (e) {
                Notifier.error(e.message || 'Erreur lors de la mise à jour du champ.');
            } finally {
                this.savingKey = '';
            }
        },

        async applyGuideExample(target = null) {
            const item = target || this.currentGuide;
            if (!item) return;
            const scope = String(item.scope || 'attribute').toLowerCase();
            if (scope !== 'project' && !this.currentModel) return;
            if ((scope === 'attribute' || scope === 'relation') && !this.selectedFieldId) {
                Notifier.warning('Sélectionnez un attribut ou une relation dans la liste.');
                return;
            }
            let val = item.example_value ?? item.default_value ?? '';
            if (String(item.type || '').toLowerCase() === 'boolean') {
                val = ['1', 'true', 'oui', 'yes'].includes(String(val).trim().toLowerCase());
            }
            await this.saveDefinitionValue({
                reference: item.reference || item.slug || item.name,
                scope,
                type: item.type || 'String',
            }, val);
        },

        syncTreeModelMode(modelId, mode) {
            for (const pkg of this.catalog || []) {
                const m = (pkg.models || []).find((x) => x.id === modelId);
                if (m) { m.generation_mode = mode; break; }
            }
        },

        appendLog(text) {
            this.cliLogs = `${this.cliLogs}\n${text}`;
            window.dispatchEvent(new CustomEvent('gapp-scroll-console'));
        },
    };
}
