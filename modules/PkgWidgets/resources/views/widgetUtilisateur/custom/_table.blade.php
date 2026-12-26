@extends('PkgWidgets::widgetUtilisateur._table')

@php
    $isMany = $isMany ?? false;
    $channelSlug = $channelSlug ?? 'widgetUtilisateur';
@endphp

@section('widgetUtilisateur-table')
<div id="{{ $channelSlug }}-data-container" class="aui-card overflow-hidden">
    <div class="overflow-x-auto" id="{{ $channelSlug }}-crud-card-body">
        <table class="aui-table">
            <thead>
                <tr>
                    <th class="w-10 text-center">
                        <template x-if="permissions.edit || permissions.destroy">
                            <input type="checkbox"
                                   class="aui-checkbox check-all"
                                   :checked="items.length > 0 && items.every(i => selectedIds.includes(i.id || (-1 * i.widget_id)))"
                                   @change="(items.length > 0 && items.every(i => selectedIds.includes(i.id || (-1 * i.widget_id)))) ? (selectedIds = []) : (selectedIds = items.map(i => i.id || (-1 * i.widget_id)))"
                                   title="{{ __('Tout sélectionner') }}">
                        </template>
                    </th>
                    <th class="w-24 cursor-pointer" @click="toggleSort('ordre')">{{ __('PkgWidgets::widgetUtilisateur.ordre') }}</th>
                    <th class="cursor-pointer" @click="toggleSort('titre')">{{ __('PkgWidgets::widgetUtilisateur.titre') }}</th>
                    <th class="cursor-pointer" @click="toggleSort('section')">{{ __('PkgWidgets::widgetUtilisateur.section') }}</th>
                    <th class="cursor-pointer" @click="toggleSort('type')">{{ __('PkgWidgets::widgetUtilisateur.type') }}</th>
                    <th class="cursor-pointer" @click="toggleSort('visible')">{{ __('PkgWidgets::widgetUtilisateur.visible') }}</th>
                    <th>{{ __('PkgWidgets::widgetUtilisateur.personnalise') }}</th>
                    <th class="text-right">{{ __('Core::msg.action') }}</th>
                </tr>
            </thead>
            <tbody>
                <template x-if="!loading && items.length === 0">
                    <tr>
                        <td colspan="8" class="py-8 text-center text-xs" style="color: var(--aui-text-muted);">
                            <i class="fas fa-inbox mb-2 block text-lg"></i>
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
                                <input type="checkbox" class="aui-checkbox row-checkbox" :value="item.id || (-1 * item.widget_id)" x-model.number="selectedIds">
                            </template>
                        </td>

                        <td data-gapp-inline-field="ordre"
                            :data-id="item.id"
                            @dblclick="item.id ? startInlineEdit(item, 'ordre') : null">
                            <template x-if="item.id && isInlineEditing(item.id, 'ordre')">
                                <div class="flex items-center gap-1">
                                    <input type="number" class="aui-input aui-input-sm w-16 aui-tabular" :data-gapp-inline-input="item.id + '-ordre'" x-model="inlineEdit.value" @keydown.enter.prevent="commitInlineEdit()" @keydown.escape.prevent="cancelInlineEdit()">
                                    <button type="button" class="aui-btn aui-btn-primary aui-btn-icon-sm" @click="commitInlineEdit()"><i class="fas fa-check"></i></button>
                                    <button type="button" class="aui-btn aui-btn-ghost aui-btn-icon-sm" @click="cancelInlineEdit()"><i class="fas fa-times"></i></button>
                                </div>
                            </template>
                            <template x-if="!item.id || !isInlineEditing(item.id, 'ordre')">
                                <div class="flex items-center gap-2"
                                     :class="canDragOrdre(item) ? 'cursor-move' : ''"
                                     :draggable="canDragOrdre(item)"
                                     @dragstart="dragStartOrdre($event, item)"
                                     @dragend="dragEndOrdre()">
                                    <i class="fas fa-grip-vertical text-xs opacity-50" :title="item.ordre"></i>
                                    <span class="aui-tabular font-medium" x-text="item.ordre ?? '—'"></span>
                                </div>
                            </template>
                        </td>

                        <td data-gapp-inline-field="titre"
                            :data-id="item.id"
                            @dblclick="item.id ? startInlineEdit(item, 'titre') : null">
                            <template x-if="item.id && isInlineEditing(item.id, 'titre')">
                                <div class="flex items-center gap-1">
                                    <input type="text" class="aui-input aui-input-sm" :data-gapp-inline-input="item.id + '-titre'" x-model="inlineEdit.value" @keydown.enter.prevent="commitInlineEdit()" @keydown.escape.prevent="cancelInlineEdit()">
                                    <button type="button" class="aui-btn aui-btn-primary aui-btn-icon-sm" @click="commitInlineEdit()"><i class="fas fa-check"></i></button>
                                    <button type="button" class="aui-btn aui-btn-ghost aui-btn-icon-sm" @click="cancelInlineEdit()"><i class="fas fa-times"></i></button>
                                </div>
                            </template>
                            <template x-if="!item.id || !isInlineEditing(item.id, 'titre')">
                                <div class="flex items-center gap-2">
                                    <i :class="item.icon || 'fas fa-chart-pie'" style="color: var(--aui-brand);"></i>
                                    <span class="font-medium" x-text="item.titre || item.widget_name || '—'"></span>
                                </div>
                            </template>
                        </td>

                        <td><span class="aui-badge aui-badge-neutral" x-text="item.section || '—'"></span></td>
                        <td><span class="aui-badge aui-badge-info" x-text="item.type || '—'"></span></td>

                        <td>
                            <button type="button"
                                    class="aui-badge cursor-pointer transition"
                                    :disabled="!permissions.edit"
                                    :class="item.visible ? 'aui-badge-success' : 'aui-badge-neutral'"
                                    @click="window.GappUI.HttpClient.post('{{ route('widgetUtilisateurs.savePreference') }}', { widget_id: item.widget_id, visible: !item.visible }).then((res) => { window.GappUI.Notifier.success(res.message); fetchItems(false); }).catch((e) => window.GappUI.Notifier.error(e.message))"
                                    :title="item.visible ? '{{ __('Cliquer pour masquer') }}' : '{{ __('Cliquer pour afficher') }}'">
                                <i class="fas" :class="item.visible ? 'fa-eye' : 'fa-eye-slash'"></i>
                                <span x-text="item.visible ? '{{ __('Oui') }}' : '{{ __('Non') }}'"></span>
                            </button>
                        </td>

                        <td>
                            <span class="aui-badge"
                                  :class="item.is_customized ? 'aui-badge-brand' : 'aui-badge-neutral'"
                                  x-text="item.is_customized ? '{{ __('Personnalisé') }}' : '{{ __('Par défaut') }}'"></span>
                        </td>

                        <td>
                            <div class="flex items-center justify-end gap-1">
                                <template x-if="item.id && permissions.destroy && canItem('delete', item.id)">
                                    <button type="button"
                                            class="aui-btn aui-btn-danger-soft aui-btn-icon-sm"
                                            title="{{ __('Revenir au réglage par défaut') }}"
                                            @click="deleteItem(item)">
                                        <i class="fas fa-undo"></i>
                                    </button>
                                </template>
                            </div>
                        </td>
                    </tr>
                </template>
            </tbody>
        </table>
    </div>

    <div class="aui-card-footer flex-wrap text-xs">
        <span style="color: var(--aui-text-muted);"
              x-text="meta.total > 0 ? ('Affichage ' + meta.from + ' à ' + meta.to + ' sur ' + meta.total) : 'Aucun résultat'"></span>

        <div class="inline-flex items-center gap-1" x-show="meta.last_page > 1" x-cloak>
            <button type="button" class="aui-btn aui-btn-secondary aui-btn-xs" :disabled="meta.current_page <= 1" @click="goToPage(meta.current_page - 1)">&laquo;</button>
            <template x-for="pageNum in paginationPages" :key="'wup-' + pageNum">
                <button type="button"
                        class="aui-btn aui-btn-xs aui-tabular"
                        :class="pageNum === meta.current_page ? 'aui-btn-primary' : 'aui-btn-secondary'"
                        :disabled="pageNum === '...'"
                        @click="goToPage(pageNum)"
                        x-text="pageNum"></button>
            </template>
            <button type="button" class="aui-btn aui-btn-secondary aui-btn-xs" :disabled="meta.current_page >= meta.last_page" @click="goToPage(meta.current_page + 1)">&raquo;</button>
        </div>

        <select class="aui-select aui-select-sm w-28" x-model.number="perPage" @change="setPerPage($event.target.value)">
            <template x-for="size in perPageOptions" :key="size">
                <option :value="size" x-text="size + ' / page'"></option>
            </template>
        </select>
    </div>
</div>
@endsection
