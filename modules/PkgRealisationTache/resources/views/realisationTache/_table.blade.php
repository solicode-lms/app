{{-- Gapp v3 --}}

@php
    $isMany = $isMany ?? false;
    $channelSlug = $channelSlug ?? 'realisationTache';
    $lockedFields = $lockedFields ?? [];
    $visibleColCount = 4;
    if (!in_array('tache_id', $lockedFields, true)) {
        $visibleColCount++;
    }
    if (!in_array('etat_realisation_tache_id', $lockedFields, true)) {
        $visibleColCount++;
    }
@endphp

@section('realisationTache-table')
<div id="{{ $channelSlug }}-data-container" class="data-container relative">
    <div class="crud-card-body overflow-x-auto" id="{{ $channelSlug }}-crud-card-body">
        <table class="aui-table aui-table-rich w-full">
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
                    @if(!in_array('tache_id', $lockedFields ?? [], true))
                    <th :class="sortClass('tache_id')" @click="toggleSort('tache_id')">
                        <span class="inline-flex items-center gap-1.5">
                            <span>{{ ucfirst(__('PkgCreationTache::tache.singular')) }}</span>
                            <i class="fas text-[10px] opacity-60"
                               :class="sort === 'tache_id' ? (dir === 'asc' ? 'fa-sort-up opacity-100' : 'fa-sort-down opacity-100') : 'fa-sort'"></i>
                        </span>
                    </th>
                    @endif
                    @if(!in_array('etat_realisation_tache_id', $lockedFields ?? [], true))
                    <th :class="sortClass('etat_realisation_tache_id')" @click="toggleSort('etat_realisation_tache_id')">
                        <span class="inline-flex items-center gap-1.5">
                            <span>{{ ucfirst(__('PkgRealisationTache::etatRealisationTache.singular')) }}</span>
                            <i class="fas text-[10px] opacity-60"
                               :class="sort === 'etat_realisation_tache_id' ? (dir === 'asc' ? 'fa-sort-up opacity-100' : 'fa-sort-down opacity-100') : 'fa-sort'"></i>
                        </span>
                    </th>
                    @endif
                    <th>
                        {{ __('Progression classe') }}
                    </th>
                    <th :class="sortClass('nombre_livrables')" @click="toggleSort('nombre_livrables')">
                        <span class="inline-flex items-center gap-1.5">
                            <span>{{ ucfirst(__('PkgRealisationTache::realisationTache.nombre_livrables')) }}</span>
                            <i class="fas text-[10px] opacity-60"
                               :class="sort === 'nombre_livrables' ? (dir === 'asc' ? 'fa-sort-up opacity-100' : 'fa-sort-down opacity-100') : 'fa-sort'"></i>
                        </span>
                    </th>
                    <th class="text-right crud-actions-header">{{ __('Core::msg.action') }}</th>
                </tr>
            </thead>
            <tbody>
                @section('realisationTache-table-tbody')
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
                    <tr :id="'{{ $channelSlug }}-row-' + item.id" :data-id="item.id" :class="{ 'is-selected': selectedIds.includes(item.id) }">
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

                        @if(!in_array('tache_id', $lockedFields ?? [], true))
                        <td>
                                @if(view()->exists('PkgRealisationTache::realisationTache.custom.columns.tache_id'))
                                    @include('PkgRealisationTache::realisationTache.custom.columns.tache_id')
                                @else
                                    <span x-text="item.tache_id || '—'"></span>
                                @endif
                        </td>
                        @endif

                        @if(!in_array('etat_realisation_tache_id', $lockedFields ?? [], true))
                        <td
                            :class="{ 'aui-editable-cell': canInlineEdit(item, 'etat_realisation_tache_id') }"
                            data-gapp-inline-field="etat_realisation_tache_id"
                            :data-id="item.id"
                            @dblclick="startInlineEdit(item, 'etat_realisation_tache_id')">
                            <template x-if="isInlineEditing(item.id, 'etat_realisation_tache_id')">
                                <div class="flex items-center gap-1">
                                    <select class="aui-select aui-select-sm flex-1"
                                            :data-gapp-inline-input="item.id + '-etat_realisation_tache_id'"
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
                            <template x-if="!isInlineEditing(item.id, 'etat_realisation_tache_id')">
                                @if(view()->exists('PkgRealisationTache::realisationTache.custom.columns.etat_realisation_tache_id'))
                                    @include('PkgRealisationTache::realisationTache.custom.columns.etat_realisation_tache_id')
                                @else
                                    <span x-text="item.etat_realisation_tache_id || '—'"></span>
                                @endif
                            </template>
                        </td>
                        @endif

                        <td class="max-w-xs whitespace-normal">
                                @if(view()->exists('PkgRealisationTache::realisationTache.custom.columns.progression_classe'))
                                    @include('PkgRealisationTache::realisationTache.custom.columns.progression_classe')
                                @else
                                    <div class="flex flex-col gap-0.5">
                                    </div>
                                @endif
                        </td>

                        <td>
                                @if(view()->exists('PkgRealisationTache::realisationTache.custom.columns.nombre_livrables'))
                                    @include('PkgRealisationTache::realisationTache.custom.columns.nombre_livrables')
                                @else
                                    <span x-text="item.nombre_livrables || '—'"></span>
                                @endif
                        </td>

                        <td class="text-right crud-actions-cell">
                            <div class="inline-flex items-center justify-end gap-1.5" data-gapp-row-actions="primary_kebab">
                                <template x-if="item.can_manage_livrables && (item.livrables_manquants_count || 0) > 0">
                                    <button type="button"
                                            data-gapp-primary-action="livrables"
                                            title="Déposer"
                                            class="aui-btn aui-btn-soft aui-btn-xs"
                                            @click.prevent="window.dispatchEvent(new CustomEvent('realisation-tache:open-livrables', { detail: { channel: channel, item: item } }))">
                                        <span>{{ __('Déposer') }}</span>
                                    </button>
                                </template>
                                @if(auth()->user()?->hasAnyRole(['formateur', 'evaluateur', 'admin-formateur', 'responsable-formation', 'root']))
                                <template x-if="permissions.edit && canItem('update', item.id)">
                                    <a :href="urls.index + '?modal=edit&id=' + item.id"
                                       @click.prevent="openEdit(item)"
                                       data-gapp-primary-action="edit"
                                       class="aui-btn aui-btn-soft aui-btn-xs"
                                       title="Évaluer">
                                        <span>{{ __('Évaluer') }}</span>
                                    </a>
                                </template>
                                @endif
                                @if(auth()->user()?->hasAnyRole(['apprenant']))
                                <template x-if="permissions.edit && canItem('update', item.id)">
                                    <a :href="urls.index + '?modal=edit&id=' + item.id"
                                       @click.prevent="openEdit(item)"
                                       data-gapp-primary-action="edit"
                                       class="aui-btn aui-btn-soft aui-btn-xs"
                                       title="Éditer">
                                        <span>{{ __('Éditer') }}</span>
                                    </a>
                                </template>
                                @endif

                                <x-ui.row-kebab>
                                    @section('realisationTache-actions-secondary')
                                    <template x-if="item.can_manage_livrables && (item.livrables_visibles || []).length > 0">
                                        <button type="button"
                                                class="aui-kebab-item"
                                                @click.prevent="close(); window.dispatchEvent(new CustomEvent('realisation-tache:open-livrables', { detail: { channel: channel, item: item } }))">
                                            <i class="fas fa-file-alt w-3.5 text-center"></i>
                                            <span>{{ __('Gérer les livrables') }}</span>
                                        </button>
                                    </template>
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
                                    @show
                                    @includeIf('PkgRealisationTache::realisationTache.custom.slots.row_actions')
                                    @php
                                        if (isset($__env) && $__env instanceof \Illuminate\View\Factory) {
                                            (\Closure::bind(function () {
                                                unset($this->sections['realisationTache-actions-secondary']);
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
                            unset($this->sections['realisationTache-table-tbody']);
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
            unset($this->sections['realisationTache-actions-secondary'], $this->sections['realisationTache-table-tbody'], $this->sections['realisationTache-table']);
        }, $__env, $__env))();
    }
@endphp
