@extends('PkgGapp::eModel._table')

@php
    $isMany = $isMany ?? false;
    $channelSlug = $channelSlug ?? 'eModel';
@endphp

@section('eModel-table')
<div id="{{ $channelSlug }}-data-container" class="data-container">
    <div class="aui-table-wrap rounded-none border-0 crud-card-body" id="{{ $channelSlug }}-crud-card-body">
        <table class="aui-table">
            <thead>
                <tr>
                    <th class="w-10 text-center">
                        <template x-if="permissions.edit || permissions.destroy">
                            <input type="checkbox" class="aui-checkbox check-all" :checked="isAllSelected" @change="toggleAll()" title="{{ __('Tout sélectionner') }}">
                        </template>
                    </th>
                    <th class="w-16 text-center" :class="sortClass('icone')" @click="toggleSort('icone')">
                        {{ ucfirst(__('PkgGapp::eModel.icone')) }}
                    </th>
                    <th :class="sortClass('name')" @click="toggleSort('name')">
                        {{ ucfirst(__('PkgGapp::eModel.name')) }}
                    </th>
                    @if(!$isMany)
                    <th :class="sortClass('e_package_id')" @click="toggleSort('e_package_id')">
                        {{ ucfirst(__('PkgGapp::ePackage.singular')) }}
                    </th>
                    @endif
                    <th>{{ __('PkgGapp::eModel.gapp_version') }}</th>
                    <th>{{ __('PkgGapp::eModel.affichage_custom') }}</th>
                    <th>{{ __('PkgGapp::eModel.traitement_custom') }}</th>
                    <th class="text-right crud-actions-header">{{ __('Core::msg.action') }}</th>
                </tr>
            </thead>
            <tbody>
                @section('eModel-table-tbody')
                <template x-if="!loading && items.length === 0">
                    <tr>
                        <td colspan="{{ $isMany ? 7 : 8 }}" class="py-10 text-center" style="color: var(--aui-text-muted);">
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
                    <tr :id="'{{ $channelSlug }}-row-' + item.id" :data-id="item.id">
                        <td class="text-center">
                            <template x-if="permissions.edit || permissions.destroy">
                                <input type="checkbox" class="aui-checkbox row-checkbox" :value="item.id" x-model.number="selectedIds">
                            </template>
                        </td>

                        <td class="text-center">
                            <i :class="item.icone && !String(item.icone).includes(' ') ? 'fas ' + item.icone : (item.icone || 'fas fa-table')" style="color: var(--aui-brand);"></i>
                        </td>

                        <td class="max-w-[240px] whitespace-normal"
                            :class="{ 'editable-cell': canInlineEdit(item, 'name') }"
                            data-gapp-inline-field="name"
                            :data-id="item.id"
                            @dblclick="startInlineEdit(item, 'name')">
                            <template x-if="isInlineEditing(item.id, 'name')">
                                <div class="flex items-center gap-1">
                                    <input type="text" class="aui-input aui-input-sm min-w-0 flex-1" :data-gapp-inline-input="item.id + '-name'" x-model="inlineEdit.value" :disabled="inlineEdit.saving" @keydown.enter.prevent="commitInlineEdit()" @keydown.escape.prevent="cancelInlineEdit()">
                                    <button type="button" class="aui-btn aui-btn-primary aui-btn-icon-sm" @click="commitInlineEdit()" :disabled="inlineEdit.saving"><i class="fas fa-check"></i></button>
                                    <button type="button" class="aui-btn aui-btn-secondary aui-btn-icon-sm" @click="cancelInlineEdit()" :disabled="inlineEdit.saving"><i class="fas fa-times"></i></button>
                                </div>
                            </template>
                            <template x-if="!isInlineEditing(item.id, 'name')">
                                <div>
                                    <strong class="font-semibold" style="color: var(--aui-text);" x-text="item.name || '—'"></strong>
                                    <div class="text-xs font-mono" style="color: var(--aui-text-muted);" x-show="item.table_name" x-text="item.table_name"></div>
                                </div>
                            </template>
                        </td>

                        @if(!$isMany)
                        <td :class="{ 'editable-cell': canInlineEdit(item, 'e_package_id') }"
                            data-gapp-inline-field="e_package_id"
                            :data-id="item.id"
                            @dblclick="startInlineEdit(item, 'e_package_id')">
                            <template x-if="isInlineEditing(item.id, 'e_package_id')">
                                <div class="flex items-center gap-1">
                                    <select class="aui-select aui-select-sm min-w-0 flex-1" :data-gapp-inline-input="item.id + '-e_package_id'" x-model="inlineEdit.value" :disabled="inlineEdit.saving" @change="commitInlineEdit()" @keydown.escape.prevent="cancelInlineEdit()">
                                        <template x-for="opt in inlineEdit.options" :key="opt.value">
                                            <option :value="opt.value" x-text="opt.label" :selected="String(opt.value) === String(inlineEdit.value)"></option>
                                        </template>
                                    </select>
                                    <button type="button" class="aui-btn aui-btn-secondary aui-btn-icon-sm" @click="cancelInlineEdit()" :disabled="inlineEdit.saving"><i class="fas fa-times"></i></button>
                                </div>
                            </template>
                            <template x-if="!isInlineEditing(item.id, 'e_package_id')">
                                <span x-text="item.ePackage_name || '—'"></span>
                            </template>
                        </td>
                        @endif

                        <td>
                            <div class="flex flex-wrap items-center gap-1.5">
                                <span class="aui-badge"
                                      :class="item.gapp_mode === 'V3' ? 'aui-badge-success' : (item.gapp_mode === 'V1' ? 'aui-badge-warning' : 'aui-badge-neutral')"
                                      x-text="item.gapp_mode === 'V3' ? ('V3' + (item.gapp_version ? ' · ' + item.gapp_version : '')) : (item.gapp_mode || 'NONE')"></span>
                                <template x-if="(item.unlocked_base_files || []).length > 0">
                                    <span class="aui-badge aui-badge-danger aui-tabular" :title="(item.unlocked_base_files || []).join(', ')">
                                        {{ __('Déverrouillé') }} (<span x-text="item.unlocked_base_files.length"></span>)
                                    </span>
                                </template>
                            </div>
                        </td>

                        <td>
                            <div class="flex flex-wrap items-center gap-1">
                                <span class="aui-badge aui-tabular"
                                      :class="item.affichage_all_validated ? 'aui-badge-success' : ((item.custom_view_count || 0) > 0 ? 'aui-badge-brand' : 'aui-badge-neutral')"
                                      x-text="item.affichage_all_validated ? ('Custom View : Validé Concepteur (' + (item.custom_view_count || 0) + ')') : ((item.custom_view_count || 0) > 0 ? ('Custom View (' + (item.custom_view_count || 0) + ')') : '{{ __('Natif') }}')"></span>
                                <template x-if="(item.execution_stats?.view_replaces_parent || 0) > 0">
                                    <span class="aui-badge aui-badge-warning aui-tabular text-[10px]"
                                          x-text="item.execution_stats.view_replaces_parent + ' remplace parent'"></span>
                                </template>
                                <template x-if="(item.custom_view_count || 0) > 0 && !item.affichage_all_validated && (item.affichage_validated_count || 0) > 0">
                                    <span class="aui-badge aui-badge-success aui-tabular text-[10px]"
                                          x-text="(item.affichage_validated_count || 0) + ' {{ __('validé(s)') }}'"></span>
                                </template>
                            </div>
                        </td>

                        <td>
                            <div class="flex flex-wrap items-center gap-1">
                                <span class="aui-badge aui-tabular"
                                      :class="item.traitement_all_validated ? 'aui-badge-success' : ((item.custom_code_count || 0) > 0 ? 'aui-badge-info' : 'aui-badge-neutral')"
                                      x-text="item.traitement_all_validated ? ('Custom Code : Validé Concepteur (' + (item.custom_code_count || 0) + ')') : ((item.custom_code_count || 0) > 0 ? ('Custom Code (' + (item.custom_code_count || 0) + ')') : '{{ __('Natif') }}')"></span>
                                <template x-if="(item.custom_code_count || 0) > 0 && !item.traitement_all_validated && (item.traitement_validated_count || 0) > 0">
                                    <span class="aui-badge aui-badge-success aui-tabular text-[10px]"
                                          x-text="(item.traitement_validated_count || 0) + ' {{ __('validé(s)') }}'"></span>
                                </template>
                            </div>
                        </td>

                        <td class="text-right crud-actions-cell">
                            <div class="crud-actions-wrapper flex items-center justify-end gap-1">
                                <div class="actions-secondary-group flex items-center gap-1">
                                    @section('eModel-actions-secondary')
                                    @show
                                </div>
                                <div class="actions-main-group flex items-center gap-1">
                                    <template x-if="permissions.edit && canItem('update', item.id)">
                                        <a :href="urls.index + '?modal=edit&id=' + item.id" @click.prevent="openEdit(item)" class="aui-btn aui-btn-ghost aui-btn-icon-sm btn-action-main" title="{{ __('Core::msg.edit') }}">
                                            <i class="fas fa-pen-square"></i>
                                        </a>
                                    </template>
                                    <template x-if="permissions.show && canItem('view', item.id)">
                                        <a :href="urls.show.replace(':id', item.id)" @click.prevent="openShow(item)" class="aui-btn aui-btn-ghost aui-btn-icon-sm btn-action-main" title="{{ __('Core::msg.show') }}">
                                            <i class="fas fa-info-circle"></i>
                                        </a>
                                    </template>
                                    <template x-if="permissions.destroy && canItem('delete', item.id)">
                                        <button type="button" @click="deleteItem(item)" class="aui-btn aui-btn-danger-soft aui-btn-icon-sm btn-action-delete" title="{{ __('Core::msg.delete') }}">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </template>
                                </div>
                            </div>
                        </td>
                    </tr>
                </template>
                @show
            </tbody>
        </table>
    </div>

    <div class="aui-card-footer flex-col gap-3 sm:flex-row">
        <div class="flex items-center gap-2 text-xs" style="color: var(--aui-text-muted);">
            <span>{{ __('Afficher') }}</span>
            <select class="aui-select aui-select-sm w-auto" :value="perPage" @change="setPerPage($event.target.value)">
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
                    <button type="button" class="aui-page-btn" :disabled="(meta.current_page || 1) <= 1" @click="goToPage((meta.current_page || 1) - 1)">&laquo;</button>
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
                    <button type="button" class="aui-page-btn" :disabled="(meta.current_page || 1) >= (meta.last_page || 1)" @click="goToPage((meta.current_page || 1) + 1)">&raquo;</button>
                </li>
            </ul>
        </nav>
    </div>
</div>
@endsection
