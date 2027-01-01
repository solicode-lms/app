@php
    $rtChatService = app(\Modules\PkgRealisationTache\Services\CommentaireRealisationTacheService::class);
    $rtTachesMeta = $tachesMeta ?? [];
    if (empty($rtTachesMeta) && !empty($taches)) {
        $rtTachesMeta = collect($taches)->mapWithKeys(static fn ($t) => [
            (string) $t->id => [
                'is_live_coding_task' => (bool) ($t->is_live_coding_task ?? false),
                'phase_code' => $t->phaseEvaluation?->code,
                'note' => $t->note !== null ? (float) $t->note : null,
                'formateur_id' => $t->projet?->formateur_id ? (int) $t->projet->formateur_id : null,
            ],
        ])->all();
    }
    $rtEtatsByFormateur = $etatsByFormateur
        ?? app(\Modules\PkgRealisationTache\Services\RealisationTacheService::class)->loadEtatsByFormateur();
    $rtActiveFormateurId = auth()->user()?->formateur?->id
        ? (int) auth()->user()->formateur->id
        : null;
    $rtCanSendBulkMessage = $rtChatService->canSendBulkMessage(auth()->user(), true);

    $rtEnhancerConfig = [
        'channel' => $channel,
        'channelSlug' => $channelSlug,
        'prefix' => $modalIdPrefix,
        'tachesMeta' => $rtTachesMeta,
        'etatsByFormateur' => $rtEtatsByFormateur,
        'activeFormateurId' => $rtActiveFormateurId,
        'showUrl' => $formModalConfig['urls']['show'] ?? route('realisationTaches.show', ['realisationTache' => ':id']),
        'canSendBulkMessage' => $rtCanSendBulkMessage,
        'bulkMessageIndexUrl' => route('realisationTaches.messages.bulkIndex'),
        'bulkMessageUrl' => route('realisationTaches.messages.bulkStore'),
        'bulkMessageUpdateUrl' => route('realisationTaches.messages.bulkUpdate'),
        'bulkMessageDestroyUrl' => route('realisationTaches.messages.bulkDestroy'),
    ];
@endphp

@once
<script>
window.isRealisationTacheUaTabVisible = function (tachesMeta, tacheId, tabType) {
    const key = tacheId !== undefined && tacheId !== null ? String(tacheId) : '';
    const meta = (key && tachesMeta && typeof tachesMeta === 'object') ? (tachesMeta[key] || null) : null;
    if (!meta) return true;
    const isProjet = meta.phase_code === 'N3';
    const isPrototype = !isProjet && (meta.phase_code === 'N2' || Boolean(meta.is_live_coding_task));
    if (tabType === 'prototype') return isPrototype;
    if (tabType === 'projet') return isProjet;
    return true;
};

