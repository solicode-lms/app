{{-- Gapp v3 --}}

@php
    $isMany = $isMany ?? false;
    $channel = $channel ?? 'tache';
    $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
    $modalIdPrefix = $modalIdPrefix ?? $channelSlug;
    $includeModals = $includeModals ?? (!$isMany);
    $lockedFields = $lockedFields ?? [];

    $package = __('PkgCreationTache::PkgCreationTache.name');
    $titre = __('PkgCreationTache::tache.singular');
    $tachePermissions = $tachePermissions ?? ($permissions ?? []);
    $resolvedInlineFields = $inlineFields ?? ['ordre', 'priorite', 'titre', 'note'];
    $defaultViewType = $isMany ? 'table' : ($viewType ?? 'table');

    $resolvedFilters = (!$isMany && !empty($filters)) ? $filters : [
        ...(!$isMany ? [[
            'field' => 'equipe_projet_id',
            'placeholder' => __('PkgCreationProjet::equipeProjet.plural'),
            'options' => ($equipeProjets ?? collect())->map(fn ($item) => ['id' => $item->id, 'label' => $item->nom, 'color' => $item->sysColor?->hex])->all(),
        ]] : []),
        ...(!$isMany ? [[
            'field' => 'phase_evaluation_id',
            'placeholder' => __('PkgCompetences::phaseEvaluation.plural'),
            'options' => ($phaseEvaluations ?? collect())->map(fn ($item) => ['id' => $item->id, 'label' => $item->code])->all(),
        ]] : []),
    ];

    $resolvedInitialFilters = $isMany
        ? []
        : collect($resolvedFilters)
            ->pluck('field')
            ->filter()
            ->mapWithKeys(fn ($field) => [$field => ''])
            ->all();

    $gridConfig = [
        'entity' => 'tache',
        'channel' => $channel,
        'isMany' => $isMany,
        'syncUrl' => !$isMany,
        'syncFiltersInUrl' => !$isMany,
        'dragItemKey' => $dragItemKey ?? 'id',
        'urls' => [
            'index' => route('taches.index'),
            'show' => route('taches.show', ['tache' => ':id']),
            'destroy' => route('taches.destroy', ['tache' => ':id']),
            'bulkDelete' => route('taches.bulkDelete'),
            'fieldMeta' => route('taches.field.meta', ['id' => ':id', 'field' => ':field']),
            'patchInline' => route('taches.patchInline', ['id' => ':id']),
            'dataCalcul' => route('taches.dataCalcul'),
            'updateAttributes' => route('taches.updateAttributes'),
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
        'maxVisibleStats' => 4,
        'inlineFields' => $resolvedInlineFields,
        'editableFields' => $editableFields ?? [],
        'viewTypes' => $viewTypes ?? [['type' => 'table', 'label' => __('Vue Tableau'), 'icon' => 'fas fa-table']],
        'viewType' => $defaultViewType,
        'initialFilters' => $resolvedInitialFilters,
        'ownedDefaults' => $ownedDefaults ?? [],
        'lockedFields' => $lockedFields,
        'permissions' => $tachePermissions,
        'initialPermissionsByItem' => $isMany
            ? ['update' => [], 'delete' => [], 'view' => []]
            : ($permissionsByItem ?? ['update' => [], 'delete' => [], 'view' => []]),
    ];
@endphp

{{-- [START] Compatibilité V1 -> V3 : bloc autonome à supprimer après migration complète de V1 vers V3 --}}
@php
    if (!empty($contextKey) || isset($tache_scope)) {
        $v1Scope = $scope ?? ($tache_scope ?? []);
        $channel = 'tache-' . \Illuminate\Support\Str::slug(str_replace(['.', '_'], '-', $contextKey ?? 'v1'), '-');
        $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
        $modalIdPrefix = $channelSlug;
        $lockedFields = !empty($lockedFields) ? $lockedFields : array_keys($v1Scope);
        if (!empty($v1Scope)) {
            $includeModals = true;
        }
        $editableFields = $editableFields ?? ($tache_editableFields ?? []);
        $projets = $projets ?? ($tache_relationData['projets'] ?? collect());
        $equipeProjets = $equipeProjets ?? ($tache_relationData['equipeProjets'] ?? collect());
        $phaseProjets = $phaseProjets ?? ($tache_relationData['phaseProjets'] ?? collect());
        $phaseEvaluations = $phaseEvaluations ?? ($tache_relationData['phaseEvaluations'] ?? collect());
        $chapitres = $chapitres ?? ($tache_relationData['chapitres'] ?? collect());
        $mobilisationUas = $mobilisationUas ?? ($tache_relationData['mobilisationUas'] ?? collect());
        $projetOrigineNotes = $projetOrigineNotes ?? ($tache_relationData['projetOrigineNotes'] ?? collect());
        $livrables = $livrables ?? ($tache_relationData['livrables'] ?? collect());

        $gridConfig['channel'] = $channel;
        $gridConfig['scope'] = $v1Scope;
        $gridConfig['lockedFields'] = $lockedFields;
        $gridConfig['perPage'] = $taches_initialMeta['per_page'] ?? $gridConfig['perPage'];
        $gridConfig['initialData'] = !empty($v1Scope) ? ($taches_initialData ?? []) : $gridConfig['initialData'];
        $gridConfig['initialMeta'] = !empty($v1Scope) ? ($taches_initialMeta ?? $gridConfig['initialMeta']) : $gridConfig['initialMeta'];
        $gridConfig['initialStats'] = !empty($v1Scope) ? ($taches_stats ?? []) : $gridConfig['initialStats'];
        $gridConfig['inlineFields'] = $tache_inlineFields ?? $gridConfig['inlineFields'];
        $gridConfig['editableFields'] = $editableFields;
        $gridConfig['viewTypes'] = $tache_viewTypes ?? $gridConfig['viewTypes'];
        $gridConfig['viewType'] = $tache_viewType ?? $gridConfig['viewType'];
        $gridConfig['permissions'] = $tache_permissions ?? $gridConfig['permissions'];
        $gridConfig['initialPermissionsByItem'] = $taches_permissionsByItem ?? $gridConfig['initialPermissionsByItem'];
    }
@endphp
{{-- [END] Compatibilité V1 -> V3 --}}

@section('tache-index')
<div id="{{ $channelSlug }}-crud" class="crud" x-data='dataGrid(@json($gridConfig))'>
    @if(!$isMany)
        <x-crud-header
            id="{{ $channelSlug }}-crud-header"
            icon="fas fa-tasks"
            iconColor="text-info"
            title="{{ $tache_title ?? __('PkgCreationTache::tache.plural') }}"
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
                                    @can('create-tache')
                                        <a href="{{ route('taches.create') }}"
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
                                        @canany(['import-tache', 'export-tache'])
                                            <div class="dropdown mr-2">
                                                <button class="btn btn-outline-info btn-sm dropdown-toggle" type="button" id="{{ $channelSlug }}-exportDropdown" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                                    <i class="fas fa-download"></i>
                                                </button>
                                                <div class="dropdown-menu dropdown-menu-right" aria-labelledby="{{ $channelSlug }}-exportDropdown">
                                                    @can('export-tache')
                                                        <a class="dropdown-item" href="{{ route('taches.export', ['format' => 'xlsx']) }}">
                                                            <i class="fas fa-file-excel mr-1"></i> {{ __('Exporter') }} (XLSX)
                                                        </a>
                                                        <a class="dropdown-item" href="{{ route('taches.export', ['format' => 'csv']) }}">
                                                            <i class="fas fa-file-csv mr-1"></i> {{ __('Exporter') }} (CSV)
                                                        </a>
                                                    @endcan
                                                    @can('import-tache')
                                                        <form class="dropdown-item mb-0" action="{{ route('taches.import') }}" method="post" enctype="multipart/form-data" id="{{ $channelSlug }}-importForm">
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
                    @include('PkgCreationTache::tache._table', ['isMany' => $isMany, 'channelSlug' => $channelSlug])
                </div>

                <div x-show="viewType === 'widgets'" x-cloak>
                    @include('PkgCreationTache::tache._widgets', ['isMany' => $isMany, 'channelSlug' => $channelSlug])
                </div>

                <!-- Barre d'actions groupées -->
                <div class="crud-bulk-action align-items-center justify-content-between"
                     :class="selectedIds.length > 0 ? 'd-flex' : 'd-none'">
                    <span class="bulk-selected-count-container">
                        <strong><span class="bulk-selected-count" x-text="selectedIds.length"></span> {{ __('élément(s) sélectionné(s)') }}</strong>
                    </span>
                    <span>
                        @can('edit-tache')
                            <button type="button" class="btn btn-sm btn-info mr-2" @click="openBulkEdit()">
                                <i class="fas fa-edit mr-1"></i> {{ __('Core::msg.edit') }}
                            </button>
                        @endcan
                        @can('destroy-tache')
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
    @include('PkgCreationTache::tache._fields', [
        'channel' => $channel,
        'modalIdPrefix' => $modalIdPrefix,
        'lockedFields' => $lockedFields,
        'projets' => $projets ?? collect(),
        'equipeProjets' => $equipeProjets ?? collect(),
        'phaseProjets' => $phaseProjets ?? collect(),
        'phaseEvaluations' => $phaseEvaluations ?? collect(),
        'chapitres' => $chapitres ?? collect(),
        'mobilisationUas' => $mobilisationUas ?? collect(),
        'projetOrigineNotes' => $projetOrigineNotes ?? collect(),
        'livrables' => $livrables ?? collect(),
        'editableFields' => $editableFields ?? [],
    ])
    @include('PkgCreationTache::tache._show', [
        'channel' => $channel,
        'modalIdPrefix' => $modalIdPrefix,
    ])

    {{-- Modales empilées des sous-CRUD (edit_has_many), déclarées comme nœuds iziModal frères de niveau racine --}}
    @include('PkgRealisationTache::realisationTache._fields', [
        'channel' => 'tache.realisationTaches',
        'modalIdPrefix' => 'tache-realisationTaches',
        'lockedFields' => ['tache_id'],
        'editableFields' => [],
        'taches' => $taches ?? collect(),
        'etatRealisationTaches' => $etatRealisationTaches ?? collect(),
        'realisationProjets' => $realisationProjets ?? collect(),
        'tacheAffectations' => $tacheAffectations ?? collect(),
    ])
    @include('PkgRealisationTache::realisationTache._show', [
        'channel' => 'tache.realisationTaches',
        'modalIdPrefix' => 'tache-realisationTaches',
    ])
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
    @include('PkgRealisationTache::liveCoding._fields', [
        'channel' => 'realisationTache.liveCodings',
        'modalIdPrefix' => 'realisationTache-liveCodings',
        'lockedFields' => ['realisation_tache_id'],
        'editableFields' => [],
        'realisationTaches' => $realisationTaches ?? collect(),
    ])
    @include('PkgRealisationTache::liveCoding._show', [
        'channel' => 'realisationTache.liveCodings',
        'modalIdPrefix' => 'realisationTache-liveCodings',
    ])
    @include('PkgAbsences::presenceTacheAbsence._fields', [
        'channel' => 'realisationTache.presenceTacheAbsences',
        'modalIdPrefix' => 'realisationTache-presenceTacheAbsences',
        'lockedFields' => ['realisation_tache_id'],
        'editableFields' => [],
        'presences' => $presences ?? collect(),
        'realisationTaches' => $realisationTaches ?? collect(),
        'ancienEtatRealisationTaches' => $ancienEtatRealisationTaches ?? collect(),
    ])
    @include('PkgAbsences::presenceTacheAbsence._show', [
        'channel' => 'realisationTache.presenceTacheAbsences',
        'modalIdPrefix' => 'realisationTache-presenceTacheAbsences',
    ])
    @include('PkgRealisationTache::revisionTache._fields', [
        'channel' => 'realisationTache.revisionTaches',
        'modalIdPrefix' => 'realisationTache-revisionTaches',
        'lockedFields' => ['realisation_tache_id'],
        'editableFields' => [],
        'realisationTaches' => $realisationTaches ?? collect(),
    ])
    @include('PkgRealisationTache::revisionTache._show', [
        'channel' => 'realisationTache.revisionTaches',
        'modalIdPrefix' => 'realisationTache-revisionTaches',
    ])
    @include('PkgTableauBord::suiviAccompagnement._fields', [
        'channel' => 'realisationTache.suiviAccompagnements',
        'modalIdPrefix' => 'realisationTache-suiviAccompagnements',
        'lockedFields' => ['realisation_tache_id'],
        'editableFields' => [],
        'realisationTaches' => $realisationTaches ?? collect(),
        'formateurs' => $formateurs ?? collect(),
    ])
    @include('PkgTableauBord::suiviAccompagnement._show', [
        'channel' => 'realisationTache.suiviAccompagnements',
        'modalIdPrefix' => 'realisationTache-suiviAccompagnements',
    ])
    @include('PkgRealisationTache::tacheAffectation._fields', [
        'channel' => 'tache.tacheAffectations',
        'modalIdPrefix' => 'tache-tacheAffectations',
        'lockedFields' => ['tache_id'],
        'editableFields' => [],
        'taches' => $taches ?? collect(),
        'affectationProjets' => $affectationProjets ?? collect(),
    ])
    @include('PkgRealisationTache::tacheAffectation._show', [
        'channel' => 'tache.tacheAffectations',
        'modalIdPrefix' => 'tache-tacheAffectations',
    ])
    @include('PkgRealisationTache::realisationTache._fields', [
        'channel' => 'tacheAffectation.realisationTaches',
        'modalIdPrefix' => 'tacheAffectation-realisationTaches',
        'lockedFields' => ['tache_affectation_id'],
        'editableFields' => [],
        'taches' => $taches ?? collect(),
        'etatRealisationTaches' => $etatRealisationTaches ?? collect(),
        'realisationProjets' => $realisationProjets ?? collect(),
        'tacheAffectations' => $tacheAffectations ?? collect(),
    ])
    @include('PkgRealisationTache::realisationTache._show', [
        'channel' => 'tacheAffectation.realisationTaches',
        'modalIdPrefix' => 'tacheAffectation-realisationTaches',
    ])
@endif
@show
@php
    if (isset($__env) && $__env instanceof \Illuminate\View\Factory) {
        (\Closure::bind(function () {
            unset($this->sections['tache-index']);
        }, $__env, $__env))();
    }
@endphp
