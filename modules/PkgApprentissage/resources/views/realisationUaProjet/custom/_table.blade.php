@extends('PkgApprentissage::realisationUaProjet._table')

@section('realisationUaProjet-table-tbody')
<template x-if="!loading && items.length === 0">
    <tr>
        <td colspan="{{ ($isMany ?? false) ? 4 : 5 }}" class="py-10 text-center" style="color: var(--aui-text-muted);">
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
    <tr :id="'{{ $channelSlug ?? 'realisationUaProjet' }}-row-' + item.id" :data-id="item.id">
        <td class="text-center">
            <template x-if="permissions.edit || permissions.destroy">
                <input type="checkbox" class="aui-checkbox row-checkbox" :value="item.id" x-model.number="selectedIds">
            </template>
        </td>

        @if(!($isMany ?? false))
        <td class="max-w-lg whitespace-normal">
            <div class="space-y-2.5 text-xs">
                <div>
                    <div class="text-sm font-semibold" style="color: var(--aui-text);" x-text="item.ua_label || '—'"></div>
                    <div class="mt-1 space-y-0.5" style="color: var(--aui-text-muted);">
                        <div><strong>{{ __('Apprenant') }} :</strong> <span x-text="item.apprenant_label || '—'"></span></div>
                        <div><strong>{{ __('Projet') }} :</strong> <span x-text="item.projet_label || '—'"></span></div>
                        <div><strong>{{ __('Formateur') }} :</strong> <span x-text="item.formateur_label || '—'"></span></div>
                        <div><strong>{{ __('Tâche') }} :</strong> <span x-text="item.tache_titre || '—'"></span></div>
                        <div>
                            <strong>{{ __('État') }} :</strong>
                            <span class="aui-badge" :style="'background-color:' + (item.tache_etat_color || '#6c757d') + '; color:#fff;'" x-text="item.tache_etat_nom || '—'"></span>
                        </div>
                    </div>
                </div>

                <template x-if="item.remarque_html">
                    <div class="rounded-md border px-2.5 py-2" style="background-color: var(--aui-status-info-soft); border-color: var(--aui-status-info-border); color: var(--aui-status-info-text);" x-html="item.remarque_html"></div>
                </template>

                <template x-if="item.prototype_summary">
                    <div class="rounded-md border p-2.5 space-y-1.5" style="background-color: var(--aui-surface-subtle); border-color: var(--aui-border);">
                        <div class="flex flex-wrap items-center justify-between gap-2">
                            <strong style="color: var(--aui-text);" x-text="item.prototype_summary.titre"></strong>
                            <span class="aui-badge" :style="'background-color:' + item.prototype_summary.etat_color + '; color:#fff;'" x-text="item.prototype_summary.etat_nom"></span>
                        </div>
                        <div class="flex flex-wrap items-center gap-3 aui-tabular">
                            <span>{{ __('Note prototype') }} : <strong x-text="item.prototype_summary.note_fmt + ' / ' + item.prototype_summary.bareme"></strong></span>
                            <span>{{ __('Proposition Projet') }} : <strong style="color: var(--aui-brand);" x-text="item.prototype_summary.proposition_note_fmt + ' / ' + item.prototype_summary.proposition_bareme"></strong></span>
                            <template x-if="item.prototype_summary.is_live_coding">
                                <span class="aui-badge aui-badge-info"><i class="fas fa-code"></i> Live coding</span>
                            </template>
                        </div>
                    </div>
                </template>

                <template x-if="(item.chapitres_list || []).length > 0">
                    <div class="space-y-1 border-t pt-2" style="border-color: var(--aui-border);">
                        <template x-for="rc in item.chapitres_list" :key="'rc-' + rc.id">
                            <div class="flex items-center justify-between gap-2">
                                <span class="truncate" style="color: var(--aui-text-secondary);" x-text="rc.titre"></span>
                                <span class="aui-badge shrink-0" :style="'background-color:' + rc.etat_color + '; color:#fff;'" x-text="rc.etat_nom"></span>
                            </div>
                        </template>
                    </div>
                </template>

                <template x-if="(item.projet_taches_list || []).length > 0">
                    <div class="space-y-1 border-t pt-2" style="border-color: var(--aui-border);">
                        <template x-for="pt in item.projet_taches_list" :key="'pt-' + pt.id">
                            <div class="flex items-center justify-between gap-2">
                                <span class="truncate" style="color: var(--aui-text-secondary);" x-text="pt.titre"></span>
                                <span class="aui-badge shrink-0" :style="'background-color:' + pt.etat_color + '; color:#fff;'" x-text="pt.etat_nom"></span>
                            </div>
                        </template>
                    </div>
                </template>
            </div>
        </td>
        @endif

        <td class="whitespace-nowrap"
            :class="{ 'aui-editable-cell': canInlineEdit(item, 'note') }"
            data-gapp-inline-field="note"
            :data-id="item.id"
            @dblclick="startInlineEdit(item, 'note')">
            <template x-if="isInlineEditing(item.id, 'note')">
                <div class="flex items-center gap-1">
                    <input type="number"
                           step="0.25"
                           min="0"
                           :max="item.bareme_num > 0 ? item.bareme_num : ''"
                           class="aui-input aui-input-sm aui-tabular w-24"
                           :data-gapp-inline-input="item.id + '-note'"
                           x-model="inlineEdit.value"
                           :disabled="inlineEdit.saving"
                           @keydown.enter.prevent="commitInlineEdit()"
                           @keydown.escape.prevent="cancelInlineEdit()">
                    <button type="button" class="aui-btn aui-btn-primary aui-btn-icon-sm" @click="commitInlineEdit()" :disabled="inlineEdit.saving"><i class="fas fa-check"></i></button>
                    <button type="button" class="aui-btn aui-btn-secondary aui-btn-icon-sm" @click="cancelInlineEdit()" :disabled="inlineEdit.saving"><i class="fas fa-times"></i></button>
                </div>
            </template>
            <template x-if="!isInlineEditing(item.id, 'note')">
                <div class="space-y-1">
                    <template x-if="item.bareme_num > 0">
                        <span class="aui-badge aui-badge-soft aui-tabular font-semibold"
                              x-text="(item.note_fmt ?? '—') + ' / ' + item.bareme_num"></span>
                    </template>
                    <template x-if="item.bareme_num <= 0">
                        <span style="color: var(--aui-text-muted);">—</span>
                    </template>
                </div>
            </template>
        </td>

        <td class="max-w-sm whitespace-normal text-xs">
            <template x-if="item.criteres_html">
                <div class="space-y-1 leading-relaxed" style="color: var(--aui-text-secondary);" x-html="item.criteres_html"></div>
            </template>
            <template x-if="!item.criteres_html">
                <em style="color: var(--aui-text-muted);">{{ __('Aucun critère défini pour ce projet.') }}</em>
            </template>
            <template x-if="(item.livrables_realises || []).length > 0">
                <div class="mt-2 border-t pt-2 space-y-1" style="border-color: var(--aui-border);">
                    <div class="font-medium" style="color: var(--aui-text-muted);"><i class="fas fa-file-alt mr-1"></i>{{ __('Livrables soumis :') }}</div>
                    <template x-for="liv in item.livrables_realises" :key="'liv-' + liv.id">
                        <div class="truncate">
                            <template x-if="liv.lien">
                                <a :href="liv.lien" target="_blank" rel="noopener" class="hover:underline" style="color: var(--aui-brand);" x-text="liv.titre"></a>
                            </template>
                            <template x-if="!liv.lien">
                                <span x-text="liv.titre"></span>
                            </template>
                        </div>
                    </template>
                </div>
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
