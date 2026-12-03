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
        entity_name: 'seancePlanning',
        contextKey: '{{ isset($contextKey) ? $contextKey : 'seancePlanning.index' }}', 
        filterFormSelector: '#seancePlanning-crud-filter-form',
        crudSelector: '#seancePlanning-crud',
        tableSelector: '#seancePlanning-data-container',
        formSelector: '#seancePlanningForm',
        indexUrl: '{{ route('seancePlannings.index') }}', 
        getUserNotificationsUrl: '{{route('notifications.getUserNotifications')}}',
        createUrl: '{{ route('seancePlannings.create') }}',
        editUrl: '{{ route('seancePlannings.edit',  ['seancePlanning' => ':id']) }}',
        fieldMetaUrl: '{{ route('seancePlannings.field.meta',  ['id' => ':id', 'field' => ':field']) }}',
        patchInlineUrl: '{{ route('seancePlannings.patchInline',  ['id' => ':id']) }}',
        showUrl: '{{ route('seancePlannings.show',  ['seancePlanning' => ':id']) }}',
        getEntityUrl: '{{ route("seancePlannings.getById", ["id" => ":id"]) }}',
        storeUrl: '{{ route('seancePlannings.store') }}', 
        updateAttributesUrl: '{{ route('seancePlannings.updateAttributes') }}', 
        deleteUrl: '{{ route('seancePlannings.destroy',  ['seancePlanning' => ':id']) }}', 
        canEdit: @json(Auth::user()->can('edit-seancePlanning')),
        calculationUrl:  '{{ route('seancePlannings.dataCalcul') }}', 
        csrfToken: '{{ csrf_token() }}', // Jeton CSRF pour Laravel
        create_title: '{{__("Core::msg.add") . " : " . __("PkgAbsences::seancePlanning.singular") }}',
        edit_title: '{{__("Core::msg.edit") . " : " . __("PkgAbsences::seancePlanning.singular") }}',
    });
</script>
<script>
    if(!{{ isset($isMany) && $isMany ? 'true' : 'false' }}){
        window.modalTitle = '{{ $seancePlanning_title }}'
    }
    window.contextState = @json($contextState);
    window.sessionState = @json($sessionState);
    window.viewState = @json($viewState);
</script>
<div id="seancePlanning-crud" class="crud">
    @section('seancePlanning-crud-header')
    @php
        $package = __("PkgAbsences::PkgAbsences.name");
       $titre = __("PkgAbsences::seancePlanning.singular");
    @endphp
    <x-crud-header 
        id="seancePlanning-crud-header" icon="fas fa-clock"  
        iconColor="text-info"
        title="{{ $seancePlanning_title }}"
        :breadcrumbs="[
            ['label' => $package, 'url' => '#'],
            ['label' => $titre]
        ]"
    />
    @show
    @section('seancePlanning-crud-table')
    <section id="seancePlanning-crud-table" class="content crud-table">
        <div class="container-fluid">
            <div class="card card-outline card-info " id="card_crud">
                @section('seancePlanning-crud-stats-bar')
                <div class="card-header">
                    <div class="row">
                        <!-- Statistiques et Actions -->
                        <div class="col-sm-8">
                            <x-crud-stats-summary
                                icon="fas fa-chart-bar text-info"
                                :stats="$seancePlannings_stats"
                            />
                            <x-crud-context-badges :scopeVariables="$scopeVariables ?? []" />
                        </div>
                        <div class="col-sm-4">
                            <div class="d-flex align-items-center justify-content-end">
                        
                                <div class="actions d-flex align-items-center crud-action">
                                </div>
                                <x-crud-actions
                                    :instanceItem="$seancePlanning_instance"
                                    :createPermission="'create-seancePlanning'"
                                    :createRoute="route('seancePlannings.create')"
                                    :createText="__('Ajouter')"
                                    :importPermission="'import-seancePlanning'"
                                    :importRoute="route('seancePlannings.import')"
                                    :importText="__('Importer')"
                                    :exportPermission="'export-seancePlanning'"
                                    :exportXlsxRoute="route('seancePlannings.export', ['format' => 'xlsx'])"
                                    :exportCsvRoute="route('seancePlannings.export', ['format' => 'csv']) "
                                    :exportText="__('Exporter')"
                                    :viewTypes="$seancePlanning_viewTypes"
                                    :viewType="$seancePlanning_viewType"
                                    :total="$seancePlannings_total"
                                />
                            </div>


                        
                        </div>
                    </div>
                </div>
                @show
                @section('seancePlanning-crud-filters')
                <div class="card-header">
                    <form id="seancePlanning-crud-filter-form" method="GET" class="row">
                        <x-filter-group count="{{count($seancePlannings_filters ?? [])}}">
                            <!-- Filtres spécifiques -->
                            @foreach ($seancePlannings_filters as $filter)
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
                        @section('seancePlanning-crud-search-bar')
                        <div id="seancePlanning-crud-search-bar"
                            class="{{ count($seancePlannings_filters) > 0 ? 'col-md-2' : 'col-md-6 mx-auto' }} text-md-right text-left">
                            <x-search-bar
                                :search="request('seancePlannings_search')"
                                name="seancePlannings_search"
                                id="seancePlannings_search"
                                placeholder="Recherche ..."
                            />
                        </div>
                        @show
                    </form>
                </div>
                @show
                <div id="seancePlanning-data-container" class="data-container">
                    @if($seancePlanning_viewType != "widgets")
                    @include("PkgAbsences::seancePlanning._$seancePlanning_viewType")
                    @endif
                </div>
                @section('seancePlanning-crud-bulk-actions')
                <div class="crud-bulk-action d-none align-items-center justify-content-between">
                    <span class="bulk-selected-count-container">
                        <strong><span class="bulk-selected-count">0</span> {{ __('élément(s) sélectionné(s)') }}</strong>
                    </span>
                    <span>
                    @can("edit-seancePlanning")
                    <button 
                        class="btn btn-sm btn-info bulkActionButton" 
                        data-action-type="modal"
                        data-url="{{ route('seancePlannings.bulkEdit') }}" 
                        data-method="GET">
                        <i class="fas fa-edit"></i> {{ __('Modifier') }}
                    </button>
                    @endcan
                    @can('destroy-seancePlanning')
                    <button 
                    class="btn btn-sm btn-outline-danger bulkActionButton" 
                    data-url="{{ route('seancePlannings.bulkDelete') }}" 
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
     <section id="seancePlanning-data-container-out" >
        @if($seancePlanning_viewType == "widgets")
        @include("PkgAbsences::seancePlanning._$seancePlanning_viewType")
        @endif
    </section>
    @show
</div>