window.__rtCreateModalState = function (parentModal, cfg) {
    return {
        channel: cfg.channel || 'realisationTache',
        channelSlug: cfg.channelSlug || 'realisationTache',
        prefix: cfg.prefix || 'realisationTache',
        tachesMeta: cfg.tachesMeta || {},
        etatsByFormateur: cfg.etatsByFormateur || {},
        activeFormateurId: cfg.activeFormateurId ? String(cfg.activeFormateurId) : null,
        showUrl: cfg.showUrl || '',
        canSendBulkMessage: Boolean(cfg.canSendBulkMessage),
        bulkMessageIndexUrl: cfg.bulkMessageIndexUrl || '',
        bulkMessageUrl: cfg.bulkMessageUrl || '',
        bulkMessageUpdateUrl: cfg.bulkMessageUpdateUrl || '',
        bulkMessageDestroyUrl: cfg.bulkMessageDestroyUrl || '',
        itemsCache: {},
        cacheVersion: 0,
        bulkFormateurIds: [],
        bulkHasMultipleFormateurs: false,
        bulkSelectionVersion: 0,
        bulkRecipients: [],
        bulkMessageDraft: '',
        bulkMessageSetRevision: false,
        bulkMessageSending: false,
        bulkMessagesLoading: false,
        bulkMessageError: '',
        bulkEditingIndex: null,
        bulkSentMessages: [],
        autoSaving: false,
        autoSavedLabel: '',
        _autoSaveReady: false,
        _autoSaveTimer: null,
        _autoSaveArmTimer: null,
        _lastSavedSnapshot: '',
        _fetchingIds: {},
        _currentMode: 'create',
        _currentEntityId: null,
        _currentTacheId: '',
        _lastFilterSig: '',
        _optionsTimer: null,
        _parentModal: parentModal,
        _initialized: false,

        get parentModal() {
            return this._parentModal;
        },

        buildEditableSnapshot(formObj) {
            if (!formObj || typeof formObj !== 'object') return '';
            return JSON.stringify({
                etat_realisation_tache_id: formObj.etat_realisation_tache_id !== null && formObj.etat_realisation_tache_id !== undefined
                    ? String(formObj.etat_realisation_tache_id)
                    : '',
                note: formObj.note !== null && formObj.note !== undefined ? String(formObj.note) : '',
                is_live_coding: Boolean(formObj.is_live_coding),
                is_rattrapage: Boolean(formObj.is_rattrapage),
                remarque_evaluateur: formObj.remarque_evaluateur !== null && formObj.remarque_evaluateur !== undefined
                    ? String(formObj.remarque_evaluateur)
                    : '',
            });
        },

        cancelPendingAutoSave() {
            clearTimeout(this._autoSaveTimer);
            clearTimeout(this._autoSaveArmTimer);
            this._autoSaveTimer = null;
            this._autoSaveArmTimer = null;
        },

        armAutoSave(delayMs = 150) {
            clearTimeout(this._autoSaveArmTimer);
            this._autoSaveArmTimer = setTimeout(() => {
                const parent = this.parentModal;
                if (!parent || !parent.isOpen || parent.mode !== 'edit' || Number(parent.entityId) !== Number(this._currentEntityId)) {
                    return;
                }
                this._lastSavedSnapshot = this.buildEditableSnapshot(parent.form);
                this._autoSaveReady = true;
            }, delayMs);
        },

        scheduleAutoSave() {
            clearTimeout(this._autoSaveTimer);
            this.autoSavedLabel = '';
            this._autoSaveTimer = setTimeout(() => {
                this.performAutoSave();
            }, 350);
        },

        async performAutoSave() {
            const parent = this.parentModal;
            if (!parent || !parent.isOpen || parent.mode !== 'edit' || !parent.entityId || parent.submitting || this.autoSaving) {
                return;
            }
            const updateUrl = parent.urls?.update;
            if (!updateUrl || !window.GappUI?.HttpClient) return;

            const currentSnap = this.buildEditableSnapshot(parent.form);
            if (currentSnap === this._lastSavedSnapshot) {
                return;
            }

            this.autoSaving = true;
            parent.errors = {};
            parent.generalError = '';

            try {
                const response = await window.GappUI.HttpClient.put(
                    updateUrl.replace(':id', String(parent.entityId)),
                    { ...parent.form }
                );
                const savedItem = response?.item || null;
                if (savedItem && savedItem.id) {
                    this.itemsCache[String(savedItem.id)] = savedItem;
                    this.cacheVersion++;
                }
                this._lastSavedSnapshot = this.buildEditableSnapshot(savedItem || parent.form);
                this.autoSavedLabel = '{{ __("Enregistré automatiquement") }}';

                window.dispatchEvent(new CustomEvent('gapp:saved', {
                    detail: {
                        entity: parent.entity,
                        channel: parent.channel,
                        item: savedItem,
                        mode: 'edit',
                        traitement_token: response?.traitement_token || null,
                    },
                }));
            } catch (error) {
                if (error?.isValidation && error.errors) {
                    parent.errors = error.errors;
                } else {
                    parent.generalError = error?.message || 'Erreur lors de l’enregistrement automatique.';
                    window.GappUI?.Notifier?.error(parent.generalError);
                }
            } finally {
                this.autoSaving = false;
            }
        },

        bindEvents() {
            if (this._initialized) return;
            this._initialized = true;

            if (this.parentModal && !this.parentModal.__rtWrapped) {
                this.parentModal.__rtWrapped = true;
                const origSubmit = typeof this.parentModal.submit === 'function'
                    ? this.parentModal.submit.bind(this.parentModal)
                    : null;
                const origClose = typeof this.parentModal.close === 'function'
                    ? this.parentModal.close.bind(this.parentModal)
                    : null;
                if (origSubmit) {
                    this.parentModal.submit = (...args) => {
                        this.cancelPendingAutoSave();
                        return origSubmit(...args);
                    };
                }
                if (origClose) {
                    this.parentModal.close = (...args) => {
                        this.cancelPendingAutoSave();
                        return origClose(...args);
                    };
                }
            }

            const isForCurrentChannel = (detail) => {
                if (detail.entity && detail.entity !== 'realisationTache') return false;
                const parentChannel = this.parentModal?.channel;
                if (detail.channel && parentChannel && detail.channel !== parentChannel) return false;
                return true;
            };

            window.addEventListener('gapp:open-edit', (event) => {
                const detail = event.detail || {};
                if (!isForCurrentChannel(detail)) return;
                this.cancelPendingAutoSave();
                this._autoSaveReady = false;
                this.autoSaving = false;
                this.autoSavedLabel = '';
                this._lastSavedSnapshot = '';
                this.bulkFormateurIds = [];
                this.bulkHasMultipleFormateurs = false;
                this._currentMode = 'edit';
                this._currentEntityId = detail.item?.id || detail.id || null;
                this._currentTacheId = String(detail.item?.tache_id || '');
                if (detail.item && detail.item.id) {
                    this.itemsCache[String(detail.item.id)] = detail.item;
                    this.cacheVersion++;
                }
            });

            window.addEventListener('gapp:parent-note-synced', (event) => {
                const detail = event.detail || {};
                const parentChannel = this.parentModal?.channel;
                if (detail.channel && parentChannel && detail.channel !== parentChannel) return;
                const rtId = Number(detail.id || this._currentEntityId || 0);
                if (!rtId || !this.showUrl || !window.GappUI?.HttpClient) return;
                window.GappUI.HttpClient.get(this.showUrl.replace(':id', String(rtId)))
                    .then((payload) => {
                        const loaded = payload?.item || payload;
                        if (loaded && loaded.id) {
                            this.itemsCache[String(loaded.id)] = loaded;
                            this.cacheVersion++;
                            if (this.parentModal && Number(this.parentModal.entityId) === Number(loaded.id)) {
                                this.parentModal.form.note = loaded.note ?? '';
                                this._lastSavedSnapshot = this.buildEditableSnapshot(this.parentModal.form);
                            }
                            const crudEl = document.getElementById(this.channelSlug + '-crud');
                            const grid = (crudEl && window.Alpine) ? window.Alpine.$data(crudEl) : null;
                            if (grid && typeof grid.fetchItems === 'function') {
                                grid.lastVersion = null;
                                grid.fetchItems(false, { silent: true }).catch(() => {});
                            }
                        }
                    })
                    .catch(() => {});
            });

            window.addEventListener('gapp:open-create', (event) => {
                const detail = event.detail || {};
                if (!isForCurrentChannel(detail)) return;
                this.cancelPendingAutoSave();
                this._autoSaveReady = false;
                this._lastFilterSig = '';
                this._currentMode = 'create';
                this._currentEntityId = null;
                this._currentTacheId = '';
                this.bulkFormateurIds = [];
                this.bulkHasMultipleFormateurs = false;
            });

            window.addEventListener('gapp:open-bulk-edit', (event) => {
                const detail = event.detail || {};
                if (!isForCurrentChannel(detail)) return;
                this.cancelPendingAutoSave();
                this._autoSaveReady = false;
                this._lastFilterSig = '';
                this._currentMode = 'bulk';
                this._currentEntityId = null;
                this._currentTacheId = '';

                const rawItems = Array.isArray(detail.items) ? detail.items : [];
                rawItems.forEach((it) => {
                    if (it && it.id !== undefined && it.id !== null) {
                        this.itemsCache[String(it.id)] = it;
                    }
                });
                if (rawItems.length > 0) {
                    this.cacheVersion++;
                }

                this.bulkFormateurIds = this.resolveBulkFormateurIds(detail.ids || [], rawItems);
                this.bulkHasMultipleFormateurs = this.bulkFormateurIds.length > 1;
                this.bulkRecipients = this.resolveBulkRecipients(detail.ids || [], rawItems);
                this.bulkMessageDraft = '';
                this.bulkMessageSetRevision = false;
                this.bulkMessageError = '';
                this.bulkEditingIndex = null;
                this.bulkSentMessages = [];
                this.bulkSelectionVersion++;
                this.loadBulkMessages(detail.ids || []);
            });

            window.addEventListener('realisation-tache:chat-revision-applied', (event) => {
                const detail = event.detail || {};
                const targetId = Number(detail.id || detail.item?.id || 0);
                if (!targetId || Number(this._currentEntityId || 0) !== targetId) {
                    return;
                }
                this.cancelPendingAutoSave();
                this._autoSaveReady = false;

                if (detail.item && detail.item.id) {
                    this.itemsCache[String(detail.item.id)] = detail.item;
                    this.cacheVersion++;
                }

                const nextEtatId = detail.etat_realisation_tache_id ?? detail.item?.etat_realisation_tache_id;
                const parent = this.parentModal;
                if (parent && parent.mode === 'edit' && nextEtatId) {
                    parent.form.etat_realisation_tache_id = Number(nextEtatId);
                    if (parent.initialForm && typeof parent.initialForm === 'object') {
                        parent.initialForm.etat_realisation_tache_id = Number(nextEtatId);
                    }
                    const etatSelect = document.getElementById(this.prefix + '_etat_realisation_tache_id');
                    const formEl = etatSelect?.closest('form') || parent.$el;
                    if (formEl && window.GappUI?.Select2Adapter) {
                        window.GappUI.Select2Adapter.syncFromForm(formEl, parent.form, 'select.select2:not([data-gapp-filter])');
                    }
                    this._lastFilterSig = '';
                    this._lastSavedSnapshot = this.buildEditableSnapshot(parent.form);
                    this.autoSavedLabel = '{{ __("État passé en Révision nécessaire") }}';
                    this.armAutoSave(180);
                }
            });
        },

        resolveBulkRecipients(ids = [], items = []) {
            const names = [];
            const seen = new Set();
            const byId = new Map();
            (Array.isArray(items) ? items : []).forEach((it) => {
                if (it && it.id !== undefined && it.id !== null) {
                    byId.set(String(it.id), it);
                }
            });
            const sourceIds = (Array.isArray(ids) && ids.length > 0)
                ? ids.map(String)
                : Array.from(byId.keys());

            sourceIds.forEach((idKey) => {
                const item = byId.get(idKey) || this.itemsCache[idKey] || null;
                const appKey = item?.apprenant_id ? String(item.apprenant_id) : (item?.apprenant_nom || '');
                const label = (item?.apprenant_nom || '').trim();
                if (label && label !== '—' && !seen.has(appKey || label)) {
                    seen.add(appKey || label);
                    names.push(label);
                }
            });

            return names;
        },

        bulkTaskCount() {
            const ids = this.parentModal?.bulkIds;
            return Array.isArray(ids) ? ids.length : 0;
        },

        canBulkMessageSelection() {
            if (!this.canSendBulkMessage || !this.activeFormateurId) {
                return false;
            }
            if (this.bulkFormateurIds.length === 0) {
                return this.bulkTaskCount() > 0;
            }
            return this.bulkFormateurIds.every((fId) => String(fId) === String(this.activeFormateurId));
        },

        async loadBulkMessages(ids = []) {
            if (!this.canSendBulkMessage || !this.bulkMessageIndexUrl || !Array.isArray(ids) || ids.length === 0) {
                return;
            }
            if (!this.canBulkMessageSelection()) {
                return;
            }
            this.bulkMessagesLoading = true;
            this.bulkMessageError = '';
            try {
                const res = await window.GappUI.HttpClient.post(this.bulkMessageIndexUrl, {
                    realisationTache_ids: ids,
                });
                const rows = Array.isArray(res?.data) ? res.data : [];
                this.bulkSentMessages = rows.map((row) => ({
                    message_ids: Array.isArray(row.message_ids) ? row.message_ids : [],
                    commentaire: String(row.commentaire || ''),
                    summary: `${Number(row.sent_tasks_count || 0)} tâche(s) · ${Number(row.recipients_count || 0)} apprenant(s)`,
                    time_label: String(row.time_label || ''),
                    is_edited: Boolean(row.is_edited),
                    deleting: false,
                }));
            } catch (_) {
                // Silencieux : ne bloque pas l'édition en masse si aucun message commun
            } finally {
                this.bulkMessagesLoading = false;
            }
        },

        startEditBulkMessage(idx, inputEl = null) {
            const target = this.bulkSentMessages[idx];
            if (!target || !Array.isArray(target.message_ids) || target.message_ids.length === 0) {
                return;
            }
            this.bulkEditingIndex = idx;
            this.bulkMessageDraft = target.commentaire || '';
            this.bulkMessageError = '';
            setTimeout(() => {
                inputEl?.focus?.();
            }, 0);
        },

        cancelEditBulkMessage() {
            this.bulkEditingIndex = null;
            this.bulkMessageDraft = '';
            this.bulkMessageError = '';
        },

        async submitBulkMessage() {
            if (this.bulkEditingIndex !== null) {
                await this.updateBulkMessage();
            } else {
                await this.sendBulkMessage();
            }
        },

        async sendBulkMessage() {
            const parent = this.parentModal;
            const ids = Array.isArray(parent?.bulkIds) ? parent.bulkIds : [];
            const commentaire = (this.bulkMessageDraft || '').trim();

            if (!this.canBulkMessageSelection() || !this.bulkMessageUrl || this.bulkMessageSending || ids.length === 0 || commentaire === '') {
                return;
            }

            this.bulkMessageSending = true;
            this.bulkMessageError = '';

            try {
                const response = await window.GappUI.HttpClient.post(this.bulkMessageUrl, {
                    realisationTache_ids: ids,
                    commentaire,
                    set_revision_necessaire: Boolean(this.bulkMessageSetRevision),
                });

                this.bulkMessageDraft = '';
                const sentTasks = Number(response?.sent_tasks_count ?? ids.length);
                const sentLearners = Number(response?.recipients_count ?? this.bulkRecipients.length);
                const revCount = Number(response?.revision_applied_count ?? 0);
                const summary = revCount > 0
                    ? `${sentTasks} tâche(s) · ${sentLearners} apprenant(s) · ${revCount} en révision`
                    : `${sentTasks} tâche(s) · ${sentLearners} apprenant(s)`;

                this.bulkSentMessages.push({
                    message_ids: Array.isArray(response?.message_ids) ? response.message_ids : [],
                    commentaire,
                    summary,
                    time_label: response?.data?.time_label || '',
                    is_edited: false,
                    deleting: false,
                });

                window.GappUI?.Notifier?.success(response?.message || '{{ __("Message envoyé aux apprenants sélectionnés.") }}');

                if (revCount > 0) {
                    window.dispatchEvent(new CustomEvent('gapp:saved', {
                        detail: {
                            entity: parent.entity,
                            channel: parent.channel,
                            item: null,
                            mode: 'bulk',
                        },
                    }));
                }
            } catch (error) {
                this.bulkMessageError = error?.isValidation
                    ? (Object.values(error.errors || {}).flat()[0] || error.message || 'Erreur de validation.')
                    : (error?.message || '{{ __("Erreur lors de l’envoi du message.") }}');
                window.GappUI?.Notifier?.error(this.bulkMessageError);
            } finally {
                this.bulkMessageSending = false;
            }
        },

        async updateBulkMessage() {
            const idx = this.bulkEditingIndex;
            const target = idx !== null ? this.bulkSentMessages[idx] : null;
            const commentaire = (this.bulkMessageDraft || '').trim();

            if (!target || !Array.isArray(target.message_ids) || target.message_ids.length === 0 || !this.bulkMessageUpdateUrl || this.bulkMessageSending || commentaire === '') {
                return;
            }

            this.bulkMessageSending = true;
            this.bulkMessageError = '';

            try {
                const response = await window.GappUI.HttpClient.patch(this.bulkMessageUpdateUrl, {
                    message_ids: target.message_ids,
                    commentaire,
                });

                target.commentaire = response?.commentaire || commentaire;
                target.is_edited = true;
                if (response?.time_label) {
                    target.time_label = response.time_label;
                }
                this.bulkEditingIndex = null;
                this.bulkMessageDraft = '';

                window.GappUI?.Notifier?.success(response?.message || '{{ __("Message modifié sur toutes les tâches.") }}');
            } catch (error) {
                this.bulkMessageError = error?.isValidation
                    ? (Object.values(error.errors || {}).flat()[0] || error.message || 'Erreur de validation.')
                    : (error?.message || '{{ __("Erreur lors de la modification du message.") }}');
                window.GappUI?.Notifier?.error(this.bulkMessageError);
            } finally {
                this.bulkMessageSending = false;
            }
        },

        async deleteBulkMessage(idx) {
            const target = this.bulkSentMessages[idx];
            if (!target || !Array.isArray(target.message_ids) || target.message_ids.length === 0 || !this.bulkMessageDestroyUrl || target.deleting) {
                return;
            }

            const confirmed = window.GappUI?.Notifier?.confirmDelete
                ? await window.GappUI.Notifier.confirmDelete({
                    title: '{{ __("Supprimer ce message en masse ?") }}',
                    text: '{{ __("Ce message sera supprimé du fil de discussion de toutes les tâches concernées.") }}',
                })
                : window.confirm('{{ __("Supprimer ce message sur toutes les tâches concernées ?") }}');

            if (!confirmed) {
                return;
            }

            target.deleting = true;
            this.bulkMessageError = '';

            try {
                const response = await window.GappUI.HttpClient.delete(this.bulkMessageDestroyUrl, {
                    message_ids: target.message_ids,
                });

                if (this.bulkEditingIndex === idx) {
                    this.cancelEditBulkMessage();
                } else if (this.bulkEditingIndex !== null && this.bulkEditingIndex > idx) {
                    this.bulkEditingIndex--;
                }
                this.bulkSentMessages.splice(idx, 1);

                window.GappUI?.Notifier?.success(response?.message || '{{ __("Message supprimé sur toutes les tâches.") }}');
            } catch (error) {
                target.deleting = false;
                this.bulkMessageError = error?.message || '{{ __("Erreur lors de la suppression du message.") }}';
                window.GappUI?.Notifier?.error(this.bulkMessageError);
            }
        },

        resolveBulkFormateurIds(ids = [], items = []) {
            const found = new Set();
            const byId = new Map();
            (Array.isArray(items) ? items : []).forEach((it) => {
                if (it && it.id !== undefined && it.id !== null) {
                    byId.set(String(it.id), it);
                }
            });
            const sourceIds = (Array.isArray(ids) && ids.length > 0)
                ? ids.map(String)
                : Array.from(byId.keys());

            sourceIds.forEach((idKey) => {
                const item = byId.get(idKey) || this.itemsCache[idKey] || null;
                const tacheId = item?.tache_id ? String(item.tache_id) : '';
                const fId = item?.formateur_id ?? this.tachesMeta[tacheId]?.formateur_id ?? null;
                if (fId) {
                    found.add(String(fId));
                }
            });

            return Array.from(found);
        },

        resolveTargetFormateurIdForBulk(formTacheId) {
            const tacheFormateurId = formTacheId ? (this.tachesMeta[String(formTacheId)]?.formateur_id ?? null) : null;
            if (this.bulkFormateurIds.length === 1) {
                return this.bulkFormateurIds[0];
            }
            if (this.bulkFormateurIds.length > 1) {
                if (this.activeFormateurId && this.bulkFormateurIds.includes(this.activeFormateurId)) {
                    return this.activeFormateurId;
                }
                return this.bulkFormateurIds[0];
            }
            if (tacheFormateurId) {
                return String(tacheFormateurId);
            }
            if (this.activeFormateurId) {
                return this.activeFormateurId;
            }
            return null;
        },

        syncState(isOpen, mode, entityId, formTacheId, formEtatId, formNote, formIsLiveCoding, formIsRattrapage, formRemarqueEvaluateur) {
            void this.bulkSelectionVersion;
            const entityChanged = Number(entityId || 0) !== Number(this._currentEntityId || 0) || mode !== this._currentMode;
            this._currentMode = mode || 'create';
            this._currentEntityId = entityId || null;
            this._currentTacheId = String(formTacheId || '');

            if (!isOpen) {
                this.cancelPendingAutoSave();
                this._autoSaveReady = false;
                this.autoSaving = false;
                this.autoSavedLabel = '';
                this._lastSavedSnapshot = '';
                this._lastFilterSig = '';
                return;
            }

            if (entityChanged) {
                this.cancelPendingAutoSave();
                this._autoSaveReady = false;
                this.autoSavedLabel = '';
                this._lastSavedSnapshot = '';
            }

            const etatSelect = document.getElementById(this.prefix + '_etat_realisation_tache_id');
            if (!etatSelect || !window.GappUI?.Select2Adapter) {
                return;
            }

            if (mode === 'bulk') {
                const parent = this.parentModal;
                const bulkIds = Array.isArray(parent?.bulkIds) ? parent.bulkIds : [];
                if (this.bulkFormateurIds.length === 0 && bulkIds.length > 0) {
                    const resolvedFromCache = this.resolveBulkFormateurIds(bulkIds, []);
                    if (resolvedFromCache.length > 0) {
                        this.bulkFormateurIds = resolvedFromCache;
                        this.bulkHasMultipleFormateurs = resolvedFromCache.length > 1;
                    } else if (this.showUrl) {
                        const firstId = String(bulkIds[0]);
                        if (!this._fetchingIds[firstId]) {
                            this._fetchingIds[firstId] = true;
                            window.GappUI.HttpClient.get(this.showUrl.replace(':id', firstId))
                                .then((payload) => {
                                    const loaded = payload?.item || payload;
                                    if (loaded && loaded.id) {
                                        this.itemsCache[String(loaded.id)] = loaded;
                                        this.cacheVersion++;
                                        this.bulkFormateurIds = this.resolveBulkFormateurIds(bulkIds, [loaded]);
                                        this.bulkHasMultipleFormateurs = this.bulkFormateurIds.length > 1;
                                        this._lastFilterSig = '';
                                        this.bulkSelectionVersion++;
                                    }
                                })
                                .catch(() => {})
                                .finally(() => {
                                    delete this._fetchingIds[firstId];
                                });
                        }
                    }
                }

                const targetFormateurId = this.resolveTargetFormateurIdForBulk(formTacheId);
                if (targetFormateurId) {
                    this.applyFormateurEtats(etatSelect, targetFormateurId, String(formEtatId || ''), 'bulk');
                    return;
                }

                const restoreSig = 'bulk::all';
                if (this._lastFilterSig !== restoreSig) {
                    this._lastFilterSig = restoreSig;
                    clearTimeout(this._optionsTimer);
                    this._optionsTimer = setTimeout(() => {
                        window.GappUI.Select2Adapter.restoreInitialOptions(etatSelect, String(formEtatId || ''));
                    }, 30);
                }
                return;
            }

            if (mode !== 'edit') {
                const createTacheFormateurId = formTacheId ? (this.tachesMeta[String(formTacheId)]?.formateur_id ?? null) : null;
                const createFormateurId = createTacheFormateurId ? String(createTacheFormateurId) : this.activeFormateurId;
                if (createFormateurId && Array.isArray(this.etatsByFormateur[createFormateurId])) {
                    this.applyFormateurEtats(etatSelect, createFormateurId, String(formEtatId || ''), 'create');
                    return;
                }
                const restoreSig = `${mode}::all`;
                if (this._lastFilterSig !== restoreSig) {
                    this._lastFilterSig = restoreSig;
                    clearTimeout(this._optionsTimer);
                    this._optionsTimer = setTimeout(() => {
                        window.GappUI.Select2Adapter.restoreInitialOptions(etatSelect, String(formEtatId || ''));
                    }, 30);
                }
                return;
            }

            const cached = entityId ? this.itemsCache[String(entityId)] : null;
            const tacheId = String(formTacheId || cached?.tache_id || '');
            const meta = this.tachesMeta[tacheId] || {};
            let formateurId = cached?.formateur_id ?? meta?.formateur_id ?? null;

            if ((!cached || !formateurId) && entityId && this.showUrl && !this._fetchingIds[String(entityId)]) {
                this._fetchingIds[String(entityId)] = true;
                window.GappUI.HttpClient.get(this.showUrl.replace(':id', String(entityId)))
                    .then((payload) => {
                        const loaded = payload?.item || payload;
                        if (loaded && loaded.id) {
                            this.itemsCache[String(loaded.id)] = loaded;
                            this.cacheVersion++;
                            this._lastFilterSig = '';
                            this.applyFormateurEtats(etatSelect, loaded.formateur_id, String(loaded.etat_realisation_tache_id || formEtatId || ''), 'edit');
                            this.armAutoSave(180);
                        }
                    })
                    .catch(() => {})
                    .finally(() => {
                        delete this._fetchingIds[String(entityId)];
                    });
                return;
            }

            this.applyFormateurEtats(etatSelect, formateurId, String(formEtatId || ''), 'edit');

            if (!this._autoSaveReady) {
                this.armAutoSave(180);
            } else {
                const parent = this.parentModal;
                if (parent) {
                    const snap = this.buildEditableSnapshot(parent.form);
                    if (snap !== this._lastSavedSnapshot) {
                        this.scheduleAutoSave();
                    }
                }
            }
        },

        applyFormateurEtats(etatSelect, formateurId, selectedEtatId, modeKey = 'edit') {
            if (!etatSelect || !window.GappUI?.Select2Adapter) return;
            const fKey = formateurId ? String(formateurId) : '';
            const options = fKey && Array.isArray(this.etatsByFormateur[fKey])
                ? this.etatsByFormateur[fKey]
                : null;

            if (!options) return;

            const sig = `${modeKey}::${this._currentEntityId || ''}::${fKey}`;
            if (this._lastFilterSig === sig) return;
            this._lastFilterSig = sig;

            clearTimeout(this._optionsTimer);
            this._optionsTimer = setTimeout(() => {
                window.GappUI.Select2Adapter.updateOptions(etatSelect, options, selectedEtatId);
            }, 30);
        },

        currentCachedItem() {
            void this.cacheVersion;
            const id = this._currentEntityId || this.parentModal?.entityId;
            return id ? (this.itemsCache[String(id)] || null) : null;
        },

        currentMeta() {
            const cached = this.currentCachedItem();
            const tacheId = String(this._currentTacheId || this.parentModal?.form?.tache_id || cached?.tache_id || '');
            return this.tachesMeta[tacheId] || {};
        },

        currentBareme() {
            const cached = this.currentCachedItem();
            const meta = this.currentMeta();
            const raw = cached?.tache_bareme ?? meta?.note ?? null;
            if (raw === null || raw === undefined || raw === '') return null;
            const num = Number(raw);
            return Number.isFinite(num) ? num : null;
        },

        isNotePendingMeta(mode) {
            if ((mode || this._currentMode) !== 'edit') return false;
            if (this.currentCachedItem()) return false;
            return !String(this._currentTacheId || this.parentModal?.form?.tache_id || '');
        },

        hasBareme(mode) {
            if (mode === 'bulk') return true;
            if (mode === 'edit' && (this.hasUaEvaluation() || this.isNotePendingMeta(mode))) return true;
            const bareme = this.currentBareme();
            return bareme !== null && bareme > 0;
        },

        noteHintText() {
            const bareme = this.currentBareme();
            const cached = this.currentCachedItem();
            const baremeText = (bareme !== null && bareme > 0)
                ? 'Barème : 0 à ' + bareme.toFixed(2)
                : '';
            const avgText = (cached?.average_note !== null && cached?.average_note !== undefined)
                ? 'Moyenne : ' + Number(cached.average_note).toFixed(2)
                : '';
            return [baremeText, avgText].filter(Boolean).join(' · ');
        },

        showLiveCodingField(mode) {
            if (mode === 'bulk') return true;
            const cached = this.currentCachedItem();
            const meta = this.currentMeta();
            const flag = cached?.is_live_coding_task ?? meta?.is_live_coding_task;
            if (flag === undefined || flag === null) return true;
            return Boolean(flag);
        },

        isPrototypeEvaluation() {
            const cached = this.currentCachedItem();
            if (cached?.is_prototype_evaluation !== undefined) {
                return Boolean(cached.is_prototype_evaluation);
            }
            const meta = this.currentMeta();
            if (meta?.phase_code === 'N3') return false;
            return meta?.phase_code === 'N2' || Boolean(meta?.is_live_coding_task);
        },

        isProjetEvaluation() {
            const cached = this.currentCachedItem();
            if (cached?.is_projet_evaluation !== undefined) {
                return Boolean(cached.is_projet_evaluation);
            }
            const meta = this.currentMeta();
            return meta?.phase_code === 'N3';
        },

        hasUaEvaluation() {
            const cached = this.currentCachedItem();
            if (cached?.has_ua_evaluation !== undefined) {
                return Boolean(cached.has_ua_evaluation);
            }
            return this.isPrototypeEvaluation() || this.isProjetEvaluation();
        }
    };
};

