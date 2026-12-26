@extends('PkgQcm::realisationQcm._table')

@section('realisationQcm-table-tbody')
<template x-if="!loading && items.length === 0">
    <tr>
        <td colspan="{{ ($isMany ?? false) ? 3 : 6 }}" class="py-10 text-center" style="color: var(--aui-text-muted);">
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
    <tr :id="'{{ $channelSlug ?? 'realisationQcm' }}-row-' + item.id" :data-id="item.id">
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

        @if(!($isMany ?? false))
        <td :class="{ 'aui-editable-cell': canInlineEdit(item, 'qcm_id') }"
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
                    <button type="button" class="aui-btn aui-btn-secondary aui-btn-icon-sm" @click="cancelInlineEdit()" :disabled="inlineEdit.saving">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
            </template>
            <template x-if="!isInlineEditing(item.id, 'qcm_id')">
                <span class="aui-badge aui-badge-neutral" x-show="item.qcm_titre" x-text="item.qcm_titre"></span>
                <span x-show="!item.qcm_titre" style="color: var(--aui-text-muted);">—</span>
            </template>
        </td>

        <td :class="{ 'aui-editable-cell': canInlineEdit(item, 'apprenant_id') }"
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
                    <button type="button" class="aui-btn aui-btn-secondary aui-btn-icon-sm" @click="cancelInlineEdit()" :disabled="inlineEdit.saving">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
            </template>
            <template x-if="!isInlineEditing(item.id, 'apprenant_id')">
                <span class="aui-badge aui-badge-neutral" x-show="item.apprenant_nom_complet || item.apprenant_nom" x-text="item.apprenant_nom_complet || item.apprenant_nom"></span>
                <span x-show="!item.apprenant_nom_complet && !item.apprenant_nom" style="color: var(--aui-text-muted);">—</span>
            </template>
        </td>

        <td :class="{ 'aui-editable-cell': canInlineEdit(item, 'etat_realisation_qcm_id') }"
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
                    <button type="button" class="aui-btn aui-btn-secondary aui-btn-icon-sm" @click="cancelInlineEdit()" :disabled="inlineEdit.saving">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
            </template>
            <template x-if="!isInlineEditing(item.id, 'etat_realisation_qcm_id')">
                <span class="inline-flex items-center gap-1.5"
                      :style="item.etatRealisationQcm_color ? { borderLeft: '3px solid ' + item.etatRealisationQcm_color, paddingLeft: '0.5rem' } : {}"
                      x-text="item.etatRealisationQcm_titre || '—'"></span>
            </template>
        </td>
        @endif

        <td :class="{ 'aui-editable-cell': canInlineEdit(item, 'note_obtenu') }"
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
                    <button type="button" class="aui-btn aui-btn-primary aui-btn-icon-sm" @click="commitInlineEdit()" :disabled="inlineEdit.saving" title="{{ __('Core::msg.save') }}">
                        <i class="fas fa-check"></i>
                    </button>
                    <button type="button" class="aui-btn aui-btn-secondary aui-btn-icon-sm" @click="cancelInlineEdit()" :disabled="inlineEdit.saving" title="{{ __('Core::msg.cancel') }}">
                        <i class="fas fa-times"></i>
                    </button>
                </div>
            </template>
            <template x-if="!isInlineEditing(item.id, 'note_obtenu')">
                <div class="space-y-1.5">
                    <template x-if="item.note_obtenu !== null && item.note_obtenu !== undefined && item.note_obtenu !== ''">
                        <div class="flex flex-wrap items-baseline gap-1.5 aui-tabular">
                            <span class="text-sm font-bold"
                                  :style="Number(item.note_bareme || 0) > 0
                                      ? ((Number(item.note_obtenu) / Number(item.note_bareme)) * 100 >= 50
                                          ? 'color: var(--aui-status-success-text);'
                                          : 'color: var(--aui-status-danger-text);')
                                      : 'color: var(--aui-text);'"
                                  x-text="Number(item.note_obtenu).toFixed(2)"></span>
                            <template x-if="Number(item.note_bareme || 0) > 0">
                                <span class="text-xs" style="color: var(--aui-text-muted);" x-text="'/ ' + Number(item.note_bareme).toFixed(0)"></span>
                            </template>
                            <template x-if="Number(item.note_bareme || 0) <= 0">
                                <span class="aui-badge aui-badge-neutral text-[10px]">{{ __('Historique') }}</span>
                            </template>
                        </div>
                    </template>
                    <template x-if="item.note_obtenu === null || item.note_obtenu === undefined || item.note_obtenu === ''">
                        <span style="color: var(--aui-text-muted);">—</span>
                    </template>

                    <template x-if="item.auto_note_details">
                        <div class="min-w-[160px] rounded-md border p-1.5 text-[11px]"
                             style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                            <div class="mb-1 flex items-center gap-1" style="color: var(--aui-text-muted);">
                                <i class="fas fa-magic text-[10px]"></i>
                                <span>{{ __('Auto-calcul actif') }}</span>
                            </div>
                            <template x-if="item.auto_note_details.prototype">
                                <div class="flex items-center justify-between gap-2 aui-tabular" :title="item.auto_note_details.prototype.titre">
                                    <span style="color: var(--aui-text-secondary);">{{ __('Prototype :') }}</span>
                                    <span class="font-semibold"
                                          :style="item.auto_note_details.prototype.note === null
                                              ? 'color: var(--aui-text-muted);'
                                              : (Number(item.auto_note_details.prototype.note) >= Number(item.auto_note_details.prototype.bareme || 20) / 2
                                                  ? 'color: var(--aui-status-success-text);'
                                                  : 'color: var(--aui-status-danger-text);')"
                                          x-text="(item.auto_note_details.prototype.note ?? '-') + ' / ' + (item.auto_note_details.prototype.bareme ?? 20)"></span>
                                </div>
                            </template>
                            <template x-if="item.auto_note_details.projet">
                                <div class="mt-1 flex items-center justify-between gap-2 border-t pt-1 aui-tabular"
                                     style="border-color: var(--aui-border);"
                                     :title="item.auto_note_details.projet.titre">
                                    <span style="color: var(--aui-text-secondary);">{{ __('Projet :') }}</span>
                                    <span class="font-semibold"
                                          :style="item.auto_note_details.projet.note === null
                                              ? 'color: var(--aui-text-muted);'
                                              : (Number(item.auto_note_details.projet.note) >= Number(item.auto_note_details.projet.bareme || 20) / 2
                                                  ? 'color: var(--aui-status-success-text);'
                                                  : 'color: var(--aui-status-danger-text);')"
                                          x-text="(item.auto_note_details.projet.note ?? '-') + ' / ' + (item.auto_note_details.projet.bareme ?? 20)"></span>
                                </div>
                            </template>
                        </div>
                    </template>
                </div>
            </template>
        </td>

        <td class="text-right crud-actions-cell">
            <div class="flex items-center justify-end gap-1.5">
                <div class="flex items-center gap-1">
                    @if(auth()->user()?->can('passer-qcm'))
                        <template x-if="item.can_passer_qcm">
                            <a :href="'{{ route('passerQcm.index', ['realisation_qcm_id' => ':id']) }}'.replace(':id', item.id)"
                               target="_blank"
                               rel="noopener noreferrer"
                               class="aui-btn aui-btn-info aui-btn-icon-sm"
                               title="{{ __('Passer le QCM') }}">
                                <i class="fas fa-play-circle"></i>
                            </a>
                        </template>
                    @endif

                    @if(auth()->user()?->can('initQcm-realisationQcm'))
                        <template x-if="permissions.edit && canItem('update', item.id)">
                            <button type="button"
                                    class="aui-btn aui-btn-ghost aui-btn-icon-sm"
                                    title="{{ __('Initialiser le QCM') }}"
                                    @click="
                                        if (!window.confirm('Réinitialiser ce QCM et effacer ses réponses ?')) return;
                                        fetch('{{ route('realisationQcms.initQcm', ['id' => ':id']) }}'.replace(':id', item.id), {
                                            headers: { 'X-Requested-With': 'XMLHttpRequest', 'Accept': 'application/json' }
                                        })
                                        .then(r => r.json())
                                        .then(res => {
                                            $store.activeUi?.notify({ type: 'success', message: res.message || 'Le QCM a été réinitialisé avec succès.' });
                                            fetchItems(false);
                                        })
                                        .catch(() => $store.activeUi?.notify({ type: 'danger', message: 'Impossible de réinitialiser ce QCM.' }));
                                    ">
                                <i class="fas fa-redo"></i>
                            </button>
                        </template>
                    @endif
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
@endsection
