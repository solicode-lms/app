{{-- Gapp v3 --}}

@php
    $isMany = $isMany ?? false;
    $channelSlug = $channelSlug ?? 'gappAttribute';
    $lockedFields = $lockedFields ?? [];
    $visibleColCount = 11;
    if (!in_array('gapp_entity_id', $lockedFields, true)) {
        $visibleColCount++;
    }
@endphp

@section('gappAttribute-table')
<div id="{{ $channelSlug }}-data-container" class="data-container relative">
    <div class="crud-card-body overflow-x-auto" id="{{ $channelSlug }}-crud-card-body">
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
                    @if(!in_array('gapp_entity_id', $lockedFields ?? [], true))
                    <th :class="sortClass('gapp_entity_id')" @click="toggleSort('gapp_entity_id')">
                        <span class="inline-flex items-center gap-1.5">
                            <span>{{ ucfirst(__('PkgGapp::gappEntity.singular')) }}</span>
                            <i class="fas text-[10px] opacity-60"
                               :class="sort === 'gapp_entity_id' ? (dir === 'asc' ? 'fa-sort-up opacity-100' : 'fa-sort-down opacity-100') : 'fa-sort'"></i>
                        </span>
                    </th>
                    @endif
                    <th style="width: 70px;" :class="sortClass('ordre')" @click="toggleSort('ordre')">
                        <span class="inline-flex items-center gap-1.5">
                            <span>{{ ucfirst(__('PkgGapp::gappAttribute.ordre')) }}</span>
                            <i class="fas text-[10px] opacity-60"
                               :class="sort === 'ordre' ? (dir === 'asc' ? 'fa-sort-up opacity-100' : 'fa-sort-down opacity-100') : 'fa-sort'"></i>
                        </span>
                    </th>
                    <th :class="sortClass('name')" @click="toggleSort('name')">
                        <span class="inline-flex items-center gap-1.5">
                            <span>{{ ucfirst(__('PkgGapp::gappAttribute.name')) }}</span>
                            <i class="fas text-[10px] opacity-60"
                               :class="sort === 'name' ? (dir === 'asc' ? 'fa-sort-up opacity-100' : 'fa-sort-down opacity-100') : 'fa-sort'"></i>
                        </span>
                    </th>
                    <th :class="sortClass('data_type')" @click="toggleSort('data_type')">
                        <span class="inline-flex items-center gap-1.5">
                            <span>{{ ucfirst(__('PkgGapp::gappAttribute.data_type')) }}</span>
                            <i class="fas text-[10px] opacity-60"
                               :class="sort === 'data_type' ? (dir === 'asc' ? 'fa-sort-up opacity-100' : 'fa-sort-down opacity-100') : 'fa-sort'"></i>
                        </span>
                    </th>
                    <th class="text-center" :class="sortClass('table_visible')" @click="toggleSort('table_visible')">
                        <span class="inline-flex items-center justify-center gap-1.5">
                            <span>{{ ucfirst(__('PkgGapp::gappAttribute.table_visible')) }}</span>
                            <i class="fas text-[10px] opacity-60"
                               :class="sort === 'table_visible' ? (dir === 'asc' ? 'fa-sort-up opacity-100' : 'fa-sort-down opacity-100') : 'fa-sort'"></i>
                        </span>
                    </th>
                    <th class="text-center" :class="sortClass('in_form')" @click="toggleSort('in_form')">
                        <span class="inline-flex items-center justify-center gap-1.5">
                            <span>{{ ucfirst(__('PkgGapp::gappAttribute.in_form')) }}</span>
                            <i class="fas text-[10px] opacity-60"
                               :class="sort === 'in_form' ? (dir === 'asc' ? 'fa-sort-up opacity-100' : 'fa-sort-down opacity-100') : 'fa-sort'"></i>
                        </span>
                    </th>
                    <th class="text-center" :class="sortClass('sortable')" @click="toggleSort('sortable')">
                        <span class="inline-flex items-center justify-center gap-1.5">
                            <span>{{ ucfirst(__('PkgGapp::gappAttribute.sortable')) }}</span>
                            <i class="fas text-[10px] opacity-60"
                               :class="sort === 'sortable' ? (dir === 'asc' ? 'fa-sort-up opacity-100' : 'fa-sort-down opacity-100') : 'fa-sort'"></i>
                        </span>
                    </th>
                    <th class="text-center" :class="sortClass('filterable')" @click="toggleSort('filterable')">
                        <span class="inline-flex items-center justify-center gap-1.5">
                            <span>{{ ucfirst(__('PkgGapp::gappAttribute.filterable')) }}</span>
                            <i class="fas text-[10px] opacity-60"
                               :class="sort === 'filterable' ? (dir === 'asc' ? 'fa-sort-up opacity-100' : 'fa-sort-down opacity-100') : 'fa-sort'"></i>
                        </span>
                    </th>
                    <th class="text-center" :class="sortClass('required')" @click="toggleSort('required')">
                        <span class="inline-flex items-center justify-center gap-1.5">
                            <span>{{ ucfirst(__('PkgGapp::gappAttribute.required')) }}</span>
                            <i class="fas text-[10px] opacity-60"
                               :class="sort === 'required' ? (dir === 'asc' ? 'fa-sort-up opacity-100' : 'fa-sort-down opacity-100') : 'fa-sort'"></i>
                        </span>
                    </th>
                    <th :class="sortClass('directives_count')" @click="toggleSort('directives_count')">
                        <span class="inline-flex items-center gap-1.5">
                            <span>{{ ucfirst(__('PkgGapp::gappAttribute.directives_count')) }}</span>
                            <i class="fas text-[10px] opacity-60"
                               :class="sort === 'directives_count' ? (dir === 'asc' ? 'fa-sort-up opacity-100' : 'fa-sort-down opacity-100') : 'fa-sort'"></i>
                        </span>
                    </th>
                    <th class="text-right crud-actions-header">{{ __('Core::msg.action') }}</th>
                </tr>
            </thead>
            <tbody>
                @section('gappAttribute-table-tbody')
                <template x-if="!loading && items.length === 0">
                    <tr>
                        <td colspan="{{ $visibleColCount }}" class="py-10 text-center" style="color: var(--aui-text-muted);">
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
                    <tr :id="'{{ $channelSlug }}-row-' + item.id" data-gapp-drag-item :data-id="item.id" :class="dragRowClass(item)" @dragover="dragOverOrdre($event, item)" @drop="dropOrdre($event, item)">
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

                        @if(!in_array('gapp_entity_id', $lockedFields ?? [], true))
                        <td
                            :class="{ 'aui-editable-cell': canInlineEdit(item, 'gapp_entity_id') }"
                            data-gapp-inline-field="gapp_entity_id"
                            :data-id="item.id"
                            @dblclick="startInlineEdit(item, 'gapp_entity_id')">
                            <template x-if="isInlineEditing(item.id, 'gapp_entity_id')">
                                <div class="flex items-center gap-1">
                                    <select class="aui-select aui-select-sm flex-1"
                                            :data-gapp-inline-input="item.id + '-gapp_entity_id'"
                                            x-model="inlineEdit.value"
                                            :disabled="inlineEdit.saving"
                                            @change="commitInlineEdit()"
                                            @keydown.escape.prevent="cancelInlineEdit()">
                                        <template x-for="opt in inlineEdit.options" :key="opt.value">
                                            <option :value="opt.value" x-text="opt.label" :selected="String(opt.value) === String(inlineEdit.value)"></option>
                                        </template>
                                    </select>
                                    <button type="button"
                                            class="aui-btn aui-btn-secondary aui-btn-icon-sm"
                                            @click="cancelInlineEdit()"
                                            :disabled="inlineEdit.saving">
                                        <i class="fas fa-times"></i>
                                    </button>
                                </div>
                            </template>
                            <template x-if="!isInlineEditing(item.id, 'gapp_entity_id')">
                                @if(view()->exists('PkgGapp::gappAttribute.custom.columns.gapp_entity_id'))
                                    @include('PkgGapp::gappAttribute.custom.columns.gapp_entity_id')
                                @else
                                <span class="aui-badge aui-badge-neutral" x-show="(item.gappEntity_toString || item.gappEntity_name)" x-text="item.gappEntity_toString || item.gappEntity_name"></span>
                                <span x-show="!(item.gappEntity_toString || item.gappEntity_name)" style="color: var(--aui-text-muted);">—</span>
                                @endif
                            </template>
                        </td>
                        @endif

                        <td
                            :class="{ 'aui-editable-cell': canInlineEdit(item, 'ordre') }"
                            data-gapp-inline-field="ordre"
                            :data-id="item.id"
                            @dblclick="startInlineEdit(item, 'ordre')">
                            <template x-if="isInlineEditing(item.id, 'ordre')">
                                <div class="flex items-center gap-1">
                                    <input type="number"
                                           class="aui-input aui-input-sm flex-1"
                                           :data-gapp-inline-input="item.id + '-ordre'"
                                           x-model="inlineEdit.value"
                                           :disabled="inlineEdit.saving"
                                           @keydown.enter.prevent="commitInlineEdit()"
                                           @keydown.escape.prevent="cancelInlineEdit()">
                                    <button type="button"
                                            class="aui-btn aui-btn-primary aui-btn-icon-sm"
                                            @click="commitInlineEdit()"
                                            :disabled="inlineEdit.saving"
                                            title="{{ __('Core::msg.save') }}">
                                        <i class="fas fa-check"></i>
                                    </button>
                                    <button type="button"
                                            class="aui-btn aui-btn-secondary aui-btn-icon-sm"
                                            @click="cancelInlineEdit()"
                                            :disabled="inlineEdit.saving"
                                            title="{{ __('Core::msg.cancel') }}">
                                        <i class="fas fa-times"></i>
                                    </button>
                                </div>
                            </template>
                            <template x-if="!isInlineEditing(item.id, 'ordre')">
                                @if(view()->exists('PkgGapp::gappAttribute.custom.columns.ordre'))
                                    @include('PkgGapp::gappAttribute.custom.columns.ordre')
                                @else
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
                                @endif
                            </template>
                        </td>

                        <td class="max-w-xs whitespace-normal"
                            :class="{ 'aui-editable-cell': canInlineEdit(item, 'name') }"
                            data-gapp-inline-field="name"
                            :data-id="item.id"
                            @dblclick="startInlineEdit(item, 'name')">
                            <template x-if="isInlineEditing(item.id, 'name')">
                                <div class="flex items-center gap-1">
                                    <input type="text"
                                           class="aui-input aui-input-sm flex-1"
                                           :data-gapp-inline-input="item.id + '-name'"
                                           x-model="inlineEdit.value"
                                           :disabled="inlineEdit.saving"
                                           @keydown.enter.prevent="commitInlineEdit()"
                                           @keydown.escape.prevent="cancelInlineEdit()">
                                    <button type="button"
                                            class="aui-btn aui-btn-primary aui-btn-icon-sm"
                                            @click="commitInlineEdit()"
                                            :disabled="inlineEdit.saving"
                                            title="{{ __('Core::msg.save') }}">
                                        <i class="fas fa-check"></i>
                                    </button>
                                    <button type="button"
                                            class="aui-btn aui-btn-secondary aui-btn-icon-sm"
                                            @click="cancelInlineEdit()"
                                            :disabled="inlineEdit.saving"
                                            title="{{ __('Core::msg.cancel') }}">
                                        <i class="fas fa-times"></i>
                                    </button>
                                </div>
                            </template>
                            <template x-if="!isInlineEditing(item.id, 'name')">
                                @if(view()->exists('PkgGapp::gappAttribute.custom.columns.name'))
                                    @include('PkgGapp::gappAttribute.custom.columns.name')
                                @else
                                <span class="font-medium" style="color: var(--aui-text);" x-text="item.name || '—'"></span>
                                @endif
                            </template>
                        </td>

                        <td class="max-w-xs whitespace-normal"
                            :class="{ 'aui-editable-cell': canInlineEdit(item, 'data_type') }"
                            data-gapp-inline-field="data_type"
                            :data-id="item.id"
                            @dblclick="startInlineEdit(item, 'data_type')">
                            <template x-if="isInlineEditing(item.id, 'data_type')">
                                <div class="flex items-center gap-1">
                                    <input type="text"
                                           class="aui-input aui-input-sm flex-1"
                                           :data-gapp-inline-input="item.id + '-data_type'"
                                           x-model="inlineEdit.value"
                                           :disabled="inlineEdit.saving"
                                           @keydown.enter.prevent="commitInlineEdit()"
                                           @keydown.escape.prevent="cancelInlineEdit()">
                                    <button type="button"
                                            class="aui-btn aui-btn-primary aui-btn-icon-sm"
                                            @click="commitInlineEdit()"
                                            :disabled="inlineEdit.saving"
                                            title="{{ __('Core::msg.save') }}">
                                        <i class="fas fa-check"></i>
                                    </button>
                                    <button type="button"
                                            class="aui-btn aui-btn-secondary aui-btn-icon-sm"
                                            @click="cancelInlineEdit()"
                                            :disabled="inlineEdit.saving"
                                            title="{{ __('Core::msg.cancel') }}">
                                        <i class="fas fa-times"></i>
                                    </button>
                                </div>
                            </template>
                            <template x-if="!isInlineEditing(item.id, 'data_type')">
                                @if(view()->exists('PkgGapp::gappAttribute.custom.columns.data_type'))
                                    @include('PkgGapp::gappAttribute.custom.columns.data_type')
                                @else
                                <span class="font-medium" style="color: var(--aui-text);" x-text="item.data_type || '—'"></span>
                                @endif
                            </template>
                        </td>

                        <td class="text-center"
                            :class="{ 'aui-editable-cell': canInlineEdit(item, 'table_visible') }"
                            data-gapp-inline-field="table_visible"
                            :data-id="item.id"
                            @dblclick="startInlineEdit(item, 'table_visible')">
                            <template x-if="isInlineEditing(item.id, 'table_visible')">
                                <div class="inline-flex items-center gap-1"
                                     tabindex="-1"
                                     :data-gapp-inline-input="item.id + '-table_visible'"
                                     @keydown.escape.prevent="cancelInlineEdit()">
                                    <button type="button"
                                            class="aui-btn aui-btn-xs"
                                            :class="inlineEdit.value ? 'aui-btn-success-soft font-semibold' : 'aui-btn-secondary'"
                                            @click="inlineEdit.value = true; commitInlineEdit()"
                                            :disabled="inlineEdit.saving">
                                        {{ __('Oui') }}
                                    </button>
                                    <button type="button"
                                            class="aui-btn aui-btn-xs"
                                            :class="!inlineEdit.value ? 'aui-btn-soft font-semibold' : 'aui-btn-secondary'"
                                            @click="inlineEdit.value = false; commitInlineEdit()"
                                            :disabled="inlineEdit.saving">
                                        {{ __('Non') }}
                                    </button>
                                    <button type="button"
                                            class="aui-btn aui-btn-ghost aui-btn-icon-sm"
                                            @click="cancelInlineEdit()"
                                            :disabled="inlineEdit.saving"
                                            title="{{ __('Core::msg.cancel') }}">
                                        <i class="fas fa-times"></i>
                                    </button>
                                </div>
                            </template>
                            <template x-if="!isInlineEditing(item.id, 'table_visible')">
                                @if(view()->exists('PkgGapp::gappAttribute.custom.columns.table_visible'))
                                    @include('PkgGapp::gappAttribute.custom.columns.table_visible')
                                @else
                                <span class="aui-badge aui-badge-dot"
                                      :class="item.table_visible ? 'aui-badge-success' : 'aui-badge-neutral'"
                                      x-text="item.table_visible ? '{{ __('Oui') }}' : '{{ __('Non') }}'"></span>
                                @endif
                            </template>
                        </td>

                        <td class="text-center"
                            :class="{ 'aui-editable-cell': canInlineEdit(item, 'in_form') }"
                            data-gapp-inline-field="in_form"
                            :data-id="item.id"
                            @dblclick="startInlineEdit(item, 'in_form')">
                            <template x-if="isInlineEditing(item.id, 'in_form')">
                                <div class="inline-flex items-center gap-1"
                                     tabindex="-1"
                                     :data-gapp-inline-input="item.id + '-in_form'"
                                     @keydown.escape.prevent="cancelInlineEdit()">
                                    <button type="button"
                                            class="aui-btn aui-btn-xs"
                                            :class="inlineEdit.value ? 'aui-btn-success-soft font-semibold' : 'aui-btn-secondary'"
                                            @click="inlineEdit.value = true; commitInlineEdit()"
                                            :disabled="inlineEdit.saving">
                                        {{ __('Oui') }}
                                    </button>
                                    <button type="button"
                                            class="aui-btn aui-btn-xs"
                                            :class="!inlineEdit.value ? 'aui-btn-soft font-semibold' : 'aui-btn-secondary'"
                                            @click="inlineEdit.value = false; commitInlineEdit()"
                                            :disabled="inlineEdit.saving">
                                        {{ __('Non') }}
                                    </button>
                                    <button type="button"
                                            class="aui-btn aui-btn-ghost aui-btn-icon-sm"
                                            @click="cancelInlineEdit()"
                                            :disabled="inlineEdit.saving"
                                            title="{{ __('Core::msg.cancel') }}">
                                        <i class="fas fa-times"></i>
                                    </button>
                                </div>
                            </template>
                            <template x-if="!isInlineEditing(item.id, 'in_form')">
                                @if(view()->exists('PkgGapp::gappAttribute.custom.columns.in_form'))
                                    @include('PkgGapp::gappAttribute.custom.columns.in_form')
                                @else
                                <span class="aui-badge aui-badge-dot"
                                      :class="item.in_form ? 'aui-badge-success' : 'aui-badge-neutral'"
                                      x-text="item.in_form ? '{{ __('Oui') }}' : '{{ __('Non') }}'"></span>
                                @endif
                            </template>
                        </td>

                        <td class="text-center"
                            :class="{ 'aui-editable-cell': canInlineEdit(item, 'sortable') }"
                            data-gapp-inline-field="sortable"
                            :data-id="item.id"
                            @dblclick="startInlineEdit(item, 'sortable')">
                            <template x-if="isInlineEditing(item.id, 'sortable')">
                                <div class="inline-flex items-center gap-1"
                                     tabindex="-1"
                                     :data-gapp-inline-input="item.id + '-sortable'"
                                     @keydown.escape.prevent="cancelInlineEdit()">
                                    <button type="button"
                                            class="aui-btn aui-btn-xs"
                                            :class="inlineEdit.value ? 'aui-btn-success-soft font-semibold' : 'aui-btn-secondary'"
                                            @click="inlineEdit.value = true; commitInlineEdit()"
                                            :disabled="inlineEdit.saving">
                                        {{ __('Oui') }}
                                    </button>
                                    <button type="button"
                                            class="aui-btn aui-btn-xs"
                                            :class="!inlineEdit.value ? 'aui-btn-soft font-semibold' : 'aui-btn-secondary'"
                                            @click="inlineEdit.value = false; commitInlineEdit()"
                                            :disabled="inlineEdit.saving">
                                        {{ __('Non') }}
                                    </button>
                                    <button type="button"
                                            class="aui-btn aui-btn-ghost aui-btn-icon-sm"
                                            @click="cancelInlineEdit()"
                                            :disabled="inlineEdit.saving"
                                            title="{{ __('Core::msg.cancel') }}">
                                        <i class="fas fa-times"></i>
                                    </button>
                                </div>
                            </template>
                            <template x-if="!isInlineEditing(item.id, 'sortable')">
                                @if(view()->exists('PkgGapp::gappAttribute.custom.columns.sortable'))
                                    @include('PkgGapp::gappAttribute.custom.columns.sortable')
                                @else
                                <span class="aui-badge aui-badge-dot"
                                      :class="item.sortable ? 'aui-badge-success' : 'aui-badge-neutral'"
                                      x-text="item.sortable ? '{{ __('Oui') }}' : '{{ __('Non') }}'"></span>
                                @endif
                            </template>
                        </td>

                        <td class="text-center"
                            :class="{ 'aui-editable-cell': canInlineEdit(item, 'filterable') }"
                            data-gapp-inline-field="filterable"
                            :data-id="item.id"
                            @dblclick="startInlineEdit(item, 'filterable')">
                            <template x-if="isInlineEditing(item.id, 'filterable')">
                                <div class="inline-flex items-center gap-1"
                                     tabindex="-1"
                                     :data-gapp-inline-input="item.id + '-filterable'"
                                     @keydown.escape.prevent="cancelInlineEdit()">
                                    <button type="button"
                                            class="aui-btn aui-btn-xs"
                                            :class="inlineEdit.value ? 'aui-btn-success-soft font-semibold' : 'aui-btn-secondary'"
                                            @click="inlineEdit.value = true; commitInlineEdit()"
                                            :disabled="inlineEdit.saving">
                                        {{ __('Oui') }}
                                    </button>
                                    <button type="button"
                                            class="aui-btn aui-btn-xs"
                                            :class="!inlineEdit.value ? 'aui-btn-soft font-semibold' : 'aui-btn-secondary'"
                                            @click="inlineEdit.value = false; commitInlineEdit()"
                                            :disabled="inlineEdit.saving">
                                        {{ __('Non') }}
                                    </button>
                                    <button type="button"
                                            class="aui-btn aui-btn-ghost aui-btn-icon-sm"
                                            @click="cancelInlineEdit()"
                                            :disabled="inlineEdit.saving"
                                            title="{{ __('Core::msg.cancel') }}">
                                        <i class="fas fa-times"></i>
                                    </button>
                                </div>
                            </template>
                            <template x-if="!isInlineEditing(item.id, 'filterable')">
                                @if(view()->exists('PkgGapp::gappAttribute.custom.columns.filterable'))
                                    @include('PkgGapp::gappAttribute.custom.columns.filterable')
                                @else
                                <span class="aui-badge aui-badge-dot"
                                      :class="item.filterable ? 'aui-badge-success' : 'aui-badge-neutral'"
                                      x-text="item.filterable ? '{{ __('Oui') }}' : '{{ __('Non') }}'"></span>
                                @endif
                            </template>
                        </td>

                        <td class="text-center"
                            :class="{ 'aui-editable-cell': canInlineEdit(item, 'required') }"
                            data-gapp-inline-field="required"
                            :data-id="item.id"
                            @dblclick="startInlineEdit(item, 'required')">
                            <template x-if="isInlineEditing(item.id, 'required')">
                                <div class="inline-flex items-center gap-1"
                                     tabindex="-1"
                                     :data-gapp-inline-input="item.id + '-required'"
                                     @keydown.escape.prevent="cancelInlineEdit()">
                                    <button type="button"
                                            class="aui-btn aui-btn-xs"
                                            :class="inlineEdit.value ? 'aui-btn-success-soft font-semibold' : 'aui-btn-secondary'"
                                            @click="inlineEdit.value = true; commitInlineEdit()"
                                            :disabled="inlineEdit.saving">
                                        {{ __('Oui') }}
                                    </button>
                                    <button type="button"
                                            class="aui-btn aui-btn-xs"
                                            :class="!inlineEdit.value ? 'aui-btn-soft font-semibold' : 'aui-btn-secondary'"
                                            @click="inlineEdit.value = false; commitInlineEdit()"
                                            :disabled="inlineEdit.saving">
                                        {{ __('Non') }}
                                    </button>
                                    <button type="button"
                                            class="aui-btn aui-btn-ghost aui-btn-icon-sm"
                                            @click="cancelInlineEdit()"
                                            :disabled="inlineEdit.saving"
                                            title="{{ __('Core::msg.cancel') }}">
                                        <i class="fas fa-times"></i>
                                    </button>
                                </div>
                            </template>
                            <template x-if="!isInlineEditing(item.id, 'required')">
                                @if(view()->exists('PkgGapp::gappAttribute.custom.columns.required'))
                                    @include('PkgGapp::gappAttribute.custom.columns.required')
                                @else
                                <span class="aui-badge aui-badge-dot"
                                      :class="item.required ? 'aui-badge-success' : 'aui-badge-neutral'"
                                      x-text="item.required ? '{{ __('Oui') }}' : '{{ __('Non') }}'"></span>
                                @endif
                            </template>
                        </td>

                        <td>
                                @if(view()->exists('PkgGapp::gappAttribute.custom.columns.directives_count'))
                                    @include('PkgGapp::gappAttribute.custom.columns.directives_count')
                                @else
                                <span class="font-medium" style="color: var(--aui-text);" x-text="item.directives_count || '—'"></span>
                                @endif
                        </td>

                        <td class="text-right crud-actions-cell">
                            <div class="flex items-center justify-end gap-1.5">
                                <div class="flex items-center gap-1">
                                    @section('gappAttribute-actions-secondary')
                                    @show
                                    @includeIf('PkgGapp::gappAttribute.custom.slots.row_actions')
                                    @php
                                        if (isset($__env) && $__env instanceof \Illuminate\View\Factory) {
                                            (\Closure::bind(function () {
                                                unset($this->sections['gappAttribute-actions-secondary']);
                                            }, $__env, $__env))();
                                        }
                                    @endphp
                                </div>
                                <div class="flex items-center gap-1">
                                    <template x-if="permissions.edit && canItem('update', item.id)">
                                        <a :href="urls.index + '?modal=edit&id=' + item.id"
                                           @click.prevent="openEdit(item)"
                                           class="aui-btn aui-btn-soft aui-btn-icon-sm"
                                           title="{{ __('Core::msg.edit') }}">
                                            <i class="fas fa-pen"></i>
                                        </a>
                                    </template>

                                    <template x-if="permissions.show && canItem('view', item.id)">
                                        <a :href="urls.show.replace(':id', item.id)"
                                           @click.prevent="openShow(item)"
                                           class="aui-btn aui-btn-ghost aui-btn-icon-sm"
                                           title="{{ __('Core::msg.show') }}">
                                            <i class="fas fa-eye"></i>
                                        </a>
                                    </template>

                                    <template x-if="permissions.destroy && canItem('delete', item.id)">
                                        <button type="button"
                                                @click="deleteItem(item)"
                                                class="aui-btn aui-btn-danger-soft aui-btn-icon-sm"
                                                title="{{ __('Core::msg.delete') }}">
                                            <i class="fas fa-trash-alt"></i>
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
                            unset($this->sections['gappAttribute-table-tbody']);
                        }, $__env, $__env))();
                    }
                @endphp
            </tbody>
        </table>
    </div>

    <div class="aui-card-footer flex-col sm:flex-row">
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
            <ul class="flex items-center gap-1">
                <li>
                    <button type="button"
                            class="aui-btn aui-btn-secondary aui-btn-xs"
                            :disabled="(meta.current_page || 1) <= 1"
                            @click="goToPage((meta.current_page || 1) - 1)">
                        &laquo;
                    </button>
                </li>

                <template x-for="(p, idx) in paginationPages" :key="idx">
                    <li>
                        <button type="button"
                                class="aui-btn aui-btn-xs aui-tabular"
                                :class="p === meta.current_page ? 'aui-btn-primary' : 'aui-btn-secondary'"
                                :disabled="p === '...'"
                                @click="goToPage(p)"
                                x-text="p"></button>
                    </li>
                </template>

                <li>
                    <button type="button"
                            class="aui-btn aui-btn-secondary aui-btn-xs"
                            :disabled="(meta.current_page || 1) >= (meta.last_page || 1)"
                            @click="goToPage((meta.current_page || 1) + 1)">
                        &raquo;
                    </button>
                </li>
            </ul>
        </nav>
    </div>
</div>
@show
@php
    if (isset($__env) && $__env instanceof \Illuminate\View\Factory) {
        (\Closure::bind(function () {
            unset($this->sections['gappAttribute-actions-secondary'], $this->sections['gappAttribute-table-tbody'], $this->sections['gappAttribute-table']);
        }, $__env, $__env))();
    }
@endphp
