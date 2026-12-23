@extends('PkgRealisationProjets::livrablesRealisation._table')

@section('livrablesRealisation-table-tbody')
<template x-if="!loading && items.length === 0">
    <tr>
        <td colspan="5" class="text-center py-4 text-muted">
            <i class="fas fa-inbox fa-lg d-block mb-2"></i>
            <span>{{ __('Aucun enregistrement trouvé.') }}</span>
            <template x-if="hasActiveFilters">
                <div class="mt-2">
                    <button type="button" class="btn btn-xs btn-outline-info" @click="resetFilters()">
                        <i class="fas fa-undo mr-1"></i>{{ __('Réinitialiser les filtres') }}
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
                    class="row-checkbox"
                    :value="item.id"
                    x-model.number="selectedIds"
                >
            </template>
        </td>

        <td
            :class="{ 'editable-cell': canInlineEdit(item, 'livrable_id') }"
            data-gapp-inline-field="livrable_id"
            :data-id="item.id"
            @dblclick="startInlineEdit(item, 'livrable_id')">
            <template x-if="isInlineEditing(item.id, 'livrable_id')">
                <div class="input-group input-group-sm">
                    <select class="form-control form-control-sm"
                            :data-gapp-inline-input="item.id + '-livrable_id'"
                            x-model="inlineEdit.value"
                            :disabled="inlineEdit.saving"
                            @change="commitInlineEdit()"
                            @keydown.escape.prevent="cancelInlineEdit()">
                        <template x-for="opt in inlineEdit.options" :key="opt.value">
                            <option :value="opt.value" x-text="opt.label" :selected="String(opt.value) === String(inlineEdit.value)"></option>
                        </template>
                    </select>
                    <div class="input-group-append">
                        <button type="button" class="btn btn-default" @click="cancelInlineEdit()" :disabled="inlineEdit.saving">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                </div>
            </template>
            <template x-if="!isInlineEditing(item.id, 'livrable_id')">
                <span x-text="item.livrable_titre || '—'"></span>
            </template>
        </td>

        <td style="white-space: normal; max-width: 240px;"
            :class="{ 'editable-cell': canInlineEdit(item, 'lien') }"
            data-gapp-inline-field="lien"
            :data-id="item.id"
            @dblclick="startInlineEdit(item, 'lien')">
            <template x-if="isInlineEditing(item.id, 'lien')">
                <div class="input-group input-group-sm">
                    <input type="text"
                           class="form-control form-control-sm"
                           :data-gapp-inline-input="item.id + '-lien'"
                           x-model="inlineEdit.value"
                           :disabled="inlineEdit.saving"
                           @keydown.enter.prevent="commitInlineEdit()"
                           @keydown.escape.prevent="cancelInlineEdit()">
                    <div class="input-group-append">
                        <button type="button" class="btn btn-info" @click="commitInlineEdit()" :disabled="inlineEdit.saving" title="{{ __('Core::msg.save') }}">
                            <i class="fas fa-check"></i>
                        </button>
                        <button type="button" class="btn btn-default" @click="cancelInlineEdit()" :disabled="inlineEdit.saving" title="{{ __('Core::msg.cancel') }}">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                </div>
            </template>
            <template x-if="!isInlineEditing(item.id, 'lien')">
                <div class="d-inline-flex align-items-center flex-wrap">
                    <template x-if="item.lien">
                        <a :href="item.lien" target="_blank" rel="noopener" class="mr-2" :title="item.lien">
                            <i class="fas fa-link"></i>
                        </a>
                    </template>
                    <template x-if="item.github_dev_url">
                        <a :href="item.github_dev_url"
                           target="_blank"
                           rel="noopener"
                           class="btn btn-xs btn-outline-dark"
                           title="Ouvrir le code dans l'éditeur web VS Code (.dev)">
                            <i class="fas fa-code mr-1"></i>.dev
                        </a>
                    </template>
                    <template x-if="!item.lien">
                        <span class="text-muted">—</span>
                    </template>
                </div>
            </template>
        </td>

        <td style="white-space: normal; max-width: 240px;"
            :class="{ 'editable-cell': canInlineEdit(item, 'titre') }"
            data-gapp-inline-field="titre"
            :data-id="item.id"
            @dblclick="startInlineEdit(item, 'titre')">
            <template x-if="isInlineEditing(item.id, 'titre')">
                <div class="input-group input-group-sm">
                    <input type="text"
                           class="form-control form-control-sm"
                           :data-gapp-inline-input="item.id + '-titre'"
                           x-model="inlineEdit.value"
                           :disabled="inlineEdit.saving"
                           @keydown.enter.prevent="commitInlineEdit()"
                           @keydown.escape.prevent="cancelInlineEdit()">
                    <div class="input-group-append">
                        <button type="button" class="btn btn-info" @click="commitInlineEdit()" :disabled="inlineEdit.saving" title="{{ __('Core::msg.save') }}">
                            <i class="fas fa-check"></i>
                        </button>
                        <button type="button" class="btn btn-default" @click="cancelInlineEdit()" :disabled="inlineEdit.saving" title="{{ __('Core::msg.cancel') }}">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                </div>
            </template>
            <template x-if="!isInlineEditing(item.id, 'titre')">
                <span x-text="item.titre || '—'"></span>
            </template>
        </td>

        <td class="text-right wrappable crud-actions-cell">
            <div class="crud-actions-wrapper">
                <div class="actions-secondary-group">
                </div>
                <div class="actions-main-group">
                    <template x-if="permissions.edit && canItem('update', item.id)">
                        <a :href="urls.index + '?modal=edit&id=' + item.id"
                           @click.prevent="openEdit(item)"
                           class="btn btn-sm btn-default btn-action-main"
                           title="{{ __('Core::msg.edit') }}">
                            <i class="fas fa-pen-square"></i>
                        </a>
                    </template>

                    <template x-if="permissions.show && canItem('view', item.id)">
                        <a :href="urls.show.replace(':id', item.id)"
                           @click.prevent="openShow(item)"
                           class="btn btn-default btn-sm btn-action-main"
                           title="{{ __('Core::msg.show') }}">
                            <i class="fas fa-info-circle"></i>
                        </a>
                    </template>

                    <template x-if="permissions.destroy && canItem('delete', item.id)">
                        <button type="button"
                                @click="deleteItem(item)"
                                class="btn btn-sm btn-danger btn-action-delete"
                                title="{{ __('Core::msg.delete') }}">
                            <i class="fas fa-trash"></i>
                        </button>
                    </template>
                </div>
            </div>
        </td>
    </tr>
</template>
@endsection
