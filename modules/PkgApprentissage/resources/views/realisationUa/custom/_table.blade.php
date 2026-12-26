@extends('PkgApprentissage::realisationUa._table')

@section('realisationUa-table-tbody')
<template x-if="!loading && items.length === 0">
    <tr>
        <td colspan="7" class="py-10 text-center" style="color: var(--aui-text-muted);">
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
    <tr :id="'{{ $channelSlug ?? 'realisationUa' }}-row-' + item.id" :data-id="item.id">
        <td class="text-center">
            <template x-if="permissions.edit || permissions.destroy">
                <input type="checkbox" class="aui-checkbox row-checkbox" :value="item.id" x-model.number="selectedIds">
            </template>
        </td>

        <td class="max-w-xs whitespace-normal font-medium" style="color: var(--aui-text);" x-text="item.ua_label || item.uniteApprentissage_code || '—'"></td>

        <td>
            <span class="aui-badge"
                  :style="'background-color:' + (item.etat_color || '#6c757d') + '; color: #ffffff;'"
                  x-text="item.etat_nom || '—'"></span>
        </td>

        <td class="min-w-[200px] whitespace-normal">
            <div class="space-y-1">
                <x-ui.progression-segments />
                <template x-if="Number(item.bareme_non_evalue_cache || 0) > 0">
                    <span class="aui-badge aui-badge-warning aui-tabular" title="{{ __('En attente d\'évaluation') }}">
                        <i class="fas fa-hourglass-half"></i>
                        <span x-text="'À évaluer : ' + item.bareme_non_evalue_cache + ' Pts'"></span>
                    </span>
                </template>
                <p class="text-[11px] leading-snug" style="color: var(--aui-text-muted);" x-show="item.lecture_pedagogique" x-text="item.lecture_pedagogique"></p>
            </div>
        </td>

        <td class="whitespace-nowrap">
            <span class="aui-badge aui-badge-info aui-tabular"
                  x-show="Number(item.bareme_cache_num || 0) > 0"
                  x-text="(item.note_cache ?? 0) + ' / ' + item.bareme_cache"></span>
            <span x-show="Number(item.bareme_cache_num || 0) <= 0" style="color: var(--aui-text-muted);">—</span>
        </td>

        <td class="whitespace-nowrap">
            <span class="aui-badge aui-badge-neutral aui-tabular"
                  x-show="Number(item.bareme_cc_cache_num || 0) > 0"
                  x-text="(item.note_cc_cache ?? 0) + ' / ' + item.bareme_cc_cache"></span>
            <span x-show="Number(item.bareme_cc_cache_num || 0) <= 0" style="color: var(--aui-text-muted);">—</span>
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
