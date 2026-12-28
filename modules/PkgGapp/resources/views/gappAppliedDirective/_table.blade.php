{{-- Gapp v3 --}}

@php
    $isMany = $isMany ?? false;
    $channelSlug = $channelSlug ?? 'gappAppliedDirective';
    $lockedFields = $lockedFields ?? [];
    $visibleColCount = 6;
    if (!in_array('gapp_entity_id', $lockedFields, true)) {
        $visibleColCount++;
    }
    if (!in_array('catalogue_directive_id', $lockedFields, true)) {
        $visibleColCount++;
    }
@endphp

@section('gappAppliedDirective-table')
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
                    <th :class="sortClass('scope')" @click="toggleSort('scope')">
                        <span class="inline-flex items-center gap-1.5">
                            <span>{{ ucfirst(__('PkgGapp::gappAppliedDirective.scope')) }}</span>
                            <i class="fas text-[10px] opacity-60"
                               :class="sort === 'scope' ? (dir === 'asc' ? 'fa-sort-up opacity-100' : 'fa-sort-down opacity-100') : 'fa-sort'"></i>
                        </span>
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
                    <th :class="sortClass('target_key')" @click="toggleSort('target_key')">
                        <span class="inline-flex items-center gap-1.5">
                            <span>{{ ucfirst(__('PkgGapp::gappAppliedDirective.target_key')) }}</span>
                            <i class="fas text-[10px] opacity-60"
                               :class="sort === 'target_key' ? (dir === 'asc' ? 'fa-sort-up opacity-100' : 'fa-sort-down opacity-100') : 'fa-sort'"></i>
                        </span>
                    </th>
                    @if(!in_array('catalogue_directive_id', $lockedFields ?? [], true))
                    <th :class="sortClass('catalogue_directive_id')" @click="toggleSort('catalogue_directive_id')">
                        <span class="inline-flex items-center gap-1.5">
                            <span>{{ ucfirst(__('PkgGapp::catalogueDirective.singular')) }}</span>
                            <i class="fas text-[10px] opacity-60"
                               :class="sort === 'catalogue_directive_id' ? (dir === 'asc' ? 'fa-sort-up opacity-100' : 'fa-sort-down opacity-100') : 'fa-sort'"></i>
                        </span>
                    </th>
                    @endif
                    <th>
                        {{ ucfirst(__('PkgGapp::gappAppliedDirective.value')) }}
                    </th>
                    <th class="text-center" :class="sortClass('is_implemented')" @click="toggleSort('is_implemented')">
                        <span class="inline-flex items-center justify-center gap-1.5">
                            <span>{{ ucfirst(__('PkgGapp::gappAppliedDirective.is_implemented')) }}</span>
                            <i class="fas text-[10px] opacity-60"
                               :class="sort === 'is_implemented' ? (dir === 'asc' ? 'fa-sort-up opacity-100' : 'fa-sort-down opacity-100') : 'fa-sort'"></i>
                        </span>
                    </th>
                    <th class="text-right crud-actions-header">{{ __('Core::msg.action') }}</th>
                </tr>
            </thead>
            <tbody>
                @section('gappAppliedDirective-table-tbody')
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
                            :class="{ 'aui-editable-cell': canInlineEdit(item, 'scope') }"
                            data-gapp-inline-field="scope"
                            :data-id="item.id"
                            @dblclick="startInlineEdit(item, 'scope')">
                            <template x-if="isInlineEditing(item.id, 'scope')">
                                <div class="flex items-center gap-1">
                                    <input type="text"
                                           class="aui-input aui-input-sm flex-1"
                                           :data-gapp-inline-input="item.id + '-scope'"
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
                            <template x-if="!isInlineEditing(item.id, 'scope')">
                                @if(view()->exists('PkgGapp::gappAppliedDirective.custom.columns.scope'))
                                    @include('PkgGapp::gappAppliedDirective.custom.columns.scope')
                                @else
                                <span class="font-medium" style="color: var(--aui-text);" x-text="item.scope || '—'"></span>
                                @endif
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
                                @if(view()->exists('PkgGapp::gappAppliedDirective.custom.columns.gapp_entity_id'))
                                    @include('PkgGapp::gappAppliedDirective.custom.columns.gapp_entity_id')
                                @else
                                <span class="aui-badge aui-badge-neutral" x-show="(item.gappEntity_toString || item.gappEntity_name)" x-text="item.gappEntity_toString || item.gappEntity_name"></span>
                                <span x-show="!(item.gappEntity_toString || item.gappEntity_name)" style="color: var(--aui-text-muted);">—</span>
                                @endif
                            </template>
                        </td>
                        @endif

                        <td class="max-w-xs whitespace-normal"
                            :class="{ 'aui-editable-cell': canInlineEdit(item, 'target_key') }"
                            data-gapp-inline-field="target_key"
                            :data-id="item.id"
                            @dblclick="startInlineEdit(item, 'target_key')">
                            <template x-if="isInlineEditing(item.id, 'target_key')">
                                <div class="flex items-center gap-1">
                                    <input type="text"
                                           class="aui-input aui-input-sm flex-1"
                                           :data-gapp-inline-input="item.id + '-target_key'"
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
                            <template x-if="!isInlineEditing(item.id, 'target_key')">
                                @if(view()->exists('PkgGapp::gappAppliedDirective.custom.columns.target_key'))
                                    @include('PkgGapp::gappAppliedDirective.custom.columns.target_key')
                                @else
                                <span class="font-medium" style="color: var(--aui-text);" x-text="item.target_key || '—'"></span>
                                @endif
                            </template>
                        </td>

                        @if(!in_array('catalogue_directive_id', $lockedFields ?? [], true))
                        <td
                            :class="{ 'aui-editable-cell': canInlineEdit(item, 'catalogue_directive_id') }"
                            data-gapp-inline-field="catalogue_directive_id"
                            :data-id="item.id"
                            @dblclick="startInlineEdit(item, 'catalogue_directive_id')">
                            <template x-if="isInlineEditing(item.id, 'catalogue_directive_id')">
                                <div class="flex items-center gap-1">
                                    <select class="aui-select aui-select-sm flex-1"
                                            :data-gapp-inline-input="item.id + '-catalogue_directive_id'"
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
                            <template x-if="!isInlineEditing(item.id, 'catalogue_directive_id')">
                                @if(view()->exists('PkgGapp::gappAppliedDirective.custom.columns.catalogue_directive_id'))
                                    @include('PkgGapp::gappAppliedDirective.custom.columns.catalogue_directive_id')
                                @else
                                <span class="aui-badge aui-badge-neutral" x-show="(item.catalogueDirective_toString || item.catalogueDirective_slug)" x-text="item.catalogueDirective_toString || item.catalogueDirective_slug"></span>
                                <span x-show="!(item.catalogueDirective_toString || item.catalogueDirective_slug)" style="color: var(--aui-text-muted);">—</span>
                                @endif
                            </template>
                        </td>
                        @endif

                        <td class="max-w-xs whitespace-normal"
                            :class="{ 'aui-editable-cell': canInlineEdit(item, 'value') }"
                            data-gapp-inline-field="value"
                            :data-id="item.id"
                            @dblclick="startInlineEdit(item, 'value')">
                            <template x-if="isInlineEditing(item.id, 'value')">
                                <div class="flex items-center gap-1">
                                    <input type="text"
                                           class="aui-input aui-input-sm flex-1"
                                           :data-gapp-inline-input="item.id + '-value'"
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
                            <template x-if="!isInlineEditing(item.id, 'value')">
                                @if(view()->exists('PkgGapp::gappAppliedDirective.custom.columns.PkgGapp_gappAppliedDirective_custom_fields_value'))
                                    @include('PkgGapp::gappAppliedDirective.custom.columns.PkgGapp_gappAppliedDirective_custom_fields_value')
                                @else
                                    <span x-text="item.value || '—'"></span>
                                @endif
                            </template>
                        </td>

                        <td class="text-center">
                                @if(view()->exists('PkgGapp::gappAppliedDirective.custom.columns.is_implemented'))
                                    @include('PkgGapp::gappAppliedDirective.custom.columns.is_implemented')
                                @else
                                <span class="aui-badge aui-badge-dot"
                                      :class="item.is_implemented ? 'aui-badge-success' : 'aui-badge-neutral'"
                                      x-text="item.is_implemented ? '{{ __('Oui') }}' : '{{ __('Non') }}'"></span>
                                @endif
                        </td>

                        <td class="text-right crud-actions-cell">
                            <div class="flex items-center justify-end gap-1.5">
                                <div class="flex items-center gap-1">
                                    @section('gappAppliedDirective-actions-secondary')
                                    @show
                                    @includeIf('PkgGapp::gappAppliedDirective.custom.slots.row_actions')
                                    @php
                                        if (isset($__env) && $__env instanceof \Illuminate\View\Factory) {
                                            (\Closure::bind(function () {
                                                unset($this->sections['gappAppliedDirective-actions-secondary']);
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
                            unset($this->sections['gappAppliedDirective-table-tbody']);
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
            unset($this->sections['gappAppliedDirective-actions-secondary'], $this->sections['gappAppliedDirective-table-tbody'], $this->sections['gappAppliedDirective-table']);
        }, $__env, $__env))();
    }
@endphp
