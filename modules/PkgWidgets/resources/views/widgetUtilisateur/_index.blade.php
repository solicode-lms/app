{{-- Gapp v3 --}}

@php
    $isMany = $isMany ?? false;
    $channel = $channel ?? 'widgetUtilisateur';
    $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
    $modalIdPrefix = $modalIdPrefix ?? $channelSlug;
    $includeModals = $includeModals ?? (!$isMany);
    $lockedFields = $lockedFields ?? [];

    $package = __('PkgWidgets::PkgWidgets.name');
    $titre = __('PkgWidgets::widgetUtilisateur.singular');
    $widgetUtilisateurPermissions = $widgetUtilisateurPermissions ?? ($permissions ?? []);
    $resolvedInlineFields = $inlineFields ?? ['ordre', 'visible'];
    $defaultViewType = $isMany ? 'table' : ($viewType ?? 'table');

    $resolvedFilters = (!$isMany && !empty($filters)) ? $filters : [
        [
            'field' => 'user_id',
            'placeholder' => __('PkgAutorisation::user.plural'),
            'options' => ($users ?? collect())->map(fn ($item) => ['id' => $item->id, 'label' => $item->name])->all(),
        ],
        [
            'field' => 'visible',
            'placeholder' => ucfirst(__('PkgWidgets::widgetUtilisateur.visible')),
            'options' => [
                ['id' => '1', 'label' => __('Oui')],
                ['id' => '0', 'label' => __('Non')],
            ],
        ],
    ];

    $resolvedInitialFilters = $isMany
        ? []
        : collect($resolvedFilters)
            ->pluck('field')
            ->filter()
            ->mapWithKeys(fn ($field) => [$field => ''])
            ->all();

    $gridConfig = [
        'entity' => 'widgetUtilisateur',
        'channel' => $channel,
        'isMany' => $isMany,
        'syncUrl' => !$isMany,
        'syncFiltersInUrl' => !$isMany,
        'reloadOnViewTypeChange' => !$isMany,
        'dragItemKey' => $dragItemKey ?? 'id',
        'urls' => [
            'index' => route('widgetUtilisateurs.index'),
            'show' => route('widgetUtilisateurs.show', ['widgetUtilisateur' => ':id']),
            'destroy' => route('widgetUtilisateurs.destroy', ['widgetUtilisateur' => ':id']),
            'bulkDelete' => route('widgetUtilisateurs.bulkDelete'),
            'fieldMeta' => route('widgetUtilisateurs.field.meta', ['id' => ':id', 'field' => ':field']),
            'patchInline' => route('widgetUtilisateurs.patchInline', ['id' => ':id']),
            'dataCalcul' => route('widgetUtilisateurs.dataCalcul'),
            'updateAttributes' => route('widgetUtilisateurs.updateAttributes'),
            ...(!empty($reorderUrl) ? ['reorder' => $reorderUrl] : []),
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
        'viewTypes' => $viewTypes ?? [['type' => 'table', 'label' => __('Vue Tableau'), 'icon' => 'fas fa-table'], ['type' => 'widgets', 'label' => __('Vue Widgets'), 'icon' => 'fas fa-th-large']],
        'viewType' => $defaultViewType,
        'initialFilters' => $resolvedInitialFilters,
        'ownedDefaults' => $ownedDefaults ?? [],
        'lockedFields' => $lockedFields,
        'permissions' => $widgetUtilisateurPermissions,
        'initialPermissionsByItem' => $isMany
            ? ['update' => [], 'delete' => [], 'view' => []]
            : ($permissionsByItem ?? ['update' => [], 'delete' => [], 'view' => []]),
    ];
@endphp

{{-- [START] Compatibilité V1 -> V3 : bloc autonome à supprimer après migration complète de V1 vers V3 --}}
@php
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
        $users = $users ?? ($widgetUtilisateur_relationData['users'] ?? collect());
        $widgets = $widgets ?? ($widgetUtilisateur_relationData['widgets'] ?? collect());

        $gridConfig['channel'] = $channel;
        $gridConfig['scope'] = $v1Scope;
        $gridConfig['lockedFields'] = $lockedFields;
        $gridConfig['perPage'] = $widgetUtilisateurs_initialMeta['per_page'] ?? $gridConfig['perPage'];
        $gridConfig['initialData'] = !empty($v1Scope) ? ($widgetUtilisateurs_initialData ?? []) : $gridConfig['initialData'];
        $gridConfig['initialMeta'] = !empty($v1Scope) ? ($widgetUtilisateurs_initialMeta ?? $gridConfig['initialMeta']) : $gridConfig['initialMeta'];
        $gridConfig['initialStats'] = !empty($v1Scope) ? ($widgetUtilisateurs_stats ?? []) : $gridConfig['initialStats'];
        $gridConfig['inlineFields'] = $widgetUtilisateur_inlineFields ?? $gridConfig['inlineFields'];
        $gridConfig['editableFields'] = $editableFields;
        $gridConfig['viewTypes'] = $widgetUtilisateur_viewTypes ?? $gridConfig['viewTypes'];
        $gridConfig['viewType'] = $widgetUtilisateur_viewType ?? $gridConfig['viewType'];
        $gridConfig['reloadOnViewTypeChange'] = false;
        $gridConfig['permissions'] = $widgetUtilisateur_permissions ?? $gridConfig['permissions'];
        $gridConfig['initialPermissionsByItem'] = $widgetUtilisateurs_permissionsByItem ?? $gridConfig['initialPermissionsByItem'];
    }
