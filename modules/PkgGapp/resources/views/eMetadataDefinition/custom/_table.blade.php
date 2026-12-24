@extends('PkgGapp::eMetadataDefinition._table')

@php
    $isMany = $isMany ?? false;
    $channelSlug = $channelSlug ?? 'eMetadataDefinition';
@endphp

@section('eMetadataDefinition-table')
<div id="{{ $channelSlug }}-data-container" class="data-container">
    <div class="card-body p-0 crud-card-body table-responsive" id="{{ $channelSlug }}-crud-card-body">
        <table class="table table-striped text-nowrap" style="width: 100%;">
            <thead>
                <tr>
                    <th class="text-center" style="width: 40px;">
                        <template x-if="permissions.edit || permissions.destroy">
                            <input type="checkbox" class="check-all" :checked="isAllSelected" @change="toggleAll()" title="{{ __('Tout sélectionner') }}">
                        </template>
                    </th>
                    <th :class="sortClass('name')" @click="toggleSort('name')">
                        {{ ucfirst(__('PkgGapp::eMetadataDefinition.name')) }}
                    </th>
                    <th :class="sortClass('groupe')" @click="toggleSort('groupe')">
                        {{ ucfirst(__('PkgGapp::eMetadataDefinition.groupe')) }}
                    </th>
                    <th :class="sortClass('type')" @click="toggleSort('type')">
                        {{ ucfirst(__('PkgGapp::eMetadataDefinition.type')) }}
                    </th>
                    <th :class="sortClass('scope')" @click="toggleSort('scope')">
                        {{ ucfirst(__('PkgGapp::eMetadataDefinition.scope')) }}
                    </th>
                    <th>{{ __('PkgGapp::eMetadataDefinition.supported_v3') }}</th>
                    <th :class="sortClass('description')" @click="toggleSort('description')">
                        {{ ucfirst(__('PkgGapp::eMetadataDefinition.description')) }}
                    </th>
                    <th class="text-center crud-actions-header">{{ __('Core::msg.action') }}</th>
                </tr>
            </thead>
            <tbody>
                @section('eMetadataDefinition-table-tbody')
                <template x-if="!loading && items.length === 0">
                    <tr>
                        <td colspan="8" class="text-center py-4 text-muted">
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
                                <input type="checkbox" class="row-checkbox" :value="item.id" x-model.number="selectedIds">
                            </template>
                        </td>

                        <td style="white-space: normal; max-width: 220px;"
                            :class="{ 'editable-cell': canInlineEdit(item, 'name') }"
                            data-gapp-inline-field="name"
                            :data-id="item.id"
                            @dblclick="startInlineEdit(item, 'name')">
                            <template x-if="isInlineEditing(item.id, 'name')">
                                <div class="input-group input-group-sm">
                                    <input type="text" class="form-control form-control-sm" :data-gapp-inline-input="item.id + '-name'" x-model="inlineEdit.value" :disabled="inlineEdit.saving" @keydown.enter.prevent="commitInlineEdit()" @keydown.escape.prevent="cancelInlineEdit()">
                                    <div class="input-group-append">
                                        <button type="button" class="btn btn-info" @click="commitInlineEdit()" :disabled="inlineEdit.saving"><i class="fas fa-check"></i></button>
                                        <button type="button" class="btn btn-default" @click="cancelInlineEdit()" :disabled="inlineEdit.saving"><i class="fas fa-times"></i></button>
                                    </div>
                                </div>
                            </template>
                            <template x-if="!isInlineEditing(item.id, 'name')">
                                <div>
                                    <strong x-text="item.name || '—'"></strong>
                                    <div class="small text-muted" x-show="item.reference && item.reference !== item.name" x-text="item.reference"></div>
                                </div>
                            </template>
                        </td>

                        <td :class="{ 'editable-cell': canInlineEdit(item, 'groupe') }"
                            data-gapp-inline-field="groupe"
                            :data-id="item.id"
                            @dblclick="startInlineEdit(item, 'groupe')">
                            <template x-if="isInlineEditing(item.id, 'groupe')">
                                <div class="input-group input-group-sm">
                                    <input type="text" class="form-control form-control-sm" :data-gapp-inline-input="item.id + '-groupe'" x-model="inlineEdit.value" :disabled="inlineEdit.saving" @keydown.enter.prevent="commitInlineEdit()" @keydown.escape.prevent="cancelInlineEdit()">
                                    <div class="input-group-append">
                                        <button type="button" class="btn btn-info" @click="commitInlineEdit()" :disabled="inlineEdit.saving"><i class="fas fa-check"></i></button>
                                        <button type="button" class="btn btn-default" @click="cancelInlineEdit()" :disabled="inlineEdit.saving"><i class="fas fa-times"></i></button>
                                    </div>
                                </div>
                            </template>
                            <template x-if="!isInlineEditing(item.id, 'groupe')">
                                <span class="badge badge-light border" x-text="item.groupe || '—'"></span>
                            </template>
                        </td>

                        <td><span class="badge badge-info" x-text="item.type || '—'"></span></td>
                        <td><span class="badge badge-secondary" x-text="item.scope || '—'"></span></td>
                        <td>
                            <span class="badge"
                                  :class="item.supported_v3 ? 'badge-success' : 'badge-warning'"
                                  x-text="item.supported_v3 ? '{{ __('Natif V3') }}' : '{{ __('Non câblé V3') }}'"></span>
                        </td>

                        <td style="white-space: normal; max-width: 280px;"
                            :class="{ 'editable-cell': canInlineEdit(item, 'description') }"
                            data-gapp-inline-field="description"
                            :data-id="item.id"
                            @dblclick="startInlineEdit(item, 'description')">
                            <template x-if="isInlineEditing(item.id, 'description')">
                                <div class="input-group input-group-sm">
                                    <input type="text" class="form-control form-control-sm" :data-gapp-inline-input="item.id + '-description'" x-model="inlineEdit.value" :disabled="inlineEdit.saving" @keydown.enter.prevent="commitInlineEdit()" @keydown.escape.prevent="cancelInlineEdit()">
                                    <div class="input-group-append">
                                        <button type="button" class="btn btn-info" @click="commitInlineEdit()" :disabled="inlineEdit.saving"><i class="fas fa-check"></i></button>
                                        <button type="button" class="btn btn-default" @click="cancelInlineEdit()" :disabled="inlineEdit.saving"><i class="fas fa-times"></i></button>
                                    </div>
                                </div>
                            </template>
                            <template x-if="!isInlineEditing(item.id, 'description')">
                                <div>
                                    <div class="small" x-text="item.description || '—'"></div>
                                    <code class="small text-muted d-block mt-1" x-show="item.example_value" x-text="String(item.example_value).slice(0, 60)"></code>
                                </div>
                            </template>
                        </td>

                        <td class="text-right wrappable crud-actions-cell">
                            <div class="crud-actions-wrapper">
                                <div class="actions-secondary-group">
                                    @section('eMetadataDefinition-actions-secondary')
                                    @show
                                </div>
                                <div class="actions-main-group">
                                    <template x-if="permissions.edit && canItem('update', item.id)">
                                        <a :href="urls.index + '?modal=edit&id=' + item.id" @click.prevent="openEdit(item)" class="btn btn-sm btn-default btn-action-main" title="{{ __('Core::msg.edit') }}">
                                            <i class="fas fa-pen-square"></i>
                                        </a>
                                    </template>
                                    <template x-if="permissions.show && canItem('view', item.id)">
                                        <a :href="urls.show.replace(':id', item.id)" @click.prevent="openShow(item)" class="btn btn-default btn-sm btn-action-main" title="{{ __('Core::msg.show') }}">
                                            <i class="fas fa-info-circle"></i>
                                        </a>
                                    </template>
                                    <template x-if="permissions.destroy && canItem('delete', item.id)">
                                        <button type="button" @click="deleteItem(item)" class="btn btn-sm btn-danger btn-action-delete" title="{{ __('Core::msg.delete') }}">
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

    <div class="card-footer d-flex flex-column flex-md-row align-items-center justify-content-between">
        <div class="d-flex align-items-center mb-2 mb-md-0 text-muted small">
            <span class="mr-2">{{ __('Afficher') }}</span>
            <select class="form-control form-control-sm w-auto mr-2" :value="perPage" @change="setPerPage($event.target.value)">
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
