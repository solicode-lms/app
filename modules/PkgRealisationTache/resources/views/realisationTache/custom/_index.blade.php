@extends('PkgRealisationTache::realisationTache._index')

@section('realisationTache-index')
@php
    $isMany = $isMany ?? false;
    $channel = $channel ?? 'realisationTache';
    $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
    $modalIdPrefix = $modalIdPrefix ?? $channelSlug;
    $includeModals = $includeModals ?? (!$isMany);
    $lockedFields = $lockedFields ?? [];

    $package = __('PkgRealisationTache::PkgRealisationTache.name');
    $titre = __('PkgRealisationTache::realisationTache.singular');
    $realisationTachePermissions = $realisationTachePermissions ?? ($permissions ?? []);
    $resolvedInlineFields = $inlineFields ?? ['etat_realisation_tache_id', 'note', 'remarque_evaluateur'];
    $defaultViewType = $isMany ? 'table' : ($viewType ?? 'table');

    $resolvedWorkflowTachesList = $workflowTachesList
        ?? \Modules\PkgRealisationTache\Models\WorkflowTache::with('sysColor')->orderBy('ordre')->get();
    $resolvedSituationWorkflowMap = $situationWorkflowMap
        ?? \Modules\PkgRealisationTache\Services\SituationPedagogiqueService::SITUATION_WORKFLOW_MAP;
    $resolvedEtatsByFormateur = $etatsByFormateurAndWorkflow
        ?? app(\Modules\PkgRealisationTache\Services\RealisationTacheService::class)->loadEtatsByFormateurAndWorkflow();
    $resolvedEtatsByFormateurList = $etatsByFormateur
        ?? app(\Modules\PkgRealisationTache\Services\RealisationTacheService::class)->loadEtatsByFormateur();
    $resolvedIsEvaluateur = $isEvaluateur
        ?? (bool) (auth()->user() && auth()->user()->hasRole(\Modules\PkgAutorisation\Models\Role::EVALUATEUR_ROLE));

    $authUser = auth()->user();
    $activeRoleService = app(\Modules\Core\Services\ActiveRoleService::class);
    $resolvedIsKanbanApprenantOnly = $isKanbanApprenantOnly
        ?? (bool) ($authUser
            && $activeRoleService->hasActiveUiRole($authUser, \Modules\PkgAutorisation\Models\Role::APPRENANT_ROLE)
            && !$activeRoleService->hasActiveUiRole($authUser, [
                \Modules\PkgAutorisation\Models\Role::FORMATEUR_ROLE,
                \Modules\PkgAutorisation\Models\Role::ADMIN_FORMATEUR_ROLE,
                \Modules\PkgAutorisation\Models\Role::ADMIN_ROLE,
                'root',
                \Modules\PkgAutorisation\Models\Role::EVALUATEUR_ROLE,
            ]));
    $resolvedKanbanFallbackViewType = $kanbanFallbackViewType
        ?? (($authUser
            && $activeRoleService->hasActiveUiRole($authUser, \Modules\PkgAutorisation\Models\Role::EVALUATEUR_ROLE)
            && !$activeRoleService->hasActiveUiRole($authUser, [
                \Modules\PkgAutorisation\Models\Role::FORMATEUR_ROLE,
                \Modules\PkgAutorisation\Models\Role::ADMIN_FORMATEUR_ROLE,
                \Modules\PkgAutorisation\Models\Role::ADMIN_ROLE,
                'root',
            ])) ? 'table-evaluation' : 'table');
    $kanbanGuardConfig = [
        'isKanbanApprenantOnly' => $resolvedIsKanbanApprenantOnly,
        'fallbackViewType' => $resolvedKanbanFallbackViewType,
        'viewPreferenceUrl' => (!$isMany && \Illuminate\Support\Facades\Route::has('realisationTaches.viewPreference'))
            ? route('realisationTaches.viewPreference')
            : null,
        'kanbanPerPage' => 1000,
    ];

    $resolvedFilters = (!$isMany && !empty($filters)) ? $filters : [
        ...(!$isMany ? [[
            'field' => 'tache_id',
            'placeholder' => __('PkgCreationTache::tache.plural'),
            'options' => ($taches ?? collect())->map(fn ($item) => ['id' => $item->id, 'label' => (string) $item->titre])->all(),
        ]] : []),
        [
            'field' => 'etat_realisation_tache_id',
            'placeholder' => __('PkgRealisationTache::etatRealisationTache.plural'),
            'options' => ($etatRealisationTaches ?? collect())->map(fn ($item) => ['id' => $item->id, 'label' => (string) $item->nom, 'color' => $item->sysColor?->hex])->all(),
        ],
        ...(!$isMany ? [[
            'field' => 'realisation_projet_id',
            'placeholder' => __('PkgRealisationProjets::realisationProjet.plural'),
            'options' => ($realisationProjets ?? collect())->map(fn ($item) => ['id' => $item->id, 'label' => (string) $item])->all(),
        ]] : []),
        ...(!$isMany ? [[
            'field' => 'tache_affectation_id',
            'placeholder' => __('PkgRealisationTache::tacheAffectation.plural'),
            'options' => ($tacheAffectations ?? collect())->map(fn ($item) => ['id' => $item->id, 'label' => (string) $item])->all(),
        ]] : []),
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
                'situation_pedagogique' => '',
                'custom_etats' => '',
                'RealisationProjet.Apprenant_id' => '',
                'RealisationProjet.Affectation_projet_id' => '',
            ]
        );

    $resolvedViewTypes = $viewTypes ?? [
        ['type' => 'table', 'label' => __('Vue Tableau'), 'icon' => 'fas fa-table'],
        ['type' => 'kanban', 'label' => __('Vue Kanban'), 'icon' => 'fas fa-columns'],
        ['type' => 'table-evaluation', 'label' => __('Vue Évaluation'), 'icon' => 'fas fa-clipboard-check'],
    ];

    $gridConfig = [
        'entity' => 'realisationTache',
        'channel' => $channel,
        'isMany' => $isMany,
        'syncUrl' => !$isMany,
        'syncFiltersInUrl' => !$isMany,
        'reloadOnViewTypeChange' => false,
        'nonPinnedFilterFields' => ['situation_pedagogique', 'custom_etats'],
        'urls' => [
            'index' => route('realisationTaches.index'),
            'show' => route('realisationTaches.show', ['realisationTache' => ':id']),
            'destroy' => route('realisationTaches.destroy', ['realisationTache' => ':id']),
            'bulkDelete' => route('realisationTaches.bulkDelete'),
            'fieldMeta' => route('realisationTaches.field.meta', ['id' => ':id', 'field' => ':field']),
            'patchInline' => route('realisationTaches.patchInline', ['id' => ':id']),
            'dataCalcul' => route('realisationTaches.dataCalcul'),
            'updateAttributes' => route('realisationTaches.updateAttributes'),
            'notifications' => route('notifications.getUserNotifications'),
        ],
        'defaultSort' => 'tache_ordre',
        'defaultDir' => 'asc',
        'perPage' => $isMany ? 10 : ($defaultViewType === 'kanban' ? 1000 : ($initialMeta['per_page'] ?? 25)),
        'initialData' => $isMany ? [] : ($initialData ?? []),
        'initialMeta' => $isMany
            ? ['current_page' => 1, 'last_page' => 1, 'per_page' => 10, 'total' => 0, 'from' => 0, 'to' => 0]
            : ($initialMeta ?? []),
        'initialStats' => $isMany ? [] : ($initialStats ?? []),
        'maxVisibleStats' => 4,
        'inlineFields' => $resolvedInlineFields,
        'editableFields' => $editableFields ?? [],
        'viewTypes' => $resolvedViewTypes,
        'viewType' => $defaultViewType,
        'initialFilters' => $resolvedInitialFilters,
        'ownedDefaults' => $ownedDefaults ?? [],
        'lockedFields' => $lockedFields,
        'permissions' => $realisationTachePermissions,
        'initialPermissionsByItem' => $isMany
            ? ['update' => [], 'delete' => [], 'view' => []]
            : ($permissionsByItem ?? ['update' => [], 'delete' => [], 'view' => []]),
    ];

    if (!empty($contextKey) || isset($realisationTache_scope)) {
        $v1Scope = $scope ?? ($realisationTache_scope ?? []);
        $channel = 'realisationTache-' . \Illuminate\Support\Str::slug(str_replace(['.', '_'], '-', $contextKey ?? 'v1'), '-');
        $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
        $modalIdPrefix = $channelSlug;
        $lockedFields = !empty($lockedFields) ? $lockedFields : array_keys($v1Scope);
        if (!empty($v1Scope)) {
            $includeModals = true;
        }
        $editableFields = $editableFields ?? ($realisationTache_editableFields ?? []);
        $taches = $taches ?? ($realisationTache_relationData['taches'] ?? collect());
        $etatRealisationTaches = $etatRealisationTaches ?? ($realisationTache_relationData['etatRealisationTaches'] ?? collect());
        $realisationProjets = $realisationProjets ?? ($realisationTache_relationData['realisationProjets'] ?? collect());
        $tacheAffectations = $tacheAffectations ?? ($realisationTache_relationData['tacheAffectations'] ?? collect());

        $gridConfig['channel'] = $channel;
        $gridConfig['scope'] = $v1Scope;
        $gridConfig['lockedFields'] = $lockedFields;
        $gridConfig['perPage'] = $realisationTaches_initialMeta['per_page'] ?? $gridConfig['perPage'];
        $gridConfig['initialData'] = !empty($v1Scope) ? ($realisationTaches_initialData ?? []) : $gridConfig['initialData'];
        $gridConfig['initialMeta'] = !empty($v1Scope) ? ($realisationTaches_initialMeta ?? $gridConfig['initialMeta']) : $gridConfig['initialMeta'];
        $gridConfig['initialStats'] = !empty($v1Scope) ? ($realisationTaches_stats ?? []) : $gridConfig['initialStats'];
        $gridConfig['inlineFields'] = $realisationTache_inlineFields ?? $gridConfig['inlineFields'];
        $gridConfig['editableFields'] = $editableFields;
        $gridConfig['viewTypes'] = $realisationTache_viewTypes ?? $gridConfig['viewTypes'];
        $gridConfig['viewType'] = $realisationTache_viewType ?? $gridConfig['viewType'];
        $gridConfig['reloadOnViewTypeChange'] = false;
        $gridConfig['permissions'] = $realisationTache_permissions ?? $gridConfig['permissions'];
        $gridConfig['initialPermissionsByItem'] = $realisationTaches_permissionsByItem ?? $gridConfig['initialPermissionsByItem'];
    }
