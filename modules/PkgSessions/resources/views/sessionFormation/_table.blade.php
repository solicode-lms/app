{{-- Gapp v3 --}}

@php
    $isMany = $isMany ?? false;
    $channelSlug = $channelSlug ?? 'sessionFormation';
    $lockedFields = $lockedFields ?? [];
    $visibleColCount = 6;
@endphp

@section('sessionFormation-table')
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
                    <th style="width: 70px;" :class="sortClass('ordre')" @click="toggleSort('ordre')">
                        <span class="inline-flex items-center gap-1.5">
                            <span>{{ ucfirst(__('PkgSessions::sessionFormation.ordre')) }}</span>
                            <i class="fas text-[10px] opacity-60"
                               :class="sort === 'ordre' ? (dir === 'asc' ? 'fa-sort-up opacity-100' : 'fa-sort-down opacity-100') : 'fa-sort'"></i>
                        </span>
                    </th>
                    <th :class="sortClass('titre')" @click="toggleSort('titre')">
                        <span class="inline-flex items-center gap-1.5">
                            <span>{{ ucfirst(__('PkgSessions::sessionFormation.titre')) }}</span>
                            <i class="fas text-[10px] opacity-60"
                               :class="sort === 'titre' ? (dir === 'asc' ? 'fa-sort-up opacity-100' : 'fa-sort-down opacity-100') : 'fa-sort'"></i>
                        </span>
                    </th>
                    <th>
                        {{ ucfirst(__('PkgSessions::sessionFormation.objectifs_pedagogique')) }}
                    </th>
                    <th>
                        {{ ucfirst(__('PkgSessions::sessionFormation.plural')) }}
                    </th>
                    <th class="text-right crud-actions-header">{{ __('Core::msg.action') }}</th>
                </tr>
            </thead>
            <tbody>
                @section('sessionFormation-table-tbody')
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
                    <tr :id="'{{ $channelSlug }}-row-' + item.id" data-gapp-drag-item :data-id="item.id" :class="[dragRowClass(item), { 'is-selected': selectedIds.includes(item.id) }]" @dragover="dragOverOrdre($event, item)" @drop="dropOrdre($event, item)">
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

                        <td
                            :class="{ 'aui-editable-cell': canInlineEdit(item, 'ordre') }"
                            data-gapp-inline-field="ordre"
                            :data-id="item.id"
                            @dblclick="startInlineEdit(item, 'ordre')">
                            <template x-if="isInlineEditing(item.id, 'ordre')">
                                <div class="flex items-center gap-1">
                                    <input type="number"
                                           class="aui-input aui-input-sm flex-1"
                                           step="1"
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
                                @if(view()->exists('PkgSessions::sessionFormation.custom.columns.ordre'))
                                    @include('PkgSessions::sessionFormation.custom.columns.ordre')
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
                            :class="{ 'aui-editable-cell': canInlineEdit(item, 'titre') }"
                            data-gapp-inline-field="titre"
                            :data-id="item.id"
                            @dblclick="startInlineEdit(item, 'titre')">
                            <template x-if="isInlineEditing(item.id, 'titre')">
                                <div class="flex items-center gap-1">
                                    <input type="text"
                                           class="aui-input aui-input-sm flex-1"
                                           :data-gapp-inline-input="item.id + '-titre'"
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
                            <template x-if="!isInlineEditing(item.id, 'titre')">
                                @if(view()->exists('PkgSessions::sessionFormation.custom.columns.titre'))
                                    @include('PkgSessions::sessionFormation.custom.columns.titre')
                                @else
                                <span class="font-medium" style="color: var(--aui-text);" x-text="item.titre || '—'"></span>
                                @endif
                            </template>
                        </td>

                        <td class="max-w-xs whitespace-normal"
                            :class="{ 'aui-editable-cell': canInlineEdit(item, 'objectifs_pedagogique') }"
                            data-gapp-inline-field="objectifs_pedagogique"
                            :data-id="item.id"
                            @dblclick="startInlineEdit(item, 'objectifs_pedagogique')">
                            <template x-if="isInlineEditing(item.id, 'objectifs_pedagogique')">
                                <div class="flex items-center gap-1">
                                    <input type="text"
                                           class="aui-input aui-input-sm flex-1"
                                           :data-gapp-inline-input="item.id + '-objectifs_pedagogique'"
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
                            <template x-if="!isInlineEditing(item.id, 'objectifs_pedagogique')">
                                @if(view()->exists('PkgSessions::sessionFormation.custom.columns.objectifs_pedagogique'))
                                    @include('PkgSessions::sessionFormation.custom.columns.objectifs_pedagogique')
                                @else
                                <span class="font-medium" style="color: var(--aui-text);" x-text="item.objectifs_pedagogique || '—'"></span>
                                @endif
                            </template>
                        </td>

                        <td>
                                @if(view()->exists('PkgSessions::sessionFormation.custom.columns.AlignementUa'))
                                    @include('PkgSessions::sessionFormation.custom.columns.AlignementUa')
                                @else
                                <span class="font-medium" style="color: var(--aui-text);" x-text="item.AlignementUa || '—'"></span>
                                @endif
                        </td>

                        <td class="text-right crud-actions-cell">
                            <div class="inline-flex items-center justify-end gap-1.5" data-gapp-row-actions="primary_kebab">
                                <template x-if="permissions.edit && canItem('update', item.id)">
                                    <a :href="urls.index + '?modal=edit&id=' + item.id"
                                       @click.prevent="openEdit(item)"
                                       data-gapp-primary-action="edit"
                                       class="aui-btn aui-btn-soft aui-btn-xs"
                                       title="{{ __('Core::msg.edit') }}">
                                        <i class="fas fa-pen text-[11px]"></i>
                                        <span>{{ __('Core::msg.edit') }}</span>
                                    </a>
                                </template>

                                <x-ui.row-kebab>
                                    @section('sessionFormation-actions-secondary')
                                    <template x-if="permissions.show && canItem('view', item.id)">
                                        <a :href="urls.show.replace(':id', item.id)"
                                           @click.prevent="close(); openShow(item)"
                                           class="aui-kebab-item">
                                            <i class="fas fa-eye w-3.5 text-center"></i>
                                            <span>{{ __('Core::msg.show') }}</span>
                                        </a>
                                    </template>
                                    <template x-if="permissions.destroy && canItem('delete', item.id)">
                                        <button type="button"
                                                @click="close(); deleteItem(item)"
                                                class="aui-kebab-item aui-kebab-item-danger">
                                            <i class="fas fa-trash-alt w-3.5 text-center"></i>
                                            <span>{{ __('Core::msg.delete') }}</span>
                                        </button>
                                    </template>
                                    @if(\Illuminate\Support\Facades\Route::has('discussions.workspace'))
                                        <button type="button"
                                                class="aui-kebab-item"
                                                @click.prevent="close(); window.dispatchEvent(new CustomEvent('gapp:open-discussions', { detail: { channel: channel, context_type: 'Modules\\PkgSessions\\Models\\SessionFormation', context_id: item.id, discussable_type: 'Modules\\PkgSessions\\Models\\SessionFormation', discussable_id: item.id, title: (item.code || ('#' + item.id)) } }))">
                                            <i class="fas fa-comments w-3.5 text-center"></i>
                                            <span>{{ __('Discussions') }}</span>
                                        </button>
                                    @endif
                                    @show
                                    @includeIf('PkgSessions::sessionFormation.custom.slots.row_actions')
                                    @php
                                        if (isset($__env) && $__env instanceof \Illuminate\View\Factory) {
                                            (\Closure::bind(function () {
                                                unset($this->sections['sessionFormation-actions-secondary']);
                                            }, $__env, $__env))();
                                        }
                                    @endphp
                                </x-ui.row-kebab>
                            </div>
                        </td>
                    </tr>
                </template>
                @show
                @php
                    if (isset($__env) && $__env instanceof \Illuminate\View\Factory) {
                        (\Closure::bind(function () {
                            unset($this->sections['sessionFormation-table-tbody']);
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
            unset($this->sections['sessionFormation-actions-secondary'], $this->sections['sessionFormation-table-tbody'], $this->sections['sessionFormation-table']);
        }, $__env, $__env))();
    }
@endphp
