{{-- Gapp v3 --}}

@php
    $isMany = $isMany ?? false;
    $channel = $channel ?? 'affectationProjet';
    $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
    $modalIdPrefix = $modalIdPrefix ?? $channelSlug;
    $includeModals = $includeModals ?? (!$isMany);
    $lockedFields = $lockedFields ?? [];

    $package = __('PkgRealisationProjets::PkgRealisationProjets.name');
    $titre = __('PkgRealisationProjets::affectationProjet.singular');
    $affectationProjetPermissions = $affectationProjetPermissions ?? ($permissions ?? []);
    $resolvedInlineFields = $inlineFields ?? ['date_debut', 'date_fin'];
    $defaultViewType = $isMany ? 'table' : ($viewType ?? 'table');

    $resolvedFilters = (!$isMany && isset($filters)) ? $filters : [
        ...(!$isMany ? [[
            'field' => 'projet_id',
            'placeholder' => __('PkgCreationProjet::projet.plural'),
            'options' => ($projets ?? collect())->map(fn ($item) => ['id' => $item->id, 'label' => $item->titre])->all(),
        ]] : []),
        ...(!$isMany ? [[
            'field' => 'groupe_id',
            'placeholder' => __('PkgApprenants::groupe.plural'),
            'options' => ($groupes ?? collect())->map(fn ($item) => ['id' => $item->id, 'label' => $item->code])->all(),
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
        'entity' => 'affectationProjet',
        'channel' => $channel,
        'isMany' => $isMany,
        'syncUrl' => !$isMany,
        'syncFiltersInUrl' => !$isMany,
        'urls' => [
            'index' => route('affectationProjets.index'),
            'show' => route('affectationProjets.show', ['affectationProjet' => ':id']),
            'destroy' => route('affectationProjets.destroy', ['affectationProjet' => ':id']),
            'bulkDelete' => route('affectationProjets.bulkDelete'),
            'fieldMeta' => route('affectationProjets.field.meta', ['id' => ':id', 'field' => ':field']),
            'patchInline' => route('affectationProjets.patchInline', ['id' => ':id']),
            'dataCalcul' => route('affectationProjets.dataCalcul'),
            'updateAttributes' => route('affectationProjets.updateAttributes'),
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
        'permissions' => $affectationProjetPermissions,
        'initialPermissionsByItem' => $isMany
            ? ['update' => [], 'delete' => [], 'view' => []]
            : ($permissionsByItem ?? ['update' => [], 'delete' => [], 'view' => []]),
    ];
@endphp

{{-- [START] Compatibilité V1 -> V3 : bloc autonome à supprimer après migration complète de V1 vers V3 --}}
@php
    if (!empty($contextKey) || isset($affectationProjet_scope)) {
        $v1Scope = $scope ?? ($affectationProjet_scope ?? []);
        $channel = 'affectationProjet-' . \Illuminate\Support\Str::slug(str_replace(['.', '_'], '-', $contextKey ?? 'v1'), '-');
        $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
        $modalIdPrefix = $channelSlug;
        $lockedFields = !empty($lockedFields) ? $lockedFields : array_keys($v1Scope);
        if (!empty($v1Scope)) {
            $includeModals = true;
        }
        $editableFields = $editableFields ?? ($affectationProjet_editableFields ?? []);
        $projets = $projets ?? ($affectationProjet_relationData['projets'] ?? collect());
        $groupes = $groupes ?? ($affectationProjet_relationData['groupes'] ?? collect());
        $evaluateurs = $evaluateurs ?? ($affectationProjet_relationData['evaluateurs'] ?? collect());

        $gridConfig['channel'] = $channel;
        $gridConfig['scope'] = $v1Scope;
        $gridConfig['lockedFields'] = $lockedFields;
        $gridConfig['perPage'] = $affectationProjets_initialMeta['per_page'] ?? $gridConfig['perPage'];
        $gridConfig['initialData'] = !empty($v1Scope) ? ($affectationProjets_initialData ?? []) : $gridConfig['initialData'];
        $gridConfig['initialMeta'] = !empty($v1Scope) ? ($affectationProjets_initialMeta ?? $gridConfig['initialMeta']) : $gridConfig['initialMeta'];
        $gridConfig['initialStats'] = !empty($v1Scope) ? ($affectationProjets_stats ?? []) : $gridConfig['initialStats'];
        $gridConfig['inlineFields'] = $affectationProjet_inlineFields ?? $gridConfig['inlineFields'];
        $gridConfig['editableFields'] = $editableFields;
        $gridConfig['viewTypes'] = $affectationProjet_viewTypes ?? $gridConfig['viewTypes'];
        $gridConfig['viewType'] = $affectationProjet_viewType ?? $gridConfig['viewType'];
        $gridConfig['permissions'] = $affectationProjet_permissions ?? $gridConfig['permissions'];
        $gridConfig['initialPermissionsByItem'] = $affectationProjets_permissionsByItem ?? $gridConfig['initialPermissionsByItem'];
    }
@endphp
{{-- [END] Compatibilité V1 -> V3 --}}

@section('affectationProjet-index')
<div id="{{ $channelSlug }}-crud" class="crud" x-data='dataGrid(@json($gridConfig))'>
    @if(!$isMany)
        <x-ui.crud-header
            id="{{ $channelSlug }}-crud-header"
            icon="fas fa-calendar-check"
            title="{{ $affectationProjet_title ?? __('PkgRealisationProjets::affectationProjet.plural') }}"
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
                    @can('create-affectationProjet')
                        <a href="{{ route('affectationProjets.create') }}"
                           @click.prevent="openCreate()"
                           title="{{ __('Core::msg.add') }}"
                           class="aui-btn aui-btn-primary aui-btn-sm">
                            <i class="fas fa-plus"></i>
                            <span>{{ __('Core::msg.add') }}</span>
                        </a>
                    @endcan

                    @if(!$isMany)
                        @canany(['import-affectationProjet', 'export-affectationProjet'])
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
                                    @can('export-affectationProjet')
                                        <a href="{{ route('affectationProjets.export', ['format' => 'xlsx']) }}"
                                           class="flex items-center gap-2 px-3 py-2 text-xs transition-colors hover:bg-[var(--aui-surface-hover)]"
                                           style="color: var(--aui-text);">
                                            <i class="fas fa-file-excel" style="color: var(--aui-status-success-text);"></i>
                                            <span>{{ __('Exporter') }} (XLSX)</span>
                                        </a>
                                        <a href="{{ route('affectationProjets.export', ['format' => 'csv']) }}"
                                           class="flex items-center gap-2 px-3 py-2 text-xs transition-colors hover:bg-[var(--aui-surface-hover)]"
                                           style="color: var(--aui-text);">
                                            <i class="fas fa-file-csv" style="color: var(--aui-brand);"></i>
                                            <span>{{ __('Exporter') }} (CSV)</span>
                                        </a>
                                    @endcan
                                    @can('import-affectationProjet')
                                        <form action="{{ route('affectationProjets.import') }}"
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
                @if(view()->exists('PkgRealisationProjets::affectationProjet.custom._secondary_actions'))
                    @php
                        $secondaryActionsHtml = trim(
                            view(
                                'PkgRealisationProjets::affectationProjet.custom._secondary_actions',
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
                @include('PkgRealisationProjets::affectationProjet._table', ['isMany' => $isMany, 'channelSlug' => $channelSlug, 'lockedFields' => $lockedFields])
            </div>

            <div x-show="viewType === 'widgets'" x-cloak>
                @include('PkgRealisationProjets::affectationProjet._widgets', ['isMany' => $isMany, 'channelSlug' => $channelSlug])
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
                    @can('edit-affectationProjet')
                        <button type="button" class="aui-btn aui-btn-primary aui-btn-sm" @click="openBulkEdit()">
                            <i class="fas fa-edit"></i>
                            <span>{{ __('Core::msg.edit') }}</span>
                        </button>
                    @endcan
                    @can('destroy-affectationProjet')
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
    @include('PkgRealisationProjets::affectationProjet._fields', [
        'channel' => $channel,
        'modalIdPrefix' => $modalIdPrefix,
        'lockedFields' => $lockedFields,
        'projets' => $projets ?? collect(),
        'groupes' => $groupes ?? collect(),
        'evaluateurs' => $evaluateurs ?? collect(),
        'editableFields' => $editableFields ?? [],
    ])
    @include('PkgRealisationProjets::affectationProjet._show', [
        'channel' => $channel,
        'modalIdPrefix' => $modalIdPrefix,
    ])

    {{-- Modales empilées des sous-CRUD (edit_has_many), déclarées comme modales ActiveUI sœurs de niveau racine --}}
    @can('index-realisationProjet')
    @include('PkgRealisationProjets::realisationProjet._fields', [
        'channel' => 'affectationProjet.realisationProjets',
        'modalIdPrefix' => 'affectationProjet-realisationProjets',
        'lockedFields' => ['affectation_projet_id'],
        'editableFields' => [],
        'apprenants' => $apprenants ?? collect(),
        'etatsRealisationProjets' => $etatsRealisationProjets ?? collect(),
    ])
    @include('PkgRealisationProjets::realisationProjet._show', [
        'channel' => 'affectationProjet.realisationProjets',
        'modalIdPrefix' => 'affectationProjet-realisationProjets',
    ])
    @endcan
    @can('index-realisationTache')
    @include('PkgRealisationTache::realisationTache._fields', [
        'channel' => 'affectationProjet.realisationProjets.realisationTaches',
        'modalIdPrefix' => 'affectationProjet-realisationProjets-realisationTaches',
        'lockedFields' => ['realisation_projet_id'],
        'editableFields' => [],
        'taches' => $taches ?? collect(),
        'etatRealisationTaches' => $etatRealisationTaches ?? collect(),
        'tacheAffectations' => $tacheAffectations ?? collect(),
    ])
    @include('PkgRealisationTache::realisationTache._show', [
        'channel' => 'affectationProjet.realisationProjets.realisationTaches',
        'modalIdPrefix' => 'affectationProjet-realisationProjets-realisationTaches',
    ])
    @endcan
    @can('index-livrablesRealisation')
    @include('PkgRealisationProjets::livrablesRealisation._fields', [
        'channel' => 'affectationProjet.realisationProjets.livrablesRealisations',
        'modalIdPrefix' => 'affectationProjet-realisationProjets-livrablesRealisations',
        'lockedFields' => ['realisation_projet_id'],
        'editableFields' => [],
        'livrables' => $livrables ?? collect(),
    ])
    @include('PkgRealisationProjets::livrablesRealisation._show', [
        'channel' => 'affectationProjet.realisationProjets.livrablesRealisations',
        'modalIdPrefix' => 'affectationProjet-realisationProjets-livrablesRealisations',
    ])
    @endcan
    @can('index-affectationQcmProjet')
    @include('PkgQcm::affectationQcmProjet._fields', [
        'channel' => 'affectationProjet.affectationQcmProjets',
        'modalIdPrefix' => 'affectationProjet-affectationQcmProjets',
        'lockedFields' => ['affectation_projet_id'],
        'editableFields' => [],
        'qcms' => $qcms ?? collect(),
    ])
    @include('PkgQcm::affectationQcmProjet._show', [
        'channel' => 'affectationProjet.affectationQcmProjets',
        'modalIdPrefix' => 'affectationProjet-affectationQcmProjets',
    ])
    @endcan
    @can('index-realisationQcm')
    @include('PkgQcm::realisationQcm._fields', [
        'channel' => 'affectationProjet.affectationQcmProjets.realisationQcms',
        'modalIdPrefix' => 'affectationProjet-affectationQcmProjets-realisationQcms',
        'lockedFields' => ['affectation_qcm_projet_id'],
        'editableFields' => [],
        'qcms' => $qcms ?? collect(),
        'apprenants' => $apprenants ?? collect(),
        'etatRealisationQcms' => $etatRealisationQcms ?? collect(),
    ])
    @include('PkgQcm::realisationQcm._show', [
        'channel' => 'affectationProjet.affectationQcmProjets.realisationQcms',
        'modalIdPrefix' => 'affectationProjet-affectationQcmProjets-realisationQcms',
    ])
    @endcan
    @can('index-tacheAffectation')
    @include('PkgRealisationTache::tacheAffectation._fields', [
        'channel' => 'affectationProjet.tacheAffectations',
        'modalIdPrefix' => 'affectationProjet-tacheAffectations',
        'lockedFields' => ['affectation_projet_id'],
        'editableFields' => [],
        'taches' => $taches ?? collect(),
    ])
    @include('PkgRealisationTache::tacheAffectation._show', [
        'channel' => 'affectationProjet.tacheAffectations',
        'modalIdPrefix' => 'affectationProjet-tacheAffectations',
    ])
    @endcan
    @can('index-realisationTache')
    @include('PkgRealisationTache::realisationTache._fields', [
        'channel' => 'affectationProjet.tacheAffectations.realisationTaches',
        'modalIdPrefix' => 'affectationProjet-tacheAffectations-realisationTaches',
        'lockedFields' => ['tache_affectation_id'],
        'editableFields' => [],
        'taches' => $taches ?? collect(),
        'etatRealisationTaches' => $etatRealisationTaches ?? collect(),
        'realisationProjets' => $realisationProjets ?? collect(),
    ])
    @include('PkgRealisationTache::realisationTache._show', [
        'channel' => 'affectationProjet.tacheAffectations.realisationTaches',
        'modalIdPrefix' => 'affectationProjet-tacheAffectations-realisationTaches',
    ])
    @endcan
@endif
@show
@php
    if (isset($__env) && $__env instanceof \Illuminate\View\Factory) {
        (\Closure::bind(function () {
            unset($this->sections['affectationProjet-index']);
        }, $__env, $__env))();
    }
@endphp
