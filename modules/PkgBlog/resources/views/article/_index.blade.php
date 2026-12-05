{{-- Gapp v3 --}}

@php
    $isMany = $isMany ?? false;
    $channel = $channel ?? 'article';
    $channelSlug = \Illuminate\Support\Str::slug($channel, '-');
    $modalIdPrefix = $modalIdPrefix ?? $channelSlug;
    $includeModals = $includeModals ?? (!$isMany);
    $lockedFields = $lockedFields ?? [];

    $package = __('PkgBlog::PkgBlog.name');
    $titre = __('PkgBlog::article.singular');
    $articlePermissions = $articlePermissions ?? ($permissions ?? []);
    $resolvedInlineFields = $inlineFields ?? ['titre', 'est_publie', 'date_publication', 'categorie_id'];

    $resolvedFilters = (!$isMany && !empty($filters)) ? $filters : [
        [
            'field' => 'tag_id',
            'placeholder' => __('Tous les tags'),
            'options' => ($tags ?? collect())->map(fn ($tag) => ['id' => $tag->id, 'label' => $tag->nom])->all(),
        ],
        [
            'field' => 'est_publie',
            'placeholder' => __('Tous statuts'),
            'options' => [
                ['id' => '1', 'label' => __('Publié')],
                ['id' => '0', 'label' => __('Brouillon')],
            ],
        ],
    ];

    $gridConfig = [
        'entity' => 'article',
        'channel' => $channel,
        'isMany' => $isMany,
        'syncUrl' => !$isMany,
        'urls' => [
            'index' => route('articles.index'),
            'show' => route('articles.show', ['article' => ':id']),
            'destroy' => route('articles.destroy', ['article' => ':id']),
            'bulkDelete' => route('articles.bulkDelete'),
            'fieldMeta' => route('articles.field.meta', ['id' => ':id', 'field' => ':field']),
            'patchInline' => route('articles.patchInline', ['id' => ':id']),
            'dataCalcul' => route('articles.dataCalcul'),
            'updateAttributes' => route('articles.updateAttributes'),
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
        'viewType' => $viewType ?? 'table',
        'initialFilters' => $isMany ? [] : ['categorie_id' => '', 'tag_id' => '', 'est_publie' => ''],
        'permissions' => $articlePermissions,
        'initialPermissionsByItem' => $isMany
            ? ['update' => [], 'delete' => [], 'view' => []]
            : ($permissionsByItem ?? ['update' => [], 'delete' => [], 'view' => []]),
    ];
@endphp

@section('article-index')
<div id="{{ $channelSlug }}-crud" class="crud" x-data='dataGrid(@json($gridConfig))'>
    @if(!$isMany)
        <x-crud-header
            id="{{ $channelSlug }}-crud-header"
            icon="fas fa-newspaper"
            iconColor="text-info"
            title="{{ $article_title ?? __('PkgBlog::article.plural') }}"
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
                            <div class="stats-summary d-flex align-items-center flex-wrap">
                                <h5 class="mb-0 mr-3"><i class="fas fa-chart-bar text-info"></i></h5>
                                <div class="stats-summary-items d-flex align-items-center flex-wrap">
                                    <template x-if="visibleStats.length === 0">
                                        <span class="badge badge-info mr-2 p-1">
                                            <i class="fas fa-database mr-1"></i>
                                            {{ __('Total') }} : <span x-text="meta.total ?? 0"></span>
                                        </span>
                                    </template>

                                    <template x-for="stat in visibleStats" :key="stat.code || stat.label">
                                        <span class="badge mr-2 p-1 mb-1"
                                              :class="stat.filterField ? (String(filters[stat.filterField] || '') === String(stat.filterValue) ? 'badge-primary' : 'badge-info') : 'badge-info'"
                                              :style="stat.filterField ? 'cursor: pointer;' : ''"
                                              @click="stat.filterField ? applyFilterStat(stat.filterField, String(filters[stat.filterField] || '') === String(stat.filterValue) ? '' : stat.filterValue) : null">
                                            <i :class="(stat.icon || 'fas fa-chart-pie') + ' mr-1'"></i>
                                            <span x-text="stat.label"></span> : <span x-text="stat.value ?? 0"></span>
                                        </span>
                                    </template>

                                    <template x-if="overflowStats.length > 0">
                                        <div class="dropdown d-inline-block mr-2 mb-1">
                                            <button type="button"
                                                    class="btn btn-xs btn-outline-info dropdown-toggle py-0 px-2"
                                                    data-toggle="dropdown"
                                                    aria-haspopup="true"
                                                    aria-expanded="false"
                                                    title="{{ __('Autres catégories') }}">
                                                ...
                                            </button>
                                            <div class="dropdown-menu dropdown-menu-left">
                                                <template x-for="extraStat in overflowStats" :key="extraStat.code || extraStat.label">
                                                    <a href="#"
                                                       class="dropdown-item d-flex justify-content-between align-items-center small"
                                                       @click.prevent="extraStat.filterField ? applyFilterStat(extraStat.filterField, extraStat.filterValue) : null">
                                                        <span>
                                                            <i :class="(extraStat.icon || 'fas fa-folder') + ' mr-1 text-info'"></i>
                                                            <span x-text="extraStat.label"></span>
                                                        </span>
                                                        <span class="badge badge-info ml-3" x-text="extraStat.value ?? 0"></span>
                                                    </a>
                                                </template>
                                            </div>
                                        </div>
                                    </template>

                                    <span x-show="hasActiveFilters" x-cloak class="badge badge-warning mr-2 p-1 mb-1">
                                        <i class="fas fa-filter mr-1"></i>
                                        {{ __('Filtre actif') }}
                                        <a href="#" @click.prevent="resetFilters()" class="text-dark ml-1 font-weight-bold" title="{{ __('Tout réinitialiser') }}">
                                            &times;
                                        </a>
                                    </span>

                                    <span x-show="loading" x-cloak class="text-muted small ml-1">
                                        <i class="fas fa-spinner fa-spin mr-1 text-info"></i>{{ __('Chargement...') }}
                                    </span>

                                    <span x-show="jobProgress.active" x-cloak class="badge badge-secondary ml-1 p-1">
                                        <i class="fas fa-cogs fa-spin mr-1"></i>
                                        <span x-text="jobProgress.label"></span>
                                        <span x-text="jobProgress.progress + '%'"></span>
                                    </span>
                                </div>
                            </div>
                        </div>

                        <div class="col-sm-4">
                            <div class="d-flex align-items-center justify-content-end">
                                <div class="actions d-flex align-items-center justify-content-end crud-action">
                                    @can('create-article')
                                        <a href="{{ route('articles.create') }}"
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
                                        @canany(['import-article', 'export-article'])
                                            <div class="dropdown mr-2">
                                                <button class="btn btn-outline-info btn-sm dropdown-toggle" type="button" id="{{ $channelSlug }}-exportDropdown" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                                    <i class="fas fa-download"></i>
                                                </button>
                                                <div class="dropdown-menu dropdown-menu-right" aria-labelledby="{{ $channelSlug }}-exportDropdown">
                                                    @can('export-article')
                                                        <a class="dropdown-item" href="{{ route('articles.export', ['format' => 'xlsx']) }}">
                                                            <i class="fas fa-file-excel mr-1"></i> {{ __('Exporter') }} (XLSX)
                                                        </a>
                                                        <a class="dropdown-item" href="{{ route('articles.export', ['format' => 'csv']) }}">
                                                            <i class="fas fa-file-csv mr-1"></i> {{ __('Exporter') }} (CSV)
                                                        </a>
                                                    @endcan
                                                    @can('import-article')
                                                        <form class="dropdown-item mb-0" action="{{ route('articles.import') }}" method="post" enctype="multipart/form-data" id="{{ $channelSlug }}-importForm">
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
                        <div class="{{ $isMany ? 'col-md-5 mb-2 mb-md-0' : 'col-md-4 mb-2 mb-md-0' }}">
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
                                $colClass = match ($fieldKey) {
                                    'est_publie' => $isMany ? 'col-md-3' : 'col-md-2',
                                    'tag_id' => $isMany ? 'col-md-4 mb-2 mb-md-0' : 'col-md-3 mb-2 mb-md-0',
                                    default => 'col-md-3 mb-2 mb-md-0',
                                };
                                $placeholder = $filter['placeholder'] ?? ($fieldKey === 'categorie_id' ? __('Toutes les catégories') : ($filter['label'] ?? ucfirst($fieldKey)));
                            @endphp
                            <div class="{{ $colClass }}">
                                <select class="form-control form-control-sm select2"
                                        data-gapp-filter="{{ $fieldKey }}"
                                        data-placeholder="{{ $placeholder }}"
                                        @if(!empty($filter['targetDynamicDropdown']))
                                            data-target-dropdown="{{ $filter['targetDynamicDropdown'] }}"
                                            data-target-api-url="{{ $filter['targetDynamicDropdownApiUrl'] ?? '' }}"
                                            data-target-filter="{{ $filter['targetDynamicDropdownFilter'] ?? $fieldKey }}"
                                        @endif>
                                    <option value=""></option>
                                    @foreach(($filter['options'] ?? []) as $opt)
                                        <option value="{{ $opt['id'] }}">{{ $opt['label'] }}</option>
                                    @endforeach
                                </select>
                            </div>
                        @endforeach
                    </div>
                </div>

                <div x-show="viewType === 'table'">
                    @include('PkgBlog::article._table', ['isMany' => $isMany, 'channelSlug' => $channelSlug])
                </div>

                @if(!$isMany)
                    <div x-show="viewType === 'widgets'" x-cloak class="card-body">
                        <div class="row">
                            <template x-for="item in items" :key="'widget-' + item.id">
                                <div class="col-12 col-md-6 col-lg-4 mb-3">
                                    <div class="card h-100 border shadow-sm">
                                        <div class="card-body">
                                            <div class="d-flex justify-content-between align-items-start mb-2">
                                                <h6 class="font-weight-bold mb-0" x-text="item.titre"></h6>
                                                <span class="badge"
                                                      :class="item.est_publie ? 'badge-success' : 'badge-secondary'"
                                                      x-text="item.est_publie ? '{{ __('Publié') }}' : '{{ __('Brouillon') }}'"></span>
                                            </div>
                                            <p class="text-muted small mb-2" x-text="item.categorie_nom || '—'"></p>
                                            <div class="small text-muted" x-text="item.date_publication || '—'"></div>
                                        </div>
                                        <div class="card-footer bg-white d-flex justify-content-between align-items-center">
                                            <button type="button"
                                                    class="btn btn-xs btn-outline-info"
                                                    x-show="permissions.edit && canItem('update', item.id)"
                                                    @click="updateItemAttributes(item, { est_publie: item.est_publie ? 0 : 1 })">
                                                <span x-text="item.est_publie ? '{{ __('Passer en brouillon') }}' : '{{ __('Publier') }}'"></span>
                                            </button>
                                            <div>
                                                <button type="button" class="btn btn-xs btn-default" x-show="permissions.show && canItem('view', item.id)" @click="openShow(item)">
                                                    <i class="fas fa-info-circle"></i>
                                                </button>
                                                <button type="button" class="btn btn-xs btn-info ml-1" x-show="permissions.edit && canItem('update', item.id)" @click="openEdit(item)">
                                                    <i class="fas fa-pen-square"></i>
                                                </button>
                                            </div>
                                        </div>
                                    </div>
                                </div>
                            </template>
                        </div>
                    </div>
                @endif

                <!-- Barre d'actions groupées -->
                <div class="crud-bulk-action align-items-center justify-content-between"
                     :class="selectedIds.length > 0 ? 'd-flex' : 'd-none'">
                    <span class="bulk-selected-count-container">
                        <strong><span class="bulk-selected-count" x-text="selectedIds.length"></span> {{ __('élément(s) sélectionné(s)') }}</strong>
                    </span>
                    <span>
                        @can('edit-article')
                            <button type="button" class="btn btn-sm btn-info mr-2" @click="openBulkEdit()">
                                <i class="fas fa-edit mr-1"></i> {{ __('Core::msg.edit') }}
                            </button>
                        @endcan
                        @can('destroy-article')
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
    @include('PkgBlog::article._fields', [
        'channel' => $channel,
        'modalIdPrefix' => $modalIdPrefix,
        'lockedFields' => $lockedFields,
        'categories' => $categories ?? collect(),
        'tags' => $tags ?? collect(),
        'editableFields' => $editableFields ?? [],
    ])
    @include('PkgBlog::article._show', [
        'channel' => $channel,
        'modalIdPrefix' => $modalIdPrefix,
    ])
@endif
@show
