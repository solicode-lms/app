{{-- Gapp v3 --}}

@php
    $isMany = $isMany ?? false;
    $channel = $channel ?? 'user';
    $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
    $modalIdPrefix = $modalIdPrefix ?? $channelSlug;
    $includeModals = $includeModals ?? (!$isMany);
    $lockedFields = $lockedFields ?? [];

    $package = __('PkgAutorisation::PkgAutorisation.name');
    $titre = __('PkgAutorisation::user.singular');
    $userPermissions = $userPermissions ?? ($permissions ?? []);
    $resolvedInlineFields = $inlineFields ?? ['name', 'email'];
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
        'entity' => 'user',
        'channel' => $channel,
        'isMany' => $isMany,
        'syncUrl' => !$isMany,
        'syncFiltersInUrl' => !$isMany,
        'urls' => [
            'index' => route('users.index'),
            'show' => route('users.show', ['user' => ':id']),
            'destroy' => route('users.destroy', ['user' => ':id']),
            'bulkDelete' => route('users.bulkDelete'),
            'fieldMeta' => route('users.field.meta', ['id' => ':id', 'field' => ':field']),
            'patchInline' => route('users.patchInline', ['id' => ':id']),
            'dataCalcul' => route('users.dataCalcul'),
            'updateAttributes' => route('users.updateAttributes'),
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
        'permissions' => $userPermissions,
        'initialPermissionsByItem' => $isMany
            ? ['update' => [], 'delete' => [], 'view' => []]
            : ($permissionsByItem ?? ['update' => [], 'delete' => [], 'view' => []]),
    ];
@endphp

{{-- [START] Compatibilité V1 -> V3 : bloc autonome à supprimer après migration complète de V1 vers V3 --}}
@php
    if (!empty($contextKey) || isset($user_scope)) {
        $v1Scope = $scope ?? ($user_scope ?? []);
        $channel = 'user-' . \Illuminate\Support\Str::slug(str_replace(['.', '_'], '-', $contextKey ?? 'v1'), '-');
        $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
        $modalIdPrefix = $channelSlug;
        $lockedFields = !empty($lockedFields) ? $lockedFields : array_keys($v1Scope);
        if (!empty($v1Scope)) {
            $includeModals = true;
        }
        $editableFields = $editableFields ?? ($user_editableFields ?? []);
        $roles = $roles ?? ($user_relationData['roles'] ?? collect());

        $gridConfig['channel'] = $channel;
        $gridConfig['scope'] = $v1Scope;
        $gridConfig['lockedFields'] = $lockedFields;
        $gridConfig['perPage'] = $users_initialMeta['per_page'] ?? $gridConfig['perPage'];
        $gridConfig['initialData'] = !empty($v1Scope) ? ($users_initialData ?? []) : $gridConfig['initialData'];
        $gridConfig['initialMeta'] = !empty($v1Scope) ? ($users_initialMeta ?? $gridConfig['initialMeta']) : $gridConfig['initialMeta'];
        $gridConfig['initialStats'] = !empty($v1Scope) ? ($users_stats ?? []) : $gridConfig['initialStats'];
        $gridConfig['inlineFields'] = $user_inlineFields ?? $gridConfig['inlineFields'];
        $gridConfig['editableFields'] = $editableFields;
        $gridConfig['viewTypes'] = $user_viewTypes ?? $gridConfig['viewTypes'];
        $gridConfig['viewType'] = $user_viewType ?? $gridConfig['viewType'];
        $gridConfig['permissions'] = $user_permissions ?? $gridConfig['permissions'];
        $gridConfig['initialPermissionsByItem'] = $users_permissionsByItem ?? $gridConfig['initialPermissionsByItem'];
    }
@endphp
{{-- [END] Compatibilité V1 -> V3 --}}