@endphp
{{-- [END] Compatibilité V1 -> V3 --}}

@section('widgetUtilisateur-index')
<div id="{{ $channelSlug }}-crud" class="crud" x-data='dataGrid(@json($gridConfig))'>
    @if(!$isMany)
        <x-crud-header
            id="{{ $channelSlug }}-crud-header"
            icon="fas fa-chart-pie"
            iconColor="text-info"
            title="{{ $widgetUtilisateur_title ?? __('PkgWidgets::widgetUtilisateur.plural') }}"
            :breadcrumbs="[
                ['label' => $package, 'url' => '#'],
                ['label' => $titre]
            ]"
        />
    @endif

    <section id="{{ $channelSlug }}-crud-table" class="{{ $isMany ? '' : 'content crud-table' }}">
        <div class="{{ $isMany ? '' : 'container-fluid' }}">
            <div class="card card-outline card-info {{ $isMany ? 'mb-0 shadow-none' : '' }}" id="{{ $channelSlug }}-card-crud">
                <div class="card-header">
                    <div class="row align-items-center">
                        <div class="col-sm-8">
                            <div class="stats-summary d-flex align-items-center flex-wrap">
                                <h5 class="mb-0 mr-3"><i class="fas fa-chart-bar text-info"></i></h5>
                                <div class="stats-summary-items d-flex align-items-center flex-wrap">
                                    <template x-if="visibleStats.length === 0">
                                        <span class="badge badge-info mr-2 p-1">
                                            <i class="fas fa-database mr-1"></i>
                                            {{ __('Total') }} : <span x-text="meta.total ?? 0"></span>
                                        </span>
                                    </template>

                                    <template x-for="stat in visibleStats" :key="stat.code || stat.label">
                                        <span class="badge mr-2 p-1 mb-1"
                                              :class="stat.filterField ? (String(filters[stat.filterField] ?? '') === String(stat.filterValue) ? 'badge-primary' : 'badge-info') : 'badge-info'"
                                              :style="stat.filterField ? 'cursor: pointer;' : ''"
                                              @click="stat.filterField ? applyFilterStat(stat.filterField, String(filters[stat.filterField] ?? '') === String(stat.filterValue) ? '' : stat.filterValue) : null">
                                            <i :class="(stat.icon || 'fas fa-chart-pie') + ' mr-1'"></i>
                                            <span x-text="stat.label"></span> : <span x-text="stat.value ?? 0"></span>
                                        </span>
                                    </template>

                                    <template x-if="overflowStats.length > 0">
                                        <div class="dropdown d-inline-block mr-2 mb-1">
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

                                    <button type="button"
                                            x-show="hasActiveFilters"
                                            x-cloak
                                            @click="resetFilters()"
                                            class="btn btn-xs btn-warning mr-2 mb-1 px-2 py-1 font-weight-bold d-inline-flex align-items-center"
                                            title="{{ __('Cliquer pour supprimer le filtre') }}">
                                        <i class="fas fa-filter mr-1"></i>
                                        <span>{{ __('Filtre actif') }}</span>
                                        <i class="fas fa-times ml-2"></i>
                                    </button>
                                    <button type="button"
                                            x-show="hasActiveFilters && pinFilterUrl"
                                            x-cloak
                                            @click="togglePinFilters()"
                                            class="btn btn-xs mr-2 mb-1 px-2 py-1 d-inline-flex align-items-center"
                                            :class="isFilterPinned ? 'btn-info' : 'btn-outline-info'"
                                            :title="isFilterPinned ? '{{ __('Filtre fixé automatiquement (cliquer pour détacher)') }}' : '{{ __('Fixer ce filtre') }}'">
                                        <i class="fas fa-thumbtack mr-1"></i>
                                        <span x-text="isFilterPinned ? '{{ __('Fixé') }}' : '{{ __('Fixer') }}'"></span>
                                    </button>

                                    <span x-show="loading" x-cloak class="text-muted small ml-1">
                                        <i class="fas fa-spinner fa-spin mr-1 text-info"></i>{{ __('Chargement...') }}
                                    </span>

                                    <span x-show="jobProgress.active" x-cloak class="badge badge-secondary ml-1 p-1">
                                        <i class="fas fa-cogs fa-spin mr-1"></i>
                                        <span x-text="jobProgress.label"></span>
                                        <span x-text="jobProgress.progress + '%'"></span>
                                    </span>
                                </div>
                            </div>
                        </div>

                        <div class="col-sm-4">
                            <div class="d-flex align-items-center justify-content-end">
                                <div class="actions d-flex align-items-center justify-content-end crud-action">
                                    @can('create-widgetUtilisateur')
                                        <a href="{{ route('widgetUtilisateurs.create') }}"
                                           @click.prevent="openCreate()"
                                           data-toggle="tooltip"
                                           title="{{ __('Core::msg.add') }}"
                                           class="btn btn-sm btn-outline-info mr-2">
                                            <i class="fas fa-plus"></i>
                                            @if($isMany)
                                                <span class="ml-1">{{ __('Core::msg.add') }}</span>
                                            @endif
                                        </a>
                                    @endcan

                                    @if(!$isMany)
                                        @canany(['import-widgetUtilisateur', 'export-widgetUtilisateur'])
                                            <div class="dropdown mr-2">
                                                <button class="btn btn-outline-info btn-sm dropdown-toggle" type="button" id="{{ $channelSlug }}-exportDropdown" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                                    <i class="fas fa-download"></i>
                                                </button>
                                                <div class="dropdown-menu dropdown-menu-right" aria-labelledby="{{ $channelSlug }}-exportDropdown">
                                                    @can('export-widgetUtilisateur')
                                                        <a class="dropdown-item" href="{{ route('widgetUtilisateurs.export', ['format' => 'xlsx']) }}">
                                                            <i class="fas fa-file-excel mr-1"></i> {{ __('Exporter') }} (XLSX)
                                                        </a>
                                                        <a class="dropdown-item" href="{{ route('widgetUtilisateurs.export', ['format' => 'csv']) }}">
                                                            <i class="fas fa-file-csv mr-1"></i> {{ __('Exporter') }} (CSV)
                                                        </a>
                                                    @endcan
                                                    @can('import-widgetUtilisateur')
                                                        <form class="dropdown-item mb-0" action="{{ route('widgetUtilisateurs.import') }}" method="post" enctype="multipart/form-data" id="{{ $channelSlug }}-importForm">
                                                            @csrf
                                                            <label for="{{ $channelSlug }}-uploadImport" class="mb-0" style="cursor: pointer;">
                                                                <i class="fas fa-file-upload mr-1"></i> {{ __('Importer') }}
                                                            </label>
                                                            <input type="file" id="{{ $channelSlug }}-uploadImport" name="file" style="display:none;" onchange="document.getElementById('{{ $channelSlug }}-importForm').submit()" />
                                                        </form>
                                                    @endcan
                                                </div>
                                            </div>
                                        @endcanany

                                        <template x-if="viewTypes.length > 1">
                                            <div class="dropdown mr-2">
                                                <button class="btn btn-outline-info btn-sm dropdown-toggle" type="button" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                                    <i :class="(viewTypes.find(v => v.type === viewType)?.icon) || 'fas fa-table'"></i>
                                                </button>
                                                <div class="dropdown-menu dropdown-menu-right">
                                                    <template x-for="vt in viewTypes" :key="vt.type">
                                                        <button type="button"
                                                                class="dropdown-item"
                                                                :class="{ 'active': viewType === vt.type }"
                                                                @click="setViewType(vt.type)">
                                                            <i :class="vt.icon + ' mr-2'"></i>
                                                            <span x-text="vt.label"></span>
                                                        </button>
                                                    </template>
                                                </div>
                                            </div>
                                        </template>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Barre de recherche & filtres dynamiques stateless (Select2) -->
                <div class="card-header">
                    <div class="row align-items-center">
                        <div class="{{ count($resolvedFilters) > 0 ? ($isMany ? 'col-md-5 mb-2 mb-md-0' : 'col-md-4 mb-2 mb-md-0') : 'col-md-6 mx-auto' }}">
                            <div class="input-group input-group-sm p-0">
                                <input
                                    type="text"
                                    x-model="search"
                                    @keydown.enter.prevent="fetchItems()"
                                    @keydown.escape="clearSearch()"
                                    id="{{ $channelSlug }}-search"
                                    class="form-control crud-search-input"
                                    placeholder="{{ __('Core::msg.search') }} ..."
                                    autocomplete="off"
                                >
                                <div class="input-group-append">
                                    <button
                                        type="button"
                                        x-show="search && search.length > 0"
                                        x-cloak
                                        @click="clearSearch()"
                                        class="btn btn-default"
                                        title="{{ __('Effacer la recherche') }}"
                                    >
                                        <i class="fas fa-times text-muted"></i>
                                    </button>
                                    <button type="button" @click="fetchItems()" class="btn btn-default" title="{{ __('Core::msg.search') }}">
                                        <i class="fas fa-search"></i>
                                    </button>
                                </div>
                            </div>
                        </div>

                        @foreach($resolvedFilters as $filter)
                            @php
                                $fieldKey = $filter['field'];
                                $colClass = $isMany ? 'col-md-3 mb-2 mb-md-0' : 'col-md-3 mb-2 mb-md-0';
                                $placeholder = $filter['placeholder'] ?? ($filter['label'] ?? ucfirst($fieldKey));
                                $hasColorOptions = collect($filter['options'] ?? [])->contains(fn ($opt) => !empty($opt['color']));
                            @endphp
                            <div class="{{ $colClass }}">
                                <select class="form-control form-control-sm select2{{ $hasColorOptions ? ' select2Color' : '' }}"
                                        data-gapp-filter="{{ $fieldKey }}"
                                        data-placeholder="{{ $placeholder }}"
                                        @if(!empty($filter['targetDynamicDropdown']))
                                            data-target-dropdown="{{ $filter['targetDynamicDropdown'] }}"
                                            data-target-api-url="{{ $filter['targetDynamicDropdownApiUrl'] ?? '' }}"
                                            data-target-filter="{{ $filter['targetDynamicDropdownFilter'] ?? $fieldKey }}"
                                        @endif>
                                    <option value=""></option>
                                    @foreach(($filter['options'] ?? []) as $opt)
                                        <option value="{{ $opt['id'] }}"@if(!empty($opt['color'])) data-color="{{ $opt['color'] }}"@endif @if(!$isMany && (string) request()->query($fieldKey, '') === (string) $opt['id']) selected @endif>{{ $opt['label'] }}</option>
                                    @endforeach
                                </select>
                            </div>
                        @endforeach
                    </div>
                </div>

                <div x-show="viewType === 'table'">
                    @include('PkgWidgets::widgetUtilisateur._table', ['isMany' => $isMany, 'channelSlug' => $channelSlug])
                </div>

                @if(!$isMany)
                    <div x-show="viewType === 'widgets'" x-cloak class="card-body">
                        <div class="row">
                            <template x-for="item in items" :key="'widget-' + item.id">
                                <div class="col-12 col-md-6 col-lg-4 mb-3" data-gapp-drag-item :data-id="item.id" :class="dragRowClass(item)" :draggable="canDragOrdre(item)" @dragstart="dragStartOrdre($event, item)" @dragover="dragOverOrdre($event, item)" @drop="dropOrdre($event, item)" @dragend="dragEndOrdre()">
                                    <div class="card h-100 border shadow-sm gapp-widget-card-shell">
                                        <div class="card-body">
                                            <div class="d-flex justify-content-between align-items-start mb-2">
                                                <h6 class="font-weight-bold mb-0" x-text="item.titre"></h6>
                                                <span class="badge"
                                                      :class="item.visible ? 'badge-success' : 'badge-secondary'"
                                                      x-text="item.visible ? '{{ __('Oui') }}' : '{{ __('Non') }}'"></span>
                                            </div>
                                            <p class="text-muted small mb-2" x-text="item.user_name || '—'"></p>
                                        </div>
                                        <div class="card-footer bg-white d-flex justify-content-between align-items-center">
                                            <button type="button"
                                                    class="btn btn-xs btn-outline-info"
                                                    x-show="permissions.edit && canItem('update', item.id)"
                                                    @click="updateItemAttributes(item, { visible: item.visible ? 0 : 1 })">
                                                <span x-text="item.visible ? '{{ __('Désactiver') }}' : '{{ __('Activer') }}'"></span>
                                            </button>
                                            <div>
                                                <button type="button" class="btn btn-xs btn-default" x-show="permissions.show && canItem('view', item.id)" @click="openShow(item)">
                                                    <i class="fas fa-info-circle"></i>
                                                </button>
                                                <button type="button" class="btn btn-xs btn-info ml-1" x-show="permissions.edit && canItem('update', item.id)" @click="openEdit(item)">
                                                    <i class="fas fa-pen-square"></i>
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </div>
                @endif

                <!-- Barre d'actions groupées -->
                <div class="crud-bulk-action align-items-center justify-content-between"
                     x-show="viewType === 'table'"
                     :class="selectedIds.length > 0 ? 'd-flex' : 'd-none'">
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
        'users' => $users ?? collect(),
        'widgets' => $widgets ?? collect(),
        'editableFields' => $editableFields ?? [],
    ])
    @include('PkgWidgets::widgetUtilisateur._show', [
        'channel' => $channel,
        'modalIdPrefix' => $modalIdPrefix,
    ])
@endif
@show
