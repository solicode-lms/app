@php
    $currentResult = $result ?? null;
    $canRenderData = $currentResult ? $currentResult->canRenderData() : true;
    $groups = $payload['groups'] ?? [];
    $grandsProblemes = $groups['grands_problemes'] ?? [];
    $sansTache30 = $groups['sans_tache_30min'] ?? [];
    $enCoursParNiveau = $groups['en_cours_par_niveau'] ?? [];
    $transitionList = $groups['transition_moins_30min'] ?? [];
    $absentsList = $groups['absents'] ?? [];
    $parGroupeList = $groups['par_groupe'] ?? [];

    $totalCount = (int) ($payload['count'] ?? 0);
    $conformitePct = $payload['conformite_pct'] ?? null;
    $parcoursCounts = $payload['parcours_counts'] ?? ['N1' => 0, 'N2' => 0, 'N3' => 0, 'AUTRE' => 0];
    $grandsProblemesCount = count($grandsProblemes);
    $sansTache30Count = count($sansTache30);
    $transitionCount = count($transitionList);
    $absentsCount = count($absentsList);
    $hasTopAlerts = ($grandsProblemesCount + $sansTache30Count) > 0;
    $isAdmin = (bool) ($payload['is_admin'] ?? false);
    $isAdminSummaryMode = (bool) ($payload['is_admin_summary_mode'] ?? false);
    $hasProjectFilter = (bool) ($payload['has_project_filter'] ?? false);

    $canExpand = $canRenderData && $totalCount > 0;
    $hasFilterInput = $canRenderData && $totalCount > 0;
    $widgetId = $widget->id ?? null;
    $widgetRef = $widget->reference ?? 'ActiviteGroupeSeanceWidget';
    $expandStorageKey = 'gapp_widget_expanded_' . (auth()->id() ?? 'guest') . '_' . $widgetRef;
    $uiStateStorageKey = 'gapp_widget_ui_state_' . (auth()->id() ?? 'guest') . '_' . $widgetRef;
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

    $buildTaskKey = static function (string $lvlCode, array $tacheGroup, int $fallbackIdx): string {
        $tacheId = $tacheGroup['tache_id'] ?? ('idx' . $fallbackIdx);
        $projetId = $tacheGroup['projet_id'] ?? 0;

        return 'task_' . $lvlCode . '_' . $tacheId . '_' . $projetId;
    };

    $filterCounts = [
        'all' => $totalCount,
        'grands_problemes' => $grandsProblemesCount,
        'sans_tache_30min' => $sansTache30Count,
        'N1' => (int) ($parcoursCounts['N1'] ?? 0),
        'N2' => (int) ($parcoursCounts['N2'] ?? 0),
        'N3' => (int) ($parcoursCounts['N3'] ?? 0),
        'AUTRE' => (int) ($parcoursCounts['AUTRE'] ?? 0),
        'transition' => $transitionCount,
        'absents' => $absentsCount,
    ];
    $filterLabels = [
        'grands_problemes' => __('Grands problèmes'),
        'sans_tache_30min' => __('Sans tâche >= 30 min'),
        'N1' => __('N1 · Imiter (Tuto)'),
        'N2' => __('N2 · Prototype / LC'),
        'N3' => __('N3 · Réalisation'),
        'AUTRE' => __('Phase non définie'),
        'transition' => __('Transition < 30 min'),
        'absents' => __('Absents'),
    ];

    $initialOpenSections = [
        'grands_problemes' => $grandsProblemesCount > 0,
        'sans_tache_30min' => $sansTache30Count > 0,
        'transition' => false,
        'absents' => false,
    ];
    $initialOpenTasks = [];
    $firstTaskOpened = false;
    foreach ($enCoursParNiveau as $lvlIdx => $niveau) {
        $lvlCode = $niveau['code'] ?? 'AUTRE';
        $initialOpenSections['niveau_' . $lvlCode] = true;
        foreach (($niveau['taches'] ?? []) as $tIdx => $tacheGroup) {
            $tKey = $buildTaskKey($lvlCode, $tacheGroup, $tIdx);
            if (!$hasTopAlerts && !$firstTaskOpened) {
                $initialOpenTasks[$tKey] = true;
                $firstTaskOpened = true;
            } else {
                $initialOpenTasks[$tKey] = false;
            }
        }
    }

    $parcoursBadgeClass = static fn (string $code): string => match ($code) {
        'N1' => 'aui-badge-info',
        'N2' => 'aui-badge-brand',
        'N3' => 'aui-badge-success',
        default => 'aui-badge-neutral',
    };

    $parcoursSectionStyle = static fn (string $code): string => match ($code) {
        'N1' => 'background-color: var(--aui-status-info-soft); color: var(--aui-status-info-text); border-left: 3px solid var(--aui-status-info);',
        'N2' => 'background-color: var(--aui-brand-soft); color: var(--aui-brand-soft-text); border-left: 3px solid var(--aui-brand);',
        'N3' => 'background-color: var(--aui-status-success-soft); color: var(--aui-status-success-text); border-left: 3px solid var(--aui-status-success);',
        default => 'background-color: var(--aui-status-neutral-soft); color: var(--aui-status-neutral-text); border-left: 3px solid var(--aui-status-neutral);',
    };

    $buildApprenantSearch = static function (array $item): string {
        $parts = [
            (string) ($item['apprenant_nom'] ?? ''),
            (string) ($item['groupe_nom'] ?? ''),
            (string) ($item['projet_titre'] ?? ''),
            (string) ($item['dernier_statut_nom'] ?? ''),
        ];
        foreach (($item['in_progress_taches'] ?? []) as $t) {
            $parts[] = (string) ($t['titre'] ?? '');
            $parts[] = (string) ($t['parcours_code'] ?? '');
            $parts[] = (string) ($t['projet_titre'] ?? '');
        }
        foreach (($item['remediation_taches'] ?? []) as $rt) {
            $parts[] = (string) ($rt['titre'] ?? '');
        }

        return mb_strtolower(implode(' ', array_filter($parts)));
    };

    $grandsProblemesSearch = implode(' ', array_map($buildApprenantSearch, $grandsProblemes));
    $sansTache30Search = implode(' ', array_map($buildApprenantSearch, $sansTache30));
    $transitionSearch = implode(' ', array_map($buildApprenantSearch, $transitionList));
    $absentsSearch = implode(' ', array_map($buildApprenantSearch, $absentsList));

    if ($conformitePct === null) {
        $conformiteLabel = '—';
        $conformiteBadgeClass = 'aui-badge-neutral';
    } elseif ((int) $conformitePct === 100) {
        $conformiteLabel = '100 % conformes';
        $conformiteBadgeClass = 'aui-badge-success';
    } elseif ((int) $conformitePct >= 75) {
        $conformiteLabel = ((int) $conformitePct) . ' % conformes';
        $conformiteBadgeClass = 'aui-badge-warning';
    } else {
        $conformiteLabel = ((int) $conformitePct) . ' % conformes';
        $conformiteBadgeClass = 'aui-badge-danger';
    }
