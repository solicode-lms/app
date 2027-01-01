{{-- Gapp v3 --}}

@php
    $isMany = $isMany ?? false;
    $embeddedInModal = $embeddedInModal ?? false;
    $channel = $channel ?? 'realisationTache';
    $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
    $modalIdPrefix = $modalIdPrefix ?? $channelSlug;
    $includeModals = $includeModals ?? (!$isMany);
    $lockedFields = $lockedFields ?? [];

    $package = __('PkgRealisationTache::PkgRealisationTache.name');
    $titre = __('PkgRealisationTache::realisationTache.singular');
    $realisationTachePermissions = $realisationTachePermissions ?? ($permissions ?? []);
    $resolvedInlineFields = $inlineFields ?? ['etat_realisation_tache_id'];
    $defaultViewType = $isMany ? 'table' : ($viewType ?? 'table');

    $resolvedFilters = (!$isMany && isset($filters)) ? $filters : [
        ...(!$isMany ? [[
            'field' => 'realisation_projet_id',
            'placeholder' => __('PkgRealisationProjets::realisationProjet.plural'),
            'options' => ($realisationProjets ?? collect())->map(fn ($item) => ['id' => $item->id, 'label' => trim((string) $item)])->all(),
        ]] : []),
        [
            'field' => 'tache_id',
            'placeholder' => __('PkgCreationTache::tache.plural'),
            'options' => ($taches ?? collect())->map(fn ($item) => ['id' => $item->id, 'label' => $item->titre])->all(),
        ],
        [
            'field' => 'etat_realisation_tache_id',
            'placeholder' => __('PkgRealisationTache::etatRealisationTache.plural'),
            'options' => ($etatRealisationTaches ?? collect())->map(fn ($item) => ['id' => $item->id, 'label' => $item->nom])->all(),
        ],
        ...(!$isMany ? [[
            'field' => 'tache_affectation_id',
            'placeholder' => __('PkgRealisationTache::tacheAffectation.plural'),
            'options' => ($tacheAffectations ?? collect())->map(fn ($item) => ['id' => $item->id, 'label' => trim((string) $item)])->all(),
        ]] : []),
    ];

    $resolvedInitialFilters = $isMany
        ? []
        : collect($resolvedFilters)
            ->pluck('field')
            ->filter()
            ->mapWithKeys(fn ($field) => [$field => ''])
            ->all();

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

    $gridConfig = [
        'entity' => 'realisationTache',
        'channel' => $channel,
        'isMany' => $isMany,
        'syncUrl' => !$isMany && !$embeddedInModal,
        'syncFiltersInUrl' => !$isMany && !$embeddedInModal,
        'pinFilterUrl' => $embeddedInModal ? '' : null,
        'unpinFilterUrl' => $embeddedInModal ? '' : null,
        'refreshInterval' => $embeddedInModal ? 0 : null,
        'reloadOnViewTypeChange' => $reloadOnViewTypeChange ?? !$isMany,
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
        'defaultSort' => $defaultSort ?? 'updated_at',
        'defaultDir' => $defaultDir ?? 'desc',
        'perPage' => $perPage ?? ($isMany ? 10 : ($initialMeta['per_page'] ?? 25)),
        'initialData' => ($isMany || $embeddedInModal) ? [] : ($initialData ?? []),
        'initialMeta' => ($isMany || $embeddedInModal)
            ? ['current_page' => 1, 'last_page' => 1, 'per_page' => $isMany ? 10 : 25, 'total' => 0, 'from' => 0, 'to' => 0]
            : ($initialMeta ?? []),
        'initialStats' => ($isMany || $embeddedInModal) ? [] : ($initialStats ?? []),
        'maxVisibleStats' => 4,
        'inlineFields' => $resolvedInlineFields,
        'editableFields' => $editableFields ?? [],
        'viewTypes' => $viewTypes ?? [['type' => 'table', 'label' => __('Vue Tableau'), 'icon' => 'fas fa-table'], ['type' => 'kanban', 'label' => __('Vue Kanban'), 'icon' => 'fas fa-columns'], ['type' => 'table-evaluation', 'label' => __('Vue Évaluation'), 'icon' => 'fas fa-clipboard-check']],
        'viewType' => $defaultViewType,
        'initialFilters' => $resolvedInitialFilters,
        'ownedDefaults' => $ownedDefaults ?? [],
        'lockedFields' => $lockedFields,
        'permissions' => $realisationTachePermissions,
        'initialPermissionsByItem' => ($isMany || $embeddedInModal)
            ? ['update' => [], 'delete' => [], 'view' => []]
            : ($permissionsByItem ?? ['update' => [], 'delete' => [], 'view' => []]),
    ];
