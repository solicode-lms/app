@extends('PkgWidgets::widgetUtilisateur._index')

@php
    $isMany = $isMany ?? false;
    $channel = $channel ?? 'widgetUtilisateur';
    $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
    $modalIdPrefix = $modalIdPrefix ?? $channelSlug;
    $includeModals = $includeModals ?? (!$isMany);
    $lockedFields = $lockedFields ?? [];

    $package = __('PkgWidgets::PkgWidgets.name');
    $titre = __('PkgWidgets::widgetUtilisateur.plural');
    $wuPermissions = $wuPermissions ?? ($permissions ?? []);
    $resolvedInlineFields = $inlineFields ?? ['ordre', 'visible', 'titre'];
    $defaultViewType = $isMany ? 'table' : ($viewType ?? 'widgets');

    $resolvedFilters = (!$isMany && !empty($filters)) ? $filters : [
        ...(!$isMany ? [
            [
                'field' => 'section',
                'placeholder' => __('PkgWidgets::widgetUtilisateur.section'),
                'options' => \Modules\PkgWidgets\Enums\WidgetSectionEnum::options(),
            ],
            [
                'field' => 'type',
                'placeholder' => __('PkgWidgets::widgetUtilisateur.type'),
                'options' => \Modules\PkgWidgets\Enums\WidgetTypeEnum::options(),
            ],
            [
                'field' => 'visible',
                'placeholder' => __('PkgWidgets::widgetUtilisateur.visible'),
                'options' => [
                    ['id' => '1', 'label' => __('Oui')],
                    ['id' => '0', 'label' => __('Non')],
                ],
            ],
        ] : []),
    ];

    $resolvedInitialFilters = $isMany
        ? []
        : array_merge(
            collect($resolvedFilters)
                ->pluck('field')
                ->filter()
                ->mapWithKeys(fn ($field) => [$field => ''])
                ->all(),
            [
                'filiere_id' => (string) ($initialFilterValues['filiere_id'] ?? request()->query('filiere_id', '')),
                'groupe_id' => (string) ($initialFilterValues['groupe_id'] ?? request()->query('groupe_id', '')),
                'apprenant_id' => (string) ($initialFilterValues['apprenant_id'] ?? request()->query('apprenant_id', '')),
                'projet_id' => (string) ($initialFilterValues['projet_id'] ?? request()->query('projet_id', '')),
            ]
        );

    $gridConfig = [
        'entity' => 'widgetUtilisateur',
        'channel' => $channel,
        'isMany' => $isMany,
        'syncUrl' => !$isMany,
        'syncFiltersInUrl' => !$isMany,
        'reloadOnViewTypeChange' => !$isMany,
        'dragItemKey' => 'widget_id',
        'urls' => [
            'index' => route('widgetUtilisateurs.index'),
            'show' => route('widgetUtilisateurs.show', ['widgetUtilisateur' => ':id']),
            'destroy' => route('widgetUtilisateurs.destroy', ['widgetUtilisateur' => ':id']),
            'bulkDelete' => route('widgetUtilisateurs.bulkDelete'),
            'fieldMeta' => route('widgetUtilisateurs.field.meta', ['id' => ':id', 'field' => ':field']),
            'patchInline' => route('widgetUtilisateurs.patchInline', ['id' => ':id']),
            'dataCalcul' => route('widgetUtilisateurs.dataCalcul'),
            'updateAttributes' => route('widgetUtilisateurs.updateAttributes'),
            'reorder' => route('widgetUtilisateurs.reorder'),
            'notifications' => route('notifications.getUserNotifications'),
        ],
        'defaultSort' => 'ordre',
        'defaultDir' => 'asc',
        'perPage' => $isMany ? 10 : ($initialMeta['per_page'] ?? 25),
        'initialData' => $isMany ? [] : ($initialData ?? []),
        'initialMeta' => $isMany
            ? ['current_page' => 1, 'last_page' => 1, 'per_page' => 10, 'total' => 0, 'from' => 0, 'to' => 0]
            : ($initialMeta ?? []),
        'initialStats' => $isMany ? [] : ($initialStats ?? []),
        'initialHiddenWidgets' => $isMany ? [] : ($hiddenWidgets ?? []),
        'maxVisibleStats' => 4,
        'inlineFields' => $resolvedInlineFields,
        'editableFields' => $editableFields ?? [],
        'ownedDefaults' => $ownedDefaults ?? [],
        'lockedFields' => $lockedFields,
        'viewTypes' => $viewTypes ?? [
            ['type' => 'widgets', 'label' => __('Vue Widgets'), 'icon' => 'fas fa-th-large'],
            ['type' => 'table', 'label' => __('Vue Tableau'), 'icon' => 'fas fa-table'],
        ],
        'viewType' => $defaultViewType,
        'initialFilters' => $resolvedInitialFilters,
        'nonPinnedFilterFields' => !empty($isViewerApprenantContext) ? ['apprenant_id', 'projet_id'] : ['apprenant_id'],
        'widgetViewConfig' => [
            'preview' => $previewContext ?? [
                'active' => false,
                'apprenant_id' => '',
                'label' => '',
                'groupe' => '',
            ],
        ],
        'permissions' => $wuPermissions,
        'initialPermissionsByItem' => $isMany
            ? ['update' => [], 'delete' => [], 'view' => []]
            : ($permissionsByItem ?? ['update' => [], 'delete' => [], 'view' => []]),
        'refreshInterval' => $isMany ? null : ($refreshInterval ?? null),
        'initialVersion' => $isMany ? null : ($initialVersion ?? null),
        'isFilterPinned' => $isMany ? false : ($isFilterPinned ?? false),
    ];

    if (!empty($contextKey) || isset($widgetUtilisateur_scope)) {
        $v1Scope = $scope ?? ($widgetUtilisateur_scope ?? []);
        $channel = 'widgetUtilisateur-' . \Illuminate\Support\Str::slug(str_replace(['.', '_'], '-', $contextKey ?? 'v1'), '-');
        $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
        $modalIdPrefix = $channelSlug;
        $lockedFields = !empty($lockedFields) ? $lockedFields : array_keys($v1Scope);
        if (!empty($v1Scope)) {
            $includeModals = true;
        }
        $editableFields = $editableFields ?? ($widgetUtilisateur_editableFields ?? []);
        $widgets = $widgets ?? \Modules\PkgWidgets\Models\Widget::orderBy('ordre')->get();
        $users = $users ?? \Modules\PkgAutorisation\Models\User::orderBy('name')->get(['id', 'name']);

        $gridConfig['channel'] = $channel;
        $gridConfig['scope'] = $v1Scope;
        $gridConfig['lockedFields'] = $lockedFields;
        $gridConfig['viewType'] = 'table';
        $gridConfig['reloadOnViewTypeChange'] = false;
        $gridConfig['perPage'] = $widgetUtilisateurs_initialMeta['per_page'] ?? $gridConfig['perPage'];
        $gridConfig['initialData'] = !empty($v1Scope) ? ($widgetUtilisateurs_initialData ?? []) : $gridConfig['initialData'];
        $gridConfig['initialMeta'] = !empty($v1Scope) ? ($widgetUtilisateurs_initialMeta ?? $gridConfig['initialMeta']) : $gridConfig['initialMeta'];
        $gridConfig['initialStats'] = !empty($v1Scope) ? ($widgetUtilisateurs_stats ?? []) : $gridConfig['initialStats'];
        $gridConfig['inlineFields'] = $widgetUtilisateur_inlineFields ?? $gridConfig['inlineFields'];
        $gridConfig['editableFields'] = $editableFields;
        $gridConfig['permissions'] = $widgetUtilisateurs_permissions ?? $gridConfig['permissions'];
        $gridConfig['initialPermissionsByItem'] = $widgetUtilisateurs_permissionsByItem ?? $gridConfig['initialPermissionsByItem'];
    }
