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
    $initialExpanded = (bool) ($widgetUtilisateur?->is_expanded ?? false);
    $initialColSpan = (int) ($widgetUtilisateur?->getParametre('col_span', 1) ?? 1);
    $initialCollapsed = (bool) ($widgetUtilisateur?->getParametre('is_collapsed', false) ?? false);
    $expandSaveUrl = ($widgetId && \Illuminate\Support\Facades\Route::has('widgetUtilisateurs.savePreference'))
        ? route('widgetUtilisateurs.savePreference')
        : '';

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
            $tKey = 'task_' . $lvlCode . '_' . $tIdx;
            if (!$hasTopAlerts && !$firstTaskOpened) {
                $initialOpenTasks[$tKey] = true;
                $firstTaskOpened = true;
            } else {
                $initialOpenTasks[$tKey] = false;
            }
        }
    }

    $parcoursBadgeColors = [
        'N1' => '#17a2b8',
        'N2' => '#6f42c1',
        'N3' => '#28a745',
        'AUTRE' => '#6c757d',
    ];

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
        $conformiteBg = '#6c757d';
    } elseif ((int) $conformitePct === 100) {
        $conformiteLabel = '100 % conformes';
        $conformiteBg = '#28a745';
    } elseif ((int) $conformitePct >= 75) {
        $conformiteLabel = ((int) $conformitePct) . ' % conformes';
        $conformiteBg = '#fd7e14';
    } else {
        $conformiteLabel = ((int) $conformitePct) . ' % conformes';
        $conformiteBg = '#dc3545';
    }
