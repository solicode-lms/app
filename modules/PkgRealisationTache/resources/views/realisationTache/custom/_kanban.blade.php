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

    $etatsByFormateurList = $etatsByFormateur
        ?? app(\Modules\PkgRealisationTache\Services\RealisationTacheService::class)->loadEtatsByFormateur();

    $user = auth()->user();
    $isPrivilegedKanban = !$user || $user->hasAnyRole([
        \Modules\PkgAutorisation\Models\Role::ADMIN_ROLE,
        'root',
        \Modules\PkgAutorisation\Models\Role::FORMATEUR_ROLE,
        \Modules\PkgAutorisation\Models\Role::ADMIN_FORMATEUR_ROLE,
    ]);

    $kanbanConfig = [
        'workflows' => $workflowsPayload,
        'etatsByFormateurAndWorkflow' => $etatsByFormateurAndWorkflow ?? ['__default__' => []],
        'etatsByFormateur' => $etatsByFormateurList,
        'isPrivileged' => $isPrivilegedKanban,
        'isKanbanApprenantOnly' => $isKanbanApprenantOnly ?? false,
    ];
@endphp

@once
<style>
.gapp-kanban-board-4col {
    display: grid;
    grid-template-columns: repeat(4, minmax(0, 1fr));
    gap: 0.75rem;
    width: 100%;
    align-items: stretch;
    overflow-x: hidden;
}

.gapp-kanban-board-4col .gapp-kanban-column {
    display: flex;
    flex-direction: column;
    min-width: 0;
}

.gapp-kanban-board-4col .gapp-kanban-column-body {
    flex: 1 1 auto;
    overflow: visible;
    background-color: #f8f9fa;
}

@media (max-width: 991.98px) {
    .gapp-kanban-board-4col {
        grid-template-columns: repeat(2, minmax(0, 1fr));
    }
}

@media (max-width: 575.98px) {
    .gapp-kanban-board-4col {
        grid-template-columns: 1fr;
    }
}
</style>
@endonce

