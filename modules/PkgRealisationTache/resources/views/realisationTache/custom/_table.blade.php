@extends('PkgRealisationTache::realisationTache._table')

@php
    $isMany = $isMany ?? false;
    $channelSlug = $channelSlug ?? 'realisationTache';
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
                        {{ ucfirst(__('PkgRealisationTache::etatRealisationTache.singular')) }}
                    </th>
                    <th class="cursor-pointer select-none" :class="sortClass('nombre_livrables')" @click="toggleSort('nombre_livrables')">
                        {{ ucfirst(__('PkgRealisationTache::realisationTache.nombre_livrables')) }}
                    </th>
                    <th class="crud-actions-header text-right">{{ __('Core::msg.action') }}</th>
                </tr>
            </thead>
            <tbody>
                <template x-if="!loading && items.length === 0">
                    <tr>
                        <td colspan="{{ $isMany ? 4 : 5 }}" class="py-10 text-center text-sm" style="color: var(--aui-text-muted);">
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

                        @if(!$isMany)
                        <td class="min-w-[290px] max-w-[490px] whitespace-normal align-top">
                            <article class="space-y-2 py-0.5"
                                     :class="(item.equipe_color_slug || item.equipe_color) ? 'aui-syscolor-border pl-2.5' : ''"
                                     :data-syscolor="(item.equipe_color_slug || item.equipe_color) ? (item.equipe_color_slug || $store.activeUi.sysColorSlug(item.equipe_color)) : null">

                                {{-- Alerte inactivité --}}
                                <template x-if="item.inactivite_info">
                                    <div class="flex flex-wrap items-center justify-between gap-2 rounded-md border px-2.5 py-1.5 text-xs"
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

                                {{-- Ligne 1 : Numéro discret + Titre (lien direct du tutoriel) + Bouton dédié Réalisations de cette tâche --}}
                                <header class="flex items-start justify-between gap-2">
                                    <div class="flex min-w-0 flex-1 items-start gap-2">
                                        <template x-if="item.tache_number !== null && item.tache_number !== undefined">
                                            <span class="mt-0.5 inline-flex h-5 min-w-[1.5rem] shrink-0 items-center justify-center rounded-md border px-1 text-[11px] font-semibold aui-tabular"
                                                  style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle); color: var(--aui-text-secondary);"
                                                  x-text="item.tache_number"></span>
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
                                    </div>

                                    <template x-if="item.affectation_projet_id && item.tache_id">
                                        <button type="button"
                                                data-aui-filter-tache-btn
                                                class="aui-btn aui-btn-icon-sm aui-tooltip shrink-0"
                                                :class="String(filters['tache_id'] || '') === String(item.tache_id) ? 'aui-btn-soft' : 'aui-btn-ghost'"
                                                :aria-pressed="(String(filters['tache_id'] || '') === String(item.tache_id)).toString()"
                                                :data-aui-tooltip="String(filters['tache_id'] || '') === String(item.tache_id) ? '{{ __('Afficher toutes les tâches du projet') }}' : '{{ __('Voir toutes les réalisations de cette tâche') }}'"
                                                :aria-label="String(filters['tache_id'] || '') === String(item.tache_id) ? '{{ __('Afficher toutes les tâches du projet') }}' : '{{ __('Voir toutes les réalisations de cette tâche') }}'"
                                                @click.prevent="if (String(filters['tache_id'] || '') === String(item.tache_id)) { filters['tache_id'] = ''; applyFilters(); } else { filters['RealisationProjet.Affectation_projet_id'] = String(item.affectation_projet_id); filters['tache_id'] = String(item.tache_id); applyFilters(); }">
                                            <i class="fas fa-users text-[11px]"></i>
                                        </button>
                                    </template>
                                </header>

                                {{-- Ligne 2 : Badges métier utiles uniquement (zéro badge négatif) --}}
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
                                            <i class="fas fa-layer-group mr-1 text-[10px]"></i>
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

                                <template x-if="item.tache_description_excerpt">
                                    <p class="line-clamp-2 text-xs leading-relaxed" style="color: var(--aui-text-muted);" x-text="item.tache_description_excerpt"></p>
                                </template>

                                {{-- Ligne 3 : Contexte fluide sur une ligne (Apprenant · Équipes · Projet · UA) --}}
                                <footer class="flex flex-wrap items-center gap-x-2 gap-y-1 text-xs" style="color: var(--aui-text-muted);">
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

                                    <span class="opacity-40">·</span>

                                    <span class="inline-flex items-center gap-1">
                                        <i class="fas fa-project-diagram text-[10px] opacity-75"></i>
                                        <a href="#"
                                           class="transition-colors hover:underline"
                                           style="color: var(--aui-text-secondary);"
                                           title="{{ __('Filtrer par ce projet') }}"
                                           @click.prevent="if (item.affectation_projet_id) { filters['RealisationProjet.Affectation_projet_id'] = String(item.affectation_projet_id); applyFilters(); }"
                                           x-text="item.projet_titre || '—'"></a>
                                    </span>

                                    <template x-if="item.mobilisation_ua_label">
                                        <span class="inline-flex items-center gap-1" style="color: var(--aui-brand);">
                                            <span class="opacity-40" style="color: var(--aui-text-muted);">·</span>
                                            <i class="fas fa-cubes text-[10px]"></i>
                                            <span x-text="item.mobilisation_ua_label"></span>
                                        </span>
                                    </template>

                                    <template x-if="item.equipe_tache_nom">
                                        <span class="inline-flex items-center gap-1" :title="item.equipe_tache_description || ''">
                                            <span class="opacity-40">·</span>
                                            <i class="fas fa-user-tag text-[10px]"></i>
                                            <span x-text="item.equipe_tache_nom"></span>
                                        </span>
                                    </template>
                                </footer>

                                {{-- Remarques fixées (citation fine sans lourdeur) --}}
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

                        {{-- Colonne État (inline edit V3 + barre progression collective + métadonnées compactes) --}}
                        <td class="group/etat min-w-[215px] whitespace-normal align-top"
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
                                <div class="space-y-2 py-0.5">
                                    <div class="flex items-center justify-between gap-1.5">
                                        <div class="flex flex-wrap items-center gap-1.5">
                                            <span class="aui-syscolor-badge"
                                                  :data-syscolor="item.etat_color_slug || $store.activeUi.sysColorSlug(item.etat_color)"
                                                  :title="canInlineEdit(item, 'etat_realisation_tache_id') ? '{{ __('Double-cliquer pour modifier l’état') }}' : ''"
                                                  x-text="item.etat_nom || '—'"></span>
                                            <template x-if="item.is_rattrapage">
                                                <span class="aui-badge aui-badge-warning text-[11px]" title="{{ __('Prototype passé par un rattrapage') }}">
                                                    <i class="fas fa-redo-alt mr-1 text-[10px]"></i>{{ __('Rattrapage') }}
                                                </span>
                                            </template>
                                        </div>
                                        <template x-if="canInlineEdit(item, 'etat_realisation_tache_id')">
                                            <button type="button"
                                                    class="aui-btn aui-btn-ghost aui-btn-icon-sm opacity-0 transition-opacity group-hover/etat:opacity-100 focus:opacity-100"
                                                    @click.stop="startInlineEdit(item, 'etat_realisation_tache_id')"
                                                    title="{{ __('Modifier l’état rapidement') }}"
                                                    aria-label="{{ __('Modifier l’état rapidement') }}">
                                                <i class="fas fa-pen text-[10px]"></i>
                                            </button>
                                        </template>
                                    </div>

                                    {{-- Progression collective (barre .aui-progress cliquable pour voir toutes les réalisations) --}}
                                    <template x-if="item.progression_collective !== null && item.progression_collective !== undefined">
                                        <button type="button"
                                                class="block w-full space-y-1 text-left transition-opacity hover:opacity-85"
                                                :title="'{{ __('Voir toutes les réalisations de cette tâche') }} (' + Math.round(item.progression_collective) + '%)'"
                                                @click.stop="if (item.affectation_projet_id && item.tache_id) { filters['RealisationProjet.Affectation_projet_id'] = String(item.affectation_projet_id); filters['tache_id'] = String(item.tache_id); applyFilters(); }">
                                            <div class="flex items-center justify-between text-[11px] aui-tabular" style="color: var(--aui-text-muted);">
                                                <span>{{ __('Classe') }}</span>
                                                <strong :style="{ color: item.progression_collective >= 60 ? 'var(--aui-status-success-text)' : (item.progression_collective >= 30 ? 'var(--aui-status-warning-text)' : 'var(--aui-text-secondary)') }"
                                                        x-text="Math.round(item.progression_collective) + '%'"></strong>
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

                                    {{-- Métadonnées compactes (dernière modif + note) --}}
                                    <div class="flex flex-wrap items-center gap-x-2.5 gap-y-1 text-xs" style="color: var(--aui-text-muted);">
                                        <template x-if="item.last_modified_human">
                                            <span class="inline-flex items-center gap-1" title="{{ __('Date de dernière modification') }}">
                                                <i class="far fa-clock text-[10px]"></i>
                                                <span x-text="item.last_modified_human"></span>
                                            </span>
                                        </template>

                                        <template x-if="item.note !== null && item.note !== undefined">
                                            <span class="inline-flex items-center gap-1 font-medium aui-tabular" style="color: var(--aui-text);" :title="'Note : ' + item.note">
                                                <i :class="(item.tache_bareme !== null && Number(item.tache_bareme) !== Number(item.bareme_total_notes)) ? 'fas fa-exclamation-triangle' : 'fas fa-star'"
                                                   class="text-[10px]"
                                                   :style="{ color: (item.tache_bareme !== null && Number(item.tache_bareme) !== Number(item.bareme_total_notes)) ? 'var(--aui-status-warning-text)' : 'var(--aui-brand)' }"></i>
                                                <span x-text="item.note + ' / ' + (item.bareme_total_notes ?? item.tache_bareme ?? 0)"></span>
                                            </span>
                                        </template>
                                    </div>

                                    <template x-for="rev in (item.revisions_before_priority || [])" :key="rev.id">
                                        <div class="flex items-center gap-1.5 text-xs" style="color: var(--aui-status-warning-text);" :title="'Révision : ' + rev.titre">
                                            <i class="fas fa-redo text-[10px]"></i>
                                            <span class="truncate" x-text="rev.titre"></span>
                                        </div>
                                    </template>

                                    <template x-if="item.previous_task_etat">
                                        <div class="flex items-center gap-1.5 text-[11px]" style="color: var(--aui-text-muted);" :title="'Tâche précédente : ' + item.previous_task_etat.titre">
                                            <i class="fas fa-arrow-left text-[10px]"></i>
                                            <span x-text="item.previous_task_etat.etat_nom"></span>
                                        </div>
                                    </template>

                                    <template x-if="item.apprenant_live_coding">
                                        <div class="flex items-center gap-1.5 text-xs" style="color: var(--aui-brand);" title="{{ __('Apprenant chargé de live coding') }}">
                                            <i class="fas fa-laptop-code text-[10px]"></i>
                                            <span x-text="item.apprenant_live_coding"></span>
                                        </div>
                                    </template>
                                </div>
                            </template>
                        </td>

                        {{-- Colonne Livrables (liste fluide sans cadre, harmonisée avec Tâche et État) --}}
                        <td class="min-w-[210px] max-w-[330px] whitespace-normal align-top">
                            <template x-if="(item.livrables_visibles || []).length === 0">
                                <span class="text-xs" style="color: var(--aui-text-muted);" title="{{ __('Aucun livrable attendu.') }}">—</span>
                            </template>

                            <ul class="divide-y"
                                style="border-color: var(--aui-border);"
                                data-aui-livrables-flat-list
                                x-show="(item.livrables_visibles || []).length > 0">
                                <template x-for="liv in (item.livrables_visibles || [])" :key="liv.id">
                                    <li class="flex items-start gap-2 py-1.5 text-xs first:pt-0 last:pb-0">
                                        <i :class="liv.manquant ? 'fas fa-exclamation-circle' : (liv.icon || 'fas fa-check-circle')"
                                           class="mt-0.5 shrink-0 text-[11px]"
                                           :style="{ color: liv.manquant ? 'var(--aui-status-warning-text)' : 'var(--aui-status-success-text)' }"></i>
                                        <div class="min-w-0 flex-1">
                                            <div class="flex flex-wrap items-center justify-between gap-1.5">
                                                <template x-if="!liv.manquant && liv.lien">
                                                    <a :href="liv.lien"
                                                       target="_blank"
                                                       rel="noopener"
                                                       class="aui-link font-medium leading-snug"
                                                       x-text="liv.titre || '—'"></a>
                                                </template>
                                                <template x-if="liv.manquant || !liv.lien">
                                                    <span class="font-medium leading-snug"
                                                          :style="{ color: liv.manquant ? 'var(--aui-text-secondary)' : 'var(--aui-text)' }"
                                                          x-text="liv.titre || '—'"></span>
                                                </template>

                                                <template x-if="liv.manquant">
                                                    <span class="aui-badge aui-badge-warning ml-auto text-[10px]">{{ __('Manquant') }}</span>
                                                </template>

                                                <template x-if="!liv.manquant && liv.dev_url">
                                                    <a :href="liv.dev_url"
                                                       target="_blank"
                                                       rel="noopener"
                                                       class="aui-btn aui-btn-ghost aui-btn-xs ml-auto px-1.5 py-0.5 text-[11px]"
                                                       title="{{ __('Ouvrir le code dans l’éditeur web VS Code (.dev)') }}">
                                                        <i class="fas fa-code text-[10px]"></i>
                                                        <span>.dev</span>
                                                    </a>
                                                </template>
                                            </div>
                                            <template x-if="liv.sous_titre && !liv.manquant">
                                                <div class="mt-0.5 truncate text-[11px]" style="color: var(--aui-text-muted);" x-text="liv.sous_titre"></div>
                                            </template>
                                        </div>
                                    </li>
                                </template>
                            </ul>
                        </td>

                        <td class="crud-actions-cell text-right align-top">
                            <div class="inline-flex items-center justify-end gap-1">
                                <template x-if="item.can_manage_livrables && (item.livrables_visibles || []).length > 0">
                                    <button type="button"
                                            @click.prevent="window.dispatchEvent(new CustomEvent('realisation-tache:open-livrables', { detail: { channel: channel, item: item } }))"
                                            class="aui-btn aui-btn-icon-sm inline-flex"
                                            :class="(item.livrables_manquants_count || 0) > 0 ? 'aui-btn-soft' : 'aui-btn-ghost'"
                                            :title="(item.livrables_manquants_count || 0) > 0 ? '{{ __('Déposer les livrables') }}' : '{{ __('Afficher les livrables') }}'"
                                            :aria-label="(item.livrables_manquants_count || 0) > 0 ? '{{ __('Déposer les livrables') }}' : '{{ __('Afficher les livrables') }}'">
                                        <i class="fas fa-file-alt"></i>
                                    </button>
                                </template>

                                <template x-if="permissions.edit && canItem('update', item.id)">
                                    <a :href="urls.index + '?modal=edit&id=' + item.id"
                                       @click.prevent="openEdit(item)"
                                       class="aui-btn aui-btn-ghost aui-btn-icon-sm"
                                       title="{{ __('Core::msg.edit') }}">
                                        <i class="fas fa-pen-square"></i>
                                    </a>
                                </template>

                                <template x-if="permissions.show && canItem('view', item.id)">
                                    <a :href="urls.show.replace(':id', item.id)"
                                       @click.prevent="openShow(item)"
                                       class="aui-btn aui-btn-ghost aui-btn-icon-sm"
                                       title="{{ __('Core::msg.show') }}">
                                        <i class="fas fa-info-circle"></i>
                                    </a>
                                </template>

                                <template x-if="permissions.destroy && canItem('delete', item.id)">
                                    <button type="button"
                                            @click="deleteItem(item)"
                                            class="aui-btn aui-btn-danger-soft aui-btn-icon-sm"
                                            title="{{ __('Core::msg.delete') }}">
                                        <i class="fas fa-trash"></i>
                                    </button>
                                </template>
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