@endphp

{{-- [START] Compatibilité V1 -> V3 : bloc autonome à supprimer après migration complète de V1 vers V3 --}}
@php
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
        $realisationProjets = $realisationProjets ?? ($realisationTache_relationData['realisationProjets'] ?? collect());
        $taches = $taches ?? ($realisationTache_relationData['taches'] ?? collect());
        $etatRealisationTaches = $etatRealisationTaches ?? ($realisationTache_relationData['etatRealisationTaches'] ?? collect());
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
{{-- [END] Compatibilité V1 -> V3 --}}

@if(!$isMany && !$embeddedInModal)
@section('topbar_title')
    <nav class="flex min-w-0 items-center gap-1.5 text-sm" aria-label="{{ __('Fil d’Ariane') }}" data-aui-topbar-breadcrumb>
        <span class="truncate" style="color: var(--aui-text-muted);">{{ $package }}</span>
        <span class="text-xs opacity-50" style="color: var(--aui-text-muted);">/</span>
        <span class="truncate font-semibold" style="color: var(--aui-text);">{{ $realisationTache_title ?? __('PkgRealisationTache::realisationTache.plural') }}</span>
    </nav>
@endsection
@endif

@section('realisationTache-index')
<div id="{{ $channelSlug }}-crud" class="crud" x-data='dataGrid(@json($gridConfig))' x-init="initRealisationTacheGrid($data)">
    @if(!$isMany)
        <div id="{{ $channelSlug }}-crud-header"
             data-aui-unified-header
             class="mb-4 flex flex-wrap items-center justify-between gap-3">
            <div class="flex min-w-0 flex-wrap items-center gap-2.5">
                <div class="flex h-9 w-9 shrink-0 items-center justify-center rounded-lg border text-sm"
                     style="background-color: var(--aui-brand-soft); border-color: var(--aui-brand-soft-border); color: var(--aui-brand-soft-text);">
                    <i class="fa-table"></i>
                </div>
                <div class="flex min-w-0 items-center gap-2">
                    <h1 class="truncate text-lg font-semibold tracking-tight" style="color: var(--aui-text);">
                        {{ $realisationTache_title ?? __('PkgRealisationTache::realisationTache.plural') }}
                    </h1>
                </div>
                <div class="flex min-w-0 flex-wrap items-center" data-aui-header-stats>
                    <x-ui.crud-stats
                        :show-icon="false"
                        :show-total-fallback="true"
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
                @includeIf('PkgRealisationTache::realisationTache.custom.slots.header_actions')
            </div>
        </div>
    @endif

    <section id="{{ $channelSlug }}-crud-table" class="{{ $isMany ? '' : 'crud-table' }}">
        <div class="aui-card {{ $isMany ? 'shadow-none' : '' }}" id="{{ $channelSlug }}-card-crud">
            @if($isMany)
            <div class="aui-card-header flex-wrap">
                <div class="min-w-0 flex-1">
                    <x-ui.crud-stats :show-filter-reset="false" :show-pin="false" />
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
                    @includeIf('PkgRealisationTache::realisationTache.custom.slots.header_actions')
                </div>
            </div>
            @endif

            {{-- Barre d'actions métier secondaires (Ligne 2, affichée uniquement si non vide) --}}
            @if(!$isMany)
                @if(view()->exists('PkgRealisationTache::realisationTache.custom._secondary_actions'))
                    @php
                        $secondaryActionsHtml = trim(
                            view(
                                'PkgRealisationTache::realisationTache.custom._secondary_actions',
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

            {{-- Barre de recherche & filtres dynamiques Gapp Native (entity.filters) --}}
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
                            $isHiddenFilter = !empty($filter['hidden']);
                            $placeholder = $filter['placeholder'] ?? ($filter['label'] ?? ucfirst($fieldKey));
                            $chipLabel = $filter['chipLabel'] ?? $filter['label'] ?? $placeholder;
                            $selectId = ($embeddedInModal ? $channelSlug . '_' : '') . 'filter_' . str_replace('.', '_', $fieldKey);
                            $hasColorOptions = collect($filter['options'] ?? [])->contains(fn ($opt) => !empty($opt['color']));
                            $candidateSize = strtolower((string) ($filterLayoutConfig['sizes'][$fieldKey] ?? ($filter['size'] ?? ($filterLayoutConfig['default_size'] ?: $autoFilterDefaultSize))));
                            $resolvedFilterSize = in_array($candidateSize, $filterLayoutConfig['allowed_sizes'], true)
                                ? $candidateSize
                                : $autoFilterDefaultSize;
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
                                    <option value="{{ $opt['id'] }}"@if(!empty($opt['color'])) data-color="{{ $opt['color'] }}"@endif @if(!$isMany && (string) request()->query($fieldKey, '') === (string) $opt['id']) selected @endif>{{ $opt['label'] }}</option>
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
                         x-show="(activeFilterChips && activeFilterChips.length > 0)"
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
                        </div>
                    </div>
                @endif
            </div>

            @includeIf('PkgRealisationTache::realisationTache.custom.slots.before_table')

            <div x-show="viewType === 'table'">
                @include('PkgRealisationTache::realisationTache._table', ['isMany' => $isMany, 'channelSlug' => $channelSlug, 'lockedFields' => $lockedFields])
            </div>

            @if(!$isMany)
                <div x-show="viewType === 'kanban'" x-cloak>
                    @includeIf('PkgRealisationTache::realisationTache.custom._kanban')
                </div>
                <div x-show="viewType === 'table-evaluation'" x-cloak>
                    @includeIf('PkgRealisationTache::realisationTache.custom._table_evaluation')
                </div>
            @endif

            <div x-show="viewType === 'widgets'" x-cloak>
                @include('PkgRealisationTache::realisationTache._widgets', ['isMany' => $isMany, 'channelSlug' => $channelSlug])
            </div>

            @includeIf('PkgRealisationTache::realisationTache.custom.slots.after_table')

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
        'realisationProjets' => $realisationProjets ?? collect(),
        'taches' => $taches ?? collect(),
        'etatRealisationTaches' => $etatRealisationTaches ?? collect(),
        'tacheAffectations' => $tacheAffectations ?? collect(),
        'editableFields' => $editableFields ?? [],
    ])
    @include('PkgRealisationTache::realisationTache._show', [
        'channel' => $channel,
        'modalIdPrefix' => $modalIdPrefix,
    ])
    @includeIf('PkgRealisationTache::realisationTache.custom.slots.modals')

    {{-- Modales empilées des sous-CRUD (edit_has_many), déclarées comme modales ActiveUI sœurs de niveau racine --}}
    @can('index-historiqueRealisationTache')
    @include('PkgRealisationTache::historiqueRealisationTache._fields', [
        'channel' => 'realisationTache.historiqueRealisationTaches',
        'modalIdPrefix' => 'realisationTache-historiqueRealisationTaches',
        'lockedFields' => ['realisation_tache_id'],
        'editableFields' => [],
        'users' => $users ?? collect(),
    ])
    @include('PkgRealisationTache::historiqueRealisationTache._show', [
        'channel' => 'realisationTache.historiqueRealisationTaches',
        'modalIdPrefix' => 'realisationTache-historiqueRealisationTaches',
    ])
    @endcan
    @can('index-realisationUaProjet')
    @include('PkgApprentissage::realisationUaProjet._fields', [
        'channel' => 'realisationTache.realisationUaProjets',
        'modalIdPrefix' => 'realisationTache-realisationUaProjets',
        'lockedFields' => ['realisation_tache_id'],
        'editableFields' => [],
        'realisationUas' => $realisationUas ?? collect(),
    ])
    @include('PkgApprentissage::realisationUaProjet._show', [
        'channel' => 'realisationTache.realisationUaProjets',
        'modalIdPrefix' => 'realisationTache-realisationUaProjets',
    ])
    @endcan
    @can('index-realisationUaPrototype')
    @include('PkgApprentissage::realisationUaPrototype._fields', [
        'channel' => 'realisationTache.realisationUaPrototypes',
        'modalIdPrefix' => 'realisationTache-realisationUaPrototypes',
        'lockedFields' => ['realisation_tache_id'],
        'editableFields' => [],
        'realisationUas' => $realisationUas ?? collect(),
        'reponseQcms' => $reponseQcms ?? collect(),
    ])
    @include('PkgApprentissage::realisationUaPrototype._show', [
        'channel' => 'realisationTache.realisationUaPrototypes',
        'modalIdPrefix' => 'realisationTache-realisationUaPrototypes',
    ])
    @endcan
@endif
@includeIf('PkgRealisationTache::realisationTache.custom.slots.scripts')
@show
@php
    if (isset($__env) && $__env instanceof \Illuminate\View\Factory) {
        (\Closure::bind(function () {
            unset($this->sections['realisationTache-index']);
        }, $__env, $__env))();
    }
@endphp
