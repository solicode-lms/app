{{-- Ce fichier est maintenu par ESSARRAJ Fouad --}}


<script>
    window.crudModalManagersConfig = window.crudModalManagersConfig || [];
    window.crudModalManagersConfig.push({
        edit_has_many: {{ !isset($edit_has_many)? 'true' :  ($edit_has_many ? "true": "false") }},
        afterCreateAction: '{{ !isset($afterCreateAction)? '' :  $afterCreateAction }}',
        isMany: {{ isset($isMany) && $isMany ? 'true' : 'false' }},
        data_calcul : {{ isset($data_calcul) && $data_calcul ? 'true' : 'false' }},
        parent_manager_id: {!! isset($parent_manager_id) ? "'$parent_manager_id'" : 'null' !!},
        editOnFullScreen : false,
        entity_name: 'categorie',
        contextKey: '{{ isset($contextKey) ? $contextKey : 'categorie.index' }}', 
        filterFormSelector: '#categorie-crud-filter-form',
        crudSelector: '#categorie-crud',
        tableSelector: '#categorie-data-container',
        formSelector: '#categorieForm',
        indexUrl: '{{ route('categories.index') }}', 
        getUserNotificationsUrl: '{{route('notifications.getUserNotifications')}}',
        createUrl: '{{ route('categories.create') }}',
        editUrl: '{{ route('categories.edit',  ['categorie' => ':id']) }}',
        fieldMetaUrl: '{{ route('categories.field.meta',  ['id' => ':id', 'field' => ':field']) }}',
        patchInlineUrl: '{{ route('categories.patchInline',  ['id' => ':id']) }}',
        showUrl: '{{ route('categories.show',  ['categorie' => ':id']) }}',
        getEntityUrl: '{{ route("categories.getById", ["id" => ":id"]) }}',
        storeUrl: '{{ route('categories.store') }}', 
        updateAttributesUrl: '{{ route('categories.updateAttributes') }}', 
        deleteUrl: '{{ route('categories.destroy',  ['categorie' => ':id']) }}', 
        canEdit: @json(Auth::user()->can('edit-categorie')),
        calculationUrl:  '{{ route('categories.dataCalcul') }}', 
        csrfToken: '{{ csrf_token() }}', // Jeton CSRF pour Laravel
        create_title: '{{__("Core::msg.add") . " : " . __("PkgBlog::categorie.singular") }}',
        edit_title: '{{__("Core::msg.edit") . " : " . __("PkgBlog::categorie.singular") }}',
    });
</script>
<script>
    if(!{{ isset($isMany) && $isMany ? 'true' : 'false' }}){
        window.modalTitle = '{{ $categorie_title }}'
    }
    window.contextState = @json($contextState);
    window.sessionState = @json($sessionState);
    window.viewState = @json($viewState);
