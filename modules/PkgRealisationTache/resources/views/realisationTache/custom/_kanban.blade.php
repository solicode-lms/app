@php
    $channelSlug = $channelSlug ?? 'realisationTache';
    $workflowsPayload = ($workflowTachesList ?? collect())->map(static function ($wf) {
        return [
            'id' => (int) $wf->id,
            'code' => (string) $wf->code,
            'titre' => (string) ($wf->titre ?? $wf->code),
            'color' => $wf->sysColor?->hex ?? '#6c757d',
            'is_editable_only_by_formateur' => (bool) ($wf->is_editable_only_by_formateur ?? false),
        ];
    })->values()->all();

    $user = auth()->user();
    $isPrivilegedKanban = !$user || $user->hasAnyRole([
        \Modules\PkgAutorisation\Models\Role::ADMIN_ROLE,
        'root',
        \Modules\PkgAutorisation\Models\Role::FORMATEUR_ROLE,
        \Modules\PkgAutorisation\Models\Role::ADMIN_FORMATEUR_ROLE,
    ]);

    $kanbanConfig = [
        'workflows' => $workflowsPayload,
        'etatsByFormateur' => $etatsByFormateurAndWorkflow ?? ['__default__' => []],
        'isPrivileged' => $isPrivilegedKanban,
    ];
@endphp

