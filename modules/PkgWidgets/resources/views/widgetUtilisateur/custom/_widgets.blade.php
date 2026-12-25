@extends('PkgWidgets::widgetUtilisateur._widgets')

@php
    $channel = $channel ?? 'widgetUtilisateur';
    $channelSlug = $channelSlug ?? 'widgetUtilisateur';
@endphp

@section('widgetUtilisateur-widgets')
<div id="{{ $channelSlug }}-widgets-container"
     class="px-0"
     x-data="{ uiScale: {{ (float) ($initialUiScale ?? 1.0) }} }"
     :style="'--gapp-widget-scale: ' + uiScale"
     @gapp-dashboard-scale-change.window="uiScale = Number($event.detail.uiScale || 1.0)"
     @gapp-widget-col-span.window="
         const target = items.find(i => Number(i.widget_id) === Number($event.detail.widgetId));
         if (target) {
             const isTwo = Number($event.detail.colSpan) === 2;
             target.parametres = { ...(target.parametres || {}), col_span: isTwo ? 2 : 1 };
             target.widget_col_class = target.widget_type === 'card'
                 ? (isTwo ? 'widget col-lg-6 col-md-12 col-12 mb-3' : 'widget col-lg-3 col-md-6 col-12 mb-3')
                 : (isTwo ? 'widget col-lg-12 col-12 mb-3' : 'widget col-lg-6 col-12 mb-3');

             if (isTwo) {
                 const isCardGroup = target.widget_type === 'card';
                 const group = items.filter(i => (i.widget_type === 'card') === isCardGroup);
                 const rowCapacity = isCardGroup ? 4 : 2;
                 let rowStartIdx = 0;
                 let used = 0;
                 for (let idx = 0; idx < group.length; idx++) {
                     const g = group[idx];
                     if (Number(g.widget_id) === Number(target.widget_id)) {
                         if (used > 0 && (used + 2 > rowCapacity)) {
                             const rowStartWidgetId = Number(group[rowStartIdx].widget_id);
                             const withoutTarget = items.filter(i => Number(i.widget_id) !== Number(target.widget_id));
                             const insertPos = withoutTarget.findIndex(i => Number(i.widget_id) === rowStartWidgetId);
                             if (insertPos !== -1) {
                                 withoutTarget.splice(insertPos, 0, target);
                                 items = withoutTarget;
                             }
                         }
                         break;
                     }
                     const span = Number(g.parametres?.col_span || (String(g.widget_col_class || '').includes('col-lg-12') || (isCardGroup && String(g.widget_col_class || '').includes('col-lg-6')) ? 2 : 1)) === 2 ? 2 : 1;
                     if (used + span > rowCapacity) {
                         rowStartIdx = idx;
                         used = span;
                     } else {
                         used += span;
                     }
                     if (used >= rowCapacity) {
                         rowStartIdx = idx + 1;
                         used = 0;
                     }
                 }
             }
         }
     "
     @gapp-widget-reordered.window="
         const orderedIds = Array.isArray($event.detail?.orderedWidgetIds) ? $event.detail.orderedWidgetIds.map(Number) : [];
         if (orderedIds.length > 0 && Array.isArray(items)) {
             const rank = new Map(orderedIds.map((id, idx) => [id, idx]));
             items = [...items].sort((a, b) => (rank.get(Number(a.widget_id)) ?? 9999) - (rank.get(Number(b.widget_id)) ?? 9999));
         }
     ">
    <template x-if="widgetViewConfig?.preview?.active">
        <div class="alert alert-info d-flex flex-wrap align-items-center justify-content-between py-2 px-3 mb-3 shadow-sm"
             role="status"
             data-widget-preview-banner="1"
             style="gap: 0.5rem;">
            <div class="d-flex flex-wrap align-items-center" style="gap: 0.4rem;">
                <i class="fas fa-eye mr-1"></i>
                <strong>{{ __('Mode Aperçu Apprenant') }} :</strong>
                <span x-text="widgetViewConfig.preview.label || ''"></span>
                <template x-if="widgetViewConfig.preview.groupe">
                    <span class="badge badge-light text-dark border" x-text="widgetViewConfig.preview.groupe"></span>
                </template>
                <span class="small ml-1">— {{ __('Lecture seule (aucune modification des paramètres autorisée)') }}</span>
            </div>
            <button type="button"
                    class="btn btn-sm btn-light border font-weight-bold"
                    data-widget-exit-preview="1"
                    @click="$dispatch('gapp:exit-apprenant-preview', { channel: '{{ $channel }}' })">
                <i class="fas fa-sign-out-alt mr-1"></i>{{ __("Quitter l'aperçu") }}
            </button>
        </div>
    </template>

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
                    <template x-if="permissions.edit && !widgetViewConfig?.preview?.active && !item.is_obligatoire">
                        <button type="button"
                                class="btn btn-xs btn-light gapp-widget-hide-btn"
                                title="{{ __('Masquer ce widget') }}"
                                @click.stop.prevent="window.GappUI.HttpClient.post('{{ route('widgetUtilisateurs.savePreference') }}', { widget_id: item.widget_id, visible: false }).then((res) => { window.GappUI.Notifier.success(res.message); fetchItems(false); }).catch((e) => window.GappUI.Notifier.error(e.message))">
                            <i class="fas fa-times"></i>
                        </button>
                    </template>
                    <template x-if="item.is_obligatoire">
                        <span class="btn btn-xs btn-light gapp-widget-hide-btn text-primary"
                              style="cursor: default;"
                              data-widget-obligatoire-lock="1"
                              title="{{ __('Widget obligatoire (défini par le formateur)') }}">
                            <i class="fas fa-lock"></i>
                        </span>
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
                    <template x-if="permissions.edit && !widgetViewConfig?.preview?.active && !item.is_obligatoire">
                        <button type="button"
                                class="btn btn-xs btn-light gapp-widget-hide-btn"
                                title="{{ __('Masquer ce widget') }}"
                                @click.stop.prevent="window.GappUI.HttpClient.post('{{ route('widgetUtilisateurs.savePreference') }}', { widget_id: item.widget_id, visible: false }).then((res) => { window.GappUI.Notifier.success(res.message); fetchItems(false); }).catch((e) => window.GappUI.Notifier.error(e.message))">
                            <i class="fas fa-times"></i>
                        </button>
                    </template>
                    <template x-if="item.is_obligatoire">
                        <span class="btn btn-xs btn-light gapp-widget-hide-btn text-primary"
                              style="cursor: default;"
                              data-widget-obligatoire-lock="1"
                              title="{{ __('Widget obligatoire (défini par le formateur)') }}">
                            <i class="fas fa-lock"></i>
                        </span>
                    </template>
                    <div x-html="item.widget_html"></div>
                </div>
            </div>
        </template>
    </div>
</div>
@endsection
