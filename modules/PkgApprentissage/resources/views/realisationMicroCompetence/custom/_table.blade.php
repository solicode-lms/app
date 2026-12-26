@extends('PkgApprentissage::realisationMicroCompetence._table')

@section('realisationMicroCompetence-table-tbody')
<template x-if="!loading && items.length === 0">
    <tr>
        <td colspan="{{ ($isMany ?? false) ? 5 : 6 }}" class="py-10 text-center" style="color: var(--aui-text-muted);">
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
    <tr :id="'{{ $channelSlug ?? 'realisationMicroCompetence' }}-row-' + item.id" :data-id="item.id">
        <td class="text-center">
            <template x-if="permissions.edit || permissions.destroy">
                <input type="checkbox" class="aui-checkbox row-checkbox" :value="item.id" x-model.number="selectedIds">
            </template>
        </td>

        @if(!($isMany ?? false))
        <td class="max-w-md whitespace-normal"
            :class="{ 'aui-editable-cell': canInlineEdit(item, 'micro_competence_id') }"
            data-gapp-inline-field="micro_competence_id"
            :data-id="item.id"
            @dblclick="startInlineEdit(item, 'micro_competence_id')">
            <template x-if="isInlineEditing(item.id, 'micro_competence_id')">
                <div class="flex items-center gap-1">
                    <select class="aui-select aui-select-sm flex-1"
                            :data-gapp-inline-input="item.id + '-micro_competence_id'"
                            x-model="inlineEdit.value"
                            :disabled="inlineEdit.saving"
                            @change="commitInlineEdit()"
                            @keydown.escape.prevent="cancelInlineEdit()">
                        <template x-for="opt in inlineEdit.options" :key="opt.value">
                            <option :value="opt.value" x-text="opt.label" :selected="String(opt.value) === String(inlineEdit.value)"></option>
                        </template>
                    </select>
                    <button type="button" class="aui-btn aui-btn-secondary aui-btn-icon-sm" @click="cancelInlineEdit()" :disabled="inlineEdit.saving"><i class="fas fa-times"></i></button>
                </div>
            </template>
            <template x-if="!isInlineEditing(item.id, 'micro_competence_id')">
                <div class="space-y-1">
                    <div class="text-sm font-semibold">
                        <template x-if="item.lien_livrable">
                            <a :href="item.lien_livrable" target="_blank" rel="noopener" class="hover:underline" style="color: var(--aui-brand);" x-text="item.micro_label || item.microCompetence_titre || '—'"></a>
                        </template>
                        <template x-if="!item.lien_livrable">
                            <span style="color: var(--aui-text);" x-text="item.micro_label || item.microCompetence_titre || '—'"></span>
                        </template>
                    </div>
                    <div class="text-xs" style="color: var(--aui-text-muted);" x-show="item.competence_label || item.module_label">
                        <span x-text="item.competence_label"></span>
                        <template x-if="item.competence_label && item.module_label"><span> · </span></template>
                        <span x-text="item.module_label"></span>
                    </div>
                    <p class="text-xs leading-relaxed" style="color: var(--aui-text-secondary);" x-show="item.lecture_pedagogique" x-text="item.lecture_pedagogique"></p>
                    <div class="flex items-center gap-1.5 text-[11px]" style="color: var(--aui-text-muted);">
                        <i class="fas fa-user text-[10px]"></i>
                        <span>{{ __('Apprenant') }} :</span>
                        <strong style="color: var(--aui-text-secondary);" x-text="item.apprenant_label || item.apprenant_nom || '—'"></strong>
                    </div>
                </div>
            </template>
        </td>
        @endif

        <td class="min-w-[220px] whitespace-normal">
            <div class="space-y-1.5">
                <div class="flex flex-wrap items-center gap-1.5">
                    <span class="aui-badge"
                          :style="'background-color:' + (item.etat_color || '#6c757d') + '; color: #ffffff;'"
                          x-text="item.etat_nom || '—'"></span>
                    <template x-if="Number(item.bareme_non_evalue_cache || 0) > 0">
                        <span class="aui-badge aui-badge-warning aui-tabular" title="{{ __('En attente d\'évaluation') }}">
                            <i class="fas fa-hourglass-half"></i>
                            <span x-text="'À évaluer : ' + item.bareme_non_evalue_cache + ' Pts'"></span>
                        </span>
                    </template>
                </div>
                <x-ui.progression-segments />
                <div class="flex flex-wrap items-center gap-3 text-[11px]" style="color: var(--aui-text-muted);">
                    <template x-if="item.taux_rythme_cache">
                        <span class="inline-flex items-center gap-1 aui-tabular" :title="item.lecture_pedagogique || ''">
                            <i class="fas" :class="Number(item.taux_rythme_cache) < 20 ? 'fa-bed' : (Number(item.taux_rythme_cache) < 40 ? 'fa-walking' : (Number(item.taux_rythme_cache) < 60 ? 'fa-running' : (Number(item.taux_rythme_cache) < 80 ? 'fa-biking' : 'fa-rocket')))"></i>
                            <span x-text="'Rythme : ' + item.taux_rythme_cache + ' %'"></span>
                        </span>
                    </template>
                    <template x-if="item.dernier_update_human">
                        <span class="inline-flex items-center gap-1"><i class="fas fa-history text-[10px]"></i><span x-text="item.dernier_update_human"></span></span>
                    </template>
                </div>
            </div>
        </td>

        <td class="whitespace-nowrap">
            <span class="aui-badge aui-badge-info aui-tabular"
                  x-show="Number(item.bareme_cache_num || 0) > 0"
                  x-text="(item.note_cache ?? 0) + ' / ' + item.bareme_cache"></span>
            <span x-show="Number(item.bareme_cache_num || 0) <= 0" style="color: var(--aui-text-muted);">—</span>
        </td>

        <td :class="{ 'aui-editable-cell': canInlineEdit(item, 'lien_livrable') }"
            data-gapp-inline-field="lien_livrable"
            :data-id="item.id"
            @dblclick="startInlineEdit(item, 'lien_livrable')">
            <template x-if="isInlineEditing(item.id, 'lien_livrable')">
                <div class="flex items-center gap-1">
                    <input type="text" class="aui-input aui-input-sm flex-1" :data-gapp-inline-input="item.id + '-lien_livrable'" x-model="inlineEdit.value" :disabled="inlineEdit.saving" @keydown.enter.prevent="commitInlineEdit()" @keydown.escape.prevent="cancelInlineEdit()">
                    <button type="button" class="aui-btn aui-btn-primary aui-btn-icon-sm" @click="commitInlineEdit()" :disabled="inlineEdit.saving"><i class="fas fa-check"></i></button>
                    <button type="button" class="aui-btn aui-btn-secondary aui-btn-icon-sm" @click="cancelInlineEdit()" :disabled="inlineEdit.saving"><i class="fas fa-times"></i></button>
                </div>
            </template>
            <template x-if="!isInlineEditing(item.id, 'lien_livrable')">
                <template x-if="item.lien_livrable">
                    <a :href="item.lien_livrable" target="_blank" rel="noopener" class="inline-flex items-center gap-1 text-xs font-medium hover:underline" style="color: var(--aui-brand);">
                        <i class="fas fa-external-link-alt text-[10px]"></i>
                        <span>{{ __('Lien') }}</span>
                    </a>
                </template>
                <template x-if="!item.lien_livrable">
                    <span style="color: var(--aui-text-muted);">—</span>
                </template>
            </template>
        </td>

        <td class="text-right crud-actions-cell">
            <div class="flex items-center justify-end gap-1">
                <template x-if="permissions.edit && canItem('update', item.id)">
                    <a :href="urls.index + '?modal=edit&id=' + item.id" @click.prevent="openEdit(item)" class="aui-btn aui-btn-soft aui-btn-icon-sm" title="{{ __('Core::msg.edit') }}"><i class="fas fa-pen"></i></a>
                </template>
                <template x-if="permissions.show && canItem('view', item.id)">
                    <a :href="urls.show.replace(':id', item.id)" @click.prevent="openShow(item)" class="aui-btn aui-btn-ghost aui-btn-icon-sm" title="{{ __('Core::msg.show') }}"><i class="fas fa-eye"></i></a>
                </template>
                <template x-if="permissions.destroy && canItem('delete', item.id)">
                    <button type="button" @click="deleteItem(item)" class="aui-btn aui-btn-danger-soft aui-btn-icon-sm" title="{{ __('Core::msg.delete') }}"><i class="fas fa-trash-alt"></i></button>
                </template>
            </div>
        </td>
    </tr>
</template>
@endsection
