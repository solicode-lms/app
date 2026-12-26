{{-- Gapp v3 --}}

@php
    $isMany = $isMany ?? false;
    $channel = $channel ?? 'sysColor';
    $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
    $modalIdPrefix = $modalIdPrefix ?? $channelSlug;
    $includeModals = $includeModals ?? (!$isMany);
    $lockedFields = $lockedFields ?? [];

    $package = __('Core::Core.name');
    $titre = __('Core::sysColor.singular');
    $sysColorPermissions = $sysColorPermissions ?? ($permissions ?? []);
    $resolvedInlineFields = $inlineFields ?? ['name', 'hex'];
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
        'entity' => 'sysColor',
        'channel' => $channel,
        'isMany' => $isMany,
        'syncUrl' => !$isMany,
        'syncFiltersInUrl' => !$isMany,
        'urls' => [
            'index' => route('sysColors.index'),
            'show' => route('sysColors.show', ['sysColor' => ':id']),
            'destroy' => route('sysColors.destroy', ['sysColor' => ':id']),
            'bulkDelete' => route('sysColors.bulkDelete'),
            'fieldMeta' => route('sysColors.field.meta', ['id' => ':id', 'field' => ':field']),
            'patchInline' => route('sysColors.patchInline', ['id' => ':id']),
            'dataCalcul' => route('sysColors.dataCalcul'),
            'updateAttributes' => route('sysColors.updateAttributes'),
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
        'permissions' => $sysColorPermissions,
        'initialPermissionsByItem' => $isMany
            ? ['update' => [], 'delete' => [], 'view' => []]
            : ($permissionsByItem ?? ['update' => [], 'delete' => [], 'view' => []]),
    ];
@endphp

{{-- [START] Compatibilité V1 -> V3 : bloc autonome à supprimer après migration complète de V1 vers V3 --}}
@php
    if (!empty($contextKey) || isset($sysColor_scope)) {
        $v1Scope = $scope ?? ($sysColor_scope ?? []);
        $channel = 'sysColor-' . \Illuminate\Support\Str::slug(str_replace(['.', '_'], '-', $contextKey ?? 'v1'), '-');
        $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
        $modalIdPrefix = $channelSlug;
        $lockedFields = !empty($lockedFields) ? $lockedFields : array_keys($v1Scope);
        if (!empty($v1Scope)) {
            $includeModals = true;
        }
        $editableFields = $editableFields ?? ($sysColor_editableFields ?? []);

        $gridConfig['channel'] = $channel;
        $gridConfig['scope'] = $v1Scope;
        $gridConfig['lockedFields'] = $lockedFields;
        $gridConfig['perPage'] = $sysColors_initialMeta['per_page'] ?? $gridConfig['perPage'];
        $gridConfig['initialData'] = !empty($v1Scope) ? ($sysColors_initialData ?? []) : $gridConfig['initialData'];
        $gridConfig['initialMeta'] = !empty($v1Scope) ? ($sysColors_initialMeta ?? $gridConfig['initialMeta']) : $gridConfig['initialMeta'];
        $gridConfig['initialStats'] = !empty($v1Scope) ? ($sysColors_stats ?? []) : $gridConfig['initialStats'];
        $gridConfig['inlineFields'] = $sysColor_inlineFields ?? $gridConfig['inlineFields'];
        $gridConfig['editableFields'] = $editableFields;
        $gridConfig['viewTypes'] = $sysColor_viewTypes ?? $gridConfig['viewTypes'];
        $gridConfig['viewType'] = $sysColor_viewType ?? $gridConfig['viewType'];
        $gridConfig['permissions'] = $sysColor_permissions ?? $gridConfig['permissions'];
        $gridConfig['initialPermissionsByItem'] = $sysColors_permissionsByItem ?? $gridConfig['initialPermissionsByItem'];
    }
@endphp
{{-- [END] Compatibilité V1 -> V3 --}}

