{{-- Gapp v3 --}}

@php
    $isMany = $isMany ?? false;
    $channel = $channel ?? 'anneeFormation';
    $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
    $modalIdPrefix = $modalIdPrefix ?? $channelSlug;
    $includeModals = $includeModals ?? (!$isMany);
    $lockedFields = $lockedFields ?? [];

    $package = __('PkgFormation::PkgFormation.name');
    $titre = __('PkgFormation::anneeFormation.singular');
    $anneeFormationPermissions = $anneeFormationPermissions ?? ($permissions ?? []);
    $resolvedInlineFields = $inlineFields ?? ['titre', 'date_debut', 'date_fin'];
    $defaultViewType = $isMany ? 'table' : ($viewType ?? 'table');

    $resolvedFilters = (!$isMany && !empty($filters)) ? $filters : [
    ];

    $resolvedInitialFilters = $isMany
        ? []
        : collect($resolvedFilters)
            ->pluck('field')
            ->filter()
            ->mapWithKeys(fn ($field) => [$field => ''])
            ->all();

    $gridConfig = [
        'entity' => 'anneeFormation',
        'channel' => $channel,
        'isMany' => $isMany,
        'syncUrl' => !$isMany,
        'syncFiltersInUrl' => !$isMany,
        'urls' => [
            'index' => route('anneeFormations.index'),
            'show' => route('anneeFormations.show', ['anneeFormation' => ':id']),
            'destroy' => route('anneeFormations.destroy', ['anneeFormation' => ':id']),
            'bulkDelete' => route('anneeFormations.bulkDelete'),
            'fieldMeta' => route('anneeFormations.field.meta', ['id' => ':id', 'field' => ':field']),
            'patchInline' => route('anneeFormations.patchInline', ['id' => ':id']),
            'dataCalcul' => route('anneeFormations.dataCalcul'),
            'updateAttributes' => route('anneeFormations.updateAttributes'),
            'notifications' => route('notifications.getUserNotifications'),
        ],
        'defaultSort' => 'updated_at',
        'defaultDir' => 'desc',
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
        'permissions' => $anneeFormationPermissions,
        'initialPermissionsByItem' => $isMany
            ? ['update' => [], 'delete' => [], 'view' => []]
            : ($permissionsByItem ?? ['update' => [], 'delete' => [], 'view' => []]),
    ];
@endphp

{{-- [START] Compatibilité V1 -> V3 : bloc autonome à supprimer après migration complète de V1 vers V3 --}}
@php
    if (!empty($contextKey) || isset($anneeFormation_scope)) {
        $v1Scope = $scope ?? ($anneeFormation_scope ?? []);
        $channel = 'anneeFormation-' . \Illuminate\Support\Str::slug(str_replace(['.', '_'], '-', $contextKey ?? 'v1'), '-');
        $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
        $modalIdPrefix = $channelSlug;
        $lockedFields = !empty($lockedFields) ? $lockedFields : array_keys($v1Scope);
        if (!empty($v1Scope)) {
            $includeModals = true;
        }
        $editableFields = $editableFields ?? ($anneeFormation_editableFields ?? []);

        $gridConfig['channel'] = $channel;
        $gridConfig['scope'] = $v1Scope;
        $gridConfig['lockedFields'] = $lockedFields;
        $gridConfig['perPage'] = $anneeFormations_initialMeta['per_page'] ?? $gridConfig['perPage'];
        $gridConfig['initialData'] = !empty($v1Scope) ? ($anneeFormations_initialData ?? []) : $gridConfig['initialData'];
        $gridConfig['initialMeta'] = !empty($v1Scope) ? ($anneeFormations_initialMeta ?? $gridConfig['initialMeta']) : $gridConfig['initialMeta'];
        $gridConfig['initialStats'] = !empty($v1Scope) ? ($anneeFormations_stats ?? []) : $gridConfig['initialStats'];
        $gridConfig['inlineFields'] = $anneeFormation_inlineFields ?? $gridConfig['inlineFields'];
        $gridConfig['editableFields'] = $editableFields;
        $gridConfig['viewTypes'] = $anneeFormation_viewTypes ?? $gridConfig['viewTypes'];
        $gridConfig['viewType'] = $anneeFormation_viewType ?? $gridConfig['viewType'];
        $gridConfig['permissions'] = $anneeFormation_permissions ?? $gridConfig['permissions'];
        $gridConfig['initialPermissionsByItem'] = $anneeFormations_permissionsByItem ?? $gridConfig['initialPermissionsByItem'];
    }
@endphp
{{-- [END] Compatibilité V1 -> V3 --}}

