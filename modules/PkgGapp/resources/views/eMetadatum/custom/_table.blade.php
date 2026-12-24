@extends('PkgGapp::eMetadatum._table')

@php
    $isMany = $isMany ?? false;
    $channelSlug = $channelSlug ?? 'eMetadatum';
@endphp

@section('eMetadatum-table')
<div id="{{ $channelSlug }}-data-container" class="data-container">
    <div class="card-body p-0 crud-card-body table-responsive" id="{{ $channelSlug }}-crud-card-body">
        <table class="table table-striped text-nowrap" style="width: 100%;">
            <thead>
                <tr>
                    <th class="text-center" style="width: 40px;">
                        <template x-if="permissions.edit || permissions.destroy">
                            <input
                                type="checkbox"
                                class="check-all"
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
                    <th class="text-center crud-actions-header">{{ __('Core::msg.action') }}</th>
                </tr>
            </thead>
            <tbody>
                @section('eMetadatum-table-tbody')
                <template x-if="!loading && items.length === 0">
                    <tr>
                        <td colspan="{{ $isMany ? 4 : 5 }}" class="text-center py-4 text-muted">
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
                                <input type="checkbox" class="row-checkbox" :value="item.id" x-model.number="selectedIds">
                            </template>
                        </td>

                        @if(!$isMany)
                        <td style="white-space: normal; max-width: 240px;">
                            <div class="d-flex flex-wrap align-items-center" style="gap: 4px;">
                                <template x-if="item.eModel_name">
                                    <span class="badge badge-light border">
                                        <i class="fas fa-table text-info mr-1"></i>
                                        <span x-text="item.eModel_name"></span>
                                    </span>
                                </template>
                                <template x-if="item.eDataField_name">
                                    <span class="badge badge-light border">
                                        <i class="fas fa-th text-secondary mr-1"></i>
                                        <span x-text="item.eDataField_name"></span>
                                    </span>
                                </template>
                                <template x-if="!item.eModel_name && !item.eDataField_name">
                                    <span class="text-muted">—</span>
                                </template>
                            </div>
                        </td>
                        @endif

                        <td style="white-space: normal; max-width: 260px;">
                            <div class="d-flex flex-wrap align-items-center" style="gap: 4px;">
                                <strong x-text="item.eMetadataDefinition_name || '—'"></strong>
                                <template x-if="item.definition_type">
                                    <span class="badge badge-info" x-text="item.definition_type"></span>
                                </template>
                                <span class="badge"
                                      :class="item.supported_v3 ? 'badge-success' : 'badge-warning'"
                                      x-text="item.supported_v3 ? '{{ __('Natif V3') }}' : '{{ __('Non câblé V3') }}'"></span>
                            </div>
                        </td>

                        <td style="white-space: normal; max-width: 320px;">
                            <code class="text-dark small" x-text="item.value_preview ?? '—'"></code>
                        </td>

                        <td class="text-right wrappable crud-actions-cell">
                            <div class="crud-actions-wrapper">
                                <div class="actions-secondary-group">
                                    @section('eMetadatum-actions-secondary')
                                    @show
                                </div>
                                <div class="actions-main-group">
                                    <template x-if="permissions.edit && canItem('update', item.id)">
                                        <a :href="urls.index + '?modal=edit&id=' + item.id" @click.prevent="openEdit(item)" class="btn btn-sm btn-default btn-action-main" title="{{ __('Core::msg.edit') }}">
                                            <i class="fas fa-pen-square"></i>
                                        </a>
                                    </template>
                                    <template x-if="permissions.show && canItem('view', item.id)">
                                        <a :href="urls.show.replace(':id', item.id)" @click.prevent="openShow(item)" class="btn btn-default btn-sm btn-action-main" title="{{ __('Core::msg.show') }}">
                                            <i class="fas fa-info-circle"></i>
                                        </a>
                                    </template>
                                    <template x-if="permissions.destroy && canItem('delete', item.id)">
                                        <button type="button" @click="deleteItem(item)" class="btn btn-sm btn-danger btn-action-delete" title="{{ __('Core::msg.delete') }}">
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

    <div class="card-footer d-flex flex-column flex-md-row align-items-center justify-content-between">
        <div class="d-flex align-items-center mb-2 mb-md-0 text-muted small">
            <span class="mr-2">{{ __('Afficher') }}</span>
            <select class="form-control form-control-sm w-auto mr-2" :value="perPage" @change="setPerPage($event.target.value)">
                <template x-for="size in perPageOptions" :key="size">
                    <option :value="size" x-text="size" :selected="size === perPage"></option>
                </template>
            </select>
            <span>
                <span x-text="meta.from || 0"></span>-<span x-text="meta.to || 0"></span>
                {{ __('sur') }}
                <strong x-text="meta.total || 0"></strong>
            </span>
        </div>

        <nav aria-label="Pagination" x-show="(meta.last_page || 1) > 1" x-cloak>
            <ul class="pagination pagination-sm mb-0">
                <li class="page-item" :class="{ 'disabled': (meta.current_page || 1) <= 1 }">
                    <a class="page-link" href="#" @click.prevent="goToPage((meta.current_page || 1) - 1)">&laquo;</a>
                </li>
                <template x-for="(p, idx) in paginationPages" :key="idx">
                    <li class="page-item" :class="{ 'active': p === meta.current_page, 'disabled': p === '...' }">
                        <a class="page-link" href="#" @click.prevent="goToPage(p)" x-text="p"></a>
                    </li>
                </template>
                <li class="page-item" :class="{ 'disabled': (meta.current_page || 1) >= (meta.last_page || 1) }">
                    <a class="page-link" href="#" @click.prevent="goToPage((meta.current_page || 1) + 1)">&raquo;</a>
                </li>
            </ul>
        </nav>
    </div>
</div>
@endsection
