@if(!isset($payload['treated_rows']))
    @include('PkgWidgets::widget.types.table')
@else
@php
    $currentResult = $result ?? null;
    $canRenderData = $currentResult ? $currentResult->canRenderData() : true;
    $rowsList = $payload['rows'] ?? [];
    $treatedRowsList = $payload['treated_rows'] ?? [];
    $rowApprenantIds = $payload['row_apprenant_ids'] ?? [];
    $treatedRowApprenantIds = $payload['treated_row_apprenant_ids'] ?? [];
    $apprenantFilterOptions = $payload['apprenant_filter_options'] ?? ['active' => [], 'treated' => []];
    $rowsCount = (int) ($payload['count'] ?? count($rowsList));
    $treatedCount = (int) ($payload['treated_count'] ?? count($treatedRowsList));
    $defaultTab = $payload['default_tab'] ?? ($rowsCount > 0 ? 'active' : 'treated');
    $canExpand = $canRenderData && ($rowsCount > 0 || $treatedCount > 0);
    $hasFilterInput = $canRenderData && ($rowsCount > 6 || $treatedCount > 6);
    $widgetId = $widget->id ?? null;
    $widgetRef = $widget->reference ?? 'widget';
    $expandStorageKey = 'gapp_widget_expanded_' . (auth()->id() ?? 'guest') . '_' . $widgetRef;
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

    $resolvedTone = $tone ?? \Modules\PkgWidgets\Widgets\AbstractWidget::resolveActiveUiTone($bgColor ?? null);
    $tonePrefix = $resolvedTone === 'brand' ? '--aui-brand' : "--aui-status-{$resolvedTone}";
    $accentColor = "var({$tonePrefix})";
    $softBg = "var({$tonePrefix}-soft)";
    $softText = $resolvedTone === 'brand' ? 'var(--aui-brand-soft-text)' : "var({$tonePrefix}-text)";
    $resolvedIcon = str_contains((string) $icon, 'fa-') && !str_contains((string) $icon, 'fas ') && !str_contains((string) $icon, 'far ')
        ? 'fas ' . $icon
        : $icon;
@endphp

