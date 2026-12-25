import { HttpClient } from '../gapp-ui/core/HttpClient';
import { Notifier } from '../gapp-ui/core/Notifier';

/**
 * Orchestrateur Alpine.js de Gapp Studio (Workspace pleine largeur + Explorateur compact repliable + Tiroir Guide).
 */
export function gappStudio(config = {}) {
    return {
        catalog: Array.isArray(config.catalog) ? config.catalog : [],
        workspace: config.initialWorkspace || null,
        metadataGuides: config.metadataGuides || {},
        urls: config.urls || {},
        canExecuteCli: Boolean(config.canExecuteCli),
        appEnv: config.appEnv || 'production',
        allowedGenerationModes: Array.isArray(config.allowedGenerationModes)
            ? config.allowedGenerationModes
            : ['business_only', 'full_crud', 'embedded_crud', 'none'],

        selectedModelId: config.initialWorkspace?.model?.id || null,
        selectedFieldId: config.initialWorkspace?.fields?.[0]?.id || null,
        activeTab: 'fields',
        search: '',
        explorerFilter: 'all',
        collapsedPackages: {},

        explorerOpen: true,
        guideDrawerOpen: false,
        consoleOpen: false,

        hasPendingExport: false,
        loadingWorkspace: false,
        savingKey: '',
        cliRunning: false,
        cliLogs: '$ gapp meta:status .\n[OK] Prêt — mode différé actif pour édition rapide.',

        activeGuideRef: 'displayInTable',
        pendingCliAction: null,

        init() {
            if (typeof document !== 'undefined' && document.body) {
                document.body.classList.add('sidebar-collapse');
            }
            try {
                const saved = localStorage.getItem('gapp_studio_explorer_open');
                if (saved === '0' || saved === 'false') {
                    this.explorerOpen = false;
                }
            } catch (e) {
                // Ignore localStorage restrictions
            }
        },

        toggleExplorer() {
            this.explorerOpen = !this.explorerOpen;
            try {
                localStorage.setItem('gapp_studio_explorer_open', this.explorerOpen ? '1' : '0');
            } catch (e) {
                // Ignore localStorage restrictions
            }
        },

        openGuide(ref = null) {
            if (ref) {
                this.activeGuideRef = ref;
            }
            this.guideDrawerOpen = true;
        },

        closeGuide() {
            this.guideDrawerOpen = false;
        },

        get currentModel() {
            return this.workspace?.model || null;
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
                        if (q && !pkgMatches && !m.name.toLowerCase().includes(q)) return false;
                        return true;
                    });
                    return { ...pkg, models };
                })
                .filter((pkg) => pkg.models.length > 0);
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
            this.activeGuideRef = 'displayInTable';
        },

        focusGuide(ref) {
            this.openGuide(ref);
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
                this.markDeferred(`${this.currentModel?.name}.${field.name}.${defRef} = ${next}`);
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
                this.markDeferred(`${this.currentModel.name}.generationMode = ${mode}`);
                Notifier.success(`generationMode : ${mode}`);
            } catch (e) {
                this.currentModel.generation_mode = prev;
                Notifier.error(e.message || 'Impossible de modifier generationMode.');
            }
        },

        async applyGuideExample() {
            const guide = this.currentGuide;
            if (!guide || !this.currentModel) return;
            const isField = String(guide.scope || '').toLowerCase() === 'field';
            if (isField && !this.selectedFieldId) {
                Notifier.warning('Sélectionnez un champ dans la liste.');
                return;
            }

            let val = guide.example_value ?? guide.default_value ?? '';
            if (String(guide.type || '').toLowerCase() === 'boolean') {
                val = ['1', 'true', 'oui', 'yes'].includes(String(val).trim().toLowerCase());
            }

            try {
                await HttpClient.request(this.urls.toggleMetadata, {
                    method: 'POST',
                    body: JSON.stringify({
                        definition_reference: guide.reference || guide.name,
                        e_model_id: isField ? null : this.currentModel.id,
                        e_data_field_id: isField ? this.selectedFieldId : null,
                        value: val,
                    }),
                });
                this.markDeferred(`Exemple ${guide.name} appliqué.`);
                Notifier.success(`Exemple "${guide.name}" appliqué.`);
                await this.reloadCurrentWorkspace();
            } catch (e) {
                Notifier.error(e.message || "Erreur lors de l'application de l'exemple.");
            }
        },

        async moveFieldOrder(field, delta) {
            const fields = this.workspace?.fields || [];
            const idx = fields.findIndex((f) => f.id === field.id);
            const targetIdx = idx + delta;
            if (idx === -1 || targetIdx < 0 || targetIdx >= fields.length) return;

            const newOrdre = targetIdx + 1;
            try {
                await HttpClient.request(this.urls.reorderField, {
                    method: 'POST',
                    body: JSON.stringify({ id: field.id, ordre: newOrdre }),
                });
                this.markDeferred(`${this.currentModel?.name}.${field.name}.displayOrder = ${newOrdre}`);
                await this.reloadCurrentWorkspace();
                Notifier.success('Ordre du champ mis à jour.');
            } catch (e) {
                Notifier.error(e.message || 'Erreur lors du réordonnancement.');
            }
        },

        async reloadCurrentWorkspace() {
            if (!this.selectedModelId) return;
            const url = String(this.urls.workspace || '').replace(':id', String(this.selectedModelId));
            const res = await HttpClient.request(url, { method: 'GET' });
            if (res?.workspace) {
                this.workspace = res.workspace;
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
                    this.hasPendingExport = false;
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

        markDeferred(note) {
            this.hasPendingExport = true;
            this.appendLog(`[DEFER] ${note}`);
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
