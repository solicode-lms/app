@extends('PkgRealisationProjets::livrablesRealisation._table')

@section('livrablesRealisation-table-tbody')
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
    <tr :id="'{{ $channelSlug }}-row-' + item.id" :data-id="item.id">
        <td class="text-center">
            <template x-if="permissions.edit || permissions.destroy">
                <input type="checkbox" class="aui-checkbox row-checkbox" :value="item.id" x-model.number="selectedIds">
            </template>
        </td>

        <td :class="{ 'aui-editable-cell': canInlineEdit(item, 'livrable_id') }"
            data-gapp-inline-field="livrable_id"
            :data-id="item.id"
            @dblclick="startInlineEdit(item, 'livrable_id')">
            <template x-if="isInlineEditing(item.id, 'livrable_id')">
                <div class="flex items-center gap-1">
                    <select class="aui-select aui-select-sm min-w-0 flex-1"
                            :data-gapp-inline-input="item.id + '-livrable_id'"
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
            <template x-if="!isInlineEditing(item.id, 'livrable_id')">
                <span class="font-medium" style="color: var(--aui-text);" x-text="item.livrable_titre || '—'"></span>
            </template>
        </td>

        <td class="max-w-[240px] whitespace-normal"
            :class="{ 'aui-editable-cell': canInlineEdit(item, 'lien') }"
            data-gapp-inline-field="lien"
            :data-id="item.id"
            @dblclick="startInlineEdit(item, 'lien')">
            <template x-if="isInlineEditing(item.id, 'lien')">
                <div class="flex items-center gap-1">
                    <input type="text"
                           class="aui-input aui-input-sm min-w-0 flex-1"
                           :data-gapp-inline-input="item.id + '-lien'"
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
            <template x-if="!isInlineEditing(item.id, 'lien')">
                <div class="inline-flex flex-wrap items-center gap-1.5">
                    <template x-if="item.lien">
                        <a :href="item.lien" target="_blank" rel="noopener" class="aui-btn aui-btn-ghost aui-btn-icon-sm" :title="item.lien">
                            <i class="fas fa-link"></i>
                        </a>
                    </template>
                    <template x-if="item.github_dev_url">
                        <a :href="item.github_dev_url"
                           target="_blank"
                           rel="noopener"
                           class="aui-btn aui-btn-secondary aui-btn-xs"
                           title="Ouvrir le code dans l'éditeur web VS Code (.dev)">
                            <i class="fas fa-code"></i>
                            <span>.dev</span>
                        </a>
                    </template>
                    <template x-if="!item.lien">
                        <span style="color: var(--aui-text-muted);">—</span>
                    </template>
                </div>
            </template>
        </td>

        <td class="max-w-[240px] whitespace-normal"
            :class="{ 'aui-editable-cell': canInlineEdit(item, 'titre') }"
            data-gapp-inline-field="titre"
            :data-id="item.id"
            @dblclick="startInlineEdit(item, 'titre')">
            <template x-if="isInlineEditing(item.id, 'titre')">
                <div class="flex items-center gap-1">
                    <input type="text"
                           class="aui-input aui-input-sm min-w-0 flex-1"
                           :data-gapp-inline-input="item.id + '-titre'"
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
            <template x-if="!isInlineEditing(item.id, 'titre')">
                <span x-text="item.titre || '—'"></span>
            </template>
        </td>

        <td class="text-right crud-actions-cell">
            <div class="crud-actions-wrapper flex items-center justify-end gap-1.5">
                <div class="actions-secondary-group flex items-center gap-1"></div>
                <div class="actions-main-group flex items-center gap-1">
                    <template x-if="permissions.edit && canItem('update', item.id)">
                        <a :href="urls.index + '?modal=edit&id=' + item.id"
                           @click.prevent="openEdit(item)"
                           class="aui-btn aui-btn-soft aui-btn-icon-sm btn-action-main"
                           title="{{ __('Core::msg.edit') }}">
                            <i class="fas fa-pen"></i>
                        </a>
                    </template>
                    <template x-if="permissions.show && canItem('view', item.id)">
                        <a :href="urls.show.replace(':id', item.id)"
                           @click.prevent="openShow(item)"
                           class="aui-btn aui-btn-ghost aui-btn-icon-sm btn-action-main"
                           title="{{ __('Core::msg.show') }}">
                            <i class="fas fa-eye"></i>
                        </a>
                    </template>
                    <template x-if="permissions.destroy && canItem('delete', item.id)">
                        <button type="button"
                                @click="deleteItem(item)"
                                class="aui-btn aui-btn-danger-soft aui-btn-icon-sm btn-action-delete"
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
