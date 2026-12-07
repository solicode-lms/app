@extends('PkgWidgets::widgetUtilisateur._table')

@php
    $isMany = $isMany ?? false;
    $channelSlug = $channelSlug ?? 'widgetUtilisateur';
@endphp

@section('widgetUtilisateur-table')
<div id="{{ $channelSlug }}-data-container" class="data-container">
    <div class="card-body p-0 crud-card-body table-responsive" id="{{ $channelSlug }}-crud-card-body">
        <table class="table table-striped text-nowrap" style="width: 100%;">
            <thead>
                <tr>
                    <th class="text-center" style="width: 40px;">
                        <template x-if="permissions.edit || permissions.destroy">
                            <input type="checkbox"
                                   class="check-all"
                                   :checked="items.length > 0 && items.every(i => selectedIds.includes(i.id || (-1 * i.widget_id)))"
                                   @change="(items.length > 0 && items.every(i => selectedIds.includes(i.id || (-1 * i.widget_id)))) ? (selectedIds = []) : (selectedIds = items.map(i => i.id || (-1 * i.widget_id)))"
                                   title="{{ __('Tout sélectionner') }}">
                        </template>
                    </th>
                    <th style="width: 75px;" :class="sortClass('ordre')" @click="toggleSort('ordre')">
                        {{ __('PkgWidgets::widgetUtilisateur.ordre') }}
                    </th>
                    <th :class="sortClass('titre')" @click="toggleSort('titre')">
                        {{ __('PkgWidgets::widgetUtilisateur.titre') }}
                    </th>
                    <th :class="sortClass('section')" @click="toggleSort('section')">
                        {{ __('PkgWidgets::widgetUtilisateur.section') }}
                    </th>
                    <th :class="sortClass('type')" @click="toggleSort('type')">
                        {{ __('PkgWidgets::widgetUtilisateur.type') }}
                    </th>
                    <th :class="sortClass('visible')" @click="toggleSort('visible')">
                        {{ __('PkgWidgets::widgetUtilisateur.visible') }}
                    </th>
                    <th>{{ __('PkgWidgets::widgetUtilisateur.personnalise') }}</th>
                    <th class="text-center crud-actions-header">{{ __('Core::msg.action') }}</th>
                </tr>
            </thead>
            <tbody>
                <template x-if="!loading && items.length === 0">
                    <tr>
                        <td colspan="8" class="text-center py-4 text-muted">
                            <i class="fas fa-inbox fa-lg d-block mb-2"></i>
                            <span>{{ __('Aucun widget disponible.') }}</span>
                        </td>
                    </tr>
                </template>

                <template x-for="item in items" :key="'row-' + (item.widget_id || item.id)">
                    <tr :id="'{{ $channelSlug }}-row-' + (item.widget_id || item.id)"
                        data-gapp-drag-item
                        :data-id="item.widget_id || item.id"
                        :class="dragRowClass(item)"
                        @dragover="dragOverOrdre($event, item)"
                        @drop="dropOrdre($event, item)">
                        <td class="text-center">
                            <template x-if="permissions.edit || permissions.destroy">
                                <input type="checkbox" class="row-checkbox" :value="item.id || (-1 * item.widget_id)" x-model.number="selectedIds">
                            </template>
                        </td>

                        <td :class="{ 'editable-cell': item.id && canInlineEdit(item, 'ordre') }"
                            data-gapp-inline-field="ordre"
                            :data-id="item.id"
                            @dblclick="item.id ? startInlineEdit(item, 'ordre') : null">
                            <template x-if="item.id && isInlineEditing(item.id, 'ordre')">
                                <div class="input-group input-group-sm">
                                    <input type="number" class="form-control form-control-sm" :data-gapp-inline-input="item.id + '-ordre'" x-model="inlineEdit.value" @keydown.enter.prevent="commitInlineEdit()" @keydown.escape.prevent="cancelInlineEdit()">
                                    <div class="input-group-append">
                                        <button type="button" class="btn btn-info" @click="commitInlineEdit()"><i class="fas fa-check"></i></button>
                                        <button type="button" class="btn btn-default" @click="cancelInlineEdit()"><i class="fas fa-times"></i></button>
                                    </div>
                                </div>
                            </template>
                            <template x-if="!item.id || !isInlineEditing(item.id, 'ordre')">
                                <div class="sortable-button d-flex align-items-center"
                                     :class="{ 'is-draggable': canDragOrdre(item) }"
                                     :draggable="canDragOrdre(item)"
                                     @dragstart="dragStartOrdre($event, item)"
                                     @dragend="dragEndOrdre()">
                                    <i class="fas fa-th-list mr-2 text-muted" :title="item.ordre"></i>
                                    <span x-text="item.ordre ?? '—'"></span>
                                </div>
                            </template>
                        </td>

                        <td :class="{ 'editable-cell': item.id && canInlineEdit(item, 'titre') }"
                            data-gapp-inline-field="titre"
                            :data-id="item.id"
                            @dblclick="item.id ? startInlineEdit(item, 'titre') : null">
                            <template x-if="item.id && isInlineEditing(item.id, 'titre')">
                                <div class="input-group input-group-sm">
                                    <input type="text" class="form-control form-control-sm" :data-gapp-inline-input="item.id + '-titre'" x-model="inlineEdit.value" @keydown.enter.prevent="commitInlineEdit()" @keydown.escape.prevent="cancelInlineEdit()">
                                    <div class="input-group-append">
                                        <button type="button" class="btn btn-info" @click="commitInlineEdit()"><i class="fas fa-check"></i></button>
                                        <button type="button" class="btn btn-default" @click="cancelInlineEdit()"><i class="fas fa-times"></i></button>
                                    </div>
                                </div>
                            </template>
                            <template x-if="!item.id || !isInlineEditing(item.id, 'titre')">
                                <div>
                                    <i :class="(item.icon || 'fas fa-chart-pie') + ' mr-1 text-info'"></i>
                                    <span class="font-weight-bold" x-text="item.titre || item.widget_name || '—'"></span>
                                </div>
                            </template>
                        </td>

                        <td><span class="badge badge-secondary" x-text="item.section || '—'"></span></td>
                        <td><span class="badge badge-light border" x-text="item.type || '—'"></span></td>

                        <td>
                            <button type="button"
                                    class="badge border-0 p-1"
                                    style="cursor: pointer;"
                                    :disabled="!permissions.edit"
                                    :class="item.visible ? 'badge-success' : 'badge-secondary'"
                                    @click="window.GappUI.HttpClient.post('{{ route('widgetUtilisateurs.savePreference') }}', { widget_id: item.widget_id, visible: !item.visible }).then((res) => { window.GappUI.Notifier.success(res.message); fetchItems(false); }).catch((e) => window.GappUI.Notifier.error(e.message))"
                                    :title="item.visible ? '{{ __('Cliquer pour masquer') }}' : '{{ __('Cliquer pour afficher') }}'">
                                <i class="fas mr-1" :class="item.visible ? 'fa-eye' : 'fa-eye-slash'"></i>
                                <span x-text="item.visible ? '{{ __('Oui') }}' : '{{ __('Non') }}'"></span>
                            </button>
                        </td>

                        <td>
                            <span class="badge"
                                  :class="item.is_customized ? 'badge-info' : 'badge-light border text-muted'"
                                  x-text="item.is_customized ? '{{ __('Personnalisé') }}' : '{{ __('Par défaut') }}'"></span>
                        </td>

                        <td class="text-right wrappable crud-actions-cell">
                            <div class="crud-actions-wrapper">
                                <div class="actions-main-group">
                                    <template x-if="permissions.edit && (item.id ? canItem('update', item.id) : true)">
                                        <button type="button"
                                                class="btn btn-sm btn-default btn-action-main"
                                                title="{{ __('Core::msg.edit') }}"
                                                @click="item.id ? openEdit(item) : window.GappUI.HttpClient.post('{{ route('widgetUtilisateurs.savePreference') }}', { widget_id: item.widget_id }).then((res) => { fetchItems(false); if (res.item) openEdit(res.item); }).catch((e) => window.GappUI.Notifier.error(e.message))">
                                            <i class="fas fa-pen-square"></i>
                                        </button>
                                    </template>
                                    <template x-if="item.id && permissions.show && canItem('view', item.id)">
                                        <button type="button" class="btn btn-sm btn-default btn-action-main" @click="openShow(item)">
                                            <i class="fas fa-info-circle"></i>
                                        </button>
                                    </template>
                                    <template x-if="item.id && permissions.destroy && canItem('delete', item.id)">
                                        <button type="button"
                                                class="btn btn-sm btn-danger btn-action-delete"
                                                title="{{ __('Revenir au réglage par défaut') }}"
                                                @click="deleteItem(item)">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </template>
                                </div>
                            </div>
                        </td>
                    </tr>
                </template>
            </tbody>
        </table>
    </div>

    <div class="card-footer clearfix">
        <div class="row align-items-center">
            <div class="col-md-4 mb-2 mb-md-0">
                <span class="text-muted small" x-text="meta.total > 0 ? ('Affichage ' + meta.from + ' à ' + meta.to + ' sur ' + meta.total) : 'Aucun résultat'"></span>
            </div>
            <div class="col-md-5 d-flex justify-content-center mb-2 mb-md-0">
                <ul class="pagination pagination-sm m-0" x-show="meta.last_page > 1" x-cloak>
                    <li class="page-item" :class="{ 'disabled': meta.current_page <= 1 }">
                        <a class="page-link" href="#" @click.prevent="goToPage(meta.current_page - 1)">&laquo;</a>
                    </li>
                    <template x-for="pageNum in paginationPages" :key="'wup-' + pageNum">
                        <li class="page-item" :class="{ 'active': pageNum === meta.current_page, 'disabled': pageNum === '...' }">
                            <a class="page-link" href="#" @click.prevent="goToPage(pageNum)" x-text="pageNum"></a>
                        </li>
                    </template>
                    <li class="page-item" :class="{ 'disabled': meta.current_page >= meta.last_page }">
                        <a class="page-link" href="#" @click.prevent="goToPage(meta.current_page + 1)">&raquo;</a>
                    </li>
                </ul>
            </div>
            <div class="col-md-3 d-flex justify-content-md-end justify-content-center align-items-center">
                <select class="form-control form-control-sm" style="width: auto;" x-model.number="perPage" @change="setPerPage($event.target.value)">
                    <template x-for="size in perPageOptions" :key="size">
                        <option :value="size" x-text="size + ' / page'"></option>
                    </template>
                </select>
            </div>
        </div>
    </div>
</div>
@endsection