(function registerRealisationTacheModalsStore() {
    const defineStore = () => {
        if (!window.Alpine) return;
        if (window.Alpine.store('rtModals')) return;
        window.Alpine.store('rtModals', {
            byChannel: {},
            ensure(parentModal, cfg) {
                const key = String(cfg?.channel || parentModal?.channel || 'realisationTache');
                if (!this.byChannel[key]) {
                    this.byChannel[key] = window.Alpine.reactive(window.__rtCreateModalState(parentModal, cfg));
                } else {
                    this.byChannel[key]._parentModal = parentModal;
                    Object.assign(this.byChannel[key], {
                        tachesMeta: cfg.tachesMeta || this.byChannel[key].tachesMeta,
                        etatsByFormateur: cfg.etatsByFormateur || this.byChannel[key].etatsByFormateur,
                        activeFormateurId: cfg.activeFormateurId ? String(cfg.activeFormateurId) : this.byChannel[key].activeFormateurId,
                    });
                }
                this.byChannel[key].bindEvents();
                return this.byChannel[key];
            },
            get(ch) {
                return this.byChannel[String(ch || 'realisationTache')] || null;
            },
            hasBareme(ch, mode) {
                const st = this.get(ch);
                return st ? st.hasBareme(mode) : true;
            },
            showLiveCoding(ch, mode) {
                const st = this.get(ch);
                return st ? st.showLiveCodingField(mode) : true;
            },
            hasUaEvaluation(ch, mode) {
                if (mode && mode !== 'edit') return false;
                const st = this.get(ch);
                return st ? st.hasUaEvaluation() : false;
            },
            isNotePendingMeta(ch, mode) {
                const st = this.get(ch);
                return st ? st.isNotePendingMeta(mode) : false;
            },
            isPrototypeEvaluation(ch) {
                const st = this.get(ch);
                return st ? st.isPrototypeEvaluation() : false;
            },
            currentBareme(ch) {
                const st = this.get(ch);
                return st ? st.currentBareme() : null;
            },
            noteHintText(ch) {
                const st = this.get(ch);
                return st ? st.noteHintText() : '';
            },
        });
    };
    if (window.Alpine) defineStore();
    document.addEventListener('alpine:init', defineStore);
})();
</script>
@endonce

<div class="hidden"
     x-init="$store.rtModals?.ensure($data, @js($rtEnhancerConfig))"
     x-effect="$store.rtModals?.get(channel)?.syncState(isOpen, mode, entityId, form.tache_id, form.etat_realisation_tache_id, form.note, form.is_live_coding, form.is_rattrapage, form.remarque_evaluateur)"></div>

<div class="flex flex-wrap items-center justify-between gap-2 text-xs"
     x-show="mode === 'edit' && ($store.rtModals?.get(channel)?.autoSaving || $store.rtModals?.get(channel)?.autoSavedLabel)"
     x-cloak>
    <span x-show="$store.rtModals?.get(channel)?.autoSaving" style="color: var(--aui-text-muted);">
        <i class="fas fa-spinner fa-spin mr-1" style="color: var(--aui-brand);"></i>{{ __('Enregistrement automatique...') }}
    </span>
    <span x-show="!$store.rtModals?.get(channel)?.autoSaving && $store.rtModals?.get(channel)?.autoSavedLabel"
          style="color: var(--aui-status-success-text);">
        <i class="fas fa-check-circle mr-1"></i>
        <span x-text="$store.rtModals?.get(channel)?.autoSavedLabel || ''"></span>
    </span>
</div>
