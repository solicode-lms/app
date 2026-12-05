{{-- Gapp v3 --}}

@php
    $isMany = $isMany ?? false;
    $channelSlug = $channelSlug ?? 'widget';
@endphp

@section('widget-table')
<div id="{{ $channelSlug }}-data-container" class="data-container">
    <div class="card-body p-0 crud-card-body table-responsive" id="{{ $channelSlug }}-crud-card-body">
        <table class="table table-striped text-nowrap" style="width: 100%;">
            <thead>
                <tr>
                    <th class="text-center" style="width: 40px;">
                        <template x-if="permissions.edit || permissions.destroy">
                            <input type="checkbox" class="check-all" :checked="isAllSelected" @change="toggleAll()">
                        </template>
                    </th>
                    <th style="width: 75px;" :class="sortClass('ordre')" @click="toggleSort('ordre')">
                        {{ __('PkgWidgets::widget.ordre') }}
                    </th>
                    <th :class="sortClass('name')" @click="toggleSort('name')">
                        {{ __('PkgWidgets::widget.name') }}
                    </th>
                    <th :class="sortClass('type')" @click="toggleSort('type')">
                        {{ __('PkgWidgets::widget.type') }}
                    </th>
                    <th :class="sortClass('section')" @click="toggleSort('section')">
                        {{ __('PkgWidgets::widget.section') }}
                    </th>
                    <th :class="sortClass('sys_color_id')" @click="toggleSort('sys_color_id')">
                        {{ __('Core::sysColor.singular') }}
                    </th>
                    <th :class="sortClass('is_default_visible')" @click="toggleSort('is_default_visible')">
                        {{ __('PkgWidgets::widget.is_default_visible') }}
                    </th>
                    <th>{{ __('PkgAutorisation::role.plural') }}</th>
                    <th class="text-center crud-actions-header">{{ __('Core::msg.action') }}</th>
                </tr>
            </thead>
            <tbody>
                @section('widget-table-tbody')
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
                                    <input type="number" class="form-control form-control-sm" :data-gapp-inline-input="item.id + '-ordre'" x-model="inlineEdit.value" @keydown.enter.prevent="commitInlineEdit()" @keydown.escape.prevent="cancelInlineEdit()">
                                    <div class="input-group-append">
                                        <button type="button" class="btn btn-info" @click="commitInlineEdit()"><i class="fas fa-check"></i></button>
                                        <button type="button" class="btn btn-default" @click="cancelInlineEdit()"><i class="fas fa-times"></i></button>
                                    </div>
                                </div>
                            </template>
                            <template x-if="!isInlineEditing(item.id, 'ordre')">
                                <div class="sortable-button d-flex align-items-center"
                                     :class="{ 'is-draggable': canDragOrdre(item) }"
                                     :draggable="canDragOrdre(item)"
                                     @dragstart="dragStartOrdre($event, item)"
                                     @dragend="dragEndOrdre()">
                                    <i class="fas fa-th-list mr-2 text-muted" :title="item.ordre"></i>
                                    <span x-text="item.ordre ?? '—'"></span>
                                </div>
                            </template>
                        </td>

                        <td :class="{ 'editable-cell': canInlineEdit(item, 'name') }"
                            data-gapp-inline-field="name"
                            :data-id="item.id"
                            @dblclick="startInlineEdit(item, 'name')">
                            <template x-if="isInlineEditing(item.id, 'name')">
                                <div class="input-group input-group-sm">
                                    <input type="text" class="form-control form-control-sm" :data-gapp-inline-input="item.id + '-name'" x-model="inlineEdit.value" @keydown.enter.prevent="commitInlineEdit()" @keydown.escape.prevent="cancelInlineEdit()">
                                    <div class="input-group-append">
                                        <button type="button" class="btn btn-info" @click="commitInlineEdit()"><i class="fas fa-check"></i></button>
                                        <button type="button" class="btn btn-default" @click="cancelInlineEdit()"><i class="fas fa-times"></i></button>
                                    </div>
                                </div>
                            </template>
                            <template x-if="!isInlineEditing(item.id, 'name')">
                                <div>
                                    <i :class="(item.icon || 'fas fa-chart-pie') + ' mr-1 text-info'"></i>
                                    <span class="font-weight-bold" x-text="item.name || '—'"></span>
                                    <small class="d-block text-muted" x-text="item.reference || ''"></small>
                                </div>
                            </template>
                        </td>

                        <td><span class="badge badge-light border" x-text="item.type || '—'"></span></td>
                        <td><span class="badge badge-secondary" x-text="item.section || '—'"></span></td>

                        <td>
                            <template x-if="item.sysColor_hex">
                                <span class="badge"
                                      :style="{ backgroundColor: item.sysColor_hex, color: '#ffffff' }"
                                      x-text="item.sysColor_name || item.sysColor_hex"></span>
                            </template>
                            <template x-if="!item.sysColor_hex">
                                <span class="text-muted">—</span>
                            </template>
                        </td>

                        <td :class="{ 'editable-cell': canInlineEdit(item, 'is_default_visible') }"
                            data-gapp-inline-field="is_default_visible"
                            :data-id="item.id"
                            @dblclick="startInlineEdit(item, 'is_default_visible')">
                            <span class="badge"
                                  :class="item.is_default_visible ? 'badge-success' : 'badge-secondary'"
                                  x-text="item.is_default_visible ? '{{ __('Oui') }}' : '{{ __('Non') }}'"></span>
                        </td>

                        <td>
                            <template x-for="roleName in (item.roles_labels || [])" :key="roleName">
                                <span class="badge badge-info mr-1" x-text="roleName"></span>
                            </template>
                        </td>

                        <td class="text-right wrappable crud-actions-cell">
                            <div class="crud-actions-wrapper">
                                <div class="actions-main-group">
                                    <template x-if="permissions.edit && canItem('update', item.id)">
                                        <button type="button" class="btn btn-sm btn-default btn-action-main" @click="openEdit(item)">
                                            <i class="fas fa-pen-square"></i>
                                        </button>
                                    </template>
                                    <template x-if="permissions.show && canItem('view', item.id)">
                                        <button type="button" class="btn btn-sm btn-default btn-action-main" @click="openShow(item)">
                                            <i class="fas fa-info-circle"></i>
                                        </button>
                                    </template>
                                    <template x-if="permissions.destroy && canItem('delete', item.id)">
                                        <button type="button" class="btn btn-sm btn-danger btn-action-delete" @click="deleteItem(item)">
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

    <div class="card-footer clearfix">
        <div class="row align-items-center">
            <div class="col-md-4 mb-2 mb-md-0">
                <span class="text-muted small" x-text="meta.total > 0 ? ('Affichage ' + meta.from + ' à ' + meta.to + ' sur ' + meta.total) : 'Aucun résultat'"></span>
            </div>
            <div class="col-md-5 d-flex justify-content-center mb-2 mb-md-0">
                <ul class="pagination pagination-sm m-0" x-show="meta.last_page > 1" x-cloak>
                    <li class="page-item" :class="{ 'disabled': meta.current_page <= 1 }">
                        <a class="page-link" href="#" @click.prevent="goToPage(meta.current_page - 1)">&laquo;</a>
                    </li>
                    <template x-for="pageNum in paginationPages" :key="'wp-' + pageNum">
                        <li class="page-item" :class="{ 'active': pageNum === meta.current_page, 'disabled': pageNum === '...' }">
                            <a class="page-link" href="#" @click.prevent="goToPage(pageNum)" x-text="pageNum"></a>
                        </li>
                    </template>
                    <li class="page-item" :class="{ 'disabled': meta.current_page >= meta.last_page }">
                        <a class="page-link" href="#" @click.prevent="goToPage(meta.current_page + 1)">&raquo;</a>
                    </li>
                </ul>
            </div>
            <div class="col-md-3 d-flex justify-content-md-end justify-content-center align-items-center">
                <select class="form-control form-control-sm" style="width: auto;" x-model.number="perPage" @change="setPerPage($event.target.value)">
                    <template x-for="size in perPageOptions" :key="size">
                        <option :value="size" x-text="size + ' / page'"></option>
                    </template>
                </select>
            </div>
        </div>
    </div>
</div>
@show
