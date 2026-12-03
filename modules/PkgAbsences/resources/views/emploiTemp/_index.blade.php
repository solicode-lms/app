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
        entity_name: 'emploiTemp',
        contextKey: '{{ isset($contextKey) ? $contextKey : 'emploiTemp.index' }}', 
        filterFormSelector: '#emploiTemp-crud-filter-form',
        crudSelector: '#emploiTemp-crud',
        tableSelector: '#emploiTemp-data-container',
        formSelector: '#emploiTempForm',
        indexUrl: '{{ route('emploiTemps.index') }}', 
        getUserNotificationsUrl: '{{route('notifications.getUserNotifications')}}',
        createUrl: '{{ route('emploiTemps.create') }}',
        editUrl: '{{ route('emploiTemps.edit',  ['emploiTemp' => ':id']) }}',
        fieldMetaUrl: '{{ route('emploiTemps.field.meta',  ['id' => ':id', 'field' => ':field']) }}',
        patchInlineUrl: '{{ route('emploiTemps.patchInline',  ['id' => ':id']) }}',
        showUrl: '{{ route('emploiTemps.show',  ['emploiTemp' => ':id']) }}',
        getEntityUrl: '{{ route("emploiTemps.getById", ["id" => ":id"]) }}',
        storeUrl: '{{ route('emploiTemps.store') }}', 
        updateAttributesUrl: '{{ route('emploiTemps.updateAttributes') }}', 
        deleteUrl: '{{ route('emploiTemps.destroy',  ['emploiTemp' => ':id']) }}', 
        canEdit: @json(Auth::user()->can('edit-emploiTemp')),
        calculationUrl:  '{{ route('emploiTemps.dataCalcul') }}', 
        csrfToken: '{{ csrf_token() }}', // Jeton CSRF pour Laravel
        create_title: '{{__("Core::msg.add") . " : " . __("PkgAbsences::emploiTemp.singular") }}',
        edit_title: '{{__("Core::msg.edit") . " : " . __("PkgAbsences::emploiTemp.singular") }}',
    });
</script>
<script>
    if(!{{ isset($isMany) && $isMany ? 'true' : 'false' }}){
        window.modalTitle = '{{ $emploiTemp_title }}'
    }
    window.contextState = @json($contextState);
    window.sessionState = @json($sessionState);
    window.viewState = @json($viewState);
</script>
<div id="emploiTemp-crud" class="crud">
    @section('emploiTemp-crud-header')
    @php
        $package = __("PkgAbsences::PkgAbsences.name");
       $titre = __("PkgAbsences::emploiTemp.singular");
    @endphp
    <x-crud-header 
        id="emploiTemp-crud-header" icon="fas fa-calendar-alt"  
        iconColor="text-info"
        title="{{ $emploiTemp_title }}"
        :breadcrumbs="[
            ['label' => $package, 'url' => '#'],
            ['label' => $titre]
        ]"
    />
    @show
    @section('emploiTemp-crud-table')
    <section id="emploiTemp-crud-table" class="content crud-table">
        <div class="container-fluid">
            <div class="card card-outline card-info " id="card_crud">
                @section('emploiTemp-crud-stats-bar')
                <div class="card-header">
                    <div class="row">
                        <!-- Statistiques et Actions -->
                        <div class="col-sm-8">
                            <x-crud-stats-summary
                                icon="fas fa-chart-bar text-info"
                                :stats="$emploiTemps_stats"
                            />
                            <x-crud-context-badges :scopeVariables="$scopeVariables ?? []" />
                        </div>
                        <div class="col-sm-4">
                            <div class="d-flex align-items-center justify-content-end">
                        
                                <div class="actions d-flex align-items-center crud-action">
                                </div>
                                <x-crud-actions
                                    :instanceItem="$emploiTemp_instance"
                                    :createPermission="'create-emploiTemp'"
                                    :createRoute="route('emploiTemps.create')"
                                    :createText="__('Ajouter')"
                                    :importPermission="'import-emploiTemp'"
                                    :importRoute="route('emploiTemps.import')"
                                    :importText="__('Importer')"
                                    :exportPermission="'export-emploiTemp'"
                                    :exportXlsxRoute="route('emploiTemps.export', ['format' => 'xlsx'])"
                                    :exportCsvRoute="route('emploiTemps.export', ['format' => 'csv']) "
                                    :exportText="__('Exporter')"
                                    :viewTypes="$emploiTemp_viewTypes"
                                    :viewType="$emploiTemp_viewType"
                                    :total="$emploiTemps_total"
                                />
                            </div>


                        
                        </div>
                    </div>
                </div>
                @show
                @section('emploiTemp-crud-filters')
                <div class="card-header">
                    <form id="emploiTemp-crud-filter-form" method="GET" class="row">
                        <x-filter-group count="{{count($emploiTemps_filters ?? [])}}">
                            <!-- Filtres spécifiques -->
                            @foreach ($emploiTemps_filters as $filter)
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
                        @section('emploiTemp-crud-search-bar')
                        <div id="emploiTemp-crud-search-bar"
                            class="{{ count($emploiTemps_filters) > 0 ? 'col-md-2' : 'col-md-6 mx-auto' }} text-md-right text-left">
                            <x-search-bar
                                :search="request('emploiTemps_search')"
                                name="emploiTemps_search"
                                id="emploiTemps_search"
                                placeholder="Recherche ..."
                            />
                        </div>
                        @show
                    </form>
                </div>
                @show
                <div id="emploiTemp-data-container" class="data-container">
                    @if($emploiTemp_viewType != "widgets")
                    @include("PkgAbsences::emploiTemp._$emploiTemp_viewType")
                    @endif
                </div>
                @section('emploiTemp-crud-bulk-actions')
                <div class="crud-bulk-action d-none align-items-center justify-content-between">
                    <span class="bulk-selected-count-container">
                        <strong><span class="bulk-selected-count">0</span> {{ __('élément(s) sélectionné(s)') }}</strong>
                    </span>
                    <span>
                    @can("edit-emploiTemp")
                    <button 
                        class="btn btn-sm btn-info bulkActionButton" 
                        data-action-type="modal"
                        data-url="{{ route('emploiTemps.bulkEdit') }}" 
                        data-method="GET">
                        <i class="fas fa-edit"></i> {{ __('Modifier') }}
                    </button>
                    @endcan
                    @can('destroy-emploiTemp')
                    <button 
                    class="btn btn-sm btn-outline-danger bulkActionButton" 
                    data-url="{{ route('emploiTemps.bulkDelete') }}" 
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
     <section id="emploiTemp-data-container-out" >
        @if($emploiTemp_viewType == "widgets")
        @include("PkgAbsences::emploiTemp._$emploiTemp_viewType")
        @endif
    </section>
    @show
</div>