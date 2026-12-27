import { HttpClient } from '../../gapp-ui/core/HttpClient';
import { Notifier } from '../../gapp-ui/core/Notifier';
import { highlightCodeLines } from '../utils/codeHighlighter';
import { buildAuditEntries, buildAuditGroups, executionBadgeClass } from '../utils/auditInspector';

/**
 * Composant Alpine Workspace central (Champs + Drag & Drop, Synthèse Modèle, Relations, Explorateur Audit Custom, Création Champ).
 */
export function studioWorkspace() {
    return {
        activeTab: 'fields',
        fieldSearch: '',
        dragFieldId: null,
        dragOverFieldId: null,
        newFieldForm: {
            name: '', column_name: '', data_type: 'String', default_value: '',
            db_nullable: true, db_unique: false, calculable: false, calculable_sql: '',
            description: '', displayInTable: true, displayInForm: true, required: false,
        },

        // État Explorateur & Visionneuse Audit Custom
        auditFilter: 'all',
        selectedAuditPath: '',
        auditFileData: null,
        auditFileLoading: false,
        auditFileError: '',
        auditWrapLines: false,
        auditFileCache: {},

        init() {
            this.$watch('activeTab', (tab) => {
                if (tab === 'audit') {
                    this.ensureDefaultAuditFileSelected();
                }
            });

            this.$watch('$store.gappStudio.selectedModelId', () => {
                this.selectedAuditPath = '';
                this.auditFileData = null;
                this.auditFileError = '';
                this.auditFilter = 'all';
                if (this.activeTab === 'audit') {
                    this.$nextTick(() => this.ensureDefaultAuditFileSelected());
                }
            });
        },

        get filteredFields() {
            const fields = this.$store.gappStudio.workspace?.fields || [];
            const q = (this.fieldSearch || '').trim().toLowerCase();
            if (!q) return fields;
            return fields.filter((f) =>
                String(f.name || '').toLowerCase().includes(q) ||
                String(f.translated_label || '').toLowerCase().includes(q) ||
                String(f.data_type || '').toLowerCase().includes(q)
            );
        },

        auditBadgeClass(status) {
            return executionBadgeClass(status);
        },

        auditCategoryCount(category) {
            const entries = buildAuditEntries(this.$store.gappStudio.currentAudit || {});
            return (entries[category] || []).length;
        },

        get auditValidatedCount() {
            const entries = buildAuditEntries(this.$store.gappStudio.currentAudit || {});
            return entries.affichage.filter((f) => f.validated).length
                + entries.traitement.filter((f) => f.validated).length;
        },

        get auditBlockedCount() {
            const entries = buildAuditEntries(this.$store.gappStudio.currentAudit || {});
            const isBlocked = (f) => ['replaces_parent', 'partial_parent', 'orphan_not_executed', 'unlocked_base'].includes(f.executionStatus);
            return entries.affichage.filter(isBlocked).length
                + entries.traitement.filter(isBlocked).length
                + entries.unlocked.length;
        },

        get totalAuditFiles() {
            const entries = buildAuditEntries(this.$store.gappStudio.currentAudit || {});
            return entries.affichage.length + entries.traitement.length + entries.unlocked.length;
        },

        get auditFileGroups() {
            return buildAuditGroups(this.$store.gappStudio.currentAudit || {}, this.auditFilter);
        },

        get visibleAuditFilesCount() {
            return this.auditFileGroups.reduce((acc, g) => acc + g.files.length, 0);
        },

        get highlightedAuditLines() {
            if (!this.auditFileData) return [];
            return highlightCodeLines(this.auditFileData.content || '', this.auditFileData.language || 'text');
        },

        setAuditFilter(filter) {
            this.auditFilter = filter;
            const visiblePaths = this.auditFileGroups.flatMap((g) => g.files.map((f) => f.path));
            if (visiblePaths.length > 0 && !visiblePaths.includes(this.selectedAuditPath)) {
                this.selectAuditFile(visiblePaths[0]);
            }
        },

        openAuditWithFilter(filter = 'all') {
            this.activeTab = 'audit';
            this.auditFilter = filter;
            this.$nextTick(() => {
                const visiblePaths = this.auditFileGroups.flatMap((g) => g.files.map((f) => f.path));
                if (visiblePaths.length > 0) {
                    this.selectAuditFile(visiblePaths[0]);
                } else {
                    this.selectedAuditPath = '';
                    this.auditFileData = null;
                }
            });
        },

        ensureDefaultAuditFileSelected() {
            const visiblePaths = this.auditFileGroups.flatMap((g) => g.files.map((f) => f.path));
            if (visiblePaths.length === 0) {
                this.selectedAuditPath = '';
                this.auditFileData = null;
                this.auditFileError = '';
                return;
            }
            if (!this.selectedAuditPath || !visiblePaths.includes(this.selectedAuditPath)) {
                this.selectAuditFile(visiblePaths[0]);
            }
        },

        async selectAuditFile(path, forceReload = false) {
            const store = this.$store.gappStudio;
            const modelId = Number(store.selectedModelId || 0);
            if (!modelId || !path) return;

            this.selectedAuditPath = path;
            this.auditFileError = '';

            const cacheKey = `${modelId}:${path}`;
            if (!forceReload && this.auditFileCache[cacheKey]) {
                this.auditFileData = this.auditFileCache[cacheKey];
                return;
            }

            const baseUrl = String(store.urls.auditFile || '').replace(':id', String(modelId));
            if (!baseUrl) return;

            this.auditFileLoading = true;
            try {
                const separator = baseUrl.includes('?') ? '&' : '?';
                const res = await HttpClient.request(`${baseUrl}${separator}path=${encodeURIComponent(path)}`, { method: 'GET' });
                if (res?.file) {
                    this.auditFileCache[cacheKey] = res.file;
                    if (this.selectedAuditPath === path) {
                        this.auditFileData = res.file;
                    }
                }
            } catch (e) {
                if (this.selectedAuditPath === path) {
                    this.auditFileData = null;
                    this.auditFileError = e.message || 'Impossible de charger le fichier.';
                }
            } finally {
                if (this.selectedAuditPath === path) {
                    this.auditFileLoading = false;
                }
            }
        },

        async copyAuditFile() {
            if (!this.auditFileData?.content) return;
            try {
                await navigator.clipboard.writeText(this.auditFileData.content);
                Notifier.success(`Code de ${this.auditFileData.basename} copié.`);
            } catch (e) {
                Notifier.warning('Copie automatique bloquée par le navigateur.');
            }
        },

        openAuditFileFromField(field) {
            const files = field?.custom_ui?.files || [];
            this.auditFilter = 'all';
            this.activeTab = 'audit';
            if (files.length > 0) {
                this.$nextTick(() => this.selectAuditFile(files[0]));
            }
        },

        formatBytes(bytes) {
            const n = Number(bytes || 0);
            if (n < 1024) return `${n} o`;
            return `${(n / 1024).toFixed(1)} Ko`;
        },

        openNewFieldModal() {
            this.newFieldForm = {
                name: '', column_name: '', data_type: 'String', default_value: '',
                db_nullable: true, db_unique: false, calculable: false, calculable_sql: '',
                description: '', displayInTable: true, displayInForm: true, required: false,
            };
            if (window.Alpine?.store('activeUi')) {
                window.Alpine.store('activeUi').openModal('gapp-studio-field-modal');
            }
        },

        closeNewFieldModal() {
            if (window.Alpine?.store('activeUi')) {
                window.Alpine.store('activeUi').closeModal('gapp-studio-field-modal');
            }
        },

        async createNewField() {
            const store = this.$store.gappStudio;
            if (!store.currentModel) return;
            const url = String(store.urls.createField || '').replace(':modelId', String(store.currentModel.id));
            store.savingKey = 'create-field';
            try {
                const res = await HttpClient.request(url, { method: 'POST', body: JSON.stringify(this.newFieldForm) });
                this.closeNewFieldModal();
                if (res?.data?.pending_changes) {
                    store.applyPendingSummary(res.data.pending_changes);
                }
                store.appendLog(`[YAML] Nouveau champ ${this.newFieldForm.name} créé`);
                await store.reloadWorkspace();
                if (res?.data?.e_data_field_id) {
                    const created = (store.workspace?.fields || []).find((f) => Number(f.id) === Number(res.data.e_data_field_id));
                    if (created) store.selectField(created);
                }
                Notifier.success(`Champ « ${this.newFieldForm.name} » ajouté.`);
            } catch (e) {
                Notifier.error(e.message || 'Impossible de créer le champ.');
            } finally {
                store.savingKey = '';
            }
        },

        onFieldDragStart(event, field) {
            this.dragFieldId = field.id;
            if (event?.dataTransfer) {
                event.dataTransfer.effectAllowed = 'move';
                event.dataTransfer.setData('text/plain', String(field.id));
            }
        },

        onFieldDragOver(event, targetField) {
            if (this.dragFieldId && Number(this.dragFieldId) !== Number(targetField.id)) {
                this.dragOverFieldId = targetField.id;
            }
        },

        onFieldDragLeave(targetField) {
            if (Number(this.dragOverFieldId) === Number(targetField.id)) {
                this.dragOverFieldId = null;
            }
        },

        async onFieldDrop(event, targetField) {
            const store = this.$store.gappStudio;
            const draggedId = Number(this.dragFieldId || event?.dataTransfer?.getData('text/plain') || 0);
            this.dragOverFieldId = null;
            this.dragFieldId = null;
            if (!draggedId || draggedId === Number(targetField.id) || !store.workspace?.fields) return;

            const fields = [...store.workspace.fields];
            const fromIdx = fields.findIndex((f) => Number(f.id) === draggedId);
            const toIdx = fields.findIndex((f) => Number(f.id) === Number(targetField.id));
            if (fromIdx === -1 || toIdx === -1) return;

            const [moved] = fields.splice(fromIdx, 1);
            fields.splice(toIdx, 0, moved);
            store.workspace.fields = fields.map((f, i) => ({ ...f, display_order: i + 1 }));

            try {
                const res = await HttpClient.request(store.urls.reorderField, {
                    method: 'POST',
                    body: JSON.stringify({ id: draggedId, ordre: toIdx + 1 }),
                });
                if (res?.pending_changes) {
                    store.applyPendingSummary(res.pending_changes);
                }
                store.appendLog(`[YAML] ${store.currentModel?.name}.${moved.name}.display_order = ${toIdx + 1}`);
                await store.reloadWorkspace();
                Notifier.success(`Ordre mis à jour (${moved.translated_label || moved.name} #${toIdx + 1}).`);
            } catch (e) {
                await store.reloadWorkspace();
                Notifier.error(e.message || 'Erreur lors du réordonnancement.');
            }
        },

        onFieldDragEnd() {
            this.dragFieldId = null;
            this.dragOverFieldId = null;
        },
    };
}
