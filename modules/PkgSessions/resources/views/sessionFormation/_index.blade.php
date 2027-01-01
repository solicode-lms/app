{{-- Gapp v3 --}}

@php
    $isMany = $isMany ?? false;
    $embeddedInModal = $embeddedInModal ?? false;
    $channel = $channel ?? 'sessionFormation';
    $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
    $modalIdPrefix = $modalIdPrefix ?? $channelSlug;
    $includeModals = $includeModals ?? (!$isMany);
    $lockedFields = $lockedFields ?? [];

    $package = __('PkgSessions::PkgSessions.name');
    $titre = __('PkgSessions::sessionFormation.singular');
    $sessionFormationPermissions = $sessionFormationPermissions ?? ($permissions ?? []);
    $resolvedInlineFields = $inlineFields ?? ['ordre', 'titre', 'objectifs_pedagogique'];
    $defaultViewType = $isMany ? 'table' : ($viewType ?? 'table');

    $resolvedFilters = (!$isMany && isset($filters)) ? $filters : [
        ...(!$isMany ? [[
            'field' => 'filiere_id',
            'placeholder' => __('PkgFormation::filiere.plural'),
            'options' => ($filieres ?? collect())->map(fn ($item) => ['id' => $item->id, 'label' => $item->code])->all(),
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
        'default_size' => 'lg',
        'show_reset' => true,
        'show_active_chips' => true,
        'sizes' => [
        ],
        'allowed_sizes' => ['xs', 'sm', 'md', 'lg', 'xl', 'auto'],
    ];

    $visibleFilterCount = collect($resolvedFilters)->filter(fn ($f) => empty($f['hidden']))->count();
    $autoFilterDefaultSize = $visibleFilterCount <= 2 ? 'lg' : ($visibleFilterCount <= 4 ? 'md' : 'sm');

    $gridConfig = [
        'entity' => 'sessionFormation',
        'channel' => $channel,
        'isMany' => $isMany,
        'syncUrl' => !$isMany && !$embeddedInModal,
        'syncFiltersInUrl' => !$isMany && !$embeddedInModal,
        'pinFilterUrl' => $embeddedInModal ? '' : null,
        'unpinFilterUrl' => $embeddedInModal ? '' : null,
        'refreshInterval' => $embeddedInModal ? 0 : null,
        'dragItemKey' => $dragItemKey ?? 'id',
        'urls' => [
            'index' => route('sessionFormations.index'),
            'show' => route('sessionFormations.show', ['sessionFormation' => ':id']),
            'destroy' => route('sessionFormations.destroy', ['sessionFormation' => ':id']),
            'bulkDelete' => route('sessionFormations.bulkDelete'),
            'fieldMeta' => route('sessionFormations.field.meta', ['id' => ':id', 'field' => ':field']),
            'patchInline' => route('sessionFormations.patchInline', ['id' => ':id']),
            'dataCalcul' => route('sessionFormations.dataCalcul'),
            'updateAttributes' => route('sessionFormations.updateAttributes'),
            ...(!empty($reorderUrl) ? ['reorder' => $reorderUrl] : []),
            'notifications' => route('notifications.getUserNotifications'),
        ],
        'defaultSort' => $defaultSort ?? 'ordre',
        'defaultDir' => $defaultDir ?? 'asc',
        'perPage' => $perPage ?? ($isMany ? 10 : ($initialMeta['per_page'] ?? 25)),
        'initialData' => ($isMany || $embeddedInModal) ? [] : ($initialData ?? []),
        'initialMeta' => ($isMany || $embeddedInModal)
            ? ['current_page' => 1, 'last_page' => 1, 'per_page' => $isMany ? 10 : 25, 'total' => 0, 'from' => 0, 'to' => 0]
            : ($initialMeta ?? []),
        'initialStats' => ($isMany || $embeddedInModal) ? [] : ($initialStats ?? []),
        'initialHiddenWidgets' => $isMany ? [] : ($hiddenWidgets ?? []),
        'maxVisibleStats' => 4,
        'inlineFields' => $resolvedInlineFields,
        'editableFields' => $editableFields ?? [],
        'viewTypes' => $viewTypes ?? [['type' => 'table', 'label' => __('Vue Tableau'), 'icon' => 'fas fa-table'], ['type' => 'widgets', 'label' => __('Vue Widgets'), 'icon' => 'fas fa-th-large']],
        'viewType' => $defaultViewType,
        'initialFilters' => $resolvedInitialFilters,
        'ownedDefaults' => $ownedDefaults ?? [],
        'lockedFields' => $lockedFields,
        'permissions' => $sessionFormationPermissions,
        'initialPermissionsByItem' => ($isMany || $embeddedInModal)
            ? ['update' => [], 'delete' => [], 'view' => []]
            : ($permissionsByItem ?? ['update' => [], 'delete' => [], 'view' => []]),
    ];
@endphp

{{-- [START] Compatibilité V1 -> V3 : bloc autonome à supprimer après migration complète de V1 vers V3 --}}
@php
    if (!empty($contextKey) || isset($sessionFormation_scope)) {
        $v1Scope = $scope ?? ($sessionFormation_scope ?? []);
        $channel = 'sessionFormation-' . \Illuminate\Support\Str::slug(str_replace(['.', '_'], '-', $contextKey ?? 'v1'), '-');
        $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
        $modalIdPrefix = $channelSlug;
        $lockedFields = !empty($lockedFields) ? $lockedFields : array_keys($v1Scope);
        if (!empty($v1Scope)) {
            $includeModals = true;
        }
        $editableFields = $editableFields ?? ($sessionFormation_editableFields ?? []);
        $filieres = $filieres ?? ($sessionFormation_relationData['filieres'] ?? collect());

        $gridConfig['channel'] = $channel;
        $gridConfig['scope'] = $v1Scope;
        $gridConfig['lockedFields'] = $lockedFields;
        $gridConfig['perPage'] = $sessionFormations_initialMeta['per_page'] ?? $gridConfig['perPage'];
        $gridConfig['initialData'] = !empty($v1Scope) ? ($sessionFormations_initialData ?? []) : $gridConfig['initialData'];
        $gridConfig['initialMeta'] = !empty($v1Scope) ? ($sessionFormations_initialMeta ?? $gridConfig['initialMeta']) : $gridConfig['initialMeta'];
        $gridConfig['initialStats'] = !empty($v1Scope) ? ($sessionFormations_stats ?? []) : $gridConfig['initialStats'];
        $gridConfig['inlineFields'] = $sessionFormation_inlineFields ?? $gridConfig['inlineFields'];
        $gridConfig['editableFields'] = $editableFields;
        $gridConfig['viewTypes'] = $sessionFormation_viewTypes ?? $gridConfig['viewTypes'];
        $gridConfig['viewType'] = $sessionFormation_viewType ?? $gridConfig['viewType'];
        $gridConfig['permissions'] = $sessionFormation_permissions ?? $gridConfig['permissions'];
        $gridConfig['initialPermissionsByItem'] = $sessionFormations_permissionsByItem ?? $gridConfig['initialPermissionsByItem'];
    }
@endphp
{{-- [END] Compatibilité V1 -> V3 --}}

@section('sessionFormation-index')
<div id="{{ $channelSlug }}-crud" class="crud" x-data='dataGrid(@json($gridConfig))'>
    @if(!$isMany)
        <x-ui.crud-header
            id="{{ $channelSlug }}-crud-header"
            icon="fas fa-table"
            title="{{ $sessionFormation_title ?? __('PkgSessions::sessionFormation.plural') }}"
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
                    @can('create-sessionFormation')
                        <a href="{{ route('sessionFormations.create') }}"
                           @click.prevent="openCreate()"
                           title="{{ __('Core::msg.add') }}"
                           class="aui-btn aui-btn-primary aui-btn-sm">
                            <i class="fas fa-plus"></i>
                            <span>{{ __('Core::msg.add') }}</span>
                        </a>
                    @endcan

                    @if(!$isMany)
                        @canany(['import-sessionFormation', 'export-sessionFormation'])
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
                                    @can('export-sessionFormation')
                                        <a href="{{ route('sessionFormations.export', ['format' => 'xlsx']) }}"
                                           class="flex items-center gap-2 px-3 py-2 text-xs transition-colors hover:bg-[var(--aui-surface-hover)]"
                                           style="color: var(--aui-text);">
                                            <i class="fas fa-file-excel" style="color: var(--aui-status-success-text);"></i>
                                            <span>{{ __('Exporter') }} (XLSX)</span>
                                        </a>
                                        <a href="{{ route('sessionFormations.export', ['format' => 'csv']) }}"
                                           class="flex items-center gap-2 px-3 py-2 text-xs transition-colors hover:bg-[var(--aui-surface-hover)]"
                                           style="color: var(--aui-text);">
                                            <i class="fas fa-file-csv" style="color: var(--aui-brand);"></i>
                                            <span>{{ __('Exporter') }} (CSV)</span>
                                        </a>
                                    @endcan
                                    @can('import-sessionFormation')
                                        <form action="{{ route('sessionFormations.import') }}"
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
                    @includeIf('PkgSessions::sessionFormation.custom.slots.header_actions')
                </div>
            </div>

            {{-- Barre d'actions métier secondaires (Ligne 2, affichée uniquement si non vide) --}}
            @if(!$isMany)
                @if(view()->exists('PkgSessions::sessionFormation.custom._secondary_actions'))
                    @php
                        $secondaryActionsHtml = trim(
                            view(
                                'PkgSessions::sessionFormation.custom._secondary_actions',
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

            @includeIf('PkgSessions::sessionFormation.custom.slots.before_table')

            <div x-show="viewType === 'table'">
                @include('PkgSessions::sessionFormation._table', ['isMany' => $isMany, 'channelSlug' => $channelSlug, 'lockedFields' => $lockedFields])
            </div>

            <div x-show="viewType === 'widgets'" x-cloak>
                @include('PkgSessions::sessionFormation._widgets', ['isMany' => $isMany, 'channelSlug' => $channelSlug])
            </div>

            @includeIf('PkgSessions::sessionFormation.custom.slots.after_table')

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
                    @can('edit-sessionFormation')
                        <button type="button" class="aui-btn aui-btn-primary aui-btn-sm" @click="openBulkEdit()">
                            <i class="fas fa-edit"></i>
                            <span>{{ __('Core::msg.edit') }}</span>
                        </button>
                    @endcan
                    @can('destroy-sessionFormation')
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
    @include('PkgSessions::sessionFormation._fields', [
        'channel' => $channel,
        'modalIdPrefix' => $modalIdPrefix,
        'lockedFields' => $lockedFields,
        'filieres' => $filieres ?? collect(),
        'editableFields' => $editableFields ?? [],
    ])
    @include('PkgSessions::sessionFormation._show', [
        'channel' => $channel,
        'modalIdPrefix' => $modalIdPrefix,
    ])
    @includeIf('PkgSessions::sessionFormation.custom.slots.modals')
    @if(\Illuminate\Support\Facades\Route::has('discussions.workspace'))
        <x-ui.discussion-modal
            id="{{ $modalIdPrefix }}-discussions-modal"
            name="{{ $modalIdPrefix }}-discussions"
            :channel="$channel"
            :title="__('Discussions') . ' — ' . __('PkgSessions::sessionFormation.singular')"
            default-type="Modules\PkgSessions\Models\SessionFormation"
        />
    @endif

    {{-- Modales empilées des sous-CRUD (edit_has_many), déclarées comme modales ActiveUI sœurs de niveau racine --}}
    @can('index-sessionValidation')
    @include('PkgSessions::sessionValidation._fields', [
        'channel' => $channel . '.sessionValidations',
        'modalIdPrefix' => $modalIdPrefix . '-sessionValidations',
        'lockedFields' => ['session_formation_id'],
        'editableFields' => [],
        'workflowValidationSessions' => $workflowValidationSessions ?? collect(),
        'users' => $users ?? collect(),
    ])
    @include('PkgSessions::sessionValidation._show', [
        'channel' => $channel . '.sessionValidations',
        'modalIdPrefix' => $modalIdPrefix . '-sessionValidations',
    ])
    @endcan
    @can('index-alignementUa')
    @include('PkgSessions::alignementUa._fields', [
        'channel' => $channel . '.alignementUas',
        'modalIdPrefix' => $modalIdPrefix . '-alignementUas',
        'lockedFields' => ['session_formation_id'],
        'editableFields' => [],
        'uniteApprentissages' => $uniteApprentissages ?? collect(),
    ])
    @include('PkgSessions::alignementUa._show', [
        'channel' => $channel . '.alignementUas',
        'modalIdPrefix' => $modalIdPrefix . '-alignementUas',
    ])
    @endcan
    @can('index-livrableSession')
    @include('PkgSessions::livrableSession._fields', [
        'channel' => $channel . '.livrableSessions',
        'modalIdPrefix' => $modalIdPrefix . '-livrableSessions',
        'lockedFields' => ['session_formation_id'],
        'editableFields' => [],
        'natureLivrables' => $natureLivrables ?? collect(),
    ])
    @include('PkgSessions::livrableSession._show', [
        'channel' => $channel . '.livrableSessions',
        'modalIdPrefix' => $modalIdPrefix . '-livrableSessions',
    ])
    @endcan
    @can('index-projet')
    @include('PkgCreationProjet::projet._fields', [
        'channel' => $channel . '.projets',
        'modalIdPrefix' => $modalIdPrefix . '-projets',
        'lockedFields' => ['session_formation_id'],
        'editableFields' => [],
        'formateurs' => $formateurs ?? collect(),
        'filieres' => $filieres ?? collect(),
        'groupes' => $groupes ?? collect(),
    ])
    @include('PkgCreationProjet::projet._show', [
        'channel' => $channel . '.projets',
        'modalIdPrefix' => $modalIdPrefix . '-projets',
    ])
    @endcan
    @can('index-livrable')
    @include('PkgCreationProjet::livrable._fields', [
        'channel' => $channel . '.projets.livrables',
        'modalIdPrefix' => $modalIdPrefix . '-projets-livrables',
        'lockedFields' => ['projet_id'],
        'editableFields' => [],
        'natureLivrables' => $natureLivrables ?? collect(),
        'taches' => $taches ?? collect(),
    ])
    @include('PkgCreationProjet::livrable._show', [
        'channel' => $channel . '.projets.livrables',
        'modalIdPrefix' => $modalIdPrefix . '-projets-livrables',
    ])
    @endcan
    @can('index-resource')
    @include('PkgCreationProjet::resource._fields', [
        'channel' => $channel . '.projets.resources',
        'modalIdPrefix' => $modalIdPrefix . '-projets-resources',
        'lockedFields' => ['projet_id'],
        'editableFields' => [],
    ])
    @include('PkgCreationProjet::resource._show', [
        'channel' => $channel . '.projets.resources',
        'modalIdPrefix' => $modalIdPrefix . '-projets-resources',
    ])
    @endcan
    @can('index-affectationProjet')
    @include('PkgRealisationProjets::affectationProjet._fields', [
        'channel' => $channel . '.projets.affectationProjets',
        'modalIdPrefix' => $modalIdPrefix . '-projets-affectationProjets',
        'lockedFields' => ['projet_id'],
        'editableFields' => [],
        'groupes' => $groupes ?? collect(),
        'anneeFormations' => $anneeFormations ?? collect(),
        'evaluateurs' => $evaluateurs ?? collect(),
    ])
    @include('PkgRealisationProjets::affectationProjet._show', [
        'channel' => $channel . '.projets.affectationProjets',
        'modalIdPrefix' => $modalIdPrefix . '-projets-affectationProjets',
    ])
    @endcan
    @can('index-mobilisationUa')
    @include('PkgCreationProjet::mobilisationUa._fields', [
        'channel' => $channel . '.projets.mobilisationUas',
        'modalIdPrefix' => $modalIdPrefix . '-projets-mobilisationUas',
        'lockedFields' => ['projet_id'],
        'editableFields' => [],
        'uniteApprentissages' => $uniteApprentissages ?? collect(),
    ])
    @include('PkgCreationProjet::mobilisationUa._show', [
        'channel' => $channel . '.projets.mobilisationUas',
        'modalIdPrefix' => $modalIdPrefix . '-projets-mobilisationUas',
    ])
    @endcan
    @can('index-equipeProjet')
    @include('PkgCreationProjet::equipeProjet._fields', [
        'channel' => $channel . '.projets.equipeProjets',
        'modalIdPrefix' => $modalIdPrefix . '-projets-equipeProjets',
        'lockedFields' => ['projet_id'],
        'editableFields' => [],
        'sysColors' => $sysColors ?? collect(),
        'apprenants' => $apprenants ?? collect(),
    ])
    @include('PkgCreationProjet::equipeProjet._show', [
        'channel' => $channel . '.projets.equipeProjets',
        'modalIdPrefix' => $modalIdPrefix . '-projets-equipeProjets',
    ])
    @endcan
    @can('index-tache')
    @include('PkgCreationTache::tache._fields', [
        'channel' => $channel . '.projets.taches',
        'modalIdPrefix' => $modalIdPrefix . '-projets-taches',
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
        'channel' => $channel . '.projets.taches',
        'modalIdPrefix' => $modalIdPrefix . '-projets-taches',
    ])
    @endcan
@endif
@includeIf('PkgSessions::sessionFormation.custom.slots.scripts')
@show
@php
    if (isset($__env) && $__env instanceof \Illuminate\View\Factory) {
        (\Closure::bind(function () {
            unset($this->sections['sessionFormation-index']);
        }, $__env, $__env))();
    }
@endphp
