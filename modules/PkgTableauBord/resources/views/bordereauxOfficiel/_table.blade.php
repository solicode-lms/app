{{-- Gapp v3 --}}

@php
    $isMany = $isMany ?? false;
    $channelSlug = $channelSlug ?? 'bordereauxOfficiel';
@endphp

@section('bordereauxOfficiel-table')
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
                    @if(!$isMany)
                    <th :class="sortClass('module_id')" @click="toggleSort('module_id')">
                        <span class="inline-flex items-center gap-1.5">
                            <span>{{ ucfirst(__('PkgFormation::module.singular')) }}</span>
                            <i class="fas text-[10px] opacity-60"
                               :class="sort === 'module_id' ? (dir === 'asc' ? 'fa-sort-up opacity-100' : 'fa-sort-down opacity-100') : 'fa-sort'"></i>
                        </span>
                    </th>
                    @endif
                    @if(!$isMany)
                    <th :class="sortClass('groupe_id')" @click="toggleSort('groupe_id')">
                        <span class="inline-flex items-center gap-1.5">
                            <span>{{ ucfirst(__('PkgApprenants::groupe.singular')) }}</span>
                            <i class="fas text-[10px] opacity-60"
                               :class="sort === 'groupe_id' ? (dir === 'asc' ? 'fa-sort-up opacity-100' : 'fa-sort-down opacity-100') : 'fa-sort'"></i>
                        </span>
                    </th>
                    @endif
                    @if(!$isMany)
                    <th :class="sortClass('annee_formation_id')" @click="toggleSort('annee_formation_id')">
                        <span class="inline-flex items-center gap-1.5">
                            <span>{{ ucfirst(__('PkgFormation::anneeFormation.singular')) }}</span>
                            <i class="fas text-[10px] opacity-60"
                               :class="sort === 'annee_formation_id' ? (dir === 'asc' ? 'fa-sort-up opacity-100' : 'fa-sort-down opacity-100') : 'fa-sort'"></i>
                        </span>
                    </th>
                    @endif
                    <th :class="sortClass('statut')" @click="toggleSort('statut')">
                        <span class="inline-flex items-center gap-1.5">
                            <span>{{ ucfirst(__('PkgTableauBord::bordereauxOfficiel.statut')) }}</span>
                            <i class="fas text-[10px] opacity-60"
                               :class="sort === 'statut' ? (dir === 'asc' ? 'fa-sort-up opacity-100' : 'fa-sort-down opacity-100') : 'fa-sort'"></i>
                        </span>
                    </th>
                    @if(!$isMany)
                    <th :class="sortClass('genere_par_user_id')" @click="toggleSort('genere_par_user_id')">
                        <span class="inline-flex items-center gap-1.5">
                            <span>{{ ucfirst(__('PkgAutorisation::user.singular')) }}</span>
                            <i class="fas text-[10px] opacity-60"
                               :class="sort === 'genere_par_user_id' ? (dir === 'asc' ? 'fa-sort-up opacity-100' : 'fa-sort-down opacity-100') : 'fa-sort'"></i>
                        </span>
                    </th>
                    @endif
                    <th class="text-right crud-actions-header">{{ __('Core::msg.action') }}</th>
                </tr>
            </thead>
            <tbody>
                @section('bordereauxOfficiel-table-tbody')
                <template x-if="!loading && items.length === 0">
                    <tr>
                        <td colspan="{{ $isMany ? 3 : 7 }}" class="py-10 text-center" style="color: var(--aui-text-muted);">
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

                        @if(!$isMany)
                        <td
                            :class="{ 'aui-editable-cell': canInlineEdit(item, 'module_id') }"
                            data-gapp-inline-field="module_id"
                            :data-id="item.id"
                            @dblclick="startInlineEdit(item, 'module_id')">
                            <template x-if="isInlineEditing(item.id, 'module_id')">
                                <div class="flex items-center gap-1">
                                    <select class="aui-select aui-select-sm flex-1"
                                            :data-gapp-inline-input="item.id + '-module_id'"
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
                            <template x-if="!isInlineEditing(item.id, 'module_id')">
                                <span class="aui-badge aui-badge-neutral" x-show="item.module_code" x-text="item.module_code"></span>
                                <span x-show="!item.module_code" style="color: var(--aui-text-muted);">—</span>
                            </template>
                        </td>
                        @endif

                        @if(!$isMany)
                        <td
                            :class="{ 'aui-editable-cell': canInlineEdit(item, 'groupe_id') }"
                            data-gapp-inline-field="groupe_id"
                            :data-id="item.id"
                            @dblclick="startInlineEdit(item, 'groupe_id')">
                            <template x-if="isInlineEditing(item.id, 'groupe_id')">
                                <div class="flex items-center gap-1">
                                    <select class="aui-select aui-select-sm flex-1"
                                            :data-gapp-inline-input="item.id + '-groupe_id'"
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
                            <template x-if="!isInlineEditing(item.id, 'groupe_id')">
                                <span class="aui-badge aui-badge-neutral" x-show="item.groupe_code" x-text="item.groupe_code"></span>
                                <span x-show="!item.groupe_code" style="color: var(--aui-text-muted);">—</span>
                            </template>
                        </td>
                        @endif

                        @if(!$isMany)
                        <td
                            :class="{ 'aui-editable-cell': canInlineEdit(item, 'annee_formation_id') }"
                            data-gapp-inline-field="annee_formation_id"
                            :data-id="item.id"
                            @dblclick="startInlineEdit(item, 'annee_formation_id')">
                            <template x-if="isInlineEditing(item.id, 'annee_formation_id')">
                                <div class="flex items-center gap-1">
                                    <select class="aui-select aui-select-sm flex-1"
                                            :data-gapp-inline-input="item.id + '-annee_formation_id'"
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
                            <template x-if="!isInlineEditing(item.id, 'annee_formation_id')">
                                <span class="aui-badge aui-badge-neutral" x-show="item.anneeFormation_titre" x-text="item.anneeFormation_titre"></span>
                                <span x-show="!item.anneeFormation_titre" style="color: var(--aui-text-muted);">—</span>
                            </template>
                        </td>
                        @endif

                        <td class="max-w-xs whitespace-normal"
                            :class="{ 'aui-editable-cell': canInlineEdit(item, 'statut') }"
                            data-gapp-inline-field="statut"
                            :data-id="item.id"
                            @dblclick="startInlineEdit(item, 'statut')">
                            <template x-if="isInlineEditing(item.id, 'statut')">
                                <div class="flex items-center gap-1">
                                    <input type="text"
                                           class="aui-input aui-input-sm flex-1"
                                           :data-gapp-inline-input="item.id + '-statut'"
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
                            <template x-if="!isInlineEditing(item.id, 'statut')">
                                <span class="font-medium" style="color: var(--aui-text);" x-text="item.statut || '—'"></span>
                            </template>
                        </td>

                        @if(!$isMany)
                        <td
                            :class="{ 'aui-editable-cell': canInlineEdit(item, 'genere_par_user_id') }"
                            data-gapp-inline-field="genere_par_user_id"
                            :data-id="item.id"
                            @dblclick="startInlineEdit(item, 'genere_par_user_id')">
                            <template x-if="isInlineEditing(item.id, 'genere_par_user_id')">
                                <div class="flex items-center gap-1">
                                    <select class="aui-select aui-select-sm flex-1"
                                            :data-gapp-inline-input="item.id + '-genere_par_user_id'"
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
                            <template x-if="!isInlineEditing(item.id, 'genere_par_user_id')">
                                <span class="aui-badge aui-badge-neutral" x-show="item.genereParUser_name" x-text="item.genereParUser_name"></span>
                                <span x-show="!item.genereParUser_name" style="color: var(--aui-text-muted);">—</span>
                            </template>
                        </td>
                        @endif

                        <td class="text-right crud-actions-cell">
                            <div class="flex items-center justify-end gap-1.5">
                                <div class="flex items-center gap-1">
                                    @section('bordereauxOfficiel-actions-secondary')
                                    @show
                                    @php
                                        if (isset($__env) && $__env instanceof \Illuminate\View\Factory) {
                                            (\Closure::bind(function () {
                                                unset($this->sections['bordereauxOfficiel-actions-secondary']);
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
                            unset($this->sections['bordereauxOfficiel-table-tbody']);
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
            unset($this->sections['bordereauxOfficiel-actions-secondary'], $this->sections['bordereauxOfficiel-table-tbody'], $this->sections['bordereauxOfficiel-table']);
        }, $__env, $__env))();
    }
@endphp
