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
        entity_name: 'seanceFormation',
        contextKey: '{{ isset($contextKey) ? $contextKey : 'seanceFormation.index' }}', 
        filterFormSelector: '#seanceFormation-crud-filter-form',
        crudSelector: '#seanceFormation-crud',
        tableSelector: '#seanceFormation-data-container',
        formSelector: '#seanceFormationForm',
        indexUrl: '{{ route('seanceFormations.index') }}', 
        getUserNotificationsUrl: '{{route('notifications.getUserNotifications')}}',
        createUrl: '{{ route('seanceFormations.create') }}',
        editUrl: '{{ route('seanceFormations.edit',  ['seanceFormation' => ':id']) }}',
        fieldMetaUrl: '{{ route('seanceFormations.field.meta',  ['id' => ':id', 'field' => ':field']) }}',
        patchInlineUrl: '{{ route('seanceFormations.patchInline',  ['id' => ':id']) }}',
        showUrl: '{{ route('seanceFormations.show',  ['seanceFormation' => ':id']) }}',
        getEntityUrl: '{{ route("seanceFormations.getById", ["id" => ":id"]) }}',
        storeUrl: '{{ route('seanceFormations.store') }}', 
        updateAttributesUrl: '{{ route('seanceFormations.updateAttributes') }}', 
        deleteUrl: '{{ route('seanceFormations.destroy',  ['seanceFormation' => ':id']) }}', 
        canEdit: @json(Auth::user()->can('edit-seanceFormation')),
        calculationUrl:  '{{ route('seanceFormations.dataCalcul') }}', 
        csrfToken: '{{ csrf_token() }}', // Jeton CSRF pour Laravel
        create_title: '{{__("Core::msg.add") . " : " . __("PkgAbsences::seanceFormation.singular") }}',
        edit_title: '{{__("Core::msg.edit") . " : " . __("PkgAbsences::seanceFormation.singular") }}',
    });
</script>
<script>
    if(!{{ isset($isMany) && $isMany ? 'true' : 'false' }}){
        window.modalTitle = '{{ $seanceFormation_title }}'
    }
    window.contextState = @json($contextState);
    window.sessionState = @json($sessionState);
    window.viewState = @json($viewState);
</script>
<div id="seanceFormation-crud" class="crud">
    @section('seanceFormation-crud-header')
    @php
        $package = __("PkgAbsences::PkgAbsences.name");
       $titre = __("PkgAbsences::seanceFormation.singular");
    @endphp
    <x-crud-header 
        id="seanceFormation-crud-header" icon="fas fa-chalkboard-teacher"  
        iconColor="text-info"
        title="{{ $seanceFormation_title }}"
        :breadcrumbs="[
            ['label' => $package, 'url' => '#'],
            ['label' => $titre]
        ]"
    />
    @show
    @section('seanceFormation-crud-table')
    <section id="seanceFormation-crud-table" class="content crud-table">
        <div class="container-fluid">
            <div class="card card-outline card-info " id="card_crud">
                @section('seanceFormation-crud-stats-bar')
                <div class="card-header">
                    <div class="row">
                        <!-- Statistiques et Actions -->
                        <div class="col-sm-8">
                            <x-crud-stats-summary
                                icon="fas fa-chart-bar text-info"
                                :stats="$seanceFormations_stats"
                            />
                            <x-crud-context-badges :scopeVariables="$scopeVariables ?? []" />
                        </div>
                        <div class="col-sm-4">
                            <div class="d-flex align-items-center justify-content-end">
                        
                                <div class="actions d-flex align-items-center crud-action">
                                </div>
                                <x-crud-actions
                                    :instanceItem="$seanceFormation_instance"
                                    :createPermission="'create-seanceFormation'"
                                    :createRoute="route('seanceFormations.create')"
                                    :createText="__('Ajouter')"
                                    :importPermission="'import-seanceFormation'"
                                    :importRoute="route('seanceFormations.import')"
                                    :importText="__('Importer')"
                                    :exportPermission="'export-seanceFormation'"
                                    :exportXlsxRoute="route('seanceFormations.export', ['format' => 'xlsx'])"
                                    :exportCsvRoute="route('seanceFormations.export', ['format' => 'csv']) "
                                    :exportText="__('Exporter')"
                                    :viewTypes="$seanceFormation_viewTypes"
                                    :viewType="$seanceFormation_viewType"
                                    :total="$seanceFormations_total"
                                />
                            </div>


                        
                        </div>
                    </div>
                </div>
                @show
                @section('seanceFormation-crud-filters')
                <div class="card-header">
                    <form id="seanceFormation-crud-filter-form" method="GET" class="row">
                        <x-filter-group count="{{count($seanceFormations_filters ?? [])}}">
                            <!-- Filtres spécifiques -->
                            @foreach ($seanceFormations_filters as $filter)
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
                        @section('seanceFormation-crud-search-bar')
                        <div id="seanceFormation-crud-search-bar"
                            class="{{ count($seanceFormations_filters) > 0 ? 'col-md-2' : 'col-md-6 mx-auto' }} text-md-right text-left">
                            <x-search-bar
                                :search="request('seanceFormations_search')"
                                name="seanceFormations_search"
                                id="seanceFormations_search"
                                placeholder="Recherche ..."
                            />
                        </div>
                        @show
                    </form>
                </div>
                @show
                <div id="seanceFormation-data-container" class="data-container">
                    @if($seanceFormation_viewType != "widgets")
                    @include("PkgAbsences::seanceFormation._$seanceFormation_viewType")
                    @endif
                </div>
                @section('seanceFormation-crud-bulk-actions')
                <div class="crud-bulk-action d-none align-items-center justify-content-between">
                    <span class="bulk-selected-count-container">
                        <strong><span class="bulk-selected-count">0</span> {{ __('élément(s) sélectionné(s)') }}</strong>
                    </span>
                    <span>
                    @can("edit-seanceFormation")
                    <button 
                        class="btn btn-sm btn-info bulkActionButton" 
                        data-action-type="modal"
                        data-url="{{ route('seanceFormations.bulkEdit') }}" 
                        data-method="GET">
                        <i class="fas fa-edit"></i> {{ __('Modifier') }}
                    </button>
                    @endcan
                    @can('destroy-seanceFormation')
                    <button 
                    class="btn btn-sm btn-outline-danger bulkActionButton" 
                    data-url="{{ route('seanceFormations.bulkDelete') }}" 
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
     <section id="seanceFormation-data-container-out" >
        @if($seanceFormation_viewType == "widgets")
        @include("PkgAbsences::seanceFormation._$seanceFormation_viewType")
        @endif
    </section>
    @show
</div>