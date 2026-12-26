@extends('PkgApprentissage::realisationChapitre._table')

@section('realisationChapitre-table-tbody')
<template x-if="!loading && items.length === 0">
    <tr>
        <td colspan="5" class="py-10 text-center" style="color: var(--aui-text-muted);">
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
    <tr :id="'{{ $channelSlug ?? 'realisationChapitre' }}-row-' + item.id" :data-id="item.id">
        <td class="text-center">
            <template x-if="permissions.edit || permissions.destroy">
                <input type="checkbox" class="aui-checkbox row-checkbox" :value="item.id" x-model.number="selectedIds">
            </template>
        </td>

        <td class="max-w-md whitespace-normal">
            <div class="space-y-0.5">
                <div class="text-sm font-semibold">
                    <template x-if="item.chapitre_lien">
                        <a :href="item.chapitre_lien" target="_blank" rel="noopener" class="hover:underline" style="color: var(--aui-brand);" x-text="item.chapitre_label || '—'"></a>
                    </template>
                    <template x-if="!item.chapitre_lien">
                        <span style="color: var(--aui-text);" x-text="item.chapitre_label || '—'"></span>
                    </template>
                </div>
                <div class="text-xs" style="color: var(--aui-text-muted);">
                    <strong style="color: var(--aui-text-secondary);">{{ __("Unité d'apprentissage") }} :</strong>
                    <span x-text="item.ua_nom || '—'"></span>
                </div>
                <div class="text-xs" style="color: var(--aui-text-muted);" x-show="item.micro_titre">
                    <strong style="color: var(--aui-text-secondary);">{{ __('Autoformation') }} :</strong>
                    <span x-text="item.micro_titre"></span>
                </div>
                <div class="text-xs" style="color: var(--aui-text-muted);" x-show="item.projet_label">
                    <strong style="color: var(--aui-text-secondary);">{{ __('Projet') }} :</strong>
                    <span x-text="item.projet_label"></span>
                </div>
            </div>
        </td>

        <td :class="{ 'aui-editable-cell': canInlineEdit(item, 'etat_realisation_chapitre_id') }"
            data-gapp-inline-field="etat_realisation_chapitre_id"
            :data-id="item.id"
            @dblclick="startInlineEdit(item, 'etat_realisation_chapitre_id')">
            <template x-if="isInlineEditing(item.id, 'etat_realisation_chapitre_id')">
                <div class="flex items-center gap-1">
                    <select class="aui-select aui-select-sm flex-1"
                            :data-gapp-inline-input="item.id + '-etat_realisation_chapitre_id'"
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
            <template x-if="!isInlineEditing(item.id, 'etat_realisation_chapitre_id')">
                <span class="aui-badge"
                      :style="'background-color:' + (item.etat_color || '#6c757d') + '; color: #ffffff;'"
                      x-text="item.etat_nom || '—'"></span>
            </template>
        </td>

        <td>
            <span class="text-xs" style="color: var(--aui-text-secondary);" x-text="item.apprenant || item.apprenant_label || '—'"></span>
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
