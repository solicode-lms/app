{{-- Gapp v3 --}}

@php
    $package = __('PkgBlog::PkgBlog.name');
    $titre = __('PkgBlog::categorie.singular');
    $gridConfig = [
        'entity' => 'categorie',
        'channel' => 'categorie',
        'urls' => [
            'index' => route('categories.index'),
            'show' => route('categories.show', ['categorie' => ':id']),
            'destroy' => route('categories.destroy', ['categorie' => ':id']),
            'bulkDelete' => route('categories.bulkDelete'),
        ],
        'defaultSort' => 'updated_at',
        'defaultDir' => 'desc',
        'perPage' => $initialMeta['per_page'] ?? 25,
        'initialData' => $initialData ?? [],
        'initialMeta' => $initialMeta ?? [],
        'permissions' => $permissions ?? [],
        'initialPermissionsByItem' => $permissionsByItem ?? [],
    ];
@endphp

@section('categorie-index')
<div id="categorie-crud" class="crud" x-data='dataGrid(@json($gridConfig))'>
    <x-crud-header
        id="categorie-crud-header"
        icon="fas fa-folder-open"
        iconColor="text-info"
        title="{{ $categorie_title }}"
        :breadcrumbs="[
            ['label' => $package, 'url' => '#'],
            ['label' => $titre]
        ]"
    />

    <section id="categorie-crud-table" class="content crud-table">
        <div class="container-fluid">
            <div class="card card-outline card-info" id="card_crud">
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
                                    @can('create-categorie')
                                    @can('create', $categorie_instance)
                                        <a href="{{ route('categories.create') }}"
                                           @click.prevent="openCreate()"
                                           data-toggle="tooltip"
                                           title="{{ __('Core::msg.add') }}"
                                           class="btn btn-sm btn-outline-info mr-2">
                                            <i class="fas fa-plus"></i>
                                        </a>
                                    @endcan
                                    @endcan

                                    @canany(['import-categorie', 'export-categorie'])
                                    <div class="dropdown mr-2">
                                        <button class="btn btn-outline-info btn-sm dropdown-toggle" type="button" id="exportDropdown" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                            <i class="fas fa-download"></i>
                                        </button>
                                        <div class="dropdown-menu dropdown-menu-right" aria-labelledby="exportDropdown">
                                            @can('export-categorie')
                                                <a class="dropdown-item" href="{{ route('categories.export', ['format' => 'xlsx']) }}">
                                                    <i class="fas fa-file-excel mr-1"></i> {{ __('Exporter') }} (XLSX)
                                                </a>
                                                <a class="dropdown-item" href="{{ route('categories.export', ['format' => 'csv']) }}">
                                                    <i class="fas fa-file-csv mr-1"></i> {{ __('Exporter') }} (CSV)
                                                </a>
                                            @endcan
                                            @can('import-categorie')
                                                <form class="dropdown-item mb-0" action="{{ route('categories.import') }}" method="post" enctype="multipart/form-data" id="importCategorieForm">
                                                    @csrf
                                                    <label for="uploadCategorieImport" class="mb-0" style="cursor: pointer;">
                                                        <i class="fas fa-file-upload mr-1"></i> {{ __('Importer') }}
                                                    </label>
                                                    <input type="file" id="uploadCategorieImport" name="file" style="display:none;" onchange="document.getElementById('importCategorieForm').submit()" />
                                                </form>
                                            @endcan
                                        </div>
                                    </div>
                                    @endcanany
                                </div>
                            </div>
                        </div>
                    </div>
                </div>

                <!-- Barre de recherche réactive -->
                <div class="card-header">
                    <form @submit.prevent="fetchItems()" class="row">
                        <div id="categorie-crud-search-bar" class="col-md-6 mx-auto">
                            <div class="input-group input-group-sm p-0">
                                <input
                                    type="text"
                                    x-model="search"
                                    @keydown.escape="clearSearch()"
                                    name="categories_search"
                                    id="categories_search"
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
                                    <button type="submit" class="btn btn-default" title="{{ __('Core::msg.search') }}">
                                        <i class="fas fa-search"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>

                @include('PkgBlog::categorie._table')

                <!-- Barre d'actions groupées -->
                <div class="crud-bulk-action align-items-center justify-content-between"
                     :class="selectedIds.length > 0 ? 'd-flex' : 'd-none'">
                    <span class="bulk-selected-count-container">
                        <strong><span class="bulk-selected-count" x-text="selectedIds.length"></span> {{ __('élément(s) sélectionné(s)') }}</strong>
                    </span>
                    <span>
                        @can('edit-categorie')
                        <button type="button" class="btn btn-sm btn-info mr-2" @click="openBulkEdit()">
                            <i class="fas fa-edit mr-1"></i> {{ __('Core::msg.edit') }}
                        </button>
                        @endcan
                        @can('destroy-categorie')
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

@include('PkgBlog::categorie._fields')
@include('PkgBlog::categorie._show')

{{-- Modales empilées du sous-CRUD Article (edit_has_many), déclarées comme nœuds iziModal frères de niveau racine --}}
@include('PkgBlog::article._fields', [
    'channel' => 'categorie.articles',
    'modalIdPrefix' => 'categorie-articles',
    'lockedFields' => ['categorie_id'],
    'categories' => $categories ?? collect(),
    'tags' => $tags ?? collect(),
])
@include('PkgBlog::article._show', [
    'channel' => 'categorie.articles',
    'modalIdPrefix' => 'categorie-articles',
])
@show
