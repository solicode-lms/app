{{-- Gapp v3 --}}

@php
    $isMany = $isMany ?? false;
    $channelSlug = $channelSlug ?? 'realisationQcm';
    $lockedFields = $lockedFields ?? [];
    $visibleColCount = 3;
    if (!in_array('affectation_qcm_projet_id', $lockedFields, true)) {
        $visibleColCount++;
    }
    if (!in_array('qcm_id', $lockedFields, true)) {
        $visibleColCount++;
    }
    if (!in_array('apprenant_id', $lockedFields, true)) {
        $visibleColCount++;
    }
    if (!in_array('etat_realisation_qcm_id', $lockedFields, true)) {
        $visibleColCount++;
    }
@endphp

@section('realisationQcm-table')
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
                    @if(!in_array('affectation_qcm_projet_id', $lockedFields ?? [], true))
                    <th :class="sortClass('affectation_qcm_projet_id')" @click="toggleSort('affectation_qcm_projet_id')">
                        <span class="inline-flex items-center gap-1.5">
                            <span>{{ ucfirst(__('PkgQcm::affectationQcmProjet.singular')) }}</span>
                            <i class="fas text-[10px] opacity-60"
                               :class="sort === 'affectation_qcm_projet_id' ? (dir === 'asc' ? 'fa-sort-up opacity-100' : 'fa-sort-down opacity-100') : 'fa-sort'"></i>
                        </span>
                    </th>
                    @endif
                    @if(!in_array('qcm_id', $lockedFields ?? [], true))
                    <th :class="sortClass('qcm_id')" @click="toggleSort('qcm_id')">
                        <span class="inline-flex items-center gap-1.5">
                            <span>{{ ucfirst(__('PkgQcm::qcm.singular')) }}</span>
                            <i class="fas text-[10px] opacity-60"
                               :class="sort === 'qcm_id' ? (dir === 'asc' ? 'fa-sort-up opacity-100' : 'fa-sort-down opacity-100') : 'fa-sort'"></i>
                        </span>
                    </th>
                    @endif
                    @if(!in_array('apprenant_id', $lockedFields ?? [], true))
                    <th :class="sortClass('apprenant_id')" @click="toggleSort('apprenant_id')">
                        <span class="inline-flex items-center gap-1.5">
                            <span>{{ ucfirst(__('PkgApprenants::apprenant.singular')) }}</span>
                            <i class="fas text-[10px] opacity-60"
                               :class="sort === 'apprenant_id' ? (dir === 'asc' ? 'fa-sort-up opacity-100' : 'fa-sort-down opacity-100') : 'fa-sort'"></i>
                        </span>
                    </th>
                    @endif
                    @if(!in_array('etat_realisation_qcm_id', $lockedFields ?? [], true))
                    <th :class="sortClass('etat_realisation_qcm_id')" @click="toggleSort('etat_realisation_qcm_id')">
                        <span class="inline-flex items-center gap-1.5">
                            <span>{{ ucfirst(__('PkgQcm::etatRealisationQcm.singular')) }}</span>
                            <i class="fas text-[10px] opacity-60"
                               :class="sort === 'etat_realisation_qcm_id' ? (dir === 'asc' ? 'fa-sort-up opacity-100' : 'fa-sort-down opacity-100') : 'fa-sort'"></i>
                        </span>
                    </th>
                    @endif
                    <th :class="sortClass('note_obtenu')" @click="toggleSort('note_obtenu')">
                        <span class="inline-flex items-center gap-1.5">
                            <span>{{ ucfirst(__('PkgQcm::realisationQcm.note_obtenu')) }}</span>
                            <i class="fas text-[10px] opacity-60"
                               :class="sort === 'note_obtenu' ? (dir === 'asc' ? 'fa-sort-up opacity-100' : 'fa-sort-down opacity-100') : 'fa-sort'"></i>
                        </span>
                    </th>
                    <th class="text-right crud-actions-header">{{ __('Core::msg.action') }}</th>
                </tr>
            </thead>
            <tbody>
                @section('realisationQcm-table-tbody')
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

                        @if(!in_array('affectation_qcm_projet_id', $lockedFields ?? [], true))
                        <td
                            :class="{ 'aui-editable-cell': canInlineEdit(item, 'affectation_qcm_projet_id') }"
                            data-gapp-inline-field="affectation_qcm_projet_id"
                            :data-id="item.id"
                            @dblclick="startInlineEdit(item, 'affectation_qcm_projet_id')">
                            <template x-if="isInlineEditing(item.id, 'affectation_qcm_projet_id')">
                                <div class="flex items-center gap-1">
                                    <select class="aui-select aui-select-sm flex-1"
                                            :data-gapp-inline-input="item.id + '-affectation_qcm_projet_id'"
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
                            <template x-if="!isInlineEditing(item.id, 'affectation_qcm_projet_id')">
                                <span class="aui-badge aui-badge-neutral" x-show="(item.affectationQcmProjet_toString || item.affectationQcmProjet_id)" x-text="item.affectationQcmProjet_toString || item.affectationQcmProjet_id"></span>
                                <span x-show="!(item.affectationQcmProjet_toString || item.affectationQcmProjet_id)" style="color: var(--aui-text-muted);">—</span>
                            </template>
                        </td>
                        @endif

                        @if(!in_array('qcm_id', $lockedFields ?? [], true))
                        <td
                            :class="{ 'aui-editable-cell': canInlineEdit(item, 'qcm_id') }"
                            data-gapp-inline-field="qcm_id"
                            :data-id="item.id"
                            @dblclick="startInlineEdit(item, 'qcm_id')">
                            <template x-if="isInlineEditing(item.id, 'qcm_id')">
                                <div class="flex items-center gap-1">
                                    <select class="aui-select aui-select-sm flex-1"
                                            :data-gapp-inline-input="item.id + '-qcm_id'"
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
                            <template x-if="!isInlineEditing(item.id, 'qcm_id')">
                                <span class="aui-badge aui-badge-neutral" x-show="(item.qcm_toString || item.qcm_titre)" x-text="item.qcm_toString || item.qcm_titre"></span>
                                <span x-show="!(item.qcm_toString || item.qcm_titre)" style="color: var(--aui-text-muted);">—</span>
                            </template>
                        </td>
                        @endif

                        @if(!in_array('apprenant_id', $lockedFields ?? [], true))
                        <td
                            :class="{ 'aui-editable-cell': canInlineEdit(item, 'apprenant_id') }"
                            data-gapp-inline-field="apprenant_id"
                            :data-id="item.id"
                            @dblclick="startInlineEdit(item, 'apprenant_id')">
                            <template x-if="isInlineEditing(item.id, 'apprenant_id')">
                                <div class="flex items-center gap-1">
                                    <select class="aui-select aui-select-sm flex-1"
                                            :data-gapp-inline-input="item.id + '-apprenant_id'"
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
                            <template x-if="!isInlineEditing(item.id, 'apprenant_id')">
                                <span class="aui-badge aui-badge-neutral" x-show="(item.apprenant_toString || item.apprenant_nom)" x-text="item.apprenant_toString || item.apprenant_nom"></span>
                                <span x-show="!(item.apprenant_toString || item.apprenant_nom)" style="color: var(--aui-text-muted);">—</span>
                            </template>
                        </td>
                        @endif

                        @if(!in_array('etat_realisation_qcm_id', $lockedFields ?? [], true))
                        <td
                            :class="{ 'aui-editable-cell': canInlineEdit(item, 'etat_realisation_qcm_id') }"
                            data-gapp-inline-field="etat_realisation_qcm_id"
                            :data-id="item.id"
                            @dblclick="startInlineEdit(item, 'etat_realisation_qcm_id')">
                            <template x-if="isInlineEditing(item.id, 'etat_realisation_qcm_id')">
                                <div class="flex items-center gap-1">
                                    <select class="aui-select aui-select-sm flex-1"
                                            :data-gapp-inline-input="item.id + '-etat_realisation_qcm_id'"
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
                            <template x-if="!isInlineEditing(item.id, 'etat_realisation_qcm_id')">
                                <span class="inline-flex items-center gap-1.5"
                                      :style="item.etatRealisationQcm_color ? { borderLeft: '3px solid ' + item.etatRealisationQcm_color, paddingLeft: '0.5rem' } : {}"
                                      x-text="item.etatRealisationQcm_toString || item.etatRealisationQcm_titre || '—'"></span>
                            </template>
                        </td>
                        @endif

                        <td
                            :class="{ 'aui-editable-cell': canInlineEdit(item, 'note_obtenu') }"
                            data-gapp-inline-field="note_obtenu"
                            :data-id="item.id"
                            @dblclick="startInlineEdit(item, 'note_obtenu')">
                            <template x-if="isInlineEditing(item.id, 'note_obtenu')">
                                <div class="flex items-center gap-1">
                                    <input type="number"
                                           class="aui-input aui-input-sm flex-1"
                                           :data-gapp-inline-input="item.id + '-note_obtenu'"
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
                            <template x-if="!isInlineEditing(item.id, 'note_obtenu')">
                                @if(view()->exists('PkgQcm::realisationQcm.custom.columns.note_obtenu'))
                                    @include('PkgQcm::realisationQcm.custom.columns.note_obtenu')
                                @else
                                    <span x-text="item.note_obtenu || '—'"></span>
                                @endif
                            </template>
                        </td>

                        <td class="text-right crud-actions-cell">
                            <div class="flex items-center justify-end gap-1.5">
                                <div class="flex items-center gap-1">
                                    @section('realisationQcm-actions-secondary')
                                    @if(auth()->user()?->can('passer-qcm'))
                                    <template x-if="item.can_passer_qcm">
                                        <a :href="'{{ route('passerQcm.index', ['realisation_qcm_id' => ':id']) }}'.replace(':id', item.id)"
                                           target="_blank"
                                           rel="noopener noreferrer"
                                           title="Passer le QCM"
                                           class="aui-btn aui-btn-info aui-btn-icon-sm">
                                            <i class="fas fa-play-circle"></i>
                                        </a>
                                    </template>
                                    @endif
                                    @if(auth()->user()?->can('initQcm-realisationQcm'))
                                    <template x-if="permissions.edit && canItem('update', item.id)">
                                        <button type="button"
                                                title="Initialiser le QCM"
                                                class="aui-btn aui-btn-ghost aui-btn-icon-sm"
                                                @click="if (window.confirm('Confirmer l\'action : Initialiser le QCM ?')) { fetch('{{ route('realisationQcms.initQcm', ['id' => ':id']) }}'.replace(':id', item.id), { headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' } }).then(async (r) => { const res = await r.json().catch(() => ({})); $store.activeUi?.notify({ type: r.ok ? 'success' : 'danger', message: r.ok ? (res.message || 'Le QCM a été réinitialisé avec succès') : (res.message || 'Erreur lors de l\'exécution de l\'action.') }); if (r.ok) { fetchItems(false); } }).catch(() => $store.activeUi?.notify({ type: 'danger', message: 'Erreur lors de l\'exécution de l\'action.' })); }">
                                            <i class="fas fa-redo"></i>
                                        </button>
                                    </template>
                                    @endif
                                    @show
                                    @php
                                        if (isset($__env) && $__env instanceof \Illuminate\View\Factory) {
                                            (\Closure::bind(function () {
                                                unset($this->sections['realisationQcm-actions-secondary']);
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
                            unset($this->sections['realisationQcm-table-tbody']);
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
            unset($this->sections['realisationQcm-actions-secondary'], $this->sections['realisationQcm-table-tbody'], $this->sections['realisationQcm-table']);
        }, $__env, $__env))();
    }
@endphp
