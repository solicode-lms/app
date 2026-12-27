{{-- Gapp v3 --}}

@php
    $isMany = $isMany ?? false;
    $channel = $channel ?? 'filiere';
    $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
    $modalIdPrefix = $modalIdPrefix ?? $channelSlug;
    $includeModals = $includeModals ?? (!$isMany);
    $lockedFields = $lockedFields ?? [];

    $package = __('PkgFormation::PkgFormation.name');
    $titre = __('PkgFormation::filiere.singular');
    $filierePermissions = $filierePermissions ?? ($permissions ?? []);
    $resolvedInlineFields = $inlineFields ?? ['code', 'nom'];
    $defaultViewType = $isMany ? 'table' : ($viewType ?? 'table');

    $resolvedFilters = (!$isMany && isset($filters)) ? $filters : [
    ];

    $resolvedInitialFilters = $isMany
        ? []
        : collect($resolvedFilters)
            ->pluck('field')
            ->filter()
            ->mapWithKeys(fn ($field) => [$field => ''])
            ->all();

    $gridConfig = [
        'entity' => 'filiere',
        'channel' => $channel,
        'isMany' => $isMany,
        'syncUrl' => !$isMany,
        'syncFiltersInUrl' => !$isMany,
        'urls' => [
            'index' => route('filieres.index'),
            'show' => route('filieres.show', ['filiere' => ':id']),
            'destroy' => route('filieres.destroy', ['filiere' => ':id']),
            'bulkDelete' => route('filieres.bulkDelete'),
            'fieldMeta' => route('filieres.field.meta', ['id' => ':id', 'field' => ':field']),
            'patchInline' => route('filieres.patchInline', ['id' => ':id']),
            'dataCalcul' => route('filieres.dataCalcul'),
            'updateAttributes' => route('filieres.updateAttributes'),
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
        'initialHiddenWidgets' => $isMany ? [] : ($hiddenWidgets ?? []),
        'maxVisibleStats' => 4,
        'inlineFields' => $resolvedInlineFields,
        'editableFields' => $editableFields ?? [],
        'viewTypes' => $viewTypes ?? [['type' => 'table', 'label' => __('Vue Tableau'), 'icon' => 'fas fa-table'], ['type' => 'widgets', 'label' => __('Vue Widgets'), 'icon' => 'fas fa-th-large']],
        'viewType' => $defaultViewType,
        'initialFilters' => $resolvedInitialFilters,
        'ownedDefaults' => $ownedDefaults ?? [],
        'lockedFields' => $lockedFields,
        'permissions' => $filierePermissions,
        'initialPermissionsByItem' => $isMany
            ? ['update' => [], 'delete' => [], 'view' => []]
            : ($permissionsByItem ?? ['update' => [], 'delete' => [], 'view' => []]),
    ];
@endphp

{{-- [START] Compatibilité V1 -> V3 : bloc autonome à supprimer après migration complète de V1 vers V3 --}}
@php
    if (!empty($contextKey) || isset($filiere_scope)) {
        $v1Scope = $scope ?? ($filiere_scope ?? []);
        $channel = 'filiere-' . \Illuminate\Support\Str::slug(str_replace(['.', '_'], '-', $contextKey ?? 'v1'), '-');
        $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
        $modalIdPrefix = $channelSlug;
        $lockedFields = !empty($lockedFields) ? $lockedFields : array_keys($v1Scope);
        if (!empty($v1Scope)) {
            $includeModals = true;
        }
        $editableFields = $editableFields ?? ($filiere_editableFields ?? []);

        $gridConfig['channel'] = $channel;
        $gridConfig['scope'] = $v1Scope;
        $gridConfig['lockedFields'] = $lockedFields;
        $gridConfig['perPage'] = $filieres_initialMeta['per_page'] ?? $gridConfig['perPage'];
        $gridConfig['initialData'] = !empty($v1Scope) ? ($filieres_initialData ?? []) : $gridConfig['initialData'];
        $gridConfig['initialMeta'] = !empty($v1Scope) ? ($filieres_initialMeta ?? $gridConfig['initialMeta']) : $gridConfig['initialMeta'];
        $gridConfig['initialStats'] = !empty($v1Scope) ? ($filieres_stats ?? []) : $gridConfig['initialStats'];
        $gridConfig['inlineFields'] = $filiere_inlineFields ?? $gridConfig['inlineFields'];
        $gridConfig['editableFields'] = $editableFields;
        $gridConfig['viewTypes'] = $filiere_viewTypes ?? $gridConfig['viewTypes'];
        $gridConfig['viewType'] = $filiere_viewType ?? $gridConfig['viewType'];
        $gridConfig['permissions'] = $filiere_permissions ?? $gridConfig['permissions'];
        $gridConfig['initialPermissionsByItem'] = $filieres_permissionsByItem ?? $gridConfig['initialPermissionsByItem'];
    }
@endphp
{{-- [END] Compatibilité V1 -> V3 --}}

@section('filiere-index')
<div id="{{ $channelSlug }}-crud" class="crud" x-data='dataGrid(@json($gridConfig))'>
    @if(!$isMany)
        <x-ui.crud-header
            id="{{ $channelSlug }}-crud-header"
            icon="fas fa-book"
            title="{{ $filiere_title ?? __('PkgFormation::filiere.plural') }}"
            :breadcrumbs="[
                ['label' => $package, 'url' => '#'],
                ['label' => $titre]
            ]"
        />
    @endif

    <section id="{{ $channelSlug }}-crud-table" class="{{ $isMany ? '' : 'crud-table' }}">
        <div class="aui-card {{ $isMany ? 'shadow-none' : '' }}" id="{{ $channelSlug }}-card-crud">
            {{-- En-tête : Stats + Actions --}}
            <div class="aui-card-header flex-wrap">
                <div class="min-w-0 flex-1">
                    <x-ui.crud-stats />
                </div>

                <div class="flex shrink-0 flex-wrap items-center gap-2 crud-action">
                    @can('create-filiere')
                        <a href="{{ route('filieres.create') }}"
                           @click.prevent="openCreate()"
                           title="{{ __('Core::msg.add') }}"
                           class="aui-btn aui-btn-primary aui-btn-sm">
                            <i class="fas fa-plus"></i>
                            <span>{{ __('Core::msg.add') }}</span>
                        </a>
                    @endcan

                    @if(!$isMany)
                        @canany(['import-filiere', 'export-filiere'])
                            <div class="relative" x-data="{ open: false }" @click.outside="open = false">
                                <button type="button"
                                        id="{{ $channelSlug }}-exportDropdown"
                                        class="aui-btn aui-btn-secondary aui-btn-sm"
                                        @click="open = !open"
                                        :aria-expanded="open ? 'true' : 'false'"
                                        title="{{ __('Importer / Exporter') }}">
                                    <i class="fas fa-download"></i>
                                    <i class="fas fa-chevron-down text-[10px] opacity-70"></i>
                                </button>
                                <div x-show="open"
                                     x-cloak
                                     x-transition.opacity.duration.120ms
                                     class="absolute right-0 z-30 mt-1.5 w-48 overflow-hidden rounded-lg border py-1"
                                     style="background-color: var(--aui-surface); border-color: var(--aui-border-strong); box-shadow: var(--aui-shadow-md);">
                                    @can('export-filiere')
                                        <a href="{{ route('filieres.export', ['format' => 'xlsx']) }}"
                                           class="flex items-center gap-2 px-3 py-2 text-xs transition-colors hover:bg-[var(--aui-surface-hover)]"
                                           style="color: var(--aui-text);">
                                            <i class="fas fa-file-excel" style="color: var(--aui-status-success-text);"></i>
                                            <span>{{ __('Exporter') }} (XLSX)</span>
                                        </a>
                                        <a href="{{ route('filieres.export', ['format' => 'csv']) }}"
                                           class="flex items-center gap-2 px-3 py-2 text-xs transition-colors hover:bg-[var(--aui-surface-hover)]"
                                           style="color: var(--aui-text);">
                                            <i class="fas fa-file-csv" style="color: var(--aui-brand);"></i>
                                            <span>{{ __('Exporter') }} (CSV)</span>
                                        </a>
                                    @endcan
                                    @can('import-filiere')
                                        <form action="{{ route('filieres.import') }}"
                                              method="post"
                                              enctype="multipart/form-data"
                                              id="{{ $channelSlug }}-importForm">
                                            @csrf
                                            <label for="{{ $channelSlug }}-uploadImport"
                                                   class="flex cursor-pointer items-center gap-2 px-3 py-2 text-xs transition-colors hover:bg-[var(--aui-surface-hover)]"
                                                   style="color: var(--aui-text);">
                                                <i class="fas fa-file-upload" style="color: var(--aui-brand);"></i>
                                                <span>{{ __('Importer') }}</span>
                                            </label>
                                            <input type="file"
                                                   id="{{ $channelSlug }}-uploadImport"
                                                   name="file"
                                                   class="hidden"
                                                   onchange="document.getElementById('{{ $channelSlug }}-importForm').submit()" />
                                        </form>
                                    @endcan
                                </div>
                            </div>
                        @endcanany

                        <template x-if="viewTypes.length > 1">
                            <div class="aui-segmented" role="group" aria-label="{{ __('Mode d\'affichage') }}">
                                <template x-for="vt in viewTypes" :key="vt.type">
                                    <button type="button"
                                            class="aui-segmented-btn"
                                            :class="{ 'is-active': viewType === vt.type }"
                                            :aria-pressed="viewType === vt.type ? 'true' : 'false'"
                                            :title="vt.label"
                                            @click="setViewType(vt.type)">
                                        <i :class="vt.icon"></i>
                                        <span class="hidden sm:inline" x-text="vt.label.replace(/^Vue\s+/i, '')"></span>
                                    </button>
                                </template>
                            </div>
                        </template>
                    @endif
                </div>
            </div>

            {{-- Barre d'actions métier secondaires (Ligne 2, affichée uniquement si non vide) --}}
            @if(!$isMany)
                @if(view()->exists('PkgFormation::filiere.custom._secondary_actions'))
                    @php
                        $secondaryActionsHtml = trim(
                            view(
                                'PkgFormation::filiere.custom._secondary_actions',
                                \Illuminate\Support\Arr::except(get_defined_vars(), ['__data', '__path'])
                            )->render()
                        );
                    @endphp
                    @if($secondaryActionsHtml !== '')
                        <div class="aui-crud-subbar">
                            {!! $secondaryActionsHtml !!}
                        </div>
                    @endif
                @endif
            @endif

            {{-- Barre de recherche & filtres dynamiques stateless --}}
            <div class="border-b px-4 py-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                <div class="grid grid-cols-1 items-center gap-2.5 md:grid-cols-12">
                    <div class="{{ count($resolvedFilters) > 0 ? ($isMany ? 'md:col-span-5' : 'md:col-span-4') : 'md:col-span-6 md:col-start-4' }}">
                        <div class="relative flex items-center">
                            <span class="pointer-events-none absolute left-2.5 text-xs" style="color: var(--aui-text-muted);">
                                <i class="fas fa-search"></i>
                            </span>
                            <input
                                type="text"
                                x-model="search"
                                @keydown.enter.prevent="fetchItems()"
                                @keydown.escape="clearSearch()"
                                id="{{ $channelSlug }}-search"
                                class="aui-input aui-input-sm crud-search-input pl-8 pr-8"
                                placeholder="{{ __('Core::msg.search') }} ..."
                                autocomplete="off"
                            >
                            <button
                                type="button"
                                x-show="search && search.length > 0"
                                x-cloak
                                @click="clearSearch()"
                                class="absolute right-2 flex h-5 w-5 items-center justify-center rounded text-xs transition-colors hover:bg-[var(--aui-surface-hover)]"
                                style="color: var(--aui-text-muted);"
                                title="{{ __('Effacer la recherche') }}"
                            >
                                <i class="fas fa-times"></i>
                            </button>
                        </div>
                    </div>

                    @foreach($resolvedFilters as $filter)
                        @php
                            $fieldKey = $filter['field'];
                            $placeholder = $filter['placeholder'] ?? ($filter['label'] ?? ucfirst($fieldKey));
                            $hasColorOptions = collect($filter['options'] ?? [])->contains(fn ($opt) => !empty($opt['color']));
                        @endphp
                        <div class="md:col-span-3">
                            <select class="aui-select aui-select-sm select2{{ $hasColorOptions ? ' select2Color' : '' }}"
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
                @include('PkgFormation::filiere._table', ['isMany' => $isMany, 'channelSlug' => $channelSlug, 'lockedFields' => $lockedFields])
            </div>

            <div x-show="viewType === 'widgets'" x-cloak>
                @include('PkgFormation::filiere._widgets', ['isMany' => $isMany, 'channelSlug' => $channelSlug])
            </div>

            {{-- Barre d'actions groupées (sticky au scroll) --}}
            <div class="crud-bulk-action aui-bulk-bar"
                 :class="selectedIds.length > 0 ? 'flex' : 'hidden'">
                <div class="flex items-center gap-2">
                    <span class="bulk-selected-count-container aui-badge aui-badge-brand aui-tabular font-semibold">
                        <span class="bulk-selected-count" x-text="selectedIds.length"></span>
                        <span>{{ __('élément(s) sélectionné(s)') }}</span>
                    </span>
                    <button type="button"
                            class="aui-btn aui-btn-ghost aui-btn-xs"
                            @click="selectedIds = []"
                            title="{{ __('Tout désélectionner') }}">
                        <i class="fas fa-times"></i>
                        <span>{{ __('Désélectionner') }}</span>
                    </button>
                </div>
                <div class="flex items-center gap-2">
                    @can('edit-filiere')
                        <button type="button" class="aui-btn aui-btn-primary aui-btn-sm" @click="openBulkEdit()">
                            <i class="fas fa-edit"></i>
                            <span>{{ __('Core::msg.edit') }}</span>
                        </button>
                    @endcan
                    @can('destroy-filiere')
                        <button type="button" class="aui-btn aui-btn-danger-soft aui-btn-sm" @click="bulkDelete()">
                            <i class="fas fa-trash-alt"></i>
                            <span>{{ __('Core::msg.delete') }}</span>
                        </button>
                    @endcan
                </div>
            </div>
        </div>
    </section>
</div>

@if($includeModals)
    @include('PkgFormation::filiere._fields', [
        'channel' => $channel,
        'modalIdPrefix' => $modalIdPrefix,
        'lockedFields' => $lockedFields,
        'editableFields' => $editableFields ?? [],
    ])
    @include('PkgFormation::filiere._show', [
        'channel' => $channel,
        'modalIdPrefix' => $modalIdPrefix,
    ])

    {{-- Modales empilées des sous-CRUD (edit_has_many), déclarées comme modales ActiveUI sœurs de niveau racine --}}
    @can('index-groupe')
    @include('PkgApprenants::groupe._fields', [
        'channel' => 'filiere.groupes',
        'modalIdPrefix' => 'filiere-groupes',
        'lockedFields' => ['filiere_id'],
        'editableFields' => [],
        'anneeFormations' => $anneeFormations ?? collect(),
        'apprenants' => $apprenants ?? collect(),
        'formateurs' => $formateurs ?? collect(),
    ])
    @include('PkgApprenants::groupe._show', [
        'channel' => 'filiere.groupes',
        'modalIdPrefix' => 'filiere-groupes',
    ])
    @endcan
    @can('index-affectationProjet')
    @include('PkgRealisationProjets::affectationProjet._fields', [
        'channel' => 'filiere.groupes.affectationProjets',
        'modalIdPrefix' => 'filiere-groupes-affectationProjets',
        'lockedFields' => ['groupe_id'],
        'editableFields' => [],
        'projets' => $projets ?? collect(),
        'anneeFormations' => $anneeFormations ?? collect(),
        'evaluateurs' => $evaluateurs ?? collect(),
    ])
    @include('PkgRealisationProjets::affectationProjet._show', [
        'channel' => 'filiere.groupes.affectationProjets',
        'modalIdPrefix' => 'filiere-groupes-affectationProjets',
    ])
    @endcan
    @can('index-bordereauxOfficiel')
    @include('PkgTableauBord::bordereauxOfficiel._fields', [
        'channel' => 'filiere.groupes.bordereauxOfficiels',
        'modalIdPrefix' => 'filiere-groupes-bordereauxOfficiels',
        'lockedFields' => ['groupe_id'],
        'editableFields' => [],
        'modules' => $modules ?? collect(),
        'anneeFormations' => $anneeFormations ?? collect(),
        'genereParUsers' => $genereParUsers ?? collect(),
    ])
    @include('PkgTableauBord::bordereauxOfficiel._show', [
        'channel' => 'filiere.groupes.bordereauxOfficiels',
        'modalIdPrefix' => 'filiere-groupes-bordereauxOfficiels',
    ])
    @endcan
    @can('index-projet')
    @include('PkgCreationProjet::projet._fields', [
        'channel' => 'filiere.groupes.projets',
        'modalIdPrefix' => 'filiere-groupes-projets',
        'lockedFields' => ['groupe_id'],
        'editableFields' => [],
        'filieres' => $filieres ?? collect(),
        'sessionFormations' => $sessionFormations ?? collect(),
        'formateurs' => $formateurs ?? collect(),
    ])
    @include('PkgCreationProjet::projet._show', [
        'channel' => 'filiere.groupes.projets',
        'modalIdPrefix' => 'filiere-groupes-projets',
    ])
    @endcan
    @can('index-seancePlanning')
    @include('PkgAbsences::seancePlanning._fields', [
        'channel' => 'filiere.groupes.seancePlannings',
        'modalIdPrefix' => 'filiere-groupes-seancePlannings',
        'lockedFields' => ['groupe_id'],
        'editableFields' => [],
        'emploiTemps' => $emploiTemps ?? collect(),
    ])
    @include('PkgAbsences::seancePlanning._show', [
        'channel' => 'filiere.groupes.seancePlannings',
        'modalIdPrefix' => 'filiere-groupes-seancePlannings',
    ])
    @endcan
    @can('index-module')
    @include('PkgFormation::module._fields', [
        'channel' => 'filiere.modules',
        'modalIdPrefix' => 'filiere-modules',
        'lockedFields' => ['filiere_id'],
        'editableFields' => [],
    ])
    @include('PkgFormation::module._show', [
        'channel' => 'filiere.modules',
        'modalIdPrefix' => 'filiere-modules',
    ])
    @endcan
    @can('index-competence')
    @include('PkgCompetences::competence._fields', [
        'channel' => 'filiere.modules.competences',
        'modalIdPrefix' => 'filiere-modules-competences',
        'lockedFields' => ['module_id'],
        'editableFields' => [],
    ])
    @include('PkgCompetences::competence._show', [
        'channel' => 'filiere.modules.competences',
        'modalIdPrefix' => 'filiere-modules-competences',
    ])
    @endcan
    @can('index-realisationModule')
    @include('PkgApprentissage::realisationModule._fields', [
        'channel' => 'filiere.modules.realisationModules',
        'modalIdPrefix' => 'filiere-modules-realisationModules',
        'lockedFields' => ['module_id'],
        'editableFields' => [],
        'apprenants' => $apprenants ?? collect(),
        'etatRealisationModules' => $etatRealisationModules ?? collect(),
    ])
    @include('PkgApprentissage::realisationModule._show', [
        'channel' => 'filiere.modules.realisationModules',
        'modalIdPrefix' => 'filiere-modules-realisationModules',
    ])
    @endcan
    @can('index-bordereauxOfficiel')
    @include('PkgTableauBord::bordereauxOfficiel._fields', [
        'channel' => 'filiere.modules.bordereauxOfficiels',
        'modalIdPrefix' => 'filiere-modules-bordereauxOfficiels',
        'lockedFields' => ['module_id'],
        'editableFields' => [],
        'groupes' => $groupes ?? collect(),
        'anneeFormations' => $anneeFormations ?? collect(),
        'genereParUsers' => $genereParUsers ?? collect(),
    ])
    @include('PkgTableauBord::bordereauxOfficiel._show', [
        'channel' => 'filiere.modules.bordereauxOfficiels',
        'modalIdPrefix' => 'filiere-modules-bordereauxOfficiels',
    ])
    @endcan
    @can('index-projet')
    @include('PkgCreationProjet::projet._fields', [
        'channel' => 'filiere.projets',
        'modalIdPrefix' => 'filiere-projets',
        'lockedFields' => ['filiere_id'],
        'editableFields' => [],
        'groupes' => $groupes ?? collect(),
        'sessionFormations' => $sessionFormations ?? collect(),
        'formateurs' => $formateurs ?? collect(),
    ])
    @include('PkgCreationProjet::projet._show', [
        'channel' => 'filiere.projets',
        'modalIdPrefix' => 'filiere-projets',
    ])
    @endcan
    @can('index-affectationProjet')
    @include('PkgRealisationProjets::affectationProjet._fields', [
        'channel' => 'filiere.projets.affectationProjets',
        'modalIdPrefix' => 'filiere-projets-affectationProjets',
        'lockedFields' => ['projet_id'],
        'editableFields' => [],
        'groupes' => $groupes ?? collect(),
        'anneeFormations' => $anneeFormations ?? collect(),
        'evaluateurs' => $evaluateurs ?? collect(),
    ])
    @include('PkgRealisationProjets::affectationProjet._show', [
        'channel' => 'filiere.projets.affectationProjets',
        'modalIdPrefix' => 'filiere-projets-affectationProjets',
    ])
    @endcan
    @can('index-mobilisationUa')
    @include('PkgCreationProjet::mobilisationUa._fields', [
        'channel' => 'filiere.projets.mobilisationUas',
        'modalIdPrefix' => 'filiere-projets-mobilisationUas',
        'lockedFields' => ['projet_id'],
        'editableFields' => [],
        'uniteApprentissages' => $uniteApprentissages ?? collect(),
    ])
    @include('PkgCreationProjet::mobilisationUa._show', [
        'channel' => 'filiere.projets.mobilisationUas',
        'modalIdPrefix' => 'filiere-projets-mobilisationUas',
    ])
    @endcan
    @can('index-equipeProjet')
    @include('PkgCreationProjet::equipeProjet._fields', [
        'channel' => 'filiere.projets.equipeProjets',
        'modalIdPrefix' => 'filiere-projets-equipeProjets',
        'lockedFields' => ['projet_id'],
        'editableFields' => [],
        'sysColors' => $sysColors ?? collect(),
        'apprenants' => $apprenants ?? collect(),
    ])
    @include('PkgCreationProjet::equipeProjet._show', [
        'channel' => 'filiere.projets.equipeProjets',
        'modalIdPrefix' => 'filiere-projets-equipeProjets',
    ])
    @endcan
    @can('index-tache')
    @include('PkgCreationTache::tache._fields', [
        'channel' => 'filiere.projets.taches',
        'modalIdPrefix' => 'filiere-projets-taches',
        'lockedFields' => ['projet_id'],
        'editableFields' => [],
        'equipeProjets' => $equipeProjets ?? collect(),
        'phaseProjets' => $phaseProjets ?? collect(),
        'phaseEvaluations' => $phaseEvaluations ?? collect(),
        'chapitres' => $chapitres ?? collect(),
        'mobilisationUas' => $mobilisationUas ?? collect(),
        'projetOrigineNotes' => $projetOrigineNotes ?? collect(),
        'livrables' => $livrables ?? collect(),
    ])
    @include('PkgCreationTache::tache._show', [
        'channel' => 'filiere.projets.taches',
        'modalIdPrefix' => 'filiere-projets-taches',
    ])
    @endcan
    @can('index-livrable')
    @include('PkgCreationProjet::livrable._fields', [
        'channel' => 'filiere.projets.livrables',
        'modalIdPrefix' => 'filiere-projets-livrables',
        'lockedFields' => ['projet_id'],
        'editableFields' => [],
        'natureLivrables' => $natureLivrables ?? collect(),
        'taches' => $taches ?? collect(),
    ])
    @include('PkgCreationProjet::livrable._show', [
        'channel' => 'filiere.projets.livrables',
        'modalIdPrefix' => 'filiere-projets-livrables',
    ])
    @endcan
    @can('index-resource')
    @include('PkgCreationProjet::resource._fields', [
        'channel' => 'filiere.projets.resources',
        'modalIdPrefix' => 'filiere-projets-resources',
        'lockedFields' => ['projet_id'],
        'editableFields' => [],
    ])
    @include('PkgCreationProjet::resource._show', [
        'channel' => 'filiere.projets.resources',
        'modalIdPrefix' => 'filiere-projets-resources',
    ])
    @endcan
    @can('index-sessionFormation')
    @include('PkgSessions::sessionFormation._fields', [
        'channel' => 'filiere.sessionFormations',
        'modalIdPrefix' => 'filiere-sessionFormations',
        'lockedFields' => ['filiere_id'],
        'editableFields' => [],
        'anneeFormations' => $anneeFormations ?? collect(),
    ])
    @include('PkgSessions::sessionFormation._show', [
        'channel' => 'filiere.sessionFormations',
        'modalIdPrefix' => 'filiere-sessionFormations',
    ])
    @endcan
    @can('index-alignementUa')
    @include('PkgSessions::alignementUa._fields', [
        'channel' => 'filiere.sessionFormations.alignementUas',
        'modalIdPrefix' => 'filiere-sessionFormations-alignementUas',
        'lockedFields' => ['session_formation_id'],
        'editableFields' => [],
        'uniteApprentissages' => $uniteApprentissages ?? collect(),
    ])
    @include('PkgSessions::alignementUa._show', [
        'channel' => 'filiere.sessionFormations.alignementUas',
        'modalIdPrefix' => 'filiere-sessionFormations-alignementUas',
    ])
    @endcan
    @can('index-livrableSession')
    @include('PkgSessions::livrableSession._fields', [
        'channel' => 'filiere.sessionFormations.livrableSessions',
        'modalIdPrefix' => 'filiere-sessionFormations-livrableSessions',
        'lockedFields' => ['session_formation_id'],
        'editableFields' => [],
        'natureLivrables' => $natureLivrables ?? collect(),
    ])
    @include('PkgSessions::livrableSession._show', [
        'channel' => 'filiere.sessionFormations.livrableSessions',
        'modalIdPrefix' => 'filiere-sessionFormations-livrableSessions',
    ])
    @endcan
    @can('index-projet')
    @include('PkgCreationProjet::projet._fields', [
        'channel' => 'filiere.sessionFormations.projets',
        'modalIdPrefix' => 'filiere-sessionFormations-projets',
        'lockedFields' => ['session_formation_id'],
        'editableFields' => [],
        'filieres' => $filieres ?? collect(),
        'groupes' => $groupes ?? collect(),
        'formateurs' => $formateurs ?? collect(),
    ])
    @include('PkgCreationProjet::projet._show', [
        'channel' => 'filiere.sessionFormations.projets',
        'modalIdPrefix' => 'filiere-sessionFormations-projets',
    ])
    @endcan
@endif
@show
@php
    if (isset($__env) && $__env instanceof \Illuminate\View\Factory) {
        (\Closure::bind(function () {
            unset($this->sections['filiere-index']);
        }, $__env, $__env))();
    }
@endphp
