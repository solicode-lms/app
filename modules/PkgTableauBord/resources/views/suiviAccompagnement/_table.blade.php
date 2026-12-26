{{-- Gapp v3 --}}

@php
    $isMany = $isMany ?? false;
    $channelSlug = $channelSlug ?? 'suiviAccompagnement';
@endphp

@section('suiviAccompagnement-table')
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
                    <th>
                        {{ __('Apprenant / Tâche') }}
                    </th>
                    <th :class="sortClass('type_remediation')" @click="toggleSort('type_remediation')">
                        <span class="inline-flex items-center gap-1.5">
                            <span>{{ ucfirst(__('PkgTableauBord::suiviAccompagnement.type_remediation')) }}</span>
                            <i class="fas text-[10px] opacity-60"
                               :class="sort === 'type_remediation' ? (dir === 'asc' ? 'fa-sort-up opacity-100' : 'fa-sort-down opacity-100') : 'fa-sort'"></i>
                        </span>
                    </th>
                    <th>
                        {{ __('Diagnostic / Constat') }}
                    </th>
                    <th class="text-center" :class="sortClass('est_traite')" @click="toggleSort('est_traite')">
                        <span class="inline-flex items-center justify-center gap-1.5">
                            <span>{{ ucfirst(__('PkgTableauBord::suiviAccompagnement.est_traite')) }}</span>
                            <i class="fas text-[10px] opacity-60"
                               :class="sort === 'est_traite' ? (dir === 'asc' ? 'fa-sort-up opacity-100' : 'fa-sort-down opacity-100') : 'fa-sort'"></i>
                        </span>
                    </th>
                    <th :class="sortClass('traite_le')" @click="toggleSort('traite_le')">
                        <span class="inline-flex items-center gap-1.5">
                            <span>{{ ucfirst(__('PkgTableauBord::suiviAccompagnement.traite_le')) }}</span>
                            <i class="fas text-[10px] opacity-60"
                               :class="sort === 'traite_le' ? (dir === 'asc' ? 'fa-sort-up opacity-100' : 'fa-sort-down opacity-100') : 'fa-sort'"></i>
                        </span>
                    </th>
                    <th class="text-right crud-actions-header">{{ __('Core::msg.action') }}</th>
                </tr>
            </thead>
            <tbody>
                @section('suiviAccompagnement-table-tbody')
                <template x-if="!loading && items.length === 0">
                    <tr>
                        <td colspan="{{ $isMany ? 7 : 7 }}" class="py-10 text-center" style="color: var(--aui-text-muted);">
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

                        <td class="max-w-xs whitespace-normal">
                                @if(view()->exists('PkgTableauBord::suiviAccompagnement.custom.columns.apprenant_tache'))
                                    @include('PkgTableauBord::suiviAccompagnement.custom.columns.apprenant_tache')
                                @else
                                    <div class="flex flex-col gap-0.5">
                                        <span class="font-semibold" style="color: var(--aui-text);" x-show="item.realisationTache_id" x-text="item.realisationTache_id"></span>
                                        <span class="text-xs" style="color: var(--aui-text-muted);" x-show="item.formateur_nom" x-text="item.formateur_nom"></span>
                                    </div>
                                @endif
                        </td>

                        <td class="max-w-xs whitespace-normal"
                            :class="{ 'aui-editable-cell': canInlineEdit(item, 'type_remediation') }"
                            data-gapp-inline-field="type_remediation"
                            :data-id="item.id"
                            @dblclick="startInlineEdit(item, 'type_remediation')">
                            <template x-if="isInlineEditing(item.id, 'type_remediation')">
                                <div class="flex items-center gap-1">
                                    <input type="text"
                                           class="aui-input aui-input-sm flex-1"
                                           :data-gapp-inline-input="item.id + '-type_remediation'"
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
                            <template x-if="!isInlineEditing(item.id, 'type_remediation')">
                                <span class="font-medium" style="color: var(--aui-text);" x-text="item.type_remediation || '—'"></span>
                            </template>
                        </td>

                        <td class="max-w-xs whitespace-normal">
                                @if(view()->exists('PkgTableauBord::suiviAccompagnement.custom.columns.suivi_notes'))
                                    @include('PkgTableauBord::suiviAccompagnement.custom.columns.suivi_notes')
                                @else
                                    <div class="flex flex-col gap-0.5">
                                        <span class="font-semibold" style="color: var(--aui-text);" x-text="item.diagnostic || '—'"></span>
                                        <span class="text-xs" style="color: var(--aui-text-muted);" x-show="item.constat_accompagnement" x-text="item.constat_accompagnement || '—'"></span>
                                    </div>
                                @endif
                        </td>

                        <td class="text-center"
                            :class="{ 'aui-editable-cell': canInlineEdit(item, 'est_traite') }"
                            data-gapp-inline-field="est_traite"
                            :data-id="item.id"
                            @dblclick="startInlineEdit(item, 'est_traite')">
                            <template x-if="isInlineEditing(item.id, 'est_traite')">
                                <div class="inline-flex items-center gap-1"
                                     tabindex="-1"
                                     :data-gapp-inline-input="item.id + '-est_traite'"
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
                            <template x-if="!isInlineEditing(item.id, 'est_traite')">
                                <span class="aui-badge aui-badge-dot"
                                      :class="item.est_traite ? 'aui-badge-success' : 'aui-badge-neutral'"
                                      x-text="item.est_traite ? '{{ __('Oui') }}' : '{{ __('Non') }}'"></span>
                            </template>
                        </td>

                        <td
                            :class="{ 'aui-editable-cell': canInlineEdit(item, 'traite_le') }"
                            data-gapp-inline-field="traite_le"
                            :data-id="item.id"
                            @dblclick="startInlineEdit(item, 'traite_le')">
                            <template x-if="isInlineEditing(item.id, 'traite_le')">
                                <div class="flex items-center gap-1">
                                    <input type="text"
                                           class="aui-input aui-input-sm flex-1"
                                           placeholder="YYYY-MM-DD"
                                           :data-gapp-inline-input="item.id + '-traite_le'"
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
                            <template x-if="!isInlineEditing(item.id, 'traite_le')">
                                <span class="font-medium" style="color: var(--aui-text);" x-text="item.traite_le || '—'"></span>
                            </template>
                        </td>

                        <td class="text-right crud-actions-cell">
                            <div class="flex items-center justify-end gap-1.5">
                                <div class="flex items-center gap-1">
                                    @section('suiviAccompagnement-actions-secondary')
                                    @show
                                    @php
                                        if (isset($__env) && $__env instanceof \Illuminate\View\Factory) {
                                            (\Closure::bind(function () {
                                                unset($this->sections['suiviAccompagnement-actions-secondary']);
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
                            unset($this->sections['suiviAccompagnement-table-tbody']);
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
            unset($this->sections['suiviAccompagnement-actions-secondary'], $this->sections['suiviAccompagnement-table-tbody'], $this->sections['suiviAccompagnement-table']);
        }, $__env, $__env))();
    }
@endphp
