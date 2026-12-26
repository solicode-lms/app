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
                @include('PkgFormation::filiere._table', ['isMany' => $isMany, 'channelSlug' => $channelSlug])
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
    @include('PkgApprenants::groupe._fields', [
        'channel' => 'filiere.groupes',
        'modalIdPrefix' => 'filiere-groupes',
        'lockedFields' => ['filiere_id'],
        'editableFields' => [],
        'filieres' => $filieres ?? collect(),
        'anneeFormations' => $anneeFormations ?? collect(),
        'apprenants' => $apprenants ?? collect(),
        'formateurs' => $formateurs ?? collect(),
    ])
    @include('PkgApprenants::groupe._show', [
        'channel' => 'filiere.groupes',
        'modalIdPrefix' => 'filiere-groupes',
    ])
    @include('PkgRealisationProjets::affectationProjet._fields', [
        'channel' => 'groupe.affectationProjets',
        'modalIdPrefix' => 'groupe-affectationProjets',
        'lockedFields' => ['groupe_id'],
        'editableFields' => [],
        'projets' => $projets ?? collect(),
        'groupes' => $groupes ?? collect(),
        'anneeFormations' => $anneeFormations ?? collect(),
        'evaluateurs' => $evaluateurs ?? collect(),
    ])
    @include('PkgRealisationProjets::affectationProjet._show', [
        'channel' => 'groupe.affectationProjets',
        'modalIdPrefix' => 'groupe-affectationProjets',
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
    @include('PkgRealisationTache::realisationTache._fields', [
        'channel' => 'realisationProjet.realisationTaches',
        'modalIdPrefix' => 'realisationProjet-realisationTaches',
        'lockedFields' => ['realisation_projet_id'],
        'editableFields' => [],
        'taches' => $taches ?? collect(),
        'etatRealisationTaches' => $etatRealisationTaches ?? collect(),
        'realisationProjets' => $realisationProjets ?? collect(),
        'tacheAffectations' => $tacheAffectations ?? collect(),
    ])
    @include('PkgRealisationTache::realisationTache._show', [
        'channel' => 'realisationProjet.realisationTaches',
        'modalIdPrefix' => 'realisationProjet-realisationTaches',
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
    @include('PkgRealisationTache::tacheAffectation._fields', [
        'channel' => 'affectationProjet.tacheAffectations',
        'modalIdPrefix' => 'affectationProjet-tacheAffectations',
        'lockedFields' => ['affectation_projet_id'],
        'editableFields' => [],
        'taches' => $taches ?? collect(),
        'affectationProjets' => $affectationProjets ?? collect(),
    ])
    @include('PkgRealisationTache::tacheAffectation._show', [
        'channel' => 'affectationProjet.tacheAffectations',
        'modalIdPrefix' => 'affectationProjet-tacheAffectations',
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
    @include('PkgCreationProjet::projet._fields', [
        'channel' => 'groupe.projets',
        'modalIdPrefix' => 'groupe-projets',
        'lockedFields' => ['groupe_id'],
        'editableFields' => [],
        'filieres' => $filieres ?? collect(),
        'groupes' => $groupes ?? collect(),
        'sessionFormations' => $sessionFormations ?? collect(),
        'formateurs' => $formateurs ?? collect(),
    ])
    @include('PkgCreationProjet::projet._show', [
        'channel' => 'groupe.projets',
        'modalIdPrefix' => 'groupe-projets',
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
    @include('PkgFormation::module._fields', [
        'channel' => 'filiere.modules',
        'modalIdPrefix' => 'filiere-modules',
        'lockedFields' => ['filiere_id'],
        'editableFields' => [],
        'filieres' => $filieres ?? collect(),
    ])
    @include('PkgFormation::module._show', [
        'channel' => 'filiere.modules',
        'modalIdPrefix' => 'filiere-modules',
    ])
    @include('PkgCompetences::competence._fields', [
        'channel' => 'module.competences',
        'modalIdPrefix' => 'module-competences',
        'lockedFields' => ['module_id'],
        'editableFields' => [],
        'modules' => $modules ?? collect(),
    ])
    @include('PkgCompetences::competence._show', [
        'channel' => 'module.competences',
        'modalIdPrefix' => 'module-competences',
    ])
    @include('PkgCompetences::microCompetence._fields', [
        'channel' => 'competence.microCompetences',
        'modalIdPrefix' => 'competence-microCompetences',
        'lockedFields' => ['competence_id'],
        'editableFields' => [],
        'competences' => $competences ?? collect(),
    ])
    @include('PkgCompetences::microCompetence._show', [
        'channel' => 'competence.microCompetences',
        'modalIdPrefix' => 'competence-microCompetences',
    ])
    @include('PkgCompetences::uniteApprentissage._fields', [
        'channel' => 'microCompetence.uniteApprentissages',
        'modalIdPrefix' => 'microCompetence-uniteApprentissages',
        'lockedFields' => ['micro_competence_id'],
        'editableFields' => [],
        'microCompetences' => $microCompetences ?? collect(),
    ])
    @include('PkgCompetences::uniteApprentissage._show', [
        'channel' => 'microCompetence.uniteApprentissages',
        'modalIdPrefix' => 'microCompetence-uniteApprentissages',
    ])
    @include('PkgCreationProjet::projet._fields', [
        'channel' => 'filiere.projets',
        'modalIdPrefix' => 'filiere-projets',
        'lockedFields' => ['filiere_id'],
        'editableFields' => [],
        'filieres' => $filieres ?? collect(),
        'groupes' => $groupes ?? collect(),
        'sessionFormations' => $sessionFormations ?? collect(),
        'formateurs' => $formateurs ?? collect(),
    ])
    @include('PkgCreationProjet::projet._show', [
        'channel' => 'filiere.projets',
        'modalIdPrefix' => 'filiere-projets',
    ])
    @include('PkgSessions::sessionFormation._fields', [
        'channel' => 'filiere.sessionFormations',
        'modalIdPrefix' => 'filiere-sessionFormations',
        'lockedFields' => ['filiere_id'],
        'editableFields' => [],
        'filieres' => $filieres ?? collect(),
        'anneeFormations' => $anneeFormations ?? collect(),
    ])
    @include('PkgSessions::sessionFormation._show', [
        'channel' => 'filiere.sessionFormations',
        'modalIdPrefix' => 'filiere-sessionFormations',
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
    @include('PkgSessions::livrableSession._fields', [
        'channel' => 'sessionFormation.livrableSessions',
        'modalIdPrefix' => 'sessionFormation-livrableSessions',
        'lockedFields' => ['session_formation_id'],
        'editableFields' => [],
        'sessionFormations' => $sessionFormations ?? collect(),
        'natureLivrables' => $natureLivrables ?? collect(),
    ])
    @include('PkgSessions::livrableSession._show', [
        'channel' => 'sessionFormation.livrableSessions',
        'modalIdPrefix' => 'sessionFormation-livrableSessions',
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
@endif
@show
@php
    if (isset($__env) && $__env instanceof \Illuminate\View\Factory) {
        (\Closure::bind(function () {
            unset($this->sections['filiere-index']);
        }, $__env, $__env))();
    }
@endphp
