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
        ],
        'defaultSort' => 'updated_at',
        'defaultDir' => 'desc',
        'perPage' => $isMany ? 10 : ($initialMeta['per_page'] ?? 25),
        'initialData' => $isMany ? [] : ($initialData ?? []),
        'initialMeta' => $isMany
            ? ['current_page' => 1, 'last_page' => 1, 'per_page' => 10, 'total' => 0, 'from' => 0, 'to' => 0]
            : ($initialMeta ?? []),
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
                                    <span class="badge badge-info mr-2 p-1">
                                        <i class="fas fa-database mr-1"></i>
                                        {{ __('Total') }} : <span x-text="meta.total ?? 0"></span>
                                    </span>
                                    <span x-show="hasActiveFilters" x-cloak class="badge badge-warning mr-2 p-1">
                                        <i class="fas fa-filter mr-1"></i>
                                        {{ __('Filtre actif') }}
                                        <a href="#" @click.prevent="resetFilters()" class="text-dark ml-1 font-weight-bold" title="{{ __('Tout réinitialiser') }}">
                                            &times;
                                        </a>
                                    </span>
                                    <span x-show="loading" x-cloak class="text-muted small ml-1">
                                        <i class="fas fa-spinner fa-spin mr-1 text-info"></i>{{ __('Chargement...') }}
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
                                    @endif
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Barre de recherche & filtres stateless (Select2) -->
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

                        @if(!$isMany)
                            <div class="col-md-3 mb-2 mb-md-0">
                                <select class="form-control form-control-sm select2"
                                        data-gapp-filter="categorie_id"
                                        data-placeholder="{{ __('Toutes les catégories') }}">
                                    <option value=""></option>
                                    @foreach(($categories ?? collect()) as $categorie)
                                        <option value="{{ $categorie->id }}">{{ $categorie->nom }}</option>
                                    @endforeach
                                </select>
                            </div>
                        @endif

                        <div class="{{ $isMany ? 'col-md-4 mb-2 mb-md-0' : 'col-md-3 mb-2 mb-md-0' }}">
                            <select class="form-control form-control-sm select2"
                                    data-gapp-filter="tag_id"
                                    data-placeholder="{{ __('Tous les tags') }}">
                                <option value=""></option>
                                @foreach(($tags ?? collect()) as $tag)
                                    <option value="{{ $tag->id }}">{{ $tag->nom }}</option>
                                @endforeach
                            </select>
                        </div>

                        <div class="{{ $isMany ? 'col-md-3' : 'col-md-2' }}">
                            <select class="form-control form-control-sm select2"
                                    data-gapp-filter="est_publie"
                                    data-placeholder="{{ __('Tous statuts') }}">
                                <option value=""></option>
                                <option value="1">{{ __('Publié') }}</option>
                                <option value="0">{{ __('Brouillon') }}</option>
                            </select>
                        </div>
                    </div>
                </div>

                @include('PkgBlog::article._table', ['isMany' => $isMany, 'channelSlug' => $channelSlug])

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
    ])
    @include('PkgBlog::article._show', [
        'channel' => $channel,
        'modalIdPrefix' => $modalIdPrefix,
    ])
@endif
@show
