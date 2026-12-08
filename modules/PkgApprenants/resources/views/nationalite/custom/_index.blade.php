@php
    $package = __("PkgApprenants::PkgApprenants.name");
    $titre = __("PkgApprenants::nationalite.singular");
    $gridConfig = [
        'entity' => 'nationalite',
        'urls' => [
            'index' => route('nationalites.index'),
            'show' => route('nationalites.show', ['nationalite' => ':id']),
            'destroy' => route('nationalites.destroy', ['nationalite' => ':id']),
            'bulkDelete' => route('nationalites.bulkDelete'),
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

<div id="nationalite-crud" class="crud" x-data='dataGrid(@json($gridConfig))'>
    <x-crud-header
        id="nationalite-crud-header"
        icon="fas fa-map-marked-alt"
        iconColor="text-info"
        title="{{ $nationalite_title }}"
        :breadcrumbs="[
            ['label' => $package, 'url' => '#'],
            ['label' => $titre]
        ]"
    />

    <section id="nationalite-crud-table" class="content crud-table">
        <div class="container-fluid">
            <div class="card card-outline card-info" id="card_crud">
                <div class="card-header">
                    <div class="row align-items-center">
                        <!-- Statistiques & Indicateurs actifs -->
                        <div class="col-sm-8">
                            <div class="stats-summary d-flex align-items-center flex-wrap">
                                <h5 class="mb-0 mr-3"><i class="fas fa-chart-bar text-info"></i></h5>
                                <div class="stats-summary-items d-flex align-items-center flex-wrap">
                                    <span class="badge badge-info mr-2 p-1">
                                        <i class="fas fa-database mr-1"></i>
                                        {{ __('Total') }} : <span x-text="meta.total ?? 0"></span>
                                    </span>
                                    <button type="button"
                                            x-show="hasActiveFilters"
                                            x-cloak
                                            @click="resetFilters()"
                                            class="btn btn-xs btn-warning mr-2 mb-1 px-2 py-1 font-weight-bold d-inline-flex align-items-center"
                                            title="{{ __('Cliquer pour supprimer le filtre') }}">
                                        <i class="fas fa-filter mr-1"></i>
                                        <span>{{ __('Filtre actif') }}</span>
                                        <i class="fas fa-times ml-2"></i>
                                    </button>
                                    <button type="button"
                                            x-show="hasActiveFilters && pinFilterUrl"
                                            x-cloak
                                            @click="togglePinFilters()"
                                            class="btn btn-xs mr-2 mb-1 px-2 py-1 d-inline-flex align-items-center"
                                            :class="isFilterPinned ? 'btn-info' : 'btn-outline-info'"
                                            :title="isFilterPinned ? '{{ __('Filtre fixé automatiquement (cliquer pour détacher)') }}' : '{{ __('Fixer ce filtre') }}'">
                                        <i class="fas fa-thumbtack mr-1"></i>
                                        <span x-text="isFilterPinned ? '{{ __('Fixé') }}' : '{{ __('Fixer') }}'"></span>
                                    </button>
                                    <span x-show="loading" x-cloak class="text-muted small ml-1">
                                        <i class="fas fa-spinner fa-spin mr-1 text-info"></i>{{ __('Chargement...') }}
                                    </span>
                                </div>
                            </div>
                        </div>

                        <!-- Actions principales (Ajouter, Exporter, Importer) -->
                        <div class="col-sm-4">
                            <div class="d-flex align-items-center justify-content-end">
                                <div class="actions d-flex align-items-center justify-content-end crud-action">
                                    @can('create-nationalite')
                                    @can('create', $nationalite_instance)
                                        <a href="{{ route('nationalites.create') }}"
                                           @click.prevent="openCreate()"
                                           data-toggle="tooltip"
                                           title="{{ __('Ajouter') }}"
                                           class="btn btn-sm btn-outline-info mr-2">
                                            <i class="fas fa-plus"></i>
                                        </a>
                                    @endcan
                                    @endcan

                                    @canany(['import-nationalite', 'export-nationalite'])
                                    <div class="dropdown mr-2">
                                        <button class="btn btn-outline-info btn-sm dropdown-toggle" type="button" id="exportDropdown" data-toggle="dropdown" aria-haspopup="true" aria-expanded="false">
                                            <i class="fas fa-download"></i>
                                        </button>
                                        <div class="dropdown-menu dropdown-menu-right" aria-labelledby="exportDropdown">
                                            @can('export-nationalite')
                                                <a class="dropdown-item" href="{{ route('nationalites.export', ['format' => 'xlsx']) }}">
                                                    <i class="fas fa-file-excel mr-1"></i>
                                                    {{ __('Exporter') }} (XLSX)
                                                </a>
                                                <a class="dropdown-item" href="{{ route('nationalites.export', ['format' => 'csv']) }}">
                                                    <i class="fas fa-file-csv mr-1"></i>
                                                    {{ __('Exporter') }} (CSV)
                                                </a>
                                            @endcan
                                            @can('import-nationalite')
                                                <form class="dropdown-item mb-0" action="{{ route('nationalites.import') }}" method="post" enctype="multipart/form-data" id="importNationaliteForm">
                                                    @csrf
                                                    <label for="uploadNationaliteImport" class="mb-0" style="cursor: pointer;">
                                                        <i class="fas fa-file-upload mr-1"></i>
                                                        {{ __('Importer') }}
                                                    </label>
                                                    <input type="file" id="uploadNationaliteImport" name="file" style="display:none;" onchange="document.getElementById('importNationaliteForm').submit()" />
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
                        <div id="nationalite-crud-search-bar" class="col-md-6 mx-auto">
                            <div class="input-group input-group-sm p-0">
                                <input
                                    type="text"
                                    x-model="search"
                                    @keydown.escape="clearSearch()"
                                    name="nationalites_search"
                                    id="nationalites_search"
                                    class="form-control crud-search-input"
                                    placeholder="Recherche ..."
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
                                    <button type="submit" class="btn btn-default" title="{{ __('Rechercher') }}">
                                        <i class="fas fa-search"></i>
                                    </button>
                                </div>
                            </div>
                        </div>
                    </form>
                </div>

                @include('PkgApprenants::nationalite._table')

                <!-- Barre d'actions groupées -->
                <div class="crud-bulk-action align-items-center justify-content-between"
                     :class="selectedIds.length > 0 ? 'd-flex' : 'd-none'">
                    <span class="bulk-selected-count-container">
                        <strong><span class="bulk-selected-count" x-text="selectedIds.length"></span> {{ __('élément(s) sélectionné(s)') }}</strong>
                    </span>
                    <span>
                        @can('edit-nationalite')
                        <button
                            type="button"
                            class="btn btn-sm btn-info mr-2"
                            @click="openBulkEdit()">
                            <i class="fas fa-edit mr-1"></i> {{ __('Modifier') }}
                        </button>
                        @endcan
                        @can('destroy-nationalite')
                        <button
                            type="button"
                            class="btn btn-sm btn-outline-danger"
                            @click="bulkDelete()">
                            <i class="fas fa-trash-alt mr-1"></i> {{ __('Supprimer') }}
                        </button>
                        @endcan
                    </span>
                </div>
            </div>
        </div>
    </section>
</div>

@include('PkgApprenants::nationalite._fields')
@include('PkgApprenants::nationalite._show')
