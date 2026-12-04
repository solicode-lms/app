{{-- Ce fichier est maintenu par ESSARRAJ Fouad --}}


<script>
    window.crudModalManagersConfig = window.crudModalManagersConfig || [];
    window.crudModalManagersConfig.push({
        edit_has_many: {{ !isset($edit_has_many)? 'false' :  ($edit_has_many ? "true": "false") }},
        afterCreateAction: '{{ !isset($afterCreateAction)? '' :  $afterCreateAction }}',
        isMany: {{ isset($isMany) && $isMany ? 'true' : 'false' }},
        data_calcul : {{ isset($data_calcul) && $data_calcul ? 'true' : 'false' }},
        parent_manager_id: {!! isset($parent_manager_id) ? "'$parent_manager_id'" : 'null' !!},
        editOnFullScreen : false,
        entity_name: 'article',
        contextKey: '{{ isset($contextKey) ? $contextKey : 'article.index' }}', 
        filterFormSelector: '#article-crud-filter-form',
        crudSelector: '#article-crud',
        tableSelector: '#article-data-container',
        formSelector: '#articleForm',
        indexUrl: '{{ route('articles.index') }}', 
        getUserNotificationsUrl: '{{route('notifications.getUserNotifications')}}',
        createUrl: '{{ route('articles.create') }}',
        editUrl: '{{ route('articles.edit',  ['article' => ':id']) }}',
        fieldMetaUrl: '{{ route('articles.field.meta',  ['id' => ':id', 'field' => ':field']) }}',
        patchInlineUrl: '{{ route('articles.patchInline',  ['id' => ':id']) }}',
        showUrl: '{{ route('articles.show',  ['article' => ':id']) }}',
        getEntityUrl: '{{ route("articles.getById", ["id" => ":id"]) }}',
        storeUrl: '{{ route('articles.store') }}', 
        updateAttributesUrl: '{{ route('articles.updateAttributes') }}', 
        deleteUrl: '{{ route('articles.destroy',  ['article' => ':id']) }}', 
        canEdit: @json(Auth::user()->can('edit-article')),
        calculationUrl:  '{{ route('articles.dataCalcul') }}', 
        csrfToken: '{{ csrf_token() }}', // Jeton CSRF pour Laravel
        create_title: '{{__("Core::msg.add") . " : " . __("PkgBlog::article.singular") }}',
        edit_title: '{{__("Core::msg.edit") . " : " . __("PkgBlog::article.singular") }}',
    });
</script>
<script>
    if(!{{ isset($isMany) && $isMany ? 'true' : 'false' }}){
        window.modalTitle = '{{ $article_title }}'
    }
    window.contextState = @json($contextState);
    window.sessionState = @json($sessionState);
    window.viewState = @json($viewState);
</script>
<div id="article-crud" class="crud">
    @section('article-crud-header')
    @php
        $package = __("PkgBlog::PkgBlog.name");
       $titre = __("PkgBlog::article.singular");
    @endphp
    <x-crud-header 
        id="article-crud-header" icon="fas fa-table"  
        iconColor="text-info"
        title="{{ $article_title }}"
        :breadcrumbs="[
            ['label' => $package, 'url' => '#'],
            ['label' => $titre]
        ]"
    />
    @show
    @section('article-crud-table')
    <section id="article-crud-table" class="content crud-table">
        <div class="container-fluid">
            <div class="card card-outline card-info " id="card_crud">
                @section('article-crud-stats-bar')
                <div class="card-header">
                    <div class="row">
                        <!-- Statistiques et Actions -->
                        <div class="col-sm-8">
                            <x-crud-stats-summary
                                icon="fas fa-chart-bar text-info"
                                :stats="$articles_stats"
                            />
                            <x-crud-context-badges :scopeVariables="$scopeVariables ?? []" />
                        </div>
                        <div class="col-sm-4">
                            <div class="d-flex align-items-center justify-content-end">
                        
                                <div class="actions d-flex align-items-center crud-action">
                                </div>
                                <x-crud-actions
                                    :instanceItem="$article_instance"
                                    :createPermission="'create-article'"
                                    :createRoute="route('articles.create')"
                                    :createText="__('Ajouter')"
                                    :importPermission="'import-article'"
                                    :importRoute="route('articles.import')"
                                    :importText="__('Importer')"
                                    :exportPermission="'export-article'"
                                    :exportXlsxRoute="route('articles.export', ['format' => 'xlsx'])"
                                    :exportCsvRoute="route('articles.export', ['format' => 'csv']) "
                                    :exportText="__('Exporter')"
                                    :viewTypes="$article_viewTypes"
                                    :viewType="$article_viewType"
                                    :total="$articles_total"
                                />
                            </div>


                        
                        </div>
                    </div>
                </div>
                @show
                @section('article-crud-filters')
                <div class="card-header">
                    <form id="article-crud-filter-form" method="GET" class="row">
                        <x-filter-group count="{{count($articles_filters ?? [])}}">
                            <!-- Filtres spécifiques -->
                            @foreach ($articles_filters as $filter)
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
                        @section('article-crud-search-bar')
                        <div id="article-crud-search-bar"
                            class="{{ count($articles_filters) > 0 ? 'col-md-2' : 'col-md-6 mx-auto' }} text-md-right text-left">
                            <x-search-bar
                                :search="request('articles_search')"
                                name="articles_search"
                                id="articles_search"
                                placeholder="Recherche ..."
                            />
                        </div>
                        @show
                    </form>
                </div>
                @show
                <div id="article-data-container" class="data-container">
                    @if($article_viewType != "widgets")
                    @include("PkgBlog::article._$article_viewType")
                    @endif
                </div>
                @section('article-crud-bulk-actions')
                <div class="crud-bulk-action d-none align-items-center justify-content-between">
                    <span class="bulk-selected-count-container">
                        <strong><span class="bulk-selected-count">0</span> {{ __('élément(s) sélectionné(s)') }}</strong>
                    </span>
                    <span>
                    @can("edit-article")
                    <button 
                        class="btn btn-sm btn-info bulkActionButton" 
                        data-action-type="modal"
                        data-url="{{ route('articles.bulkEdit') }}" 
                        data-method="GET">
                        <i class="fas fa-edit"></i> {{ __('Modifier') }}
                    </button>
                    @endcan
                    @can('destroy-article')
                    <button 
                    class="btn btn-sm btn-outline-danger bulkActionButton" 
                    data-url="{{ route('articles.bulkDelete') }}" 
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
     <section id="article-data-container-out" >
        @if($article_viewType == "widgets")
        @include("PkgBlog::article._$article_viewType")
        @endif
    </section>
    @show
</div>