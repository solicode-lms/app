{{-- Gapp v3 --}}

@php
    $isMany = $isMany ?? false;
    $channelSlug = $channelSlug ?? 'chapitre';
@endphp

@section('chapitre-table')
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
                            <span>{{ ucfirst(__('PkgCompetences::chapitre.ordre')) }}</span>
                            <i class="fas text-[10px] opacity-60"
                               :class="sort === 'ordre' ? (dir === 'asc' ? 'fa-sort-up opacity-100' : 'fa-sort-down opacity-100') : 'fa-sort'"></i>
                        </span>
                    </th>
                    <th :class="sortClass('code')" @click="toggleSort('code')">
                        <span class="inline-flex items-center gap-1.5">
                            <span>{{ ucfirst(__('PkgCompetences::chapitre.code')) }}</span>
                            <i class="fas text-[10px] opacity-60"
                               :class="sort === 'code' ? (dir === 'asc' ? 'fa-sort-up opacity-100' : 'fa-sort-down opacity-100') : 'fa-sort'"></i>
                        </span>
                    </th>
                    <th :class="sortClass('nom')" @click="toggleSort('nom')">
                        <span class="inline-flex items-center gap-1.5">
                            <span>{{ ucfirst(__('PkgCompetences::chapitre.nom')) }}</span>
                            <i class="fas text-[10px] opacity-60"
                               :class="sort === 'nom' ? (dir === 'asc' ? 'fa-sort-up opacity-100' : 'fa-sort-down opacity-100') : 'fa-sort'"></i>
                        </span>
                    </th>
                    @if(!$isMany)
                    <th :class="sortClass('unite_apprentissage_id')" @click="toggleSort('unite_apprentissage_id')">
                        <span class="inline-flex items-center gap-1.5">
                            <span>{{ ucfirst(__('PkgCompetences::uniteApprentissage.singular')) }}</span>
                            <i class="fas text-[10px] opacity-60"
                               :class="sort === 'unite_apprentissage_id' ? (dir === 'asc' ? 'fa-sort-up opacity-100' : 'fa-sort-down opacity-100') : 'fa-sort'"></i>
                        </span>
                    </th>
                    @endif
                    <th :class="sortClass('lien')" @click="toggleSort('lien')">
                        <span class="inline-flex items-center gap-1.5">
                            <span>{{ ucfirst(__('PkgCompetences::chapitre.lien')) }}</span>
                            <i class="fas text-[10px] opacity-60"
                               :class="sort === 'lien' ? (dir === 'asc' ? 'fa-sort-up opacity-100' : 'fa-sort-down opacity-100') : 'fa-sort'"></i>
                        </span>
                    </th>
                    <th class="text-right crud-actions-header">{{ __('Core::msg.action') }}</th>
                </tr>
            </thead>
            <tbody>
                @section('chapitre-table-tbody')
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
                            </template>
                        </td>

                        <td class="max-w-xs whitespace-normal"
                            :class="{ 'aui-editable-cell': canInlineEdit(item, 'code') }"
                            data-gapp-inline-field="code"
                            :data-id="item.id"
                            @dblclick="startInlineEdit(item, 'code')">
                            <template x-if="isInlineEditing(item.id, 'code')">
                                <div class="flex items-center gap-1">
                                    <input type="text"
                                           class="aui-input aui-input-sm flex-1"
                                           :data-gapp-inline-input="item.id + '-code'"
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
                            <template x-if="!isInlineEditing(item.id, 'code')">
                                <span class="font-medium" style="color: var(--aui-text);" x-text="item.code || '—'"></span>
                            </template>
                        </td>

                        <td class="max-w-xs whitespace-normal"
                            :class="{ 'aui-editable-cell': canInlineEdit(item, 'nom') }"
                            data-gapp-inline-field="nom"
                            :data-id="item.id"
                            @dblclick="startInlineEdit(item, 'nom')">
                            <template x-if="isInlineEditing(item.id, 'nom')">
                                <div class="flex items-center gap-1">
                                    <input type="text"
                                           class="aui-input aui-input-sm flex-1"
                                           :data-gapp-inline-input="item.id + '-nom'"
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
                            <template x-if="!isInlineEditing(item.id, 'nom')">
                                <span class="font-medium" style="color: var(--aui-text);" x-text="item.nom || '—'"></span>
                            </template>
                        </td>

                        @if(!$isMany)
                        <td
                            :class="{ 'aui-editable-cell': canInlineEdit(item, 'unite_apprentissage_id') }"
                            data-gapp-inline-field="unite_apprentissage_id"
                            :data-id="item.id"
                            @dblclick="startInlineEdit(item, 'unite_apprentissage_id')">
                            <template x-if="isInlineEditing(item.id, 'unite_apprentissage_id')">
                                <div class="flex items-center gap-1">
                                    <select class="aui-select aui-select-sm flex-1"
                                            :data-gapp-inline-input="item.id + '-unite_apprentissage_id'"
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
                            <template x-if="!isInlineEditing(item.id, 'unite_apprentissage_id')">
                                <span class="aui-badge aui-badge-neutral" x-show="item.uniteApprentissage_code" x-text="item.uniteApprentissage_code"></span>
                                <span x-show="!item.uniteApprentissage_code" style="color: var(--aui-text-muted);">—</span>
                            </template>
                        </td>
                        @endif

                        <td class="max-w-xs whitespace-normal"
                            :class="{ 'aui-editable-cell': canInlineEdit(item, 'lien') }"
                            data-gapp-inline-field="lien"
                            :data-id="item.id"
                            @dblclick="startInlineEdit(item, 'lien')">
                            <template x-if="isInlineEditing(item.id, 'lien')">
                                <div class="flex items-center gap-1">
                                    <input type="text"
                                           class="aui-input aui-input-sm flex-1"
                                           :data-gapp-inline-input="item.id + '-lien'"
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
                            <template x-if="!isInlineEditing(item.id, 'lien')">
                                <template x-if="item.lien">
                                    <a :href="item.lien" target="_blank" class="aui-btn aui-btn-ghost aui-btn-icon-sm">
                                        <i class="fas fa-external-link-alt"></i>
                                    </a>
                                </template>
                                <template x-if="!item.lien">
                                    <span style="color: var(--aui-text-muted);">—</span>
                                </template>
                            </template>
                        </td>

                        <td class="text-right crud-actions-cell">
                            <div class="flex items-center justify-end gap-1.5">
                                <div class="flex items-center gap-1">
                                    @section('chapitre-actions-secondary')
                                    @show
                                    @php
                                        if (isset($__env) && $__env instanceof \Illuminate\View\Factory) {
                                            (\Closure::bind(function () {
                                                unset($this->sections['chapitre-actions-secondary']);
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
                            unset($this->sections['chapitre-table-tbody']);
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
            unset($this->sections['chapitre-actions-secondary'], $this->sections['chapitre-table-tbody'], $this->sections['chapitre-table']);
        }, $__env, $__env))();
    }
@endphp
