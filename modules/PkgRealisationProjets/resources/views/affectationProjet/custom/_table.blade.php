@extends('PkgRealisationProjets::affectationProjet._table')

@section('affectationProjet-table-tbody')
@php
    $isMany = $isMany ?? false;
    $channelSlug = $channelSlug ?? 'affectationProjet';
@endphp
<template x-if="!loading && items.length === 0">
    <tr>
        <td colspan="{{ $isMany ? 5 : 7 }}" class="py-10 text-center" style="color: var(--aui-text-muted);">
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

        @if(!$isMany)
        <td>
            <span class="font-medium" style="color: var(--aui-text);" x-text="item.projet_titre || '—'"></span>
        </td>
        @endif

        @if(!$isMany)
        <td>
            <span class="aui-badge aui-badge-neutral" x-text="item.groupe_code || '—'"></span>
        </td>
        @endif

        <td :class="{ 'aui-editable-cell': canInlineEdit(item, 'date_debut') }"
            data-gapp-inline-field="date_debut"
            :data-id="item.id"
            @dblclick="startInlineEdit(item, 'date_debut')">
            <template x-if="isInlineEditing(item.id, 'date_debut')">
                <div class="flex items-center gap-1">
                    <input type="text"
                           class="aui-input aui-input-sm min-w-0 flex-1"
                           placeholder="YYYY-MM-DD"
                           :data-gapp-inline-input="item.id + '-date_debut'"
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
            <template x-if="!isInlineEditing(item.id, 'date_debut')">
                <span class="aui-tabular text-xs" x-text="item.date_debut || '—'"></span>
            </template>
        </td>

        <td :class="{ 'aui-editable-cell': canInlineEdit(item, 'date_fin') }"
            data-gapp-inline-field="date_fin"
            :data-id="item.id"
            @dblclick="startInlineEdit(item, 'date_fin')">
            <template x-if="isInlineEditing(item.id, 'date_fin')">
                <div class="flex items-center gap-1">
                    <input type="text"
                           class="aui-input aui-input-sm min-w-0 flex-1"
                           placeholder="YYYY-MM-DD"
                           :data-gapp-inline-input="item.id + '-date_fin'"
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
            <template x-if="!isInlineEditing(item.id, 'date_fin')">
                <span class="aui-tabular text-xs" x-text="item.date_fin || '—'"></span>
            </template>
        </td>

        <td class="max-w-[240px] whitespace-normal">
            <template x-if="(item.evaluateurs_items || []).length === 0">
                <span style="color: var(--aui-text-muted);">—</span>
            </template>
            <div class="flex flex-wrap gap-1" x-show="(item.evaluateurs_items || []).length > 0">
                <template x-for="sub in (item.evaluateurs_items || [])" :key="sub.id">
                    <span class="aui-badge aui-badge-brand" x-text="sub.nom"></span>
                </template>
            </div>
        </td>

        <td class="text-right crud-actions-cell">
            <div class="crud-actions-wrapper flex items-center justify-end gap-1.5">
                <div class="actions-secondary-group flex items-center gap-1">
                    <template x-if="permissions.exportPV">
                        <a :href="'{{ route('affectationProjets.exportPV', ['id' => ':id']) }}'.replace(':id', item.id)"
                           title="Exporter PV en Excel"
                           class="aui-btn aui-btn-ghost aui-btn-icon-sm btn-action-secondary">
                            <i class="fas fa-file-excel" style="color: var(--aui-status-success-text);"></i>
                        </a>
                    </template>
                </div>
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
