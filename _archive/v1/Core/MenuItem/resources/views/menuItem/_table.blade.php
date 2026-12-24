@php
    $channelSlug = $channelSlug ?? 'menuitem';
@endphp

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
                    <th style="width: 55px;" :class="sortClass('ordre')" @click="toggleSort('ordre')" title="{{ ucfirst(__('Core::menuItem.ordre')) }}">
                        #
                    </th>
                    <th>{{ ucfirst(__('Core::menuItem.role_id')) }}</th>
                    <th :class="sortClass('label')" @click="toggleSort('label')" title="{{ ucfirst(__('Core::menuItem.label')) }}">
                        {{ __('Menu') }}
                    </th>
                    <th>{{ ucfirst(__('Core::menuItem.parent_id')) }}</th>
                    <th>{{ ucfirst(__('Core::menuItem.route_name')) }}</th>
                    <th>{{ ucfirst(__('Core::menuItem.permission_name')) }}</th>
                    <th class="text-center" :class="sortClass('is_active')" @click="toggleSort('is_active')">
                        {{ ucfirst(__('Core::menuItem.is_active')) }}
                    </th>
                    <th class="text-center crud-actions-header">{{ __('Core::msg.action') }}</th>
                </tr>
            </thead>
            <tbody>
                <template x-if="!loading && items.length === 0">
                    <tr>
                        <td colspan="9" class="text-center py-4 text-muted">
                            <i class="fas fa-inbox fa-lg d-block mb-2"></i>
                            <span>{{ __('Aucun enregistrement trouvé.') }}</span>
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
                                <input type="checkbox" class="row-checkbox" :value="item.id" x-model.number="selectedIds">
                            </template>
                        </td>

                        <td :class="{ 'editable-cell': canInlineEdit(item, 'ordre') }"
                            data-gapp-inline-field="ordre"
                            :data-id="item.id"
                            @dblclick="startInlineEdit(item, 'ordre')">
                            <template x-if="isInlineEditing(item.id, 'ordre')">
                                <div class="input-group input-group-sm">
                                    <input type="number" class="form-control form-control-sm" x-model="inlineEdit.value"
                                           :disabled="inlineEdit.saving"
                                           @keydown.enter.prevent="commitInlineEdit()"
                                           @keydown.escape.prevent="cancelInlineEdit()">
                                    <div class="input-group-append">
                                        <button type="button" class="btn btn-info" @click="commitInlineEdit()" :disabled="inlineEdit.saving">
                                            <i class="fas fa-check"></i>
                                        </button>
                                        <button type="button" class="btn btn-default" @click="cancelInlineEdit()" :disabled="inlineEdit.saving">
                                            <i class="fas fa-times"></i>
                                        </button>
                                    </div>
                                </div>
                            </template>
                            <template x-if="!isInlineEditing(item.id, 'ordre')">
                                <div class="sortable-button d-flex align-items-center"
                                     :class="{ 'is-draggable': canDragOrdre(item) }"
                                     :draggable="canDragOrdre(item)"
                                     @dragstart="dragStartOrdre($event, item)"
                                     @dragend="dragEndOrdre()"
                                     style="min-height: 26px;">
                                    <i class="fas fa-grip-vertical mr-2 text-muted"></i>
                                    <span x-text="item.ordre ?? '—'"></span>
                                </div>
                            </template>
                        </td>

                        <td>
                            <span class="badge badge-info" x-text="item.role_name || '—'"></span>
                        </td>

                        <td :class="{ 'editable-cell': canInlineEdit(item, 'label') }"
                            data-gapp-inline-field="label"
                            :data-id="item.id"
                            @dblclick="startInlineEdit(item, 'label')">
                            <template x-if="isInlineEditing(item.id, 'label')">
                                <div class="input-group input-group-sm">
                                    <input type="text" class="form-control form-control-sm" x-model="inlineEdit.value"
                                           :disabled="inlineEdit.saving"
                                           @keydown.enter.prevent="commitInlineEdit()"
                                           @keydown.escape.prevent="cancelInlineEdit()">
                                    <div class="input-group-append">
                                        <button type="button" class="btn btn-info" @click="commitInlineEdit()" :disabled="inlineEdit.saving">
                                            <i class="fas fa-check"></i>
                                        </button>
                                        <button type="button" class="btn btn-default" @click="cancelInlineEdit()" :disabled="inlineEdit.saving">
                                            <i class="fas fa-times"></i>
                                        </button>
                                    </div>
                                </div>
                            </template>
                            <template x-if="!isInlineEditing(item.id, 'label')">
                                <span class="d-inline-flex align-items-center"
                                      :class="item.parent_id ? 'pl-3' : (!item.route_name ? 'font-weight-bold' : '')">
                                    <span x-show="item.parent_id" class="text-muted mr-1" aria-hidden="true">↳</span>
                                    <i :class="(item.icon || 'fas fa-circle') + ' mr-1 text-muted'"></i>
                                    <span x-text="item.label || '—'"></span>
                                    <span x-show="!item.route_name && !item.parent_id" class="badge badge-light border ml-2">{{ __('Groupe') }}</span>
                                </span>
                            </template>
                        </td>

                        <td>
                            <span class="text-muted" x-text="item.parent_label || '—'"></span>
                        </td>

                        <td>
                            <template x-if="item.route_name">
                                <code class="small" x-text="item.route_name"></code>
                            </template>
                            <template x-if="!item.route_name">
                                <span class="badge badge-secondary">{{ __('Groupe') }}</span>
                            </template>
                        </td>

                        <td>
                            <span class="small text-muted" x-text="item.permission_name || '—'"></span>
                        </td>

                        <td class="text-center"
                            :class="{ 'editable-cell': canInlineEdit(item, 'is_active') }"
                            data-gapp-inline-field="is_active"
                            :data-id="item.id"
                            @dblclick="startInlineEdit(item, 'is_active')">
                            <template x-if="isInlineEditing(item.id, 'is_active')">
                                <div class="input-group input-group-sm justify-content-center">
                                    <select class="form-control form-control-sm" x-model="inlineEdit.value" :disabled="inlineEdit.saving"
                                            @change="commitInlineEdit()">
                                        <option value="1">{{ __('Oui') }}</option>
                                        <option value="0">{{ __('Non') }}</option>
                                    </select>
                                </div>
                            </template>
                            <template x-if="!isInlineEditing(item.id, 'is_active')">
                                <span class="badge"
                                      :class="item.is_active ? 'badge-success' : 'badge-secondary'"
                                      x-text="item.is_active ? '{{ __('Oui') }}' : '{{ __('Non') }}'"></span>
                            </template>
                        </td>

                        <td class="text-center crud-actions-cell">
                            <template x-if="permissions.show && canItem('view', item.id)">
                                <button type="button" class="btn btn-xs btn-default mr-1" @click="openShow(item)" title="{{ __('Core::msg.show') }}">
                                    <i class="fas fa-eye"></i>
                                </button>
                            </template>
                            <template x-if="permissions.edit && canItem('update', item.id)">
                                <button type="button" class="btn btn-xs btn-info mr-1" @click="openEdit(item)" title="{{ __('Core::msg.edit') }}">
                                    <i class="fas fa-edit"></i>
                                </button>
                            </template>
                            <template x-if="permissions.destroy && canItem('delete', item.id)">
                                <button type="button" class="btn btn-xs btn-danger" @click="deleteItem(item)" title="{{ __('Core::msg.delete') }}">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </template>
                        </td>
                    </tr>
                </template>
            </tbody>
        </table>
    </div>

    <div class="card-footer d-flex align-items-center justify-content-between" x-show="meta.total > 0">
        <div class="text-muted small">
            <span x-text="meta.from"></span> – <span x-text="meta.to"></span> / <span x-text="meta.total"></span>
        </div>
        <ul class="pagination pagination-sm m-0">
            <li class="page-item" :class="{ disabled: meta.current_page <= 1 }">
                <button type="button" class="page-link" @click="goToPage(meta.current_page - 1)">&laquo;</button>
            </li>
            <li class="page-item disabled">
                <span class="page-link" x-text="meta.current_page + ' / ' + meta.last_page"></span>
            </li>
            <li class="page-item" :class="{ disabled: meta.current_page >= meta.last_page }">
                <button type="button" class="page-link" @click="goToPage(meta.current_page + 1)">&raquo;</button>
            </li>
        </ul>
    </div>
</div>