@endphp

<div id="{{ $channelSlug }}-crud"
     class="crud"
     x-data='dataGrid(@json($gridConfig))'
     x-init='initRealisationTacheKanbanGuard($data, @json($kanbanGuardConfig))'>
    @if(!$isMany)
        <x-crud-header
            id="{{ $channelSlug }}-crud-header"
            icon="fas fa-laptop-code"
            iconColor="text-info"
            title="{{ $realisationTache_title ?? __('PkgRealisationTache::realisationTache.plural') }}"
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
                            <x-crud-stats-v3 />
                        </div>

                        <div class="col-sm-4">
                            <div class="d-flex align-items-center justify-content-end">
                                <div class="actions d-flex align-items-center justify-content-end crud-action">
                                    @can('create-realisationTache')
                                        <a href="{{ route('realisationTaches.create') }}"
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
                                        @canany(['import-realisationTache', 'export-realisationTache'])
                                            <div class="dropdown mr-2">
                                                <button class="btn btn-outline-info btn-sm dropdown-toggle" type="button" id="{{ $channelSlug }}-exportDropdown" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                                    <i class="fas fa-download"></i>
                                                </button>
                                                <div class="dropdown-menu dropdown-menu-right" aria-labelledby="{{ $channelSlug }}-exportDropdown">
                                                    @can('export-realisationTache')
                                                        <a class="dropdown-item" href="{{ route('realisationTaches.export', ['format' => 'xlsx']) }}">
                                                            <i class="fas fa-file-excel mr-1"></i> {{ __('Exporter') }} (XLSX)
                                                        </a>
                                                        <a class="dropdown-item" href="{{ route('realisationTaches.export', ['format' => 'csv']) }}">
                                                            <i class="fas fa-file-csv mr-1"></i> {{ __('Exporter') }} (CSV)
                                                        </a>
                                                    @endcan
                                                    @can('import-realisationTache')
                                                        <form class="dropdown-item mb-0" action="{{ route('realisationTaches.import') }}" method="post" enctype="multipart/form-data" id="{{ $channelSlug }}-importForm">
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
                                            <div class="btn-group btn-group-sm mr-2" role="group" aria-label="{{ __('Modes d’affichage') }}">
                                                <template x-for="vt in viewTypes" :key="vt.type">
                                                    <button type="button"
                                                            class="btn"
                                                            :class="viewType === vt.type ? 'btn-info' : 'btn-outline-info'"
                                                            :disabled="vt.type === 'kanban' && !(typeof canUseKanban === 'function' ? canUseKanban() : true)"
                                                            :title="vt.type === 'kanban' && !(typeof canUseKanban === 'function' ? canUseKanban() : true) ? '{{ __('Sélectionnez un apprenant ou un projet dans les filtres pour activer le Kanban') }}' : vt.label"
                                                            :aria-label="vt.type === 'kanban' && !(typeof canUseKanban === 'function' ? canUseKanban() : true) ? '{{ __('Sélectionnez un apprenant ou un projet dans les filtres pour activer le Kanban') }}' : vt.label"
                                                            data-toggle="tooltip"
                                                            @click="setViewType(vt.type)">
                                                        <i :class="vt.icon"></i>
                                                    </button>
                                                </template>
                                            </div>
                                        </template>
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Barre de situations pédagogiques + recherche & filtres dynamiques stateless -->
                <div class="card-header">
                    @if(!$isMany)
                        <div x-data="realisationTacheSituations(@js($resolvedSituationWorkflowMap))"
                             x-show="Boolean(activeSituation)"
                             x-cloak
                             id="situation-pedagogique-container"
                             class="situation-pedagogique-container mb-3 pb-2 border-bottom">
                            <div class="d-flex flex-wrap align-items-center justify-content-between" style="gap: 8px;">
                                <div class="situation-filter-pills d-flex flex-wrap align-items-center" style="gap: 6px;">
                                    <span class="text-sm font-weight-bold text-muted mr-1">
                                        <i class="fas fa-layer-group text-info"></i> {{ __('Situation :') }}
                                    </span>
                                    <button type="button"
                                            class="btn btn-xs btn-outline-secondary situation-pill"
                                            @click="selectSituation('')">
                                        <i class="fas fa-times"></i> {{ __('Toutes / Masquer') }}
                                    </button>
                                    <button type="button"
                                            class="btn btn-xs btn-outline-primary situation-pill"
                                            :class="{ 'active': activeSituation === 'SITUATION_TRAVAIL' }"
                                            @click="selectSituation('SITUATION_TRAVAIL')">
                                        <i class="fas fa-hammer"></i> {{ __('En Travail') }}
                                    </button>
                                    <button type="button"
                                            class="btn btn-xs btn-outline-danger situation-pill"
                                            :class="{ 'active': activeSituation === 'SITUATION_BLOCAGE' }"
                                            @click="selectSituation('SITUATION_BLOCAGE')">
                                        <i class="fas fa-exclamation-triangle"></i> {{ __('En Blocage') }}
                                    </button>
                                    <button type="button"
                                            class="btn btn-xs btn-outline-warning situation-pill"
                                            :class="{ 'active': activeSituation === 'SITUATION_ATTENTE' }"
                                            @click="selectSituation('SITUATION_ATTENTE')">
                                        <i class="fas fa-hourglass-half"></i> {{ __('En Attente') }}
                                    </button>
                                    <button type="button"
                                            class="btn btn-xs btn-outline-success situation-pill"
                                            :class="{ 'active': activeSituation === 'SITUATION_TERMINEE' }"
                                            @click="selectSituation('SITUATION_TERMINEE')">
                                        <i class="fas fa-check-circle"></i> {{ __('Terminées') }}
                                    </button>
                                    <button type="button"
                                            class="btn btn-xs btn-outline-secondary situation-pill"
                                            :class="{ 'active': activeSituation === 'SITUATION_PAUSE_ABSENCE' }"
                                            @click="selectSituation('SITUATION_PAUSE_ABSENCE')">
                                        <i class="fas fa-pause-circle"></i> {{ __('En Pause / Absent') }}
                                    </button>
                                    <button type="button"
                                            class="btn btn-xs btn-outline-danger situation-pill"
                                            :class="{ 'active': activeSituation === 'SITUATION_INACTIF_SEANCE' }"
                                            @click="selectSituation('SITUATION_INACTIF_SEANCE')">
                                        <i class="fas fa-user-clock"></i> {{ __('Inactifs Séance') }}
                                    </button>
                                    <button type="button"
                                            class="btn btn-xs btn-outline-secondary situation-pill"
                                            :class="{ 'active': activeSituation === 'SITUATION_INACTIF_JOUR' }"
                                            @click="selectSituation('SITUATION_INACTIF_JOUR')">
                                        <i class="fas fa-calendar-day"></i> {{ __('Inactifs Journée') }}
                                    </button>
                                    <button type="button"
                                            class="btn btn-xs btn-outline-dark situation-pill"
                                            :class="{ 'active': activeSituation === 'SITUATION_CUSTOM' }"
                                            @click="selectSituation('SITUATION_CUSTOM')">
                                        <i class="fas fa-sliders-h"></i> {{ __('Personnalisée...') }}
                                    </button>
                                </div>

                                <div id="custom-etats-panel"
                                     x-show="activeSituation === 'SITUATION_CUSTOM'"
                                     x-cloak
                                     class="mt-1 mt-md-0">
                                    <div class="d-flex flex-wrap align-items-center bg-white border rounded px-2 py-1 shadow-sm" style="gap: 6px;">
                                        <span class="text-xs text-muted font-weight-bold mr-1">{{ __('États :') }}</span>
                                        @foreach($resolvedWorkflowTachesList as $wf)
                                            <div class="form-check form-check-inline mr-1 mb-0">
                                                <input class="form-check-input custom-etat-checkbox"
                                                       type="checkbox"
                                                       id="{{ $channelSlug }}_wf_check_{{ $wf->code }}"
                                                       value="{{ $wf->code }}"
                                                       :checked="selectedCustomCodes.includes('{{ $wf->code }}')"
                                                       @change="toggleCustomCode('{{ $wf->code }}', $event.target.checked)">
                                                <label class="form-check-label text-xs font-weight-normal mb-0"
                                                       for="{{ $channelSlug }}_wf_check_{{ $wf->code }}"
                                                       style="cursor: pointer;">
                                                    {{ $wf->titre ?? $wf->code }}
                                                </label>
                                            </div>
                                        @endforeach
                                        <button type="button"
                                                id="btn-apply-custom-etats"
                                                class="btn btn-xs btn-primary ml-1"
                                                @click="applyCustomEtats()">
                                            <i class="fas fa-filter"></i> {{ __('Appliquer') }}
                                        </button>
                                    </div>
                                </div>
                            </div>
                        </div>
                    @endif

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
                                $isHiddenFilter = !empty($filter['hidden']);
                                $colClass = $isMany ? 'col-md-3 mb-2 mb-md-0' : 'col-md-3 mb-2 mb-md-1';
                                $placeholder = $filter['placeholder'] ?? ($filter['label'] ?? ucfirst($fieldKey));
                                $hasColorOptions = collect($filter['options'] ?? [])->contains(fn ($opt) => !empty($opt['color']));
                                $selectId = 'filter_' . str_replace('.', '_', $fieldKey);
                                $currentFilterVal = (string) ($initialFilterValues[$fieldKey] ?? request()->query($fieldKey, ''));
                            @endphp
                            <div class="{{ $colClass }}{{ $isHiddenFilter ? ' d-none' : '' }}">
                                <select id="{{ $selectId }}"
                                        class="form-control form-control-sm select2{{ $hasColorOptions ? ' select2Color' : '' }}"
                                        data-gapp-filter="{{ $fieldKey }}"
                                        data-placeholder="{{ $placeholder }}"
                                        @if(!empty($filter['targetDynamicDropdown']))
                                            data-target-dropdown="{{ $filter['targetDynamicDropdown'] }}"
                                            data-target-api-url="{{ $filter['targetDynamicDropdownApiUrl'] ?? '' }}"
                                            data-target-filter="{{ $filter['targetDynamicDropdownFilter'] ?? $fieldKey }}"
                                        @endif>
                                    <option value=""></option>
                                    @foreach(($filter['options'] ?? []) as $opt)
                                        <option value="{{ $opt['id'] }}"@if(!empty($opt['color'])) data-color="{{ $opt['color'] }}"@endif @if(!$isMany && $currentFilterVal !== '' && $currentFilterVal === (string) $opt['id']) selected @endif>{{ $opt['label'] }}</option>
                                    @endforeach
                                </select>
                            </div>
                        @endforeach
                    </div>
                </div>

                <div x-show="viewType === 'table'">
                    @include('PkgRealisationTache::realisationTache._table', ['isMany' => $isMany, 'channelSlug' => $channelSlug])
                </div>

                @if(!$isMany)
                    <div x-show="viewType === 'kanban'" x-cloak>
                        @include('PkgRealisationTache::realisationTache.custom._kanban', [
                            'channelSlug' => $channelSlug,
                            'workflowTachesList' => $resolvedWorkflowTachesList,
                            'etatsByFormateurAndWorkflow' => $resolvedEtatsByFormateur,
                            'etatsByFormateur' => $resolvedEtatsByFormateurList,
                            'isKanbanApprenantOnly' => $resolvedIsKanbanApprenantOnly,
                        ])
                    </div>

                    <div x-show="viewType === 'table-evaluation'" x-cloak>
                        @include('PkgRealisationTache::realisationTache.custom._table_evaluation', [
                            'channelSlug' => $channelSlug,
                        ])
                    </div>
                @endif

                <!-- Barre d'actions groupées -->
                <div class="crud-bulk-action align-items-center justify-content-between"
                     :class="selectedIds.length > 0 ? 'd-flex' : 'd-none'">
                    <span class="bulk-selected-count-container">
                        <strong><span class="bulk-selected-count" x-text="selectedIds.length"></span> {{ __('élément(s) sélectionné(s)') }}</strong>
                    </span>
                    <span>
                        @can('edit-realisationTache')
                            <button type="button" class="btn btn-sm btn-info mr-2" @click="openBulkEdit()">
                                <i class="fas fa-edit mr-1"></i> {{ __('Core::msg.edit') }}
                            </button>
                        @endcan
                        @can('destroy-realisationTache')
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
    @include('PkgRealisationTache::realisationTache._fields', [
        'channel' => $channel,
        'modalIdPrefix' => $modalIdPrefix,
        'lockedFields' => $lockedFields,
        'taches' => $taches ?? collect(),
        'etatRealisationTaches' => $etatRealisationTaches ?? collect(),
        'realisationProjets' => $realisationProjets ?? collect(),
        'tacheAffectations' => $tacheAffectations ?? collect(),
        'editableFields' => $editableFields ?? [],
        'tachesMeta' => $tachesMeta ?? [],
        'etatsByFormateur' => $resolvedEtatsByFormateurList,
        'isEvaluateur' => $resolvedIsEvaluateur,
    ])
    @include('PkgRealisationTache::realisationTache._show', [
        'channel' => $channel,
        'modalIdPrefix' => $modalIdPrefix,
    ])

    {{-- Modale Livrables (hors <form>, niveau racine iziModal) --}}
    <div id="{{ $channelSlug }}-livrables-modal"
         class="iziModal"
         data-gapp-modal="{{ $channelSlug }}-livrables"
         data-width="760">
        <div x-data="realisationTacheLivrablesModal('{{ $channel }}')" x-cloak>
            <div class="p-2">
                <div class="bg-light border rounded p-3 mb-3">
                    <div class="font-weight-bold text-dark mb-1" x-text="item?.tache_display_title || item?.tache_titre || '—'"></div>
                    <div class="small text-muted d-flex flex-wrap" style="gap: 12px;">
                        <span>
                            <i class="fas fa-user mr-1"></i>
                            <strong>{{ __('Apprenant :') }}</strong>
                            <span x-text="item?.apprenant_nom || '—'"></span>
                        </span>
                        <span>
                            <i class="fas fa-project-diagram mr-1"></i>
                            <strong>{{ __('Projet :') }}</strong>
                            <span x-text="item?.projet_titre || '—'"></span>
                        </span>
                    </div>
                </div>

                <template x-if="(item?.livrables_visibles || []).length === 0">
                    <div class="text-center text-muted py-4 border rounded bg-white">
                        <i class="fas fa-inbox fa-lg d-block mb-2"></i>
                        <span>{{ __('Aucun livrable attendu pour cette tâche.') }}</span>
                    </div>
                </template>

                <ul class="list-group mb-3" x-show="(item?.livrables_visibles || []).length > 0">
                    <template x-for="liv in (item?.livrables_visibles || [])" :key="liv.id">
                        <li class="list-group-item d-flex align-items-center justify-content-between flex-wrap" style="gap: 8px;">
                            <div class="d-flex align-items-start" style="gap: 10px; min-width: 0; flex: 1 1 240px;">
                                <i :class="(liv.icon || 'fas fa-file') + ' mt-1 text-info'"></i>
                                <div class="min-w-0">
                                    <div class="font-weight-bold text-dark" x-text="liv.titre || '—'"></div>
                                    <template x-if="liv.sous_titre">
                                        <small class="text-muted d-block" x-text="liv.sous_titre"></small>
                                    </template>
                                </div>
                            </div>
                            <div class="d-flex align-items-center flex-wrap" style="gap: 6px;">
                                <span class="badge"
                                      :class="liv.manquant ? 'badge-warning' : 'badge-success'"
                                      x-text="liv.manquant ? '{{ __('Manquant') }}' : '{{ __('Déposé') }}'"></span>

                                <template x-if="!liv.manquant && liv.lien">
                                    <a :href="liv.lien"
                                       target="_blank"
                                       rel="noopener"
                                       class="btn btn-xs btn-outline-info">
                                        <i class="fas fa-external-link-alt mr-1"></i>{{ __('Ouvrir') }}
                                    </a>
                                </template>

                                <template x-if="!liv.manquant && liv.dev_url">
                                    <a :href="liv.dev_url"
                                       target="_blank"
                                       rel="noopener"
                                       class="btn btn-xs btn-outline-dark"
                                       title="{{ __('Ouvrir le code dans l’éditeur web VS Code (.dev)') }}">
                                        <i class="fas fa-code mr-1"></i>.dev
                                    </a>
                                </template>
                            </div>
                        </li>
                    </template>
                </ul>

                <div class="modal-footer px-0 pb-0 pt-2 border-top d-flex justify-content-between align-items-center">
                    <div>
                        <template x-if="item?.livrables_url">
                            <a :href="item.livrables_url" class="btn btn-sm btn-outline-info">
                                <i class="fas fa-folder-open mr-1"></i>{{ __('Voir tous les livrables du projet') }}
                            </a>
                        </template>
                    </div>
                    <button type="button" class="btn btn-default btn-sm" @click="close()">
                        <i class="fas fa-times mr-1"></i>{{ __('Fermer') }}
                    </button>
                </div>
            </div>
        </div>
    </div>

    {{-- Modales empilées des sous-CRUD (edit_has_many), déclarées comme nœuds iziModal frères de niveau racine --}}
    @include('PkgRealisationTache::historiqueRealisationTache._fields', [
        'channel' => 'realisationTache.historiqueRealisationTaches',
        'modalIdPrefix' => 'realisationTache-historiqueRealisationTaches',
        'lockedFields' => ['realisation_tache_id'],
        'editableFields' => [],
        'realisationTaches' => $realisationTaches ?? collect(),
        'users' => $users ?? collect(),
    ])
    @include('PkgRealisationTache::historiqueRealisationTache._show', [
        'channel' => 'realisationTache.historiqueRealisationTaches',
        'modalIdPrefix' => 'realisationTache-historiqueRealisationTaches',
    ])