<div id="{{ $channelSlug }}-kanban-container"
     class="p-3 bg-light"
     x-data="realisationTacheKanban(@js($kanbanConfig))">
    <template x-if="!canUseKanban">
        <div class="alert alert-info mb-0 d-flex flex-wrap align-items-center justify-content-between" style="gap: 8px;">
            <span>
                <i class="fas fa-info-circle mr-2"></i>
                {{ __('Sélectionnez un apprenant ou un projet dans les filtres pour activer le Kanban.') }}
            </span>
            <button type="button"
                    class="btn btn-sm btn-outline-info"
                    @click="grid && grid.setViewType(grid.kanbanFallbackViewType || 'table')">
                <i class="fas fa-table mr-1"></i>{{ __('Revenir au tableau') }}
            </button>
        </div>
    </template>

    <div x-show="canUseKanban">
    {{-- En-tête Kanban : Projet / Apprenant contextuels + compteur --}}
    <div class="d-flex flex-wrap align-items-center justify-content-between mb-3 pb-2 border-bottom" style="gap: 8px;">
        <div class="d-flex flex-wrap align-items-center" style="gap: 10px;">
            <template x-if="uniqueHeaderProjet">
                <span class="badge badge-light border px-2 py-1 text-dark">
                    <i class="fas fa-project-diagram text-info mr-1"></i>
                    <strong x-text="uniqueHeaderProjet"></strong>
                </span>
            </template>
            <template x-if="uniqueHeaderApprenant">
                <span class="badge badge-light border px-2 py-1 text-dark">
                    <i class="fas fa-user text-info mr-1"></i>
                    <strong x-text="uniqueHeaderApprenant"></strong>
                </span>
            </template>
        </div>
        <div class="small text-muted">
            <i class="fas fa-columns text-info mr-1"></i>
            <strong x-text="grid ? grid.items.length : 0"></strong> {{ __('tâche(s) affichée(s)') }}
            <span class="mx-1">·</span>
            <span x-text="columns.length"></span> {{ __('colonnes') }}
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

    {{-- Grille fixe 4 colonnes 100 % largeur & hauteur, zéro scroll horizontal --}}
    <div class="gapp-kanban-board-4col" x-show="grid && grid.items.length > 0">
        <template x-for="col in columns" :key="col.key">
            <div class="card mb-0 shadow-sm gapp-kanban-column"
                 :style="'border-top: 3px solid ' + col.color + ';'"
                 :class="{ 'border border-info bg-white': dragOverColumnKey === col.key }"
                 @dragover.prevent="onDragOver($event, col.key)"
                 @dragleave="onDragLeave(col.key)"
                 @drop.prevent="onDrop($event, col)">

                {{-- En-tête colonne --}}
                <div class="card-header py-2 px-3 bg-white d-flex align-items-center justify-content-between">
                    <div class="d-flex align-items-center text-truncate pr-2">
                        <span class="rounded-circle mr-2 flex-shrink-0"
                              style="width: 10px; height: 10px; display: inline-block;"
                              :style="'background-color: ' + col.color"></span>
                        <strong class="small text-truncate" x-text="col.titre" :title="col.titre"></strong>
                    </div>
                    <span class="badge badge-pill badge-light border"
                          x-text="cardsForColumn(col).length"></span>
                </div>

                {{-- Liste scrollable indépendante des cartes de la colonne --}}
                <div class="card-body p-2 gapp-kanban-column-body">
                    <template x-if="cardsForColumn(col).length === 0">
                        <div class="text-center text-muted small py-4 border border-dashed rounded bg-white">
                            {{ __('Aucune tâche') }}
                        </div>
                    </template>

                    <template x-for="item in cardsForColumn(col)" :key="item.id">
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
                                    <div class="alert alert-danger py-1 px-2 mb-1 text-truncate small"
                                         :title="item.inactivite_info.dernier_changement || ''">
                                        <i class="fas fa-user-clock mr-1"></i>
                                        <span x-text="'Inactif : ' + (item.inactivite_info.duree_formatee || '')"></span>
                                    </div>
                                </template>

                                {{-- Badge coloré exact de l'état --}}
                                <div class="mb-2">
                                    <span class="badge badge-etat text-white"
                                          :style="'--etat-color: ' + (item.etat_color || '#6c757d') + '; --badge-accent: ' + (item.etat_color || '#6c757d') + '; background-color: ' + (item.etat_color || '#6c757d') + ';'"
                                          x-text="item.etat_nom || '—'"></span>
                                </div>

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

                                {{-- Apprenant & Projet (masqués sur la carte lorsqu'ils sont déjà affichés dans l'en-tête) --}}
                                <template x-if="showApprenantOnCards">
                                    <div class="small text-muted mb-1 text-truncate" :title="item.apprenant_nom">
                                        <i class="fas fa-user fa-xs mr-1"></i>
                                        <span x-text="item.apprenant_nom || '—'"></span>
                                    </div>
                                </template>
                                <template x-if="showProjetOnCards">
                                    <div class="small text-muted mb-2 text-truncate" :title="item.projet_titre">
                                        <i class="fas fa-project-diagram fa-xs mr-1"></i>
                                        <span x-text="item.projet_titre || '—'"></span>
                                    </div>
                                </template>

                                {{-- Feedback principal formateur si fixé --}}
                                <template x-if="item.remarques_formateur_text">
                                    <div class="small bg-light border rounded px-2 py-1 mb-2 text-muted"
                                         :title="item.remarques_formateur_text"
                                         style="display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; overflow: hidden;">
                                        <i class="fas fa-user-tie text-info mr-1"></i>
                                        <span x-text="item.remarques_formateur_text"></span>
                                    </div>
                                </template>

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

                                {{-- Sélecteur rapide d'état filtré aux états du formateur du projet --}}
                                <template x-if="canTransitionCard(item)">
                                    <div class="mb-2">
                                        <select class="form-control form-control-sm"
                                                aria-label="{{ __('Changer l’état') }}"
                                                :disabled="Number(updatingCardId) === Number(item.id)"
                                                :value="String(item.etat_realisation_tache_id || '')"
                                                @change="onSelectEtatChange(item, $event)">
                                            <template x-for="optEtat in allowedTargetEtatsForCard(item)" :key="optEtat.id">
                                                <option :value="String(optEtat.id)"
                                                        :selected="Number(optEtat.id) === Number(item.etat_realisation_tache_id)"
                                                        x-text="optEtat.nom"></option>
                                            </template>
                                        </select>
                                    </div>
                                </template>

                                {{-- Actions carte --}}
                                <div class="d-flex align-items-center justify-content-between pt-1 border-top">
                                    <small class="text-muted text-truncate"
                                           style="max-width: 110px;"
                                           x-text="item.last_modified_human || ''"></small>
                                    <div class="btn-group btn-group-xs">
                                        <template x-if="(item.livrables_visibles || []).length > 0 || item.livrables_url">
                                            <button type="button"
                                                    class="btn btn-xs btn-default"
                                                    @click="window.dispatchEvent(new CustomEvent('realisation-tache:open-livrables', { detail: { channel: grid.channel, item: item } }))"
                                                    title="{{ __('Livrables') }}">
                                                <i class="fas fa-file-alt"></i>
                                            </button>
                                        </template>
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
    </div>
</div>

@once
<script>
window.realisationTacheKanban = function (config) {
    return {
        workflows: Array.isArray(config?.workflows) ? config.workflows : [],
        etatsByFormateurAndWorkflow: config?.etatsByFormateurAndWorkflow || { __default__: {} },
        etatsByFormateur: config?.etatsByFormateur || { __default__: [] },
        isPrivileged: Boolean(config?.isPrivileged),
        isKanbanApprenantOnly: Boolean(config?.isKanbanApprenantOnly),
        draggedItemId: null,
        dragOverColumnKey: null,
        updatingCardId: null,

        columns: [
            {
                key: 'todo',
                titre: '{{ __("À faire") }}',
                color: '#6c757d',
                dropCode: 'TODO',
                codes: ['TODO', 'PAUSED', 'ABSENT', 'LATE'],
            },
            {
                key: 'in_progress',
                titre: '{{ __("En cours") }}',
                color: '#17a2b8',
                dropCode: 'IN_PROGRESS',
                codes: ['IN_PROGRESS', 'REVISION_NECESSAIRE', 'READY_FOR_LIVE_CODING', 'IN_LIVE_CODING', 'BESOIN_AIDE'],
            },
            {
                key: 'to_approve',
                titre: '{{ __("En validation") }}',
                color: '#ffc107',
                dropCode: 'TO_APPROVE',
                codes: ['TO_APPROVE', 'A_VALIDER_LIVE_CODING', 'EN_EVALUATION'],
            },
            {
                key: 'done',
                titre: '{{ __("Terminé") }}',
                color: '#28a745',
                dropCode: 'APPROVED',
                codes: ['APPROVED', 'NOT_VALIDATED', 'VALIDE_INTERMEDIAIRE'],
            },
        ],

        get grid() {
            const root = this.$el?.closest('.crud');
            return (root && window.Alpine) ? window.Alpine.$data(root) : null;
        },

        get canUseKanban() {
            if (this.isKanbanApprenantOnly) {
                return true;
            }

            return Boolean(
                this.grid?.filters?.['RealisationProjet.Apprenant_id']
                || this.grid?.filters?.['RealisationProjet.Affectation_projet_id']
            );
        },

        get uniqueHeaderApprenant() {
            const items = this.grid?.items || [];
            if (items.length === 0) return '';
            const ids = [...new Set(items.map((item) => item.apprenant_id).filter(Boolean))];
            if (ids.length === 1) {
                return items[0]?.apprenant_nom || '';
            }
            return '';
        },

        get uniqueHeaderProjet() {
            const items = this.grid?.items || [];
            if (items.length === 0) return '';
            const ids = [...new Set(items.map((item) => item.projet_id).filter(Boolean))];
            if (ids.length === 1) {
                return items[0]?.projet_titre || '';
            }
            return '';
        },

        get showApprenantOnCards() {
            if (this.isKanbanApprenantOnly || Boolean(this.grid?.filters?.['RealisationProjet.Apprenant_id'])) {
                return false;
            }
            return !this.uniqueHeaderApprenant;
        },

        get showProjetOnCards() {
            if (Boolean(this.grid?.filters?.['RealisationProjet.Affectation_projet_id'])) {
                return false;
            }
            return !this.uniqueHeaderProjet;
        },

        cardsForColumn(col) {
            const list = this.grid?.items || [];
            const knownCodes = new Set(this.columns.flatMap((c) => c.codes));
            return list.filter((item) => {
                const code = String(item.workflow_code || '');
                if (col.codes.includes(code)) {
                    return true;
                }
                return col.key === 'todo' && !knownCodes.has(code);
            });
        },

        canTransitionCard(item) {
            return Boolean(this.grid && this.grid.canInlineEdit(item, 'etat_realisation_tache_id'));
        },

        allowedTargetEtatsForCard(item) {
            const fKey = item?.formateur_id ? String(item.formateur_id) : '__default__';
            const list = Array.isArray(this.etatsByFormateur?.[fKey]) && this.etatsByFormateur[fKey].length > 0
                ? this.etatsByFormateur[fKey]
                : (this.etatsByFormateur?.__default__ || []);

            return list.filter((etat) => {
                if (this.isPrivileged) return true;
                if (Number(etat.id) === Number(item.etat_realisation_tache_id)) return true;
                if (!etat.is_editable_only_by_formateur) return true;
                return etat.workflow_code === 'BESOIN_AIDE';
            });
        },

        resolveTargetEtatIdForWorkflowCode(item, workflowCode) {
            const wf = this.workflows.find((w) => w.code === workflowCode);
            const wfKey = wf ? String(wf.id) : null;
            const fKey = item?.formateur_id ? String(item.formateur_id) : '__default__';

            if (wfKey) {
                const formateurMap = this.etatsByFormateurAndWorkflow?.[fKey]
                    || this.etatsByFormateurAndWorkflow?.__default__
                    || {};
                if (formateurMap[wfKey]?.id) {
                    return formateurMap[wfKey].id;
                }
                if (this.etatsByFormateurAndWorkflow?.__default__?.[wfKey]?.id) {
                    return this.etatsByFormateurAndWorkflow.__default__[wfKey].id;
                }
            }

            return item?.etat_options_by_workflow?.[workflowCode] || null;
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

        onDragOver(event, colKey) {
            if (!this.draggedItemId) return;
            if (event.dataTransfer) {
                event.dataTransfer.dropEffect = 'move';
            }
            this.dragOverColumnKey = colKey;
        },

        onDragLeave(colKey) {
            if (this.dragOverColumnKey === colKey) {
                this.dragOverColumnKey = null;
            }
        },

        onDragEnd() {
            this.draggedItemId = null;
            this.dragOverColumnKey = null;
        },

        async onDrop(event, col) {
            const rawId = event.dataTransfer?.getData('text/plain') || this.draggedItemId;
            this.dragOverColumnKey = null;
            this.draggedItemId = null;
            if (!rawId || !col) return;

            const item = (this.grid?.items || []).find((row) => Number(row.id) === Number(rawId));
            if (!item) return;

            if (col.codes.includes(String(item.workflow_code || ''))) {
                return;
            }

            const targetEtatId = this.resolveTargetEtatIdForWorkflowCode(item, col.dropCode);
            if (!targetEtatId) {
                window.GappUI?.Notifier?.error('Aucun état correspondant trouvé pour ce formateur.');
                return;
            }

            await this.transitionCardToEtat(item, targetEtatId);
        },

        async onSelectEtatChange(item, event) {
            const targetEtatId = Number(event.target.value);
            const ok = await this.transitionCardToEtat(item, targetEtatId);
            if (!ok) {
                event.target.value = String(item.etat_realisation_tache_id || '');
            }
        },

        cleanErrorMessage(error, field = 'etat_realisation_tache_id') {
            const raw = error?.errors?.[field]?.[0] || error?.message || 'Transition impossible.';
            const withBreaks = String(raw).replace(/<\/(li|p|div)>/gi, ' · ').replace(/<br\s*\/?>/gi, ' ');
            const doc = new DOMParser().parseFromString(withBreaks, 'text/html');
            return (doc.body.textContent || '').replace(/\s+/g, ' ').trim().replace(/\s*·\s*$/, '') || 'Transition impossible.';
        },

        async transitionCardToEtat(item, targetEtatId) {
            const grid = this.grid;
            if (!grid || !item?.id || !targetEtatId) return false;
            if (Number(item.etat_realisation_tache_id) === Number(targetEtatId)) {
                return true;
            }

            if (!this.canTransitionCard(item)) {
                window.GappUI?.Notifier?.error('Vous n’êtes pas autorisé à modifier cet état.');
                return false;
            }

            const url = grid.urls.patchInline.replace(':id', String(item.id));
            const headers = item.etag ? { 'If-Match': item.etag } : {};
            this.updatingCardId = item.id;

            try {
                const res = await window.GappUI.HttpClient.patch(
                    url,
                    { changes: { etat_realisation_tache_id: Number(targetEtatId) } },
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
