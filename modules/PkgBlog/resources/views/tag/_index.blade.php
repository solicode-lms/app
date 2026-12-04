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
        entity_name: 'tag',
        contextKey: '{{ isset($contextKey) ? $contextKey : 'tag.index' }}', 
        filterFormSelector: '#tag-crud-filter-form',
        crudSelector: '#tag-crud',
        tableSelector: '#tag-data-container',
        formSelector: '#tagForm',
        indexUrl: '{{ route('tags.index') }}', 
        getUserNotificationsUrl: '{{route('notifications.getUserNotifications')}}',
        createUrl: '{{ route('tags.create') }}',
        editUrl: '{{ route('tags.edit',  ['tag' => ':id']) }}',
        fieldMetaUrl: '{{ route('tags.field.meta',  ['id' => ':id', 'field' => ':field']) }}',
        patchInlineUrl: '{{ route('tags.patchInline',  ['id' => ':id']) }}',
        showUrl: '{{ route('tags.show',  ['tag' => ':id']) }}',
        getEntityUrl: '{{ route("tags.getById", ["id" => ":id"]) }}',
        storeUrl: '{{ route('tags.store') }}', 
        updateAttributesUrl: '{{ route('tags.updateAttributes') }}', 
        deleteUrl: '{{ route('tags.destroy',  ['tag' => ':id']) }}', 
        canEdit: @json(Auth::user()->can('edit-tag')),
        calculationUrl:  '{{ route('tags.dataCalcul') }}', 
        csrfToken: '{{ csrf_token() }}', // Jeton CSRF pour Laravel
        create_title: '{{__("Core::msg.add") . " : " . __("PkgBlog::tag.singular") }}',
        edit_title: '{{__("Core::msg.edit") . " : " . __("PkgBlog::tag.singular") }}',
    });
</script>
<script>
    if(!{{ isset($isMany) && $isMany ? 'true' : 'false' }}){
        window.modalTitle = '{{ $tag_title }}'
    }
    window.contextState = @json($contextState);
    window.sessionState = @json($sessionState);
    window.viewState = @json($viewState);
</script>
<div id="tag-crud" class="crud">
    @section('tag-crud-header')
    @php
        $package = __("PkgBlog::PkgBlog.name");
       $titre = __("PkgBlog::tag.singular");
    @endphp
    <x-crud-header 
        id="tag-crud-header" icon="fas fa-table"  
        iconColor="text-info"
        title="{{ $tag_title }}"
        :breadcrumbs="[
            ['label' => $package, 'url' => '#'],
            ['label' => $titre]
        ]"
    />
    @show
    @section('tag-crud-table')
    <section id="tag-crud-table" class="content crud-table">
        <div class="container-fluid">
            <div class="card card-outline card-info " id="card_crud">
                @section('tag-crud-stats-bar')
                <div class="card-header">
                    <div class="row">
                        <!-- Statistiques et Actions -->
                        <div class="col-sm-8">
                            <x-crud-stats-summary
                                icon="fas fa-chart-bar text-info"
                                :stats="$tags_stats"
                            />
                            <x-crud-context-badges :scopeVariables="$scopeVariables ?? []" />
                        </div>
                        <div class="col-sm-4">
                            <div class="d-flex align-items-center justify-content-end">
                        
                                <div class="actions d-flex align-items-center crud-action">
                                </div>
                                <x-crud-actions
                                    :instanceItem="$tag_instance"
                                    :createPermission="'create-tag'"
                                    :createRoute="route('tags.create')"
                                    :createText="__('Ajouter')"
                                    :importPermission="'import-tag'"
                                    :importRoute="route('tags.import')"
                                    :importText="__('Importer')"
                                    :exportPermission="'export-tag'"
                                    :exportXlsxRoute="route('tags.export', ['format' => 'xlsx'])"
                                    :exportCsvRoute="route('tags.export', ['format' => 'csv']) "
                                    :exportText="__('Exporter')"
                                    :viewTypes="$tag_viewTypes"
                                    :viewType="$tag_viewType"
                                    :total="$tags_total"
                                />
                            </div>


                        
                        </div>
                    </div>
                </div>
                @show
                @section('tag-crud-filters')
                <div class="card-header">
                    <form id="tag-crud-filter-form" method="GET" class="row">
                        <x-filter-group count="{{count($tags_filters ?? [])}}">
                            <!-- Filtres spécifiques -->
                            @foreach ($tags_filters as $filter)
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
                        @section('tag-crud-search-bar')
                        <div id="tag-crud-search-bar"
                            class="{{ count($tags_filters) > 0 ? 'col-md-2' : 'col-md-6 mx-auto' }} text-md-right text-left">
                            <x-search-bar
                                :search="request('tags_search')"
                                name="tags_search"
                                id="tags_search"
                                placeholder="Recherche ..."
                            />
                        </div>
                        @show
                    </form>
                </div>
                @show
                <div id="tag-data-container" class="data-container">
                    @if($tag_viewType != "widgets")
                    @include("PkgBlog::tag._$tag_viewType")
                    @endif
                </div>
                @section('tag-crud-bulk-actions')
                <div class="crud-bulk-action d-none align-items-center justify-content-between">
                    <span class="bulk-selected-count-container">
                        <strong><span class="bulk-selected-count">0</span> {{ __('élément(s) sélectionné(s)') }}</strong>
                    </span>
                    <span>
                    @can("edit-tag")
                    <button 
                        class="btn btn-sm btn-info bulkActionButton" 
                        data-action-type="modal"
                        data-url="{{ route('tags.bulkEdit') }}" 
                        data-method="GET">
                        <i class="fas fa-edit"></i> {{ __('Modifier') }}
                    </button>
                    @endcan
                    @can('destroy-tag')
                    <button 
                    class="btn btn-sm btn-outline-danger bulkActionButton" 
                    data-url="{{ route('tags.bulkDelete') }}" 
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
     <section id="tag-data-container-out" >
        @if($tag_viewType == "widgets")
        @include("PkgBlog::tag._$tag_viewType")
        @endif
    </section>
    @show
</div>