@endif

@once
<script>
window.initRealisationTacheKanbanGuard = function (grid, cfg = {}) {
    if (!grid) return;

    const isKanbanApprenantOnly = Boolean(cfg?.isKanbanApprenantOnly);
    const fallbackViewType = cfg?.fallbackViewType || 'table';
    const viewPreferenceUrl = cfg?.viewPreferenceUrl || null;
    const kanbanPerPage = Number(cfg?.kanbanPerPage || 1000);
    const defaultTablePerPage = (grid.perPage && grid.perPage < 500) ? grid.perPage : 25;

    grid.isKanbanApprenantOnly = isKanbanApprenantOnly;
    grid.kanbanFallbackViewType = fallbackViewType;
    grid._tablePerPage = defaultTablePerPage;
    grid.canUseKanban = function () {
        if (this.isMany) return false;
        return this.isKanbanApprenantOnly
            || Boolean(this.filters && (this.filters['RealisationProjet.Apprenant_id'] || this.filters['RealisationProjet.Affectation_projet_id']));
    };

    if (grid.isMany) {
        return;
    }

    const persistViewPreference = (viewType) => {
        if (!viewPreferenceUrl || !window.GappUI?.HttpClient) return;
        window.GappUI.HttpClient.post(viewPreferenceUrl, { view_type: viewType }).catch(() => {});
    };

    const baseSetViewType = typeof grid.setViewType === 'function'
        ? grid.setViewType.bind(grid)
        : null;

    if (baseSetViewType) {
        grid.setViewType = function (nextType) {
            if (!nextType) return;
            if (nextType === 'kanban' && !this.canUseKanban()) {
                return;
            }
            const prevType = this.viewType;
            persistViewPreference(nextType);

            if (nextType === 'kanban') {
                if (prevType !== 'kanban') {
                    this._tablePerPage = (this.perPage && this.perPage < 500) ? this.perPage : 25;
                }
                this.page = 1;
                this.perPage = kanbanPerPage;
                baseSetViewType('kanban');
                if (prevType !== 'kanban') {
                    this.fetchItems(this.syncUrl);
                }
                return;
            }

            if (prevType === 'kanban') {
                this.page = 1;
                this.perPage = this._tablePerPage || 25;
                baseSetViewType(nextType);
                this.fetchItems(this.syncUrl);
                return;
            }

            return baseSetViewType(nextType);
        };
    }

    if (grid.viewType === 'kanban' && !grid.canUseKanban() && baseSetViewType) {
        grid.perPage = grid._tablePerPage || 25;
        baseSetViewType(fallbackViewType);
    } else if (grid.viewType === 'kanban' && grid.perPage < kanbanPerPage) {
        grid.page = 1;
        grid.perPage = kanbanPerPage;
        grid.fetchItems(grid.syncUrl);
    }

    const enforceKanbanScope = () => {
        if (!grid.isKanbanApprenantOnly && !grid.canUseKanban() && grid.viewType === 'kanban' && baseSetViewType) {
            grid.perPage = grid._tablePerPage || 25;
            grid.page = 1;
            baseSetViewType(fallbackViewType);
        }
    };

    if (typeof grid.$watch === 'function') {
        grid.$watch("filters['RealisationProjet.Apprenant_id']", enforceKanbanScope);
        grid.$watch("filters['RealisationProjet.Affectation_projet_id']", enforceKanbanScope);
    }
};

