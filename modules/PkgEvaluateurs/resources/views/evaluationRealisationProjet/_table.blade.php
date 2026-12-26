{{-- Gapp v3 --}}

@php
    $isMany = $isMany ?? false;
    $channelSlug = $channelSlug ?? 'evaluationRealisationProjet';
    $lockedFields = $lockedFields ?? [];
    $visibleColCount = 4;
    if (!in_array('realisation_projet_id', $lockedFields, true)) {
        $visibleColCount++;
    }
    if (!in_array('evaluateur_id', $lockedFields, true)) {
        $visibleColCount++;
    }
    if (!in_array('etat_evaluation_projet_id', $lockedFields, true)) {
        $visibleColCount++;
    }
@endphp

@section('evaluationRealisationProjet-table')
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
                    @if(!in_array('realisation_projet_id', $lockedFields ?? [], true))
                    <th :class="sortClass('realisation_projet_id')" @click="toggleSort('realisation_projet_id')">
                        <span class="inline-flex items-center gap-1.5">
                            <span>{{ ucfirst(__('PkgRealisationProjets::realisationProjet.singular')) }}</span>
                            <i class="fas text-[10px] opacity-60"
                               :class="sort === 'realisation_projet_id' ? (dir === 'asc' ? 'fa-sort-up opacity-100' : 'fa-sort-down opacity-100') : 'fa-sort'"></i>
                        </span>
                    </th>
                    @endif
                    <th :class="sortClass('nomApprenant')" @click="toggleSort('nomApprenant')">
                        <span class="inline-flex items-center gap-1.5">
                            <span>{{ ucfirst(__('PkgEvaluateurs::evaluationRealisationProjet.nomApprenant')) }}</span>
                            <i class="fas text-[10px] opacity-60"
                               :class="sort === 'nomApprenant' ? (dir === 'asc' ? 'fa-sort-up opacity-100' : 'fa-sort-down opacity-100') : 'fa-sort'"></i>
                        </span>
                    </th>
                    @if(!in_array('evaluateur_id', $lockedFields ?? [], true))
                    <th :class="sortClass('evaluateur_id')" @click="toggleSort('evaluateur_id')">
                        <span class="inline-flex items-center gap-1.5">
                            <span>{{ ucfirst(__('PkgEvaluateurs::evaluateur.singular')) }}</span>
                            <i class="fas text-[10px] opacity-60"
                               :class="sort === 'evaluateur_id' ? (dir === 'asc' ? 'fa-sort-up opacity-100' : 'fa-sort-down opacity-100') : 'fa-sort'"></i>
                        </span>
                    </th>
                    @endif
                    @if(!in_array('etat_evaluation_projet_id', $lockedFields ?? [], true))
                    <th :class="sortClass('etat_evaluation_projet_id')" @click="toggleSort('etat_evaluation_projet_id')">
                        <span class="inline-flex items-center gap-1.5">
                            <span>{{ ucfirst(__('PkgEvaluateurs::etatEvaluationProjet.singular')) }}</span>
                            <i class="fas text-[10px] opacity-60"
                               :class="sort === 'etat_evaluation_projet_id' ? (dir === 'asc' ? 'fa-sort-up opacity-100' : 'fa-sort-down opacity-100') : 'fa-sort'"></i>
                        </span>
                    </th>
                    @endif
                    <th :class="sortClass('note')" @click="toggleSort('note')">
                        <span class="inline-flex items-center gap-1.5">
                            <span>{{ ucfirst(__('PkgEvaluateurs::evaluationRealisationProjet.note')) }}</span>
                            <i class="fas text-[10px] opacity-60"
                               :class="sort === 'note' ? (dir === 'asc' ? 'fa-sort-up opacity-100' : 'fa-sort-down opacity-100') : 'fa-sort'"></i>
                        </span>
                    </th>
                    <th class="text-right crud-actions-header">{{ __('Core::msg.action') }}</th>
                </tr>
            </thead>
            <tbody>
                @section('evaluationRealisationProjet-table-tbody')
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

                        @if(!in_array('realisation_projet_id', $lockedFields ?? [], true))
                        <td
                            :class="{ 'aui-editable-cell': canInlineEdit(item, 'realisation_projet_id') }"
                            data-gapp-inline-field="realisation_projet_id"
                            :data-id="item.id"
                            @dblclick="startInlineEdit(item, 'realisation_projet_id')">
                            <template x-if="isInlineEditing(item.id, 'realisation_projet_id')">
                                <div class="flex items-center gap-1">
                                    <select class="aui-select aui-select-sm flex-1"
                                            :data-gapp-inline-input="item.id + '-realisation_projet_id'"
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
                            <template x-if="!isInlineEditing(item.id, 'realisation_projet_id')">
                                @if(view()->exists('PkgEvaluateurs::evaluationRealisationProjet.custom.columns.realisation_projet_id'))
                                    @include('PkgEvaluateurs::evaluationRealisationProjet.custom.columns.realisation_projet_id')
                                @else
                                    <span x-text="item.realisation_projet_id || '—'"></span>
                                @endif
                            </template>
                        </td>
                        @endif

                        <td class="max-w-xs whitespace-normal">
                                <span class="font-medium" style="color: var(--aui-text);" x-text="item.nomApprenant || '—'"></span>
                        </td>

                        @if(!in_array('evaluateur_id', $lockedFields ?? [], true))
                        <td
                            :class="{ 'aui-editable-cell': canInlineEdit(item, 'evaluateur_id') }"
                            data-gapp-inline-field="evaluateur_id"
                            :data-id="item.id"
                            @dblclick="startInlineEdit(item, 'evaluateur_id')">
                            <template x-if="isInlineEditing(item.id, 'evaluateur_id')">
                                <div class="flex items-center gap-1">
                                    <select class="aui-select aui-select-sm flex-1"
                                            :data-gapp-inline-input="item.id + '-evaluateur_id'"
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
                            <template x-if="!isInlineEditing(item.id, 'evaluateur_id')">
                                @if(view()->exists('PkgEvaluateurs::evaluationRealisationProjet.custom.columns.evaluateur_id'))
                                    @include('PkgEvaluateurs::evaluationRealisationProjet.custom.columns.evaluateur_id')
                                @else
                                    <span x-text="item.evaluateur_id || '—'"></span>
                                @endif
                            </template>
                        </td>
                        @endif

                        @if(!in_array('etat_evaluation_projet_id', $lockedFields ?? [], true))
                        <td
                            :class="{ 'aui-editable-cell': canInlineEdit(item, 'etat_evaluation_projet_id') }"
                            data-gapp-inline-field="etat_evaluation_projet_id"
                            :data-id="item.id"
                            @dblclick="startInlineEdit(item, 'etat_evaluation_projet_id')">
                            <template x-if="isInlineEditing(item.id, 'etat_evaluation_projet_id')">
                                <div class="flex items-center gap-1">
                                    <select class="aui-select aui-select-sm flex-1"
                                            :data-gapp-inline-input="item.id + '-etat_evaluation_projet_id'"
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
                            <template x-if="!isInlineEditing(item.id, 'etat_evaluation_projet_id')">
                                <span class="inline-flex items-center gap-1.5"
                                      :style="item.etatEvaluationProjet_color ? { borderLeft: '3px solid ' + item.etatEvaluationProjet_color, paddingLeft: '0.5rem' } : {}"
                                      x-text="item.etatEvaluationProjet_toString || item.etatEvaluationProjet_code || '—'"></span>
                            </template>
                        </td>
                        @endif

                        <td>
                                @if(view()->exists('PkgEvaluateurs::evaluationRealisationProjet.custom.columns.note'))
                                    @include('PkgEvaluateurs::evaluationRealisationProjet.custom.columns.note')
                                @else
                                    <span x-text="item.note || '—'"></span>
                                @endif
                        </td>

                        <td class="text-right crud-actions-cell">
                            <div class="flex items-center justify-end gap-1.5">
                                <div class="flex items-center gap-1">
                                    @section('evaluationRealisationProjet-actions-secondary')
                                    @show
                                    @php
                                        if (isset($__env) && $__env instanceof \Illuminate\View\Factory) {
                                            (\Closure::bind(function () {
                                                unset($this->sections['evaluationRealisationProjet-actions-secondary']);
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
                            unset($this->sections['evaluationRealisationProjet-table-tbody']);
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
            unset($this->sections['evaluationRealisationProjet-actions-secondary'], $this->sections['evaluationRealisationProjet-table-tbody'], $this->sections['evaluationRealisationProjet-table']);
        }, $__env, $__env))();
    }
@endphp