@endphp

<div class="aui-card overflow-hidden"
     style="border-top: 3px solid {{ $accentColor }};"
     @if($isPreview) data-is-preview="1" @endif
     data-display-mode="{{ $initialDisplayMode }}"
     data-expand-key="{{ $expandStorageKey }}"
     data-ui-state-key="{{ $uiStateStorageKey }}"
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
         activeFilter: 'all',
         filterCounts: @js($filterCounts),
         filterLabels: @js($filterLabels),
         openSections: @js($initialOpenSections),
         openTasks: @js($initialOpenTasks),
         get activeFilterIsEmpty() {
             return this.activeFilter !== 'all' && Number(this.filterCounts[this.activeFilter] ?? 0) === 0;
         },
         pillStyle(key) {
             const active = this.activeFilter === key;
             const dimmed = this.activeFilter !== 'all' && !active;
             return {
                 boxShadow: active ? '0 0 0 2px var(--aui-brand)' : '',
                 opacity: dimmed ? '0.55' : '1',
             };
         },
         saveUiState() {
             const key = this.$root?.dataset?.uiStateKey;
             if (!key) return;
             try {
                 sessionStorage.setItem(key, JSON.stringify({
                     activeFilter: this.activeFilter,
                     openSections: this.openSections,
                     openTasks: this.openTasks,
                     widgetQuery: this.widgetQuery
                 }));
             } catch (e) {}
         },
         restoreUiState() {
             const key = this.$root?.dataset?.uiStateKey;
             if (!key) return;
             try {
                 const raw = sessionStorage.getItem(key);
                 if (!raw) return;
                 const saved = JSON.parse(raw);
                 if (!saved || typeof saved !== 'object') return;
                 const allowedFilters = ['all', 'grands_problemes', 'sans_tache_30min', 'N1', 'N2', 'N3', 'AUTRE', 'transition', 'absents'];
                 if (typeof saved.activeFilter === 'string' && allowedFilters.includes(saved.activeFilter)) {
                     this.activeFilter = saved.activeFilter;
                 }
                 if (saved.openSections && typeof saved.openSections === 'object') {
                     this.openSections = Object.assign({}, this.openSections, saved.openSections);
                 }
                 if (saved.openTasks && typeof saved.openTasks === 'object') {
                     this.openTasks = Object.assign({}, this.openTasks, saved.openTasks);
                 }
                 if (typeof saved.widgetQuery === 'string') {
                     this.widgetQuery = saved.widgetQuery;
                 }
             } catch (e) {}
         },
         matches(text) {
             const q = this.widgetQuery.trim().toLowerCase();
             return !q || (text || '').toLowerCase().includes(q);
         },
         isSectionOpen(key, searchText) {
             if (this.widgetQuery.trim().length > 0) {
                 return this.matches(searchText);
             }
             return !!this.openSections[key];
         },
         isTaskOpen(key, searchText) {
             if (this.widgetQuery.trim().length > 0) {
                 return this.matches(searchText);
             }
             return !!this.openTasks[key];
         },
         toggleSection(key) {
             this.openSections[key] = !this.openSections[key];
             this.saveUiState();
         },
         toggleTask(key) {
             this.openTasks[key] = !this.openTasks[key];
             this.saveUiState();
         },
         resetFilter() {
             this.activeFilter = 'all';
             this.saveUiState();
         },
         toggleMeasureFilter(filterKey, sectionKey, taskPrefix) {
             if (this.activeFilter === filterKey) {
                 this.activeFilter = 'all';
                 this.saveUiState();
                 return;
             }
             this.activeFilter = filterKey;
             if (sectionKey) {
                 this.openSections[sectionKey] = true;
             }
             if (taskPrefix) {
                 Object.keys(this.openTasks).forEach((k) => {
                     if (k.startsWith(taskPrefix)) {
                         this.openTasks[k] = true;
                     }
                 });
             }
             this.saveUiState();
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
     x-init="restoreUiState(); $watch('widgetQuery', () => saveUiState()); const wid = Number($root.dataset.expandWidgetId || 0); const savedMode = wid > 0 ? window.__gappWidgetDisplayModes?.[wid] : null; if (savedMode && (savedMode.pending || (Date.now() - savedMode.ts) < 5000)) { displayMode = savedMode.mode; isCollapsed = (savedMode.mode === 'title'); if (savedMode.mode !== 'title') { lastOpenMode = savedMode.mode; } } if (!$root.dataset.expandSaveUrl && $root.dataset.isPreview !== '1') { try { expanded = localStorage.getItem($root.dataset.expandKey) === '1'; } catch (e) {} }">

    {{-- Zone 1 : Titre --}}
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
        {{-- Zone 2 : Zone Indicateur (palette douce ActiveUI) --}}
        <div class="flex flex-wrap items-center gap-1.5 border-b px-3.5 py-2"
             style="background-color: var(--aui-surface-subtle); border-color: var(--aui-border);"
             data-widget-zone-indicators="1"
             data-widget-pilotage-bar="1"
             x-show="showIndicators"
             x-cloak>
            <span class="aui-badge {{ $conformiteBadgeClass }} aui-tabular"
                  data-widget-conformite-badge="1"
                  title="{{ $conformitePct === null ? __('Conformité non calculable (0 présent)') : __('Part des apprenants présents avec exactement 1 tâche en cours') }}">
                {{ $conformiteLabel }}
            </span>
            <span class="aui-badge aui-badge-neutral aui-tabular" title="{{ __('Total apprenants sur ce périmètre') }}">
                {{ __('Total') }} : <strong>{{ $totalCount }}</strong>
            </span>

            @if(!$isAdminSummaryMode)
                <button type="button"
                        class="aui-badge cursor-pointer transition {{ $grandsProblemesCount > 0 ? 'aui-badge-danger' : 'aui-badge-neutral' }}"
                        :style="pillStyle('grands_problemes')"
                        :aria-pressed="activeFilter === 'grands_problemes'"
                        @click="toggleMeasureFilter('grands_problemes', 'grands_problemes', null)">
                    <i class="fas fa-check-circle" x-show="activeFilter === 'grands_problemes'" x-cloak></i>
                    {{ __('Grands problèmes') }} : <strong class="aui-tabular">{{ $grandsProblemesCount }}</strong>
                </button>
                <button type="button"
                        class="aui-badge cursor-pointer transition {{ $sansTache30Count > 0 ? 'aui-badge-warning' : 'aui-badge-neutral' }}"
                        :style="pillStyle('sans_tache_30min')"
                        :aria-pressed="activeFilter === 'sans_tache_30min'"
                        @click="toggleMeasureFilter('sans_tache_30min', 'sans_tache_30min', null)">
                    <i class="fas fa-check-circle" x-show="activeFilter === 'sans_tache_30min'" x-cloak></i>
                    {{ __('Sans tâche >= 30 min') }} : <strong class="aui-tabular">{{ $sansTache30Count }}</strong>
                </button>
                <button type="button"
                        class="aui-badge aui-badge-info cursor-pointer transition"
                        :style="pillStyle('N1')"
                        :aria-pressed="activeFilter === 'N1'"
                        @click="toggleMeasureFilter('N1', 'niveau_N1', 'task_N1_')">
                    <i class="fas fa-check-circle" x-show="activeFilter === 'N1'" x-cloak></i>
                    {{ __('N1 · Imiter (Tuto)') }} : <strong class="aui-tabular">{{ (int) ($parcoursCounts['N1'] ?? 0) }}</strong>
                </button>
                <button type="button"
                        class="aui-badge aui-badge-brand cursor-pointer transition"
                        :style="pillStyle('N2')"
                        :aria-pressed="activeFilter === 'N2'"
                        @click="toggleMeasureFilter('N2', 'niveau_N2', 'task_N2_')">
                    <i class="fas fa-check-circle" x-show="activeFilter === 'N2'" x-cloak></i>
                    {{ __('N2 · Prototype / LC') }} : <strong class="aui-tabular">{{ (int) ($parcoursCounts['N2'] ?? 0) }}</strong>
                </button>
                <button type="button"
                        class="aui-badge aui-badge-success cursor-pointer transition"
                        :style="pillStyle('N3')"
                        :aria-pressed="activeFilter === 'N3'"
                        @click="toggleMeasureFilter('N3', 'niveau_N3', 'task_N3_')">
                    <i class="fas fa-check-circle" x-show="activeFilter === 'N3'" x-cloak></i>
                    {{ __('N3 · Réalisation') }} : <strong class="aui-tabular">{{ (int) ($parcoursCounts['N3'] ?? 0) }}</strong>
                </button>
                @if((int) ($parcoursCounts['AUTRE'] ?? 0) > 0)
                    <button type="button"
                            class="aui-badge aui-badge-neutral cursor-pointer transition"
                            :style="pillStyle('AUTRE')"
                            :aria-pressed="activeFilter === 'AUTRE'"
                            @click="toggleMeasureFilter('AUTRE', 'niveau_AUTRE', 'task_AUTRE_')">
                        <i class="fas fa-check-circle" x-show="activeFilter === 'AUTRE'" x-cloak></i>
                        {{ __('Phase non définie') }} : <strong class="aui-tabular">{{ (int) $parcoursCounts['AUTRE'] }}</strong>
                    </button>
                @endif
                <button type="button"
                        class="aui-badge aui-badge-neutral cursor-pointer transition"
                        :style="pillStyle('transition')"
                        :aria-pressed="activeFilter === 'transition'"
                        @click="toggleMeasureFilter('transition', 'transition', null)">
                    <i class="fas fa-check-circle" x-show="activeFilter === 'transition'" x-cloak></i>
                    {{ __('Transition < 30 min') }} : <strong class="aui-tabular">{{ $transitionCount }}</strong>
                </button>
                <button type="button"
                        class="aui-badge aui-badge-neutral cursor-pointer transition"
                        :style="pillStyle('absents')"
                        :aria-pressed="activeFilter === 'absents'"
                        @click="toggleMeasureFilter('absents', 'absents', null)">
                    <i class="fas fa-check-circle" x-show="activeFilter === 'absents'" x-cloak></i>
                    {{ __('Absents') }} : <strong class="aui-tabular">{{ $absentsCount }}</strong>
                </button>
                <button type="button"
                        class="aui-btn aui-btn-ghost aui-btn-xs ml-auto"
                        x-show="activeFilter !== 'all' && showActions"
                        x-cloak
                        @click="resetFilter()">
                    <i class="fas fa-times"></i>{{ __('Tout afficher') }}
                </button>
            @else
                <span class="aui-badge {{ $grandsProblemesCount > 0 ? 'aui-badge-danger' : 'aui-badge-neutral' }} aui-tabular">{{ __('Grands problèmes') }} : {{ $grandsProblemesCount }}</span>
                <span class="aui-badge {{ $sansTache30Count > 0 ? 'aui-badge-warning' : 'aui-badge-neutral' }} aui-tabular">{{ __('Sans tâche >= 30 min') }} : {{ $sansTache30Count }}</span>
                <span class="aui-badge aui-badge-info aui-tabular">N1 : {{ (int) ($parcoursCounts['N1'] ?? 0) }}</span>
                <span class="aui-badge aui-badge-brand aui-tabular">N2 : {{ (int) ($parcoursCounts['N2'] ?? 0) }}</span>
                <span class="aui-badge aui-badge-success aui-tabular">N3 : {{ (int) ($parcoursCounts['N3'] ?? 0) }}</span>
                <span class="aui-badge aui-badge-neutral aui-tabular">{{ __('Absents') }} : {{ $absentsCount }}</span>
            @endif
        </div>

        {{-- Zone 3 : Zone Action --}}
        <div data-widget-zone-actions="1" x-show="showActions" x-cloak>
            @if($hasFilterInput)
                <div class="border-b px-3 py-2" style="background-color: var(--aui-surface-subtle); border-color: var(--aui-border);">
                    <div class="relative">
                        <i class="fas fa-search pointer-events-none absolute left-2.5 top-1/2 -translate-y-1/2 text-[11px]" style="color: var(--aui-text-muted);"></i>
                        <input type="text"
                               class="aui-input aui-input-sm pl-7 pr-7"
                               data-widget-filter-input="1"
                               x-model="widgetQuery"
                               placeholder="{{ __('Filtrer par apprenant, tâche ou groupe...') }}">
                        <button type="button"
                                x-show="widgetQuery.length > 0"
                                x-cloak
                                @click="widgetQuery = ''; saveUiState()"
                                class="absolute right-2 top-1/2 -translate-y-1/2 text-[11px] opacity-65 hover:opacity-100"
                                style="color: var(--aui-text-muted);">
                            <i class="fas fa-times"></i>
                        </button>
                    </div>
                </div>
            @endif

            <div class="overflow-x-auto aui-widget-scroll gapp-widget-scroll-body {{ $initialExpanded ? 'is-expanded' : '' }}" :class="{ 'is-expanded': expanded }">
                @if($isAdminSummaryMode)
                    <table class="aui-table" data-admin-summary-table="1">
                        <thead>
                            <tr>
                                <th>{{ __('Groupe & Mesures') }}</th>
                                <th class="w-40 text-right">{{ __('Action') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @forelse($parGroupeList as $groupe)
                                @php
                                    $gPct = $groupe['conformite_pct'] ?? null;
                                    $gPctLabel = $gPct === null ? '—' : (((int) $gPct) . ' % conformes');
                                    $gPctBadge = $gPct === null ? 'aui-badge-neutral' : ((int) $gPct === 100 ? 'aui-badge-success' : ((int) $gPct >= 75 ? 'aui-badge-warning' : 'aui-badge-danger'));
                                    $gSearch = mb_strtolower((string) ($groupe['groupe_nom'] ?? ''));
                                @endphp
                                <tr x-show="matches(@js($gSearch))">
                                    <td>
                                        <div class="mb-1 flex flex-wrap items-center gap-1.5">
                                            <strong style="color: var(--aui-text);">{{ $groupe['groupe_nom'] }}</strong>
                                            <span class="aui-badge {{ $gPctBadge }} aui-tabular">{{ $gPctLabel }}</span>
                                            <span class="aui-badge aui-badge-neutral aui-tabular">{{ $groupe['total_apprenants'] }} {{ __('apprenant(s)') }}</span>
                                        </div>
                                        <div class="flex flex-wrap items-center gap-1">
                                            @if((int) ($groupe['grands_problemes_count'] ?? 0) > 0)
                                                <span class="aui-badge aui-badge-danger aui-tabular">{{ __('Grands problèmes') }} : {{ $groupe['grands_problemes_count'] }}</span>
                                            @endif
                                            @if((int) ($groupe['sans_tache_30min_count'] ?? 0) > 0)
                                                <span class="aui-badge aui-badge-warning aui-tabular">{{ __('>= 30 min') }} : {{ $groupe['sans_tache_30min_count'] }}</span>
                                            @endif
                                            <span class="aui-badge aui-badge-info aui-tabular">N1 : {{ (int) ($groupe['parcours_counts']['N1'] ?? 0) }}</span>
                                            <span class="aui-badge aui-badge-brand aui-tabular">N2 : {{ (int) ($groupe['parcours_counts']['N2'] ?? 0) }}</span>
                                            <span class="aui-badge aui-badge-success aui-tabular">N3 : {{ (int) ($groupe['parcours_counts']['N3'] ?? 0) }}</span>
                                            @if((int) ($groupe['transition_count'] ?? 0) > 0)
                                                <span class="aui-badge aui-badge-neutral aui-tabular">{{ __('Transition') }} : {{ $groupe['transition_count'] }}</span>
                                            @endif
                                            @if((int) ($groupe['absents_count'] ?? 0) > 0)
                                                <span class="aui-badge aui-badge-neutral aui-tabular">{{ __('Absents') }} : {{ $groupe['absents_count'] }}</span>
                                            @endif
                                        </div>
                                    </td>
                                    <td class="text-right">
                                        <a href="{{ $groupe['url_ouvrir_groupe'] ?? '#' }}" class="aui-btn aui-btn-primary aui-btn-xs">
                                            <i class="fas fa-folder-open"></i>{{ __('Ouvrir ce groupe') }}
                                        </a>
                                    </td>
                                </tr>
                            @empty
                                <tr>
                                    <td colspan="2" class="py-6 text-center text-xs" style="color: var(--aui-text-muted);">{{ __('Aucun groupe actif.') }}</td>
                                </tr>
                            @endforelse
                        </tbody>
                    </table>
                @else
                    {{-- Repli Inbox Zero --}}
                    <div x-show="activeFilterIsEmpty"
                         x-cloak
                         data-widget-empty-filter="1"
                         class="border-b px-4 py-4 text-center text-xs"
                         style="border-color: var(--aui-border); color: var(--aui-text-muted);">
                        <div class="mb-2">
                            <i class="fas fa-check-circle mr-1" style="color: var(--aui-status-success);"></i>
                            {{ __('Aucun élément pour ce filtre') }}<strong x-text="filterLabels[activeFilter] ? ' (' + filterLabels[activeFilter] + ')' : ''"></strong>.
                        </div>
                        <button type="button" class="aui-btn aui-btn-soft aui-btn-xs" @click="resetFilter()">
                            <i class="fas fa-list"></i>{{ __('Tout afficher') }}
                        </button>
                    </div>

                    {{-- 1. Grands problèmes --}}
                    @if($grandsProblemesCount > 0)
                        <div class="border-b"
                             style="border-color: var(--aui-border);"
                             data-section-group="grands_problemes"
                             x-show="(activeFilter === 'all' || activeFilter === 'grands_problemes') && matches(@js($grandsProblemesSearch))">
                            <div class="flex cursor-pointer items-center justify-between px-3.5 py-2 text-xs font-semibold"
                                 style="background-color: var(--aui-status-danger-soft); color: var(--aui-status-danger-text); border-left: 3px solid var(--aui-status-danger);"
                                 @click="toggleSection('grands_problemes')">
                                <span class="flex items-center gap-1.5">
                                    <i class="fas" :class="isSectionOpen('grands_problemes', @js($grandsProblemesSearch)) ? 'fa-chevron-down' : 'fa-chevron-right'"></i>
                                    <i class="fas fa-exclamation-triangle"></i>{{ __('Grands problèmes') }}
                                </span>
                                <span class="aui-badge aui-badge-danger aui-tabular">{{ $grandsProblemesCount }}</span>
                            </div>
                            <div x-show="isSectionOpen('grands_problemes', @js($grandsProblemesSearch))" x-cloak>
                                <table class="aui-table">
                                    <thead>
                                        <tr>
                                            <th>{{ __('Apprenant & État') }}</th>
                                            <th class="w-44 text-right">{{ __('Action') }}</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($grandsProblemes as $item)
                                            @php $itemSearch = $buildApprenantSearch($item); @endphp
                                            <tr class="aui-table-row-danger" x-show="matches(@js($itemSearch))">
                                                <td>
                                                    <div class="flex flex-wrap items-center gap-1.5">
                                                        <strong style="color: var(--aui-text);">{{ $item['apprenant_nom'] }}</strong>
                                                        @if($isAdmin && !empty($item['groupe_nom']))
                                                            <span class="aui-badge aui-badge-neutral">{{ $item['groupe_nom'] }}</span>
                                                        @endif
                                                        @if(!empty($item['has_remediation']))
                                                            <span class="aui-badge aui-badge-warning">{{ __("Besoin d'aide") }}</span>
                                                        @endif
                                                        @if((int) ($item['in_progress_count'] ?? 0) > 1)
                                                            <span class="aui-badge aui-badge-warning">{{ $item['in_progress_count'] }} {{ __('tâches en cours') }}</span>
                                                        @elseif((int) ($item['in_progress_count'] ?? 0) === 0)
                                                            <span class="aui-badge aui-badge-danger">{{ __('0 tâche en cours') }}</span>
                                                            <span class="aui-badge aui-badge-danger">{{ __('Sans tâche : :duree (> 1h)', ['duree' => $item['sans_tache_label'] ?? '< 1min']) }}</span>
                                                            @if(!empty($item['dernier_statut_nom']))
                                                                <span class="aui-badge aui-badge-neutral">{{ $item['dernier_statut_nom'] }}</span>
                                                            @endif
                                                        @endif
                                                    </div>
                                                    @if(!empty($item['remediation_taches']))
                                                        <div class="mt-1 space-y-0.5 text-xs" style="color: var(--aui-status-danger-text);">
                                                            @foreach($item['remediation_taches'] as $rem)
                                                                <div>
                                                                    <i class="fas fa-life-ring mr-1"></i>{{ $rem['titre'] }}
                                                                    @if(!empty($rem['etat_code']) && $rem['etat_code'] !== 'BESOIN_AIDE')
                                                                        <span class="aui-badge aui-badge-info">{{ $rem['etat_nom'] ?? $rem['etat_code'] }}</span>
                                                                    @endif
                                                                    @if(!$hasProjectFilter && !empty($rem['projet_titre']) && $rem['projet_titre'] !== '-')
                                                                        <span style="color: var(--aui-text-muted);">· {{ $rem['projet_titre'] }}</span>
                                                                    @endif
                                                                </div>
                                                            @endforeach
                                                        </div>
                                                    @endif
                                                    @if((int) ($item['in_progress_count'] ?? 0) > 1)
                                                        <div class="mt-1 space-y-0.5 text-xs">
                                                            @foreach($item['in_progress_taches'] as $task)
                                                                @php $tCode = $task['parcours_code'] ?? 'AUTRE'; @endphp
                                                                <div class="flex flex-wrap items-center gap-1">
                                                                    <span class="aui-badge {{ $parcoursBadgeClass($tCode) }}">{{ $tCode }}</span>
                                                                    <span style="color: var(--aui-text);">{{ $task['titre'] }}</span>
                                                                    @if(!$hasProjectFilter && !empty($task['projet_titre']) && $task['projet_titre'] !== '-')
                                                                        <span class="aui-badge aui-badge-neutral">{{ $task['projet_titre'] }}</span>
                                                                    @endif
                                                                </div>
                                                            @endforeach
                                                        </div>
                                                    @endif
                                                </td>
                                                <td class="text-right">
                                                    <div class="flex flex-wrap items-center justify-end gap-1">
                                                        @foreach(($item['remediation_taches'] ?? []) as $rem)
                                                            @if(!empty($rem['url_marquer_accompagne']) && $rem['url_marquer_accompagne'] !== '#')
                                                                <button type="button"
                                                                        class="aui-btn aui-btn-success-soft aui-btn-xs"
                                                                        data-marquer-accompagne-btn="1"
                                                                        data-widget-action-url="{{ $rem['url_marquer_accompagne'] }}"
                                                                        @if($isPreview) disabled title="{{ __('Lecture seule (Aperçu Apprenant)') }}" @endif
                                                                        @click.stop.prevent="
                                                                            const b = $el;
                                                                            if (b.disabled) return;
                                                                            b.disabled = true;
                                                                            fetch(b.dataset.widgetActionUrl || '', {
                                                                                method: 'POST',
                                                                                headers: {
                                                                                    'Accept': 'application/json',
                                                                                    'Content-Type': 'application/json',
                                                                                    'X-Requested-With': 'XMLHttpRequest',
                                                                                    'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.getAttribute('content') || ''
                                                                                },
                                                                                body: '{}'
                                                                            })
                                                                            .then(async function (r) { const d = await r.json().catch(function () { return {}; }); if (!r.ok) throw new Error(d.message || 'Erreur'); return d; })
                                                                            .then(function (d) {
                                                                                if (window.GappUI?.Notifier && d.message) window.GappUI.Notifier.success(d.message);
                                                                                window.dispatchEvent(new CustomEvent('gapp-widget-refresh'));
                                                                            })
                                                                            .catch(function (e) {
                                                                                if (window.GappUI?.Notifier) window.GappUI.Notifier.error(e.message || 'Erreur');
                                                                            })
                                                                            .finally(function () { b.disabled = false; });
                                                                        ">
                                                                    <i class="fas fa-check"></i>{{ __('Traité') }}
                                                                </button>
                                                            @endif
                                                        @endforeach
                                                        <a href="{{ $item['url_taches_en_cours'] ?? '#' }}" target="_blank" rel="noopener" class="aui-btn aui-btn-secondary aui-btn-xs">
                                                            <i class="fas fa-tasks"></i>{{ __('Tâches en cours') }}
                                                        </a>
                                                        @if((int) ($item['in_progress_count'] ?? 0) === 0 && !empty($item['url_toutes_taches']))
                                                            <a href="{{ $item['url_toutes_taches'] }}" target="_blank" rel="noopener" class="aui-btn aui-btn-soft aui-btn-icon-sm" title="{{ __('Toutes ses tâches') }}">
                                                                <i class="fas fa-list"></i>
                                                            </a>
                                                        @endif
                                                    </div>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    @endif

                    {{-- 2. Sans tâche >= 30 min --}}
                    @if($sansTache30Count > 0)
                        <div class="border-b"
                             style="border-color: var(--aui-border);"
                             data-section-group="sans_tache_30min"
                             x-show="(activeFilter === 'all' || activeFilter === 'sans_tache_30min') && matches(@js($sansTache30Search))">
                            <div class="flex cursor-pointer items-center justify-between px-3.5 py-2 text-xs font-semibold"
                                 style="background-color: var(--aui-status-warning-soft); color: var(--aui-status-warning-text); border-left: 3px solid var(--aui-status-warning);"
                                 @click="toggleSection('sans_tache_30min')">
                                <span class="flex items-center gap-1.5">
                                    <i class="fas" :class="isSectionOpen('sans_tache_30min', @js($sansTache30Search)) ? 'fa-chevron-down' : 'fa-chevron-right'"></i>
                                    <i class="fas fa-hourglass-half"></i>{{ __('Sans tâche >= 30 min') }}
                                </span>
                                <span class="aui-badge aui-badge-warning aui-tabular">{{ $sansTache30Count }}</span>
                            </div>
                            <div x-show="isSectionOpen('sans_tache_30min', @js($sansTache30Search))" x-cloak>
                                <table class="aui-table">
                                    <thead>
                                        <tr>
                                            <th>{{ __('Apprenant & État') }}</th>
                                            <th class="w-44 text-right">{{ __('Action') }}</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($sansTache30 as $item)
                                            @php $itemSearch = $buildApprenantSearch($item); @endphp
                                            <tr class="aui-table-row-warning" x-show="matches(@js($itemSearch))">
                                                <td>
                                                    <div class="flex flex-wrap items-center gap-1.5">
                                                        <strong style="color: var(--aui-text);">{{ $item['apprenant_nom'] }}</strong>
                                                        @if($isAdmin && !empty($item['groupe_nom']))
                                                            <span class="aui-badge aui-badge-neutral">{{ $item['groupe_nom'] }}</span>
                                                        @endif
                                                        <span class="aui-badge aui-badge-warning">{{ __('0 tâche en cours') }}</span>
                                                        <span class="aui-badge aui-badge-warning">{{ __('Sans tâche : :duree', ['duree' => $item['sans_tache_label'] ?? '< 1min']) }}</span>
                                                        @if(!empty($item['dernier_statut_nom']))
                                                            <span class="aui-badge aui-badge-neutral">{{ $item['dernier_statut_nom'] }}</span>
                                                        @endif
                                                    </div>
                                                </td>
                                                <td class="text-right">
                                                    <div class="flex items-center justify-end gap-1">
                                                        <a href="{{ $item['url_taches_en_cours'] ?? '#' }}" target="_blank" rel="noopener" class="aui-btn aui-btn-secondary aui-btn-xs">
                                                            <i class="fas fa-tasks"></i>{{ __('Tâches en cours') }}
                                                        </a>
                                                        @if(!empty($item['url_toutes_taches']))
                                                            <a href="{{ $item['url_toutes_taches'] }}" target="_blank" rel="noopener" class="aui-btn aui-btn-soft aui-btn-icon-sm" title="{{ __('Toutes ses tâches') }}">
                                                                <i class="fas fa-list"></i>
                                                            </a>
                                                        @endif
                                                    </div>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    @endif

                    {{-- 3. En cours par niveau (Parcours-N1 / N2 / N3 / AUTRE) --}}
                    @foreach($enCoursParNiveau as $niveau)
                        @php
                            $lvlCode = $niveau['code'] ?? 'AUTRE';
                            $lvlSectionKey = 'niveau_' . $lvlCode;
                            $lvlSearchParts = [$lvlCode, (string) ($niveau['label'] ?? '')];
                            foreach (($niveau['taches'] ?? []) as $tg) {
                                $lvlSearchParts[] = (string) ($tg['tache_titre'] ?? '');
                                $lvlSearchParts[] = (string) ($tg['projet_titre'] ?? '');
                                foreach (($tg['apprenants'] ?? []) as $ap) {
                                    $lvlSearchParts[] = $buildApprenantSearch($ap);
                                }
                            }
                            $lvlSearch = mb_strtolower(implode(' ', array_filter($lvlSearchParts)));
                        @endphp
                        <div class="border-b"
                             style="border-color: var(--aui-border);"
                             data-section-group="niveau_{{ $lvlCode }}"
                             x-show="(activeFilter === 'all' || activeFilter === @js($lvlCode)) && matches(@js($lvlSearch))">
                            <div class="flex cursor-pointer items-center justify-between px-3.5 py-2 text-xs font-semibold"
                                 style="{{ $parcoursSectionStyle($lvlCode) }}"
                                 @click="toggleSection(@js($lvlSectionKey))">
                                <span class="flex items-center gap-1.5">
                                    <i class="fas" :class="isSectionOpen(@js($lvlSectionKey), @js($lvlSearch)) ? 'fa-chevron-down' : 'fa-chevron-right'"></i>
                                    {{ $niveau['label'] }}
                                </span>
                                <span class="aui-badge {{ $parcoursBadgeClass($lvlCode) }} aui-tabular">{{ (int) ($niveau['apprenants_count'] ?? 0) }}</span>
                            </div>
                            <div x-show="isSectionOpen(@js($lvlSectionKey), @js($lvlSearch))" x-cloak>
                                @foreach(($niveau['taches'] ?? []) as $tIdx => $tacheGroup)
                                    @php
                                        $tKey = $buildTaskKey($lvlCode, $tacheGroup, $tIdx);
                                        $tSearchParts = [
                                            $lvlCode,
                                            (string) ($tacheGroup['tache_titre'] ?? ''),
                                            (string) ($tacheGroup['projet_titre'] ?? ''),
                                            !empty($tacheGroup['is_live_coding_prototype']) ? 'live coding prototype' : '',
                                        ];
                                        foreach (($tacheGroup['apprenants'] ?? []) as $ap) {
                                            $tSearchParts[] = $buildApprenantSearch($ap);
                                        }
                                        $tSearch = mb_strtolower(implode(' ', array_filter($tSearchParts)));
                                    @endphp
                                    <div class="border-t" style="border-color: var(--aui-border);" data-task-subgroup="{{ $tKey }}" x-show="matches(@js($tSearch))">
                                        <div class="flex cursor-pointer flex-wrap items-center justify-between gap-2 px-3.5 py-2 text-xs"
                                             style="background-color: var(--aui-surface-subtle);"
                                             @click="toggleTask(@js($tKey))">
                                            <div class="flex flex-wrap items-center gap-1.5">
                                                <i class="fas" style="color: var(--aui-text-muted);" :class="isTaskOpen(@js($tKey), @js($tSearch)) ? 'fa-caret-down' : 'fa-caret-right'"></i>
                                                <span class="aui-badge {{ $parcoursBadgeClass($lvlCode) }}">{{ $lvlCode }}</span>
                                                @if(!empty($tacheGroup['is_live_coding_prototype']))
                                                    <span class="aui-badge aui-badge-brand">
                                                        <i class="fas fa-bolt"></i>{{ __('Live Coding Prototype') }}
                                                    </span>
                                                @endif
                                                <strong style="color: var(--aui-text);">{{ $tacheGroup['tache_titre'] }}</strong>
                                                @if(!$hasProjectFilter && !empty($tacheGroup['projet_titre']) && $tacheGroup['projet_titre'] !== '-')
                                                    <span style="color: var(--aui-text-muted);">· {{ $tacheGroup['projet_titre'] }}</span>
                                                @endif
                                            </div>
                                            <div class="flex items-center gap-1.5">
                                                <span class="aui-badge aui-badge-neutral aui-tabular">{{ (int) ($tacheGroup['apprenants_count'] ?? 0) }} · {{ (int) ($tacheGroup['pct_presents'] ?? 0) }} %</span>
                                                @if(!empty($tacheGroup['tuto_url']))
                                                    <a href="{{ $tacheGroup['tuto_url'] }}"
                                                       target="_blank"
                                                       rel="noopener"
                                                       class="aui-badge aui-badge-info"
                                                       title="{{ __('Consulter le tutoriel de la tâche') }}"
                                                       @click.stop>
                                                        <i class="fas fa-book-open"></i>{{ __('Tuto') }}
                                                    </a>
                                                @endif
                                                <a href="{{ $tacheGroup['url_liste_groupe'] ?? '#' }}"
                                                   target="_blank"
                                                   rel="noopener"
                                                   class="aui-btn aui-btn-soft aui-btn-xs"
                                                   title="{{ __('Liste groupe pour cette tâche') }}"
                                                   @click.stop>
                                                    <i class="fas fa-list"></i>{{ __('Liste groupe') }}
                                                </a>
                                            </div>
                                        </div>
                                        <div x-show="isTaskOpen(@js($tKey), @js($tSearch))" x-cloak>
                                            <table class="aui-table">
                                                <thead>
                                                    <tr>
                                                        <th>{{ __('Apprenant & État') }}</th>
                                                        <th class="w-44 text-right">{{ __('Action') }}</th>
                                                    </tr>
                                                </thead>
                                                <tbody>
                                                    @foreach(($tacheGroup['apprenants'] ?? []) as $item)
                                                        @php $itemSearch = $buildApprenantSearch($item); @endphp
                                                        <tr x-show="matches(@js($itemSearch))">
                                                            <td>
                                                                <div class="flex flex-wrap items-center gap-1.5">
                                                                    <strong style="color: var(--aui-text);">{{ $item['apprenant_nom'] }}</strong>
                                                                    @if($isAdmin && !empty($item['groupe_nom']))
                                                                        <span class="aui-badge aui-badge-neutral">{{ $item['groupe_nom'] }}</span>
                                                                    @endif
                                                                    @php $activeTaskEtat = $item['in_progress_taches'][0]['etat_code'] ?? 'IN_PROGRESS'; @endphp
                                                                    @if(in_array($activeTaskEtat, ['IN_LIVE_CODING', 'READY_FOR_LIVE_CODING'], true))
                                                                        <span class="aui-badge aui-badge-brand">
                                                                            <i class="fas fa-bolt"></i>{{ $item['in_progress_taches'][0]['etat_nom'] ?? __('Live Coding') }}
                                                                        </span>
                                                                    @else
                                                                        <span class="aui-badge aui-badge-success">{{ __('En cours') }}</span>
                                                                    @endif
                                                                </div>
                                                            </td>
                                                            <td class="text-right">
                                                                <a href="{{ $item['url_taches_en_cours'] ?? '#' }}" target="_blank" rel="noopener" class="aui-btn aui-btn-secondary aui-btn-xs">
                                                                    <i class="fas fa-tasks"></i>{{ __('Tâches en cours') }}
                                                                </a>
                                                            </td>
                                                        </tr>
                                                    @endforeach
                                                </tbody>
                                            </table>
                                        </div>
                                    </div>
                                @endforeach
                            </div>
                        </div>
                    @endforeach

                    {{-- 4. Transition (< 30 min) --}}
                    @if($transitionCount > 0)
                        <div class="border-b"
                             style="border-color: var(--aui-border);"
                             data-section-group="transition"
                             x-show="(activeFilter === 'all' || activeFilter === 'transition') && matches(@js($transitionSearch))">
                            <div class="flex cursor-pointer items-center justify-between px-3.5 py-2 text-xs font-semibold"
                                 style="background-color: var(--aui-status-neutral-soft); color: var(--aui-status-neutral-text); border-left: 3px solid var(--aui-status-neutral);"
                                 @click="toggleSection('transition')">
                                <span class="flex items-center gap-1.5">
                                    <i class="fas" :class="isSectionOpen('transition', @js($transitionSearch)) ? 'fa-chevron-down' : 'fa-chevron-right'"></i>
                                    <i class="fas fa-exchange-alt"></i>{{ __('Transition (< 30 min)') }}
                                </span>
                                <span class="aui-badge aui-badge-neutral aui-tabular">{{ $transitionCount }}</span>
                            </div>
                            <div x-show="isSectionOpen('transition', @js($transitionSearch))" x-cloak>
                                <table class="aui-table">
                                    <thead>
                                        <tr>
                                            <th>{{ __('Apprenant & État') }}</th>
                                            <th class="w-44 text-right">{{ __('Action') }}</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($transitionList as $item)
                                            @php $itemSearch = $buildApprenantSearch($item); @endphp
                                            <tr x-show="matches(@js($itemSearch))">
                                                <td>
                                                    <div class="flex flex-wrap items-center gap-1.5">
                                                        <strong style="color: var(--aui-text);">{{ $item['apprenant_nom'] }}</strong>
                                                        @if($isAdmin && !empty($item['groupe_nom']))
                                                            <span class="aui-badge aui-badge-neutral">{{ $item['groupe_nom'] }}</span>
                                                        @endif
                                                        <span class="aui-badge aui-badge-neutral">{{ __('0 tâche en cours') }}</span>
                                                        <span class="aui-badge aui-badge-info">{{ __('Sans tâche : :duree', ['duree' => $item['sans_tache_label'] ?? '< 1min']) }}</span>
                                                        @if(!empty($item['dernier_statut_nom']))
                                                            <span class="aui-badge aui-badge-neutral">{{ $item['dernier_statut_nom'] }}</span>
                                                        @endif
                                                    </div>
                                                </td>
                                                <td class="text-right">
                                                    <div class="flex items-center justify-end gap-1">
                                                        <a href="{{ $item['url_taches_en_cours'] ?? '#' }}" target="_blank" rel="noopener" class="aui-btn aui-btn-secondary aui-btn-xs">
                                                            <i class="fas fa-tasks"></i>{{ __('Tâches en cours') }}
                                                        </a>
                                                        @if(!empty($item['url_toutes_taches']))
                                                            <a href="{{ $item['url_toutes_taches'] }}" target="_blank" rel="noopener" class="aui-btn aui-btn-soft aui-btn-icon-sm" title="{{ __('Toutes ses tâches') }}">
                                                                <i class="fas fa-list"></i>
                                                            </a>
                                                        @endif
                                                    </div>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    @endif

                    {{-- 5. Absents du jour --}}
                    @if($absentsCount > 0)
                        <div class="border-b"
                             style="border-color: var(--aui-border);"
                             data-section-group="absents"
                             x-show="(activeFilter === 'all' || activeFilter === 'absents') && matches(@js($absentsSearch))">
                            <div class="flex cursor-pointer items-center justify-between px-3.5 py-2 text-xs font-semibold"
                                 style="background-color: var(--aui-status-neutral-soft); color: var(--aui-text); border-left: 3px solid var(--aui-text-muted);"
                                 @click="toggleSection('absents')">
                                <span class="flex items-center gap-1.5">
                                    <i class="fas" :class="isSectionOpen('absents', @js($absentsSearch)) ? 'fa-chevron-down' : 'fa-chevron-right'"></i>
                                    <i class="fas fa-user-slash"></i>{{ __('Absents du jour') }}
                                </span>
                                <span class="aui-badge aui-badge-neutral aui-tabular">{{ $absentsCount }}</span>
                            </div>
                            <div x-show="isSectionOpen('absents', @js($absentsSearch))" x-cloak>
                                <table class="aui-table">
                                    <thead>
                                        <tr>
                                            <th>{{ __('Apprenant & État') }}</th>
                                            <th class="w-44 text-right">{{ __('Action') }}</th>
                                        </tr>
                                    </thead>
                                    <tbody>
                                        @foreach($absentsList as $item)
                                            @php $itemSearch = $buildApprenantSearch($item); @endphp
                                            <tr x-show="matches(@js($itemSearch))">
                                                <td>
                                                    <div class="flex flex-wrap items-center gap-1.5">
                                                        <strong style="color: var(--aui-text);">{{ $item['apprenant_nom'] }}</strong>
                                                        @if($isAdmin && !empty($item['groupe_nom']))
                                                            <span class="aui-badge aui-badge-neutral">{{ $item['groupe_nom'] }}</span>
                                                        @endif
                                                        <span class="aui-badge aui-badge-neutral">{{ __('Absent') }}</span>
                                                        @if((int) ($item['in_progress_count'] ?? 0) === 0)
                                                            <span class="aui-badge aui-badge-neutral">{{ __('0 tâche en cours') }}</span>
                                                            <span class="aui-badge aui-badge-neutral">{{ __('Sans tâche : :duree', ['duree' => $item['sans_tache_label'] ?? '< 1min']) }}</span>
                                                        @else
                                                            <span class="aui-badge aui-badge-info">{{ $item['in_progress_count'] }} {{ __('tâche(s) en cours') }}</span>
                                                        @endif
                                                    </div>
                                                </td>
                                                <td class="text-right">
                                                    <div class="flex items-center justify-end gap-1">
                                                        <a href="{{ $item['url_taches_en_cours'] ?? '#' }}" target="_blank" rel="noopener" class="aui-btn aui-btn-secondary aui-btn-xs">
                                                            <i class="fas fa-tasks"></i>{{ __('Tâches en cours') }}
                                                        </a>
                                                        @if((int) ($item['in_progress_count'] ?? 0) === 0 && !empty($item['url_toutes_taches']))
                                                            <a href="{{ $item['url_toutes_taches'] }}" target="_blank" rel="noopener" class="aui-btn aui-btn-soft aui-btn-icon-sm" title="{{ __('Toutes ses tâches') }}">
                                                                <i class="fas fa-list"></i>
                                                            </a>
                                                        @endif
                                                    </div>
                                                </td>
                                            </tr>
                                        @endforeach
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    @endif
                @endif
            </div>

            @if(!empty($payload['link']))
                <div class="aui-card-footer text-xs">
                    <a href="{{ $payload['link'] }}"
                       class="ml-auto inline-flex items-center gap-1 font-semibold underline-offset-2 hover:underline"
                       style="color: var(--aui-brand);"
                       @if(!empty($payload['link_external']) || str_contains((string) $payload['link'], 'realisationTaches')) target="_blank" rel="noopener" @endif>
                        <span>{{ __('Voir tout') }}</span>
                        <i class="fas fa-arrow-right text-[11px]"></i>
                    </a>
                </div>
            @endif
        </div>
    @endif
</div>