@section('sysColor-index')
<div id="{{ $channelSlug }}-crud" class="crud" x-data='dataGrid(@json($gridConfig))'>
    @if(!$isMany)
        <x-ui.crud-header
            id="{{ $channelSlug }}-crud-header"
            icon="fas fa-palette"
            title="{{ $sysColor_title ?? __('Core::sysColor.plural') }}"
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
                    @can('create-sysColor')
                        <a href="{{ route('sysColors.create') }}"
                           @click.prevent="openCreate()"
                           title="{{ __('Core::msg.add') }}"
                           class="aui-btn aui-btn-primary aui-btn-sm">
                            <i class="fas fa-plus"></i>
                            <span>{{ __('Core::msg.add') }}</span>
                        </a>
                    @endcan

                    @if(!$isMany)
                        @canany(['import-sysColor', 'export-sysColor'])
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
                                    @can('export-sysColor')
                                        <a href="{{ route('sysColors.export', ['format' => 'xlsx']) }}"
                                           class="flex items-center gap-2 px-3 py-2 text-xs transition-colors hover:bg-[var(--aui-surface-hover)]"
                                           style="color: var(--aui-text);">
                                            <i class="fas fa-file-excel" style="color: var(--aui-status-success-text);"></i>
                                            <span>{{ __('Exporter') }} (XLSX)</span>
                                        </a>
                                        <a href="{{ route('sysColors.export', ['format' => 'csv']) }}"
                                           class="flex items-center gap-2 px-3 py-2 text-xs transition-colors hover:bg-[var(--aui-surface-hover)]"
                                           style="color: var(--aui-text);">
                                            <i class="fas fa-file-csv" style="color: var(--aui-brand);"></i>
                                            <span>{{ __('Exporter') }} (CSV)</span>
                                        </a>
                                    @endcan
                                    @can('import-sysColor')
                                        <form action="{{ route('sysColors.import') }}"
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
                @include('Core::sysColor._table', ['isMany' => $isMany, 'channelSlug' => $channelSlug])
            </div>

            <div x-show="viewType === 'widgets'" x-cloak>
                @include('Core::sysColor._widgets', ['isMany' => $isMany, 'channelSlug' => $channelSlug])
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
                    @can('edit-sysColor')
                        <button type="button" class="aui-btn aui-btn-primary aui-btn-sm" @click="openBulkEdit()">
                            <i class="fas fa-edit"></i>
                            <span>{{ __('Core::msg.edit') }}</span>
                        </button>
                    @endcan
                    @can('destroy-sysColor')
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
    @include('Core::sysColor._fields', [
        'channel' => $channel,
        'modalIdPrefix' => $modalIdPrefix,
        'lockedFields' => $lockedFields,
        'editableFields' => $editableFields ?? [],
    ])
    @include('Core::sysColor._show', [
        'channel' => $channel,
        'modalIdPrefix' => $modalIdPrefix,
    ])

    {{-- Modales empilées des sous-CRUD (edit_has_many), déclarées comme modales ActiveUI sœurs de niveau racine --}}
    @include('PkgCreationProjet::equipeProjet._fields', [
        'channel' => 'sysColor.equipeProjets',
        'modalIdPrefix' => 'sysColor-equipeProjets',
        'lockedFields' => ['sys_color_id'],
        'editableFields' => [],
        'sysColors' => $sysColors ?? collect(),
        'projets' => $projets ?? collect(),
        'apprenants' => $apprenants ?? collect(),
    ])
    @include('PkgCreationProjet::equipeProjet._show', [
        'channel' => 'sysColor.equipeProjets',
        'modalIdPrefix' => 'sysColor-equipeProjets',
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
    @include('PkgRealisationTache::etatRealisationTache._fields', [
        'channel' => 'sysColor.etatRealisationTaches',
        'modalIdPrefix' => 'sysColor-etatRealisationTaches',
        'lockedFields' => ['sys_color_id'],
        'editableFields' => [],
        'workflowTaches' => $workflowTaches ?? collect(),
        'sysColors' => $sysColors ?? collect(),
        'formateurs' => $formateurs ?? collect(),
    ])
    @include('PkgRealisationTache::etatRealisationTache._show', [
        'channel' => 'sysColor.etatRealisationTaches',
        'modalIdPrefix' => 'sysColor-etatRealisationTaches',
    ])
    @include('PkgAbsences::presenceTacheAbsence._fields', [
        'channel' => 'etatRealisationTache.presenceTacheAbsences',
        'modalIdPrefix' => 'etatRealisationTache-presenceTacheAbsences',
        'lockedFields' => ['ancien_etat_realisation_tache_id'],
        'editableFields' => [],
        'presences' => $presences ?? collect(),
        'realisationTaches' => $realisationTaches ?? collect(),
        'ancienEtatRealisationTaches' => $ancienEtatRealisationTaches ?? collect(),
    ])
    @include('PkgAbsences::presenceTacheAbsence._show', [
        'channel' => 'etatRealisationTache.presenceTacheAbsences',
        'modalIdPrefix' => 'etatRealisationTache-presenceTacheAbsences',
    ])
    @include('PkgWidgets::widget._fields', [
        'channel' => 'sysColor.widgets',
        'modalIdPrefix' => 'sysColor-widgets',
        'lockedFields' => ['sys_color_id'],
        'editableFields' => [],
        'sysColors' => $sysColors ?? collect(),
        'roles' => $roles ?? collect(),
    ])
    @include('PkgWidgets::widget._show', [
        'channel' => 'sysColor.widgets',
        'modalIdPrefix' => 'sysColor-widgets',
    ])
    @include('PkgRealisationTache::workflowTache._fields', [
        'channel' => 'sysColor.workflowTaches',
        'modalIdPrefix' => 'sysColor-workflowTaches',
        'lockedFields' => ['sys_color_id'],
        'editableFields' => [],
        'sysColors' => $sysColors ?? collect(),
    ])
    @include('PkgRealisationTache::workflowTache._show', [
        'channel' => 'sysColor.workflowTaches',
        'modalIdPrefix' => 'sysColor-workflowTaches',
    ])
    @include('PkgRealisationTache::etatRealisationTache._fields', [
        'channel' => 'workflowTache.etatRealisationTaches',
        'modalIdPrefix' => 'workflowTache-etatRealisationTaches',
        'lockedFields' => ['workflow_tache_id'],
        'editableFields' => [],
        'workflowTaches' => $workflowTaches ?? collect(),
        'sysColors' => $sysColors ?? collect(),
        'formateurs' => $formateurs ?? collect(),
    ])
    @include('PkgRealisationTache::etatRealisationTache._show', [
        'channel' => 'workflowTache.etatRealisationTaches',
        'modalIdPrefix' => 'workflowTache-etatRealisationTaches',
    ])
@endif
@show
@php
    if (isset($__env) && $__env instanceof \Illuminate\View\Factory) {
        (\Closure::bind(function () {
            unset($this->sections['sysColor-index']);
        }, $__env, $__env))();
    }
@endphp
