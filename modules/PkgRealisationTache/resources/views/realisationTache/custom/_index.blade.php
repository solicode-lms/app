@extends('PkgRealisationTache::realisationTache._index')

@if(!($isMany ?? false))
@section('topbar_title')
    <nav class="flex min-w-0 items-center gap-1.5 text-sm" aria-label="{{ __('Fil d’Ariane') }}" data-aui-topbar-breadcrumb>
        <span class="truncate" style="color: var(--aui-text-muted);">{{ __('PkgRealisationTache::PkgRealisationTache.name') }}</span>
        <span class="text-xs opacity-50" style="color: var(--aui-text-muted);">/</span>
        <span class="truncate font-semibold" style="color: var(--aui-text);">{{ $realisationTache_title ?? __('PkgRealisationTache::realisationTache.plural') }}</span>
    </nav>
@endsection
@endif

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
    $resolvedEtatsByFormateur = $etatsByFormateurAndWorkflow
        ?? app(\Modules\PkgRealisationTache\Services\RealisationTacheService::class)->loadEtatsByFormateurAndWorkflow();
    $resolvedEtatsByFormateurList = $etatsByFormateur
        ?? app(\Modules\PkgRealisationTache\Services\RealisationTacheService::class)->loadEtatsByFormateur();
    $resolvedAffectationFormateurMap = $affectationFormateurMap
        ?? app(\Modules\PkgRealisationTache\Services\RealisationTacheService::class)->getAffectationFormateurMap();
    $resolvedDefaultFilterFormateurId = array_key_exists('defaultFilterFormateurId', get_defined_vars())
        ? $defaultFilterFormateurId
        : app(\Modules\PkgRealisationTache\Services\RealisationTacheService::class)->resolveDefaultFilterFormateurId();
    $resolvedTachesMeta = $tachesMeta ?? [];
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
                \Modules\PkgAutorisation\Models\Role::RESPONSABLE_FORMATION_ROLE,
                'root',
                \Modules\PkgAutorisation\Models\Role::EVALUATEUR_ROLE,
            ]));
    $resolvedKanbanFallbackViewType = $kanbanFallbackViewType
        ?? (($authUser
            && $activeRoleService->hasActiveUiRole($authUser, \Modules\PkgAutorisation\Models\Role::EVALUATEUR_ROLE)
            && !$activeRoleService->hasActiveUiRole($authUser, [
                \Modules\PkgAutorisation\Models\Role::FORMATEUR_ROLE,
                \Modules\PkgAutorisation\Models\Role::ADMIN_FORMATEUR_ROLE,
                \Modules\PkgAutorisation\Models\Role::RESPONSABLE_FORMATION_ROLE,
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

    $etatFilterEntry = collect($filters ?? [])->firstWhere('field', 'etat_realisation_tache_id');
    $initialEtatModeIsFormateur = is_array($etatFilterEntry)
        ? empty($etatFilterEntry['hidden'])
        : ($resolvedDefaultFilterFormateurId !== null);

    $stateFilterSyncConfig = [
        'etatsByFormateur' => $resolvedEtatsByFormateurList,
        'affectationFormateurMap' => $resolvedAffectationFormateurMap,
        'tachesMeta' => $resolvedTachesMeta,
        'defaultFormateurId' => $resolvedDefaultFilterFormateurId,
        'initialEtatModeIsFormateur' => $initialEtatModeIsFormateur,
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
                'RealisationProjet.Apprenant_id' => '',
                'RealisationProjet.Affectation_projet_id' => '',
                'realisation_projet_id' => '',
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
        'filterChipLabels' => [
            'RealisationProjet.AffectationProjet.Groupe.Filiere_id' => __('Filière'),
            'RealisationProjet.AffectationProjet.Groupe_id' => __('Groupe'),
            'RealisationProjet.Affectation_projet_id' => __('Projet'),
            'realisation_projet_id' => __('Projet'),
            'tache.equipe_projet_id' => __('Équipe'),
            'etat_realisation_tache_id' => __('Statut'),
            'etatRealisationTache.WorkflowTache.Code' => __('Statut'),
            'RealisationProjet.Apprenant_id' => __('Apprenant'),
            'tache_id' => __('Tâche'),
        ],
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
    $filterLayoutConfig = [
        'layout' => 'inline',
        'search_size' => 'md',
        'default_size' => 'md',
        'show_reset' => true,
        'show_active_chips' => true,
        'sizes' => [
            'RealisationProjet.AffectationProjet.Groupe.Filiere_id' => 'sm',
            'RealisationProjet.AffectationProjet.Groupe_id' => 'sm',
            'RealisationProjet.Affectation_projet_id' => 'lg',
            'tache.equipe_projet_id' => 'sm',
            'etat_realisation_tache_id' => 'sm',
            'etatRealisationTache.WorkflowTache.Code' => 'sm',
            'RealisationProjet.Apprenant_id' => 'md',
            'tache_id' => 'md',
        ],
        'allowed_sizes' => ['xs', 'sm', 'md', 'lg', 'xl', 'auto'],
    ];
    $visibleFilterCount = collect($resolvedFilters)->filter(fn ($f) => empty($f['hidden']))->count();
    $autoFilterDefaultSize = $visibleFilterCount <= 2 ? 'lg' : ($visibleFilterCount <= 4 ? 'md' : 'sm');
@endphp

<div id="{{ $channelSlug }}-crud"
     class="crud"
     x-data='dataGrid(@json($gridConfig))'
     x-init='initRealisationTacheKanbanGuard($data, @json($kanbanGuardConfig)); initRealisationTacheStateFilterSync($data, @json($stateFilterSyncConfig))'>
    @if(!$isMany)
        {{-- En-tête unifié en 1 ligne (Titre + Total + Sélecteurs rapides stats à gauche · Vues + Exporter + Ajouter à droite) --}}
        <div id="{{ $channelSlug }}-crud-header"
             data-aui-unified-header
             class="mb-4 flex flex-wrap items-center justify-between gap-3">
            <div class="flex min-w-0 flex-wrap items-center gap-2.5">
                <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg border text-sm"
                     style="background-color: var(--aui-brand-soft); border-color: var(--aui-brand-soft-border); color: var(--aui-brand-soft-text);">
                    <i class="fas fa-laptop-code"></i>
                </div>
                <div class="flex min-w-0 items-center gap-2">
                    <h1 class="truncate text-lg font-semibold tracking-tight" style="color: var(--aui-text);">
                        {{ $realisationTache_title ?? __('PkgRealisationTache::realisationTache.plural') }}
                    </h1>
                    <span class="aui-badge aui-badge-neutral aui-tabular text-xs font-semibold"
                          data-aui-header-total
                          x-text="meta.total ?? 0"></span>
                </div>
                <div class="flex min-w-0 flex-wrap items-center" data-aui-header-stats>
                    <x-ui.crud-stats
                        :show-icon="false"
                        :show-total-fallback="false"
                        :show-filter-reset="false"
                        :show-pin="false"
                    />
                </div>
            </div>

            <div class="flex shrink-0 flex-wrap items-center gap-2 crud-action">
                <template x-if="viewTypes.length > 1">
                    <div class="aui-segmented" role="group" aria-label="{{ __('Modes d’affichage') }}">
                        <template x-for="vt in viewTypes" :key="vt.type">
                            <button type="button"
                                    class="aui-segmented-btn"
                                    :class="{
                                        'is-active': viewType === vt.type,
                                        'opacity-45 cursor-not-allowed': vt.type === 'kanban' && !(typeof canUseKanban === 'function' ? canUseKanban() : true)
                                    }"
                                    :disabled="vt.type === 'kanban' && !(typeof canUseKanban === 'function' ? canUseKanban() : true)"
                                    :aria-pressed="viewType === vt.type ? 'true' : 'false'"
                                    :title="vt.type === 'kanban' && !(typeof canUseKanban === 'function' ? canUseKanban() : true) ? '{{ __('Sélectionnez une tâche ou un apprenant dans les filtres pour activer le Kanban') }}' : vt.label"
                                    :aria-label="vt.type === 'kanban' && !(typeof canUseKanban === 'function' ? canUseKanban() : true) ? '{{ __('Sélectionnez une tâche ou un apprenant dans les filtres pour activer le Kanban') }}' : vt.label"
                                    @click="setViewType(vt.type)">
                                <i :class="vt.icon"></i>
                                <span class="hidden sm:inline" x-text="vt.label.replace(/^Vue\s+/i, '')"></span>
                            </button>
                        </template>
                    </div>
                </template>

                @canany(['import-realisationTache', 'export-realisationTache'])
                    <div class="relative" x-data="{ open: false }" @click.outside="open = false">
                        <button type="button"
                                id="{{ $channelSlug }}-exportDropdown"
                                class="aui-btn aui-btn-secondary aui-btn-sm"
                                @click="open = !open"
                                :aria-expanded="open ? 'true' : 'false'"
                                title="{{ __('Importer / Exporter') }}">
                            <i class="fas fa-download text-xs"></i>
                            <span class="hidden sm:inline">{{ __('Exporter') }}</span>
                            <i class="fas fa-chevron-down text-[10px] opacity-70"></i>
                        </button>
                        <div x-show="open"
                             x-cloak
                             x-transition.opacity.duration.120ms
                             class="absolute right-0 z-30 mt-1.5 w-48 overflow-hidden rounded-lg border py-1"
                             style="background-color: var(--aui-surface); border-color: var(--aui-border-strong); box-shadow: var(--aui-shadow-md);">
                            @can('export-realisationTache')
                                <a href="{{ route('realisationTaches.export', ['format' => 'xlsx']) }}"
                                   class="flex items-center gap-2 px-3 py-2 text-xs transition-colors hover:bg-[var(--aui-surface-hover)]"
                                   style="color: var(--aui-text);">
                                    <i class="fas fa-file-excel" style="color: var(--aui-status-success-text);"></i>
                                    <span>{{ __('Exporter') }} (XLSX)</span>
                                </a>
                                <a href="{{ route('realisationTaches.export', ['format' => 'csv']) }}"
                                   class="flex items-center gap-2 px-3 py-2 text-xs transition-colors hover:bg-[var(--aui-surface-hover)]"
                                   style="color: var(--aui-text);">
                                    <i class="fas fa-file-csv" style="color: var(--aui-brand);"></i>
                                    <span>{{ __('Exporter') }} (CSV)</span>
                                </a>
                            @endcan
                            @can('import-realisationTache')
                                <form action="{{ route('realisationTaches.import') }}"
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

                @can('create-realisationTache')
                    <a href="{{ route('realisationTaches.create') }}"
                       @click.prevent="openCreate()"
                       title="{{ __('Core::msg.add') }}"
                       class="aui-btn aui-btn-primary aui-btn-sm">
                        <i class="fas fa-plus"></i>
                        <span>{{ __('Core::msg.add') }}</span>
                    </a>
                @endcan
            </div>
        </div>
    @endif

    <section id="{{ $channelSlug }}-crud-table" class="{{ $isMany ? '' : 'crud-table' }}">
        <div class="aui-card {{ $isMany ? 'shadow-none' : '' }}" id="{{ $channelSlug }}-card-crud">
            @if($isMany)
                <div class="aui-card-header flex-wrap">
                    <div class="min-w-0 flex-1">
                        <x-ui.crud-stats
                            :show-filter-reset="false"
                            :show-pin="false"
                        />
                    </div>
                    <div class="flex shrink-0 flex-wrap items-center gap-2 crud-action">
                        @can('create-realisationTache')
                            <a href="{{ route('realisationTaches.create') }}"
                               @click.prevent="openCreate()"
                               title="{{ __('Core::msg.add') }}"
                               class="aui-btn aui-btn-primary aui-btn-sm">
                                <i class="fas fa-plus"></i>
                                <span>{{ __('Core::msg.add') }}</span>
                            </a>
                        @endcan
                    </div>
                </div>
            @endif

            {{-- Barre de recherche & filtres Gapp Native (entity.filters) --}}
            <div class="border-b px-4 py-3" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                <div class="aui-filter-bar aui-filter-bar-{{ $filterLayoutConfig['layout'] }}"
                     data-gapp-filter-layout="{{ $filterLayoutConfig['layout'] }}">
                    <div class="aui-filter-item aui-filter-search aui-filter-size-{{ $filterLayoutConfig['search_size'] }}">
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
                                placeholder="{{ __('Rechercher une tâche...') }}"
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
                            $isHiddenFilter = !empty($filter['hidden']);
                            $placeholder = $filter['placeholder'] ?? ($filter['label'] ?? ucfirst($fieldKey));
                            $hasColorOptions = in_array($fieldKey, ['etat_realisation_tache_id', 'etatRealisationTache.WorkflowTache.Code'], true)
                                || collect($filter['options'] ?? [])->contains(fn ($opt) => !empty($opt['color']));
                            $selectId = 'filter_' . str_replace('.', '_', $fieldKey);
                            $currentFilterVal = (string) ($initialFilterValues[$fieldKey] ?? request()->input("filters.{$fieldKey}", request()->query($fieldKey, '')));
                            $candidateSize = strtolower((string) ($filterLayoutConfig['sizes'][$fieldKey] ?? ($filter['size'] ?? ($filterLayoutConfig['default_size'] ?: $autoFilterDefaultSize))));
                            $resolvedFilterSize = in_array($candidateSize, $filterLayoutConfig['allowed_sizes'], true)
                                ? $candidateSize
                                : $autoFilterDefaultSize;
                            $chipLabel = $gridConfig['filterChipLabels'][$fieldKey] ?? $placeholder;
                        @endphp
                        <div class="aui-filter-item aui-filter-size-{{ $resolvedFilterSize }}{{ $isHiddenFilter ? ' hidden' : '' }}"
                             data-gapp-filter-container="{{ $fieldKey }}"
                             data-gapp-filter-size="{{ $resolvedFilterSize }}">
                            <select id="{{ $selectId }}"
                                    class="aui-select aui-select-sm select2{{ $hasColorOptions ? ' select2Color' : '' }}"
                                    data-gapp-filter="{{ $fieldKey }}"
                                    data-placeholder="{{ $placeholder }}"
                                    data-chip-label="{{ $chipLabel }}"
                                    @if(!empty($filter['targetDynamicDropdown']))
                                        data-target-dropdown="{{ $filter['targetDynamicDropdown'] }}"
                                        data-target-api-url="{{ $filter['targetDynamicDropdownApiUrl'] ?? '' }}"
                                        data-target-filter="{{ $filter['targetDynamicDropdownFilter'] ?? $fieldKey }}"
                                    @endif>
                                <option value=""></option>
                                @foreach(($filter['options'] ?? []) as $opt)
                                    <option value="{{ $opt['id'] }}"@if(!empty($opt['color'])) data-color="{{ $opt['color'] }}"@endif @if(!$isMany && $currentFilterVal !== '' && $currentFilterVal === (string) $opt['id'])selected @endif>{{ $opt['label'] }}</option>
                                @endforeach
                            </select>
                        </div>
                    @endforeach

                    @if($filterLayoutConfig['show_reset'])
                        <div class="aui-filter-reset">
                            <button type="button"
                                    data-aui-filter-reset-btn
                                    class="aui-btn aui-btn-secondary aui-btn-icon-sm aui-tooltip aui-tooltip-end"
                                    :disabled="!hasActiveFilters && !(search && search.length > 0)"
                                    @click="resetFilters()"
                                    data-aui-tooltip="{{ __('Réinitialiser les filtres') }}"
                                    aria-label="{{ __('Réinitialiser les filtres') }}">
                                <i class="fas fa-undo text-xs"></i>
                            </button>
                        </div>
                    @endif
                </div>

                @if($filterLayoutConfig['show_active_chips'] && !$isMany)
                    <div class="mt-2.5 flex flex-wrap items-center justify-between gap-2 border-t pt-2.5"
                         style="border-color: var(--aui-border);"
                         data-gapp-active-chips
                         x-show="activeFilterChips.length > 0"
                         x-cloak>
                        <div class="flex flex-wrap items-center gap-1.5">
                            <template x-for="chip in activeFilterChips" :key="chip.key">
                                <span class="aui-filter-chip">
                                    <span class="aui-filter-chip-label" x-text="chip.label + ' :'"></span>
                                    <strong class="aui-filter-chip-value" x-text="chip.valueLabel"></strong>
                                    <button type="button"
                                            class="aui-filter-chip-remove"
                                            @click="removeFilterChip(chip.key)"
                                            :aria-label="'{{ __('Retirer le filtre') }} ' + chip.label"
                                            title="{{ __('Retirer ce filtre') }}">
                                        <i class="fas fa-times"></i>
                                    </button>
                                </span>
                            </template>
                            <span class="ml-1 text-xs aui-tabular" style="color: var(--aui-text-muted);">
                                <strong style="color: var(--aui-text-secondary);" x-text="meta.total ?? 0"></strong>
                                <span>{{ __('résultat(s) trouvé(s)') }}</span>
                            </span>
                        </div>
                    </div>
                @endif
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

                <div x-show="viewType === 'widgets'" x-cloak>
                    @include('PkgRealisationTache::realisationTache._widgets', ['isMany' => $isMany, 'channelSlug' => $channelSlug])
                </div>
            @endif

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
                    @can('edit-realisationTache')
                        <button type="button" class="aui-btn aui-btn-primary aui-btn-sm" @click="openBulkEdit()">
                            <i class="fas fa-edit"></i>
                            <span>{{ __('Core::msg.edit') }}</span>
                        </button>
                    @endcan
                    @can('destroy-realisationTache')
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

    {{-- Modale Livrables (ActiveUI, niveau racine) --}}
    @php
        $rtLivrablesModalConfig = [
            'channel' => $channel,
            'channelSlug' => $channelSlug,
            'livrablesChannel' => 'realisationTache.livrablesRealisations',
            'destroyUrl' => route('livrablesRealisations.destroy', ['livrablesRealisation' => ':id']),
            'permissions' => [
                'create' => (bool) (($livrablesRealisationPermissions['create'] ?? null) ?? ($realisationTachePermissions['createLivrablesRealisation'] ?? false)),
                'edit' => (bool) (($livrablesRealisationPermissions['edit'] ?? null) ?? ($realisationTachePermissions['editLivrablesRealisation'] ?? false)),
                'destroy' => (bool) (($livrablesRealisationPermissions['destroy'] ?? null) ?? ($realisationTachePermissions['destroyLivrablesRealisation'] ?? false)),
            ],
        ];
    @endphp
    <x-ui.modal
        id="{{ $channelSlug }}-livrables-modal"
        name="{{ $channelSlug }}-livrables"
        :title="__('Livrables de la tâche')"
        size="lg"
        :flush="true"
    >
        <div x-data='realisationTacheLivrablesModal(@json($rtLivrablesModalConfig))' x-cloak class="flex min-h-0 flex-1 flex-col">
            <div data-aui-modal-body class="flex-1 space-y-4 overflow-y-auto p-5">
                <div class="rounded-lg border p-3.5" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
                    <div class="mb-1 text-sm font-semibold" style="color: var(--aui-text);" x-text="item?.tache_display_title || item?.tache_titre || '—'"></div>
                    <div class="flex flex-wrap gap-x-4 gap-y-1 text-xs" style="color: var(--aui-text-muted);">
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
                    <div class="rounded-lg border py-8 text-center text-sm"
                         style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle); color: var(--aui-text-muted);">
                        <i class="fas fa-inbox mb-2 block text-lg opacity-60"></i>
                        <span>{{ __('Aucun livrable attendu pour cette tâche.') }}</span>
                    </div>
                </template>

                <ul class="divide-y overflow-hidden rounded-lg border"
                    style="border-color: var(--aui-border); background-color: var(--aui-surface);"
                    x-show="(item?.livrables_visibles || []).length > 0">
                    <template x-for="liv in (item?.livrables_visibles || [])" :key="liv.id">
                        <li class="flex flex-wrap items-center justify-between gap-2 px-3.5 py-2.5">
                            <div class="flex min-w-0 flex-1 items-start gap-2.5">
                                <i :class="liv.icon || 'fas fa-file'" class="mt-0.5 shrink-0 text-sm" style="color: var(--aui-brand);"></i>
                                <div class="min-w-0">
                                    <div class="text-sm font-medium" style="color: var(--aui-text);" x-text="liv.titre || '—'"></div>
                                    <template x-if="liv.sous_titre">
                                        <div class="text-xs" style="color: var(--aui-text-muted);" x-text="liv.sous_titre"></div>
                                    </template>
                                </div>
                            </div>
                            <div class="flex flex-wrap items-center gap-1.5">
                                <span class="aui-badge aui-badge-dot"
                                      :class="liv.manquant ? 'aui-badge-warning' : 'aui-badge-success'"
                                      x-text="liv.manquant ? '{{ __('Manquant') }}' : '{{ __('Déposé') }}'"></span>

                                <template x-if="item?.can_manage_livrables && liv.manquant && permissions.create">
                                    <button type="button"
                                            @click="openCreateLivrable(liv)"
                                            class="aui-btn aui-btn-soft aui-btn-xs">
                                        <i class="fas fa-upload"></i>
                                        <span>{{ __('Déposer') }}</span>
                                    </button>
                                </template>

                                <template x-if="!liv.manquant && liv.lien">
                                    <a :href="liv.lien"
                                       target="_blank"
                                       rel="noopener"
                                       class="aui-btn aui-btn-secondary aui-btn-xs">
                                        <i class="fas fa-external-link-alt"></i>
                                        <span>{{ __('Ouvrir') }}</span>
                                    </a>
                                </template>

                                <template x-if="!liv.manquant && liv.dev_url">
                                    <a :href="liv.dev_url"
                                       target="_blank"
                                       rel="noopener"
                                       class="aui-btn aui-btn-secondary aui-btn-xs"
                                       title="{{ __('Ouvrir le code dans l’éditeur web VS Code (.dev)') }}">
                                        <i class="fas fa-code"></i>
                                        <span>.dev</span>
                                    </a>
                                </template>

                                <template x-if="item?.can_manage_livrables && !liv.manquant && permissions.edit">
                                    <button type="button"
                                            @click="openEditLivrable(liv)"
                                            class="aui-btn aui-btn-soft aui-btn-xs"
                                            title="{{ __('Core::msg.edit') }}">
                                        <i class="fas fa-pen"></i>
                                        <span>{{ __('Modifier') }}</span>
                                    </button>
                                </template>

                                <template x-if="item?.can_manage_livrables && !liv.manquant && permissions.destroy">
                                    <button type="button"
                                            @click="deleteLivrable(liv)"
                                            class="aui-btn aui-btn-danger-soft aui-btn-xs"
                                            title="{{ __('Core::msg.delete') }}">
                                        <i class="fas fa-trash-alt"></i>
                                        <span>{{ __('Supprimer') }}</span>
                                    </button>
                                </template>
                            </div>
                        </li>
                    </template>
                </ul>
            </div>

            <div class="aui-modal-footer justify-between">
                <div>
                    <template x-if="item?.livrables_url">
                        <a :href="item.livrables_url" class="aui-btn aui-btn-secondary aui-btn-sm">
                            <i class="fas fa-folder-open"></i>
                            <span>{{ __('Voir tous les livrables du projet') }}</span>
                        </a>
                    </template>
                </div>
                <button type="button" class="aui-btn aui-btn-secondary aui-btn-sm" @click="close()">
                    <i class="fas fa-times"></i>
                    <span>{{ __('Fermer') }}</span>
                </button>
            </div>
        </div>
    </x-ui.modal>

    {{-- Modale Gapp V3 native LivrablesRealisation (canal isolé pour RealisationTache) --}}
    @include('PkgRealisationProjets::livrablesRealisation._fields', [
        'channel' => 'realisationTache.livrablesRealisations',
        'modalIdPrefix' => 'realisationTache-livrablesRealisations',
        'lockedFields' => ['realisation_projet_id', 'livrable_id'],
        'editableFields' => [],
        'livrables' => $livrables ?? collect(),
        'realisationProjets' => $realisationProjets ?? collect(),
    ])

    {{-- Modales empilées des sous-CRUD (edit_has_many), déclarées comme modales ActiveUI sœurs de niveau racine --}}
    @include('PkgRealisationTache::historiqueRealisationTache._fields', [
        'channel' => $channel . '.historiqueRealisationTaches',
        'modalIdPrefix' => $modalIdPrefix . '-historiqueRealisationTaches',
        'lockedFields' => ['realisation_tache_id'],
        'editableFields' => [],
        'realisationTaches' => $realisationTaches ?? collect(),
        'users' => $users ?? collect(),
    ])
    @include('PkgRealisationTache::historiqueRealisationTache._show', [
        'channel' => $channel . '.historiqueRealisationTaches',
        'modalIdPrefix' => $modalIdPrefix . '-historiqueRealisationTaches',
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
            || Boolean(this.filters && (
                this.filters['tache_id']
                || this.filters['RealisationProjet.Apprenant_id']
                || this.filters['realisation_projet_id']
            ));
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
        grid.$watch("filters['tache_id']", enforceKanbanScope);
        grid.$watch("filters['RealisationProjet.Apprenant_id']", enforceKanbanScope);
        grid.$watch("filters['realisation_projet_id']", enforceKanbanScope);
    }
};

window.realisationTacheLivrablesModal = function (cfg = {}) {
    const resolvedCfg = typeof cfg === 'string' ? { channel: cfg } : (cfg || {});
    return {
        channel: resolvedCfg.channel || 'realisationTache',
        channelSlug: resolvedCfg.channelSlug || 'realisationTache',
        livrablesChannel: resolvedCfg.livrablesChannel || 'realisationTache.livrablesRealisations',
        destroyUrlTemplate: resolvedCfg.destroyUrl || '',
        permissions: resolvedCfg.permissions || { create: false, edit: false, destroy: false },
        modalEl: null,
        item: null,

        init() {
            this.modalEl = this.$el.closest('[data-gapp-modal], .iziModal');
            if (this.modalEl && window.GappUI?.IziModalAdapter) {
                window.GappUI.IziModalAdapter.ensureInit(this.modalEl, {
                    title: '{{ __("Livrables de la tâche") }}',
                    width: 760,
                });
            }

            window.addEventListener('realisation-tache:open-livrables', (event) => {
                const detail = event.detail || {};
                if (detail.channel && detail.channel !== this.channel) {
                    return;
                }
                this.item = detail.item || null;
                const visibles = Array.isArray(this.item?.livrables_visibles) ? this.item.livrables_visibles : [];

                if (this.item?.can_manage_livrables && this.permissions.create && visibles.length === 1 && visibles[0]?.manquant === true) {
                    this.openCreateLivrable(visibles[0]);
                    return;
                }

                const taskTitle = this.item?.tache_display_title || this.item?.tache_titre || '';
                const modalTitle = taskTitle
                    ? '{{ __("Livrables") }} : ' + taskTitle
                    : '{{ __("Livrables de la tâche") }}';

                if (this.modalEl && window.GappUI?.IziModalAdapter) {
                    window.GappUI.IziModalAdapter.open(this.modalEl, {
                        title: modalTitle,
                        width: 760,
                    });
                }
            });

            const onLivrableMutated = async (event) => {
                if (event.detail?.channel !== this.livrablesChannel) {
                    return;
                }
                const gridRoot = document.getElementById(this.channelSlug + '-crud');
                const grid = (gridRoot && window.Alpine) ? window.Alpine.$data(gridRoot) : null;
                if (grid && typeof grid.fetchItems === 'function') {
                    grid.lastVersion = null;
                    await grid.fetchItems(false, { silent: true }).catch(() => {});
                    if (this.item?.id && Array.isArray(grid.items)) {
                        const refreshed = grid.items.find((row) => Number(row.id) === Number(this.item.id));
                        if (refreshed) {
                            this.item = refreshed;
                        }
                    }
                }
            };

            window.addEventListener('gapp:saved', onLivrableMutated);
            window.addEventListener('gapp:deleted', onLivrableMutated);
        },

        openCreateLivrable(liv) {
            if (!this.item?.realisation_projet_id || !liv?.livrable_id) {
                return;
            }
            window.dispatchEvent(new CustomEvent('gapp:open-create', {
                detail: {
                    entity: 'livrablesRealisation',
                    channel: this.livrablesChannel,
                    defaults: {
                        realisation_projet_id: Number(this.item.realisation_projet_id),
                        livrable_id: Number(liv.livrable_id),
                        titre: liv.titre || '',
                    },
                    defaultLabels: {
                        realisation_projet_id: this.item.projet_titre || ('#' + this.item.realisation_projet_id),
                        livrable_id: liv.titre || ('#' + liv.livrable_id),
                    },
                    lockedFields: ['realisation_projet_id', 'livrable_id'],
                    editableFields: [],
                },
            }));
        },

        openEditLivrable(liv) {
            if (!liv?.id || liv.manquant) {
                return;
            }
            window.dispatchEvent(new CustomEvent('gapp:open-edit', {
                detail: {
                    entity: 'livrablesRealisation',
                    channel: this.livrablesChannel,
                    id: Number(liv.id),
                    lockedFields: ['realisation_projet_id', 'livrable_id'],
                    editableFields: [],
                },
            }));
        },

        async deleteLivrable(liv) {
            if (!liv?.id || liv.manquant || !this.destroyUrlTemplate) {
                return;
            }
            const confirmed = await window.GappUI?.Notifier?.confirmDelete({
                title: 'Confirmer la suppression',
                text: `Voulez-vous vraiment supprimer « ${liv.titre || 'ce livrable'} » ?`,
            });
            if (!confirmed) {
                return;
            }

            try {
                const res = await window.GappUI.HttpClient.delete(
                    this.destroyUrlTemplate.replace(':id', String(liv.id))
                );
                window.GappUI?.Notifier?.success(res?.message || 'Livrable supprimé avec succès.');
                window.dispatchEvent(new CustomEvent('gapp:deleted', {
                    detail: {
                        entity: 'livrablesRealisation',
                        channel: this.livrablesChannel,
                        id: liv.id,
                    },
                }));
            } catch (error) {
                window.GappUI?.Notifier?.error(error?.message || 'Erreur lors de la suppression.');
            }
        },

        close() {
            if (this.modalEl && window.GappUI?.IziModalAdapter) {
                window.GappUI.IziModalAdapter.close(this.modalEl);
            }
        }
    };
};

window.initRealisationTacheStateFilterSync = function (grid, cfg = {}) {
    if (!grid || grid.isMany) return;

    const etatsByFormateur = cfg?.etatsByFormateur || {};
    const affectationFormateurMap = cfg?.affectationFormateurMap || {};
    const tachesMeta = cfg?.tachesMeta || {};
    const defaultFormateurId = cfg?.defaultFormateurId ? String(cfg.defaultFormateurId) : null;
    const initialEtatModeIsFormateur = Boolean(cfg?.initialEtatModeIsFormateur);

    let lastResolvedKey = null;

    const resolveEffectiveFormateurId = () => {
        const affId = String(grid.filters?.['RealisationProjet.Affectation_projet_id'] || '');
        if (affId && affectationFormateurMap[affId]) {
            return String(affectationFormateurMap[affId]);
        }
        const tacheId = String(grid.filters?.['tache_id'] || '');
        if (tacheId && tachesMeta[tacheId]?.formateur_id) {
            return String(tachesMeta[tacheId].formateur_id);
        }
        if (grid.filters?.['realisation_projet_id'] && initialEtatModeIsFormateur) {
            return '__server_rp__';
        }
        return defaultFormateurId;
    };

    const syncStateFilter = (shouldRefetchOnClear = false) => {
        const rootEl = typeof grid.gridRootEl === 'function' ? grid.gridRootEl() : grid.$el;
        if (!rootEl) return;

        const etatContainer = rootEl.querySelector('[data-gapp-filter-container="etat_realisation_tache_id"]');
        const workflowContainer = rootEl.querySelector('[data-gapp-filter-container="etatRealisationTache.WorkflowTache.Code"]');
        const etatSelect = etatContainer?.querySelector('select[data-gapp-filter="etat_realisation_tache_id"]');
        const workflowSelect = workflowContainer?.querySelector('select[data-gapp-filter="etatRealisationTache.WorkflowTache.Code"]');

        if (!etatContainer || !workflowContainer || !etatSelect) return;

        const effectiveFormateurId = resolveEffectiveFormateurId();
        if (effectiveFormateurId === '__server_rp__') {
            lastResolvedKey = 'formateur:__server_rp__';
            return;
        }
        const formateurOptions = effectiveFormateurId && Array.isArray(etatsByFormateur[effectiveFormateurId])
            ? etatsByFormateur[effectiveFormateurId]
            : null;

        const modeKey = formateurOptions ? `formateur:${effectiveFormateurId}` : 'workflow:ecole';
        if (lastResolvedKey === modeKey) {
            return;
        }
        lastResolvedKey = modeKey;

        let clearedStaleFilter = false;

        if (formateurOptions) {
            etatContainer.classList.remove('hidden');
            workflowContainer.classList.add('hidden');

            if (grid.filters['etatRealisationTache.WorkflowTache.Code']) {
                grid.filters['etatRealisationTache.WorkflowTache.Code'] = '';
                clearedStaleFilter = true;
                if (workflowSelect && window.GappUI?.Select2Adapter) {
                    window.GappUI.Select2Adapter.syncFromForm(workflowContainer, grid.filters, 'select.select2[data-gapp-filter]');
                }
            }

            const prevEtatVal = String(grid.filters['etat_realisation_tache_id'] || '');
            if (window.GappUI?.Select2Adapter) {
                const nextEtatVal = window.GappUI.Select2Adapter.updateOptions(etatSelect, formateurOptions, prevEtatVal);
                if (prevEtatVal !== '' && String(nextEtatVal || '') === '') {
                    grid.filters['etat_realisation_tache_id'] = '';
                    clearedStaleFilter = true;
                }
            }
        } else {
            etatContainer.classList.add('hidden');
            workflowContainer.classList.remove('hidden');

            if (grid.filters['etat_realisation_tache_id']) {
                grid.filters['etat_realisation_tache_id'] = '';
                clearedStaleFilter = true;
            }
            if (window.GappUI?.Select2Adapter) {
                window.GappUI.Select2Adapter.updateOptions(etatSelect, [], '');
                window.GappUI.Select2Adapter.syncFromForm(workflowContainer, grid.filters, 'select.select2[data-gapp-filter]');
            }
        }

        if (shouldRefetchOnClear && clearedStaleFilter && typeof grid.fetchItems === 'function') {
            setTimeout(() => {
                grid.fetchItems(grid.syncUrl);
            }, 0);
        }
    };

    if (typeof grid.$nextTick === 'function') {
        grid.$nextTick(() => syncStateFilter(false));
    } else {
        syncStateFilter(false);
    }

    if (typeof grid.$watch === 'function') {
        grid.$watch("filters['RealisationProjet.Affectation_projet_id']", () => syncStateFilter(true));
        grid.$watch("filters['tache_id']", () => syncStateFilter(true));
    }

    window.addEventListener('gapp:context-filters-reset', (event) => {
        if (event.detail?.channel === grid.channel) {
            lastResolvedKey = null;
            setTimeout(() => syncStateFilter(false), 0);
        }
    });

    window.addEventListener('gapp:filter-chip-removed', (event) => {
        if (event.detail?.channel === grid.channel) {
            lastResolvedKey = null;
            setTimeout(() => syncStateFilter(true), 0);
        }
    });
};
</script>
@endonce
@endsection