<div id="{{ $channelSlug }}-kanban-container"
     class="p-3 bg-light"
     x-data="realisationTacheKanban(@js($kanbanConfig))">
    {{-- Barre d'outils Kanban --}}
    <div class="d-flex flex-wrap align-items-center justify-content-between mb-3 pb-2 border-bottom">
        <div class="small text-muted">
            <i class="fas fa-columns text-info mr-1"></i>
            <strong x-text="grid ? grid.items.length : 0"></strong> {{ __('tâche(s) affichée(s)') }}
            <span class="mx-1">·</span>
            <span x-text="visibleWorkflows().length"></span> {{ __('colonne(s)') }}
        </div>

        <div class="custom-control custom-switch">
            <input type="checkbox"
                   class="custom-control-input"
                   id="{{ $channelSlug }}-kanban-hide-empty"
                   x-model="hideEmptyColumns">
            <label class="custom-control-label small text-muted" for="{{ $channelSlug }}-kanban-hide-empty" style="cursor: pointer;">
                {{ __('Masquer les colonnes vides') }}
            </label>
        </div>
    </div>

    {{-- État vide global --}}
    <template x-if="grid && !grid.loading && grid.items.length === 0">
        <div class="text-center py-5 text-muted bg-white border rounded">
            <i class="fas fa-inbox fa-2x d-block mb-2"></i>
            <span>{{ __('Aucun enregistrement trouvé.') }}</span>
            <template x-if="grid.hasActiveFilters">
                <div class="mt-2">
                    <button type="button" class="btn btn-xs btn-outline-info" @click="grid.resetFilters()">
                        <i class="fas fa-undo mr-1"></i>{{ __('Réinitialiser les filtres') }}
                    </button>
                </div>
            </template>
        </div>
    </template>

    {{-- Tableau horizontal de colonnes WorkflowTache --}}
    <div class="d-flex flex-nowrap overflow-auto pb-2" style="gap: 0.75rem;" x-show="grid && grid.items.length > 0">
        <template x-for="wf in visibleWorkflows()" :key="wf.id">
            <div class="card mb-0 flex-shrink-0 shadow-sm"
                 style="width: 300px; min-width: 280px; max-height: 75vh; display: flex; flex-direction: column;"
                 :style="'border-top: 3px solid ' + (wf.color || '#6c757d') + ';'"
                 :class="{ 'border border-info bg-white': Number(dragOverWorkflowId) === Number(wf.id) }"
                 @dragover.prevent="onDragOver($event, wf.id)"
                 @dragleave="onDragLeave(wf.id)"
                 @drop.prevent="onDrop($event, wf.id)">

                {{-- En-tête colonne --}}
                <div class="card-header py-2 px-3 bg-white d-flex align-items-center justify-content-between">
                    <div class="d-flex align-items-center text-truncate pr-2">
                        <span class="rounded-circle mr-2 flex-shrink-0"
                              style="width: 10px; height: 10px; display: inline-block;"
                              :style="'background-color: ' + (wf.color || '#6c757d')"></span>
                        <strong class="small text-truncate" x-text="wf.titre" :title="wf.titre"></strong>
                    </div>
                    <span class="badge badge-pill badge-light border"
                          x-text="cardsForWorkflow(wf.id).length"></span>
                </div>

                {{-- Liste des cartes de la colonne --}}
                <div class="card-body p-2 overflow-auto" style="background-color: #f8f9fa; flex: 1 1 auto;">
                    <template x-if="cardsForWorkflow(wf.id).length === 0">
                        <div class="text-center text-muted small py-4 border border-dashed rounded bg-white">
                            {{ __('Aucune tâche') }}
                        </div>
                    </template>

                    <template x-for="item in cardsForWorkflow(wf.id)" :key="item.id">
                        <div class="card mb-2 shadow-sm gapp-kanban-card"
                             :data-kanban-card-id="item.id"
                             :draggable="canTransitionCard(item) && Number(updatingCardId) !== Number(item.id)"
                             :style="item.equipe_color ? ('border-left: 3px solid ' + item.equipe_color + ';') : ''"
                             :class="{
                                 'opacity-50': Number(draggedItemId) === Number(item.id) || Number(updatingCardId) === Number(item.id),
                                 'cursor-grab': canTransitionCard(item)
                             }"
                             @dragstart="onDragStart($event, item)"
                             @dragend="onDragEnd()">
                            <div class="card-body p-2">
                                {{-- Alerte inactivité si active --}}
                                <template x-if="item.inactivite_info">
                                    <div class="badge badge-danger d-block text-left mb-1 text-truncate"
                                         :title="item.inactivite_info.dernier_changement || ''">
                                        <i class="fas fa-user-clock mr-1"></i>
                                        <span x-text="'Inactif : ' + (item.inactivite_info.duree_formatee || '')"></span>
                                    </div>
                                </template>

                                {{-- Titre tâche + lien tuto externe --}}
                                <div class="d-flex align-items-start justify-content-between mb-1">
                                    <a href="#"
                                       class="font-weight-bold text-dark small"
                                       style="line-height: 1.25;"
                                       @click.prevent="grid.openShow(item)"
                                       x-text="item.tache_display_title || item.tache_titre || '—'"></a>
                                    <template x-if="item.chapitre_url">
                                        <a :href="item.chapitre_url"
                                           target="_blank"
                                           rel="noopener"
                                           class="text-info ml-1 flex-shrink-0"
                                           title="{{ __('Consulter le chapitre') }}">
                                            <i class="fas fa-external-link-alt fa-xs"></i>
                                        </a>
                                    </template>
                                </div>

                                {{-- Apprenant & Projet --}}
                                <div class="small text-muted mb-1 text-truncate" :title="item.apprenant_nom">
                                    <i class="fas fa-user fa-xs mr-1"></i>
                                    <span x-text="item.apprenant_nom || '—'"></span>
                                </div>
                                <div class="small text-muted mb-2 text-truncate" :title="item.projet_titre">
                                    <i class="fas fa-project-diagram fa-xs mr-1"></i>
                                    <span x-text="item.projet_titre || '—'"></span>
                                </div>

                                {{-- Badges métier (Note, Livrables, Live Coding, Révisions, Équipes) --}}
                                <div class="d-flex flex-wrap align-items-center mb-2" style="gap: 4px;">
                                    <template x-if="item.note !== null && item.note !== undefined">
                                        <span class="badge badge-info" title="{{ __('Note / Barème') }}">
                                            <i class="fas fa-star fa-xs mr-1"></i>
                                            <span x-text="item.note + (item.tache_bareme !== null ? (' / ' + item.tache_bareme) : (item.bareme_total_notes ? (' / ' + item.bareme_total_notes) : ''))"></span>
                                        </span>
                                    </template>

                                    <span class="badge"
                                          :class="(item.livrables_manquants_count > 0) ? 'badge-warning' : 'badge-light border'"
                                          title="{{ __('Livrables') }}">
                                        <i class="fas fa-file-alt fa-xs mr-1"></i>
                                        <span x-text="item.nombre_livrables + (item.livrables_attendus_count > 0 ? (' / ' + item.livrables_attendus_count) : '')"></span>
                                    </span>

                                    <template x-if="item.is_live_coding">
                                        <span class="badge badge-success" title="{{ __('Démonstrateur Live Coding') }}">
                                            <i class="fas fa-video fa-xs mr-1"></i> LC
                                        </span>
                                    </template>

                                    <template x-if="item.cache_nombre_revisions > 0">
                                        <span class="badge badge-warning" title="{{ __('Nombre de révisions') }}">
                                            <i class="fas fa-redo fa-xs mr-1"></i>
                                            <span x-text="item.cache_nombre_revisions"></span>
                                        </span>
                                    </template>

                                    <template x-for="eq in (item.equipes_apprenant || [])" :key="eq.id">
                                        <span class="badge text-white"
                                              :style="'background-color: ' + (eq.color || '#6c757d')"
                                              x-text="eq.nom"></span>
                                    </template>
                                </div>

                                {{-- Sélecteur rapide de changement d'état (fallback clavier/mobile + validation serveur) --}}
                                <template x-if="canTransitionCard(item)">
                                    <div class="mb-2">
                                        <select class="form-control form-control-sm"
                                                aria-label="{{ __('Changer l’état') }}"
                                                :disabled="Number(updatingCardId) === Number(item.id)"
                                                :value="String(item.workflow_tache_id || '')"
                                                @change="onSelectWorkflowChange(item, $event)">
                                            <template x-for="optWf in allowedTargetWorkflowsForCard(item)" :key="optWf.id">
                                                <option :value="String(optWf.id)"
                                                        :selected="Number(optWf.id) === Number(item.workflow_tache_id)"
                                                        x-text="optWf.titre"></option>
                                            </template>
                                        </select>
                                    </div>
                                </template>

                                {{-- Actions carte --}}
                                <div class="d-flex align-items-center justify-content-between pt-1 border-top">
                                    <small class="text-muted text-truncate"
                                           style="max-width: 140px;"
                                           x-text="item.last_modified_human || ''"></small>
                                    <div class="btn-group btn-group-xs">
                                        <template x-if="grid.permissions.show && grid.canItem('view', item.id)">
                                            <button type="button"
                                                    class="btn btn-xs btn-default"
                                                    @click="grid.openShow(item)"
                                                    title="{{ __('Core::msg.show') }}">
                                                <i class="fas fa-info-circle"></i>
                                            </button>
                                        </template>
                                        <template x-if="grid.permissions.edit && grid.canItem('update', item.id)">
                                            <button type="button"
                                                    class="btn btn-xs btn-default"
                                                    @click="grid.openEdit(item)"
                                                    title="{{ __('Core::msg.edit') }}">
                                                <i class="fas fa-pen-square"></i>
                                            </button>
                                        </template>
                                    </div>
                                </div>
                            </div>
                        </div>
                    </template>
                </div>
            </div>
        </template>
    </div>

    {{-- Pied de page pagination synchronisé avec DataGrid --}}
    <div class="d-flex flex-column flex-md-row align-items-center justify-content-between pt-2 mt-2 border-top small text-muted"
         x-show="grid && grid.items.length > 0">
        <div class="d-flex align-items-center mb-2 mb-md-0">
            <span class="mr-2">{{ __('Afficher') }}</span>
            <select class="form-control form-control-sm w-auto mr-2"
                    :value="grid.perPage"
                    @change="grid.setPerPage($event.target.value)">
                <template x-for="size in grid.perPageOptions" :key="size">
                    <option :value="size" x-text="size" :selected="size === grid.perPage"></option>
                </template>
            </select>
            <span>
                <span x-text="grid.meta.from || 0"></span>-<span x-text="grid.meta.to || 0"></span>
                {{ __('sur') }}
                <strong x-text="grid.meta.total || 0"></strong>
            </span>
        </div>

        <nav aria-label="Pagination" x-show="(grid.meta.last_page || 1) > 1" x-cloak>
            <ul class="pagination pagination-sm mb-0">
                <li class="page-item" :class="{ 'disabled': (grid.meta.current_page || 1) <= 1 }">
                    <a class="page-link" href="#" @click.prevent="grid.goToPage((grid.meta.current_page || 1) - 1)">&laquo;</a>
                </li>
                <template x-for="(p, idx) in grid.paginationPages" :key="idx">
                    <li class="page-item" :class="{ 'active': p === grid.meta.current_page, 'disabled': p === '...' }">
                        <a class="page-link" href="#" @click.prevent="grid.goToPage(p)" x-text="p"></a>
                    </li>
                </template>
                <li class="page-item" :class="{ 'disabled': (grid.meta.current_page || 1) >= (grid.meta.last_page || 1) }">
                    <a class="page-link" href="#" @click.prevent="grid.goToPage((grid.meta.current_page || 1) + 1)">&raquo;</a>
                </li>
            </ul>
        </nav>
    </div>
</div>

@once
<script>
window.realisationTacheKanban = function (config) {
    return {
        workflows: Array.isArray(config?.workflows) ? config.workflows : [],
        etatsByFormateur: config?.etatsByFormateur || { __default__: {} },
        isPrivileged: Boolean(config?.isPrivileged),
        hideEmptyColumns: false,
        draggedItemId: null,
        dragOverWorkflowId: null,
        updatingCardId: null,

        get grid() {
            const root = this.$el?.closest('.crud');
            return (root && window.Alpine) ? window.Alpine.$data(root) : null;
        },

        cardsForWorkflow(workflowId) {
            const list = this.grid?.items || [];
            return list.filter((item) => Number(item.workflow_tache_id) === Number(workflowId));
        },

        visibleWorkflows() {
            if (!this.hideEmptyColumns) {
                return this.workflows;
            }
            return this.workflows.filter((wf) => this.cardsForWorkflow(wf.id).length > 0);
        },

        canTransitionCard(item) {
            return Boolean(this.grid && this.grid.canInlineEdit(item, 'etat_realisation_tache_id'));
        },

        resolveTargetEtatMeta(item, workflowId) {
            const wfKey = String(workflowId);
            const fKey = item?.formateur_id ? String(item.formateur_id) : '__default__';
            const formateurMap = this.etatsByFormateur?.[fKey] || this.etatsByFormateur?.__default__ || {};
            if (formateurMap[wfKey]) {
                return formateurMap[wfKey];
            }
            if (this.etatsByFormateur?.__default__?.[wfKey]) {
                return this.etatsByFormateur.__default__[wfKey];
            }
            const fallbackId = item?.etat_options_by_workflow?.[wfKey];
            return fallbackId ? { id: fallbackId, is_editable_only_by_formateur: false } : null;
        },

        allowedTargetWorkflowsForCard(item) {
            return this.workflows.filter((wf) => {
                const meta = this.resolveTargetEtatMeta(item, wf.id);
                if (!meta) return false;
                if (this.isPrivileged) return true;
                if (Number(wf.id) === Number(item.workflow_tache_id)) return true;
                if (!meta.is_editable_only_by_formateur) return true;
                return wf.code === 'BESOIN_AIDE';
            });
        },

        onDragStart(event, item) {
            if (!this.canTransitionCard(item)) {
                event.preventDefault();
                return;
            }
            this.draggedItemId = item.id;
            if (event.dataTransfer) {
                event.dataTransfer.effectAllowed = 'move';
                event.dataTransfer.setData('text/plain', String(item.id));
            }
        },

        onDragOver(event, workflowId) {
            if (!this.draggedItemId) return;
            if (event.dataTransfer) {
                event.dataTransfer.dropEffect = 'move';
            }
            this.dragOverWorkflowId = workflowId;
        },

        onDragLeave(workflowId) {
            if (Number(this.dragOverWorkflowId) === Number(workflowId)) {
                this.dragOverWorkflowId = null;
            }
        },

        onDragEnd() {
            this.draggedItemId = null;
            this.dragOverWorkflowId = null;
        },

        async onDrop(event, targetWorkflowId) {
            const rawId = event.dataTransfer?.getData('text/plain') || this.draggedItemId;
            this.dragOverWorkflowId = null;
            this.draggedItemId = null;
            if (!rawId) return;

            const item = (this.grid?.items || []).find((row) => Number(row.id) === Number(rawId));
            if (!item) return;

            await this.transitionCardToWorkflow(item, targetWorkflowId);
        },

        async onSelectWorkflowChange(item, event) {
            const targetWorkflowId = event.target.value;
            const ok = await this.transitionCardToWorkflow(item, targetWorkflowId);
            if (!ok) {
                event.target.value = String(item.workflow_tache_id || '');
            }
        },

        cleanErrorMessage(error, field = 'etat_realisation_tache_id') {
            const raw = error?.errors?.[field]?.[0] || error?.message || 'Transition impossible.';
            const withBreaks = String(raw).replace(/<\/(li|p|div)>/gi, ' · ').replace(/<br\s*\/?>/gi, ' ');
            const doc = new DOMParser().parseFromString(withBreaks, 'text/html');
            return (doc.body.textContent || '').replace(/\s+/g, ' ').trim().replace(/\s*·\s*$/, '') || 'Transition impossible.';
        },

        async transitionCardToWorkflow(item, targetWorkflowId) {
            const grid = this.grid;
            if (!grid || !item?.id) return false;
            if (Number(item.workflow_tache_id) === Number(targetWorkflowId)) {
                return true;
            }

            if (!this.canTransitionCard(item)) {
                window.GappUI?.Notifier?.error('Vous n’êtes pas autorisé à modifier cet état.');
                return false;
            }

            const meta = this.resolveTargetEtatMeta(item, targetWorkflowId);
            if (!meta?.id) {
                window.GappUI?.Notifier?.error('Aucun état correspondant trouvé pour ce formateur.');
                return false;
            }

            const url = grid.urls.patchInline.replace(':id', String(item.id));
            const headers = item.etag ? { 'If-Match': item.etag } : {};
            this.updatingCardId = item.id;

            try {
                const res = await window.GappUI.HttpClient.patch(
                    url,
                    { changes: { etat_realisation_tache_id: meta.id } },
                    headers
                );

                if (res?.item) {
                    const idx = grid.items.findIndex((row) => Number(row.id) === Number(item.id));
                    if (idx !== -1) {
                        grid.items.splice(idx, 1, res.item);
                    }
                }
                window.GappUI?.Notifier?.success('État mis à jour.');

                if (res?.traitement_token) {
                    grid.trackJobIfNeeded(res).catch(() => {});
                } else {
                    grid.fetchItems(false, { silent: true }).catch(() => {});
                }

                return true;
            } catch (error) {
                if (error?.status === 409) {
                    window.GappUI?.Notifier?.warning('Conflit de version détecté. Rechargement des données.');
                    grid.fetchItems(false, { silent: true }).catch(() => {});
                    return false;
                }
                window.GappUI?.Notifier?.error(this.cleanErrorMessage(error));
                return false;
            } finally {
                this.updatingCardId = null;
            }
        }
    };
};
</script>
@endonce
