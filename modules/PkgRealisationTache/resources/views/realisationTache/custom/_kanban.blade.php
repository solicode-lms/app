@php
    $channelSlug = $channelSlug ?? 'realisationTache';
    $workflowsPayload = ($workflowTachesList ?? collect())->map(static function ($wf) {
        return [
            'id' => (int) $wf->id,
            'code' => (string) $wf->code,
            'titre' => (string) ($wf->titre ?? $wf->code),
            'color' => $wf->sysColor?->hex ?? null,
            'color_slug' => \Modules\Core\Services\SysColorThemeResolver::resolveSlug($wf->sysColor),
            'is_editable_only_by_formateur' => (bool) ($wf->is_editable_only_by_formateur ?? false),
        ];
    })->values()->all();

    $etatsByFormateurList = $etatsByFormateur
        ?? app(\Modules\PkgRealisationTache\Services\RealisationTacheService::class)->loadEtatsByFormateur();

    $user = auth()->user();
    $isPrivilegedKanban = !$user || $user->hasAnyRole([
        \Modules\PkgAutorisation\Models\Role::RESPONSABLE_FORMATION_ROLE,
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
    background-color: var(--aui-surface-subtle);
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
     class="p-4"
     style="background-color: var(--aui-surface-subtle);"
     x-data="realisationTacheKanban(@js($kanbanConfig))">
    <template x-if="!canUseKanban">
        <div class="flex flex-wrap items-center justify-between gap-2 rounded-xl border px-4 py-3 text-sm"
             style="background-color: var(--aui-status-info-soft); border-color: var(--aui-status-info-border); color: var(--aui-status-info-text);">
            <span class="flex items-center gap-2">
                <i class="fas fa-info-circle"></i>
                <span>{{ __('Sélectionnez une tâche ou un apprenant dans les filtres pour activer le Kanban.') }}</span>
            </span>
            <button type="button"
                    class="aui-btn aui-btn-secondary aui-btn-sm"
                    @click="grid && grid.setViewType(grid.kanbanFallbackViewType || 'table')">
                <i class="fas fa-table"></i>
                <span>{{ __('Revenir au tableau') }}</span>
            </button>
        </div>
    </template>

    <div x-show="canUseKanban">
        {{-- En-tête Kanban : Projet / Apprenant contextuels + compteur --}}
        <div class="mb-3 flex flex-wrap items-center justify-between gap-2 border-b pb-2.5" style="border-color: var(--aui-border);">
            <div class="flex flex-wrap items-center gap-2">
                <template x-if="uniqueHeaderProjet">
                    <span class="aui-badge aui-badge-neutral px-2.5 py-1 text-xs">
                        <i class="fas fa-project-diagram mr-1.5" style="color: var(--aui-brand);"></i>
                        <strong style="color: var(--aui-text);" x-text="uniqueHeaderProjet"></strong>
                    </span>
                </template>
                <template x-if="uniqueHeaderApprenant">
                    <span class="aui-badge aui-badge-neutral px-2.5 py-1 text-xs">
                        <i class="fas fa-user mr-1.5" style="color: var(--aui-brand);"></i>
                        <strong style="color: var(--aui-text);" x-text="uniqueHeaderApprenant"></strong>
                    </span>
                </template>
            </div>
            <div class="text-xs aui-tabular" style="color: var(--aui-text-muted);">
                <i class="fas fa-columns mr-1" style="color: var(--aui-brand);"></i>
                <strong style="color: var(--aui-text);" x-text="grid ? grid.items.length : 0"></strong> {{ __('tâche(s) affichée(s)') }}
                <span class="mx-1">·</span>
                <span x-text="columns.length"></span> {{ __('colonnes') }}
            </div>
        </div>

        {{-- État vide global --}}
        <template x-if="grid && !grid.loading && grid.items.length === 0">
            <div class="rounded-xl border py-12 text-center text-sm"
                 style="background-color: var(--aui-surface); border-color: var(--aui-border); color: var(--aui-text-muted);">
                <i class="fas fa-inbox mb-2 block text-2xl opacity-50"></i>
                <span>{{ __('Aucun enregistrement trouvé.') }}</span>
                <template x-if="grid.hasActiveFilters">
                    <div class="mt-3">
                        <button type="button" class="aui-btn aui-btn-secondary aui-btn-xs" @click="grid.resetFilters()">
                            <i class="fas fa-undo"></i>
                            <span>{{ __('Réinitialiser les filtres') }}</span>
                        </button>
                    </div>
                </template>
            </div>
        </template>

        {{-- Grille fixe 4 colonnes 100 % largeur & hauteur, zéro scroll horizontal --}}
        <div class="gapp-kanban-board-4col" x-show="grid && grid.items.length > 0">
            <template x-for="col in columns" :key="col.key">
                <div class="gapp-kanban-column overflow-hidden rounded-xl border transition-shadow"
                     :style="{
                         backgroundColor: 'var(--aui-surface)',
                         borderColor: dragOverColumnKey === col.key ? 'var(--aui-brand)' : 'var(--aui-border)',
                         borderTopWidth: '3px',
                         borderTopColor: col.color,
                         boxShadow: dragOverColumnKey === col.key ? '0 0 0 2px var(--aui-brand-soft)' : 'var(--aui-shadow-xs)'
                     }"
                     @dragover.prevent="onDragOver($event, col.key)"
                     @dragleave="onDragLeave(col.key)"
                     @drop.prevent="onDrop($event, col)">

                    {{-- En-tête colonne --}}
                    <div class="flex items-center justify-between gap-2 border-b px-3 py-2.5"
                         style="border-color: var(--aui-border); background-color: var(--aui-surface);">
                        <div class="flex min-w-0 items-center gap-2">
                            <span class="h-2.5 w-2.5 shrink-0 rounded-full"
                                  :style="{ backgroundColor: col.color }"></span>
                            <strong class="truncate text-xs font-semibold" style="color: var(--aui-text);" x-text="col.titre" :title="col.titre"></strong>
                        </div>
                        <span class="aui-badge aui-badge-neutral aui-tabular shrink-0"
                              x-text="cardsForColumn(col).length"></span>
                    </div>

                    {{-- Liste des cartes de la colonne --}}
                    <div class="gapp-kanban-column-body space-y-2 p-2">
                        <template x-if="cardsForColumn(col).length === 0">
                            <div class="rounded-lg border border-dashed py-6 text-center text-xs"
                                 style="border-color: var(--aui-border-strong); background-color: var(--aui-surface); color: var(--aui-text-muted);">
                                {{ __('Aucune tâche') }}
                            </div>
                        </template>

                        <template x-for="item in cardsForColumn(col)" :key="item.id">
                            <div class="gapp-kanban-card rounded-lg border p-2.5 transition-all"
                                 :data-kanban-card-id="item.id"
                                 :draggable="canTransitionCard(item) && Number(updatingCardId) !== Number(item.id)"
                                 :data-syscolor="(item.equipe_color_slug || item.equipe_color) ? (item.equipe_color_slug || $store.activeUi.sysColorSlug(item.equipe_color)) : null"
                                 style="background-color: var(--aui-surface); border-color: var(--aui-border);"
                                 :class="{
                                     'aui-syscolor-border': Boolean(item.equipe_color_slug || item.equipe_color),
                                     'opacity-50': Number(draggedItemId) === Number(item.id) || Number(updatingCardId) === Number(item.id),
                                     'cursor-grab active:cursor-grabbing hover:shadow-sm': canTransitionCard(item)
                                 }"
                                 @dragstart="onDragStart($event, item)"
                                 @dragend="onDragEnd()">

                                {{-- Alerte inactivité si active --}}
                                <template x-if="item.inactivite_info">
                                    <div class="mb-2 truncate rounded-md border px-2 py-1 text-[11px]"
                                         style="background-color: var(--aui-status-danger-soft); border-color: var(--aui-status-danger-border); color: var(--aui-status-danger-text);"
                                         :title="item.inactivite_info.dernier_changement || ''">
                                        <i class="fas fa-user-clock mr-1"></i>
                                        <span x-text="'Inactif : ' + (item.inactivite_info.duree_formatee || '')"></span>
                                    </div>
                                </template>

                                {{-- Badge traduit SysColor selon le thème actif --}}
                                <div class="mb-2">
                                    <span class="aui-syscolor-badge text-[11px]"
                                          :data-syscolor="item.etat_color_slug || $store.activeUi.sysColorSlug(item.etat_color)"
                                          x-text="item.etat_nom || '—'"></span>
                                </div>

                                {{-- Titre tâche = lien direct du tutoriel (ou détail) + numéro discret --}}
                                <div class="mb-1.5 flex items-start gap-1.5">
                                    <template x-if="item.tache_number !== null && item.tache_number !== undefined">
                                        <span class="mt-0.5 inline-flex h-4 min-w-[1.25rem] shrink-0 items-center justify-center rounded border px-1 text-[10px] font-semibold aui-tabular"
                                              style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle); color: var(--aui-text-secondary);"
                                              x-text="item.tache_number"></span>
                                    </template>
                                    <div class="min-w-0 flex-1 text-xs font-semibold leading-snug">
                                        <template x-if="item.chapitre_url">
                                            <a :href="item.chapitre_url"
                                               target="_blank"
                                               rel="noopener"
                                               data-aui-tache-tutorial-link
                                               class="group inline hover:underline"
                                               style="color: var(--aui-text);"
                                               title="{{ __('Ouvrir le tutoriel dans un nouvel onglet') }}">
                                                <span x-text="item.tache_display_title || item.tache_titre || '—'"></span>
                                                <i class="fas fa-external-link-alt ml-1 text-[9px] opacity-60 transition-opacity group-hover:opacity-100"
                                                   style="color: var(--aui-brand);"></i>
                                            </a>
                                        </template>
                                        <template x-if="!item.chapitre_url">
                                            <a href="#"
                                               class="hover:underline"
                                               style="color: var(--aui-text);"
                                               @click.prevent="grid.openShow(item)"
                                               x-text="item.tache_display_title || item.tache_titre || '—'"></a>
                                        </template>
                                    </div>
                                </div>

                                {{-- Apprenant & Projet (masqués sur la carte lorsqu'ils sont déjà affichés dans l'en-tête) --}}
                                <template x-if="showApprenantOnCards">
                                    <div class="mb-1 truncate text-[11px]" style="color: var(--aui-text-muted);" :title="item.apprenant_nom">
                                        <i class="fas fa-user mr-1"></i>
                                        <span x-text="item.apprenant_nom || '—'"></span>
                                    </div>
                                </template>
                                <template x-if="showProjetOnCards">
                                    <div class="mb-2 truncate text-[11px]" style="color: var(--aui-text-muted);" :title="item.projet_titre">
                                        <i class="fas fa-project-diagram mr-1"></i>
                                        <span x-text="item.projet_titre || '—'"></span>
                                    </div>
                                </template>

                                {{-- Feedback principal formateur si fixé --}}
                                <template x-if="item.remarques_formateur_text">
                                    <div class="mb-2 line-clamp-2 rounded-md border px-2 py-1 text-[11px]"
                                         style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle); color: var(--aui-text-muted);"
                                         :title="item.remarques_formateur_text">
                                        <i class="fas fa-user-tie mr-1" style="color: var(--aui-brand);"></i>
                                        <span x-text="item.remarques_formateur_text"></span>
                                    </div>
                                </template>

                                {{-- Badges métier (Note, Livrables, Live Coding, Révisions, Équipes) --}}
                                <div class="mb-2 flex flex-wrap items-center gap-1">
                                    <template x-if="item.note !== null && item.note !== undefined">
                                        <span class="aui-badge aui-badge-brand aui-tabular text-[11px]" title="{{ __('Note / Barème') }}">
                                            <i class="fas fa-star mr-1"></i>
                                            <span x-text="item.note + (item.tache_bareme !== null ? (' / ' + item.tache_bareme) : (item.bareme_total_notes ? (' / ' + item.bareme_total_notes) : ''))"></span>
                                        </span>
                                    </template>

                                    <span class="aui-badge aui-tabular text-[11px]"
                                          :class="(item.livrables_manquants_count > 0) ? 'aui-badge-warning' : 'aui-badge-neutral'"
                                          title="{{ __('Livrables') }}">
                                        <i class="fas fa-file-alt mr-1"></i>
                                        <span x-text="item.nombre_livrables + (item.livrables_attendus_count > 0 ? (' / ' + item.livrables_attendus_count) : '')"></span>
                                    </span>

                                    <template x-if="item.is_live_coding">
                                        <span class="aui-badge aui-badge-success text-[11px]" title="{{ __('Démonstrateur Live Coding') }}">
                                            <i class="fas fa-video mr-1"></i>LC
                                        </span>
                                    </template>

                                    <template x-if="item.cache_nombre_revisions > 0">
                                        <span class="aui-badge aui-badge-warning aui-tabular text-[11px]" title="{{ __('Nombre de révisions') }}">
                                            <i class="fas fa-redo mr-1"></i>
                                            <span x-text="item.cache_nombre_revisions"></span>
                                        </span>
                                    </template>

                                    <template x-for="eq in (item.equipes_apprenant || [])" :key="eq.id">
                                        <span class="aui-syscolor-badge text-[10px]"
                                              :data-syscolor="eq.color_slug || $store.activeUi.sysColorSlug(eq.color)"
                                              x-text="eq.nom"></span>
                                    </template>
                                </div>

                                {{-- Sélecteur rapide d'état filtré aux états du formateur du projet --}}
                                <template x-if="canTransitionCard(item)">
                                    <div class="mb-2">
                                        <select class="aui-select aui-select-sm text-xs"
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
                                <div class="flex items-center justify-between gap-2 border-t pt-1.5" style="border-color: var(--aui-border);">
                                    <span class="max-w-[115px] truncate text-[11px]"
                                          style="color: var(--aui-text-muted);"
                                          x-text="item.last_modified_human || ''"></span>
                                    <div class="inline-flex items-center gap-1">
                                        <template x-if="item.can_manage_livrables && (item.livrables_visibles || []).length > 0">
                                            <button type="button"
                                                    class="aui-btn aui-btn-icon-sm"
                                                    :class="(item.livrables_manquants_count || 0) > 0 ? 'aui-btn-soft' : 'aui-btn-ghost'"
                                                    @click="window.dispatchEvent(new CustomEvent('realisation-tache:open-livrables', { detail: { channel: grid.channel, item: item } }))"
                                                    :title="(item.livrables_manquants_count || 0) > 0 ? '{{ __('Déposer les livrables') }}' : '{{ __('Afficher les livrables') }}'"
                                                    :aria-label="(item.livrables_manquants_count || 0) > 0 ? '{{ __('Déposer les livrables') }}' : '{{ __('Afficher les livrables') }}'">
                                                <i class="fas fa-file-alt"></i>
                                            </button>
                                        </template>
                                        <template x-if="grid.permissions.show && grid.canItem('view', item.id)">
                                            <button type="button"
                                                    class="aui-btn aui-btn-ghost aui-btn-icon-sm"
                                                    @click="grid.openShow(item)"
                                                    title="{{ __('Core::msg.show') }}">
                                                <i class="fas fa-info-circle"></i>
                                            </button>
                                        </template>
                                        <template x-if="grid.permissions.edit && grid.canItem('update', item.id)">
                                            <button type="button"
                                                    class="aui-btn aui-btn-ghost aui-btn-icon-sm"
                                                    @click="grid.openEdit(item)"
                                                    title="{{ __('Core::msg.edit') }}">
                                                <i class="fas fa-pen-square"></i>
                                            </button>
                                        </template>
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
                color: 'var(--aui-text-muted)',
                dropCode: 'TODO',
                codes: ['TODO', 'PAUSED', 'ABSENT', 'LATE'],
            },
            {
                key: 'in_progress',
                titre: '{{ __("En cours") }}',
                color: 'var(--aui-brand)',
                dropCode: 'IN_PROGRESS',
                codes: ['IN_PROGRESS', 'REVISION_NECESSAIRE', 'READY_FOR_LIVE_CODING', 'IN_LIVE_CODING', 'BESOIN_AIDE'],
            },
            {
                key: 'to_approve',
                titre: '{{ __("En validation") }}',
                color: 'var(--aui-status-warning-text)',
                dropCode: 'TO_APPROVE',
                codes: ['TO_APPROVE', 'A_VALIDER_LIVE_CODING', 'EN_EVALUATION'],
            },
            {
                key: 'done',
                titre: '{{ __("Terminé") }}',
                color: 'var(--aui-status-success-text)',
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
