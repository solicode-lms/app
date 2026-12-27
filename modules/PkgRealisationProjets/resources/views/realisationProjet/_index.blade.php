{{-- Gapp v3 --}}

@php
    $isMany = $isMany ?? false;
    $channel = $channel ?? 'realisationProjet';
    $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
    $modalIdPrefix = $modalIdPrefix ?? $channelSlug;
    $includeModals = $includeModals ?? (!$isMany);
    $lockedFields = $lockedFields ?? [];

    $package = __('PkgRealisationProjets::PkgRealisationProjets.name');
    $titre = __('PkgRealisationProjets::realisationProjet.singular');
    $realisationProjetPermissions = $realisationProjetPermissions ?? ($permissions ?? []);
    $resolvedInlineFields = $inlineFields ?? ['etats_realisation_projet_id'];
    $defaultViewType = $isMany ? 'table' : ($viewType ?? 'table');

    $resolvedFilters = (!$isMany && isset($filters)) ? $filters : [
        ...(!$isMany ? [[
            'field' => 'affectation_projet_id',
            'placeholder' => __('PkgRealisationProjets::affectationProjet.plural'),
            'options' => ($affectationProjets ?? collect())->map(fn ($item) => ['id' => $item->id, 'label' => trim((string) $item)])->all(),
        ]] : []),
        [
            'field' => 'apprenant_id',
            'placeholder' => __('PkgApprenants::apprenant.plural'),
            'options' => ($apprenants ?? collect())->map(fn ($item) => ['id' => $item->id, 'label' => $item->nom])->all(),
        ],
        [
            'field' => 'etats_realisation_projet_id',
            'placeholder' => __('PkgRealisationProjets::etatsRealisationProjet.plural'),
            'options' => ($etatsRealisationProjets ?? collect())->map(fn ($item) => ['id' => $item->id, 'label' => $item->code, 'color' => $item->sysColor?->hex])->all(),
        ],
    ];

    $resolvedInitialFilters = $isMany
        ? []
        : collect($resolvedFilters)
            ->pluck('field')
            ->filter()
            ->mapWithKeys(fn ($field) => [$field => ''])
            ->all();

    $gridConfig = [
        'entity' => 'realisationProjet',
        'channel' => $channel,
        'isMany' => $isMany,
        'syncUrl' => !$isMany,
        'syncFiltersInUrl' => !$isMany,
        'urls' => [
            'index' => route('realisationProjets.index'),
            'show' => route('realisationProjets.show', ['realisationProjet' => ':id']),
            'destroy' => route('realisationProjets.destroy', ['realisationProjet' => ':id']),
            'bulkDelete' => route('realisationProjets.bulkDelete'),
            'fieldMeta' => route('realisationProjets.field.meta', ['id' => ':id', 'field' => ':field']),
            'patchInline' => route('realisationProjets.patchInline', ['id' => ':id']),
            'dataCalcul' => route('realisationProjets.dataCalcul'),
            'updateAttributes' => route('realisationProjets.updateAttributes'),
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
        'permissions' => $realisationProjetPermissions,
        'initialPermissionsByItem' => $isMany
            ? ['update' => [], 'delete' => [], 'view' => []]
            : ($permissionsByItem ?? ['update' => [], 'delete' => [], 'view' => []]),
    ];
@endphp

{{-- [START] Compatibilité V1 -> V3 : bloc autonome à supprimer après migration complète de V1 vers V3 --}}
@php
    if (!empty($contextKey) || isset($realisationProjet_scope)) {
        $v1Scope = $scope ?? ($realisationProjet_scope ?? []);
        $channel = 'realisationProjet-' . \Illuminate\Support\Str::slug(str_replace(['.', '_'], '-', $contextKey ?? 'v1'), '-');
        $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
        $modalIdPrefix = $channelSlug;
        $lockedFields = !empty($lockedFields) ? $lockedFields : array_keys($v1Scope);
        if (!empty($v1Scope)) {
            $includeModals = true;
        }
        $editableFields = $editableFields ?? ($realisationProjet_editableFields ?? []);
        $affectationProjets = $affectationProjets ?? ($realisationProjet_relationData['affectationProjets'] ?? collect());
        $apprenants = $apprenants ?? ($realisationProjet_relationData['apprenants'] ?? collect());
        $etatsRealisationProjets = $etatsRealisationProjets ?? ($realisationProjet_relationData['etatsRealisationProjets'] ?? collect());

        $gridConfig['channel'] = $channel;
        $gridConfig['scope'] = $v1Scope;
        $gridConfig['lockedFields'] = $lockedFields;
        $gridConfig['perPage'] = $realisationProjets_initialMeta['per_page'] ?? $gridConfig['perPage'];
        $gridConfig['initialData'] = !empty($v1Scope) ? ($realisationProjets_initialData ?? []) : $gridConfig['initialData'];
        $gridConfig['initialMeta'] = !empty($v1Scope) ? ($realisationProjets_initialMeta ?? $gridConfig['initialMeta']) : $gridConfig['initialMeta'];
        $gridConfig['initialStats'] = !empty($v1Scope) ? ($realisationProjets_stats ?? []) : $gridConfig['initialStats'];
        $gridConfig['inlineFields'] = $realisationProjet_inlineFields ?? $gridConfig['inlineFields'];
        $gridConfig['editableFields'] = $editableFields;
        $gridConfig['viewTypes'] = $realisationProjet_viewTypes ?? $gridConfig['viewTypes'];
        $gridConfig['viewType'] = $realisationProjet_viewType ?? $gridConfig['viewType'];
        $gridConfig['permissions'] = $realisationProjet_permissions ?? $gridConfig['permissions'];
        $gridConfig['initialPermissionsByItem'] = $realisationProjets_permissionsByItem ?? $gridConfig['initialPermissionsByItem'];
    }
@endphp
{{-- [END] Compatibilité V1 -> V3 --}}

@section('realisationProjet-index')
<div id="{{ $channelSlug }}-crud" class="crud" x-data='dataGrid(@json($gridConfig))'>
    @if(!$isMany)
        <x-ui.crud-header
            id="{{ $channelSlug }}-crud-header"
            icon="fas fa-laptop"
            title="{{ $realisationProjet_title ?? __('PkgRealisationProjets::realisationProjet.plural') }}"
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
                    @can('create-realisationProjet')
                        <a href="{{ route('realisationProjets.create') }}"
                           @click.prevent="openCreate()"
                           title="{{ __('Core::msg.add') }}"
                           class="aui-btn aui-btn-primary aui-btn-sm">
                            <i class="fas fa-plus"></i>
                            <span>{{ __('Core::msg.add') }}</span>
                        </a>
                    @endcan

                    @if(!$isMany)
                        @canany(['import-realisationProjet', 'export-realisationProjet'])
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
                                    @can('export-realisationProjet')
                                        <a href="{{ route('realisationProjets.export', ['format' => 'xlsx']) }}"
                                           class="flex items-center gap-2 px-3 py-2 text-xs transition-colors hover:bg-[var(--aui-surface-hover)]"
                                           style="color: var(--aui-text);">
                                            <i class="fas fa-file-excel" style="color: var(--aui-status-success-text);"></i>
                                            <span>{{ __('Exporter') }} (XLSX)</span>
                                        </a>
                                        <a href="{{ route('realisationProjets.export', ['format' => 'csv']) }}"
                                           class="flex items-center gap-2 px-3 py-2 text-xs transition-colors hover:bg-[var(--aui-surface-hover)]"
                                           style="color: var(--aui-text);">
                                            <i class="fas fa-file-csv" style="color: var(--aui-brand);"></i>
                                            <span>{{ __('Exporter') }} (CSV)</span>
                                        </a>
                                    @endcan
                                    @can('import-realisationProjet')
                                        <form action="{{ route('realisationProjets.import') }}"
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
                @if(view()->exists('PkgRealisationProjets::realisationProjet.custom._secondary_actions'))
                    @php
                        $secondaryActionsHtml = trim(
                            view(
                                'PkgRealisationProjets::realisationProjet.custom._secondary_actions',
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
                @include('PkgRealisationProjets::realisationProjet._table', ['isMany' => $isMany, 'channelSlug' => $channelSlug, 'lockedFields' => $lockedFields])
            </div>

            <div x-show="viewType === 'widgets'" x-cloak>
                @include('PkgRealisationProjets::realisationProjet._widgets', ['isMany' => $isMany, 'channelSlug' => $channelSlug])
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
                    @can('edit-realisationProjet')
                        <button type="button" class="aui-btn aui-btn-primary aui-btn-sm" @click="openBulkEdit()">
                            <i class="fas fa-edit"></i>
                            <span>{{ __('Core::msg.edit') }}</span>
                        </button>
                    @endcan
                    @can('destroy-realisationProjet')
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
    @include('PkgRealisationProjets::realisationProjet._fields', [
        'channel' => $channel,
        'modalIdPrefix' => $modalIdPrefix,
        'lockedFields' => $lockedFields,
        'affectationProjets' => $affectationProjets ?? collect(),
        'apprenants' => $apprenants ?? collect(),
        'etatsRealisationProjets' => $etatsRealisationProjets ?? collect(),
        'editableFields' => $editableFields ?? [],
    ])
    @include('PkgRealisationProjets::realisationProjet._show', [
        'channel' => $channel,
        'modalIdPrefix' => $modalIdPrefix,
    ])

    {{-- Modales empilées des sous-CRUD (edit_has_many), déclarées comme modales ActiveUI sœurs de niveau racine --}}
    @can('index-realisationTache')
    @include('PkgRealisationTache::realisationTache._fields', [
        'channel' => 'realisationProjet.realisationTaches',
        'modalIdPrefix' => 'realisationProjet-realisationTaches',
        'lockedFields' => ['realisation_projet_id'],
        'editableFields' => [],
        'taches' => $taches ?? collect(),
        'etatRealisationTaches' => $etatRealisationTaches ?? collect(),
        'tacheAffectations' => $tacheAffectations ?? collect(),
    ])
    @include('PkgRealisationTache::realisationTache._show', [
        'channel' => 'realisationProjet.realisationTaches',
        'modalIdPrefix' => 'realisationProjet-realisationTaches',
    ])
    @endcan
    @can('index-evaluationRealisationTache')
    @include('PkgEvaluateurs::evaluationRealisationTache._fields', [
        'channel' => 'realisationProjet.realisationTaches.evaluationRealisationTaches',
        'modalIdPrefix' => 'realisationProjet-realisationTaches-evaluationRealisationTaches',
        'lockedFields' => ['realisation_tache_id'],
        'editableFields' => [],
        'evaluateurs' => $evaluateurs ?? collect(),
        'evaluationRealisationProjets' => $evaluationRealisationProjets ?? collect(),
    ])
    @include('PkgEvaluateurs::evaluationRealisationTache._show', [
        'channel' => 'realisationProjet.realisationTaches.evaluationRealisationTaches',
        'modalIdPrefix' => 'realisationProjet-realisationTaches-evaluationRealisationTaches',
    ])
    @endcan
    @can('index-historiqueRealisationTache')
    @include('PkgRealisationTache::historiqueRealisationTache._fields', [
        'channel' => 'realisationProjet.realisationTaches.historiqueRealisationTaches',
        'modalIdPrefix' => 'realisationProjet-realisationTaches-historiqueRealisationTaches',
        'lockedFields' => ['realisation_tache_id'],
        'editableFields' => [],
        'users' => $users ?? collect(),
    ])
    @include('PkgRealisationTache::historiqueRealisationTache._show', [
        'channel' => 'realisationProjet.realisationTaches.historiqueRealisationTaches',
        'modalIdPrefix' => 'realisationProjet-realisationTaches-historiqueRealisationTaches',
    ])
    @endcan
    @can('index-realisationChapitre')
    @include('PkgApprentissage::realisationChapitre._fields', [
        'channel' => 'realisationProjet.realisationTaches.realisationChapitres',
        'modalIdPrefix' => 'realisationProjet-realisationTaches-realisationChapitres',
        'lockedFields' => ['realisation_tache_id'],
        'editableFields' => [],
        'chapitres' => $chapitres ?? collect(),
        'etatRealisationChapitres' => $etatRealisationChapitres ?? collect(),
        'realisationUas' => $realisationUas ?? collect(),
    ])
    @include('PkgApprentissage::realisationChapitre._show', [
        'channel' => 'realisationProjet.realisationTaches.realisationChapitres',
        'modalIdPrefix' => 'realisationProjet-realisationTaches-realisationChapitres',
    ])
    @endcan
    @can('index-realisationUaProjet')
    @include('PkgApprentissage::realisationUaProjet._fields', [
        'channel' => 'realisationProjet.realisationTaches.realisationUaProjets',
        'modalIdPrefix' => 'realisationProjet-realisationTaches-realisationUaProjets',
        'lockedFields' => ['realisation_tache_id'],
        'editableFields' => [],
        'realisationUas' => $realisationUas ?? collect(),
    ])
    @include('PkgApprentissage::realisationUaProjet._show', [
        'channel' => 'realisationProjet.realisationTaches.realisationUaProjets',
        'modalIdPrefix' => 'realisationProjet-realisationTaches-realisationUaProjets',
    ])
    @endcan
    @can('index-realisationUaPrototype')
    @include('PkgApprentissage::realisationUaPrototype._fields', [
        'channel' => 'realisationProjet.realisationTaches.realisationUaPrototypes',
        'modalIdPrefix' => 'realisationProjet-realisationTaches-realisationUaPrototypes',
        'lockedFields' => ['realisation_tache_id'],
        'editableFields' => [],
        'realisationUas' => $realisationUas ?? collect(),
        'reponseQcms' => $reponseQcms ?? collect(),
    ])
    @include('PkgApprentissage::realisationUaPrototype._show', [
        'channel' => 'realisationProjet.realisationTaches.realisationUaPrototypes',
        'modalIdPrefix' => 'realisationProjet-realisationTaches-realisationUaPrototypes',
    ])
    @endcan
    @can('index-livrablesRealisation')
    @include('PkgRealisationProjets::livrablesRealisation._fields', [
        'channel' => 'realisationProjet.livrablesRealisations',
        'modalIdPrefix' => 'realisationProjet-livrablesRealisations',
        'lockedFields' => ['realisation_projet_id'],
        'editableFields' => [],
        'livrables' => $livrables ?? collect(),
    ])
    @include('PkgRealisationProjets::livrablesRealisation._show', [
        'channel' => 'realisationProjet.livrablesRealisations',
        'modalIdPrefix' => 'realisationProjet-livrablesRealisations',
    ])
    @endcan
@endif
@show
@php
    if (isset($__env) && $__env instanceof \Illuminate\View\Factory) {
        (\Closure::bind(function () {
            unset($this->sections['realisationProjet-index']);
        }, $__env, $__env))();
    }
@endphp
