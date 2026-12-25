@extends('PkgRealisationTache::realisationTache._table')

@php
    $isMany = $isMany ?? false;
    $channelSlug = $channelSlug ?? 'realisationTache';
@endphp

@section('realisationTache-table')
<div id="{{ $channelSlug }}-data-container" class="data-container">
    <div class="card-body p-0 crud-card-body table-responsive" id="{{ $channelSlug }}-crud-card-body">
        <table class="table table-striped text-nowrap" style="width: 100%;">
            <thead>
                <tr>
                    <th class="text-center" style="width: 40px;">
                        <template x-if="permissions.edit || permissions.destroy">
                            <input
                                type="checkbox"
                                class="check-all"
                                :checked="isAllSelected"
                                @change="toggleAll()"
                                title="{{ __('Tout sélectionner') }}"
                            >
                        </template>
                    </th>
                    @if(!$isMany)
                    <th :class="sortClass('tache_id')" @click="toggleSort('tache_id')">
                        {{ ucfirst(__('PkgCreationTache::tache.singular')) }}
                    </th>
                    @endif
                    <th :class="sortClass('etat_realisation_tache_id')" @click="toggleSort('etat_realisation_tache_id')">
                        {{ ucfirst(__('PkgRealisationTache::etatRealisationTache.singular')) }}
                    </th>
                    <th :class="sortClass('nombre_livrables')" @click="toggleSort('nombre_livrables')">
                        {{ ucfirst(__('PkgRealisationTache::realisationTache.nombre_livrables')) }}
                    </th>
                    <th class="text-center crud-actions-header">{{ __('Core::msg.action') }}</th>
                </tr>
            </thead>
            <tbody>
                <template x-if="!loading && items.length === 0">
                    <tr>
                        <td colspan="{{ $isMany ? 4 : 5 }}" class="text-center py-4 text-muted">
                            <i class="fas fa-inbox fa-lg d-block mb-2"></i>
                            <span>{{ __('Aucun enregistrement trouvé.') }}</span>
                            <template x-if="hasActiveFilters">
                                <div class="mt-2">
                                    <button type="button" class="btn btn-xs btn-outline-info" @click="resetFilters()">
                                        <i class="fas fa-undo mr-1"></i>{{ __('Réinitialiser les filtres') }}
                                    </button>
                                </div>
                            </template>
                        </td>
                    </tr>
                </template>

                <template x-for="item in items" :key="item.id">
                    <tr :id="'{{ $channelSlug }}-row-' + item.id" :data-id="item.id">
                        <td class="text-center">
                            <template x-if="permissions.edit || permissions.destroy">
                                <input
                                    type="checkbox"
                                    class="row-checkbox"
                                    :value="item.id"
                                    x-model.number="selectedIds"
                                >
                            </template>
                        </td>

                        @if(!$isMany)
                        <td style="white-space: normal; min-width: 260px; max-width: 420px;">
                            <article class="tache-card mb-0"
                                     :class="{ 'has-equipe': Boolean(item.equipe_color) }"
                                     :style="item.equipe_color ? ('--equipe-color: ' + item.equipe_color + ';') : ''">

                                {{-- Alerte inactivité --}}
                                <template x-if="item.inactivite_info">
                                    <div class="alert py-1 px-2 mb-2 d-flex align-items-center justify-content-between"
                                         :class="'alert-' + (item.inactivite_info.gravite || 'warning')"
                                         style="font-size: 0.82rem; border-radius: 4px;">
                                        <span>
                                            <i class="fas fa-user-clock mr-1"></i>
                                            <strong>{{ __('Inactif :') }}</strong>
                                            <span x-text="item.inactivite_info.duree_formatee || ''"></span>
                                            <small class="ml-1" x-text="item.inactivite_info.seance_nom ? ('(' + item.inactivite_info.seance_nom + ')') : ''"></small>
                                        </span>
                                        <span class="badge"
                                              :class="'badge-' + (item.inactivite_info.gravite || 'warning')"
                                              :title="item.inactivite_info.date_exacte || item.inactivite_info.dernier_changement || ''">
                                            <i class="fas fa-history mr-1"></i>
                                            <span x-text="item.inactivite_info.dernier_changement || ''"></span>
                                        </span>
                                    </div>
                                </template>

                                <header class="tache-header">
                                    <h2 class="tache-titre d-flex align-items-center" style="gap: 4px;">
                                        <a href="#"
                                           @click.prevent="if (item.affectation_projet_id && item.tache_id) { filters['RealisationProjet.Affectation_projet_id'] = String(item.affectation_projet_id); filters['tache_id'] = String(item.tache_id); applyFilters(); } else { openShow(item); }"
                                           data-toggle="tooltip"
                                           title="{{ __('Filtrer par cette tâche') }}"
                                           x-text="item.tache_display_title || item.tache_titre || '—'"></a>

                                        <template x-if="item.chapitre_url">
                                            <a :href="item.chapitre_url"
                                               target="_blank"
                                               rel="noopener"
                                               class="ml-1 text-info flex-shrink-0"
                                               style="font-size: 0.8rem;"
                                               title="{{ __('Consulter le chapitre') }}">
                                                <i class="fas fa-external-link-alt"></i>
                                            </a>
                                        </template>
                                    </h2>

                                    <template x-if="item.phase_evaluation_label">
                                        <small class="tache-projet text-muted">
                                            <i class="fas fa-layer-group mr-1"></i>
                                            {{ ucfirst(__('PkgCompetences::phaseEvaluation.singular')) }} :
                                            <strong x-text="item.phase_evaluation_label"></strong>
                                        </small>
                                    </template>
                                </header>

                                <template x-if="item.tache_description_excerpt">
                                    <div class="tache-description mt-2 text-muted" style="font-size: 0.9em;" x-text="item.tache_description_excerpt"></div>
                                </template>

                                <section class="tache-infos mt-2 mb-2">
                                    <template x-if="item.type_chapitre_label">
                                        <span class="badge mr-1"
                                              :class="item.type_chapitre_badge_class || 'badge-info'"
                                              title="{{ __('PkgCompetences::chapitre.type_chapitre') }}">
                                            <i class="fas fa-tag mr-1"></i>
                                            <span x-text="item.type_chapitre_label"></span>
                                        </span>
                                    </template>

                                    <template x-if="item.is_live_coding_eligible">
                                        <span class="tache-badge-live"
                                              :title="'Seuil : ' + item.seuil_live_coding + '%' + (item.progression_collective !== null ? (' — Classe : ' + Math.round(item.progression_collective) + '%') : '')">
                                            <i class="fas fa-laptop-code"></i> Live Coding :
                                            <strong x-text="item.seuil_live_coding + '%'"></strong>
                                            <template x-if="item.progression_collective !== null">
                                                <span class="badge badge-pill ml-1"
                                                      :class="item.progression_collective >= item.seuil_live_coding ? 'badge-success' : 'badge-secondary'"
                                                      style="font-size: 0.65rem;">
                                                    <span x-text="Math.round(item.progression_collective) + '%'"></span>
                                                </span>
                                            </template>
                                        </span>
                                    </template>

                                    <template x-if="!item.is_live_coding_eligible">
                                        <span class="badge badge-light text-muted border">
                                            <i class="fas fa-video-slash text-secondary"></i> {{ __('Sans Live Coding') }}
                                        </span>
                                    </template>

                                    <template x-if="item.is_live_coding">
                                        <span class="badge badge-success text-white">
                                            <i class="fas fa-video"></i> {{ __('Démonstrateur') }}
                                        </span>
                                    </template>

                                    <template x-if="item.tache_date_debut || item.tache_date_fin">
                                        <span class="tache-deadline">
                                            <i class="far fa-calendar-alt"></i>
                                            <span x-show="item.tache_date_debut" x-text="item.tache_date_debut"></span>
                                            <i class="fas fa-arrow-right mx-1" style="font-size: 0.6rem;" x-show="item.tache_date_debut && item.tache_date_fin"></i>
                                            <span x-show="item.tache_date_fin"
                                                  :class="item.tache_deadline_is_late ? 'text-danger font-weight-bold' : ''"
                                                  :title="item.tache_date_fin"
                                                  x-text="item.tache_deadline_human || item.tache_date_fin"></span>
                                        </span>
                                    </template>
                                </section>

                                <template x-if="item.remarques_formateur_text">
                                    <section class="tache-comment" title="{{ __('PkgRealisationTache::realisationTache.remarques_formateur') }}">
                                        <i class="fas fa-user-tie text-info mr-1"></i>
                                        <span x-text="item.remarques_formateur_text"></span>
                                    </section>
                                </template>

                                <template x-if="item.remarques_apprenant_text">
                                    <section class="tache-comment" title="{{ __('PkgRealisationTache::realisationTache.remarques_apprenant') }}">
                                        <i class="fas fa-user text-info mr-1"></i>
                                        <span x-text="item.remarques_apprenant_text"></span>
                                    </section>
                                </template>

                                <footer class="tache-footer flex-column align-items-start" style="gap: 0.15rem;">
                                    <div class="text-muted">
                                        <i class="fas fa-project-diagram mr-1"></i>
                                        <strong>{{ __('Projet :') }}</strong>
                                        <a href="#"
                                           class="text-muted"
                                           @click.prevent="if (item.affectation_projet_id) { filters['RealisationProjet.Affectation_projet_id'] = String(item.affectation_projet_id); applyFilters(); }"
                                           x-text="item.projet_titre || '—'"></a>
                                    </div>

                                    <template x-if="item.mobilisation_ua_label">
                                        <div class="text-primary mt-1">
                                            <i class="fas fa-cubes mr-1"></i>
                                            <strong>{{ __('Mobilisation UA :') }}</strong>
                                            <span x-text="item.mobilisation_ua_label"></span>
                                        </div>
                                    </template>

                                    <template x-if="item.equipe_tache_nom">
                                        <div class="text-muted mt-1">
                                            <i class="fas fa-user-tag mr-1"></i>
                                            <strong>{{ __('Tâche d’équipe :') }}</strong>
                                            <span :title="item.equipe_tache_description || ''" x-text="item.equipe_tache_nom"></span>
                                        </div>
                                    </template>

                                    <div class="mt-1 d-flex flex-wrap align-items-center" style="gap: 0.35rem;">
                                        <span>
                                            <i class="fas fa-user mr-1"></i>
                                            <strong>{{ __('Apprenant :') }}</strong>
                                            <a href="#"
                                               @click.prevent="if (item.affectation_projet_id && item.apprenant_id) { filters['RealisationProjet.Affectation_projet_id'] = String(item.affectation_projet_id); filters['RealisationProjet.Apprenant_id'] = String(item.apprenant_id); applyFilters(); }"
                                               x-text="item.apprenant_nom || '—'"></a>
                                        </span>

                                        <template x-for="eq in (item.equipes_apprenant || [])" :key="eq.id">
                                            <a href="#"
                                               class="badge text-white"
                                               :style="'background-color: ' + (eq.color || '#6c757d') + '; font-size: 0.72rem; padding: 0.2rem 0.45rem; text-decoration: none;'"
                                               @click.prevent="if (item.affectation_projet_id) { filters['RealisationProjet.Affectation_projet_id'] = String(item.affectation_projet_id); filters['tache.equipe_projet_id'] = String(eq.id); applyFilters(); }">
                                                <i class="fas fa-users mr-1"></i>
                                                <span x-text="eq.nom"></span>
                                            </a>
                                        </template>
                                    </div>
                                </footer>
                            </article>
                        </td>
                        @endif

                        {{-- Colonne État (inline edit V3 + carte réalisation-etat) --}}
                        <td style="white-space: normal; min-width: 210px;"
                            :class="{ 'editable-cell': canInlineEdit(item, 'etat_realisation_tache_id') }"
                            data-gapp-inline-field="etat_realisation_tache_id"
                            :data-id="item.id"
                            @dblclick="startInlineEdit(item, 'etat_realisation_tache_id')">
                            <template x-if="isInlineEditing(item.id, 'etat_realisation_tache_id')">
                                <div class="input-group input-group-sm">
                                    <select class="form-control form-control-sm"
                                            :data-gapp-inline-input="item.id + '-etat_realisation_tache_id'"
                                            x-model="inlineEdit.value"
                                            :disabled="inlineEdit.saving"
                                            @change="commitInlineEdit()"
                                            @keydown.escape.prevent="cancelInlineEdit()">
                                        <template x-for="opt in inlineEdit.options" :key="opt.value">
                                            <option :value="opt.value" x-text="opt.label" :selected="String(opt.value) === String(inlineEdit.value)"></option>
                                        </template>
                                    </select>
                                    <div class="input-group-append">
                                        <button type="button" class="btn btn-default" @click="cancelInlineEdit()" :disabled="inlineEdit.saving">
                                            <i class="fas fa-times"></i>
                                        </button>
                                    </div>
                                </div>
                            </template>

                            <template x-if="!isInlineEditing(item.id, 'etat_realisation_tache_id')">
                                <div class="realisation-etat" :style="'--etat-color: ' + (item.etat_color || '#6c757d') + ';'">
                                    <span class="badge badge-etat text-white"
                                          :style="'--etat-color: ' + (item.etat_color || '#6c757d') + '; --badge-accent: ' + (item.etat_color || '#6c757d') + '; background-color: ' + (item.etat_color || '#6c757d') + ';'"
                                          x-text="item.etat_nom || '—'"></span>

                                    <template x-if="item.last_modified_human">
                                        <span class="etat-meta" title="{{ __('Date de dernière modification') }}">
                                            <i class="fas fa-history"></i>
                                            <span x-text="item.last_modified_human"></span>
                                        </span>
                                    </template>

                                    <template x-for="rev in (item.revisions_before_priority || [])" :key="rev.id">
                                        <span class="etat-meta" :title="'Révision : ' + rev.titre">
                                            <i class="fas fa-redo"></i>
                                            <span x-text="rev.titre"></span>
                                        </span>
                                    </template>

                                    <template x-if="item.note !== null && item.note !== undefined">
                                        <span class="etat-meta" :title="'Note : ' + item.note">
                                            <i :class="(item.tache_bareme !== null && Number(item.tache_bareme) !== Number(item.bareme_total_notes)) ? 'fas fa-exclamation-triangle text-warning' : 'fas fa-star'"></i>
                                            <span x-text="item.note + ' / ' + (item.bareme_total_notes ?? item.tache_bareme ?? 0)"></span>
                                        </span>
                                    </template>

                                    <template x-if="item.progression_collective !== null && item.progression_collective !== undefined">
                                        <span class="etat-meta" title="{{ __('Progression de la classe') }}">
                                            <i :class="item.progression_collective >= 90 ? 'fas fa-battery-full text-success' : (item.progression_collective >= 60 ? 'fas fa-battery-three-quarters text-success' : (item.progression_collective >= 30 ? 'fas fa-battery-half text-warning' : (item.progression_collective > 0 ? 'fas fa-battery-quarter text-danger' : 'fas fa-battery-empty text-danger')))"></i>
                                            <span x-text="item.progression_collective + '% réalisés par la classe'"></span>
                                        </span>
                                    </template>

                                    <template x-if="item.previous_task_etat">
                                        <span class="etat-meta" :title="'Tâche précédente : ' + item.previous_task_etat.titre">
                                            <i class="fas fa-arrow-left"></i>
                                            <span x-text="item.previous_task_etat.etat_nom"></span>
                                        </span>
                                    </template>

                                    <template x-if="item.apprenant_live_coding">
                                        <span class="etat-meta" title="{{ __('Apprenant chargé de live coding') }}">
                                            <i class="fas fa-laptop-code text-indigo"></i>
                                            <span x-text="item.apprenant_live_coding"></span>
                                        </span>
                                    </template>
                                </div>
                            </template>
                        </td>

                        {{-- Colonne Livrables --}}
                        <td style="white-space: normal; min-width: 220px; max-width: 340px;">
                            <template x-if="(item.livrables_visibles || []).length === 0">
                                <span class="text-muted small">{{ __('Aucun livrable attendu pour cette tâche.') }}</span>
                            </template>

                            <ul class="livrables-list mb-0" x-show="(item.livrables_visibles || []).length > 0">
                                <template x-for="liv in (item.livrables_visibles || [])" :key="liv.id">
                                    <li class="livrable-card" :class="liv.manquant ? 'livrable-manquant' : 'livrable-realise'">
                                        <i :class="liv.icon || 'fas fa-file'"></i>
                                        <div class="livrable-content">
                                            <div class="d-flex align-items-center justify-content-between flex-wrap" style="gap: 4px;">
                                                <template x-if="!liv.manquant && liv.lien">
                                                    <a :href="liv.lien" target="_blank" rel="noopener" class="livrable-titre" x-text="liv.titre || '—'"></a>
                                                </template>
                                                <template x-if="liv.manquant || !liv.lien">
                                                    <span class="livrable-titre" x-text="liv.titre || '—'"></span>
                                                </template>
                                                <template x-if="!liv.manquant && liv.dev_url">
                                                    <a :href="liv.dev_url"
                                                       target="_blank"
                                                       rel="noopener"
                                                       class="btn-livrable-dev ml-auto"
                                                       title="{{ __('Ouvrir le code dans l’éditeur web VS Code (.dev)') }}">
                                                        <i class="fas fa-code mr-1"></i>.dev
                                                    </a>
                                                </template>
                                            </div>
                                            <template x-if="liv.sous_titre">
                                                <div class="livrable-sous-titre" x-text="'— ' + liv.sous_titre"></div>
                                            </template>
                                        </div>
                                    </li>
                                </template>
                            </ul>
                        </td>

                        <td class="text-right wrappable crud-actions-cell">
                            <div class="crud-actions-wrapper">
                                <div class="actions-secondary-group">
                                    <template x-if="(item.livrables_visibles || []).length > 0 || item.livrables_url">
                                        <button type="button"
                                                @click.prevent="window.dispatchEvent(new CustomEvent('realisation-tache:open-livrables', { detail: { channel: channel, item: item } }))"
                                                class="btn btn-default btn-sm btn-action-secondary d-none d-md-inline"
                                                title="{{ __('Livrables') }}">
                                            <i class="fas fa-file-alt"></i>
                                        </button>
                                    </template>
                                </div>
                                <div class="actions-main-group">
                                    <template x-if="permissions.edit && canItem('update', item.id)">
                                        <a :href="urls.index + '?modal=edit&id=' + item.id"
                                           @click.prevent="openEdit(item)"
                                           class="btn btn-sm btn-default btn-action-main"
                                           title="{{ __('Core::msg.edit') }}">
                                            <i class="fas fa-pen-square"></i>
                                        </a>
                                    </template>

                                    <template x-if="permissions.show && canItem('view', item.id)">
                                        <a :href="urls.show.replace(':id', item.id)"
                                           @click.prevent="openShow(item)"
                                           class="btn btn-default btn-sm btn-action-main"
                                           title="{{ __('Core::msg.show') }}">
                                            <i class="fas fa-info-circle"></i>
                                        </a>
                                    </template>

                                    <template x-if="permissions.destroy && canItem('delete', item.id)">
                                        <button type="button"
                                                @click="deleteItem(item)"
                                                class="btn btn-sm btn-danger btn-action-delete"
                                                title="{{ __('Core::msg.delete') }}">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </template>
                                </div>
                            </div>
                        </td>
                    </tr>
                </template>
            </tbody>
        </table>
    </div>

    <div class="card-footer d-flex flex-column flex-md-row align-items-center justify-content-between">
        <div class="d-flex align-items-center mb-2 mb-md-0 text-muted small">
            <span class="mr-2">{{ __('Afficher') }}</span>
            <select class="form-control form-control-sm w-auto mr-2"
                    :value="perPage"
                    @change="setPerPage($event.target.value)">
                <template x-for="size in perPageOptions" :key="size">
                    <option :value="size" x-text="size" :selected="size === perPage"></option>
                </template>
            </select>
            <span>
                <span x-text="meta.from || 0"></span>-<span x-text="meta.to || 0"></span>
                {{ __('sur') }}
                <strong x-text="meta.total || 0"></strong>
            </span>
        </div>

        <nav aria-label="Pagination" x-show="(meta.last_page || 1) > 1" x-cloak>
            <ul class="pagination pagination-sm mb-0">
                <li class="page-item" :class="{ 'disabled': (meta.current_page || 1) <= 1 }">
                    <a class="page-link" href="#" @click.prevent="goToPage((meta.current_page || 1) - 1)">&laquo;</a>
                </li>

                <template x-for="(p, idx) in paginationPages" :key="idx">
                    <li class="page-item" :class="{ 'active': p === meta.current_page, 'disabled': p === '...' }">
                        <a class="page-link" href="#" @click.prevent="goToPage(p)" x-text="p"></a>
                    </li>
                </template>

                <li class="page-item" :class="{ 'disabled': (meta.current_page || 1) >= (meta.last_page || 1) }">
                    <a class="page-link" href="#" @click.prevent="goToPage((meta.current_page || 1) + 1)">&raquo;</a>
                </li>
            </ul>
        </nav>
    </div>
</div>
@endsection
