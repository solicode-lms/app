@extends('PkgRealisationTache::realisationTache._table')

@php
    $isMany = $isMany ?? false;
    $channelSlug = $channelSlug ?? 'realisationTache';

    $tableAuthUser = auth()->user();
    $tableActiveRoleService = app(\Modules\Core\Services\ActiveRoleService::class);
    $tableIsEvaluatorOrTrainer = (bool) ($tableAuthUser && $tableActiveRoleService->hasActiveUiRole($tableAuthUser, [
        \Modules\PkgAutorisation\Models\Role::FORMATEUR_ROLE,
        \Modules\PkgAutorisation\Models\Role::EVALUATEUR_ROLE,
        \Modules\PkgAutorisation\Models\Role::ADMIN_FORMATEUR_ROLE,
        \Modules\PkgAutorisation\Models\Role::RESPONSABLE_FORMATION_ROLE,
        'root',
    ]));
    $primaryEditLabel = $tableIsEvaluatorOrTrainer ? __('Évaluer') : __('Ouvrir');
@endphp

@section('realisationTache-table')
<div id="{{ $channelSlug }}-data-container" class="data-container">
    <div class="crud-card-body overflow-x-auto" id="{{ $channelSlug }}-crud-card-body">
        <table class="aui-table aui-table-rich w-full">
            <thead>
                <tr>
                    <th class="w-10 text-center">
                        <template x-if="permissions.edit || permissions.destroy">
                            <input
                                type="checkbox"
                                class="aui-checkbox check-all"
                                :checked="isAllSelected"
                                @change="toggleAll()"
                                title="{{ __('Tout sélectionner') }}"
                            >
                        </template>
                    </th>
                    @if(!$isMany)
                    <th class="cursor-pointer select-none" :class="sortClass('tache_id')" @click="toggleSort('tache_id')">
                        {{ ucfirst(__('PkgCreationTache::tache.singular')) }}
                    </th>
                    @endif
                    <th class="cursor-pointer select-none" :class="sortClass('etat_realisation_tache_id')" @click="toggleSort('etat_realisation_tache_id')">
                        {{ __('Statut') }}
                    </th>
                    <th class="select-none" data-aui-col-progression-classe>
                        {{ __('Progression classe') }}
                    </th>
                    <th class="cursor-pointer select-none" :class="sortClass('nombre_livrables')" @click="toggleSort('nombre_livrables')">
                        {{ __('Livrables') }}
                    </th>
                    <th class="crud-actions-header text-right">{{ __('Actions') }}</th>
                </tr>
            </thead>
            <tbody>
                <template x-if="!loading && items.length === 0">
                    <tr>
                        <td colspan="{{ $isMany ? 5 : 6 }}" class="py-10 text-center text-sm" style="color: var(--aui-text-muted);">
                            <i class="fas fa-inbox mb-2 block text-xl opacity-50"></i>
                            <span>{{ __('Aucun enregistrement trouvé.') }}</span>
                            <template x-if="hasActiveFilters">
                                <div class="mt-3">
                                    <button type="button" class="aui-btn aui-btn-secondary aui-btn-xs" @click="resetFilters()">
                                        <i class="fas fa-undo"></i>
                                        <span>{{ __('Réinitialiser les filtres') }}</span>
                                    </button>
                                </div>
                            </template>
                        </td>
                    </tr>
                </template>

                <template x-for="item in items" :key="item.id">
                    <tr :id="'{{ $channelSlug }}-row-' + item.id"
                        :data-id="item.id"
                        :class="{ 'is-selected': selectedIds.includes(item.id) }">
                        <td class="text-center align-top">
                            <template x-if="permissions.edit || permissions.destroy">
                                <input
                                    type="checkbox"
                                    class="aui-checkbox row-checkbox mt-1"
                                    :value="item.id"
                                    x-model.number="selectedIds"
                                >
                            </template>
                        </td>

                        {{-- Colonne 1 : TÂCHE --}}
                        @if(!$isMany)
                        <td class="min-w-[290px] max-w-[500px] whitespace-normal align-top">
                            <article class="space-y-1.5 py-0.5"
                                     :class="(item.equipe_color_slug || item.equipe_color) ? 'aui-syscolor-border pl-2.5' : ''"
                                     :data-syscolor="(item.equipe_color_slug || item.equipe_color) ? (item.equipe_color_slug || $store.activeUi.sysColorSlug(item.equipe_color)) : null">

                                {{-- Alerte inactivité --}}
                                <template x-if="item.inactivite_info">
                                    <div class="flex flex-wrap items-center justify-between gap-2 rounded-md border px-2.5 py-1 text-xs"
                                         :style="(item.inactivite_info.gravite === 'danger')
                                             ? { backgroundColor: 'var(--aui-status-danger-soft)', borderColor: 'var(--aui-status-danger-border)', color: 'var(--aui-status-danger-text)' }
                                             : { backgroundColor: 'var(--aui-status-warning-soft)', borderColor: 'var(--aui-status-warning-border)', color: 'var(--aui-status-warning-text)' }">
                                        <span>
                                            <i class="fas fa-user-clock mr-1"></i>
                                            <strong>{{ __('Inactif :') }}</strong>
                                            <span x-text="item.inactivite_info.duree_formatee || ''"></span>
                                            <span class="ml-1 opacity-80" x-text="item.inactivite_info.seance_nom ? ('(' + item.inactivite_info.seance_nom + ')') : ''"></span>
                                        </span>
                                        <span class="aui-badge text-[11px]"
                                              :class="(item.inactivite_info.gravite === 'danger') ? 'aui-badge-danger' : 'aui-badge-warning'"
                                              :title="item.inactivite_info.date_exacte || item.inactivite_info.dernier_changement || ''">
                                            <i class="fas fa-history mr-1"></i>
                                            <span x-text="item.inactivite_info.dernier_changement || ''"></span>
                                        </span>
                                    </div>
                                </template>

                                {{-- Ligne 1 : #Numéro + Titre cliquable (lien direct du tutoriel) --}}
                                <header class="flex min-w-0 items-start gap-2">
                                    <template x-if="item.tache_number !== null && item.tache_number !== undefined">
                                        <span class="mt-0.5 inline-flex h-5 shrink-0 items-center justify-center rounded-md border px-1.5 text-[11px] font-semibold aui-tabular"
                                              style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle); color: var(--aui-text-secondary);"
                                              x-text="'#' + item.tache_number"></span>
                                    </template>

                                    <div class="min-w-0 flex-1 text-sm font-semibold leading-snug">
                                        <template x-if="item.chapitre_url">
                                            <a :href="item.chapitre_url"
                                               target="_blank"
                                               rel="noopener"
                                               data-aui-tache-tutorial-link
                                               class="group inline items-baseline gap-1 transition-colors hover:underline"
                                               style="color: var(--aui-text);"
                                               title="{{ __('Ouvrir le tutoriel dans un nouvel onglet') }}">
                                                <span x-text="item.tache_display_title || item.tache_titre || '—'"></span>
                                                <i class="fas fa-external-link-alt ml-1.5 text-[10px] opacity-60 transition-opacity group-hover:opacity-100"
                                                   style="color: var(--aui-brand);"></i>
                                            </a>
                                        </template>
                                        <template x-if="!item.chapitre_url">
                                            <a href="#"
                                               class="transition-colors hover:underline"
                                               style="color: var(--aui-text);"
                                               @click.prevent="openShow(item)"
                                               title="{{ __('Afficher le détail de la tâche') }}"
                                               x-text="item.tache_display_title || item.tache_titre || '—'"></a>
                                        </template>
                                    </div>
                                </header>

                                {{-- Ligne 2 : 1 seule rangée de badges métier utiles --}}
                                <section class="flex flex-wrap items-center gap-1.5 text-xs">
                                    <template x-if="item.type_chapitre_label">
                                        <span class="aui-badge text-[11px]"
                                              :class="item.type_chapitre_badge_class === 'badge-success' ? 'aui-badge-success' : (item.type_chapitre_badge_class === 'badge-warning' ? 'aui-badge-warning' : (item.type_chapitre_badge_class === 'badge-danger' ? 'aui-badge-danger' : 'aui-badge-info'))"
                                              title="{{ __('PkgCompetences::chapitre.type_chapitre') }}">
                                            <i class="fas fa-book-open mr-1 text-[10px]"></i>
                                            <span x-text="item.type_chapitre_label"></span>
                                        </span>
                                    </template>

                                    <template x-if="item.phase_evaluation_label">
                                        <span class="aui-badge aui-badge-neutral text-[11px]" title="{{ ucfirst(__('PkgCompetences::phaseEvaluation.singular')) }}">
                                            <i class="fas fa-tag mr-1 text-[10px]"></i>
                                            <span x-text="item.phase_evaluation_label"></span>
                                        </span>
                                    </template>

                                    <template x-if="item.is_live_coding_eligible">
                                        <span class="aui-badge aui-badge-brand aui-tabular text-[11px]"
                                              :title="'Seuil Live Coding : ' + item.seuil_live_coding + '%'">
                                            <i class="fas fa-laptop-code mr-1 text-[10px]"></i>
                                            <span>Live Coding · <strong x-text="item.seuil_live_coding + '%'"></strong></span>
                                        </span>
                                    </template>

                                    <template x-if="item.is_live_coding">
                                        <span class="aui-badge aui-badge-success text-[11px]">
                                            <i class="fas fa-video mr-1 text-[10px]"></i>{{ __('Démonstrateur') }}
                                        </span>
                                    </template>

                                    <template x-if="item.tache_date_debut || item.tache_date_fin">
                                        <span class="aui-badge text-[11px]"
                                              :class="item.tache_deadline_is_late ? 'aui-badge-danger' : 'aui-badge-neutral'">
                                            <i class="far fa-calendar-alt mr-1 text-[10px]"></i>
                                            <span x-show="item.tache_date_debut" x-text="item.tache_date_debut"></span>
                                            <i class="fas fa-arrow-right mx-1 text-[9px]" x-show="item.tache_date_debut && item.tache_date_fin"></i>
                                            <span x-show="item.tache_date_fin"
                                                  :title="item.tache_date_fin"
                                                  x-text="item.tache_deadline_human || item.tache_date_fin"></span>
                                        </span>
                                    </template>
                                </section>

                                {{-- Ligne 3 : Contexte anti-répétition (masque Apprenant/Projet si déjà filtrés dans les chips) --}}
                                <footer class="flex flex-wrap items-center gap-x-2 gap-y-1 text-xs"
                                        style="color: var(--aui-text-muted);"
                                        data-aui-context-footer
                                        x-show="(!(filters['RealisationProjet.Apprenant_id'] || filters['realisation_projet_id'])) || (!(filters['RealisationProjet.Affectation_projet_id'] || filters['realisation_projet_id'])) || item.mobilisation_ua_label || item.equipe_tache_nom">
                                    <template x-if="!(filters['RealisationProjet.Apprenant_id'] || filters['realisation_projet_id'])">
                                        <span class="inline-flex items-center gap-1.5">
                                            <span class="inline-flex items-center gap-1">
                                                <i class="fas fa-user text-[10px] opacity-75"></i>
                                                <a href="#"
                                                   class="aui-link font-medium"
                                                   title="{{ __('Filtrer par cet apprenant') }}"
                                                   @click.prevent="if (item.affectation_projet_id && item.apprenant_id) { filters['RealisationProjet.Affectation_projet_id'] = String(item.affectation_projet_id); filters['RealisationProjet.Apprenant_id'] = String(item.apprenant_id); applyFilters(); }"
                                                   x-text="item.apprenant_nom || '—'"></a>
                                            </span>
                                            <template x-for="eq in (item.equipes_apprenant || [])" :key="eq.id">
                                                <a href="#"
                                                   class="aui-syscolor-badge text-[10px] transition-opacity hover:opacity-85"
                                                   :data-syscolor="eq.color_slug || $store.activeUi.sysColorSlug(eq.color)"
                                                   @click.prevent="if (item.affectation_projet_id) { filters['RealisationProjet.Affectation_projet_id'] = String(item.affectation_projet_id); filters['tache.equipe_projet_id'] = String(eq.id); applyFilters(); }">
                                                    <i class="fas fa-users text-[9px]"></i>
                                                    <span x-text="eq.nom"></span>
                                                </a>
                                            </template>
                                        </span>
                                    </template>

                                    <template x-if="!(filters['RealisationProjet.Affectation_projet_id'] || filters['realisation_projet_id'])">
                                        <span class="inline-flex items-center gap-1">
                                            <span class="opacity-40" x-show="!(filters['RealisationProjet.Apprenant_id'] || filters['realisation_projet_id'])">·</span>
                                            <i class="fas fa-project-diagram text-[10px] opacity-75"></i>
                                            <a href="#"
                                               class="transition-colors hover:underline"
                                               style="color: var(--aui-text-secondary);"
                                               title="{{ __('Filtrer par ce projet') }}"
                                               @click.prevent="if (item.affectation_projet_id) { filters['RealisationProjet.Affectation_projet_id'] = String(item.affectation_projet_id); applyFilters(); }"
                                               x-text="item.projet_titre || '—'"></a>
                                        </span>
                                    </template>

                                    <template x-if="item.mobilisation_ua_label">
                                        <span class="inline-flex items-center gap-1" style="color: var(--aui-brand);">
                                            <i class="fas fa-cubes text-[10px]"></i>
                                            <span x-text="item.mobilisation_ua_label"></span>
                                        </span>
                                    </template>

                                    <template x-if="item.equipe_tache_nom">
                                        <span class="inline-flex items-center gap-1" :title="item.equipe_tache_description || ''">
                                            <i class="fas fa-user-tag text-[10px]"></i>
                                            <span x-text="item.equipe_tache_nom"></span>
                                        </span>
                                    </template>
                                </footer>

                                {{-- Remarques fixées (citation discrète) --}}
                                <template x-if="item.remarques_formateur_text">
                                    <div class="border-l-2 pl-2.5 text-xs leading-snug"
                                         style="border-color: var(--aui-brand); color: var(--aui-text-secondary);"
                                         title="{{ __('PkgRealisationTache::realisationTache.remarques_formateur') }}">
                                        <i class="fas fa-user-tie mr-1 text-[10px]" style="color: var(--aui-brand);"></i>
                                        <span x-text="item.remarques_formateur_text"></span>
                                    </div>
                                </template>

                                <template x-if="item.remarques_apprenant_text">
                                    <div class="border-l-2 pl-2.5 text-xs leading-snug"
                                         style="border-color: var(--aui-border-strong); color: var(--aui-text-muted);"
                                         title="{{ __('PkgRealisationTache::realisationTache.remarques_apprenant') }}">
                                        <i class="fas fa-comment-dots mr-1 text-[10px]"></i>
                                        <span x-text="item.remarques_apprenant_text"></span>
                                    </div>
                                </template>
                            </article>
                        </td>
                        @endif

                        {{-- Colonne 2 : STATUT (pilule point coloré + badge secondaire + édition inline) --}}
                        <td class="group/etat min-w-[165px] whitespace-normal align-top"
                            :class="{ 'editable-cell cursor-pointer': canInlineEdit(item, 'etat_realisation_tache_id') }"
                            data-gapp-inline-field="etat_realisation_tache_id"
                            :data-id="item.id"
                            @dblclick="startInlineEdit(item, 'etat_realisation_tache_id')">
                            <template x-if="isInlineEditing(item.id, 'etat_realisation_tache_id')">
                                <div class="flex items-center gap-1.5">
                                    <select class="aui-select aui-select-sm flex-1"
                                            :data-gapp-inline-input="item.id + '-etat_realisation_tache_id'"
                                            x-model="inlineEdit.value"
                                            :disabled="inlineEdit.saving"
                                            @change="commitInlineEdit()"
                                            @keydown.escape.prevent="cancelInlineEdit()">
                                        <template x-for="opt in inlineEdit.options" :key="opt.value">
                                            <option :value="opt.value" x-text="opt.label" :selected="String(opt.value) === String(inlineEdit.value)"></option>
                                        </template>
                                    </select>
                                    <button type="button"
                                            class="aui-btn aui-btn-ghost aui-btn-icon-sm shrink-0"
                                            @click="cancelInlineEdit()"
                                            :disabled="inlineEdit.saving"
                                            title="{{ __('Annuler') }}">
                                        <i class="fas fa-times"></i>
                                    </button>
                                </div>
                            </template>

                            <template x-if="!isInlineEditing(item.id, 'etat_realisation_tache_id')">
                                <div class="space-y-1.5 py-0.5">
                                    <div class="flex items-center gap-1.5">
                                        <span class="aui-syscolor-badge inline-flex items-center gap-1.5"
                                              :data-syscolor="item.etat_color_slug || $store.activeUi.sysColorSlug(item.etat_color)"
                                              :title="canInlineEdit(item, 'etat_realisation_tache_id') ? '{{ __('Double-cliquer pour modifier le statut') }}' : ''">
                                            <span class="aui-syscolor-dot"
                                                  :data-syscolor="item.etat_color_slug || $store.activeUi.sysColorSlug(item.etat_color)"></span>
                                            <span x-text="item.etat_nom || '—'"></span>
                                        </span>
                                        <template x-if="canInlineEdit(item, 'etat_realisation_tache_id')">
                                            <button type="button"
                                                    class="aui-btn aui-btn-ghost aui-btn-icon-sm opacity-0 transition-opacity group-hover/etat:opacity-100 focus:opacity-100"
                                                    @click.stop="startInlineEdit(item, 'etat_realisation_tache_id')"
                                                    title="{{ __('Modifier le statut rapidement') }}"
                                                    aria-label="{{ __('Modifier le statut rapidement') }}">
                                                <i class="fas fa-pen text-[10px]"></i>
                                            </button>
                                        </template>
                                    </div>

                                    <template x-if="item.is_rattrapage">
                                        <div>
                                            <span class="aui-badge aui-badge-warning text-[11px]" title="{{ __('Prototype passé par un rattrapage') }}">
                                                <i class="fas fa-exclamation-triangle mr-1 text-[10px]"></i>{{ __('Rattrapage') }}
                                            </span>
                                        </div>
                                    </template>

                                    <template x-for="rev in (item.revisions_before_priority || [])" :key="rev.id">
                                        <div class="flex items-center gap-1.5 text-[11px]" style="color: var(--aui-status-warning-text);" :title="'Révision : ' + rev.titre">
                                            <i class="fas fa-redo text-[10px]"></i>
                                            <span class="truncate" x-text="rev.titre"></span>
                                        </div>
                                    </template>

                                    <div class="flex flex-wrap items-center gap-x-2 gap-y-0.5 text-[11px]" style="color: var(--aui-text-muted);">
                                        <template x-if="item.note !== null && item.note !== undefined">
                                            <span class="inline-flex items-center gap-1 font-medium aui-tabular" style="color: var(--aui-text);" :title="'Note : ' + item.note">
                                                <i :class="(item.tache_bareme !== null && Number(item.tache_bareme) !== Number(item.bareme_total_notes)) ? 'fas fa-exclamation-triangle' : 'fas fa-star'"
                                                   class="text-[10px]"
                                                   :style="{ color: (item.tache_bareme !== null && Number(item.tache_bareme) !== Number(item.bareme_total_notes)) ? 'var(--aui-status-warning-text)' : 'var(--aui-brand)' }"></i>
                                                <span x-text="item.note + ' / ' + (item.bareme_total_notes ?? item.tache_bareme ?? 0)"></span>
                                            </span>
                                        </template>
                                        <template x-if="item.last_modified_human">
                                            <span class="inline-flex items-center gap-1" title="{{ __('Date de dernière modification') }}">
                                                <i class="far fa-clock text-[10px]"></i>
                                                <span x-text="item.last_modified_human"></span>
                                            </span>
                                        </template>
                                    </div>

                                    <template x-if="item.apprenant_live_coding">
                                        <div class="flex items-center gap-1.5 text-[11px]" style="color: var(--aui-brand);" title="{{ __('Apprenant chargé de live coding') }}">
                                            <i class="fas fa-laptop-code text-[10px]"></i>
                                            <span x-text="item.apprenant_live_coding"></span>
                                        </div>
                                    </template>
                                </div>
                            </template>
                        </td>

                        {{-- Colonne 3 : PROGRESSION CLASSE (visible pour tous les rôles, cliquable pour filtrer sur la tâche) --}}
                        <td class="min-w-[140px] max-w-[180px] align-top">
                            <template x-if="item.progression_collective !== null && item.progression_collective !== undefined">
                                <button type="button"
                                        data-aui-filter-tache-btn
                                        class="group block w-full space-y-1.5 rounded-md p-1 text-left transition-colors hover:bg-[var(--aui-surface-hover)]"
                                        :aria-pressed="(String(filters['tache_id'] || '') === String(item.tache_id)).toString()"
                                        :title="String(filters['tache_id'] || '') === String(item.tache_id) ? '{{ __('Afficher toutes les tâches du projet') }}' : '{{ __('Voir toutes les réalisations de cette tâche') }} (' + Math.round(item.progression_collective) + '%)'"
                                        @click.stop="if (item.affectation_projet_id && item.tache_id) { if (String(filters['tache_id'] || '') === String(item.tache_id)) { filters['tache_id'] = ''; applyFilters(); } else { filters['RealisationProjet.Affectation_projet_id'] = String(item.affectation_projet_id); filters['tache_id'] = String(item.tache_id); applyFilters(); } }">
                                    <div class="flex items-center justify-between text-xs aui-tabular">
                                        <strong class="font-semibold"
                                                :style="{ color: item.progression_collective >= 60 ? 'var(--aui-status-success-text)' : (item.progression_collective >= 30 ? 'var(--aui-status-warning-text)' : 'var(--aui-text)') }"
                                                x-text="Math.round(item.progression_collective) + '%'"></strong>
                                        <i class="fas fa-users text-[10px] transition-opacity"
                                           :class="String(filters['tache_id'] || '') === String(item.tache_id) ? 'opacity-100' : 'opacity-0 group-hover:opacity-75'"
                                           style="color: var(--aui-brand);"></i>
                                    </div>
                                    <div class="aui-progress">
                                        <div class="aui-progress-bar"
                                             :style="{
                                                 width: Math.min(100, Math.max(0, Number(item.progression_collective || 0))) + '%',
                                                 backgroundColor: item.progression_collective >= 60 ? 'var(--aui-status-success)' : (item.progression_collective >= 30 ? 'var(--aui-status-warning)' : 'var(--aui-brand)')
                                             }"></div>
                                    </div>
                                </button>
                            </template>
                            <template x-if="item.progression_collective === null || item.progression_collective === undefined">
                                <span class="text-xs" style="color: var(--aui-text-muted);">—</span>
                            </template>
                        </td>

                        {{-- Colonne 4 : LIVRABLES (pilules compactes horizontales .aui-deliverable-pill) --}}
                        <td class="min-w-[180px] max-w-[280px] whitespace-normal align-top">
                            <template x-if="(item.livrables_visibles || []).length === 0">
                                <span class="text-xs" style="color: var(--aui-text-muted);" title="{{ __('Aucun livrable attendu.') }}">—</span>
                            </template>

                            <div class="flex flex-wrap items-center gap-1.5"
                                 data-aui-livrables-pills
                                 x-show="(item.livrables_visibles || []).length > 0">
                                <template x-for="liv in (item.livrables_visibles || [])" :key="liv.id">
                                    <div class="inline-flex flex-wrap items-center gap-1">
                                        <template x-if="!liv.manquant && liv.lien">
                                            <a :href="liv.lien"
                                               target="_blank"
                                               rel="noopener"
                                               class="aui-deliverable-pill"
                                               :title="liv.sous_titre ? (liv.titre + ' — ' + liv.sous_titre) : (liv.titre || '')">
                                                <i :class="liv.icon || 'fas fa-file-alt'"
                                                   class="shrink-0 text-[11px]"
                                                   style="color: var(--aui-status-success-text);"></i>
                                                <span class="truncate" x-text="liv.titre || '—'"></span>
                                            </a>
                                        </template>
                                        <template x-if="!liv.manquant && !liv.lien">
                                            <span class="aui-deliverable-pill"
                                                  :title="liv.sous_titre || liv.titre || ''">
                                                <i :class="liv.icon || 'fas fa-check-circle'"
                                                   class="shrink-0 text-[11px]"
                                                   style="color: var(--aui-status-success-text);"></i>
                                                <span class="truncate" x-text="liv.titre || '—'"></span>
                                            </span>
                                        </template>
                                        <template x-if="liv.manquant">
                                            <span class="aui-deliverable-pill aui-deliverable-pill-warning"
                                                  :title="(liv.titre || '') + ' ({{ __('Manquant') }})'">
                                                <i class="fas fa-exclamation-circle shrink-0 text-[11px]"></i>
                                                <span class="truncate" x-text="liv.titre || '{{ __('Manquant') }}'"></span>
                                            </span>
                                        </template>
                                        <template x-if="!liv.manquant && liv.dev_url">
                                            <a :href="liv.dev_url"
                                               target="_blank"
                                               rel="noopener"
                                               class="aui-deliverable-pill aui-deliverable-pill-code"
                                               title="{{ __('Ouvrir le code dans l’éditeur web VS Code (.dev)') }}">
                                                <i class="fas fa-code text-[10px]"></i>
                                                <span>.dev</span>
                                            </a>
                                        </template>
                                    </div>
                                </template>
                            </div>
                        </td>

                        {{-- Colonne 5 : ACTIONS (Gapp Native primary_kebab : bouton(s) principal(aux) + <x-ui.row-kebab>) --}}
                        <td class="crud-actions-cell text-right align-top">
                            <div class="inline-flex items-center justify-end gap-1.5" data-gapp-row-actions="primary_kebab">
                                <template x-if="item.can_manage_livrables && (item.livrables_manquants_count || 0) > 0">
                                    <button type="button"
                                            data-gapp-primary-action="livrables"
                                            @click.prevent="window.dispatchEvent(new CustomEvent('realisation-tache:open-livrables', { detail: { channel: channel, item: item } }))"
                                            class="aui-btn aui-btn-soft aui-btn-xs"
                                            title="{{ __('Déposer les livrables') }}">
                                        <span>{{ __('Déposer') }}</span>
                                    </button>
                                </template>

                                <template x-if="permissions.edit && canItem('update', item.id)">
                                    <a :href="urls.index + '?modal=edit&id=' + item.id"
                                       @click.prevent="openEdit(item)"
                                       data-gapp-primary-action="edit"
                                       class="aui-btn aui-btn-soft aui-btn-xs"
                                       title="{{ $primaryEditLabel }}">
                                        <span>{{ $primaryEditLabel }}</span>
                                    </a>
                                </template>

                                <x-ui.row-kebab>
                                    <template x-if="item.affectation_projet_id && item.tache_id">
                                        <button type="button"
                                                class="aui-kebab-item"
                                                @click.prevent="close(); if (String(filters['tache_id'] || '') === String(item.tache_id)) { filters['tache_id'] = ''; applyFilters(); } else { filters['RealisationProjet.Affectation_projet_id'] = String(item.affectation_projet_id); filters['tache_id'] = String(item.tache_id); applyFilters(); }">
                                            <i class="fas fa-users w-3.5 text-center"></i>
                                            <span x-text="String(filters['tache_id'] || '') === String(item.tache_id) ? '{{ __('Toutes les tâches du projet') }}' : '{{ __('Toutes les réalisations') }}'"></span>
                                        </button>
                                    </template>

                                    <template x-if="item.can_manage_livrables && (item.livrables_visibles || []).length > 0">
                                        <button type="button"
                                                class="aui-kebab-item"
                                                @click.prevent="close(); window.dispatchEvent(new CustomEvent('realisation-tache:open-livrables', { detail: { channel: channel, item: item } }))">
                                            <i class="fas fa-file-alt w-3.5 text-center"></i>
                                            <span>{{ __('Gérer les livrables') }}</span>
                                        </button>
                                    </template>

                                    <template x-if="permissions.show && canItem('view', item.id)">
                                        <a :href="urls.show.replace(':id', item.id)"
                                           @click.prevent="close(); openShow(item)"
                                           class="aui-kebab-item">
                                            <i class="fas fa-eye w-3.5 text-center"></i>
                                            <span>{{ __('Core::msg.show') }}</span>
                                        </a>
                                    </template>

                                    <template x-if="permissions.destroy && canItem('delete', item.id)">
                                        <button type="button"
                                                class="aui-kebab-item aui-kebab-item-danger"
                                                @click="close(); deleteItem(item)">
                                            <i class="fas fa-trash-alt w-3.5 text-center"></i>
                                            <span>{{ __('Core::msg.delete') }}</span>
                                        </button>
                                    </template>
                                </x-ui.row-kebab>
                            </div>
                        </td>
                    </tr>
                </template>
            </tbody>
        </table>
    </div>

    <div class="aui-card-footer flex flex-col items-center justify-between gap-3 md:flex-row">
        <div class="flex items-center gap-2 text-xs" style="color: var(--aui-text-muted);">
            <span>{{ __('Afficher') }}</span>
            <select class="aui-select aui-select-sm w-auto"
                    :value="perPage"
                    @change="setPerPage($event.target.value)">
                <template x-for="size in perPageOptions" :key="size">
                    <option :value="size" x-text="size" :selected="size === perPage"></option>
                </template>
            </select>
            <span class="aui-tabular">
                <span x-text="meta.from || 0"></span>-<span x-text="meta.to || 0"></span>
                {{ __('sur') }}
                <strong style="color: var(--aui-text);" x-text="meta.total || 0"></strong>
            </span>
        </div>

        <nav aria-label="Pagination" x-show="(meta.last_page || 1) > 1" x-cloak>
            <ul class="aui-pagination">
                <li>
                    <button type="button"
                            class="aui-page-btn"
                            :disabled="(meta.current_page || 1) <= 1"
                            @click="goToPage((meta.current_page || 1) - 1)">&laquo;</button>
                </li>

                <template x-for="(p, idx) in paginationPages" :key="idx">
                    <li>
                        <button type="button"
                                class="aui-page-btn"
                                :class="{ 'is-active': p === meta.current_page }"
                                :disabled="p === '...'"
                                @click="goToPage(p)"
                                x-text="p"></button>
                    </li>
                </template>

                <li>
                    <button type="button"
                            class="aui-page-btn"
                            :disabled="(meta.current_page || 1) >= (meta.last_page || 1)"
                            @click="goToPage((meta.current_page || 1) + 1)">&raquo;</button>
                </li>
            </ul>
        </nav>
    </div>
</div>
@endsection
