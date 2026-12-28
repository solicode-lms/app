{{-- Gapp v3 --}}

@php
    $isMany = $isMany ?? false;
    $channelSlug = $channelSlug ?? 'gappEntity';
    $lockedFields = $lockedFields ?? [];
    $visibleColCount = 9;
@endphp

@section('gappEntity-table')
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
                    <th :class="sortClass('name')" @click="toggleSort('name')">
                        <span class="inline-flex items-center gap-1.5">
                            <span>{{ __('Entité') }}</span>
                            <i class="fas text-[10px] opacity-60"
                               :class="sort === 'name' ? (dir === 'asc' ? 'fa-sort-up opacity-100' : 'fa-sort-down opacity-100') : 'fa-sort'"></i>
                        </span>
                    </th>
                    <th :class="sortClass('package_name')" @click="toggleSort('package_name')">
                        <span class="inline-flex items-center gap-1.5">
                            <span>{{ ucfirst(__('PkgGapp::gappEntity.package_name')) }}</span>
                            <i class="fas text-[10px] opacity-60"
                               :class="sort === 'package_name' ? (dir === 'asc' ? 'fa-sort-up opacity-100' : 'fa-sort-down opacity-100') : 'fa-sort'"></i>
                        </span>
                    </th>
                    <th :class="sortClass('generation')" @click="toggleSort('generation')">
                        <span class="inline-flex items-center gap-1.5">
                            <span>{{ ucfirst(__('PkgGapp::gappEntity.generation')) }}</span>
                            <i class="fas text-[10px] opacity-60"
                               :class="sort === 'generation' ? (dir === 'asc' ? 'fa-sort-up opacity-100' : 'fa-sort-down opacity-100') : 'fa-sort'"></i>
                        </span>
                    </th>
                    <th :class="sortClass('storage_driver')" @click="toggleSort('storage_driver')">
                        <span class="inline-flex items-center gap-1.5">
                            <span>{{ ucfirst(__('PkgGapp::gappEntity.storage_driver')) }}</span>
                            <i class="fas text-[10px] opacity-60"
                               :class="sort === 'storage_driver' ? (dir === 'asc' ? 'fa-sort-up opacity-100' : 'fa-sort-down opacity-100') : 'fa-sort'"></i>
                        </span>
                    </th>
                    <th :class="sortClass('gapp_version')" @click="toggleSort('gapp_version')">
                        <span class="inline-flex items-center gap-1.5">
                            <span>{{ ucfirst(__('PkgGapp::gappEntity.gapp_version')) }}</span>
                            <i class="fas text-[10px] opacity-60"
                               :class="sort === 'gapp_version' ? (dir === 'asc' ? 'fa-sort-up opacity-100' : 'fa-sort-down opacity-100') : 'fa-sort'"></i>
                        </span>
                    </th>
                    <th :class="sortClass('custom_status')" @click="toggleSort('custom_status')">
                        <span class="inline-flex items-center gap-1.5">
                            <span>{{ ucfirst(__('PkgGapp::gappEntity.custom_status')) }}</span>
                            <i class="fas text-[10px] opacity-60"
                               :class="sort === 'custom_status' ? (dir === 'asc' ? 'fa-sort-up opacity-100' : 'fa-sort-down opacity-100') : 'fa-sort'"></i>
                        </span>
                    </th>
                    <th :class="sortClass('directives_count')" @click="toggleSort('directives_count')">
                        <span class="inline-flex items-center gap-1.5">
                            <span>{{ ucfirst(__('PkgGapp::gappEntity.directives_count')) }}</span>
                            <i class="fas text-[10px] opacity-60"
                               :class="sort === 'directives_count' ? (dir === 'asc' ? 'fa-sort-up opacity-100' : 'fa-sort-down opacity-100') : 'fa-sort'"></i>
                        </span>
                    </th>
                    <th class="text-right crud-actions-header">{{ __('Core::msg.action') }}</th>
                </tr>
            </thead>
            <tbody>
                @section('gappEntity-table-tbody')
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
                                @if(view()->exists('PkgGapp::gappEntity.custom.columns.entite'))
                                    @include('PkgGapp::gappEntity.custom.columns.entite')
                                @else
                                    <div class="flex flex-col gap-0.5">
                                        <span class="text-xs" style="color: var(--aui-text-muted);" x-show="item.icon">
                                            <i :class="item.icon"></i>
                                        </span>
                                        <span class="text-xs" style="color: var(--aui-text-muted);" x-show="item.name" x-text="item.name || '—'"></span>
                                        <span class="text-xs" style="color: var(--aui-text-muted);" x-show="item.table_name" x-text="item.table_name || '—'"></span>
                                    </div>
                                @endif
                            </template>
                        </td>

                        <td class="max-w-xs whitespace-normal"
                            :class="{ 'aui-editable-cell': canInlineEdit(item, 'package_name') }"
                            data-gapp-inline-field="package_name"
                            :data-id="item.id"
                            @dblclick="startInlineEdit(item, 'package_name')">
                            <template x-if="isInlineEditing(item.id, 'package_name')">
                                <div class="flex items-center gap-1">
                                    <input type="text"
                                           class="aui-input aui-input-sm flex-1"
                                           :data-gapp-inline-input="item.id + '-package_name'"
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
                            <template x-if="!isInlineEditing(item.id, 'package_name')">
                                @if(view()->exists('PkgGapp::gappEntity.custom.columns.package_name'))
                                    @include('PkgGapp::gappEntity.custom.columns.package_name')
                                @else
                                <span class="font-medium" style="color: var(--aui-text);" x-text="item.package_name || '—'"></span>
                                @endif
                            </template>
                        </td>

                        <td class="max-w-xs whitespace-normal"
                            :class="{ 'aui-editable-cell': canInlineEdit(item, 'generation') }"
                            data-gapp-inline-field="generation"
                            :data-id="item.id"
                            @dblclick="startInlineEdit(item, 'generation')">
                            <template x-if="isInlineEditing(item.id, 'generation')">
                                <div class="flex items-center gap-1">
                                    <input type="text"
                                           class="aui-input aui-input-sm flex-1"
                                           :data-gapp-inline-input="item.id + '-generation'"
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
                            <template x-if="!isInlineEditing(item.id, 'generation')">
                                @if(view()->exists('PkgGapp::gappEntity.custom.columns.generation'))
                                    @include('PkgGapp::gappEntity.custom.columns.generation')
                                @else
                                <span class="font-medium" style="color: var(--aui-text);" x-text="item.generation || '—'"></span>
                                @endif
                            </template>
                        </td>

                        <td class="max-w-xs whitespace-normal"
                            :class="{ 'aui-editable-cell': canInlineEdit(item, 'storage_driver') }"
                            data-gapp-inline-field="storage_driver"
                            :data-id="item.id"
                            @dblclick="startInlineEdit(item, 'storage_driver')">
                            <template x-if="isInlineEditing(item.id, 'storage_driver')">
                                <div class="flex items-center gap-1">
                                    <input type="text"
                                           class="aui-input aui-input-sm flex-1"
                                           :data-gapp-inline-input="item.id + '-storage_driver'"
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
                            <template x-if="!isInlineEditing(item.id, 'storage_driver')">
                                @if(view()->exists('PkgGapp::gappEntity.custom.columns.storage_driver'))
                                    @include('PkgGapp::gappEntity.custom.columns.storage_driver')
                                @else
                                <span class="font-medium" style="color: var(--aui-text);" x-text="item.storage_driver || '—'"></span>
                                @endif
                            </template>
                        </td>

                        <td class="max-w-xs whitespace-normal">
                                @if(view()->exists('PkgGapp::gappEntity.custom.columns.gapp_version'))
                                    @include('PkgGapp::gappEntity.custom.columns.gapp_version')
                                @else
                                <span class="font-medium" style="color: var(--aui-text);" x-text="item.gapp_version || '—'"></span>
                                @endif
                        </td>

                        <td class="max-w-xs whitespace-normal">
                                @if(view()->exists('PkgGapp::gappEntity.custom.columns.custom_status'))
                                    @include('PkgGapp::gappEntity.custom.columns.custom_status')
                                @else
                                <span class="font-medium" style="color: var(--aui-text);" x-text="item.custom_status || '—'"></span>
                                @endif
                        </td>

                        <td>
                                @if(view()->exists('PkgGapp::gappEntity.custom.columns.directives_count'))
                                    @include('PkgGapp::gappEntity.custom.columns.directives_count')
                                @else
                                <span class="font-medium" style="color: var(--aui-text);" x-text="item.directives_count || '—'"></span>
                                @endif
                        </td>

                        <td class="text-right crud-actions-cell">
                            <div class="flex items-center justify-end gap-1.5">
                                <div class="flex items-center gap-1">
                                    @section('gappEntity-actions-secondary')
                                    @show
                                    @includeIf('PkgGapp::gappEntity.custom.slots.row_actions')
                                    @php
                                        if (isset($__env) && $__env instanceof \Illuminate\View\Factory) {
                                            (\Closure::bind(function () {
                                                unset($this->sections['gappEntity-actions-secondary']);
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
                            unset($this->sections['gappEntity-table-tbody']);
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
            unset($this->sections['gappEntity-actions-secondary'], $this->sections['gappEntity-table-tbody'], $this->sections['gappEntity-table']);
        }, $__env, $__env))();
    }
@endphp