@section('anneeFormation-index')
<div id="{{ $channelSlug }}-crud" class="crud" x-data='dataGrid(@json($gridConfig))'>
    @if(!$isMany)
        <x-crud-header
            id="{{ $channelSlug }}-crud-header"
            icon="fas fa-calendar-plus"
            iconColor="text-info"
            title="{{ $anneeFormation_title ?? __('PkgFormation::anneeFormation.plural') }}"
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
                                    @can('create-anneeFormation')
                                        <a href="{{ route('anneeFormations.create') }}"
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
                                        @canany(['import-anneeFormation', 'export-anneeFormation'])
                                            <div class="dropdown mr-2">
                                                <button class="btn btn-outline-info btn-sm dropdown-toggle" type="button" id="{{ $channelSlug }}-exportDropdown" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                                    <i class="fas fa-download"></i>
                                                </button>
                                                <div class="dropdown-menu dropdown-menu-right" aria-labelledby="{{ $channelSlug }}-exportDropdown">
                                                    @can('export-anneeFormation')
                                                        <a class="dropdown-item" href="{{ route('anneeFormations.export', ['format' => 'xlsx']) }}">
                                                            <i class="fas fa-file-excel mr-1"></i> {{ __('Exporter') }} (XLSX)
                                                        </a>
                                                        <a class="dropdown-item" href="{{ route('anneeFormations.export', ['format' => 'csv']) }}">
                                                            <i class="fas fa-file-csv mr-1"></i> {{ __('Exporter') }} (CSV)
                                                        </a>
                                                    @endcan
                                                    @can('import-anneeFormation')
                                                        <form class="dropdown-item mb-0" action="{{ route('anneeFormations.import') }}" method="post" enctype="multipart/form-data" id="{{ $channelSlug }}-importForm">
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
                    @include('PkgFormation::anneeFormation._table', ['isMany' => $isMany, 'channelSlug' => $channelSlug])
                </div>

                <div x-show="viewType === 'widgets'" x-cloak>
                    @include('PkgFormation::anneeFormation._widgets', ['isMany' => $isMany, 'channelSlug' => $channelSlug])
                </div>

                <!-- Barre d'actions groupées -->
                <div class="crud-bulk-action align-items-center justify-content-between"
                     :class="selectedIds.length > 0 ? 'd-flex' : 'd-none'">
                    <span class="bulk-selected-count-container">
                        <strong><span class="bulk-selected-count" x-text="selectedIds.length"></span> {{ __('élément(s) sélectionné(s)') }}</strong>
                    </span>
                    <span>
                        @can('edit-anneeFormation')
                            <button type="button" class="btn btn-sm btn-info mr-2" @click="openBulkEdit()">
                                <i class="fas fa-edit mr-1"></i> {{ __('Core::msg.edit') }}
                            </button>
                        @endcan
                        @can('destroy-anneeFormation')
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
    @include('PkgFormation::anneeFormation._fields', [
        'channel' => $channel,
        'modalIdPrefix' => $modalIdPrefix,
        'lockedFields' => $lockedFields,
        'editableFields' => $editableFields ?? [],
    ])
    @include('PkgFormation::anneeFormation._show', [
        'channel' => $channel,
        'modalIdPrefix' => $modalIdPrefix,
    ])

    {{-- Modales empilées des sous-CRUD (edit_has_many), déclarées comme nœuds iziModal frères de niveau racine --}}
    @include('PkgRealisationProjets::affectationProjet._fields', [
        'channel' => 'anneeFormation.affectationProjets',
        'modalIdPrefix' => 'anneeFormation-affectationProjets',
        'lockedFields' => ['annee_formation_id'],
        'editableFields' => [],
        'projets' => $projets ?? collect(),
        'groupes' => $groupes ?? collect(),
        'anneeFormations' => $anneeFormations ?? collect(),
        'evaluateurs' => $evaluateurs ?? collect(),
    ])
    @include('PkgRealisationProjets::affectationProjet._show', [
        'channel' => 'anneeFormation.affectationProjets',
        'modalIdPrefix' => 'anneeFormation-affectationProjets',
    ])
    @include('PkgRealisationProjets::realisationProjet._fields', [
        'channel' => 'affectationProjet.realisationProjets',
        'modalIdPrefix' => 'affectationProjet-realisationProjets',
        'lockedFields' => ['affectation_projet_id'],
        'editableFields' => [],
        'affectationProjets' => $affectationProjets ?? collect(),
        'apprenants' => $apprenants ?? collect(),
        'etatsRealisationProjets' => $etatsRealisationProjets ?? collect(),
    ])
    @include('PkgRealisationProjets::realisationProjet._show', [
        'channel' => 'affectationProjet.realisationProjets',
        'modalIdPrefix' => 'affectationProjet-realisationProjets',
    ])
    @include('PkgRealisationProjets::livrablesRealisation._fields', [
        'channel' => 'realisationProjet.livrablesRealisations',
        'modalIdPrefix' => 'realisationProjet-livrablesRealisations',
        'lockedFields' => ['realisation_projet_id'],
        'editableFields' => [],
        'livrables' => $livrables ?? collect(),
        'realisationProjets' => $realisationProjets ?? collect(),
    ])
    @include('PkgRealisationProjets::livrablesRealisation._show', [
        'channel' => 'realisationProjet.livrablesRealisations',
        'modalIdPrefix' => 'realisationProjet-livrablesRealisations',
    ])
    @include('PkgSessions::sessionFormation._fields', [
        'channel' => 'anneeFormation.sessionFormations',
        'modalIdPrefix' => 'anneeFormation-sessionFormations',
        'lockedFields' => ['annee_formation_id'],
        'editableFields' => [],
        'filieres' => $filieres ?? collect(),
        'anneeFormations' => $anneeFormations ?? collect(),
    ])
    @include('PkgSessions::sessionFormation._show', [
        'channel' => 'anneeFormation.sessionFormations',
        'modalIdPrefix' => 'anneeFormation-sessionFormations',
    ])
    @include('PkgSessions::alignementUa._fields', [
        'channel' => 'sessionFormation.alignementUas',
        'modalIdPrefix' => 'sessionFormation-alignementUas',
        'lockedFields' => ['session_formation_id'],
        'editableFields' => [],
        'uniteApprentissages' => $uniteApprentissages ?? collect(),
        'sessionFormations' => $sessionFormations ?? collect(),
    ])
    @include('PkgSessions::alignementUa._show', [
        'channel' => 'sessionFormation.alignementUas',
        'modalIdPrefix' => 'sessionFormation-alignementUas',
    ])
    @include('PkgCreationProjet::projet._fields', [
        'channel' => 'sessionFormation.projets',
        'modalIdPrefix' => 'sessionFormation-projets',
        'lockedFields' => ['session_formation_id'],
        'editableFields' => [],
        'filieres' => $filieres ?? collect(),
        'groupes' => $groupes ?? collect(),
        'sessionFormations' => $sessionFormations ?? collect(),
        'formateurs' => $formateurs ?? collect(),
    ])
    @include('PkgCreationProjet::projet._show', [
        'channel' => 'sessionFormation.projets',
        'modalIdPrefix' => 'sessionFormation-projets',
    ])
    @include('PkgRealisationProjets::affectationProjet._fields', [
        'channel' => 'projet.affectationProjets',
        'modalIdPrefix' => 'projet-affectationProjets',
        'lockedFields' => ['projet_id'],
        'editableFields' => [],
        'projets' => $projets ?? collect(),
        'groupes' => $groupes ?? collect(),
        'anneeFormations' => $anneeFormations ?? collect(),
        'evaluateurs' => $evaluateurs ?? collect(),
    ])
    @include('PkgRealisationProjets::affectationProjet._show', [
        'channel' => 'projet.affectationProjets',
        'modalIdPrefix' => 'projet-affectationProjets',
    ])
    @include('PkgCreationProjet::mobilisationUa._fields', [
        'channel' => 'projet.mobilisationUas',
        'modalIdPrefix' => 'projet-mobilisationUas',
        'lockedFields' => ['projet_id'],
        'editableFields' => [],
        'uniteApprentissages' => $uniteApprentissages ?? collect(),
        'projets' => $projets ?? collect(),
    ])
    @include('PkgCreationProjet::mobilisationUa._show', [
        'channel' => 'projet.mobilisationUas',
        'modalIdPrefix' => 'projet-mobilisationUas',
    ])
    @include('PkgCreationTache::tache._fields', [
        'channel' => 'mobilisationUa.taches',
        'modalIdPrefix' => 'mobilisationUa-taches',
        'lockedFields' => ['mobilisation_ua_id'],
        'editableFields' => [],
        'projets' => $projets ?? collect(),
        'equipeProjets' => $equipeProjets ?? collect(),
        'phaseProjets' => $phaseProjets ?? collect(),
        'phaseEvaluations' => $phaseEvaluations ?? collect(),
        'chapitres' => $chapitres ?? collect(),
        'mobilisationUas' => $mobilisationUas ?? collect(),
        'projetOrigineNotes' => $projetOrigineNotes ?? collect(),
        'livrables' => $livrables ?? collect(),
    ])
    @include('PkgCreationTache::tache._show', [
        'channel' => 'mobilisationUa.taches',
        'modalIdPrefix' => 'mobilisationUa-taches',
    ])
    @include('PkgCreationProjet::equipeProjet._fields', [
        'channel' => 'projet.equipeProjets',
        'modalIdPrefix' => 'projet-equipeProjets',
        'lockedFields' => ['projet_id'],
        'editableFields' => [],
        'sysColors' => $sysColors ?? collect(),
        'projets' => $projets ?? collect(),
        'apprenants' => $apprenants ?? collect(),
    ])
    @include('PkgCreationProjet::equipeProjet._show', [
        'channel' => 'projet.equipeProjets',
        'modalIdPrefix' => 'projet-equipeProjets',
    ])
    @include('PkgCreationTache::tache._fields', [
        'channel' => 'equipeProjet.taches',
        'modalIdPrefix' => 'equipeProjet-taches',
        'lockedFields' => ['equipe_projet_id'],
        'editableFields' => [],
        'projets' => $projets ?? collect(),
        'equipeProjets' => $equipeProjets ?? collect(),
        'phaseProjets' => $phaseProjets ?? collect(),
        'phaseEvaluations' => $phaseEvaluations ?? collect(),
        'chapitres' => $chapitres ?? collect(),
        'mobilisationUas' => $mobilisationUas ?? collect(),
        'projetOrigineNotes' => $projetOrigineNotes ?? collect(),
        'livrables' => $livrables ?? collect(),
    ])
    @include('PkgCreationTache::tache._show', [
        'channel' => 'equipeProjet.taches',
        'modalIdPrefix' => 'equipeProjet-taches',
    ])
    @include('PkgCreationTache::tache._fields', [
        'channel' => 'projet.taches',
        'modalIdPrefix' => 'projet-taches',
        'lockedFields' => ['projet_id'],
        'editableFields' => [],
        'projets' => $projets ?? collect(),
        'equipeProjets' => $equipeProjets ?? collect(),
        'phaseProjets' => $phaseProjets ?? collect(),
        'phaseEvaluations' => $phaseEvaluations ?? collect(),
        'chapitres' => $chapitres ?? collect(),
        'mobilisationUas' => $mobilisationUas ?? collect(),
        'projetOrigineNotes' => $projetOrigineNotes ?? collect(),
        'livrables' => $livrables ?? collect(),
    ])
    @include('PkgCreationTache::tache._show', [
        'channel' => 'projet.taches',
        'modalIdPrefix' => 'projet-taches',
    ])
    @include('PkgWidgets::groupeDashboardConfig._fields', [
        'channel' => 'projet.groupeDashboardConfigs',
        'modalIdPrefix' => 'projet-groupeDashboardConfigs',
        'lockedFields' => ['projet_actif_id'],
        'editableFields' => [],
        'groupes' => $groupes ?? collect(),
        'projetActifs' => $projetActifs ?? collect(),
        'updatedByUsers' => $updatedByUsers ?? collect(),
    ])
    @include('PkgWidgets::groupeDashboardConfig._show', [
        'channel' => 'projet.groupeDashboardConfigs',
        'modalIdPrefix' => 'projet-groupeDashboardConfigs',
    ])
    @include('PkgCreationProjet::livrable._fields', [
        'channel' => 'projet.livrables',
        'modalIdPrefix' => 'projet-livrables',
        'lockedFields' => ['projet_id'],
        'editableFields' => [],
        'natureLivrables' => $natureLivrables ?? collect(),
        'projets' => $projets ?? collect(),
        'taches' => $taches ?? collect(),
    ])
    @include('PkgCreationProjet::livrable._show', [
        'channel' => 'projet.livrables',
        'modalIdPrefix' => 'projet-livrables',
    ])
    @include('PkgCreationProjet::resource._fields', [
        'channel' => 'projet.resources',
        'modalIdPrefix' => 'projet-resources',
        'lockedFields' => ['projet_id'],
        'editableFields' => [],
        'projets' => $projets ?? collect(),
    ])
    @include('PkgCreationProjet::resource._show', [
        'channel' => 'projet.resources',
        'modalIdPrefix' => 'projet-resources',
    ])
@endif
@show
@php
    if (isset($__env) && $__env instanceof \Illuminate\View\Factory) {
        (\Closure::bind(function () {
            unset($this->sections['anneeFormation-index']);
        }, $__env, $__env))();
    }
@endphp
