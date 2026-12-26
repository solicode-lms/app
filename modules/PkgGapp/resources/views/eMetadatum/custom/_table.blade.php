@extends('PkgGapp::eMetadatum._table')

@php
    $isMany = $isMany ?? false;
    $channelSlug = $channelSlug ?? 'eMetadatum';
@endphp

@section('eMetadatum-table')
<div id="{{ $channelSlug }}-data-container" class="data-container">
    <div class="aui-table-wrap rounded-none border-0 crud-card-body" id="{{ $channelSlug }}-crud-card-body">
        <table class="aui-table">
            <thead>
                <tr>
                    <th class="w-10 text-center">
                        <template x-if="permissions.edit || permissions.destroy">
                            <input
                                type="checkbox"
                                class="aui-checkbox check-all"
                                :checked="isAllSelected"
                                @change="toggleAll()"
                                title="{{ __('Tout sélectionner') }}"
                            >
                        </template>
                    </th>
                    @if(!$isMany)
                    <th :class="sortClass('e_model_id')" @click="toggleSort('e_model_id')">
                        {{ ucfirst(__('PkgGapp::eMetadatum.target')) }}
                    </th>
                    @endif
                    <th :class="sortClass('e_metadata_definition_id')" @click="toggleSort('e_metadata_definition_id')">
                        {{ ucfirst(__('PkgGapp::eMetadataDefinition.singular')) }}
                    </th>
                    <th>
                        {{ ucfirst(__('PkgGapp::eMetadatum.value_preview')) }}
                    </th>
                    <th class="text-right crud-actions-header">{{ __('Core::msg.action') }}</th>
                </tr>
            </thead>
            <tbody>
                @section('eMetadatum-table-tbody')
                <template x-if="!loading && items.length === 0">
                    <tr>
                        <td colspan="{{ $isMany ? 4 : 5 }}" class="py-10 text-center" style="color: var(--aui-text-muted);">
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
                        <td class="max-w-[240px] whitespace-normal">
                            <div class="flex flex-wrap items-center gap-1.5">
                                <template x-if="item.eModel_name">
                                    <span class="aui-badge aui-badge-neutral">
                                        <i class="fas fa-table" style="color: var(--aui-brand);"></i>
                                        <span x-text="item.eModel_name"></span>
                                    </span>
                                </template>
                                <template x-if="item.eDataField_name">
                                    <span class="aui-badge aui-badge-neutral">
                                        <i class="fas fa-th" style="color: var(--aui-text-muted);"></i>
                                        <span x-text="item.eDataField_name"></span>
                                    </span>
                                </template>
                                <template x-if="!item.eModel_name && !item.eDataField_name">
                                    <span style="color: var(--aui-text-muted);">—</span>
                                </template>
                            </div>
                        </td>
                        @endif

                        <td class="max-w-[260px] whitespace-normal">
                            <div class="flex flex-wrap items-center gap-1.5">
                                <strong class="font-semibold" style="color: var(--aui-text);" x-text="item.eMetadataDefinition_name || '—'"></strong>
                                <template x-if="item.definition_type">
                                    <span class="aui-badge aui-badge-brand" x-text="item.definition_type"></span>
                                </template>
                                <span class="aui-badge"
                                      :class="item.supported_v3 ? 'aui-badge-success' : 'aui-badge-warning'"
                                      x-text="item.supported_v3 ? '{{ __('Natif V3') }}' : '{{ __('Non câblé V3') }}'"></span>
                            </div>
                        </td>

                        <td class="max-w-[320px] whitespace-normal">
                            <code class="rounded border px-1.5 py-0.5 text-xs font-mono"
                                  style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle); color: var(--aui-text);"
                                  x-text="item.value_preview ?? '—'"></code>
                        </td>

                        <td class="text-right crud-actions-cell">
                            <div class="crud-actions-wrapper flex items-center justify-end gap-1">
                                <div class="actions-secondary-group flex items-center gap-1">
                                    @section('eMetadatum-actions-secondary')
                                    @show
                                </div>
                                <div class="actions-main-group flex items-center gap-1">
                                    <template x-if="permissions.edit && canItem('update', item.id)">
                                        <a :href="urls.index + '?modal=edit&id=' + item.id" @click.prevent="openEdit(item)" class="aui-btn aui-btn-ghost aui-btn-icon-sm btn-action-main" title="{{ __('Core::msg.edit') }}">
                                            <i class="fas fa-pen-square"></i>
                                        </a>
                                    </template>
                                    <template x-if="permissions.show && canItem('view', item.id)">
                                        <a :href="urls.show.replace(':id', item.id)" @click.prevent="openShow(item)" class="aui-btn aui-btn-ghost aui-btn-icon-sm btn-action-main" title="{{ __('Core::msg.show') }}">
                                            <i class="fas fa-info-circle"></i>
                                        </a>
                                    </template>
                                    <template x-if="permissions.destroy && canItem('delete', item.id)">
                                        <button type="button" @click="deleteItem(item)" class="aui-btn aui-btn-danger-soft aui-btn-icon-sm btn-action-delete" title="{{ __('Core::msg.delete') }}">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </template>
                                </div>
                            </div>
                        </td>
                    </tr>
                </template>
                @show
            </tbody>
        </table>
    </div>

    <div class="aui-card-footer flex-col gap-3 sm:flex-row">
        <div class="flex items-center gap-2 text-xs" style="color: var(--aui-text-muted);">
            <span>{{ __('Afficher') }}</span>
            <select class="aui-select aui-select-sm w-auto" :value="perPage" @change="setPerPage($event.target.value)">
                <template x-for="size in perPageOptions" :key="size">
                    <option :value="size" x-text="size" :selected="size === perPage"></option>
                </template>
            </select>
            <span class="aui-tabular">
                <span x-text="meta.from || 0"></span>-<span x-text="meta.to || 0"></span>
                {{ __('sur') }}
                <strong style="color: var(--aui-text);" x-text="meta.total || 0"></strong>
            </span>
        </div>

        <nav aria-label="Pagination" x-show="(meta.last_page || 1) > 1" x-cloak>
            <ul class="aui-pagination">
                <li>
                    <button type="button" class="aui-page-btn" :disabled="(meta.current_page || 1) <= 1" @click="goToPage((meta.current_page || 1) - 1)">&laquo;</button>
                </li>
                <template x-for="(p, idx) in paginationPages" :key="idx">
                    <li>
                        <button type="button"
                                class="aui-page-btn"
                                :class="{ 'is-active': p === meta.current_page }"
                                :disabled="p === '...'"
                                @click="goToPage(p)"
                                x-text="p"></button>
                    </li>
                </template>
                <li>
                    <button type="button" class="aui-page-btn" :disabled="(meta.current_page || 1) >= (meta.last_page || 1)" @click="goToPage((meta.current_page || 1) + 1)">&raquo;</button>
                </li>
            </ul>
        </nav>
    </div>
</div>
@endsection
