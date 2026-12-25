@extends('PkgRealisationTache::historiqueRealisationTache._table')

@section('historiqueRealisationTache-table-tbody')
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
    <tr :id="'{{ $channelSlug ?? 'historiqueRealisationTache' }}-row-' + item.id" :data-id="item.id">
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

        <td style="white-space: normal; max-width: 340px;"
            :class="{ 'editable-cell': canInlineEdit(item, 'changement') }"
            data-gapp-inline-field="changement"
            :data-id="item.id"
            @dblclick="startInlineEdit(item, 'changement')">
            <template x-if="isInlineEditing(item.id, 'changement')">
                <div class="input-group input-group-sm">
                    <input type="text"
                           class="form-control form-control-sm"
                           :data-gapp-inline-input="item.id + '-changement'"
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
            <template x-if="!isInlineEditing(item.id, 'changement')">
                <div>
                    <template x-if="Array.isArray(item.changement_lines) && item.changement_lines.length > 0">
                        <div class="small">
                            <template x-for="(line, idx) in item.changement_lines" :key="idx">
                                <div x-text="line"></div>
                            </template>
                        </div>
                    </template>
                    <template x-if="!Array.isArray(item.changement_lines) || item.changement_lines.length === 0">
                        <span x-text="item.changement_text || item.changement || '—'"></span>
                    </template>
                </div>
            </template>
        </td>

        <td
            :class="{ 'editable-cell': canInlineEdit(item, 'dateModification') }"
            data-gapp-inline-field="dateModification"
            :data-id="item.id"
            @dblclick="startInlineEdit(item, 'dateModification')">
            <template x-if="isInlineEditing(item.id, 'dateModification')">
                <div class="input-group input-group-sm">
                    <input type="text"
                           class="form-control form-control-sm"
                           placeholder="YYYY-MM-DD"
                           :data-gapp-inline-input="item.id + '-dateModification'"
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
            <template x-if="!isInlineEditing(item.id, 'dateModification')">
                <span :title="item.dateModification_tooltip || item.dateModification || ''"
                      data-toggle="tooltip"
                      x-text="item.dateModification_humain || item.dateModification || '—'"></span>
            </template>
        </td>

        <td
            :class="{ 'editable-cell': canInlineEdit(item, 'user_id') }"
            data-gapp-inline-field="user_id"
            :data-id="item.id"
            @dblclick="startInlineEdit(item, 'user_id')">
            <template x-if="isInlineEditing(item.id, 'user_id')">
                <div class="input-group input-group-sm">
                    <select class="form-control form-control-sm"
                            :data-gapp-inline-input="item.id + '-user_id'"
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
            <template x-if="!isInlineEditing(item.id, 'user_id')">
                <span x-text="item.user_name || '—'"></span>
            </template>
        </td>

        <td class="text-right wrappable crud-actions-cell">
            <div class="crud-actions-wrapper">
                <div class="actions-secondary-group">
                    @section('historiqueRealisationTache-actions-secondary')
                    @show
                    @php
                        if (isset($__env) && $__env instanceof \Illuminate\View\Factory) {
                            (\Closure::bind(function () {
                                unset($this->sections['historiqueRealisationTache-actions-secondary']);
                            }, $__env, $__env))();
                        }
                    @endphp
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
