@extends('PkgGapp::eDataField._table')

@php
    $isMany = $isMany ?? false;
    $channelSlug = $channelSlug ?? 'eDataField';
@endphp

@section('eDataField-table')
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
                    <th class="w-24" :class="sortClass('displayOrder')" @click="toggleSort('displayOrder')">
                        {{ ucfirst(__('PkgGapp::eDataField.displayOrder')) }}
                    </th>
                    <th :class="sortClass('name')" @click="toggleSort('name')">
                        {{ ucfirst(__('PkgGapp::eDataField.name')) }}
                    </th>
                    @if(!$isMany)
                    <th :class="sortClass('e_model_id')" @click="toggleSort('e_model_id')">
                        {{ ucfirst(__('PkgGapp::eModel.singular')) }}
                    </th>
                    @endif
                    <th :class="sortClass('data_type')" @click="toggleSort('data_type')">
                        {{ ucfirst(__('PkgGapp::eDataField.data_type')) }}
                    </th>
                    <th class="text-center" :class="sortClass('displayInTable')" @click="toggleSort('displayInTable')">
                        {{ ucfirst(__('PkgGapp::eDataField.displayInTable')) }}
                    </th>
                    <th class="text-right crud-actions-header">{{ __('Core::msg.action') }}</th>
                </tr>
            </thead>
            <tbody>
                @section('eDataField-table-tbody')
                <template x-if="!loading && items.length === 0">
                    <tr>
                        <td colspan="{{ $isMany ? 6 : 7 }}" class="py-10 text-center" style="color: var(--aui-text-muted);">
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
                    <tr :id="'{{ $channelSlug }}-row-' + item.id"
                        data-gapp-drag-item
                        :data-id="item.id"
                        :class="dragRowClass(item)"
                        @dragover="dragOverOrdre($event, item)"
                        @drop="dropOrdre($event, item)">
                        <td class="text-center">
                            <template x-if="permissions.edit || permissions.destroy">
                                <input type="checkbox" class="aui-checkbox row-checkbox" :value="item.id" x-model.number="selectedIds">
                            </template>
                        </td>

                        <td>
                            <div class="sortable-button aui-drag-handle"
                                 :class="{ 'is-draggable': canDragOrdre(item) }"
                                 :draggable="canDragOrdre(item)"
                                 @dragstart="dragStartOrdre($event, item)"
                                 @dragend="dragEndOrdre()">
                                <i class="fas fa-grip-vertical text-xs opacity-60" :title="item.displayOrder ?? ''"></i>
                                <span class="aui-tabular font-medium" x-text="item.displayOrder ?? '—'"></span>
                            </div>
                        </td>

                        <td class="max-w-[260px] whitespace-normal"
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
                                    <div class="flex flex-wrap items-center gap-1.5">
                                        <strong class="font-semibold" style="color: var(--aui-text);" x-text="item.translated_label || item.name || '—'"></strong>
                                        <template x-if="item.custom_ui?.has_custom">
                                            <span class="aui-badge aui-badge-brand" title="{{ __('PkgGapp::eDataField.custom_ui') }}">
                                                <i class="fas fa-paint-brush"></i>
                                                <span>{{ __('Custom UI') }}</span>
                                            </span>
                                        </template>
                                    </div>
                                    <div class="text-xs font-mono" style="color: var(--aui-text-muted);" x-text="item.name || ''"></div>
                                </div>
                            </template>
                        </td>

                        @if(!$isMany)
                        <td :class="{ 'editable-cell': canInlineEdit(item, 'e_model_id') }"
                            data-gapp-inline-field="e_model_id"
                            :data-id="item.id"
                            @dblclick="startInlineEdit(item, 'e_model_id')">
                            <template x-if="isInlineEditing(item.id, 'e_model_id')">
                                <div class="flex items-center gap-1">
                                    <select class="aui-select aui-select-sm min-w-0 flex-1" :data-gapp-inline-input="item.id + '-e_model_id'" x-model="inlineEdit.value" :disabled="inlineEdit.saving" @change="commitInlineEdit()" @keydown.escape.prevent="cancelInlineEdit()">
                                        <template x-for="opt in inlineEdit.options" :key="opt.value">
                                            <option :value="opt.value" x-text="opt.label" :selected="String(opt.value) === String(inlineEdit.value)"></option>
                                        </template>
                                    </select>
                                    <button type="button" class="aui-btn aui-btn-secondary aui-btn-icon-sm" @click="cancelInlineEdit()" :disabled="inlineEdit.saving"><i class="fas fa-times"></i></button>
                                </div>
                            </template>
                            <template x-if="!isInlineEditing(item.id, 'e_model_id')">
                                <span x-text="item.eModel_name || '—'"></span>
                            </template>
                        </td>
                        @endif

                        <td class="max-w-[220px] whitespace-normal"
                            :class="{ 'editable-cell': canInlineEdit(item, 'data_type') }"
                            data-gapp-inline-field="data_type"
                            :data-id="item.id"
                            @dblclick="startInlineEdit(item, 'data_type')">
                            <template x-if="isInlineEditing(item.id, 'data_type')">
                                <div class="flex items-center gap-1">
                                    <input type="text" class="aui-input aui-input-sm min-w-0 flex-1" :data-gapp-inline-input="item.id + '-data_type'" x-model="inlineEdit.value" :disabled="inlineEdit.saving" @keydown.enter.prevent="commitInlineEdit()" @keydown.escape.prevent="cancelInlineEdit()">
                                    <button type="button" class="aui-btn aui-btn-primary aui-btn-icon-sm" @click="commitInlineEdit()" :disabled="inlineEdit.saving"><i class="fas fa-check"></i></button>
                                    <button type="button" class="aui-btn aui-btn-secondary aui-btn-icon-sm" @click="cancelInlineEdit()" :disabled="inlineEdit.saving"><i class="fas fa-times"></i></button>
                                </div>
                            </template>
                            <template x-if="!isInlineEditing(item.id, 'data_type')">
                                <span class="aui-badge aui-badge-neutral" x-text="item.data_type || '—'"></span>
                            </template>
                        </td>

                        <td class="text-center">
                            <span class="aui-badge"
                                  :class="item.displayInTable ? 'aui-badge-success' : 'aui-badge-neutral'"
                                  x-text="item.displayInTable ? '{{ __('Oui') }}' : '{{ __('Non') }}'"></span>
                        </td>

                        <td class="text-right crud-actions-cell">
                            <div class="crud-actions-wrapper flex items-center justify-end gap-1">
                                <div class="actions-secondary-group flex items-center gap-1">
                                    @section('eDataField-actions-secondary')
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
