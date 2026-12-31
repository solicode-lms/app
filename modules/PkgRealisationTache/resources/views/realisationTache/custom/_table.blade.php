@extends('PkgRealisationTache::realisationTache._table')

@php
    $isMany = $isMany ?? false;
    $channelSlug = $channelSlug ?? 'realisationTache';
@endphp

@section('realisationTache-table')
<div id="{{ $channelSlug }}-data-container" class="data-container">
    <div class="crud-card-body overflow-x-auto" id="{{ $channelSlug }}-crud-card-body">
        <table class="aui-table w-full">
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
                    <tr :id="'{{ $channelSlug }}-row-' + item.id" :data-id="item.id">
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
                        <td class="min-w-[260px] max-w-[440px] whitespace-normal align-top">
                            <article class="space-y-2 rounded-lg border p-3"
                                     style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);"
                                     :class="(item.equipe_color_slug || item.equipe_color) ? 'aui-syscolor-border' : ''"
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

                                <header class="space-y-0.5">
                                    <div class="flex items-start gap-1.5 text-sm font-semibold leading-snug">
                                        <a href="#"
                                           class="hover:underline"
                                           style="color: var(--aui-text);"
                                           @click.prevent="if (item.affectation_projet_id && item.tache_id) { filters['RealisationProjet.Affectation_projet_id'] = String(item.affectation_projet_id); filters['tache_id'] = String(item.tache_id); applyFilters(); } else { openShow(item); }"
                                           title="{{ __('Filtrer par cette tâche') }}"
                                           x-text="item.tache_display_title || item.tache_titre || '—'"></a>

                                        <template x-if="item.chapitre_url">
                                            <a :href="item.chapitre_url"
                                               target="_blank"
                                               rel="noopener"
                                               class="aui-link mt-0.5 shrink-0 text-xs"
                                               title="{{ __('Consulter le chapitre') }}">
                                                <i class="fas fa-external-link-alt"></i>
                                            </a>
                                        </template>
                                    </div>

                                    <template x-if="item.phase_evaluation_label">
                                        <div class="text-xs" style="color: var(--aui-text-muted);">
                                            <i class="fas fa-layer-group mr-1"></i>
                                            {{ ucfirst(__('PkgCompetences::phaseEvaluation.singular')) }} :
                                            <strong style="color: var(--aui-text);" x-text="item.phase_evaluation_label"></strong>
                                        </div>
                                    </template>
                                </header>

                                <template x-if="item.tache_description_excerpt">
                                    <p class="text-xs leading-relaxed" style="color: var(--aui-text-muted);" x-text="item.tache_description_excerpt"></p>
                                </template>

                                <section class="flex flex-wrap items-center gap-1.5 text-xs">
                                    <template x-if="item.type_chapitre_label">
                                        <span class="aui-badge"
                                              :class="item.type_chapitre_badge_class === 'badge-success' ? 'aui-badge-success' : (item.type_chapitre_badge_class === 'badge-warning' ? 'aui-badge-warning' : (item.type_chapitre_badge_class === 'badge-danger' ? 'aui-badge-danger' : 'aui-badge-info'))"
                                              title="{{ __('PkgCompetences::chapitre.type_chapitre') }}">
                                            <i class="fas fa-tag mr-1"></i>
                                            <span x-text="item.type_chapitre_label"></span>
                                        </span>
                                    </template>

                                    <template x-if="item.is_live_coding_eligible">
                                        <span class="aui-badge aui-badge-brand aui-tabular"
                                              :title="'Seuil : ' + item.seuil_live_coding + '%' + (item.progression_collective !== null ? (' — Classe : ' + Math.round(item.progression_collective) + '%') : '')">
                                            <i class="fas fa-laptop-code mr-1"></i>
                                            <span>Live Coding : <strong x-text="item.seuil_live_coding + '%'"></strong></span>
                                            <template x-if="item.progression_collective !== null">
                                                <span class="ml-1 rounded-full px-1.5 py-0.2 text-[10px] font-semibold"
                                                      :style="item.progression_collective >= item.seuil_live_coding
                                                          ? { backgroundColor: 'var(--aui-status-success-soft)', color: 'var(--aui-status-success-text)' }
                                                          : { backgroundColor: 'var(--aui-surface)', color: 'var(--aui-text-muted)' }"
                                                      x-text="Math.round(item.progression_collective) + '%'"></span>
                                            </template>
                                        </span>
                                    </template>

                                    <template x-if="!item.is_live_coding_eligible">
                                        <span class="aui-badge aui-badge-neutral">
                                            <i class="fas fa-video-slash mr-1 opacity-70"></i>{{ __('Sans Live Coding') }}
                                        </span>
                                    </template>

                                    <template x-if="item.is_live_coding">
                                        <span class="aui-badge aui-badge-success">
                                            <i class="fas fa-video mr-1"></i>{{ __('Démonstrateur') }}
                                        </span>
                                    </template>

                                    <template x-if="item.tache_date_debut || item.tache_date_fin">
                                        <span class="aui-badge"
                                              :class="item.tache_deadline_is_late ? 'aui-badge-danger' : 'aui-badge-neutral'">
                                            <i class="far fa-calendar-alt mr-1"></i>
                                            <span x-show="item.tache_date_debut" x-text="item.tache_date_debut"></span>
                                            <i class="fas fa-arrow-right mx-1 text-[9px]" x-show="item.tache_date_debut && item.tache_date_fin"></i>
                                            <span x-show="item.tache_date_fin"
                                                  :title="item.tache_date_fin"
                                                  x-text="item.tache_deadline_human || item.tache_date_fin"></span>
                                        </span>
                                    </template>
                                </section>

                                <template x-if="item.remarques_formateur_text">
                                    <section class="rounded-md border px-2.5 py-1.5 text-xs"
                                             style="border-color: var(--aui-border); background-color: var(--aui-surface); color: var(--aui-text);"
                                             title="{{ __('PkgRealisationTache::realisationTache.remarques_formateur') }}">
                                        <i class="fas fa-user-tie mr-1" style="color: var(--aui-brand);"></i>
                                        <span x-text="item.remarques_formateur_text"></span>
                                    </section>
                                </template>

                                <template x-if="item.remarques_apprenant_text">
                                    <section class="rounded-md border px-2.5 py-1.5 text-xs"
                                             style="border-color: var(--aui-border); background-color: var(--aui-surface); color: var(--aui-text);"
                                             title="{{ __('PkgRealisationTache::realisationTache.remarques_apprenant') }}">
                                        <i class="fas fa-user mr-1" style="color: var(--aui-brand);"></i>
                                        <span x-text="item.remarques_apprenant_text"></span>
                                    </section>
                                </template>

                                <footer class="space-y-1 border-t pt-2 text-xs" style="border-color: var(--aui-border); color: var(--aui-text-muted);">
                                    <div>
                                        <i class="fas fa-project-diagram mr-1"></i>
                                        <strong>{{ __('Projet :') }}</strong>
                                        <a href="#"
                                           class="hover:underline"
                                           style="color: var(--aui-text);"
                                           @click.prevent="if (item.affectation_projet_id) { filters['RealisationProjet.Affectation_projet_id'] = String(item.affectation_projet_id); applyFilters(); }"
                                           x-text="item.projet_titre || '—'"></a>
                                    </div>

                                    <template x-if="item.mobilisation_ua_label">
                                        <div style="color: var(--aui-brand);">
                                            <i class="fas fa-cubes mr-1"></i>
                                            <strong>{{ __('Mobilisation UA :') }}</strong>
                                            <span x-text="item.mobilisation_ua_label"></span>
                                        </div>
                                    </template>

                                    <template x-if="item.equipe_tache_nom">
                                        <div>
                                            <i class="fas fa-user-tag mr-1"></i>
                                            <strong>{{ __('Tâche d’équipe :') }}</strong>
                                            <span :title="item.equipe_tache_description || ''" x-text="item.equipe_tache_nom"></span>
                                        </div>
                                    </template>

                                    <div class="flex flex-wrap items-center gap-1.5 pt-0.5">
                                        <span>
                                            <i class="fas fa-user mr-1"></i>
                                            <strong>{{ __('Apprenant :') }}</strong>
                                            <a href="#"
                                               class="aui-link font-medium"
                                               @click.prevent="if (item.affectation_projet_id && item.apprenant_id) { filters['RealisationProjet.Affectation_projet_id'] = String(item.affectation_projet_id); filters['RealisationProjet.Apprenant_id'] = String(item.apprenant_id); applyFilters(); }"
                                               x-text="item.apprenant_nom || '—'"></a>
                                        </span>

                                        <template x-for="eq in (item.equipes_apprenant || [])" :key="eq.id">
                                            <a href="#"
                                               class="aui-syscolor-badge text-[11px] transition-opacity hover:opacity-85"
                                               :data-syscolor="eq.color_slug || $store.activeUi.sysColorSlug(eq.color)"
                                               @click.prevent="if (item.affectation_projet_id) { filters['RealisationProjet.Affectation_projet_id'] = String(item.affectation_projet_id); filters['tache.equipe_projet_id'] = String(eq.id); applyFilters(); }">
                                                <i class="fas fa-users text-[10px]"></i>
                                                <span x-text="eq.nom"></span>
                                            </a>
                                        </template>
                                    </div>
                                </footer>
                            </article>
                        </td>
                        @endif

                        {{-- Colonne État (inline edit V3 + métadonnées réalisation) --}}
                        <td class="min-w-[210px] whitespace-normal align-top"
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
                                <div class="aui-syscolor-border space-y-1.5 rounded-lg border p-2.5"
                                     style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);"
                                     :data-syscolor="item.etat_color_slug || $store.activeUi.sysColorSlug(item.etat_color)">
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <span class="aui-syscolor-badge"
                                              :data-syscolor="item.etat_color_slug || $store.activeUi.sysColorSlug(item.etat_color)"
                                              x-text="item.etat_nom || '—'"></span>
                                        <template x-if="item.is_rattrapage">
                                            <span class="aui-badge aui-badge-warning text-[11px]" title="{{ __('Prototype passé par un rattrapage') }}">
                                                <i class="fas fa-redo-alt mr-1 text-[10px]"></i>{{ __('Rattrapage') }}
                                            </span>
                                        </template>
                                    </div>

                                    <template x-if="item.last_modified_human">
                                        <div class="flex items-center gap-1.5 text-xs" style="color: var(--aui-text-muted);" title="{{ __('Date de dernière modification') }}">
                                            <i class="fas fa-history text-[11px]"></i>
                                            <span x-text="item.last_modified_human"></span>
                                        </div>
                                    </template>

                                    <template x-for="rev in (item.revisions_before_priority || [])" :key="rev.id">
                                        <div class="flex items-center gap-1.5 text-xs" style="color: var(--aui-status-warning-text);" :title="'Révision : ' + rev.titre">
                                            <i class="fas fa-redo text-[11px]"></i>
                                            <span x-text="rev.titre"></span>
                                        </div>
                                    </template>

                                    <template x-if="item.note !== null && item.note !== undefined">
                                        <div class="flex items-center gap-1.5 text-xs font-medium aui-tabular" style="color: var(--aui-text);" :title="'Note : ' + item.note">
                                            <i :class="(item.tache_bareme !== null && Number(item.tache_bareme) !== Number(item.bareme_total_notes)) ? 'fas fa-exclamation-triangle' : 'fas fa-star'"
                                               :style="{ color: (item.tache_bareme !== null && Number(item.tache_bareme) !== Number(item.bareme_total_notes)) ? 'var(--aui-status-warning-text)' : 'var(--aui-brand)' }"></i>
                                            <span x-text="item.note + ' / ' + (item.bareme_total_notes ?? item.tache_bareme ?? 0)"></span>
                                        </div>
                                    </template>

                                    <template x-if="item.progression_collective !== null && item.progression_collective !== undefined">
                                        <div class="flex items-center gap-1.5 text-xs aui-tabular" style="color: var(--aui-text-muted);" title="{{ __('Progression de la classe') }}">
                                            <i :class="item.progression_collective >= 90 ? 'fas fa-battery-full' : (item.progression_collective >= 60 ? 'fas fa-battery-three-quarters' : (item.progression_collective >= 30 ? 'fas fa-battery-half' : (item.progression_collective > 0 ? 'fas fa-battery-quarter' : 'fas fa-battery-empty')))"
                                               :style="{ color: item.progression_collective >= 60 ? 'var(--aui-status-success-text)' : (item.progression_collective >= 30 ? 'var(--aui-status-warning-text)' : 'var(--aui-status-danger-text)') }"></i>
                                            <span x-text="item.progression_collective + '% réalisés par la classe'"></span>
                                        </div>
                                    </template>

                                    <template x-if="item.previous_task_etat">
                                        <div class="flex items-center gap-1.5 text-xs" style="color: var(--aui-text-muted);" :title="'Tâche précédente : ' + item.previous_task_etat.titre">
                                            <i class="fas fa-arrow-left text-[11px]"></i>
                                            <span x-text="item.previous_task_etat.etat_nom"></span>
                                        </div>
                                    </template>

                                    <template x-if="item.apprenant_live_coding">
                                        <div class="flex items-center gap-1.5 text-xs" style="color: var(--aui-brand);" title="{{ __('Apprenant chargé de live coding') }}">
                                            <i class="fas fa-laptop-code text-[11px]"></i>
                                            <span x-text="item.apprenant_live_coding"></span>
                                        </div>
                                    </template>
                                </div>
                            </template>
                        </td>

                        {{-- Colonne Livrables --}}
                        <td class="min-w-[220px] max-w-[340px] whitespace-normal align-top">
                            <template x-if="(item.livrables_visibles || []).length === 0">
                                <span class="text-xs" style="color: var(--aui-text-muted);">{{ __('Aucun livrable attendu pour cette tâche.') }}</span>
                            </template>

                            <ul class="space-y-1.5" x-show="(item.livrables_visibles || []).length > 0">
                                <template x-for="liv in (item.livrables_visibles || [])" :key="liv.id">
                                    <li class="flex items-start gap-2 rounded-lg border px-2.5 py-2 text-xs"
                                        :style="liv.manquant
                                            ? { backgroundColor: 'var(--aui-status-warning-soft)', borderColor: 'var(--aui-status-warning-border)' }
                                            : { backgroundColor: 'var(--aui-surface-subtle)', borderColor: 'var(--aui-border)' }">
                                        <i :class="liv.icon || 'fas fa-file'"
                                           class="mt-0.5 shrink-0"
                                           :style="{ color: liv.manquant ? 'var(--aui-status-warning-text)' : 'var(--aui-status-success-text)' }"></i>
                                        <div class="min-w-0 flex-1">
                                            <div class="flex flex-wrap items-center justify-between gap-1">
                                                <template x-if="!liv.manquant && liv.lien">
                                                    <a :href="liv.lien"
                                                       target="_blank"
                                                       rel="noopener"
                                                       class="aui-link font-medium"
                                                       x-text="liv.titre || '—'"></a>
                                                </template>
                                                <template x-if="liv.manquant || !liv.lien">
                                                    <span class="font-medium"
                                                          :style="{ color: liv.manquant ? 'var(--aui-status-warning-text)' : 'var(--aui-text)' }"
                                                          x-text="liv.titre || '—'"></span>
                                                </template>
                                                <template x-if="!liv.manquant && liv.dev_url">
                                                    <a :href="liv.dev_url"
                                                       target="_blank"
                                                       rel="noopener"
                                                       class="aui-btn aui-btn-secondary aui-btn-xs ml-auto"
                                                       title="{{ __('Ouvrir le code dans l’éditeur web VS Code (.dev)') }}">
                                                        <i class="fas fa-code"></i>
                                                        <span>.dev</span>
                                                    </a>
                                                </template>
                                            </div>
                                            <template x-if="liv.sous_titre">
                                                <div class="mt-0.5 text-[11px]" style="color: var(--aui-text-muted);" x-text="'— ' + liv.sous_titre"></div>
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
