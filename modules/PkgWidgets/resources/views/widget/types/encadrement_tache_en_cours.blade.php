@php
    $currentResult = $result ?? null;
    $canRenderData = $currentResult ? $currentResult->canRenderData() : true;
    $rowsList = $payload['rows'] ?? [];
    $rowsCount = count($rowsList);
    $stateGroups = is_array($payload['state_groups'] ?? null) ? $payload['state_groups'] : [];
    $rowFilters = is_array($payload['row_filters'] ?? null) ? $payload['row_filters'] : [];
    $indicatorFilterKeys = collect(is_array($payload['indicators'] ?? null) ? $payload['indicators'] : [])
        ->pluck('filter_key')
        ->filter(static fn ($k) => is_string($k) && $k !== '')
        ->values()
        ->all();
    $indicatorFilterCounts = ['all' => $rowsCount];
    foreach ($rowFilters as $keys) {
        foreach ((array) $keys as $fk) {
            if (is_string($fk) && $fk !== '') {
                $indicatorFilterCounts[$fk] = ($indicatorFilterCounts[$fk] ?? 0) + 1;
            }
        }
    }
    $initialOpenGroups = [];
    foreach ($stateGroups as $sg) {
        $gKey = (string) ($sg['key'] ?? '');
        if ($gKey !== '') {
            $initialOpenGroups[$gKey] = (bool) ($sg['default_open'] ?? ($gKey === 'in_progress'));
        }
    }

    $canExpand = $canRenderData && $rowsCount > 0;
    $hasFilterInput = $canRenderData && $rowsCount > 6;
    $widgetId = $widget->id ?? null;
    $widgetRef = $widget->reference ?? 'widget';
    $expandStorageKey = 'gapp_widget_expanded_' . (auth()->id() ?? 'guest') . '_' . $widgetRef;
    $indicatorFilterStorageKey = 'gapp_widget_ind_filter_' . (auth()->id() ?? 'guest') . '_' . $widgetRef;
    $initialExpanded = (bool) ($widgetUtilisateur?->is_expanded ?? false);
    $initialColSpan = (int) ($widgetUtilisateur?->getParametre('col_span', 1) ?? 1);
    $initialCollapsed = (bool) ($widgetUtilisateur?->getParametre('is_collapsed', false) ?? false);
    $savedDisplayMode = $widgetUtilisateur?->getParametre('display_mode', null);
    $initialDisplayMode = in_array($savedDisplayMode, ['title', 'indicators', 'actions', 'full'], true)
        ? $savedDisplayMode
        : ($initialCollapsed ? 'title' : 'full');
    $isPreview = !empty($isPreviewMode);
    $expandSaveUrl = (!$isPreview && $widgetId && \Illuminate\Support\Facades\Route::has('widgetUtilisateurs.savePreference'))
        ? route('widgetUtilisateurs.savePreference')
        : '';

    $resolvedColorSlug = $colorSlug ?? \Modules\PkgWidgets\Widgets\AbstractWidget::resolveSysColorSlug($widget->sysColor?->reference ?? ($bgColor ?? null), 'info');
    $resolvedIcon = str_contains((string) $icon, 'fa-') && !str_contains((string) $icon, 'fas ') && !str_contains((string) $icon, 'far ')
        ? 'fas ' . $icon
        : $icon;
@endphp

