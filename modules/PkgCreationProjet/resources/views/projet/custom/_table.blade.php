@extends('PkgCreationProjet::projet._table')

@php
    $isMany = $isMany ?? false;
    $channelSlug = $channelSlug ?? 'projet';
@endphp

@section('projet-table-tbody')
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
    <tr :id="'{{ $channelSlug ?? 'projet' }}-row-' + item.id" data-gapp-drag-item :data-id="item.id" :class="dragRowClass(item)" @dragover="dragOverOrdre($event, item)" @drop="dropOrdre($event, item)">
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

        <td
            :class="{ 'editable-cell': canInlineEdit(item, 'ordre') }"
            data-gapp-inline-field="ordre"
            :data-id="item.id"
            @dblclick="startInlineEdit(item, 'ordre')">
            <template x-if="isInlineEditing(item.id, 'ordre')">
                <div class="input-group input-group-sm">
                    <input type="number"
                           class="form-control form-control-sm"
                           :data-gapp-inline-input="item.id + '-ordre'"
                           x-model="inlineEdit.value"
                           :disabled="inlineEdit.saving"
                           @keydown.enter.prevent="commitInlineEdit()"
                           @keydown.escape.prevent="cancelInlineEdit()">
                    <div class="input-group-append">
                        <button type="button" class="btn btn-info" @click="commitInlineEdit()" :disabled="inlineEdit.saving" title="{{ __('Core::msg.save') }}">
                            <i class="fas fa-check"></i>
                        </button>
                        <button type="button" class="btn btn-default" @click="cancelInlineEdit()" :disabled="inlineEdit.saving" title="{{ __('Core::msg.cancel') }}">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                </div>
            </template>
            <template x-if="!isInlineEditing(item.id, 'ordre')">
                <div class="sortable-button d-flex justify-content-left align-items-center"
                     :class="{ 'is-draggable': canDragOrdre(item) }"
                     :draggable="canDragOrdre(item)"
                     @dragstart="dragStartOrdre($event, item)"
                     @dragend="dragEndOrdre()"
                     style="height: 100%; min-height: 26px;">
                    <i class="fas fa-th-list mr-2 text-muted" :title="item.ordre" data-toggle="tooltip"></i>
                    <span x-text="item.ordre ?? '—'"></span>
                </div>
            </template>
        </td>

        <td style="white-space: normal; max-width: 420px;"
            :class="{ 'editable-cell': canInlineEdit(item, 'titre') }"
            data-gapp-inline-field="titre"
            :data-id="item.id"
            @dblclick="startInlineEdit(item, 'titre')">
            <template x-if="isInlineEditing(item.id, 'titre')">
                <div class="input-group input-group-sm">
                    <input type="text"
                           class="form-control form-control-sm"
                           :data-gapp-inline-input="item.id + '-titre'"
                           x-model="inlineEdit.value"
                           :disabled="inlineEdit.saving"
                           @keydown.enter.prevent="commitInlineEdit()"
                           @keydown.escape.prevent="cancelInlineEdit()">
                    <div class="input-group-append">
                        <button type="button" class="btn btn-info" @click="commitInlineEdit()" :disabled="inlineEdit.saving" title="{{ __('Core::msg.save') }}">
                            <i class="fas fa-check"></i>
                        </button>
                        <button type="button" class="btn btn-default" @click="cancelInlineEdit()" :disabled="inlineEdit.saving" title="{{ __('Core::msg.cancel') }}">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                </div>
            </template>
            <template x-if="!isInlineEditing(item.id, 'titre')">
                <div class="d-flex flex-column" style="gap: 8px;">
                    <div>
                        <div class="mb-1">
                            <h6 class="mb-0 font-weight-bold text-primary" style="font-size: 1rem; line-height: 1.2;" x-text="item.titre || '—'"></h6>
                        </div>
                        <div class="d-flex flex-wrap align-items-center text-muted" style="font-size: 0.8rem; gap: 8px;">
                            <template x-if="item.sessionFormation_titre">
                                <span title="Session de formation" data-toggle="tooltip">
                                    <i class="fas fa-calendar-alt text-secondary"></i>
                                    <span x-text="item.sessionFormation_titre"></span>
                                </span>
                            </template>

                            <template x-if="(item.affectationProjets_items || []).length > 0">
                                <span class="d-inline-flex flex-wrap align-items-center" style="gap: 4px;">
                                    <span class="text-light">|</span>
                                    <i class="fas fa-users text-info"></i>
                                    <template x-for="(aff, idx) in (item.affectationProjets_items || [])" :key="aff.id">
                                        <span :title="'Du ' + aff.date_debut_full + ' au ' + aff.date_fin_full">
                                            <a :href="aff.realisation_url" style="font-weight: 600; font-style: italic;" x-text="aff.groupe_code"></a>
                                            <template x-if="(item.affectationProjets_items || []).length === 1 && aff.date_debut_full !== '--' && aff.date_fin_full !== '--'">
                                                <span class="badge badge-light border text-muted ml-1" style="font-size: 0.65rem;">
                                                    <i class="far fa-calendar-alt"></i>
                                                    <span x-text="aff.date_debut_full + ' - ' + aff.date_fin_full"></span>
                                                </span>
                                            </template>
                                            <template x-if="(item.affectationProjets_items || []).length > 1 && aff.date_debut_short && aff.date_fin_short">
                                                <span class="text-muted mx-1" style="font-size: 0.65rem;" x-text="'(' + aff.date_debut_short + '-' + aff.date_fin_short + ')'"></span>
                                            </template>
                                            <span x-show="idx < (item.affectationProjets_items || []).length - 1">,</span>
                                        </span>
                                    </template>
                                </span>
                            </template>

                            <template x-if="item.formateur_label">
                                <span>
                                    <span class="text-light">|</span>
                                    <span title="Formateur assigné" data-toggle="tooltip">
                                        <i class="fas fa-user-tie text-secondary"></i>
                                        <span x-text="item.formateur_label"></span>
                                    </span>
                                </span>
                            </template>

                            <span class="text-light">|</span>
                            <template x-if="item.is_auto_insert_chapitres">
                                <span class="badge border text-success px-1 shadow-sm" data-toggle="tooltip" style="font-size: 0.65rem;" title="L'insertion automatique des chapitres est activée">
                                    <i class="fas fa-chalkboard"></i> Auto
                                </span>
                            </template>
                            <template x-if="!item.is_auto_insert_chapitres">
                                <span class="badge badge-light border text-secondary px-1 shadow-sm" data-toggle="tooltip" style="font-size: 0.65rem;" title="L'insertion des chapitres est manuelle">
                                    <i class="fas fa-chalkboard"></i> Manuel
                                </span>
                            </template>
                        </div>
                    </div>

                    <template x-if="(item.mobilisationUas_items || []).length > 0">
                        <div class="bg-light rounded p-2 border" style="font-size: 0.85rem;">
                            <div class="text-uppercase text-secondary font-weight-bold mb-1" style="font-size: 0.7rem; letter-spacing: 0.5px;">
                                <i class="fas fa-bullseye text-danger mr-1"></i> Unités d'Apprentissage &amp; Compétences
                            </div>
                            <ul class="list-unstyled mb-0 pl-1">
                                <template x-for="mob in (item.mobilisationUas_items || [])" :key="mob.id">
                                    <li class="mb-1 text-truncate">
                                        <i class="fas fa-check text-success mr-1" style="font-size: 0.7rem;"></i>
                                        <template x-if="mob.ua_code">
                                            <span>
                                                <span class="font-weight-bold text-dark mr-1" style="font-size: 0.75rem;" x-text="mob.ua_code"></span>
                                                <span style="font-weight: 600;" class="text-dark" x-text="mob.ua_nom"></span>
                                            </span>
                                        </template>
                                        <template x-if="!mob.ua_code">
                                            <span style="font-weight: 600;" class="text-dark">N/A</span>
                                        </template>
                                        <template x-if="mob.comp_code">
                                            <span>
                                                <span class="text-muted mx-1">&middot;</span>
                                                <span class="text-muted align-middle" style="font-size: 0.75rem;" data-toggle="tooltip" :title="mob.comp_nom || ''" x-text="mob.comp_code"></span>
                                            </span>
                                        </template>
                                    </li>
                                </template>
                            </ul>
                        </div>
                    </template>

                    <template x-if="(item.resources_items || []).length > 0">
                        <div class="d-flex flex-wrap align-items-center" style="gap: 4px;">
                            <span class="text-muted mr-1" style="font-size: 0.75rem;"><i class="fas fa-paperclip"></i> Ressources:</span>
                            <template x-for="res in (item.resources_items || [])" :key="res.id">
                                <span class="badge badge-secondary" style="font-weight: normal; font-size: 0.7rem;" x-text="res.nom && res.nom.length > 20 ? res.nom.slice(0, 20) + '...' : res.nom"></span>
                            </template>
                        </div>
                    </template>
                </div>
            </template>
        </td>

        <td style="white-space: normal; max-width: 320px;">
            <template x-if="(item.livrables_items || []).length === 0">
                <span class="text-muted">—</span>
            </template>
            <ul class="mb-0 pl-3" x-show="(item.livrables_items || []).length > 0">
                <template x-for="liv in (item.livrables_items || [])" :key="liv.id">
                    <li x-text="liv.label"></li>
                </template>
            </ul>
        </td>

        <td class="text-right wrappable crud-actions-cell">
            <div class="crud-actions-wrapper">
                <div class="actions-secondary-group">
                    <template x-if="permissions.voirTaches">
                        <a :href="'{{ route('taches.index') }}?filters[projet_id]=' + item.id"
                           data-toggle="tooltip"
                           title="Gérer les tâches du projet"
                           class="btn btn-default btn-sm btn-action-secondary">
                            <i class="fas fa-tasks"></i>
                        </a>
                    </template>

                    <template x-if="permissions.clonerProjet">
                        <button type="button"
                                data-toggle="tooltip"
                                title="Cloner le projet"
                                class="btn btn-default btn-sm btn-action-secondary"
                                @click.prevent="
                                    const cloneUrl = '{{ route('projets.clonerProjet', ['id' => ':id']) }}'.replace(':id', item.id);
                                    const runClone = () => fetch(cloneUrl, {
                                        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                                        credentials: 'same-origin'
                                    }).then(r => r.json()).then(d => {
                                        fetchItems();
                                        if (window.Swal) window.Swal.fire({ icon: 'success', title: d.message || 'Le projet a été cloné avec succès.', timer: 2000, showConfirmButton: false });
                                    });
                                    if (window.Swal) {
                                        window.Swal.fire({
                                            title: 'Cloner le projet ?',
                                            text: 'Une copie complète du projet, ses tâches et ses livrables sera créée.',
                                            icon: 'question',
                                            showCancelButton: true,
                                            confirmButtonText: 'Cloner',
                                            cancelButtonText: 'Annuler'
                                        }).then(res => { if (res.isConfirmed) runClone(); });
                                    } else if (confirm('Cloner le projet ?')) {
                                        runClone();
                                    }
                                ">
                            <i class="fas fa-clone"></i>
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
@endsection

@section('projet-table')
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
                    <th style="width: 70px;" :class="sortClass('ordre')" @click="toggleSort('ordre')">
                        {{ ucfirst(__('PkgCreationProjet::projet.ordre')) }}
                    </th>
                    <th :class="sortClass('titre')" @click="toggleSort('titre')">
                        {{ ucfirst(__('PkgCreationProjet::projet.titre')) }}
                    </th>
                    <th>
                        {{ ucfirst(__('PkgCreationProjet::livrable.plural')) }}
                    </th>
                    <th class="text-center crud-actions-header">{{ __('Core::msg.action') }}</th>
                </tr>
            </thead>
            <tbody>
                @yield('projet-table-tbody')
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