@endphp
<div class="card mb-0 {{ $initialCollapsed ? 'collapsed-card' : '' }}"
     data-expand-key="{{ $expandStorageKey }}"
     data-expand-widget-id="{{ $widgetId ?? '' }}"
     data-expand-save-url="{{ $expandSaveUrl }}"
     x-data="{
         showHelp: false,
         expanded: {{ $initialExpanded ? 'true' : 'false' }},
         colSpan: {{ $initialColSpan === 2 ? 2 : 1 }},
         isCollapsed: {{ $initialCollapsed ? 'true' : 'false' }},
         widgetQuery: '',
         activeFilter: 'all',
         openSections: @js($initialOpenSections),
         openTasks: @js($initialOpenTasks),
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
         },
         toggleTask(key) {
             this.openTasks[key] = !this.openTasks[key];
         },
         toggleMeasureFilter(filterKey, sectionKey, taskPrefix) {
             if (this.activeFilter === filterKey) {
                 this.activeFilter = 'all';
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
         },
         saveWidgetParams(params) {
             const d = this.$root.dataset;
             if (!d.expandSaveUrl || !d.expandWidgetId) return;
             fetch(d.expandSaveUrl, {
                 method: 'POST',
                 credentials: 'same-origin',
                 headers: {
                     'Accept': 'application/json',
                     'Content-Type': 'application/json',
                     'X-Requested-With': 'XMLHttpRequest',
                     'X-CSRF-TOKEN': document.querySelector('meta[name=csrf-token]')?.getAttribute('content') || ''
                 },
                 body: JSON.stringify({ widget_id: Number(d.expandWidgetId), parametres: params })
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
         toggleCollapse() {
             this.isCollapsed = !this.isCollapsed;
             this.saveWidgetParams({ is_collapsed: this.isCollapsed });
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
     x-init="if (!$root.dataset.expandSaveUrl) { try { expanded = localStorage.getItem($root.dataset.expandKey) === '1'; } catch (e) {} }">
    <div class="card-header" style="background-color: {{ $bgColor }}; color: {{ $textColor }};">
        <h3 class="card-title mb-0">
            <i class="{{ str_contains($icon, 'fa-') && !str_contains($icon, 'fas ') && !str_contains($icon, 'far ') ? 'fas ' . $icon : $icon }} mr-1"></i>
            {{ $title }}
        </h3>
        <div class="card-tools d-flex align-items-center pr-4">
            @if($canRenderData)
                <span class="badge mr-1"
                      data-widget-conformite-badge="1"
                      style="background-color: {{ $conformiteBg }}; color: #ffffff;"
                      title="{{ $conformitePct === null ? __('Conformité non calculable (0 présent)') : __('Part des apprenants présents avec exactement 1 tâche en cours') }}">
                    {{ $conformiteLabel }}
                </span>
                <span class="badge badge-light mr-1">{{ $totalCount }}</span>
            @endif
            @if($canExpand)
                <button type="button"
                        class="btn btn-tool"
                        style="color: {{ $textColor }};"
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
            <button type="button" class="btn btn-tool" style="color: {{ $textColor }};" data-card-widget="collapse" @click="toggleCollapse()">
                <i class="fas" :class="isCollapsed ? 'fa-plus' : 'fa-minus'"></i>
            </button>
        </div>
    </div>

    @include('PkgWidgets::widget.types._etat_notice')

    @if($canRenderData)
        {{-- Zone 1 : En-tête Pilotage compact (Mesures clés cliquables) --}}
        @if(!$isAdminSummaryMode)
            <div class="px-2 py-1 bg-light border-bottom d-flex flex-wrap align-items-center" style="gap: 4px;" data-widget-pilotage-bar="1">
                <button type="button"
                        class="btn btn-xs {{ $grandsProblemesCount > 0 ? 'btn-danger' : 'btn-outline-secondary' }}"
                        :class="{ 'font-weight-bold shadow-sm': activeFilter === 'grands_problemes' }"
                        @click="toggleMeasureFilter('grands_problemes', 'grands_problemes', null)">
                    {{ __('Grands problèmes') }} : <strong>{{ $grandsProblemesCount }}</strong>
                </button>
                <button type="button"
                        class="btn btn-xs"
                        style="background-color: {{ $sansTache30Count > 0 ? '#fd7e14' : '#e9ecef' }}; color: {{ $sansTache30Count > 0 ? '#ffffff' : '#495057' }};"
                        :class="{ 'font-weight-bold shadow-sm': activeFilter === 'sans_tache_30min' }"
                        @click="toggleMeasureFilter('sans_tache_30min', 'sans_tache_30min', null)">
                    {{ __('Sans tâche >= 30 min') }} : <strong>{{ $sansTache30Count }}</strong>
                </button>
                <button type="button"
                        class="btn btn-xs text-white"
                        style="background-color: #17a2b8;"
                        :class="{ 'font-weight-bold shadow-sm': activeFilter === 'N1' }"
                        @click="toggleMeasureFilter('N1', 'niveau_N1', 'task_N1_')">
                    {{ __('N1 · Imiter (Tuto)') }} : <strong>{{ (int) ($parcoursCounts['N1'] ?? 0) }}</strong>
                </button>
                <button type="button"
                        class="btn btn-xs text-white"
                        style="background-color: #6f42c1;"
                        :class="{ 'font-weight-bold shadow-sm': activeFilter === 'N2' }"
                        @click="toggleMeasureFilter('N2', 'niveau_N2', 'task_N2_')">
                    {{ __('N2 · Prototype / LC') }} : <strong>{{ (int) ($parcoursCounts['N2'] ?? 0) }}</strong>
                </button>
                <button type="button"
                        class="btn btn-xs text-white"
                        style="background-color: #28a745;"
                        :class="{ 'font-weight-bold shadow-sm': activeFilter === 'N3' }"
                        @click="toggleMeasureFilter('N3', 'niveau_N3', 'task_N3_')">
                    {{ __('N3 · Réalisation') }} : <strong>{{ (int) ($parcoursCounts['N3'] ?? 0) }}</strong>
                </button>
                @if((int) ($parcoursCounts['AUTRE'] ?? 0) > 0)
                    <button type="button"
                            class="btn btn-xs text-white"
                            style="background-color: #6c757d;"
                            :class="{ 'font-weight-bold shadow-sm': activeFilter === 'AUTRE' }"
                            @click="toggleMeasureFilter('AUTRE', 'niveau_AUTRE', 'task_AUTRE_')">
                        {{ __('Phase non définie') }} : <strong>{{ (int) $parcoursCounts['AUTRE'] }}</strong>
                    </button>
                @endif
                <button type="button"
                        class="btn btn-xs btn-outline-secondary"
                        :class="{ 'active font-weight-bold': activeFilter === 'transition' }"
                        @click="toggleMeasureFilter('transition', 'transition', null)">
                    {{ __('Transition < 30 min') }} : <strong>{{ $transitionCount }}</strong>
                </button>
                <button type="button"
                        class="btn btn-xs btn-outline-dark"
                        :class="{ 'active font-weight-bold': activeFilter === 'absents' }"
                        @click="toggleMeasureFilter('absents', 'absents', null)">
                    {{ __('Absents') }} : <strong>{{ $absentsCount }}</strong>
                </button>
                <button type="button"
                        class="btn btn-xs btn-link text-muted ml-auto p-0 px-1"
                        x-show="activeFilter !== 'all'"
                        x-cloak
                        @click="activeFilter = 'all'">
                    <i class="fas fa-times mr-1"></i>{{ __('Tout afficher') }}
                </button>
            </div>
        @endif

        @if($hasFilterInput)
            <div class="px-2 py-1 border-bottom bg-light">
                <div class="input-group input-group-xs">
                    <input type="text"
                           class="form-control form-control-sm"
                           data-widget-filter-input="1"
                           x-model="widgetQuery"
                           placeholder="{{ __('Filtrer par apprenant, tâche ou groupe...') }}">
                    <div class="input-group-append" x-show="widgetQuery.length > 0" x-cloak>
                        <button type="button" class="btn btn-sm btn-default" @click="widgetQuery = ''">
                            <i class="fas fa-times text-muted"></i>
                        </button>
                    </div>
                </div>
            </div>
        @endif

        {{-- Zone 2 : Corps Action --}}
        <div class="card-body p-0 table-responsive gapp-widget-scroll-body {{ $initialExpanded ? 'is-expanded' : '' }}" :class="{ 'is-expanded': expanded }">
            @if($isAdminSummaryMode)
                {{-- Mode Admin sans filtre Groupe ni Projet : synthèse par Groupe --}}
                <table class="table table-sm table-bordered mb-0" data-admin-summary-table="1">
                    <thead>
                        <tr>
                            <th>{{ __('Groupe & Mesures') }}</th>
                            <th style="width: 150px;">{{ __('Action') }}</th>
                        </tr>
                    </thead>
                    <tbody>
                        @forelse($parGroupeList as $groupe)
                            @php
                                $gPct = $groupe['conformite_pct'] ?? null;
                                $gPctLabel = $gPct === null ? '—' : (((int) $gPct) . ' % conformes');
                                $gPctBg = $gPct === null ? '#6c757d' : ((int) $gPct === 100 ? '#28a745' : ((int) $gPct >= 75 ? '#fd7e14' : '#dc3545'));
                                $gSearch = mb_strtolower((string) ($groupe['groupe_nom'] ?? ''));
                            @endphp
                            <tr x-show="matches(@js($gSearch))">
                                <td>
                                    <div class="d-flex flex-wrap align-items-center mb-1" style="gap: 4px;">
                                        <strong class="text-dark">{{ $groupe['groupe_nom'] }}</strong>
                                        <span class="badge" style="background-color: {{ $gPctBg }}; color: #ffffff;">{{ $gPctLabel }}</span>
                                        <span class="badge badge-light border">{{ $groupe['total_apprenants'] }} {{ __('apprenant(s)') }}</span>
                                    </div>
                                    <div class="d-flex flex-wrap align-items-center" style="gap: 4px;">
                                        @if((int) ($groupe['grands_problemes_count'] ?? 0) > 0)
                                            <span class="badge badge-danger">{{ __('Grands problèmes') }} : {{ $groupe['grands_problemes_count'] }}</span>
                                        @endif
                                        @if((int) ($groupe['sans_tache_30min_count'] ?? 0) > 0)
                                            <span class="badge" style="background-color: #fd7e14; color: #ffffff;">{{ __('>= 30 min') }} : {{ $groupe['sans_tache_30min_count'] }}</span>
                                        @endif
                                        <span class="badge" style="background-color: #17a2b8; color: #ffffff;">N1 : {{ (int) ($groupe['parcours_counts']['N1'] ?? 0) }}</span>
                                        <span class="badge" style="background-color: #6f42c1; color: #ffffff;">N2 : {{ (int) ($groupe['parcours_counts']['N2'] ?? 0) }}</span>
                                        <span class="badge" style="background-color: #28a745; color: #ffffff;">N3 : {{ (int) ($groupe['parcours_counts']['N3'] ?? 0) }}</span>
                                        @if((int) ($groupe['transition_count'] ?? 0) > 0)
                                            <span class="badge badge-secondary">{{ __('Transition') }} : {{ $groupe['transition_count'] }}</span>
                                        @endif
                                        @if((int) ($groupe['absents_count'] ?? 0) > 0)
                                            <span class="badge badge-dark">{{ __('Absents') }} : {{ $groupe['absents_count'] }}</span>
                                        @endif
                                    </div>
                                </td>
                                <td class="align-middle text-nowrap">
                                    <a href="{{ $groupe['url_ouvrir_groupe'] ?? '#' }}" class="btn btn-xs btn-primary">
                                        <i class="fas fa-folder-open mr-1"></i>{{ __('Ouvrir ce groupe') }}
                                    </a>
                                </td>
                            </tr>
                        @empty
                            <tr>
                                <td colspan="2" class="text-center text-muted py-3">{{ __('Aucun groupe actif.') }}</td>
                            </tr>
                        @endforelse
                    </tbody>
                </table>
            @else
                {{-- 1. Grands problèmes --}}
                @if($grandsProblemesCount > 0)
                    <div class="border-bottom"
                         data-section-group="grands_problemes"
                         x-show="(activeFilter === 'all' || activeFilter === 'grands_problemes') && matches(@js($grandsProblemesSearch))">
                        <div class="px-2 py-1 d-flex justify-content-between align-items-center text-white"
                             style="background-color: #dc3545; cursor: pointer;"
                             @click="toggleSection('grands_problemes')">
                            <span class="small font-weight-bold">
                                <i class="fas mr-1" :class="isSectionOpen('grands_problemes', @js($grandsProblemesSearch)) ? 'fa-chevron-down' : 'fa-chevron-right'"></i>
                                <i class="fas fa-exclamation-triangle mr-1"></i>{{ __('Grands problèmes') }}
                            </span>
                            <span class="badge badge-light">{{ $grandsProblemesCount }}</span>
                        </div>
                        <div x-show="isSectionOpen('grands_problemes', @js($grandsProblemesSearch))" x-cloak>
                            <table class="table table-sm table-bordered mb-0">
                                <thead>
                                    <tr>
                                        <th>{{ __('Apprenant & État') }}</th>
                                        <th style="width: 170px;">{{ __('Action') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($grandsProblemes as $item)
                                        @php $itemSearch = $buildApprenantSearch($item); @endphp
                                        <tr class="table-danger" x-show="matches(@js($itemSearch))">
                                            <td>
                                                <div class="d-flex flex-wrap align-items-center" style="gap: 4px;">
                                                    <strong class="text-dark">{{ $item['apprenant_nom'] }}</strong>
                                                    @if($isAdmin && !empty($item['groupe_nom']))
                                                        <span class="badge badge-secondary">{{ $item['groupe_nom'] }}</span>
                                                    @endif
                                                    @if(!empty($item['has_remediation']))
                                                        <span class="badge badge-danger">{{ __('Remédiation') }}</span>
                                                    @endif
                                                    @if((int) ($item['in_progress_count'] ?? 0) > 1)
                                                        <span class="badge" style="background-color: #fd7e14; color: #ffffff;">{{ $item['in_progress_count'] }} {{ __('tâches en cours') }}</span>
                                                    @elseif((int) ($item['in_progress_count'] ?? 0) === 0)
                                                        <span class="badge badge-danger">{{ __('0 tâche en cours') }}</span>
                                                        <span class="badge badge-danger">{{ __('Sans tâche : :duree (> 1h)', ['duree' => $item['sans_tache_label'] ?? '< 1min']) }}</span>
                                                        @if(!empty($item['dernier_statut_nom']))
                                                            <span class="badge badge-light border">{{ $item['dernier_statut_nom'] }}</span>
                                                        @endif
                                                    @endif
                                                </div>
                                                @if(!empty($item['remediation_taches']))
                                                    <div class="mt-1 small text-danger">
                                                        @foreach($item['remediation_taches'] as $rem)
                                                            <div><i class="fas fa-life-ring mr-1"></i>{{ $rem['titre'] }}@if(!$hasProjectFilter && !empty($rem['projet_titre']) && $rem['projet_titre'] !== '-') <span class="text-muted">· {{ $rem['projet_titre'] }}</span>@endif</div>
                                                        @endforeach
                                                    </div>
                                                @endif
                                                @if((int) ($item['in_progress_count'] ?? 0) > 1)
                                                    <div class="mt-1 small">
                                                        @foreach($item['in_progress_taches'] as $task)
                                                            @php $tCode = $task['parcours_code'] ?? 'AUTRE'; @endphp
                                                            <div class="mt-1">
                                                                <span class="badge" style="background-color: {{ $parcoursBadgeColors[$tCode] ?? '#6c757d' }}; color: #ffffff;">{{ $tCode }}</span>
                                                                <span class="text-dark">{{ $task['titre'] }}</span>
                                                                @if(!$hasProjectFilter && !empty($task['projet_titre']) && $task['projet_titre'] !== '-')
                                                                    <span class="badge badge-light border">{{ $task['projet_titre'] }}</span>
                                                                @endif
                                                            </div>
                                                        @endforeach
                                                    </div>
                                                @endif
                                            </td>
                                            <td class="align-middle text-nowrap">
                                                <div class="d-flex align-items-center" style="gap: 4px;">
                                                    <a href="{{ $item['url_taches_en_cours'] ?? '#' }}" target="_blank" rel="noopener" class="btn btn-xs btn-outline-secondary">
                                                        <i class="fas fa-tasks mr-1"></i>{{ __('Tâches en cours') }}
                                                    </a>
                                                    @if((int) ($item['in_progress_count'] ?? 0) === 0 && !empty($item['url_toutes_taches']))
                                                        <a href="{{ $item['url_toutes_taches'] }}" target="_blank" rel="noopener" class="btn btn-xs btn-outline-info" title="{{ __('Toutes ses tâches') }}">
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
                    <div class="border-bottom"
                         data-section-group="sans_tache_30min"
                         x-show="(activeFilter === 'all' || activeFilter === 'sans_tache_30min') && matches(@js($sansTache30Search))">
                        <div class="px-2 py-1 d-flex justify-content-between align-items-center text-white"
                             style="background-color: #fd7e14; cursor: pointer;"
                             @click="toggleSection('sans_tache_30min')">
                            <span class="small font-weight-bold">
                                <i class="fas mr-1" :class="isSectionOpen('sans_tache_30min', @js($sansTache30Search)) ? 'fa-chevron-down' : 'fa-chevron-right'"></i>
                                <i class="fas fa-hourglass-half mr-1"></i>{{ __('Sans tâche >= 30 min') }}
                            </span>
                            <span class="badge badge-light">{{ $sansTache30Count }}</span>
                        </div>
                        <div x-show="isSectionOpen('sans_tache_30min', @js($sansTache30Search))" x-cloak>
                            <table class="table table-sm table-bordered mb-0">
                                <thead>
                                    <tr>
                                        <th>{{ __('Apprenant & État') }}</th>
                                        <th style="width: 170px;">{{ __('Action') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($sansTache30 as $item)
                                        @php $itemSearch = $buildApprenantSearch($item); @endphp
                                        <tr class="table-warning" x-show="matches(@js($itemSearch))">
                                            <td>
                                                <div class="d-flex flex-wrap align-items-center" style="gap: 4px;">
                                                    <strong class="text-dark">{{ $item['apprenant_nom'] }}</strong>
                                                    @if($isAdmin && !empty($item['groupe_nom']))
                                                        <span class="badge badge-secondary">{{ $item['groupe_nom'] }}</span>
                                                    @endif
                                                    <span class="badge" style="background-color: #fd7e14; color: #ffffff;">{{ __('0 tâche en cours') }}</span>
                                                    <span class="badge" style="background-color: #fd7e14; color: #ffffff;">{{ __('Sans tâche : :duree', ['duree' => $item['sans_tache_label'] ?? '< 1min']) }}</span>
                                                    @if(!empty($item['dernier_statut_nom']))
                                                        <span class="badge badge-light border">{{ $item['dernier_statut_nom'] }}</span>
                                                    @endif
                                                </div>
                                            </td>
                                            <td class="align-middle text-nowrap">
                                                <div class="d-flex align-items-center" style="gap: 4px;">
                                                    <a href="{{ $item['url_taches_en_cours'] ?? '#' }}" target="_blank" rel="noopener" class="btn btn-xs btn-outline-secondary">
                                                        <i class="fas fa-tasks mr-1"></i>{{ __('Tâches en cours') }}
                                                    </a>
                                                    @if(!empty($item['url_toutes_taches']))
                                                        <a href="{{ $item['url_toutes_taches'] }}" target="_blank" rel="noopener" class="btn btn-xs btn-outline-info" title="{{ __('Toutes ses tâches') }}">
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

                {{-- 3. En cours par niveau (Parcours-N1 / Parcours-N2 / Parcours-N3 / AUTRE) --}}
                @foreach($enCoursParNiveau as $niveau)
                    @php
                        $lvlCode = $niveau['code'] ?? 'AUTRE';
                        $lvlSectionKey = 'niveau_' . $lvlCode;
                        $lvlColor = $niveau['color_bg'] ?? '#6c757d';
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
                    <div class="border-bottom"
                         data-section-group="niveau_{{ $lvlCode }}"
                         x-show="(activeFilter === 'all' || activeFilter === @js($lvlCode)) && matches(@js($lvlSearch))">
                        <div class="px-2 py-1 d-flex justify-content-between align-items-center text-white"
                             style="background-color: {{ $lvlColor }}; cursor: pointer;"
                             @click="toggleSection(@js($lvlSectionKey))">
                            <span class="small font-weight-bold">
                                <i class="fas mr-1" :class="isSectionOpen(@js($lvlSectionKey), @js($lvlSearch)) ? 'fa-chevron-down' : 'fa-chevron-right'"></i>
                                {{ $niveau['label'] }}
                            </span>
                            <span class="badge badge-light">{{ (int) ($niveau['apprenants_count'] ?? 0) }}</span>
                        </div>
                        <div x-show="isSectionOpen(@js($lvlSectionKey), @js($lvlSearch))" x-cloak>
                            @foreach(($niveau['taches'] ?? []) as $tIdx => $tacheGroup)
                                @php
                                    $tKey = 'task_' . $lvlCode . '_' . $tIdx;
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
                                <div class="border-top" data-task-subgroup="{{ $tKey }}" x-show="matches(@js($tSearch))">
                                    <div class="px-2 py-1 bg-light d-flex flex-wrap justify-content-between align-items-center small"
                                         style="cursor: pointer; gap: 4px;"
                                         @click="toggleTask(@js($tKey))">
                                        <div class="d-flex flex-wrap align-items-center" style="gap: 4px;">
                                            <i class="fas text-muted" :class="isTaskOpen(@js($tKey), @js($tSearch)) ? 'fa-caret-down' : 'fa-caret-right'"></i>
                                            <span class="badge" style="background-color: {{ $lvlColor }}; color: #ffffff;">{{ $lvlCode }}</span>
                                            @if(!empty($tacheGroup['is_live_coding_prototype']))
                                                <span class="badge" style="background-color: #e83e8c; color: #ffffff;">
                                                    <i class="fas fa-bolt mr-1"></i>{{ __('Live Coding Prototype') }}
                                                </span>
                                            @endif
                                            <strong class="text-dark">{{ $tacheGroup['tache_titre'] }}</strong>
                                            @if(!$hasProjectFilter && !empty($tacheGroup['projet_titre']) && $tacheGroup['projet_titre'] !== '-')
                                                <span class="text-muted">· {{ $tacheGroup['projet_titre'] }}</span>
                                            @endif
                                        </div>
                                        <div class="d-flex align-items-center" style="gap: 4px;">
                                            <span class="badge badge-secondary">{{ (int) ($tacheGroup['apprenants_count'] ?? 0) }} · {{ (int) ($tacheGroup['pct_presents'] ?? 0) }} %</span>
                                            @if(!empty($tacheGroup['tuto_url']))
                                                <a href="{{ $tacheGroup['tuto_url'] }}"
                                                   target="_blank"
                                                   rel="noopener"
                                                   class="badge"
                                                   style="background-color: #17a2b8; color: #ffffff; text-decoration: none;"
                                                   title="{{ __('Consulter le tutoriel de la tâche') }}"
                                                   @click.stop>
                                                    📘 {{ __('Tuto') }}
                                                </a>
                                            @endif
                                            <a href="{{ $tacheGroup['url_liste_groupe'] ?? '#' }}"
                                               target="_blank"
                                               rel="noopener"
                                               class="btn btn-xs btn-outline-info py-0 px-1"
                                               title="{{ __('Liste groupe pour cette tâche') }}"
                                               @click.stop>
                                                <i class="fas fa-list mr-1"></i>{{ __('Liste groupe') }}
                                            </a>
                                        </div>
                                    </div>
                                    <div x-show="isTaskOpen(@js($tKey), @js($tSearch))" x-cloak>
                                        <table class="table table-sm table-bordered mb-0">
                                            <thead>
                                                <tr>
                                                    <th>{{ __('Apprenant & État') }}</th>
                                                    <th style="width: 170px;">{{ __('Action') }}</th>
                                                </tr>
                                            </thead>
                                            <tbody>
                                                @foreach(($tacheGroup['apprenants'] ?? []) as $item)
                                                    @php $itemSearch = $buildApprenantSearch($item); @endphp
                                                    <tr x-show="matches(@js($itemSearch))">
                                                        <td>
                                                            <div class="d-flex flex-wrap align-items-center" style="gap: 4px;">
                                                                <strong class="text-dark">{{ $item['apprenant_nom'] }}</strong>
                                                                @if($isAdmin && !empty($item['groupe_nom']))
                                                                    <span class="badge badge-secondary">{{ $item['groupe_nom'] }}</span>
                                                                @endif
                                                                <span class="badge" style="background-color: #28a745; color: #ffffff;">{{ __('En cours') }}</span>
                                                            </div>
                                                        </td>
                                                        <td class="align-middle text-nowrap">
                                                            <a href="{{ $item['url_taches_en_cours'] ?? '#' }}" target="_blank" rel="noopener" class="btn btn-xs btn-outline-secondary">
                                                                <i class="fas fa-tasks mr-1"></i>{{ __('Tâches en cours') }}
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
                    <div class="border-bottom"
                         data-section-group="transition"
                         x-show="(activeFilter === 'all' || activeFilter === 'transition') && matches(@js($transitionSearch))">
                        <div class="px-2 py-1 d-flex justify-content-between align-items-center text-white"
                             style="background-color: #6c757d; cursor: pointer;"
                             @click="toggleSection('transition')">
                            <span class="small font-weight-bold">
                                <i class="fas mr-1" :class="isSectionOpen('transition', @js($transitionSearch)) ? 'fa-chevron-down' : 'fa-chevron-right'"></i>
                                <i class="fas fa-exchange-alt mr-1"></i>{{ __('Transition (< 30 min)') }}
                            </span>
                            <span class="badge badge-light">{{ $transitionCount }}</span>
                        </div>
                        <div x-show="isSectionOpen('transition', @js($transitionSearch))" x-cloak>
                            <table class="table table-sm table-bordered mb-0">
                                <thead>
                                    <tr>
                                        <th>{{ __('Apprenant & État') }}</th>
                                        <th style="width: 170px;">{{ __('Action') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($transitionList as $item)
                                        @php $itemSearch = $buildApprenantSearch($item); @endphp
                                        <tr x-show="matches(@js($itemSearch))">
                                            <td>
                                                <div class="d-flex flex-wrap align-items-center" style="gap: 4px;">
                                                    <strong class="text-dark">{{ $item['apprenant_nom'] }}</strong>
                                                    @if($isAdmin && !empty($item['groupe_nom']))
                                                        <span class="badge badge-secondary">{{ $item['groupe_nom'] }}</span>
                                                    @endif
                                                    <span class="badge badge-secondary">{{ __('0 tâche en cours') }}</span>
                                                    <span class="badge" style="background-color: #17a2b8; color: #ffffff;">{{ __('Sans tâche : :duree', ['duree' => $item['sans_tache_label'] ?? '< 1min']) }}</span>
                                                    @if(!empty($item['dernier_statut_nom']))
                                                        <span class="badge badge-light border">{{ $item['dernier_statut_nom'] }}</span>
                                                    @endif
                                                </div>
                                            </td>
                                            <td class="align-middle text-nowrap">
                                                <div class="d-flex align-items-center" style="gap: 4px;">
                                                    <a href="{{ $item['url_taches_en_cours'] ?? '#' }}" target="_blank" rel="noopener" class="btn btn-xs btn-outline-secondary">
                                                        <i class="fas fa-tasks mr-1"></i>{{ __('Tâches en cours') }}
                                                    </a>
                                                    @if(!empty($item['url_toutes_taches']))
                                                        <a href="{{ $item['url_toutes_taches'] }}" target="_blank" rel="noopener" class="btn btn-xs btn-outline-info" title="{{ __('Toutes ses tâches') }}">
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
                    <div class="border-bottom"
                         data-section-group="absents"
                         x-show="(activeFilter === 'all' || activeFilter === 'absents') && matches(@js($absentsSearch))">
                        <div class="px-2 py-1 d-flex justify-content-between align-items-center text-white"
                             style="background-color: #343a40; cursor: pointer;"
                             @click="toggleSection('absents')">
                            <span class="small font-weight-bold">
                                <i class="fas mr-1" :class="isSectionOpen('absents', @js($absentsSearch)) ? 'fa-chevron-down' : 'fa-chevron-right'"></i>
                                <i class="fas fa-user-slash mr-1"></i>{{ __('Absents du jour') }}
                            </span>
                            <span class="badge badge-light">{{ $absentsCount }}</span>
                        </div>
                        <div x-show="isSectionOpen('absents', @js($absentsSearch))" x-cloak>
                            <table class="table table-sm table-bordered mb-0">
                                <thead>
                                    <tr>
                                        <th>{{ __('Apprenant & État') }}</th>
                                        <th style="width: 170px;">{{ __('Action') }}</th>
                                    </tr>
                                </thead>
                                <tbody>
                                    @foreach($absentsList as $item)
                                        @php $itemSearch = $buildApprenantSearch($item); @endphp
                                        <tr class="table-light" x-show="matches(@js($itemSearch))">
                                            <td>
                                                <div class="d-flex flex-wrap align-items-center" style="gap: 4px;">
                                                    <strong class="text-dark">{{ $item['apprenant_nom'] }}</strong>
                                                    @if($isAdmin && !empty($item['groupe_nom']))
                                                        <span class="badge badge-secondary">{{ $item['groupe_nom'] }}</span>
                                                    @endif
                                                    <span class="badge badge-dark">{{ __('Absent') }}</span>
                                                    @if((int) ($item['in_progress_count'] ?? 0) === 0)
                                                        <span class="badge badge-secondary">{{ __('0 tâche en cours') }}</span>
                                                        <span class="badge badge-light border">{{ __('Sans tâche : :duree', ['duree' => $item['sans_tache_label'] ?? '< 1min']) }}</span>
                                                    @else
                                                        <span class="badge badge-info">{{ $item['in_progress_count'] }} {{ __('tâche(s) en cours') }}</span>
                                                    @endif
                                                </div>
                                            </td>
                                            <td class="align-middle text-nowrap">
                                                <div class="d-flex align-items-center" style="gap: 4px;">
                                                    <a href="{{ $item['url_taches_en_cours'] ?? '#' }}" target="_blank" rel="noopener" class="btn btn-xs btn-outline-secondary">
                                                        <i class="fas fa-tasks mr-1"></i>{{ __('Tâches en cours') }}
                                                    </a>
                                                    @if((int) ($item['in_progress_count'] ?? 0) === 0 && !empty($item['url_toutes_taches']))
                                                        <a href="{{ $item['url_toutes_taches'] }}" target="_blank" rel="noopener" class="btn btn-xs btn-outline-info" title="{{ __('Toutes ses tâches') }}">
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
            <div class="card-footer py-2 d-flex justify-content-between align-items-center small">
                <a href="{{ $payload['link'] }}"
                   class="text-info font-weight-bold ml-auto"
                   @if(!empty($payload['link_external']) || str_contains((string) $payload['link'], 'realisationTaches')) target="_blank" rel="noopener" @endif>
                    {{ __('Voir tout') }} <i class="fas fa-arrow-circle-right ml-1"></i>
                </a>
            </div>
        @endif
    @endif
</div>