window.realisationTacheLivrablesModal = function (channel) {
    return {
        channel: channel || 'realisationTache',
        modalEl: null,
        item: null,

        init() {
            this.modalEl = this.$el.closest('.iziModal');
            if (this.modalEl && window.GappUI?.IziModalAdapter) {
                window.GappUI.IziModalAdapter.ensureInit(this.modalEl, {
                    title: '{{ __("Livrables de la tâche") }}',
                    headerColor: '#17a2b8',
                    width: 760,
                });
            }

            window.addEventListener('realisation-tache:open-livrables', (event) => {
                const detail = event.detail || {};
                if (detail.channel && detail.channel !== this.channel) {
                    return;
                }
                this.item = detail.item || null;
                const taskTitle = this.item?.tache_display_title || this.item?.tache_titre || '';
                const modalTitle = taskTitle
                    ? '{{ __("Livrables") }} : ' + taskTitle
                    : '{{ __("Livrables de la tâche") }}';

                if (this.modalEl && window.GappUI?.IziModalAdapter) {
                    window.GappUI.IziModalAdapter.open(this.modalEl, {
                        title: modalTitle,
                        headerColor: '#17a2b8',
                        width: 760,
                    });
                }
            });
        },

        close() {
            if (this.modalEl && window.GappUI?.IziModalAdapter) {
                window.GappUI.IziModalAdapter.close(this.modalEl);
            }
        }
    };
};
window.realisationTacheSituations = function (situationWorkflowMap) {
    return {
        situationWorkflowMap: situationWorkflowMap || {},
        selectedCustomCodes: [],

        get grid() {
            const root = this.$el?.closest('.crud');
            return (root && window.Alpine) ? window.Alpine.$data(root) : null;
        },

        get activeSituation() {
            return String(this.grid?.filters?.situation_pedagogique || '');
        },

        init() {
            this.$nextTick(() => {
                this.syncFromGrid();
            });
            this.$watch('activeSituation', (val) => {
                this.syncCheckboxesForSituation(val);
            });
            window.addEventListener('gapp:context-filters-reset', (event) => {
                if (this.grid && event.detail?.channel === this.grid.channel) {
                    this.selectedCustomCodes = [];
                }
            });
        },

        syncFromGrid() {
            const rawCustom = this.grid?.filters?.custom_etats || '';
            if (rawCustom) {
                this.selectedCustomCodes = String(rawCustom).split(',').map((s) => s.trim()).filter(Boolean);
            } else {
                this.syncCheckboxesForSituation(this.activeSituation);
            }
        },

        syncCheckboxesForSituation(val) {
            if (!val) {
                this.selectedCustomCodes = [];
                return;
            }
            if (val === 'SITUATION_CUSTOM') {
                const rawCustom = this.grid?.filters?.custom_etats || '';
                this.selectedCustomCodes = String(rawCustom).split(',').map((s) => s.trim()).filter(Boolean);
                return;
            }
            const mapped = this.situationWorkflowMap?.[val];
            if (Array.isArray(mapped)) {
                this.selectedCustomCodes = [...mapped];
            }
        },

        selectSituation(code) {
            const grid = this.grid;
            if (!grid) return;

            if (!code) {
                grid.filters.situation_pedagogique = '';
                grid.filters.custom_etats = '';
                this.selectedCustomCodes = [];
                window.GappUI?.Select2Adapter?.syncFromForm(grid.$el, grid.filters, 'select.select2[data-gapp-filter]');
                grid.applyFilters();
                return;
            }

            if (code === 'SITUATION_CUSTOM') {
                grid.filters.situation_pedagogique = 'SITUATION_CUSTOM';
                window.GappUI?.Select2Adapter?.syncFromForm(grid.$el, grid.filters, 'select.select2[data-gapp-filter]');
                return;
            }

            grid.filters.etat_realisation_tache_id = '';
            grid.filters['etatRealisationTache.WorkflowTache.Code'] = '';
            grid.filters.custom_etats = '';
            grid.filters.situation_pedagogique = code;
            this.syncCheckboxesForSituation(code);
            window.GappUI?.Select2Adapter?.syncFromForm(grid.$el, grid.filters, 'select.select2[data-gapp-filter]');
            grid.applyFilters();
        },

        toggleCustomCode(code, checked) {
            const set = new Set(this.selectedCustomCodes);
            if (checked) {
                set.add(code);
            } else {
                set.delete(code);
            }
            this.selectedCustomCodes = Array.from(set);
            if (this.grid) {
                this.grid.filters.situation_pedagogique = 'SITUATION_CUSTOM';
                this.grid.filters.custom_etats = this.selectedCustomCodes.join(',');
            }
        },

        applyCustomEtats() {
            const grid = this.grid;
            if (!grid) return;
            grid.filters.situation_pedagogique = 'SITUATION_CUSTOM';
            grid.filters.custom_etats = this.selectedCustomCodes.join(',');
            window.GappUI?.Select2Adapter?.syncFromForm(grid.$el, grid.filters, 'select.select2[data-gapp-filter]');
            grid.applyFilters();
        }
    };
};
</script>
@endonce
@endsection
