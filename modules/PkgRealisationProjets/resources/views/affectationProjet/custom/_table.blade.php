@extends('PkgRealisationProjets::affectationProjet._table')

@section('affectationProjet-table-tbody')
@php
    $isMany = $isMany ?? false;
    $channelSlug = $channelSlug ?? 'affectationProjet';
@endphp
<template x-if="!loading && items.length === 0">
    <tr>
        <td colspan="{{ $isMany ? 5 : 7 }}" class="text-center py-4 text-muted">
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

        @if(!$isMany)
        <td>
            <span x-text="item.projet_titre || '—'"></span>
        </td>
        @endif

        @if(!$isMany)
        <td>
            <span x-text="item.groupe_code || '—'"></span>
        </td>
        @endif

        <td
            :class="{ 'editable-cell': canInlineEdit(item, 'date_debut') }"
            data-gapp-inline-field="date_debut"
            :data-id="item.id"
            @dblclick="startInlineEdit(item, 'date_debut')">
            <template x-if="isInlineEditing(item.id, 'date_debut')">
                <div class="input-group input-group-sm">
                    <input type="text"
                           class="form-control form-control-sm"
                           placeholder="YYYY-MM-DD"
                           :data-gapp-inline-input="item.id + '-date_debut'"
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
            <template x-if="!isInlineEditing(item.id, 'date_debut')">
                <span x-text="item.date_debut || '—'"></span>
            </template>
        </td>

        <td
            :class="{ 'editable-cell': canInlineEdit(item, 'date_fin') }"
            data-gapp-inline-field="date_fin"
            :data-id="item.id"
            @dblclick="startInlineEdit(item, 'date_fin')">
            <template x-if="isInlineEditing(item.id, 'date_fin')">
                <div class="input-group input-group-sm">
                    <input type="text"
                           class="form-control form-control-sm"
                           placeholder="YYYY-MM-DD"
                           :data-gapp-inline-input="item.id + '-date_fin'"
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
            <template x-if="!isInlineEditing(item.id, 'date_fin')">
                <span x-text="item.date_fin || '—'"></span>
            </template>
        </td>

        <td style="white-space: normal; max-width: 240px;">
            <template x-if="(item.evaluateurs_items || []).length === 0">
                <span class="text-muted">—</span>
            </template>
            <template x-for="sub in (item.evaluateurs_items || [])" :key="sub.id">
                <span class="badge badge-info mr-1 mb-1" x-text="sub.nom"></span>
            </template>
        </td>

        <td class="text-right wrappable crud-actions-cell">
            <div class="crud-actions-wrapper">
                <div class="actions-secondary-group">
                    <template x-if="permissions.exportPV">
                        <a :href="'{{ route('affectationProjets.exportPV', ['id' => ':id']) }}'.replace(':id', item.id)"
                           data-toggle="tooltip"
                           title="Exporter PV en Excel"
                           class="btn btn-default btn-sm btn-action-secondary">
                            <i class="fas fa-file-excel"></i>
                        </a>
                    </template>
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
