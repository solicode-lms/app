@extends('PkgEvaluateurs::evaluationRealisationProjet._table')

@section('evaluationRealisationProjet-table-tbody')
<template x-if="!loading && items.length === 0">
    <tr>
        <td colspan="{{ ($isMany ?? false) ? 5 : 7 }}" class="py-10 text-center" style="color: var(--aui-text-muted);">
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
    <tr :id="'{{ $channelSlug ?? 'evaluationRealisationProjet' }}-row-' + item.id" :data-id="item.id">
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
                <span class="aui-badge aui-badge-neutral"
                      x-show="item.realisationProjet_label || item.realisationProjet_id"
                      x-text="item.realisationProjet_label || item.realisationProjet_id"></span>
                <span x-show="!item.realisationProjet_label && !item.realisationProjet_id" style="color: var(--aui-text-muted);">—</span>
            </template>
        </td>

        <td class="max-w-xs whitespace-normal">
            <span class="font-medium" style="color: var(--aui-text);" x-text="item.nomApprenant || '—'"></span>
        </td>

        @if(!($isMany ?? false))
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
                <span class="aui-badge aui-badge-neutral"
                      x-show="item.evaluateur_label || item.evaluateur_nom"
                      x-text="item.evaluateur_label || item.evaluateur_nom"></span>
                <span x-show="!item.evaluateur_label && !item.evaluateur_nom" style="color: var(--aui-text-muted);">—</span>
            </template>
        </td>
        @endif

        @if(!($isMany ?? false))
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
                <span class="inline-flex items-center gap-1.5 text-xs font-medium"
                      :style="item.etatEvaluationProjet_color ? { borderLeft: '3px solid ' + item.etatEvaluationProjet_color, paddingLeft: '0.5rem' } : {}"
                      x-text="item.etatEvaluationProjet_code || '—'"></span>
            </template>
        </td>
        @endif

        <td class="align-middle">
            <div class="flex flex-col items-start gap-0.5 aui-tabular">
                <template x-if="item.note_fmt !== null && item.note_fmt !== undefined">
                    <span class="font-semibold text-sm" style="color: var(--aui-text);">
                        <span x-text="item.note_fmt"></span>
                        <template x-if="item.bareme_note_fmt !== null && item.bareme_note_fmt !== undefined">
                            <span style="color: var(--aui-text-muted);"> / <span x-text="item.bareme_note_fmt"></span></span>
                        </template>
                    </span>
                </template>
                <template x-if="item.projet_note_moyenne_fmt !== null && item.projet_note_moyenne_fmt !== undefined">
                    <span class="text-xs" style="color: var(--aui-text-muted);">
                        {{ __('Moyenne :') }}
                        <span x-text="item.projet_note_moyenne_fmt"></span><template x-if="item.projet_bareme_note_fmt !== null && item.projet_bareme_note_fmt !== undefined"><span> / <span x-text="item.projet_bareme_note_fmt"></span></span></template>
                    </span>
                </template>
                <template x-if="(item.note_fmt === null || item.note_fmt === undefined) && (item.projet_note_moyenne_fmt === null || item.projet_note_moyenne_fmt === undefined)">
                    <span style="color: var(--aui-text-muted);">—</span>
                </template>
            </div>
        </td>

        <td class="text-right crud-actions-cell">
            <div class="flex items-center justify-end gap-1.5">
                <div class="flex items-center gap-1">
                    @section('evaluationRealisationProjet-actions-secondary')
                    @show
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
