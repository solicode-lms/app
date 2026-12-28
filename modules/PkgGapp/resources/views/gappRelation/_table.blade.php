{{-- Gapp v3 --}}

@php
    $isMany = $isMany ?? false;
    $channelSlug = $channelSlug ?? 'gappRelation';
    $lockedFields = $lockedFields ?? [];
    $visibleColCount = 8;
    if (!in_array('gapp_entity_id', $lockedFields, true)) {
        $visibleColCount++;
    }
@endphp

@section('gappRelation-table')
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
                    <th :class="sortClass('key')" @click="toggleSort('key')">
                        <span class="inline-flex items-center gap-1.5">
                            <span>{{ ucfirst(__('PkgGapp::gappRelation.key')) }}</span>
                            <i class="fas text-[10px] opacity-60"
                               :class="sort === 'key' ? (dir === 'asc' ? 'fa-sort-up opacity-100' : 'fa-sort-down opacity-100') : 'fa-sort'"></i>
                        </span>
                    </th>
                    <th :class="sortClass('type')" @click="toggleSort('type')">
                        <span class="inline-flex items-center gap-1.5">
                            <span>{{ ucfirst(__('PkgGapp::gappRelation.type')) }}</span>
                            <i class="fas text-[10px] opacity-60"
                               :class="sort === 'type' ? (dir === 'asc' ? 'fa-sort-up opacity-100' : 'fa-sort-down opacity-100') : 'fa-sort'"></i>
                        </span>
                    </th>
                    <th :class="sortClass('target')" @click="toggleSort('target')">
                        <span class="inline-flex items-center gap-1.5">
                            <span>{{ ucfirst(__('PkgGapp::gappRelation.target')) }}</span>
                            <i class="fas text-[10px] opacity-60"
                               :class="sort === 'target' ? (dir === 'asc' ? 'fa-sort-up opacity-100' : 'fa-sort-down opacity-100') : 'fa-sort'"></i>
                        </span>
                    </th>
                    <th>
                        {{ ucfirst(__('PkgGapp::gappRelation.column_name')) }}
                    </th>
                    <th :class="sortClass('display')" @click="toggleSort('display')">
                        <span class="inline-flex items-center gap-1.5">
                            <span>{{ ucfirst(__('PkgGapp::gappRelation.display')) }}</span>
                            <i class="fas text-[10px] opacity-60"
                               :class="sort === 'display' ? (dir === 'asc' ? 'fa-sort-up opacity-100' : 'fa-sort-down opacity-100') : 'fa-sort'"></i>
                        </span>
                    </th>
                    <th :class="sortClass('directives_count')" @click="toggleSort('directives_count')">
                        <span class="inline-flex items-center gap-1.5">
                            <span>{{ ucfirst(__('PkgGapp::gappRelation.directives_count')) }}</span>
                            <i class="fas text-[10px] opacity-60"
                               :class="sort === 'directives_count' ? (dir === 'asc' ? 'fa-sort-up opacity-100' : 'fa-sort-down opacity-100') : 'fa-sort'"></i>
                        </span>
                    </th>
                    <th class="text-right crud-actions-header">{{ __('Core::msg.action') }}</th>
                </tr>
            </thead>
            <tbody>
                @section('gappRelation-table-tbody')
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
                    <tr :id="'{{ $channelSlug }}-row-' + item.id" :data-id="item.id">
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
                                @if(view()->exists('PkgGapp::gappRelation.custom.columns.gapp_entity_id'))
                                    @include('PkgGapp::gappRelation.custom.columns.gapp_entity_id')
                                @else
                                <span class="aui-badge aui-badge-neutral" x-show="(item.gappEntity_toString || item.gappEntity_name)" x-text="item.gappEntity_toString || item.gappEntity_name"></span>
                                <span x-show="!(item.gappEntity_toString || item.gappEntity_name)" style="color: var(--aui-text-muted);">—</span>
                                @endif
                            </template>
                        </td>
                        @endif

                        <td class="max-w-xs whitespace-normal">
                                @if(view()->exists('PkgGapp::gappRelation.custom.columns.key'))
                                    @include('PkgGapp::gappRelation.custom.columns.key')
                                @else
                                <span class="font-medium" style="color: var(--aui-text);" x-text="item.key || '—'"></span>
                                @endif
                        </td>

                        <td class="max-w-xs whitespace-normal">
                                @if(view()->exists('PkgGapp::gappRelation.custom.columns.type'))
                                    @include('PkgGapp::gappRelation.custom.columns.type')
                                @else
                                <span class="font-medium" style="color: var(--aui-text);" x-text="item.type || '—'"></span>
                                @endif
                        </td>

                        <td class="max-w-xs whitespace-normal">
                                @if(view()->exists('PkgGapp::gappRelation.custom.columns.target'))
                                    @include('PkgGapp::gappRelation.custom.columns.target')
                                @else
                                <span class="font-medium" style="color: var(--aui-text);" x-text="item.target || '—'"></span>
                                @endif
                        </td>

                        <td class="max-w-xs whitespace-normal">
                                @if(view()->exists('PkgGapp::gappRelation.custom.columns.column_name'))
                                    @include('PkgGapp::gappRelation.custom.columns.column_name')
                                @else
                                <span class="font-medium" style="color: var(--aui-text);" x-text="item.column_name || '—'"></span>
                                @endif
                        </td>

                        <td class="max-w-xs whitespace-normal"
                            :class="{ 'aui-editable-cell': canInlineEdit(item, 'display') }"
                            data-gapp-inline-field="display"
                            :data-id="item.id"
                            @dblclick="startInlineEdit(item, 'display')">
                            <template x-if="isInlineEditing(item.id, 'display')">
                                <div class="flex items-center gap-1">
                                    <input type="text"
                                           class="aui-input aui-input-sm flex-1"
                                           :data-gapp-inline-input="item.id + '-display'"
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
                            <template x-if="!isInlineEditing(item.id, 'display')">
                                @if(view()->exists('PkgGapp::gappRelation.custom.columns.display'))
                                    @include('PkgGapp::gappRelation.custom.columns.display')
                                @else
                                <span class="font-medium" style="color: var(--aui-text);" x-text="item.display || '—'"></span>
                                @endif
                            </template>
                        </td>

                        <td>
                                @if(view()->exists('PkgGapp::gappRelation.custom.columns.directives_count'))
                                    @include('PkgGapp::gappRelation.custom.columns.directives_count')
                                @else
                                <span class="font-medium" style="color: var(--aui-text);" x-text="item.directives_count || '—'"></span>
                                @endif
                        </td>

                        <td class="text-right crud-actions-cell">
                            <div class="flex items-center justify-end gap-1.5">
                                <div class="flex items-center gap-1">
                                    @section('gappRelation-actions-secondary')
                                    @show
                                    @includeIf('PkgGapp::gappRelation.custom.slots.row_actions')
                                    @php
                                        if (isset($__env) && $__env instanceof \Illuminate\View\Factory) {
                                            (\Closure::bind(function () {
                                                unset($this->sections['gappRelation-actions-secondary']);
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
                            unset($this->sections['gappRelation-table-tbody']);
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
            unset($this->sections['gappRelation-actions-secondary'], $this->sections['gappRelation-table-tbody'], $this->sections['gappRelation-table']);
        }, $__env, $__env))();
    }
@endphp
