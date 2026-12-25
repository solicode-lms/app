{{-- Gapp v3 --}}

@php
    $isMany = $isMany ?? false;
    $channelSlug = $channelSlug ?? 'workflowTache';
@endphp

@section('workflowTache-table')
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
                        {{ ucfirst(__('PkgRealisationTache::workflowTache.ordre')) }}
                    </th>
                    <th :class="sortClass('code')" @click="toggleSort('code')">
                        {{ ucfirst(__('PkgRealisationTache::workflowTache.code')) }}
                    </th>
                    <th :class="sortClass('titre')" @click="toggleSort('titre')">
                        {{ ucfirst(__('PkgRealisationTache::workflowTache.titre')) }}
                    </th>
                    @if(!$isMany)
                    <th :class="sortClass('sys_color_id')" @click="toggleSort('sys_color_id')">
                        {{ ucfirst(__('Core::sysColor.singular')) }}
                    </th>
                    @endif
                    <th class="text-center crud-actions-header">{{ __('Core::msg.action') }}</th>
                </tr>
            </thead>
            <tbody>
                @section('workflowTache-table-tbody')
                <template x-if="!loading && items.length === 0">
                    <tr>
                        <td colspan="{{ $isMany ? 5 : 6 }}" class="text-center py-4 text-muted">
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
                    <tr :id="'{{ $channelSlug }}-row-' + item.id" data-gapp-drag-item :data-id="item.id" :class="dragRowClass(item)" @dragover="dragOverOrdre($event, item)" @drop="dropOrdre($event, item)">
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

                        <td style="white-space: normal; max-width: 240px;"
                            :class="{ 'editable-cell': canInlineEdit(item, 'code') }"
                            data-gapp-inline-field="code"
                            :data-id="item.id"
                            @dblclick="startInlineEdit(item, 'code')">
                            <template x-if="isInlineEditing(item.id, 'code')">
                                <div class="input-group input-group-sm">
                                    <input type="text"
                                           class="form-control form-control-sm"
                                           :data-gapp-inline-input="item.id + '-code'"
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
                            <template x-if="!isInlineEditing(item.id, 'code')">
                                <span x-text="item.code || '—'"></span>
                            </template>
                        </td>

                        <td style="white-space: normal; max-width: 240px;"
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
                                <span x-text="item.titre || '—'"></span>
                            </template>
                        </td>

                        @if(!$isMany)
                        <td
                            :class="{ 'editable-cell': canInlineEdit(item, 'sys_color_id') }"
                            data-gapp-inline-field="sys_color_id"
                            :data-id="item.id"
                            @dblclick="startInlineEdit(item, 'sys_color_id')">
                            <template x-if="isInlineEditing(item.id, 'sys_color_id')">
                                <div class="input-group input-group-sm">
                                    <select class="form-control form-control-sm"
                                            :data-gapp-inline-input="item.id + '-sys_color_id'"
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
                            <template x-if="!isInlineEditing(item.id, 'sys_color_id')">
                                <div>
                                    <template x-if="item.sysColor_name">
                                        <span class="badge"
                                              :style="'background-color: ' + (item.sysColor_hex || '#6c757d') + '; color: #fff;'"
                                              x-text="item.sysColor_name"></span>
                                    </template>
                                    <template x-if="!item.sysColor_name">
                                        <span class="text-muted">—</span>
                                    </template>
                                </div>
                            </template>
                        </td>
                        @endif

                        <td class="text-right wrappable crud-actions-cell">
                            <div class="crud-actions-wrapper">
                                <div class="actions-secondary-group">
                                    @section('workflowTache-actions-secondary')
                                    @show
                                    @php
                                        if (isset($__env) && $__env instanceof \Illuminate\View\Factory) {
                                            (\Closure::bind(function () {
                                                unset($this->sections['workflowTache-actions-secondary']);
                                            }, $__env, $__env))();
                                        }
                                    @endphp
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
                @show
                @php
                    if (isset($__env) && $__env instanceof \Illuminate\View\Factory) {
                        (\Closure::bind(function () {
                            unset($this->sections['workflowTache-table-tbody']);
                        }, $__env, $__env))();
                    }
                @endphp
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
@show
@php
    if (isset($__env) && $__env instanceof \Illuminate\View\Factory) {
        (\Closure::bind(function () {
            unset($this->sections['workflowTache-actions-secondary'], $this->sections['workflowTache-table-tbody'], $this->sections['workflowTache-table']);
        }, $__env, $__env))();
    }
@endphp
