@extends('PkgCreationProjet::projet._table')

@php
    $isMany = $isMany ?? false;
    $channelSlug = $channelSlug ?? 'projet';
@endphp

@section('projet-table-tbody')
<template x-if="!loading && items.length === 0">
    <tr>
        <td colspan="5" class="py-10 text-center" style="color: var(--aui-text-muted);">
            <i class="fas fa-inbox mb-2 block text-xl opacity-60"></i>
            <span class="text-sm">{{ __('Aucun enregistrement trouvé.') }}</span>
            <template x-if="hasActiveFilters">
                <div class="mt-3">
                    <button type="button" class="aui-btn aui-btn-soft aui-btn-xs" @click="resetFilters()">
                        <i class="fas fa-undo"></i>
                        <span>{{ __('Réinitialiser les filtres') }}</span>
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
                    class="aui-checkbox row-checkbox"
                    :value="item.id"
                    x-model.number="selectedIds"
                >
            </template>
        </td>

        <td
            :class="{ 'aui-editable-cell': canInlineEdit(item, 'ordre') }"
            data-gapp-inline-field="ordre"
            :data-id="item.id"
            @dblclick="startInlineEdit(item, 'ordre')">
            <template x-if="isInlineEditing(item.id, 'ordre')">
                <div class="flex items-center gap-1">
                    <input type="number"
                           class="aui-input aui-input-sm min-w-0 flex-1"
                           :data-gapp-inline-input="item.id + '-ordre'"
                           x-model="inlineEdit.value"
                           :disabled="inlineEdit.saving"
                           @keydown.enter.prevent="commitInlineEdit()"
                           @keydown.escape.prevent="cancelInlineEdit()">
                    <button type="button" class="aui-btn aui-btn-primary aui-btn-icon-sm" @click="commitInlineEdit()" :disabled="inlineEdit.saving" title="{{ __('Core::msg.save') }}">
                        <i class="fas fa-check"></i>
                    </button>
                    <button type="button" class="aui-btn aui-btn-secondary aui-btn-icon-sm" @click="cancelInlineEdit()" :disabled="inlineEdit.saving" title="{{ __('Core::msg.cancel') }}">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
            </template>
            <template x-if="!isInlineEditing(item.id, 'ordre')">
                <div class="sortable-button inline-flex items-center gap-1.5"
                     :class="{ 'is-draggable': canDragOrdre(item) }"
                     :draggable="canDragOrdre(item)"
                     @dragstart="dragStartOrdre($event, item)"
                     @dragend="dragEndOrdre()">
                    <span class="aui-drag-handle" :title="item.ordre">
                        <i class="fas fa-grip-vertical text-xs"></i>
                    </span>
                    <span class="aui-tabular text-xs font-medium" x-text="item.ordre ?? '—'"></span>
                </div>
            </template>
        </td>

        <td class="max-w-[440px] whitespace-normal"
            :class="{ 'aui-editable-cell': canInlineEdit(item, 'titre') }"
            data-gapp-inline-field="titre"
            :data-id="item.id"
            @dblclick="startInlineEdit(item, 'titre')">
            <template x-if="isInlineEditing(item.id, 'titre')">
                <div class="flex items-center gap-1">
                    <input type="text"
                           class="aui-input aui-input-sm min-w-0 flex-1"
                           :data-gapp-inline-input="item.id + '-titre'"
                           x-model="inlineEdit.value"
                           :disabled="inlineEdit.saving"
                           @keydown.enter.prevent="commitInlineEdit()"
                           @keydown.escape.prevent="cancelInlineEdit()">
                    <button type="button" class="aui-btn aui-btn-primary aui-btn-icon-sm" @click="commitInlineEdit()" :disabled="inlineEdit.saving" title="{{ __('Core::msg.save') }}">
                        <i class="fas fa-check"></i>
                    </button>
                    <button type="button" class="aui-btn aui-btn-secondary aui-btn-icon-sm" @click="cancelInlineEdit()" :disabled="inlineEdit.saving" title="{{ __('Core::msg.cancel') }}">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
            </template>
            <template x-if="!isInlineEditing(item.id, 'titre')">
                <div class="flex flex-col gap-2">
                    <div class="space-y-1">
                        <h6 class="text-sm font-semibold leading-snug" style="color: var(--aui-brand);" x-text="item.titre || '—'"></h6>

                        <div class="flex flex-wrap items-center gap-x-2 gap-y-1 text-xs" style="color: var(--aui-text-muted);">
                            <template x-if="item.sessionFormation_titre">
                                <span class="inline-flex items-center gap-1" title="Session de formation">
                                    <i class="fas fa-calendar-alt text-[10px]"></i>
                                    <span x-text="item.sessionFormation_titre"></span>
                                </span>
                            </template>

                            <template x-if="(item.affectationProjets_items || []).length > 0">
                                <span class="inline-flex flex-wrap items-center gap-1">
                                    <span class="opacity-40">|</span>
                                    <i class="fas fa-users text-[10px]" style="color: var(--aui-brand);"></i>
                                    <template x-for="(aff, idx) in (item.affectationProjets_items || [])" :key="aff.id">
                                        <span class="inline-flex items-center gap-1" :title="'Du ' + aff.date_debut_full + ' au ' + aff.date_fin_full">
                                            <a :href="aff.realisation_url" class="font-semibold italic hover:underline" style="color: var(--aui-brand);" x-text="aff.groupe_code"></a>
                                            <template x-if="(item.affectationProjets_items || []).length === 1 && aff.date_debut_full !== '--' && aff.date_fin_full !== '--'">
                                                <span class="aui-badge aui-badge-neutral aui-tabular">
                                                    <i class="far fa-calendar-alt text-[10px]"></i>
                                                    <span x-text="aff.date_debut_full + ' - ' + aff.date_fin_full"></span>
                                                </span>
                                            </template>
                                            <template x-if="(item.affectationProjets_items || []).length > 1 && aff.date_debut_short && aff.date_fin_short">
                                                <span class="aui-tabular text-[11px]" x-text="'(' + aff.date_debut_short + '-' + aff.date_fin_short + ')'"></span>
                                            </template>
                                            <span x-show="idx < (item.affectationProjets_items || []).length - 1">,</span>
                                        </span>
                                    </template>
                                </span>
                            </template>

                            <template x-if="item.formateur_label">
                                <span class="inline-flex items-center gap-1" title="Formateur assigné">
                                    <span class="opacity-40">|</span>
                                    <i class="fas fa-user-tie text-[10px]"></i>
                                    <span x-text="item.formateur_label"></span>
                                </span>
                            </template>

                            <span class="opacity-40">|</span>
                            <template x-if="item.is_auto_insert_chapitres">
                                <span class="aui-badge aui-badge-success" title="L'insertion automatique des chapitres est activée">
                                    <i class="fas fa-chalkboard"></i>
                                    <span>Auto</span>
                                </span>
                            </template>
                            <template x-if="!item.is_auto_insert_chapitres">
                                <span class="aui-badge aui-badge-neutral" title="L'insertion des chapitres est manuelle">
                                    <i class="fas fa-chalkboard"></i>
                                    <span>Manuel</span>
                                </span>
                            </template>
                        </div>
                    </div>

                    <template x-if="(item.mobilisationUas_items || []).length > 0">
                        <div class="rounded-lg border p-2.5 text-xs"
                             style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                            <div class="mb-1.5 flex items-center gap-1.5 text-[11px] font-semibold uppercase tracking-wide"
                                 style="color: var(--aui-text-secondary);">
                                <i class="fas fa-bullseye" style="color: var(--aui-status-danger-text);"></i>
                                <span>Unités d'Apprentissage &amp; Compétences</span>
                            </div>
                            <ul class="space-y-1">
                                <template x-for="mob in (item.mobilisationUas_items || [])" :key="mob.id">
                                    <li class="truncate">
                                        <i class="fas fa-check mr-1 text-[10px]" style="color: var(--aui-status-success-text);"></i>
                                        <template x-if="mob.ua_code">
                                            <span>
                                                <span class="mr-1 font-mono font-semibold" style="color: var(--aui-text);" x-text="mob.ua_code"></span>
                                                <span class="font-medium" style="color: var(--aui-text);" x-text="mob.ua_nom"></span>
                                            </span>
                                        </template>
                                        <template x-if="!mob.ua_code">
                                            <span class="font-medium" style="color: var(--aui-text);">N/A</span>
                                        </template>
                                        <template x-if="mob.comp_code">
                                            <span style="color: var(--aui-text-muted);">
                                                <span class="mx-1">&middot;</span>
                                                <span :title="mob.comp_nom || ''" x-text="mob.comp_code"></span>
                                            </span>
                                        </template>
                                    </li>
                                </template>
                            </ul>
                        </div>
                    </template>

                    <template x-if="(item.resources_items || []).length > 0">
                        <div class="flex flex-wrap items-center gap-1">
                            <span class="mr-1 text-[11px]" style="color: var(--aui-text-muted);">
                                <i class="fas fa-paperclip"></i> Ressources :
                            </span>
                            <template x-for="res in (item.resources_items || [])" :key="res.id">
                                <span class="aui-badge aui-badge-neutral" x-text="res.nom && res.nom.length > 20 ? res.nom.slice(0, 20) + '...' : res.nom"></span>
                            </template>
                        </div>
                    </template>
                </div>
            </template>
        </td>

        <td class="max-w-[320px] whitespace-normal">
            <template x-if="(item.livrables_items || []).length === 0">
                <span style="color: var(--aui-text-muted);">—</span>
            </template>
            <ul class="list-disc space-y-0.5 pl-4 text-xs" style="color: var(--aui-text-secondary);" x-show="(item.livrables_items || []).length > 0">
                <template x-for="liv in (item.livrables_items || [])" :key="liv.id">
                    <li x-text="liv.label"></li>
                </template>
            </ul>
        </td>

        <td class="text-right crud-actions-cell">
            <div class="crud-actions-wrapper flex items-center justify-end gap-1.5">
                <div class="actions-secondary-group flex items-center gap-1">
                    <template x-if="permissions.voirTaches">
                        <a :href="'{{ route('taches.index') }}?filters[projet_id]=' + item.id"
                           title="Gérer les tâches du projet"
                           class="aui-btn aui-btn-ghost aui-btn-icon-sm btn-action-secondary">
                            <i class="fas fa-tasks"></i>
                        </a>
                    </template>

                    <template x-if="permissions.clonerProjet">
                        <button type="button"
                                title="Cloner le projet"
                                class="aui-btn aui-btn-ghost aui-btn-icon-sm btn-action-secondary"
                                @click.prevent="
                                    const cloneUrl = '{{ route('projets.clonerProjet', ['id' => ':id']) }}'.replace(':id', item.id);
                                    const runClone = () => fetch(cloneUrl, {
                                        headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                                        credentials: 'same-origin'
                                    }).then(r => r.json()).then(d => {
                                        fetchItems();
                                        window.GappUI?.Notifier?.success(d.message || 'Le projet a été cloné avec succès.');
                                    }).catch(err => {
                                        window.GappUI?.Notifier?.error(err?.message || 'Erreur lors du clonage.');
                                    });
                                    if (window.confirm('Cloner le projet ? Une copie complète du projet, ses tâches et ses livrables sera créée.')) {
                                        runClone();
                                    }
                                ">
                            <i class="fas fa-clone"></i>
                        </button>
                    </template>
                </div>
                <div class="actions-main-group flex items-center gap-1">
                    <template x-if="permissions.edit && canItem('update', item.id)">
                        <a :href="urls.index + '?modal=edit&id=' + item.id"
                           @click.prevent="openEdit(item)"
                           class="aui-btn aui-btn-soft aui-btn-icon-sm btn-action-main"
                           title="{{ __('Core::msg.edit') }}">
                            <i class="fas fa-pen"></i>
                        </a>
                    </template>

                    <template x-if="permissions.show && canItem('view', item.id)">
                        <a :href="urls.show.replace(':id', item.id)"
                           @click.prevent="openShow(item)"
                           class="aui-btn aui-btn-ghost aui-btn-icon-sm btn-action-main"
                           title="{{ __('Core::msg.show') }}">
                            <i class="fas fa-eye"></i>
                        </a>
                    </template>

                    <template x-if="permissions.destroy && canItem('delete', item.id)">
                        <button type="button"
                                @click="deleteItem(item)"
                                class="aui-btn aui-btn-danger-soft aui-btn-icon-sm btn-action-delete"
                                title="{{ __('Core::msg.delete') }}">
                            <i class="fas fa-trash-alt"></i>
                        </button>
                    </template>
                </div>
            </div>
        </td>
    </tr>
</template>
@endsection

@section('projet-table')
<div id="{{ $channelSlug }}-data-container" class="data-container relative">
    <div class="aui-table-wrap rounded-none border-0 crud-card-body" id="{{ $channelSlug }}-crud-card-body">
        <table class="aui-table">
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
                    <th class="w-20" :class="sortClass('ordre')" @click="toggleSort('ordre')">
                        {{ ucfirst(__('PkgCreationProjet::projet.ordre')) }}
                    </th>
                    <th :class="sortClass('titre')" @click="toggleSort('titre')">
                        {{ ucfirst(__('PkgCreationProjet::projet.titre')) }}
                    </th>
                    <th>
                        {{ ucfirst(__('PkgCreationProjet::livrable.plural')) }}
                    </th>
                    <th class="text-right crud-actions-header">{{ __('Core::msg.action') }}</th>
                </tr>
            </thead>
            <tbody>
                @yield('projet-table-tbody')
            </tbody>
        </table>
    </div>

    <div class="aui-card-footer flex-col gap-3 sm:flex-row">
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
