import { HttpClient } from '../../gapp-ui/core/HttpClient';
import { Notifier } from '../../gapp-ui/core/Notifier';

/**
 * Composant Alpine Console CLI persistante redimensionnable & Génération Batch multi-modèles (ActiveUI sans jQuery).
 */
export function studioCliDock() {
    return {
        pendingCliAction: null,
        selectedBatchModelIds: [],
        exportAfterGenerate: true,
        _resizingConsole: false,

        init() {
            window.addEventListener('gapp-run-cli', (ev) => {
                if (ev?.detail?.action) this.requestCli(ev.detail.action);
            });
            window.addEventListener('gapp-open-batch-modal', () => this.openBatchModal());
            window.addEventListener('gapp-scroll-console', () => {
                this.$nextTick(() => {
                    const el = this.$refs?.cliConsole;
                    if (el) el.scrollTop = el.scrollHeight;
                });
            });
        },

        requestCli(action) {
            const store = this.$store.gappStudio;
            if (!store.canExecuteCli || store.cliRunning) return;
            const audit = store.currentAudit;
            const customList = [
                ...(audit.affichage_files || []),
                ...(audit.traitement_files || []),
                ...(audit.unlocked_base_files || []),
            ];
            if (action === 'make:crud' && customList.length > 0 && window.Alpine?.store('activeUi')) {
                this.pendingCliAction = action;
                window.Alpine.store('activeUi').openModal('gapp-studio-custom-warn-modal');
                return;
            }
            this.runCli(action);
        },

        closeWarnModal() {
            if (window.Alpine?.store('activeUi')) {
                window.Alpine.store('activeUi').closeModal('gapp-studio-custom-warn-modal');
            }
        },

        confirmPendingCli() {
            const action = this.pendingCliAction || 'make:crud';
            this.pendingCliAction = null;
            this.closeWarnModal();
            this.runCli(action);
        },

        async runCli(action) {
            const store = this.$store.gappStudio;
            if (!store.canExecuteCli || store.cliRunning) return;
            store.cliRunning = true;
            store.consoleOpen = true;
            store.appendLog(`$ gapp ${action}${action === 'make:crud' ? ' ' + (store.currentModel?.name || '') : ''} .`);

            try {
                const res = await HttpClient.request(store.urls.runCommand, {
                    method: 'POST',
                    body: JSON.stringify({ action, e_model_id: store.currentModel?.id || null }),
                });
                const result = res?.result || {};
                if (result.output) store.appendLog(result.output);
                if (result.error_output) store.appendLog(`[ERR] ${result.error_output}`);
                if (action === 'sync' && res?.success) {
                    await store.reloadWorkspace();
                }
                if (action === 'make:crud' && res?.success && store.currentModel?.id) {
                    store.clearDirtyModels([store.currentModel.id]);
                }
                if (result.audit && store.workspace) store.workspace.audit = result.audit;
                res?.success ? Notifier.success(res?.message || `Commande ${action} terminée.`) : Notifier.warning(res?.message || `Commande ${action} avec avertissement.`);
            } catch (e) {
                store.appendLog(`[FAIL] ${e.message || 'Erreur exécution CLI.'}`);
                Notifier.error(e.message || 'Échec de la commande CLI.');
            } finally {
                store.cliRunning = false;
            }
        },

        openBatchModal() {
            const store = this.$store.gappStudio;
            if (store.dirtyModelIds.length > 0) {
                this.selectedBatchModelIds = [...store.dirtyModelIds];
                this.exportAfterGenerate = true;
            } else if (store.selectedModelId) {
                this.selectedBatchModelIds = [Number(store.selectedModelId)];
                this.exportAfterGenerate = false;
            } else {
                this.selectedBatchModelIds = [];
            }
            if (window.Alpine?.store('activeUi')) {
                window.Alpine.store('activeUi').openModal('gapp-studio-batch-modal');
            }
        },

        closeBatchModal() {
            if (window.Alpine?.store('activeUi')) {
                window.Alpine.store('activeUi').closeModal('gapp-studio-batch-modal');
            }
        },

        selectBatchPreset(preset) {
            const store = this.$store.gappStudio;
            if (preset === 'dirty') {
                this.selectedBatchModelIds = [...store.dirtyModelIds];
                this.exportAfterGenerate = true;
            } else if (preset === 'crud') {
                const cruds = [];
                for (const pkg of store.catalog || []) {
                    for (const m of pkg.models || []) {
                        if (m.generation_mode === 'full_crud' || m.generation_mode === 'embedded_crud') cruds.push(Number(m.id));
                    }
                }
                this.selectedBatchModelIds = cruds;
            } else {
                this.selectedBatchModelIds = [];
            }
        },

        toggleBatchModel(modelId) {
            const id = Number(modelId);
            this.selectedBatchModelIds = this.selectedBatchModelIds.includes(id)
                ? this.selectedBatchModelIds.filter((x) => x !== id)
                : [...this.selectedBatchModelIds, id];
        },

        async runBatchGenerate() {
            const store = this.$store.gappStudio;
            if (!store.canExecuteCli || store.cliRunning || this.selectedBatchModelIds.length === 0) return;
            this.closeBatchModal();

            store.cliRunning = true;
            store.consoleOpen = true;
            store.appendLog(`$ batch make:crud (${this.selectedBatchModelIds.length} entités)${this.exportAfterGenerate ? ' + sync' : ''}`);

            try {
                const res = await HttpClient.request(store.urls.runBatch, {
                    method: 'POST',
                    body: JSON.stringify({ e_model_ids: this.selectedBatchModelIds, sync_before: this.exportAfterGenerate }),
                });
                const result = res?.result || {};
                if (result.output) store.appendLog(result.output);
                if (res?.success) store.clearDirtyModels(this.selectedBatchModelIds);
                await store.reloadWorkspace();
                res?.success ? Notifier.success(res?.message || 'Génération par lot terminée.') : Notifier.warning(res?.message || 'Génération par lot avec erreurs.');
            } catch (e) {
                store.appendLog(`[FAIL] ${e.message || 'Erreur batch CLI.'}`);
                Notifier.error(e.message || 'Échec de la génération par lot.');
            } finally {
                store.cliRunning = false;
            }
        },

        setConsoleHeight(px) {
            const store = this.$store.gappStudio;
            store.consoleHeight = Math.max(120, Math.min(620, Number(px)));
            store.consoleOpen = true;
            try { localStorage.setItem('gapp_studio_console_height', String(store.consoleHeight)); } catch (e) {}
        },

        startConsoleResize(event) {
            const store = this.$store.gappStudio;
            this._resizingConsole = true;
            const startY = event.clientY;
            const startH = store.consoleHeight;

            const onMove = (ev) => {
                if (!this._resizingConsole) return;
                const maxH = Math.floor(window.innerHeight * 0.65);
                store.consoleHeight = Math.max(120, Math.min(maxH, startH + (startY - ev.clientY)));
            };
            const onUp = () => {
                this._resizingConsole = false;
                window.removeEventListener('mousemove', onMove);
                window.removeEventListener('mouseup', onUp);
                try { localStorage.setItem('gapp_studio_console_height', String(store.consoleHeight)); } catch (e) {}
            };
            window.addEventListener('mousemove', onMove);
            window.addEventListener('mouseup', onUp);
        },
    };
}
