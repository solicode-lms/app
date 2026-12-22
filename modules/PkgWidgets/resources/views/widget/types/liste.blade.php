@php
    $currentResult = $result ?? null;
    $canRenderData = $currentResult ? $currentResult->canRenderData() : true;
    $itemsList = $payload['items'] ?? [];
    $itemsCount = count($itemsList);
    $canExpand = $canRenderData && $itemsCount > 0;
    $hasFilterInput = $canRenderData && $itemsCount > 6;
    $widgetId = $widget->id ?? null;
    $widgetRef = $widget->reference ?? 'widget';
    $expandStorageKey = 'gapp_widget_expanded_' . (auth()->id() ?? 'guest') . '_' . $widgetRef;
    $initialExpanded = (bool) ($widgetUtilisateur?->is_expanded ?? false);
    $initialColSpan = (int) ($widgetUtilisateur?->getParametre('col_span', 1) ?? 1);
    $initialCollapsed = (bool) ($widgetUtilisateur?->getParametre('is_collapsed', false) ?? false);
    $savedDisplayMode = $widgetUtilisateur?->getParametre('display_mode', null);
    $initialDisplayMode = in_array($savedDisplayMode, ['title', 'indicators', 'full'], true)
        ? $savedDisplayMode
        : ($initialCollapsed ? 'title' : 'full');
    $expandSaveUrl = ($widgetId && \Illuminate\Support\Facades\Route::has('widgetUtilisateurs.savePreference'))
        ? route('widgetUtilisateurs.savePreference')
        : '';
