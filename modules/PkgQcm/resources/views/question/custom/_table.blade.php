@extends('PkgQcm::question._table')

@section('question-table-tbody')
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
    <tr :id="'{{ $channelSlug ?? 'question' }}-row-' + item.id" data-gapp-drag-item :data-id="item.id" :class="dragRowClass(item)" @dragover="dragOverOrdre($event, item)" @drop="dropOrdre($event, item)">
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

        <td>
            <div class="sortable-button inline-flex items-center gap-1.5"
                 :class="{ 'is-draggable': canDragOrdre(item) }"
                 :draggable="canDragOrdre(item)"
                 @dragstart="dragStartOrdre($event, item)"
                 @dragend="dragEndOrdre()">
                <span class="aui-drag-handle" :title="item.ordre">
                    <i class="fas fa-grip-vertical text-xs"></i>
                </span>
                <span class="aui-tabular text-xs font-medium" x-text="item.ordre ?? '—'"></span>
            </div>
        </td>

        <td class="max-w-xs whitespace-normal"
            :class="{ 'aui-editable-cell': canInlineEdit(item, 'enonce') }"
            data-gapp-inline-field="enonce"
            :data-id="item.id"
            @dblclick="startInlineEdit(item, 'enonce')">
            <template x-if="isInlineEditing(item.id, 'enonce')">
                <div class="flex items-center gap-1">
                    <input type="text"
                           class="aui-input aui-input-sm flex-1"
                           :data-gapp-inline-input="item.id + '-enonce'"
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
            <template x-if="!isInlineEditing(item.id, 'enonce')">
                <span class="font-medium" style="color: var(--aui-text);" x-text="item.enonce || '—'"></span>
            </template>
        </td>

        <td>
            <div class="flex flex-wrap items-center gap-1.5">
                <span class="aui-badge aui-badge-neutral" x-text="item.type_label || item.type || '—'"></span>
                <span class="aui-badge aui-badge-info aui-tabular"
                      x-text="(item.proposition_reponses_count ?? 0) + ' ' + ((item.proposition_reponses_count ?? 0) > 1 ? 'propositions' : 'proposition')"></span>
            </div>
        </td>

        @if(!($isMany ?? false))
        <td
            :class="{ 'aui-editable-cell': canInlineEdit(item, 'unite_apprentissage_id') }"
            data-gapp-inline-field="unite_apprentissage_id"
            :data-id="item.id"
            @dblclick="startInlineEdit(item, 'unite_apprentissage_id')">
            <template x-if="isInlineEditing(item.id, 'unite_apprentissage_id')">
                <div class="flex items-center gap-1">
                    <select class="aui-select aui-select-sm flex-1"
                            :data-gapp-inline-input="item.id + '-unite_apprentissage_id'"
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
            <template x-if="!isInlineEditing(item.id, 'unite_apprentissage_id')">
                <span class="aui-badge aui-badge-neutral" x-show="item.uniteApprentissage_code" x-text="item.uniteApprentissage_code"></span>
                <span x-show="!item.uniteApprentissage_code" style="color: var(--aui-text-muted);">—</span>
            </template>
        </td>
        @endif

        <td class="text-right crud-actions-cell">
            <div class="flex items-center justify-end gap-1.5">
                <div class="flex items-center gap-1">
                    @section('question-actions-secondary')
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
