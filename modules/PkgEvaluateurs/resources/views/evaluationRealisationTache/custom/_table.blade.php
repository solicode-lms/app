@extends('PkgEvaluateurs::evaluationRealisationTache._table')

@section('evaluationRealisationTache-table-tbody')
<template x-if="!loading && items.length === 0">
    <tr>
        <td colspan="{{ ($isMany ?? false) ? 4 : 5 }}" class="py-10 text-center" style="color: var(--aui-text-muted);">
            <i class="fas fa-clipboard-check mb-2 block text-xl opacity-60"></i>
            <span class="text-sm">{{ __('Aucune évaluation de tâche trouvée.') }}</span>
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
    <tr :id="'{{ $channelSlug ?? 'evaluationRealisationTache' }}-row-' + item.id" :data-id="item.id">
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
        <td class="max-w-md whitespace-normal">
            <div class="space-y-1">
                <div class="text-sm font-semibold" style="color: var(--aui-text);" x-text="item.tache_titre || ('#' + (item.realisationTache_id || item.id))"></div>
                <p class="line-clamp-2 text-xs leading-relaxed"
                   style="color: var(--aui-text-secondary);"
                   x-show="item.tache_description"
                   x-text="item.tache_description"></p>
                <div class="flex items-center gap-1.5 text-[11px]" style="color: var(--aui-text-muted);" x-show="item.evaluateur_label">
                    <i class="fas fa-user-check text-[10px]"></i>
                    <span>{{ __('Évaluateur') }} :</span>
                    <strong style="color: var(--aui-text-secondary);" x-text="item.evaluateur_label"></strong>
                </div>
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
                           :max="item.max_note ?? ''"
                           class="aui-input aui-input-sm aui-tabular w-24"
                           :data-gapp-inline-input="item.id + '-note'"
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
            <template x-if="!isInlineEditing(item.id, 'note')">
                <div class="inline-flex items-baseline gap-1 aui-tabular">
                    <span class="text-sm font-semibold" style="color: var(--aui-text);" x-text="item.note_fmt ?? '—'"></span>
                    <template x-if="item.bareme_fmt !== null && item.bareme_fmt !== undefined">
                        <span class="text-xs" style="color: var(--aui-text-muted);" x-text="'/ ' + item.bareme_fmt"></span>
                    </template>
                </div>
            </template>
        </td>

        <td class="max-w-xs whitespace-normal">
            <template x-if="(item.livrables_realises || []).length === 0 && (item.livrables_manquants || []).length === 0">
                <span class="text-xs" style="color: var(--aui-text-muted);">{{ __('Aucun livrable attendu.') }}</span>
            </template>
            <ul class="space-y-1 text-xs" x-show="(item.livrables_realises || []).length > 0 || (item.livrables_manquants || []).length > 0">
                <template x-for="liv in (item.livrables_realises || [])" :key="'r-' + liv.id">
                    <li class="truncate">
                        <template x-if="liv.lien">
                            <a :href="liv.lien" target="_blank" rel="noopener"
                               class="inline-flex items-center gap-1.5 font-medium hover:underline"
                               style="color: var(--aui-brand);">
                                <i :class="liv.icon"></i>
                                <span x-text="liv.titre"></span>
                            </a>
                        </template>
                        <template x-if="!liv.lien">
                            <span class="inline-flex items-center gap-1.5" style="color: var(--aui-text);">
                                <i :class="liv.icon"></i>
                                <span x-text="liv.titre"></span>
                            </span>
                        </template>
                        <span class="block pl-5 text-[11px]" style="color: var(--aui-text-muted);" x-show="liv.sous_titre" x-text="'— ' + liv.sous_titre"></span>
                    </li>
                </template>
                <template x-for="liv in (item.livrables_manquants || [])" :key="'m-' + liv.id">
                    <li class="truncate" style="color: var(--aui-status-danger-text);">
                        <span class="inline-flex items-center gap-1.5">
                            <i :class="liv.icon"></i>
                            <span x-text="liv.titre"></span>
                        </span>
                        <span class="block pl-5 text-[11px]" style="color: var(--aui-text-muted);">— {{ __('Livrable non soumis') }}</span>
                    </li>
                </template>
            </ul>
        </td>

        <td class="text-right crud-actions-cell">
            <div class="flex items-center justify-end gap-1">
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
        </td>
    </tr>
</template>
@endsection