@section('user-index')
<div id="{{ $channelSlug }}-crud" class="crud" x-data='dataGrid(@json($gridConfig))'>
    @if(!$isMany)
        <x-ui.crud-header
            id="{{ $channelSlug }}-crud-header"
            icon="fas fa-user"
            title="{{ $user_title ?? __('PkgAutorisation::user.plural') }}"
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
                    @can('create-user')
                        <a href="{{ route('users.create') }}"
                           @click.prevent="openCreate()"
                           title="{{ __('Core::msg.add') }}"
                           class="aui-btn aui-btn-primary aui-btn-sm">
                            <i class="fas fa-plus"></i>
                            <span>{{ __('Core::msg.add') }}</span>
                        </a>
                    @endcan

                    @if(!$isMany)
                        @canany(['import-user', 'export-user'])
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
                                    @can('export-user')
                                        <a href="{{ route('users.export', ['format' => 'xlsx']) }}"
                                           class="flex items-center gap-2 px-3 py-2 text-xs transition-colors hover:bg-[var(--aui-surface-hover)]"
                                           style="color: var(--aui-text);">
                                            <i class="fas fa-file-excel" style="color: var(--aui-status-success-text);"></i>
                                            <span>{{ __('Exporter') }} (XLSX)</span>
                                        </a>
                                        <a href="{{ route('users.export', ['format' => 'csv']) }}"
                                           class="flex items-center gap-2 px-3 py-2 text-xs transition-colors hover:bg-[var(--aui-surface-hover)]"
                                           style="color: var(--aui-text);">
                                            <i class="fas fa-file-csv" style="color: var(--aui-brand);"></i>
                                            <span>{{ __('Exporter') }} (CSV)</span>
                                        </a>
                                    @endcan
                                    @can('import-user')
                                        <form action="{{ route('users.import') }}"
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
                @if(view()->exists('PkgAutorisation::user.custom._secondary_actions'))
                    @php
                        $secondaryActionsHtml = trim(
                            view(
                                'PkgAutorisation::user.custom._secondary_actions',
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
                @include('PkgAutorisation::user._table', ['isMany' => $isMany, 'channelSlug' => $channelSlug, 'lockedFields' => $lockedFields])
            </div>

            <div x-show="viewType === 'widgets'" x-cloak>
                @include('PkgAutorisation::user._widgets', ['isMany' => $isMany, 'channelSlug' => $channelSlug])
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
                    @can('edit-user')
                        <button type="button" class="aui-btn aui-btn-primary aui-btn-sm" @click="openBulkEdit()">
                            <i class="fas fa-edit"></i>
                            <span>{{ __('Core::msg.edit') }}</span>
                        </button>
                    @endcan
                    @can('destroy-user')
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
    @include('PkgAutorisation::user._fields', [
        'channel' => $channel,
        'modalIdPrefix' => $modalIdPrefix,
        'lockedFields' => $lockedFields,
        'roles' => $roles ?? collect(),
        'editableFields' => $editableFields ?? [],
    ])
    @include('PkgAutorisation::user._show', [
        'channel' => $channel,
        'modalIdPrefix' => $modalIdPrefix,
    ])

    {{-- Modales empilées des sous-CRUD (edit_has_many), déclarées comme modales ActiveUI sœurs de niveau racine --}}
    @include('PkgApprenants::apprenant._fields', [
        'channel' => 'user.apprenants',
        'modalIdPrefix' => 'user-apprenants',
        'lockedFields' => ['user_id'],
        'editableFields' => [],
        'nationalites' => $nationalites ?? collect(),
        'niveauxScolaires' => $niveauxScolaires ?? collect(),
        'equipeProjets' => $equipeProjets ?? collect(),
        'sousGroupes' => $sousGroupes ?? collect(),
        'groupes' => $groupes ?? collect(),
    ])
    @include('PkgApprenants::apprenant._show', [
        'channel' => 'user.apprenants',
        'modalIdPrefix' => 'user-apprenants',
    ])
    @include('PkgApprentissage::realisationCompetence._fields', [
        'channel' => 'apprenant.realisationCompetences',
        'modalIdPrefix' => 'apprenant-realisationCompetences',
        'lockedFields' => ['apprenant_id'],
        'editableFields' => [],
        'competences' => $competences ?? collect(),
        'realisationModules' => $realisationModules ?? collect(),
        'etatRealisationCompetences' => $etatRealisationCompetences ?? collect(),
    ])
    @include('PkgApprentissage::realisationCompetence._show', [
        'channel' => 'apprenant.realisationCompetences',
        'modalIdPrefix' => 'apprenant-realisationCompetences',
    ])
    @include('PkgApprentissage::realisationMicroCompetence._fields', [
        'channel' => 'apprenant.realisationMicroCompetences',
        'modalIdPrefix' => 'apprenant-realisationMicroCompetences',
        'lockedFields' => ['apprenant_id'],
        'editableFields' => [],
        'microCompetences' => $microCompetences ?? collect(),
        'etatRealisationMicroCompetences' => $etatRealisationMicroCompetences ?? collect(),
        'realisationCompetences' => $realisationCompetences ?? collect(),
    ])
    @include('PkgApprentissage::realisationMicroCompetence._show', [
        'channel' => 'apprenant.realisationMicroCompetences',
        'modalIdPrefix' => 'apprenant-realisationMicroCompetences',
    ])
    @include('PkgAbsences::presence._fields', [
        'channel' => 'apprenant.presences',
        'modalIdPrefix' => 'apprenant-presences',
        'lockedFields' => ['apprenant_id'],
        'editableFields' => [],
        'seanceFormations' => $seanceFormations ?? collect(),
    ])
    @include('PkgAbsences::presence._show', [
        'channel' => 'apprenant.presences',
        'modalIdPrefix' => 'apprenant-presences',
    ])
    @include('PkgApprentissage::realisationModule._fields', [
        'channel' => 'apprenant.realisationModules',
        'modalIdPrefix' => 'apprenant-realisationModules',
        'lockedFields' => ['apprenant_id'],
        'editableFields' => [],
        'modules' => $modules ?? collect(),
        'etatRealisationModules' => $etatRealisationModules ?? collect(),
    ])
    @include('PkgApprentissage::realisationModule._show', [
        'channel' => 'apprenant.realisationModules',
        'modalIdPrefix' => 'apprenant-realisationModules',
    ])
    @include('PkgQcm::realisationQcm._fields', [
        'channel' => 'apprenant.realisationQcms',
        'modalIdPrefix' => 'apprenant-realisationQcms',
        'lockedFields' => ['apprenant_id'],
        'editableFields' => [],
        'affectationQcmProjets' => $affectationQcmProjets ?? collect(),
        'qcms' => $qcms ?? collect(),
        'etatRealisationQcms' => $etatRealisationQcms ?? collect(),
    ])
    @include('PkgQcm::realisationQcm._show', [
        'channel' => 'apprenant.realisationQcms',
        'modalIdPrefix' => 'apprenant-realisationQcms',
    ])
    @include('PkgFormation::formateur._fields', [
        'channel' => 'user.formateurs',
        'modalIdPrefix' => 'user-formateurs',
        'lockedFields' => ['user_id'],
        'editableFields' => [],
        'specialites' => $specialites ?? collect(),
        'groupes' => $groupes ?? collect(),
    ])
    @include('PkgFormation::formateur._show', [
        'channel' => 'user.formateurs',
        'modalIdPrefix' => 'user-formateurs',
    ])
    @include('PkgCompetences::chapitre._fields', [
        'channel' => 'formateur.chapitres',
        'modalIdPrefix' => 'formateur-chapitres',
        'lockedFields' => ['formateur_id'],
        'editableFields' => [],
        'uniteApprentissages' => $uniteApprentissages ?? collect(),
    ])
    @include('PkgCompetences::chapitre._show', [
        'channel' => 'formateur.chapitres',
        'modalIdPrefix' => 'formateur-chapitres',
    ])
    @include('PkgRealisationTache::etatRealisationTache._fields', [
        'channel' => 'formateur.etatRealisationTaches',
        'modalIdPrefix' => 'formateur-etatRealisationTaches',
        'lockedFields' => ['formateur_id'],
        'editableFields' => [],
        'workflowTaches' => $workflowTaches ?? collect(),
        'sysColors' => $sysColors ?? collect(),
    ])
    @include('PkgRealisationTache::etatRealisationTache._show', [
        'channel' => 'formateur.etatRealisationTaches',
        'modalIdPrefix' => 'formateur-etatRealisationTaches',
    ])
    @include('PkgAbsences::emploiTemp._fields', [
        'channel' => 'formateur.emploiTemps',
        'modalIdPrefix' => 'formateur-emploiTemps',
        'lockedFields' => ['formateur_id'],
        'editableFields' => [],
        'anneeFormations' => $anneeFormations ?? collect(),
    ])
    @include('PkgAbsences::emploiTemp._show', [
        'channel' => 'formateur.emploiTemps',
        'modalIdPrefix' => 'formateur-emploiTemps',
    ])
    @include('PkgQcm::qcm._fields', [
        'channel' => 'formateur.qcms',
        'modalIdPrefix' => 'formateur-qcms',
        'lockedFields' => ['formateur_id'],
        'editableFields' => [],
    ])
    @include('PkgQcm::qcm._show', [
        'channel' => 'formateur.qcms',
        'modalIdPrefix' => 'formateur-qcms',
    ])
    @include('PkgTableauBord::suiviAccompagnement._fields', [
        'channel' => 'formateur.suiviAccompagnements',
        'modalIdPrefix' => 'formateur-suiviAccompagnements',
        'lockedFields' => ['formateur_id'],
        'editableFields' => [],
        'realisationTaches' => $realisationTaches ?? collect(),
    ])
    @include('PkgTableauBord::suiviAccompagnement._show', [
        'channel' => 'formateur.suiviAccompagnements',
        'modalIdPrefix' => 'formateur-suiviAccompagnements',
    ])
    @include('PkgTableauBord::bordereauxOfficiel._fields', [
        'channel' => 'user.bordereauxOfficiels',
        'modalIdPrefix' => 'user-bordereauxOfficiels',
        'lockedFields' => ['genere_par_user_id'],
        'editableFields' => [],
        'modules' => $modules ?? collect(),
        'groupes' => $groupes ?? collect(),
        'anneeFormations' => $anneeFormations ?? collect(),
    ])
    @include('PkgTableauBord::bordereauxOfficiel._show', [
        'channel' => 'user.bordereauxOfficiels',
        'modalIdPrefix' => 'user-bordereauxOfficiels',
    ])
    @include('PkgEvaluateurs::evaluateur._fields', [
        'channel' => 'user.evaluateurs',
        'modalIdPrefix' => 'user-evaluateurs',
        'lockedFields' => ['user_id'],
        'editableFields' => [],
        'affectationProjets' => $affectationProjets ?? collect(),
    ])
    @include('PkgEvaluateurs::evaluateur._show', [
        'channel' => 'user.evaluateurs',
        'modalIdPrefix' => 'user-evaluateurs',
    ])
    @include('PkgEvaluateurs::evaluationRealisationProjet._fields', [
        'channel' => 'evaluateur.evaluationRealisationProjets',
        'modalIdPrefix' => 'evaluateur-evaluationRealisationProjets',
        'lockedFields' => ['evaluateur_id'],
        'editableFields' => [],
        'realisationProjets' => $realisationProjets ?? collect(),
        'etatEvaluationProjets' => $etatEvaluationProjets ?? collect(),
    ])
    @include('PkgEvaluateurs::evaluationRealisationProjet._show', [
        'channel' => 'evaluateur.evaluationRealisationProjets',
        'modalIdPrefix' => 'evaluateur-evaluationRealisationProjets',
    ])
    @include('PkgAutorisation::profile._fields', [
        'channel' => 'user.profiles',
        'modalIdPrefix' => 'user-profiles',
        'lockedFields' => ['user_id'],
        'editableFields' => [],
    ])
    @include('PkgAutorisation::profile._show', [
        'channel' => 'user.profiles',
        'modalIdPrefix' => 'user-profiles',
    ])
    @include('PkgNotification::notification._fields', [
        'channel' => 'user.notifications',
        'modalIdPrefix' => 'user-notifications',
        'lockedFields' => ['user_id'],
        'editableFields' => [],
    ])
    @include('PkgNotification::notification._show', [
        'channel' => 'user.notifications',
        'modalIdPrefix' => 'user-notifications',
    ])
@endif
@show
@php
    if (isset($__env) && $__env instanceof \Illuminate\View\Factory) {
        (\Closure::bind(function () {
            unset($this->sections['user-index']);
        }, $__env, $__env))();
    }
@endphp
