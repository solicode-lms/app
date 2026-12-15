@extends('PkgWidgets::widgetUtilisateur._widgets')

@php
    $channelSlug = $channelSlug ?? 'widgetUtilisateur';
@endphp

@section('widgetUtilisateur-widgets')
<div id="{{ $channelSlug }}-widgets-container"
     class="card-body"
     x-data="{ uiScale: {{ (float) ($initialUiScale ?? 1.0) }} }"
     :style="'--gapp-widget-scale: ' + uiScale"
     @gapp-dashboard-scale-change.window="uiScale = Number($event.detail.uiScale || 1.0)"
     @gapp-widget-col-span.window="
         const target = items.find(i => Number(i.widget_id) === Number($event.detail.widgetId));
         if (target) {
             const isTwo = Number($event.detail.colSpan) === 2;
             target.widget_col_class = target.widget_type === 'card'
                 ? (isTwo ? 'widget col-lg-6 col-md-12 col-12 mb-3' : 'widget col-lg-3 col-md-6 col-12 mb-3')
                 : (isTwo ? 'widget col-lg-12 col-12 mb-3' : 'widget col-lg-6 col-12 mb-3');
         }
     ">
    <template x-if="!loading && items.length === 0">
        <div class="text-center py-5 text-muted">
            <i class="fas fa-th-large fa-2x d-block mb-2"></i>
            <p class="mb-2">{{ __('Aucun widget visible pour le moment.') }}</p>
            <button type="button" class="btn btn-sm btn-outline-info" @click="setViewType('table')">
                <i class="fas fa-table mr-1"></i>{{ __('Gérer les widgets dans la Vue Tableau') }}
            </button>
        </div>
    </template>

    <!-- Rangée 1 : Widgets Cartes KPI -->
    <div class="row widgets_container">
        <template x-for="item in items.filter(i => i.widget_type === 'card')" :key="'wc-' + (item.widget_id || item.id)">
            <div :class="[item.widget_col_class || 'widget col-lg-3 col-md-6 col-12 mb-3', dragRowClass(item)]"
                 data-gapp-drag-item
                 :data-id="item.widget_id || item.id"
                 :draggable="canDragOrdre(item)"
                 @dragstart="dragStartOrdre($event, item)"
                 @dragover="dragOverOrdre($event, item)"
                 @drop="dropOrdre($event, item)"
                 @dragend="dragEndOrdre()">
                <div class="gapp-widget-card-shell position-relative">
                    <template x-if="permissions.edit">
                        <button type="button"
                                class="btn btn-xs btn-light gapp-widget-hide-btn"
                                title="{{ __('Masquer ce widget') }}"
                                @click.stop.prevent="window.GappUI.HttpClient.post('{{ route('widgetUtilisateurs.savePreference') }}', { widget_id: item.widget_id, visible: false }).then((res) => { window.GappUI.Notifier.success(res.message); fetchItems(false); }).catch((e) => window.GappUI.Notifier.error(e.message))">
                            <i class="fas fa-times"></i>
                        </button>
                    </template>
                    <div x-html="item.widget_html"></div>
                </div>
            </div>
        </template>
    </div>

    <!-- Rangée 2 : Widgets Tableaux, Listes & Graphiques (drag uniquement depuis .card-header) -->
    <div class="row widgets_container mt-2">
        <template x-for="item in items.filter(i => i.widget_type !== 'card')" :key="'wt-' + (item.widget_id || item.id)">
            <div :class="[item.widget_col_class || 'widget col-lg-6 col-12 mb-3', 'gapp-drag-header-only', canDragOrdre(item) ? 'gapp-can-drag' : '', dragRowClass(item)]"
                 data-gapp-drag-item
                 :data-id="item.widget_id || item.id"
                 draggable="false"
                 @mousedown="if (canDragOrdre(item) && $event.target.closest('.card-header') && !$event.target.closest('button, a, input, select')) { $el.draggable = true; } else { $el.draggable = false; }"
                 @mouseup="$el.draggable = false"
                 @dragstart="dragStartOrdre($event, item)"
                 @dragover="dragOverOrdre($event, item)"
                 @drop="dropOrdre($event, item)"
                 @dragend="$el.draggable = false; dragEndOrdre()">
                <div class="gapp-widget-card-shell position-relative">
                    <template x-if="permissions.edit">
                        <button type="button"
                                class="btn btn-xs btn-light gapp-widget-hide-btn"
                                title="{{ __('Masquer ce widget') }}"
                                @click.stop.prevent="window.GappUI.HttpClient.post('{{ route('widgetUtilisateurs.savePreference') }}', { widget_id: item.widget_id, visible: false }).then((res) => { window.GappUI.Notifier.success(res.message); fetchItems(false); }).catch((e) => window.GappUI.Notifier.error(e.message))">
                            <i class="fas fa-times"></i>
                        </button>
                    </template>
                    <div x-html="item.widget_html"></div>
                </div>
            </div>
        </template>
    </div>
</div>
@endsection
