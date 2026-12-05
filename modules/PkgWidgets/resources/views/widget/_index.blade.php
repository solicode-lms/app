{{-- Gapp v3 --}}

@php
    $isMany = $isMany ?? false;
    $channel = $channel ?? 'widget';
    $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
    $modalIdPrefix = $modalIdPrefix ?? $channelSlug;
    $includeModals = $includeModals ?? (!$isMany);
    $lockedFields = $lockedFields ?? [];

    $package = __('PkgWidgets::PkgWidgets.name');
    $titre = __('PkgWidgets::widget.singular');
    $widgetPermissions = $widgetPermissions ?? ($permissions ?? []);
    $resolvedInlineFields = $inlineFields ?? ['ordre', 'name', 'is_default_visible', 'sys_color_id'];

    $resolvedFilters = (!$isMany && !empty($filters)) ? $filters : [
        ...(!$isMany ? [
            [
                'field' => 'section',
                'placeholder' => __('PkgWidgets::widget.section'),
                'options' => \Modules\PkgWidgets\Enums\WidgetSectionEnum::options(),
            ],
            [
                'field' => 'type',
                'placeholder' => __('PkgWidgets::widget.type'),
                'options' => \Modules\PkgWidgets\Enums\WidgetTypeEnum::options(),
            ],
            [
                'field' => 'sys_color_id',
                'placeholder' => __('Core::sysColor.plural'),
                'options' => ($sysColors ?? collect())->map(fn ($item) => [
                    'id' => $item->id,
                    'label' => $item->name,
                    'color' => $item->hex,
                ])->all(),
            ],
        ] : []),
    ];

    $resolvedInitialFilters = $isMany
        ? []
        : collect($resolvedFilters)
            ->pluck('field')
            ->filter()
            ->mapWithKeys(fn ($field) => [$field => ''])
            ->all();

    $gridConfig = [
        'entity' => 'widget',
        'channel' => $channel,
        'isMany' => $isMany,
        'syncUrl' => !$isMany,
        'syncFiltersInUrl' => !$isMany,
        'urls' => [
            'index' => route('widgets.index'),
            'show' => route('widgets.show', ['widget' => ':id']),
            'destroy' => route('widgets.destroy', ['widget' => ':id']),
            'bulkDelete' => route('widgets.bulkDelete'),
            'fieldMeta' => route('widgets.field.meta', ['id' => ':id', 'field' => ':field']),
            'patchInline' => route('widgets.patchInline', ['id' => ':id']),
            'dataCalcul' => route('widgets.dataCalcul'),
            'updateAttributes' => route('widgets.updateAttributes'),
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
        'maxVisibleStats' => 4,
        'inlineFields' => $resolvedInlineFields,
        'editableFields' => $editableFields ?? [],
        'lockedFields' => $lockedFields,
        'viewTypes' => $viewTypes ?? [['type' => 'table', 'label' => __('Vue Tableau'), 'icon' => 'fas fa-table']],
        'viewType' => $viewType ?? 'table',
        'initialFilters' => $resolvedInitialFilters,
        'permissions' => $widgetPermissions,
        'initialPermissionsByItem' => $isMany
            ? ['update' => [], 'delete' => [], 'view' => []]
            : ($permissionsByItem ?? ['update' => [], 'delete' => [], 'view' => []]),
    ];
@endphp

{{-- [START] Compatibilité V1 -> V3 : bloc autonome à supprimer après migration complète de V1 vers V3 --}}
@php
    if (!empty($contextKey) || isset($widget_scope)) {
        $v1Scope = $scope ?? ($widget_scope ?? []);
        $channel = 'widget-' . \Illuminate\Support\Str::slug(str_replace(['.', '_'], '-', $contextKey ?? 'v1'), '-');
        $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
        $modalIdPrefix = $channelSlug;
        $lockedFields = !empty($lockedFields) ? $lockedFields : array_keys($v1Scope);
        if (!empty($v1Scope)) {
            $includeModals = true;
        }
        $editableFields = $editableFields ?? ($widget_editableFields ?? []);
        $typeOptions = $typeOptions ?? \Modules\PkgWidgets\Enums\WidgetTypeEnum::options();
        $sectionOptions = $sectionOptions ?? \Modules\PkgWidgets\Enums\WidgetSectionEnum::options();
        $sysColors = $sysColors ?? \Modules\Core\Models\SysColor::orderBy('name')->get();
        $sysModels = $sysModels ?? \Modules\Core\Models\SysModel::orderBy('name')->get();
        $roles = $roles ?? \Modules\PkgAutorisation\Models\Role::orderBy('name')->get();

        $gridConfig['channel'] = $channel;
        $gridConfig['scope'] = $v1Scope;
        $gridConfig['lockedFields'] = $lockedFields;
        $gridConfig['perPage'] = $widgets_initialMeta['per_page'] ?? $gridConfig['perPage'];
        $gridConfig['initialData'] = !empty($v1Scope) ? ($widgets_initialData ?? []) : $gridConfig['initialData'];
        $gridConfig['initialMeta'] = !empty($v1Scope) ? ($widgets_initialMeta ?? $gridConfig['initialMeta']) : $gridConfig['initialMeta'];
        $gridConfig['initialStats'] = !empty($v1Scope) ? ($widgets_stats ?? []) : $gridConfig['initialStats'];
        $gridConfig['inlineFields'] = $widget_inlineFields ?? $gridConfig['inlineFields'];
        $gridConfig['editableFields'] = $editableFields;
        $gridConfig['permissions'] = $widgets_permissions ?? $gridConfig['permissions'];
        $gridConfig['initialPermissionsByItem'] = $widgets_permissionsByItem ?? $gridConfig['initialPermissionsByItem'];
    }
@endphp
{{-- [END] Compatibilité V1 -> V3 --}}

@section('widget-index')
<script type="application/json" id="{{ $channelSlug }}-grid-config">@json($gridConfig)</script>

<div id="{{ $channelSlug }}-crud" class="crud" x-data="dataGrid(JSON.parse(document.getElementById('{{ $channelSlug }}-grid-config').textContent))">
    @if(!$isMany)
        @section('widget-crud-header')
        <section class="content-header crud-header">
            <div class="container-fluid">
                <div class="row mb-2 align-items-center">
                    <div class="col-sm-6 crud-title">
                        <h1>
                            <i class="nav-icon fas fa-chart-bar text-info mr-2"></i>
                            {{ $widget_title ?? __('PkgWidgets::widget.plural') }}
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
            <div class="card {{ $isMany ? 'card-default mb-0' : 'card-outline card-info' }}" id="{{ $channelSlug }}-card-crud">
                <div class="card-header">
                    <div class="row align-items-center">
                        <div class="col-sm-8">
                            <div class="crud-stats d-flex flex-wrap align-items-center">
                                <i class="fas fa-chart-bar text-info mr-2"></i>
                                <template x-for="stat in visibleStats" :key="stat.code || stat.label">
                                    <span class="badge mr-2 p-1 mb-1"
                                          :class="stat.filterField ? (String(filters[stat.filterField] ?? '') === String(stat.filterValue) ? 'badge-primary' : 'badge-info') : 'badge-info'"
                                          :style="stat.filterField ? 'cursor: pointer;' : ''"
                                          @click="stat.filterField ? applyFilterStat(stat.filterField, String(filters[stat.filterField] ?? '') === String(stat.filterValue) ? '' : stat.filterValue) : null">
                                        <i :class="(stat.icon || 'fas fa-chart-pie') + ' mr-1'"></i>
                                        <span x-text="stat.label"></span> : <span x-text="stat.value ?? 0"></span>
                                    </span>
                                </template>

                                <span x-show="hasActiveFilters" x-cloak class="badge badge-warning mr-2 p-1 mb-1">
                                    <i class="fas fa-filter mr-1"></i>
                                    {{ __('Filtre actif') }}
                                    <a href="#" @click.prevent="resetFilters()" class="text-dark ml-1 font-weight-bold">&times;</a>
                                </span>

                                <span x-show="loading" x-cloak class="text-muted small ml-1">
                                    <i class="fas fa-spinner fa-spin mr-1 text-info"></i>{{ __('Chargement...') }}
                                </span>
                            </div>
                        </div>

                        <div class="col-sm-4">
                            <div class="d-flex align-items-center justify-content-end flex-wrap">
                                @if(!$isMany)
                                    @can('create-widget')
                                        <button type="button"
                                                class="btn btn-sm btn-outline-success mr-2"
                                                @click="window.GappUI.HttpClient.post('{{ route('widgets.syncFromCode') }}').then((res) => { window.GappUI.Notifier.success(res.message); fetchItems(false); }).catch((e) => window.GappUI.Notifier.error(e.message || 'Erreur de synchronisation.'))">
                                            <i class="fas fa-sync-alt mr-1"></i>
                                            {{ __('Synchroniser depuis le code') }}
                                        </button>
                                    @endcan
                                @endif

                                @can('create-widget')
                                    <a href="{{ route('widgets.create') }}"
                                       @click.prevent="openCreate()"
                                       title="{{ __('Core::msg.add') }}"
                                       class="btn btn-sm btn-outline-info mr-2">
                                        <i class="fas fa-plus"></i>
                                    </a>
                                @endcan

                                @if(!$isMany)
                                    @canany(['import-widget', 'export-widget'])
                                        <div class="dropdown">
                                            <button class="btn btn-outline-info btn-sm dropdown-toggle" type="button" data-toggle="dropdown">
                                                <i class="fas fa-download"></i>
                                            </button>
                                            <div class="dropdown-menu dropdown-menu-right">
                                                @can('export-widget')
                                                    <a class="dropdown-item" href="{{ route('widgets.export', ['format' => 'xlsx']) }}">
                                                        <i class="fas fa-file-excel mr-2 text-success"></i>{{ __('Exporter XLSX') }}
                                                    </a>
                                                    <a class="dropdown-item" href="{{ route('widgets.export', ['format' => 'csv']) }}">
                                                        <i class="fas fa-file-csv mr-2 text-info"></i>{{ __('Exporter CSV') }}
                                                    </a>
                                                @endcan
                                            </div>
                                        </div>
                                    @endcanany
                                @endif
                            </div>
                        </div>
                    </div>
                </div>

                @if(count($resolvedFilters) > 0 || !$isMany)
                    <div class="card-header">
                        <div class="row align-items-center">
                            <div class="{{ count($resolvedFilters) > 0 ? 'col-md-3 mb-2 mb-md-0' : 'col-md-6 mx-auto' }}">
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
                                @php
                                    $fieldKey = $filter['field'];
                                    $placeholder = $filter['placeholder'] ?? ($filter['label'] ?? ucfirst($fieldKey));
                                    $hasColorOptions = collect($filter['options'] ?? [])->contains(fn ($opt) => !empty($opt['color']));
                                @endphp
                                <div class="col-md-3 mb-2 mb-md-0">
                                    <select class="form-control form-control-sm select2 {{ $hasColorOptions ? 'select2Color' : '' }}"
                                            data-gapp-filter="{{ $fieldKey }}"
                                            data-placeholder="{{ $placeholder }}">
                                        <option value=""></option>
                                        @foreach(($filter['options'] ?? []) as $opt)
                                            <option value="{{ $opt['id'] }}"
                                                    @if(!empty($opt['color'])) data-color="{{ $opt['color'] }}" @endif
                                                    @if(!$isMany && (string) request()->query($fieldKey, '') === (string) $opt['id']) selected @endif>{{ $opt['label'] }}</option>
                                        @endforeach
                                    </select>
                                </div>
                            @endforeach
                        </div>
                    </div>
                @endif

                <div x-show="viewType === 'table'">
                    @include('PkgWidgets::widget._table', ['isMany' => $isMany, 'channelSlug' => $channelSlug])
                </div>

                <div class="crud-bulk-action align-items-center justify-content-between"
                     :class="selectedIds.length > 0 ? 'd-flex' : 'd-none'">
                    <span class="bulk-selected-count-container">
                        <strong><span class="bulk-selected-count" x-text="selectedIds.length"></span> {{ __('élément(s) sélectionné(s)') }}</strong>
                    </span>
                    <span>
                        @can('edit-widget')
                            <button type="button" class="btn btn-sm btn-info mr-2" @click="openBulkEdit()">
                                <i class="fas fa-edit mr-1"></i> {{ __('Core::msg.edit') }}
                            </button>
                        @endcan
                        @can('destroy-widget')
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
    @include('PkgWidgets::widget._fields', [
        'channel' => $channel,
        'modalIdPrefix' => $modalIdPrefix,
        'lockedFields' => $lockedFields,
        'typeOptions' => $typeOptions ?? \Modules\PkgWidgets\Enums\WidgetTypeEnum::options(),
        'sectionOptions' => $sectionOptions ?? \Modules\PkgWidgets\Enums\WidgetSectionEnum::options(),
        'sysColors' => $sysColors ?? collect(),
        'sysModels' => $sysModels ?? collect(),
        'roles' => $roles ?? collect(),
        'editableFields' => $editableFields ?? [],
    ])
    @include('PkgWidgets::widget._show', [
        'channel' => $channel,
        'modalIdPrefix' => $modalIdPrefix,
    ])
@endif
@show