</script>
<div id="categorie-crud" class="crud">
    @section('categorie-crud-header')
    @php
        $package = __("PkgBlog::PkgBlog.name");
       $titre = __("PkgBlog::categorie.singular");
    @endphp
    <x-crud-header 
        id="categorie-crud-header" icon="fas fa-table"  
        iconColor="text-info"
        title="{{ $categorie_title }}"
        :breadcrumbs="[
            ['label' => $package, 'url' => '#'],
            ['label' => $titre]
        ]"
    />
    @show
    @section('categorie-crud-table')
    <section id="categorie-crud-table" class="content crud-table">
        <div class="container-fluid">
            <div class="card card-outline card-info " id="card_crud">
                @section('categorie-crud-stats-bar')
                <div class="card-header">
                    <div class="row">
                        <!-- Statistiques et Actions -->
                        <div class="col-sm-8">
                            <x-crud-stats-summary
                                icon="fas fa-chart-bar text-info"
                                :stats="$categories_stats"
                            />
                            <x-crud-context-badges :scopeVariables="$scopeVariables ?? []" />
                        </div>
                        <div class="col-sm-4">
                            <div class="d-flex align-items-center justify-content-end">
                        
                                <div class="actions d-flex align-items-center crud-action">
                                </div>
                                <x-crud-actions
                                    :instanceItem="$categorie_instance"
                                    :createPermission="'create-categorie'"
                                    :createRoute="route('categories.create')"
                                    :createText="__('Ajouter')"
                                    :importPermission="'import-categorie'"
                                    :importRoute="route('categories.import')"
                                    :importText="__('Importer')"
                                    :exportPermission="'export-categorie'"
                                    :exportXlsxRoute="route('categories.export', ['format' => 'xlsx'])"
                                    :exportCsvRoute="route('categories.export', ['format' => 'csv']) "
                                    :exportText="__('Exporter')"
                                    :viewTypes="$categorie_viewTypes"
                                    :viewType="$categorie_viewType"
                                    :total="$categories_total"
                                />
                            </div>


                        
                        </div>
                    </div>
                </div>
                @show
                @section('categorie-crud-filters')
                <div class="card-header">
                    <form id="categorie-crud-filter-form" method="GET" class="row">
                        <x-filter-group count="{{count($categories_filters ?? [])}}">
                            <!-- Filtres spécifiques -->
                            @foreach ($categories_filters as $filter)
                                <x-filter-field 
                                    :label="$filter['label']" 
                                    :type="$filter['type']" 
                                    :field="$filter['field']" 
                                    :options="$filter['options'] ?? []"
                                    :placeholder="ucfirst(str_replace('_', ' ', $filter['field']))" 
                                    :targetDynamicDropdown="isset($filter['targetDynamicDropdown']) ? $filter['targetDynamicDropdown'] : null"
                                    :targetDynamicDropdownApiUrl="isset($filter['targetDynamicDropdownApiUrl']) ? $filter['targetDynamicDropdownApiUrl'] : null" 
                                    :targetDynamicDropdownFilter="isset($filter['targetDynamicDropdownFilter']) ? $filter['targetDynamicDropdownFilter'] : null" />
                            @endforeach
                        </x-filter-group>
                        @section('categorie-crud-search-bar')
                        <div id="categorie-crud-search-bar"
                            class="{{ count($categories_filters) > 0 ? 'col-md-2' : 'col-md-6 mx-auto' }} text-md-right text-left">
                            <x-search-bar
                                :search="request('categories_search')"
                                name="categories_search"
                                id="categories_search"
                                placeholder="Recherche ..."
                            />
                        </div>
                        @show
                    </form>
                </div>
                @show
                <div id="categorie-data-container" class="data-container">
                    @if($categorie_viewType != "widgets")
                    @include("PkgBlog::categorie._$categorie_viewType")
                    @endif
                </div>
                @section('categorie-crud-bulk-actions')
                <div class="crud-bulk-action d-none align-items-center justify-content-between">
                    <span class="bulk-selected-count-container">
                        <strong><span class="bulk-selected-count">0</span> {{ __('élément(s) sélectionné(s)') }}</strong>
                    </span>
                    <span>
                    @can("edit-categorie")
                    <button 
                        class="btn btn-sm btn-info bulkActionButton" 
                        data-action-type="modal"
                        data-url="{{ route('categories.bulkEdit') }}" 
                        data-method="GET">
                        <i class="fas fa-edit"></i> {{ __('Modifier') }}
                    </button>
                    @endcan
                    @can('destroy-categorie')
                    <button 
                    class="btn btn-sm btn-outline-danger bulkActionButton" 
                    data-url="{{ route('categories.bulkDelete') }}" 
                    data-method="POST" 
                    data-action-type="ajax"
                    data-confirm="Confirmez-vous la suppression des éléments sélectionnés ?">
                    <i class="fas fa-trash-alt"></i> {{ __('Supprimer') }}
                    </button>
                    @endcan
                    </span>
                </div>
                @show
            </div>
        </div>
    </section>
     <section id="categorie-data-container-out" >
        @if($categorie_viewType == "widgets")
        @include("PkgBlog::categorie._$categorie_viewType")
        @endif
    </section>
    @show
</div>