@extends('PkgRealisationProjets::realisationProjet._table')

@php
    $isMany = $isMany ?? false;
    $channelSlug = $channelSlug ?? 'realisationProjet';
    $lockedFields = $lockedFields ?? [];
    $hideAffectationCol = in_array('affectation_projet_id', $lockedFields, true);
    $showThreshold = 9;
@endphp

@section('realisationProjet-table-tbody')
<template x-if="!loading && items.length === 0">
    <tr>
        <td colspan="5" class="text-center py-4 text-muted">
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

        @if(!$hideAffectationCol)
        <td style="white-space: normal; min-width: 220px; max-width: 340px;">
            <article class="tache-card mb-0">
                <header class="tache-header">
                    <h2 class="tache-titre" x-text="item.affectation_label || '—'"></h2>
                    <small class="tache-projet"></small>
                </header>
                <section class="tache-infos" x-show="item.deadline_human || item.deadline">
                    <span class="tache-deadline">
                        <i class="far fa-clock mr-1"></i>
                        <span :title="item.deadline || ''" x-text="item.deadline_human || item.deadline"></span>
                    </span>
                </section>
                <footer class="tache-footer">
                    <i class="fas fa-user mr-1"></i>
                    <strong>{{ __('PkgApprenants::apprenant.singular') }} :</strong>
                    <span x-text="item.apprenant_label || '—'"></span>
                </footer>
            </article>
        </td>
        @else
        <td>
            <span x-text="item.apprenant_label || '—'"></span>
        </td>
        @endif

        <td style="white-space: normal; min-width: 190px;"
            :class="{ 'editable-cell': canInlineEdit(item, 'etats_realisation_projet_id') }"
            data-gapp-inline-field="etats_realisation_projet_id"
            :data-id="item.id"
            @dblclick="startInlineEdit(item, 'etats_realisation_projet_id')">
            <template x-if="isInlineEditing(item.id, 'etats_realisation_projet_id')">
                <div class="input-group input-group-sm">
                    <select class="form-control form-control-sm"
                            :data-gapp-inline-input="item.id + '-etats_realisation_projet_id'"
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
            <template x-if="!isInlineEditing(item.id, 'etats_realisation_projet_id')">
                <div>
                    <div class="mb-2">
                        <span class="badge"
                              :style="'background-color: ' + (item.etat_badge?.hex || '#6c757d') + '; color: #fff;'"
                              x-text="item.etat_badge?.titre || item.etatsRealisationProjet_code || '—'"></span>
                    </div>

                    <div class="progress progress-sm mb-2" style="height: 0.85rem;">
                        <div class="progress-bar bg-success"
                             :style="'width: ' + (item.progression?.validation ?? 0) + '%'"
                             data-toggle="tooltip"
                             :title="'Validé (' + (item.progression?.validation ?? 0) + '%)'">
                            <span x-show="(item.progression?.validation ?? 0) > {{ $showThreshold }}"
                                  x-text="(item.progression?.validation ?? 0) + '%'"></span>
                        </div>
                        <template x-if="(item.progression?.non_valide ?? 0) > 0">
                            <div class="progress-bar bg-danger"
                                 :style="'width: ' + (item.progression?.non_valide ?? 0) + '%'"
                                 data-toggle="tooltip"
                                 :title="'Exécuté non validé (' + (item.progression?.non_valide ?? 0) + '%)'">
                                <span x-show="(item.progression?.non_valide ?? 0) > {{ $showThreshold }}"
                                      x-text="(item.progression?.non_valide ?? 0) + '%'"></span>
                            </div>
                        </template>
                    </div>

                    <div class="small" x-show="(item.note_summary?.bareme ?? 0) > 0">
                        <span x-text="(item.note_summary?.note ?? 0) + ' / ' + (item.note_summary?.bareme ?? 0)"></span>
                        <template x-if="item.note_summary?.note_sur_echelle !== null && item.note_summary?.note_sur_echelle !== undefined">
                            <small class="text-muted ml-1"
                                   x-text="item.note_summary.note_sur_echelle + ' / ' + item.note_summary.echelle"></small>
                        </template>
                        <template x-if="item.note_summary?.pourcentage !== null && item.note_summary?.pourcentage !== undefined">
                            <small class="text-muted ml-1"
                                   x-text="'(' + item.note_summary.pourcentage + ' %)'"></small>
                        </template>
                    </div>

                    <small class="text-muted d-block mt-1" x-show="item.updated_at_human" x-text="item.updated_at_human"></small>
                </div>
            </template>
        </td>

        <td style="white-space: normal; min-width: 240px; max-width: 380px;">
            <template x-if="(item.livrables_realises || []).length === 0 && (item.livrables_manquants || []).length === 0">
                <span class="text-muted">—</span>
            </template>
            <ul class="livrables-list mb-0" x-show="(item.livrables_realises || []).length > 0 || (item.livrables_manquants || []).length > 0">
                <template x-for="liv in (item.livrables_realises || [])" :key="'real-' + liv.id">
                    <li class="livrable-card livrable-realise">
                        <i :class="liv.icon || 'fas fa-file'"></i>
                        <div class="livrable-content">
                            <div class="d-flex align-items-center justify-content-between flex-wrap" style="gap: 4px;">
                                <a :href="liv.lien" target="_blank" rel="noopener" class="livrable-titre" x-text="liv.titre || '—'"></a>
                                <template x-if="liv.dev_url">
                                    <a :href="liv.dev_url"
                                       target="_blank"
                                       rel="noopener"
                                       class="btn-livrable-dev ml-auto"
                                       data-toggle="tooltip"
                                       title="Ouvrir le code dans l'éditeur web VS Code (.dev)">
                                        <x-icon-vscode /> .dev
                                    </a>
                                </template>
                            </div>
                            <template x-if="liv.sous_titre">
                                <div class="livrable-sous-titre" x-text="'— ' + liv.sous_titre"></div>
                            </template>
                        </div>
                    </li>
                </template>
                <template x-for="manq in (item.livrables_manquants || [])" :key="'manq-' + manq.id">
                    <li class="livrable-card livrable-manquant">
                        <i :class="manq.icon || 'fas fa-file'"></i>
                        <div class="livrable-content">
                            <div class="livrable-titre" x-text="manq.titre"></div>
                            <div class="livrable-sous-titre">— {{ __('Livrable non soumis') }}</div>
                        </div>
                    </li>
                </template>
            </ul>
        </td>

        <td class="text-right wrappable crud-actions-cell">
            <div class="crud-actions-wrapper">
                <div class="actions-secondary-group">
                    <template x-if="permissions.voirRealisationTaches && item.realisation_taches_url">
                        <a :href="item.realisation_taches_url"
                           data-toggle="tooltip"
                           title="Voir les tâches de réalisation"
                           class="btn btn-default btn-sm btn-action-secondary">
                            <i class="fas fa-tasks"></i>
                        </a>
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
@endsection

@section('realisationProjet-table')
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
                    @if(!$hideAffectationCol)
                    <th :class="sortClass('affectation_projet_id')" @click="toggleSort('affectation_projet_id')">
                        {{ ucfirst(__('PkgRealisationProjets::affectationProjet.singular')) }}
                    </th>
                    @else
                    <th :class="sortClass('apprenant_id')" @click="toggleSort('apprenant_id')">
                        {{ ucfirst(__('PkgApprenants::apprenant.singular')) }}
                    </th>
                    @endif
                    <th :class="sortClass('etats_realisation_projet_id')" @click="toggleSort('etats_realisation_projet_id')">
                        {{ ucfirst(__('PkgRealisationProjets::etatsRealisationProjet.singular')) }}
                    </th>
                    <th>
                        {{ ucfirst(__('PkgRealisationProjets::realisationProjet.livrables')) }}
                    </th>
                    <th class="text-center crud-actions-header">{{ __('Core::msg.action') }}</th>
                </tr>
            </thead>
            <tbody>
                @yield('realisationProjet-table-tbody')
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