<div class="aui-widget-card"
     data-syscolor="{{ $resolvedColorSlug }}"
     @if($isPreview) data-is-preview="1" @endif
     data-display-mode="{{ $initialDisplayMode }}"
     data-expand-key="{{ $expandStorageKey }}"
     data-indicator-filter-key="{{ $indicatorFilterStorageKey }}"
     data-expand-widget-id="{{ $widgetId ?? '' }}"
     data-expand-save-url="{{ $expandSaveUrl }}"
     x-data="{
         showHelp: false,
         expanded: {{ $initialExpanded ? 'true' : 'false' }},
         colSpan: {{ $initialColSpan === 2 ? 2 : 1 }},
         isCollapsed: {{ $initialDisplayMode === 'title' ? 'true' : 'false' }},
         displayMode: @js($initialDisplayMode),
         lastOpenMode: @js($initialDisplayMode !== 'title' ? $initialDisplayMode : 'full'),
         get showIndicators() {
             return this.displayMode === 'full' || this.displayMode === 'indicators';
         },
         get showActions() {
             return this.displayMode === 'full' || this.displayMode === 'actions';
         },
         widgetQuery: '',
         activeIndicatorFilter: 'all',
         allowedIndicatorFilters: @js($indicatorFilterKeys),
         indicatorFilterCounts: @js($indicatorFilterCounts),
         openGroups: @js($initialOpenGroups),
         get activeIndicatorIsEmpty() {
             return this.activeIndicatorFilter !== 'all' && Number(this.indicatorFilterCounts[this.activeIndicatorFilter] ?? 0) === 0;
         },
         isIndicatorActive(key) {
             return this.activeIndicatorFilter === key;
         },
         indicatorPillStyle(key) {
             const active = this.activeIndicatorFilter === key;
             const dimmed = this.activeIndicatorFilter !== 'all' && !active;
             return {
                 boxShadow: active ? '0 0 0 2px var(--aui-brand)' : '',
                 opacity: dimmed ? '0.55' : '1',
             };
         },
         toggleIndicatorFilter(key) {
             if (!key) return;
             const next = (key === 'all' || this.activeIndicatorFilter === key) ? 'all' : key;
             this.activeIndicatorFilter = next;
             const storageKey = this.$root?.dataset?.indicatorFilterKey;
             if (storageKey) {
                 try { sessionStorage.setItem(storageKey, next); } catch (e) {}
             }
             if (!this.showActions) {
                 this.setDisplayMode('full');
             }
         },
         toggleGroup(key) {
             if (!key) return;
             this.openGroups[key] = !this.isGroupExpanded(key);
         },
         isGroupExpanded(key) {
             if (!key) return false;
             if ((this.widgetQuery || '').trim() !== '') {
                 return true;
             }
             if (this.activeIndicatorFilter !== 'all') {
                 return this.activeIndicatorFilter === key || String(this.activeIndicatorFilter).startsWith('projet_');
             }
             return Boolean(this.openGroups[key]);
         },
         isGroupVisible(groupKey) {
             if (this.activeIndicatorFilter === 'all') {
                 return true;
             }
             if (String(this.activeIndicatorFilter).startsWith('projet_')) {
                 return true;
             }
             return this.activeIndicatorFilter === groupKey;
         },
         matchesRow(el) {
             if (this.activeIndicatorFilter !== 'all') {
                 const keys = String(el?.dataset?.indicatorKeys || '').split(',').filter(Boolean);
                 if (!keys.includes(this.activeIndicatorFilter)) {
                     return false;
                 }
             }
             const q = (this.widgetQuery || '').trim().toLowerCase();
             if (q && !(el?.textContent || '').toLowerCase().includes(q)) {
                 return false;
             }
             return true;
         },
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
             }).then(r => r.json().catch(() => ({}))).then((res) => {
                 if (window.__gappWidgetDisplayModes && window.__gappWidgetDisplayModes[wid]) {
                     window.__gappWidgetDisplayModes[wid].pending = false;
                 }
                 if (Array.isArray(res?.ordered_widget_ids)) {
                     window.dispatchEvent(new CustomEvent('gapp-widget-reordered', { detail: { orderedWidgetIds: res.ordered_widget_ids } }));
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
         setDisplayMode(next) {
             if (!['title', 'indicators', 'actions', 'full'].includes(next) || this.displayMode === next) return;
             if (next !== 'title') {
                 this.lastOpenMode = next;
             }
             this.displayMode = next;
             this.isCollapsed = (next === 'title');
             const wid = Number(this.$root?.dataset?.expandWidgetId || 0);
             if (wid > 0) {
                 window.__gappWidgetDisplayModes = window.__gappWidgetDisplayModes || {};
                 window.__gappWidgetDisplayModes[wid] = { mode: next, pending: true, ts: Date.now() };
             }
             this.saveWidgetParams({ display_mode: next, is_collapsed: this.isCollapsed });
         },
         toggleZone(zone) {
             const nextInd = zone === 'indicators' ? !this.showIndicators : this.showIndicators;
             const nextAct = zone === 'actions' ? !this.showActions : this.showActions;
             const nextMode = nextInd && nextAct ? 'full' : (nextInd ? 'indicators' : (nextAct ? 'actions' : 'title'));
             this.setDisplayMode(nextMode);
         },
         toggleCollapse() {
             if (this.displayMode === 'title') {
                 this.setDisplayMode(this.lastOpenMode || 'full');
             } else {
                 this.lastOpenMode = this.displayMode;
                 this.setDisplayMode('title');
             }
         },
         toggleExpand() {
             this.expanded = !this.expanded;
             const d = this.$root.dataset;
             if (d.isPreview !== '1') {
                 try { localStorage.setItem(d.expandKey, this.expanded ? '1' : '0'); } catch (e) {}
             }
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
     x-init="const wid = Number($root.dataset.expandWidgetId || 0); const savedMode = wid > 0 ? window.__gappWidgetDisplayModes?.[wid] : null; if (savedMode && (savedMode.pending || (Date.now() - savedMode.ts) < 5000)) { displayMode = savedMode.mode; isCollapsed = (savedMode.mode === 'title'); if (savedMode.mode !== 'title') { lastOpenMode = savedMode.mode; } } if (!$root.dataset.expandSaveUrl && $root.dataset.isPreview !== '1') { try { expanded = localStorage.getItem($root.dataset.expandKey) === '1'; } catch (e) {} } const fKey = $root.dataset.indicatorFilterKey; if (fKey && Array.isArray(allowedIndicatorFilters) && allowedIndicatorFilters.length > 0) { try { const sf = sessionStorage.getItem(fKey); if (sf && (sf === 'all' || allowedIndicatorFilters.includes(sf))) { activeIndicatorFilter = sf; } } catch (e) {} }">

    {{-- En-tête harmonisé ActiveUI --}}
    <div class="aui-widget-header aui-widget-drag-handle pr-11"
         data-widget-zone-title="1">
        <div class="flex min-w-0 flex-1 items-center gap-2">
            <i class="fas fa-grip-vertical shrink-0 text-[11px] opacity-40" aria-hidden="true"></i>
            <span class="aui-widget-icon h-7 w-7 text-xs">
                <i class="{{ $resolvedIcon }}"></i>
            </span>
            <h3 class="truncate text-sm font-semibold" style="color: var(--aui-text);" title="{{ $title }}">
                {{ $title }}
            </h3>
        </div>

        <div class="flex shrink-0 items-center gap-1">
            @if($canExpand)
                <button type="button"
                        class="aui-btn aui-btn-ghost aui-btn-icon-sm"
                        x-show="showActions"
                        :title="expanded ? '{{ __('Réduire la hauteur de la liste') }}' : '{{ __('Déplier toute la liste') }}'"
                        @click.stop="toggleExpand()">
                    <i class="fas text-[11px]" :class="expanded ? 'fa-angle-double-up' : 'fa-angle-double-down'"></i>
                </button>
            @endif
            @include('PkgWidgets::widget.types._data_literacy_header')
            @if($widgetId && $expandSaveUrl)
                <button type="button"
                        class="aui-btn aui-btn-ghost aui-btn-icon-sm"
                        :title="colSpan === 2 ? '{{ __('Passer à 1 colonne') }}' : '{{ __('Passer à 2 colonnes') }}'"
                        @click.stop="toggleColSpan()">
                    <i class="fas fa-columns text-[11px]"></i>
                </button>
            @endif
            @include('PkgWidgets::widget.types._display_mode_controls')
        </div>
    </div>

    @include('PkgWidgets::widget.types._etat_notice')
    @include('PkgWidgets::widget.types._literacy_box')

    @if($canRenderData)
        <div data-widget-zone-indicators="1" x-show="showIndicators" x-cloak>
            @include('PkgWidgets::widget.types._widget_indicators_zone', ['rowsCount' => $rowsCount])
        </div>

        <div data-widget-zone-actions="1" x-show="showActions" x-cloak>
            @include('PkgWidgets::widget.types._encadrement_summaries')

            @if($hasFilterInput)
                <div class="border-b px-3 py-2" style="background-color: var(--aui-surface-subtle); border-color: var(--aui-border);">
                    <div class="relative">
                        <i class="fas fa-search pointer-events-none absolute left-2.5 top-1/2 -translate-y-1/2 text-[11px]" style="color: var(--aui-text-muted);"></i>
                        <input type="text"
                               class="aui-input aui-input-sm pl-7 pr-7"
                               data-widget-filter-input="1"
                               x-model="widgetQuery"
                               placeholder="{{ __('Filtrer les apprenants...') }}">
                        <button type="button"
                                x-show="widgetQuery.length > 0"
                                x-cloak
                                @click="widgetQuery = ''"
                                class="absolute right-2 top-1/2 -translate-y-1/2 text-[11px] opacity-65 hover:opacity-100"
                                style="color: var(--aui-text-muted);">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                </div>
            @endif

            <div class="overflow-x-auto aui-widget-scroll gapp-widget-scroll-body {{ $initialExpanded ? 'is-expanded' : '' }}" :class="{ 'is-expanded': expanded }">
                @forelse($stateGroups as $group)
                    @php
                        $gKey = (string) ($group['key'] ?? 'other');
                        $gRows = is_array($group['rows'] ?? null) ? $group['rows'] : [];
                        $gRowFilters = is_array($group['row_filters'] ?? null) ? $group['row_filters'] : [];
                        $gColor = (string) ($group['color'] ?? 'secondary');
                    @endphp
                    <section class="border-b last:border-b-0"
                             style="border-color: var(--aui-border);"
                             data-encadrement-group="{{ $gKey }}"
                             x-show="isGroupVisible('{{ $gKey }}')">
                        <button type="button"
                                class="aui-widget-section-bar flex w-full items-center justify-between gap-2 px-3 py-2 text-left transition hover:brightness-95"
                                @click="toggleGroup('{{ $gKey }}')">
                            <div class="flex min-w-0 items-center gap-2">
                                <i class="fas text-[11px] opacity-70" :class="isGroupExpanded('{{ $gKey }}') ? 'fa-chevron-down' : 'fa-chevron-right'"></i>
                                <span class="aui-syscolor-badge" data-syscolor="{{ $gColor }}">
                                    <i class="{{ $group['icon'] ?? 'fas fa-folder' }}"></i>
                                    <span>{{ $group['label'] ?? $gKey }}</span>
                                </span>
                            </div>
                            <div class="flex shrink-0 items-center gap-1.5 aui-tabular">
                                <span class="aui-badge aui-badge-neutral">{{ $group['count'] ?? count($gRows) }}</span>
                                <span class="text-[11px] font-semibold" style="color: var(--aui-text-muted);">{{ $group['pct'] ?? 0 }}%</span>
                            </div>
                        </button>

                        <div x-show="isGroupExpanded('{{ $gKey }}')" x-cloak>
                            <table class="aui-table">
                                <tbody>
                                    @foreach($gRows as $rIndex => $row)
                                        @php
                                            $rowKeys = implode(',', array_filter(array_map('strval', (array) ($gRowFilters[$rIndex] ?? []))));
                                        @endphp
                                        <tr @if($rowKeys !== '') data-indicator-keys="{{ $rowKeys }}" @endif
                                            x-show="matchesRow($el)">
                                            @foreach($row as $cell)
                                                <td>@include('PkgWidgets::widget.types._cell', ['cell' => $cell])</td>
                                            @endforeach
                                        </tr>
                                    @endforeach
                                </tbody>
                            </table>
                        </div>
                    </section>
                @empty
                    <div class="py-6 text-center text-xs" style="color: var(--aui-text-muted);">
                        {{ __('Aucune donnée à afficher.') }}
                    </div>
                @endforelse

                @if($rowsCount > 0 && !empty($indicatorFilterKeys))
                    <div x-show="activeIndicatorIsEmpty" x-cloak class="py-5 text-center text-xs" style="color: var(--aui-text-muted);">
                        <span>{{ __('Aucun élément pour cet indicateur.') }}</span>
                        <button type="button"
                                class="aui-btn aui-btn-soft aui-btn-xs ml-2"
                                @click.stop="toggleIndicatorFilter('all')">
                            {{ __('Afficher tout') }}
                        </button>
                    </div>
                @endif
            </div>

            @if(!empty($payload['link']))
                <div class="aui-card-footer text-xs">
                    <a href="{{ $payload['link'] }}"
                       class="ml-auto inline-flex items-center gap-1 font-semibold underline-offset-2 hover:underline"
                       style="color: var(--aui-link);"
                       target="_blank" rel="noopener">
                        <span>{{ __('Voir tout') }}</span>
                        <i class="fas fa-arrow-right text-[11px]"></i>
                    </a>
                </div>
            @endif
        </div>
    @endif
</div>