@endphp
<div class="card mb-0 {{ $initialDisplayMode === 'title' ? 'collapsed-card' : '' }}"
     data-display-mode="{{ $initialDisplayMode }}"
     data-expand-key="{{ $expandStorageKey }}"
     data-expand-widget-id="{{ $widgetId ?? '' }}"
     data-expand-save-url="{{ $expandSaveUrl }}"
     x-data="{
         showHelp: false,
         expanded: {{ $initialExpanded ? 'true' : 'false' }},
         colSpan: {{ $initialColSpan === 2 ? 2 : 1 }},
         isCollapsed: {{ $initialDisplayMode === 'title' ? 'true' : 'false' }},
         displayMode: @js($initialDisplayMode),
         widgetQuery: '',
         saveWidgetParams(params) {
             const d = this.$root.dataset;
             if (!d.expandSaveUrl || !d.expandWidgetId) return;
             const wid = Number(d.expandWidgetId);
             window.dispatchEvent(new CustomEvent('gapp-widget-pref-changing', { detail: { widgetId: wid } }));
             fetch(d.expandSaveUrl, {
                 method: 'POST',
                 credentials: 'same-origin',
                 headers: {
                     'Accept': 'application/json',
                     'Content-Type': 'application/json',
                     'X-Requested-With': 'XMLHttpRequest',
                     'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.getAttribute('content') || ''
                 },
                 body: JSON.stringify({ widget_id: wid, parametres: params })
             }).then(() => {
                 if (window.__gappWidgetDisplayModes && window.__gappWidgetDisplayModes[wid]) {
                     window.__gappWidgetDisplayModes[wid].pending = false;
                 }
                 window.dispatchEvent(new CustomEvent('gapp-widget-pref-saved', { detail: { widgetId: wid } }));
             }).catch(function () {});
         },
         toggleColSpan() {
             this.colSpan = this.colSpan === 2 ? 1 : 2;
             const d = this.$root.dataset;
             window.dispatchEvent(new CustomEvent('gapp-widget-col-span', {
                 detail: { widgetId: Number(d.expandWidgetId), colSpan: this.colSpan }
             }));
             this.saveWidgetParams({ col_span: this.colSpan });
         },
         cycleDisplayMode() {
             const next = this.displayMode === 'full' ? 'indicators' : (this.displayMode === 'indicators' ? 'title' : 'full');
             this.displayMode = next;
             this.isCollapsed = (next === 'title');
             const wid = Number(this.$root?.dataset?.expandWidgetId || 0);
             if (wid > 0) {
                 window.__gappWidgetDisplayModes = window.__gappWidgetDisplayModes || {};
                 window.__gappWidgetDisplayModes[wid] = { mode: next, pending: true, ts: Date.now() };
             }
             this.saveWidgetParams({ display_mode: next, is_collapsed: this.isCollapsed });
         },
         displayModeTitle() {
             if (this.displayMode === 'full') return '{{ __('Mode : Titre + Indicateur + Actions (cliquer pour : Titre + Indicateur)') }}';
             if (this.displayMode === 'indicators') return '{{ __('Mode : Titre + Indicateur (cliquer pour : Titre seul)') }}';
             return '{{ __('Mode : Titre seul (cliquer pour : Tout afficher)') }}';
         },
         displayModeIcon() {
             if (this.displayMode === 'full') return 'fa-minus';
             if (this.displayMode === 'indicators') return 'fa-sliders-h';
             return 'fa-plus';
         },
         toggleCollapse() {
             this.cycleDisplayMode();
         },
         toggleExpand() {
             this.expanded = !this.expanded;
             const d = this.$root.dataset;
             try { localStorage.setItem(d.expandKey, this.expanded ? '1' : '0'); } catch (e) {}
             if (d.expandSaveUrl && d.expandWidgetId) {
                 fetch(d.expandSaveUrl, {
                     method: 'POST',
                     credentials: 'same-origin',
                     headers: {
                         'Accept': 'application/json',
                         'Content-Type': 'application/json',
                         'X-Requested-With': 'XMLHttpRequest',
                         'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.getAttribute('content') || ''
                     },
                     body: JSON.stringify({ widget_id: Number(d.expandWidgetId), is_expanded: this.expanded })
                 }).catch(function () {});
             }
         }
     }"
     x-init="const wid = Number($root.dataset.expandWidgetId || 0); const savedMode = wid > 0 ? window.__gappWidgetDisplayModes?.[wid] : null; if (savedMode && (savedMode.pending || (Date.now() - savedMode.ts) < 5000)) { displayMode = savedMode.mode; isCollapsed = (savedMode.mode === 'title'); } if (!$root.dataset.expandSaveUrl) { try { expanded = localStorage.getItem($root.dataset.expandKey) === '1'; } catch (e) {} }">
    <div class="card-header" data-widget-zone-title="1" style="background-color: {{ $bgColor }}; color: {{ $textColor }};">
        <h3 class="card-title mb-0">
            <i class="{{ str_contains($icon, 'fa-') && !str_contains($icon, 'fas ') && !str_contains($icon, 'far ') ? 'fas ' . $icon : $icon }} mr-1"></i>
            {{ $title }}
        </h3>
        <div class="card-tools d-flex align-items-center pr-4">
            @if($canExpand)
                <button type="button"
                        class="btn btn-tool"
                        style="color: {{ $textColor }};"
                        x-show="displayMode === 'full'"
                        :title="expanded ? '{{ __('Réduire') }}' : '{{ __('Agrandir') }}'"
                        @click.stop="toggleExpand()">
                    <i class="fas" :class="expanded ? 'fa-compress-alt' : 'fa-expand-alt'"></i>
                </button>
            @endif
            @include('PkgWidgets::widget.types._data_literacy_header')
            @if($widgetId && $expandSaveUrl)
                <button type="button"
                        class="btn btn-tool"
                        style="color: {{ $textColor }};"
                        :title="colSpan === 2 ? '{{ __('Passer à 1 colonne') }}' : '{{ __('Passer à 2 colonnes') }}'"
                        @click.stop="toggleColSpan()">
                    <i class="fas fa-arrows-alt-h"></i>
                </button>
            @endif
            <button type="button"
                    class="btn btn-tool"
                    style="color: {{ $textColor }};"
                    data-widget-cycle-mode-btn="1"
                    :title="displayModeTitle()"
                    @click.stop="cycleDisplayMode()">
                <i class="fas" :class="displayModeIcon()"></i>
            </button>
        </div>
    </div>
    @include('PkgWidgets::widget.types._etat_notice')
    @if($canRenderData)
        <div data-widget-zone-indicators="1" x-show="displayMode !== 'title'" x-cloak>
            @include('PkgWidgets::widget.types._widget_indicators_zone', ['itemsCount' => $itemsCount])
        </div>
        <div data-widget-zone-actions="1" x-show="displayMode === 'full'" x-cloak>
        @if($hasFilterInput)
            <div class="px-2 py-1 border-bottom bg-light">
                <div class="input-group input-group-xs">
                    <input type="text"
                           class="form-control form-control-sm"
                           data-widget-filter-input="1"
                           x-model="widgetQuery"
                           placeholder="{{ __('Filtrer dans ce widget...') }}">
                    <div class="input-group-append" x-show="widgetQuery.length > 0" x-cloak>
                        <button type="button" class="btn btn-sm btn-default" @click="widgetQuery = ''">
                            <i class="fas fa-times text-muted"></i>
                        </button>
                    </div>
                </div>
            </div>
        @endif
        <div class="card-body p-0 gapp-widget-scroll-body {{ $initialExpanded ? 'is-expanded' : '' }}" :class="{ 'is-expanded': expanded }">
            <ul class="list-group list-group-flush">
                @forelse($itemsList as $row)
                    <li class="list-group-item"
                        x-show="!widgetQuery || $el.textContent.toLowerCase().includes(widgetQuery.trim().toLowerCase())">
                        @if(is_array($row) && array_key_exists('text', $row))
                            <div class="d-flex justify-content-between align-items-center">
                                <div>
                                    @if(!empty($row['badge']))
                                        <span class="badge {{ $row['badge_class'] ?? 'badge-info' }} mr-1">{{ $row['badge'] }}</span>
                                    @endif
                                    <span>{{ $row['text'] }}</span>
                                </div>
                                @if(!empty($row['action']))
                                    <div>@include('PkgWidgets::widget.types._cell', ['cell' => $row['action']])</div>
                                @endif
                            </div>
                        @else
                            @include('PkgWidgets::widget.types._cell', ['cell' => $row])
                        @endif
                    </li>
                @empty
                    <li class="list-group-item text-center text-muted">{{ __('Aucune donnée.') }}</li>
                @endforelse
            </ul>
        </div>
        @if(!empty($payload['is_truncated']) || !empty($payload['link']))
            <div class="card-footer py-2 d-flex justify-content-between align-items-center small">
                <span class="text-muted">
                    @if(!empty($payload['is_truncated']))
                        {{ __('Affichage limité aux :limit premiers sur :total.', ['limit' => $payload['display_limit'] ?? 50, 'total' => $payload['total_items_count'] ?? $itemsCount]) }}
                    @endif
                </span>
                @if(!empty($payload['link']))
                    <a href="{{ $payload['link'] }}"
                       class="text-info font-weight-bold ml-auto"
                       @if(!empty($payload['link_external']) || str_contains((string) $payload['link'], 'realisationTaches')) target="_blank" rel="noopener" @endif>
                        {{ __('Voir tout') }} <i class="fas fa-arrow-circle-right ml-1"></i>
                    </a>
                @endif
            </div>
        @endif
        </div>
    @endif
</div>