@endphp

@section('widgetUtilisateur-index')
<script type="application/json" id="{{ $channelSlug }}-grid-config">@json($gridConfig)</script>

<div id="{{ $channelSlug }}-crud" class="crud" x-data="dataGrid(JSON.parse(document.getElementById('{{ $channelSlug }}-grid-config').textContent))" @gapp-widget-refresh.window="fetchItems(false)">
    @if(!$isMany)
        @section('widgetUtilisateur-crud-header')
        <section class="content-header crud-header py-2" x-show="viewType === 'table'" x-cloak>
            <div class="container-fluid">
                <div class="row mb-1 align-items-center">
                    <div class="col-sm-6 crud-title">
                        <h1>
                            <i class="nav-icon fas fa-chart-pie text-info mr-2"></i>
                            {{ $widgetUtilisateur_title ?? __('PkgWidgets::widgetUtilisateur.plural') }}
                        </h1>
                    </div>
                    <div class="col-sm-6">
                        <ol class="breadcrumb float-sm-right">
                            <li class="breadcrumb-item"><a href="{{ route('admin.home') }}"><i class="fas fa-home"></i></a></li>
                            <li class="breadcrumb-item">{{ $package }}</li>
                            <li class="breadcrumb-item active">{{ $titre }}</li>
                        </ol>
                    </div>
                </div>
            </div>
        </section>
        @show
    @endif

    <section id="{{ $channelSlug }}-crud-table" class="content crud-table">
        <div class="{{ $isMany ? '' : 'container-fluid' }}">
            <div :class="{{ $isMany ? "'card card-default mb-0'" : "(viewType === 'widgets' ? 'bg-transparent border-0 shadow-none' : 'card card-outline card-info')" }}" id="{{ $channelSlug }}-card-crud">
                <div :class="viewType === 'widgets' ? 'bg-white rounded shadow-sm border px-3 py-2 mb-3' : 'card-header py-2 px-3 bg-white'">
                    {{-- Ligne 1 : Titre, zone fixe loader AJAX & contrôles d'affichage --}}
                    <div class="d-flex flex-wrap align-items-center justify-content-between" style="gap: 0.5rem;">
                        <div class="d-flex align-items-center" style="min-height: 30px;">
                            <i class="fas fa-chart-pie text-info mr-2"></i>
                            <span class="font-weight-bold text-dark" style="font-size: 0.95rem;" x-text="viewType === 'widgets' ? '{{ __('Tableau de bord') }}' : '{{ $widgetUtilisateur_title ?? __('PkgWidgets::widgetUtilisateur.plural') }}'"></span>
                            <span class="d-inline-flex align-items-center justify-content-center ml-2"
                                  style="width: 24px; height: 24px;"
                                  aria-live="polite">
                                <i x-show="loading"
                                   x-cloak
                                   class="fas fa-spinner fa-spin text-info"
                                   style="font-size: 0.85rem;"
                                   title="{{ __('Chargement...') }}"></i>
                            </span>
                        </div>

                        <div class="d-flex align-items-center justify-content-end flex-wrap" style="gap: 0.4rem;">
                            @if(!$isMany)
                                <x-guide-aide-button
                                    class="btn-light border"
                                    style="height: 30px; font-size: 0.82rem;"
                                    x-on:click.prevent="if (typeof window.openSoliLmsGuide === 'function') { window.openSoliLmsGuide(null, null, { viewType: viewType, apprenant_id: filters?.apprenant_id || '' }); }"
                                />
                                <div class="dropdown"
                                     x-show="!widgetViewConfig?.preview?.active && (viewType === 'widgets' || permissions.edit)"
                                     x-data="{
                                         uiScale: Number({{ (float) ($initialUiScale ?? 1.0) }}),
                                         applyScale(val) {
                                             const container = document.getElementById('{{ $channelSlug }}-widgets-container');
                                             if (container) container.style.setProperty('--gapp-widget-scale', String(val));
                                             window.dispatchEvent(new CustomEvent('gapp-dashboard-scale-change', { detail: { uiScale: val } }));
                                         },
                                         setScale(next) {
                                             const clamped = Math.max(0.8, Math.min(1.3, Math.round(Number(next) * 10) / 10));
                                             if (clamped === this.uiScale) return;
                                             this.uiScale = clamped;
                                             this.applyScale(this.uiScale);
                                             window.GappUI.HttpClient.post('{{ route('widgetUtilisateurs.saveDashboardSettings') }}', { ui_scale: this.uiScale })
                                                 .catch((e) => window.GappUI?.Notifier?.error(e.message));
                                         }
                                     }"
                                     @gapp-dashboard-scale-reset.window="uiScale = 1.0; applyScale(1.0); window.__gappWidgetDisplayModes = {};">
                                    <button type="button"
                                            class="btn btn-sm btn-light border dropdown-toggle d-inline-flex align-items-center"
                                            style="height: 30px; font-size: 0.82rem;"
                                            data-toggle="dropdown"
                                            aria-haspopup="true"
                                            aria-expanded="false"
                                            title="{{ __('Préférences d\'affichage') }}">
                                        <i class="fas fa-cog text-secondary mr-1"></i>
                                        <span class="d-none d-sm-inline">{{ __('Affichage') }}</span>
                                        <template x-if="permissions.edit && hiddenWidgets.length > 0">
                                            <span class="badge badge-success ml-1" x-text="hiddenWidgets.length"></span>
                                        </template>
                                    </button>
                                    <div class="dropdown-menu dropdown-menu-right p-2" style="min-width: 240px;">
                                        <template x-if="viewType === 'widgets'">
                                            <div>
                                                <div class="d-flex align-items-center justify-content-between px-1 py-1" @click.stop>
                                                    <span class="small text-muted font-weight-bold mr-2">{{ __('Taille') }}</span>
                                                    <div class="btn-group btn-group-sm" role="group" aria-label="{{ __('Taille du tableau de bord') }}">
                                                        <button type="button"
                                                                class="btn btn-outline-secondary d-inline-flex align-items-center justify-content-center p-0"
                                                                style="height: 26px; width: 32px; font-size: 0.78rem;"
                                                                title="{{ __('Réduire la taille') }}"
                                                                :disabled="uiScale <= 0.8"
                                                                @click.stop="setScale(uiScale - 0.1)">
                                                            A-
                                                        </button>
                                                        <button type="button"
                                                                class="btn btn-outline-secondary d-inline-flex align-items-center justify-content-center px-1 py-0"
                                                                style="height: 26px; min-width: 52px; font-size: 0.78rem;"
                                                                title="{{ __('Réinitialiser à 100 %') }}"
                                                                @click.stop="setScale(1.0)"
                                                                x-text="Math.round(uiScale * 100) + ' %'">
                                                        </button>
                                                        <button type="button"
                                                                class="btn btn-outline-secondary d-inline-flex align-items-center justify-content-center p-0"
                                                                style="height: 26px; width: 32px; font-size: 0.78rem;"
                                                                title="{{ __('Agrandir la taille') }}"
                                                                :disabled="uiScale >= 1.3"
                                                                @click.stop="setScale(uiScale + 0.1)">
                                                            A+
                                                        </button>
                                                    </div>
                                                </div>
                                            </div>
                                        </template>

                                        <template x-if="permissions.edit && hiddenWidgets.length > 0">
                                            <div>
                                                <div class="dropdown-divider my-1"></div>
                                                <div class="px-1 py-1 small text-muted font-weight-bold">
                                                    {{ __('Widgets masqués') }} (<span x-text="hiddenWidgets.length"></span>)
                                                </div>
                                                <template x-for="hw in hiddenWidgets" :key="'hw-' + hw.widget_id">
                                                    <button type="button"
                                                            class="dropdown-item d-flex align-items-center justify-content-between small px-2 py-1 rounded"
                                                            @click="window.GappUI.HttpClient.post('{{ route('widgetUtilisateurs.savePreference') }}', { widget_id: hw.widget_id, visible: true }).then((res) => { window.GappUI.Notifier.success(res.message); fetchItems(false); }).catch((e) => window.GappUI.Notifier.error(e.message))">
                                                        <span class="text-truncate" style="max-width: 170px;">
                                                            <i :class="hw.icon + ' mr-1 text-info'"></i>
                                                            <span x-text="hw.titre"></span>
                                                        </span>
                                                        <i class="fas fa-eye text-success ml-2"></i>
                                                    </button>
                                                </template>
                                            </div>
                                        </template>

                                        @if(!empty($canManageGroupeDashboard))
                                            <div class="dropdown-divider my-1"></div>
                                            <a href="{{ route('widgetUtilisateurs.groupeDashboard.index') }}"
                                               class="dropdown-item small text-info px-2 py-1 rounded">
                                                <i class="fas fa-sliders-h mr-1"></i>{{ __('Paramétrer les apprenants') }}
                                            </a>
                                        @endif

                                        <template x-if="permissions.edit">
                                            <div>
                                                <div class="dropdown-divider my-1"></div>
                                                <button type="button"
                                                        class="dropdown-item small text-danger px-2 py-1 rounded"
                                                        @click="window.GappUI.HttpClient.post('{{ route('widgetUtilisateurs.resetPreferences') }}').then((res) => { window.GappUI.Notifier.success(res.message); window.dispatchEvent(new CustomEvent('gapp-dashboard-scale-reset')); fetchItems(false); }).catch((e) => window.GappUI.Notifier.error(e.message))">
                                                    <i class="fas fa-undo mr-1"></i>{{ __('Réinitialiser par défaut') }}
                                                </button>
                                            </div>
                                        </template>
                                    </div>
                                </div>
                            @endif

                            <template x-if="viewTypes.length > 1">
                                <div class="btn-group btn-group-sm" role="group">
                                    <template x-for="vt in viewTypes" :key="vt.type">
                                        <button type="button"
                                                class="btn d-inline-flex align-items-center justify-content-center"
                                                style="height: 30px; min-width: 34px; font-size: 0.82rem;"
                                                :class="viewType === vt.type ? 'btn-info' : 'btn-outline-info'"
                                                :title="vt.label"
                                                :aria-label="vt.label"
                                                @click="if (vt.type === 'widgets') selectedIds = []; setViewType(vt.type)">
                                            <i :class="vt.icon"></i>
                                        </button>
                                    </template>
                                </div>
                            </template>
                        </div>
                    </div>

                    {{-- Ligne 2 : Filtres de périmètre / Statistiques & actions icônes (Supprimer filtre / Fixer) --}}
                    <div class="border-top pt-2 mt-2 d-flex flex-wrap align-items-center justify-content-between"
                         style="gap: 0.4rem;"
                         x-show="viewType === 'table' || {{ (!$isMany && !empty($filterContextConfig['enabled'])) ? 'true' : 'false' }} || hasActiveFilters">
                        <div class="d-flex flex-wrap align-items-center flex-grow-1" style="gap: 0.4rem;">
                            @if(!$isMany && !empty($filterContextConfig['enabled']))
                                <div x-show="viewType === 'widgets'">
                                    @include('PkgWidgets::widgetUtilisateur.custom._filter_context_bar', [
                                        'filterContextConfig' => $filterContextConfig,
                                        'channelSlug' => $channelSlug,
                                    ])
                                </div>
                            @endif

                            <div class="crud-stats d-flex flex-wrap align-items-center" x-show="viewType === 'table'" x-cloak>
                                <i class="fas fa-chart-bar text-info mr-2"></i>
                                <template x-for="stat in visibleStats" :key="stat.code || stat.label">
                                    <span class="badge mr-2 p-1"
                                          :class="stat.filterField ? (String(filters[stat.filterField] ?? '') === String(stat.filterValue) ? 'badge-primary' : 'badge-info') : 'badge-info'"
                                          :style="stat.filterField ? 'cursor: pointer;' : ''"
                                          @click="stat.filterField ? applyFilterStat(stat.filterField, String(filters[stat.filterField] ?? '') === String(stat.filterValue) ? '' : stat.filterValue) : null">
                                        <i :class="(stat.icon || 'fas fa-chart-pie') + ' mr-1'"></i>
                                        <span x-text="stat.label"></span> : <span x-text="stat.value ?? 0"></span>
                                    </span>
                                </template>

                                <template x-if="overflowStats.length > 0">
                                    <div class="dropdown d-inline-block mr-2">
                                        <button type="button"
                                                class="btn btn-xs btn-outline-info dropdown-toggle py-0 px-2"
                                                data-toggle="dropdown"
                                                aria-haspopup="true"
                                                aria-expanded="false"
                                                title="{{ __('Autres statistiques') }}">
                                            ...
                                        </button>
                                        <div class="dropdown-menu dropdown-menu-left">
                                            <template x-for="extraStat in overflowStats" :key="extraStat.code || extraStat.label">
                                                <a href="#"
                                                   class="dropdown-item d-flex justify-content-between align-items-center small"
                                                   @click.prevent="extraStat.filterField ? applyFilterStat(extraStat.filterField, String(filters[extraStat.filterField] ?? '') === String(extraStat.filterValue) ? '' : extraStat.filterValue) : null">
                                                    <span>
                                                        <i :class="(extraStat.icon || 'fas fa-folder') + ' mr-1 text-info'"></i>
                                                        <span x-text="extraStat.label"></span>
                                                    </span>
                                                    <span class="badge badge-info ml-3" x-text="extraStat.value ?? 0"></span>
                                                </a>
                                            </template>
                                        </div>
                                    </div>
                                </template>
                            </div>
                        </div>

                        <div class="d-flex align-items-center" style="gap: 0.35rem;" x-show="hasActiveFilters" x-cloak>
                            <button type="button"
                                    @click="resetFilters()"
                                    class="btn btn-sm btn-outline-warning d-inline-flex align-items-center justify-content-center p-0"
                                    style="height: 30px; width: 30px; font-size: 0.82rem;"
                                    title="{{ __('Supprimer le filtre') }}"
                                    aria-label="{{ __('Supprimer le filtre') }}">
                                <i class="fas fa-times"></i>
                            </button>

                            <template x-if="pinFilterUrl">
                                <button type="button"
                                        @click="togglePinFilters()"
                                        class="btn btn-sm d-inline-flex align-items-center justify-content-center p-0"
                                        style="height: 30px; width: 30px; font-size: 0.82rem;"
                                        :class="isFilterPinned ? 'btn-info' : 'btn-outline-info'"
                                        :title="isFilterPinned ? '{{ __('Filtre fixé automatiquement (cliquer pour détacher)') }}' : '{{ __('Fixer ce filtre') }}'"
                                        :aria-label="isFilterPinned ? '{{ __('Filtre fixé') }}' : '{{ __('Fixer ce filtre') }}'">
                                    <i class="fas fa-thumbtack"></i>
                                </button>
                            </template>
                        </div>
                    </div>
                </div>

                @if(count($resolvedFilters) > 0)
                    <div class="card-header py-2" x-show="viewType === 'table'" x-cloak>
                        <div class="row align-items-center" style="row-gap: 0.5rem;">
                            <div class="col-md-3 mb-2 mb-md-0">
                                <div class="input-group input-group-sm p-0">
                                    <input type="text"
                                           x-model="search"
                                           @keydown.enter.prevent="fetchItems()"
                                           @keydown.escape="clearSearch()"
                                           class="form-control crud-search-input"
                                           placeholder="{{ __('Core::msg.search') }} ..."
                                           autocomplete="off">
                                    <div class="input-group-append">
                                        <button type="button" x-show="search && search.length > 0" x-cloak @click="clearSearch()" class="btn btn-default">
                                            <i class="fas fa-times text-muted"></i>
                                        </button>
                                        <button type="button" @click="fetchItems()" class="btn btn-default">
                                            <i class="fas fa-search"></i>
                                        </button>
                                    </div>
                                </div>
                            </div>

                            @foreach($resolvedFilters as $filter)
                                <div class="col-md-3 mb-2 mb-md-0">
                                    <select class="form-control form-control-sm select2"
                                            data-gapp-filter="{{ $filter['field'] }}"
                                            data-placeholder="{{ $filter['placeholder'] ?? $filter['field'] }}">
                                        <option value=""></option>
                                        @foreach(($filter['options'] ?? []) as $opt)
                                            <option value="{{ $opt['id'] }}">{{ $opt['label'] }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                <div x-show="viewType === 'table'" x-cloak>
                    @include('PkgWidgets::widgetUtilisateur._table', ['isMany' => $isMany, 'channelSlug' => $channelSlug])
                </div>

                <div x-show="viewType === 'widgets'">
                    @include('PkgWidgets::widgetUtilisateur._widgets', ['channelSlug' => $channelSlug])
                </div>

                <div class="crud-bulk-action align-items-center justify-content-between"
                     x-show="viewType === 'table'"
                     :class="(viewType === 'table' && selectedIds.length > 0) ? 'd-flex' : 'd-none'">
                    <span class="bulk-selected-count-container">
                        <strong><span class="bulk-selected-count" x-text="selectedIds.length"></span> {{ __('élément(s) sélectionné(s)') }}</strong>
                    </span>
                    <span>
                        @can('edit-widgetUtilisateur')
                            <button type="button" class="btn btn-sm btn-info mr-2" @click="openBulkEdit()">
                                <i class="fas fa-edit mr-1"></i> {{ __('Core::msg.edit') }}
                            </button>
                        @endcan
                        @can('destroy-widgetUtilisateur')
                            <button type="button" class="btn btn-sm btn-outline-danger" @click="bulkDelete()">
                                <i class="fas fa-trash-alt mr-1"></i> {{ __('Core::msg.delete') }}
                            </button>
                        @endcan
                    </span>
                </div>
            </div>
        </div>
    </section>
</div>

@if($includeModals)
    @include('PkgWidgets::widgetUtilisateur._fields', [
        'channel' => $channel,
        'modalIdPrefix' => $modalIdPrefix,
        'lockedFields' => $lockedFields,
        'widgets' => $widgets ?? collect(),
        'users' => $users ?? collect(),
        'editableFields' => $editableFields ?? [],
    ])
    @include('PkgWidgets::widgetUtilisateur._show', [
        'channel' => $channel,
        'modalIdPrefix' => $modalIdPrefix,
    ])
@endif
<style>
    #{{ $channelSlug }}-widgets-container {
        font-size: calc(0.9rem * var(--gapp-widget-scale, 1));
    }
    #{{ $channelSlug }}-widgets-container .card-title {
        font-size: calc(1rem * var(--gapp-widget-scale, 1)) !important;
    }
    #{{ $channelSlug }}-widgets-container table th,
    #{{ $channelSlug }}-widgets-container table td,
    #{{ $channelSlug }}-widgets-container .list-group-item,
    #{{ $channelSlug }}-widgets-container .card-footer {
        font-size: calc(0.875rem * var(--gapp-widget-scale, 1)) !important;
    }
    #{{ $channelSlug }}-widgets-container .small,
    #{{ $channelSlug }}-widgets-container small {
        font-size: calc(0.8rem * var(--gapp-widget-scale, 1)) !important;
    }
    #{{ $channelSlug }}-widgets-container .badge {
        font-size: calc(0.75rem * var(--gapp-widget-scale, 1)) !important;
    }
    #{{ $channelSlug }}-widgets-container .btn-xs {
        font-size: calc(0.75rem * var(--gapp-widget-scale, 1)) !important;
        padding: calc(0.15rem * var(--gapp-widget-scale, 1)) calc(0.4rem * var(--gapp-widget-scale, 1)) !important;
    }
    #{{ $channelSlug }}-widgets-container .btn-sm,
    #{{ $channelSlug }}-widgets-container .btn-tool,
    #{{ $channelSlug }}-widgets-container .dropdown-item,
    #{{ $channelSlug }}-widgets-container .form-control-sm {
        font-size: calc(0.85rem * var(--gapp-widget-scale, 1)) !important;
    }
    #{{ $channelSlug }}-widgets-container .small-box h3 {
        font-size: calc(2rem * var(--gapp-widget-scale, 1)) !important;
    }
    #{{ $channelSlug }}-widgets-container .small-box p {
        font-size: calc(0.9rem * var(--gapp-widget-scale, 1)) !important;
    }
</style>
@endsection