<div class="aui-card overflow-hidden"
     style="border-top: 3px solid {{ $accentColor }};"
     @if($isPreview) data-is-preview="1" @endif
     data-display-mode="{{ $initialDisplayMode }}"
     data-expand-key="{{ $expandStorageKey }}"
     data-expand-widget-id="{{ $widgetId ?? '' }}"
     data-expand-save-url="{{ $expandSaveUrl }}"
     x-data="{
         showHelp: false,
         activeTab: @js($defaultTab),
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
         selectedApprenantId: '',
         apprenantMenuOpen: false,
         apprenantOptions: @js($apprenantFilterOptions),
         get currentApprenantOptions() {
             return this.apprenantOptions?.[this.activeTab] || [];
         },
         get filteredApprenantOptions() {
             const q = (this.widgetQuery || '').trim().toLowerCase();
             const selected = this.currentApprenantOptions.find(o => String(o.id) === String(this.selectedApprenantId));
             if (!q || (selected && q === selected.label.toLowerCase())) {
                 return this.currentApprenantOptions;
             }
             return this.currentApprenantOptions.filter(o => o.label.toLowerCase().includes(q));
         },
         setApprenantFilter(id, label = '') {
             this.selectedApprenantId = String(id || '');
             this.widgetQuery = this.selectedApprenantId ? String(label || '') : '';
             this.apprenantMenuOpen = false;
             const wid = Number(this.$root?.dataset?.expandWidgetId || 0);
             if (wid > 0) {
                 window.__gappW06ApprenantFilter = window.__gappW06ApprenantFilter || {};
                 window.__gappW06ApprenantFilter[wid] = {
                     id: this.selectedApprenantId,
                     query: this.widgetQuery,
                     ts: Date.now(),
                 };
             }
         },
         onFilterInput(val) {
             this.widgetQuery = String(val || '');
             this.selectedApprenantId = '';
             this.apprenantMenuOpen = true;
             const wid = Number(this.$root?.dataset?.expandWidgetId || 0);
             if (wid > 0) {
                 window.__gappW06ApprenantFilter = window.__gappW06ApprenantFilter || {};
                 window.__gappW06ApprenantFilter[wid] = {
                     id: '',
                     query: this.widgetQuery,
                     ts: Date.now(),
                 };
             }
         },
         clearFilter() {
             this.setApprenantFilter('', '');
         },
         matchesFilters(el) {
             if (this.selectedApprenantId && String(el.dataset.apprenantId || '') !== String(this.selectedApprenantId)) {
                 return false;
             }
             if (!this.selectedApprenantId) {
                 const q = (this.widgetQuery || '').trim().toLowerCase();
                 if (q && !el.textContent.toLowerCase().includes(q)) {
                     return false;
                 }
             }
             return true;
         },
         setActiveTab(tab) {
             this.activeTab = tab;
             this.apprenantMenuOpen = false;
             if (this.selectedApprenantId && !this.currentApprenantOptions.some(o => String(o.id) === String(this.selectedApprenantId))) {
                 this.setApprenantFilter('', '');
             }
             const wid = Number(this.$root?.dataset?.expandWidgetId || 0);
             if (wid > 0) {
                 window.__gappW06ActiveTab = window.__gappW06ActiveTab || {};
                 window.__gappW06ActiveTab[wid] = { tab, ts: Date.now() };
             }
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
     x-init="
         const wid = Number($root.dataset.expandWidgetId || 0);
         const savedMode = wid > 0 ? window.__gappWidgetDisplayModes?.[wid] : null;
         if (savedMode && (savedMode.pending || (Date.now() - savedMode.ts) < 5000)) {
             displayMode = savedMode.mode;
             isCollapsed = (savedMode.mode === 'title');
             if (savedMode.mode !== 'title') { lastOpenMode = savedMode.mode; }
         }
         const savedTab = wid > 0 ? window.__gappW06ActiveTab?.[wid] : null;
         if (savedTab && (Date.now() - savedTab.ts) < 15000) {
             if (savedTab.tab === 'treated' && {{ $treatedCount }} > 0) {
                 activeTab = 'treated';
             } else if (savedTab.tab === 'active' && {{ $rowsCount }} > 0) {
                 activeTab = 'active';
             }
         }
         const savedApp = wid > 0 ? window.__gappW06ApprenantFilter?.[wid] : null;
         if (savedApp && (Date.now() - savedApp.ts) < 60000) {
             const opts = apprenantOptions?.[activeTab] || [];
             if (savedApp.id) {
                 const matched = opts.find(o => String(o.id) === String(savedApp.id));
                 if (matched) {
                     selectedApprenantId = String(matched.id);
                     widgetQuery = matched.label;
                 }
             } else if (savedApp.query) {
                 widgetQuery = String(savedApp.query);
             }
         }
         if (!$root.dataset.expandSaveUrl && $root.dataset.isPreview !== '1') {
             try { expanded = localStorage.getItem($root.dataset.expandKey) === '1'; } catch (e) {}
         }
     ">

    {{-- En-tête doux ActiveUI --}}
    <div class="aui-card-header aui-widget-drag-handle pr-11"
         data-widget-zone-title="1"
         style="background-color: {{ $softBg }};">
        <div class="flex min-w-0 flex-1 items-center gap-2">
            <i class="fas fa-grip-vertical shrink-0 text-[11px] opacity-40" aria-hidden="true"></i>
            <span class="inline-flex h-7 w-7 shrink-0 items-center justify-center rounded-md text-xs"
                  style="background-color: var(--aui-surface); color: {{ $softText }};">
                <i class="{{ $resolvedIcon }}"></i>
            </span>
            <h3 class="truncate text-sm font-semibold" style="color: var(--aui-text);">{{ $title }}</h3>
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

    @if($canRenderData)
        <div data-widget-zone-indicators="1" x-show="showIndicators" x-cloak>
            @include('PkgWidgets::widget.types._widget_indicators_zone', ['rowsCount' => $rowsCount])
        </div>

        <div data-widget-zone-actions="1" x-show="showActions" x-cloak>
            <div class="flex flex-wrap items-center justify-between gap-2 border-b px-3.5 py-2"
                 style="background-color: var(--aui-surface-subtle); border-color: var(--aui-border);">
                <div class="inline-flex items-center gap-1" role="group">
                    <button type="button"
                            class="aui-btn aui-btn-xs"
                            data-w06-tab="active"
                            :class="activeTab === 'active' ? 'aui-btn-danger-soft font-semibold' : 'aui-btn-secondary'"
                            @click="setActiveTab('active')">
                        <i class="fas fa-hands-helping"></i>{{ __('À accompagner') }} (<span class="aui-tabular">{{ $rowsCount }}</span>)
                    </button>
                    <button type="button"
                            class="aui-btn aui-btn-xs"
                            data-w06-tab="treated"
                            :class="activeTab === 'treated' ? 'aui-btn-success-soft font-semibold' : 'aui-btn-secondary'"
                            @click="setActiveTab('treated')">
                        <i class="fas fa-check-circle"></i>{{ __('Traités') }} (<span class="aui-tabular">{{ $treatedCount }}</span>)
                    </button>
                </div>

                {{-- Filtre combiné apprenant ActiveUI --}}
                <div class="relative w-full max-w-xs sm:w-64"
                     @click.outside="apprenantMenuOpen = false"
                     x-show="currentApprenantOptions.length > 1 || selectedApprenantId || widgetQuery || {{ $hasFilterInput ? 'true' : 'false' }}">
                    <div class="relative flex items-center">
                        <span class="pointer-events-none absolute left-2.5 text-[11px]" style="color: var(--aui-text-muted);">
                            <i class="fas fa-search" x-show="!selectedApprenantId"></i>
                            <i class="fas fa-user-graduate" style="color: var(--aui-brand);" x-show="selectedApprenantId" x-cloak></i>
                        </span>
                        <input type="text"
                               class="aui-input aui-input-sm pl-7 pr-12"
                               data-w06-apprenant-filter="1"
                               data-widget-filter-input="1"
                               :value="widgetQuery"
                               @focus="apprenantMenuOpen = true"
                               @input="onFilterInput($event.target.value)"
                               @keydown.escape="apprenantMenuOpen = false"
                               placeholder="{{ __('Filtrer / choisir un apprenant...') }}"
                               aria-label="{{ __('Filtrer ou choisir un apprenant') }}"
                               autocomplete="off">
                        <div class="absolute right-1.5 flex items-center gap-1">
                            <button type="button"
                                    x-show="selectedApprenantId || widgetQuery.length > 0"
                                    x-cloak
                                    class="rounded p-0.5 text-[11px] opacity-65 hover:opacity-100"
                                    style="color: var(--aui-text-muted);"
                                    title="{{ __('Effacer le filtre') }}"
                                    @click="clearFilter()">
                                <i class="fas fa-times"></i>
                            </button>
                            <button type="button"
                                    x-show="currentApprenantOptions.length > 0"
                                    class="rounded p-0.5 text-[10px] opacity-65 hover:opacity-100"
                                    style="color: var(--aui-text-muted);"
                                    title="{{ __('Choisir un apprenant') }}"
                                    @click="apprenantMenuOpen = !apprenantMenuOpen">
                                <i class="fas fa-chevron-down" :class="apprenantMenuOpen ? 'rotate-180' : ''"></i>
                            </button>
                        </div>
                    </div>

                    <div x-show="apprenantMenuOpen && currentApprenantOptions.length > 0"
                         x-cloak
                         class="absolute right-0 mt-1 max-h-56 w-full overflow-y-auto rounded-lg border py-1 text-xs"
                         style="z-index: calc(var(--aui-z-dropdown) + 15); background-color: var(--aui-surface); border-color: var(--aui-border); box-shadow: var(--aui-shadow-md);">
                        <button type="button"
                                class="flex w-full items-center gap-2 px-3 py-1.5 text-left hover:bg-[var(--aui-surface-subtle)]"
                                :style="!selectedApprenantId && !widgetQuery ? 'background-color: var(--aui-brand-soft); color: var(--aui-brand-soft-text);' : ''"
                                @click="clearFilter()">
                            <i class="fas fa-users"></i><span>{{ __('Tous apprenants') }}</span>
                        </button>
                        <div class="my-1 border-t" style="border-color: var(--aui-border);"></div>
                        <template x-for="opt in filteredApprenantOptions" :key="'w06-app-' + activeTab + '-' + opt.id">
                            <button type="button"
                                    class="flex w-full items-center justify-between gap-2 px-3 py-1.5 text-left hover:bg-[var(--aui-surface-subtle)]"
                                    :style="String(selectedApprenantId) === String(opt.id) ? 'background-color: var(--aui-brand-soft); color: var(--aui-brand-soft-text);' : ''"
                                    @click="setApprenantFilter(opt.id, opt.label)">
                                <span class="truncate" x-text="opt.label"></span>
                                <span class="aui-badge aui-badge-neutral aui-tabular px-1.5 py-0 text-[10px]" x-text="opt.count"></span>
                            </button>
                        </template>
                        <template x-if="filteredApprenantOptions.length === 0">
                            <div class="px-3 py-2 text-center text-xs" style="color: var(--aui-text-muted);">{{ __('Aucun apprenant correspondant') }}</div>
                        </template>
                    </div>
                </div>
            </div>

            <div class="overflow-x-auto aui-widget-scroll gapp-widget-scroll-body {{ $initialExpanded ? 'is-expanded' : '' }}" :class="{ 'is-expanded': expanded }">
                <table class="aui-table" x-show="activeTab === 'active'">
                    @if(!empty($payload['columns']))
                        <thead>
                            <tr>
                                @foreach($payload['columns'] as $column)
                                    <th>{{ $column }}</th>
                                @endforeach
                            </tr>
                        </thead>
                    @endif
                    <tbody>
                        @forelse($rowsList as $rowIndex => $row)
                            @php
                                $rowClass = $payload['row_classes'][$rowIndex] ?? '';
                                $rowAppId = $rowApprenantIds[$rowIndex] ?? '';
                            @endphp
                            <tr @if($rowClass) class="{{ $rowClass }}" @endif
                                data-apprenant-id="{{ $rowAppId }}"
                                x-show="matchesFilters($el)">
                                @foreach($row as $cell)
                                    <td>@include('PkgWidgets::widget.types._cell', ['cell' => $cell])</td>
                                @endforeach
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ max(1, count($payload['columns'] ?? [1])) }}" class="py-6 text-center text-xs" style="color: var(--aui-text-muted);">
                                    {{ __('Aucun apprenant à accompagner ou en blocage actuellement.') }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>

                <table class="aui-table" x-show="activeTab === 'treated'" x-cloak>
                    @if(!empty($payload['columns']))
                        <thead>
                            <tr>
                                @foreach($payload['columns'] as $column)
                                    <th>{{ $column }}</th>
                                @endforeach
                            </tr>
                        </thead>
                    @endif
                    <tbody>
                        @forelse($treatedRowsList as $rowIndex => $row)
                            @php $treatedAppId = $treatedRowApprenantIds[$rowIndex] ?? ''; @endphp
                            <tr data-apprenant-id="{{ $treatedAppId }}"
                                x-show="matchesFilters($el)">
                                @foreach($row as $cell)
                                    <td>@include('PkgWidgets::widget.types._cell', ['cell' => $cell])</td>
                                @endforeach
                            </tr>
                        @empty
                            <tr>
                                <td colspan="{{ max(1, count($payload['columns'] ?? [1])) }}" class="py-6 text-center text-xs" style="color: var(--aui-text-muted);">
                                    {{ __('Aucun accompagnement marqué comme traité sur ce périmètre.') }}
                                </td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            </div>

            @if(!empty($payload['is_truncated']) || (!empty($payload['link']) && !empty($payload['link_label'])))
                <div class="aui-card-footer text-xs">
                    <span style="color: var(--aui-text-muted);">
                        @if(!empty($payload['is_truncated']))
                            {{ __('Affichage limité aux :limit premiers sur :total.', ['limit' => $payload['display_limit'] ?? 50, 'total' => $payload['total_items_count'] ?? $rowsCount]) }}
                        @endif
                    </span>
                    @if(!empty($payload['link']) && !empty($payload['link_label']))
                        <a href="{{ $payload['link'] }}" class="ml-auto inline-flex items-center gap-1 font-semibold underline-offset-2 hover:underline" style="color: var(--aui-brand);">
                            <span>{{ $payload['link_label'] }}</span>
                            <i class="fas fa-arrow-right text-[11px]"></i>
                        </a>
                    @endif
                </div>
            @endif
        </div>
    @endif
</div>
@endif
