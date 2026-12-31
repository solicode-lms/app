@extends('PkgWidgets::widgetUtilisateur._widgets')

@php
    $channel = $channel ?? 'widgetUtilisateur';
    $channelSlug = $channelSlug ?? 'widgetUtilisateur';
@endphp

@section('widgetUtilisateur-widgets')
<div id="{{ $channelSlug }}-widgets-container"
     class="aui-widget-scaled space-y-4"
     x-data="{ uiScale: {{ (float) ($initialUiScale ?? 1.0) }} }"
     :style="{ '--aui-widget-scale': uiScale, '--gapp-widget-scale': uiScale }"
     @gapp-dashboard-scale-change.window="uiScale = Number($event.detail.uiScale || 1.0)"
     @gapp-widget-col-span.window="
         const target = items.find(i => Number(i.widget_id) === Number($event.detail.widgetId));
         if (target) {
             const isTwo = Number($event.detail.colSpan) === 2;
             target.parametres = { ...(target.parametres || {}), col_span: isTwo ? 2 : 1 };
             target.widget_col_class = target.widget_type === 'card'
                 ? (isTwo ? 'col-span-1 md:col-span-2 lg:col-span-2' : 'col-span-1')
                 : (isTwo ? 'col-span-1 lg:col-span-2' : 'col-span-1');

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
                     const span = Number(g.parametres?.col_span || (String(g.widget_col_class || '').includes('lg:col-span-2') ? 2 : 1)) === 2 ? 2 : 1;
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
     "
     @gapp-widget-auto-mode-changed.window="fetchItems(false)"
     @gapp-reveal-target-widgets.window="
         const targets = Array.isArray($event.detail?.targets) ? $event.detail.targets : [];
         if (targets.length === 0 || !Array.isArray(items)) return;
         const queryParams = new URLSearchParams();
         queryParams.set('force_show', '1');
         if (typeof filters === 'object' && filters) {
             Object.entries(filters).forEach(([k, v]) => { if (v !== '' && v !== null && v !== undefined) queryParams.set(k, String(v)); });
         }
         const renderBase = '{{ route('widgetUtilisateurs.renderSingle', ['widget' => '__WID__']) }}';
         targets.forEach((refKey, idx) => {
             const item = items.find(i => i.widget_key === refKey);
             if (!item) return;
             const scrollToWidget = () => {
                 if (idx !== 0) return;
                 $nextTick(() => {
                     const el = document.querySelector('[data-widget-ref-shell=&quot;' + refKey + '&quot;]');
                     if (el) el.scrollIntoView({ behavior: 'smooth', block: 'start' });
                 });
             };
             if (item.auto_hidden || !item.widget_html) {
                 const url = renderBase.replace('__WID__', String(item.widget_id)) + '?' + queryParams.toString();
                 fetch(url, { credentials: 'same-origin', headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
                     .then(r => r.json())
                     .then((res) => {
                         if (res && res.success) {
                             item.widget_html = res.widget_html || '';
                             item.auto_hidden = false;
                             scrollToWidget();
                         }
                     })
                     .catch(() => {});
             } else {
                 scrollToWidget();
             }
         });
     ">

    {{-- Bandeau Mode Aperçu Apprenant --}}
    <template x-if="widgetViewConfig?.preview?.active">
        <div class="flex flex-wrap items-center justify-between gap-2 rounded-lg border px-4 py-2.5 text-xs"
             role="status"
             data-widget-preview-banner="1"
             style="background-color: var(--aui-status-info-soft); border-color: var(--aui-status-info-border); color: var(--aui-status-info-text);">
            <div class="flex flex-wrap items-center gap-2">
                <i class="fas fa-eye"></i>
                <strong>{{ __('Mode Aperçu Apprenant') }} :</strong>
                <span x-text="widgetViewConfig.preview.label || ''"></span>
                <template x-if="widgetViewConfig.preview.groupe">
                    <span class="aui-badge aui-badge-neutral" x-text="widgetViewConfig.preview.groupe"></span>
                </template>
                <span class="opacity-85">— {{ __('Lecture seule (aucune modification des paramètres autorisée)') }}</span>
            </div>
            <button type="button"
                    class="aui-btn aui-btn-secondary aui-btn-xs font-semibold"
                    data-widget-exit-preview="1"
                    @click="$dispatch('gapp:exit-apprenant-preview', { channel: '{{ $channel }}' })">
                <i class="fas fa-sign-out-alt"></i>{{ __("Quitter l'aperçu") }}
            </button>
        </div>
    </template>

    {{-- État vide --}}
    <template x-if="!loading && items.length === 0">
        <x-ui.empty-state
            icon="fas fa-th-large"
            title="{{ __('Aucun widget visible pour le moment.') }}"
            description="{{ __('Activez ou réorganisez vos widgets depuis la Vue Tableau.') }}">
            <button type="button" class="aui-btn aui-btn-soft aui-btn-sm" @click="setViewType('table')">
                <i class="fas fa-table"></i>{{ __('Gérer les widgets dans la Vue Tableau') }}
            </button>
        </x-ui.empty-state>
    </template>

    {{-- Rangée 1 : Cartes KPI (grille compacte ActiveUI 4 colonnes sur grand écran) --}}
    <div class="grid grid-cols-1 gap-3 sm:grid-cols-2 lg:grid-cols-4 widgets_container"
         x-show="items.some(i => i.widget_type === 'card')">
        <template x-for="item in items.filter(i => i.widget_type === 'card')" :key="'wc-' + (item.widget_id || item.id)">
            <div :class="[item.widget_col_class || 'col-span-1', dragRowClass(item)]"
                 data-gapp-drag-item
                 :data-id="item.widget_id || item.id"
                 :draggable="canDragOrdre(item)"
                 @dragstart="dragStartOrdre($event, item)"
                 @dragover="dragOverOrdre($event, item)"
                 @drop="dropOrdre($event, item)"
                 @dragend="dragEndOrdre()">
                <div class="aui-widget-shell">
                    <template x-if="permissions.edit && !widgetViewConfig?.preview?.active && !item.is_obligatoire">
                        <button type="button"
                                class="aui-btn aui-btn-ghost aui-btn-icon-sm aui-widget-hide-btn"
                                title="{{ __('Masquer ce widget') }}"
                                @click.stop.prevent="window.GappUI.HttpClient.post('{{ route('widgetUtilisateurs.savePreference') }}', { widget_id: item.widget_id, visible: false }).then((res) => { window.GappUI.Notifier.success(res.message); fetchItems(false); }).catch((e) => window.GappUI.Notifier.error(e.message))">
                            <i class="fas fa-times"></i>
                        </button>
                    </template>
                    <template x-if="item.is_obligatoire">
                        <span class="aui-btn aui-btn-ghost aui-btn-icon-sm aui-widget-hide-btn cursor-default"
                              style="color: var(--aui-brand);"
                              data-widget-obligatoire-lock="1"
                              title="{{ __('Widget obligatoire (défini par le formateur)') }}">
                            <i class="fas fa-lock text-[11px]"></i>
                        </span>
                    </template>
                    <div class="h-full" x-html="item.widget_html"></div>
                </div>
            </div>
        </template>
    </div>

    {{-- Rangée 2 : Widgets Tableaux, Listes & Graphiques (2 colonnes par défaut, drag par l'en-tête) --}}
    <div class="grid grid-cols-1 gap-4 lg:grid-cols-2 widgets_container"
         x-show="items.some(i => i.widget_type !== 'card' && !i.auto_hidden)">
        <template x-for="item in items.filter(i => i.widget_type !== 'card' && !i.auto_hidden)" :key="'wt-' + (item.widget_id || item.id)">
            <div :class="[item.widget_col_class || 'col-span-1', 'gapp-drag-header-only', canDragOrdre(item) ? 'gapp-can-drag' : '', dragRowClass(item)]"
                 data-gapp-drag-item
                 :data-id="item.widget_id || item.id"
                 :data-widget-ref-shell="item.widget_key"
                 draggable="false"
                 @mousedown="if (canDragOrdre(item) && $event.target.closest('.aui-widget-drag-handle') && !$event.target.closest('button, a, input, select')) { $el.draggable = true; } else { $el.draggable = false; }"
                 @mouseup="$el.draggable = false"
                 @dragstart="dragStartOrdre($event, item)"
                 @dragover="dragOverOrdre($event, item)"
                 @drop="dropOrdre($event, item)"
                 @dragend="$el.draggable = false; dragEndOrdre()">
                <div class="aui-widget-shell">
                    <template x-if="permissions.edit && !widgetViewConfig?.preview?.active && !item.is_obligatoire">
                        <button type="button"
                                class="aui-btn aui-btn-ghost aui-btn-icon-sm aui-widget-hide-btn"
                                title="{{ __('Masquer ce widget') }}"
                                @click.stop.prevent="window.GappUI.HttpClient.post('{{ route('widgetUtilisateurs.savePreference') }}', { widget_id: item.widget_id, visible: false }).then((res) => { window.GappUI.Notifier.success(res.message); fetchItems(false); }).catch((e) => window.GappUI.Notifier.error(e.message))">
                            <i class="fas fa-times"></i>
                        </button>
                    </template>
                    <template x-if="item.is_obligatoire">
                        <span class="aui-btn aui-btn-ghost aui-btn-icon-sm aui-widget-hide-btn cursor-default"
                              style="color: var(--aui-brand);"
                              data-widget-obligatoire-lock="1"
                              title="{{ __('Widget obligatoire (défini par le formateur)') }}">
                            <i class="fas fa-lock text-[11px]"></i>
                        </span>
                    </template>
                    <div x-html="item.widget_html"></div>
                </div>
            </div>
        </template>
    </div>

    @if(empty($isMany))
        @include('PkgWidgets::widget.types._widget_detail_modal')
        @if(\Illuminate\Support\Facades\Route::has('discussions.workspace'))
            <x-ui.discussion-modal
                id="dashboard-discussions-modal"
                name="dashboard-discussions"
                channel="dashboard-discussions"
                :title="__('Discussions')"
            />
        @endif
    @endif
</div>
@endsection
