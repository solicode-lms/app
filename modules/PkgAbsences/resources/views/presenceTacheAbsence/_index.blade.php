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
        entity_name: 'presenceTacheAbsence',
        contextKey: '{{ isset($contextKey) ? $contextKey : 'presenceTacheAbsence.index' }}', 
        filterFormSelector: '#presenceTacheAbsence-crud-filter-form',
        crudSelector: '#presenceTacheAbsence-crud',
        tableSelector: '#presenceTacheAbsence-data-container',
        formSelector: '#presenceTacheAbsenceForm',
        indexUrl: '{{ route('presenceTacheAbsences.index') }}', 
        getUserNotificationsUrl: '{{route('notifications.getUserNotifications')}}',
        createUrl: '{{ route('presenceTacheAbsences.create') }}',
        editUrl: '{{ route('presenceTacheAbsences.edit',  ['presenceTacheAbsence' => ':id']) }}',
        fieldMetaUrl: '{{ route('presenceTacheAbsences.field.meta',  ['id' => ':id', 'field' => ':field']) }}',
        patchInlineUrl: '{{ route('presenceTacheAbsences.patchInline',  ['id' => ':id']) }}',
        showUrl: '{{ route('presenceTacheAbsences.show',  ['presenceTacheAbsence' => ':id']) }}',
        getEntityUrl: '{{ route("presenceTacheAbsences.getById", ["id" => ":id"]) }}',
        storeUrl: '{{ route('presenceTacheAbsences.store') }}', 
        updateAttributesUrl: '{{ route('presenceTacheAbsences.updateAttributes') }}', 
        deleteUrl: '{{ route('presenceTacheAbsences.destroy',  ['presenceTacheAbsence' => ':id']) }}', 
        canEdit: @json(Auth::user()->can('edit-presenceTacheAbsence')),
        calculationUrl:  '{{ route('presenceTacheAbsences.dataCalcul') }}', 
        csrfToken: '{{ csrf_token() }}', // Jeton CSRF pour Laravel
        create_title: '{{__("Core::msg.add") . " : " . __("PkgAbsences::presenceTacheAbsence.singular") }}',
        edit_title: '{{__("Core::msg.edit") . " : " . __("PkgAbsences::presenceTacheAbsence.singular") }}',
    });
</script>
<script>
    if(!{{ isset($isMany) && $isMany ? 'true' : 'false' }}){
        window.modalTitle = '{{ $presenceTacheAbsence_title }}'
    }
    window.contextState = @json($contextState);
    window.sessionState = @json($sessionState);
    window.viewState = @json($viewState);
</script>
<div id="presenceTacheAbsence-crud" class="crud">
    @section('presenceTacheAbsence-crud-header')
    @php
        $package = __("PkgAbsences::PkgAbsences.name");
       $titre = __("PkgAbsences::presenceTacheAbsence.singular");
    @endphp
    <x-crud-header 
        id="presenceTacheAbsence-crud-header" icon="fas fa-table"  
        iconColor="text-info"
        title="{{ $presenceTacheAbsence_title }}"
        :breadcrumbs="[
            ['label' => $package, 'url' => '#'],
            ['label' => $titre]
        ]"
    />
    @show
    @section('presenceTacheAbsence-crud-table')
    <section id="presenceTacheAbsence-crud-table" class="content crud-table">
        <div class="container-fluid">
            <div class="card card-outline card-info " id="card_crud">
                @section('presenceTacheAbsence-crud-stats-bar')
                <div class="card-header">
                    <div class="row">
                        <!-- Statistiques et Actions -->
                        <div class="col-sm-8">
                            <x-crud-stats-summary
                                icon="fas fa-chart-bar text-info"
                                :stats="$presenceTacheAbsences_stats"
                            />
                            <x-crud-context-badges :scopeVariables="$scopeVariables ?? []" />
                        </div>
                        <div class="col-sm-4">
                            <div class="d-flex align-items-center justify-content-end">
                        
                                <div class="actions d-flex align-items-center crud-action">
                                </div>
                                <x-crud-actions
                                    :instanceItem="$presenceTacheAbsence_instance"
                                    :createPermission="'create-presenceTacheAbsence'"
                                    :createRoute="route('presenceTacheAbsences.create')"
                                    :createText="__('Ajouter')"
                                    :importPermission="'import-presenceTacheAbsence'"
                                    :importRoute="route('presenceTacheAbsences.import')"
                                    :importText="__('Importer')"
                                    :exportPermission="'export-presenceTacheAbsence'"
                                    :exportXlsxRoute="route('presenceTacheAbsences.export', ['format' => 'xlsx'])"
                                    :exportCsvRoute="route('presenceTacheAbsences.export', ['format' => 'csv']) "
                                    :exportText="__('Exporter')"
                                    :viewTypes="$presenceTacheAbsence_viewTypes"
                                    :viewType="$presenceTacheAbsence_viewType"
                                    :total="$presenceTacheAbsences_total"
                                />
                            </div>


                        
                        </div>
                    </div>
                </div>
                @show
                @section('presenceTacheAbsence-crud-filters')
                <div class="card-header">
                    <form id="presenceTacheAbsence-crud-filter-form" method="GET" class="row">
                        <x-filter-group count="{{count($presenceTacheAbsences_filters ?? [])}}">
                            <!-- Filtres spécifiques -->
                            @foreach ($presenceTacheAbsences_filters as $filter)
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
                        @section('presenceTacheAbsence-crud-search-bar')
                        <div id="presenceTacheAbsence-crud-search-bar"
                            class="{{ count($presenceTacheAbsences_filters) > 0 ? 'col-md-2' : 'col-md-6 mx-auto' }} text-md-right text-left">
                            <x-search-bar
                                :search="request('presenceTacheAbsences_search')"
                                name="presenceTacheAbsences_search"
                                id="presenceTacheAbsences_search"
                                placeholder="Recherche ..."
                            />
                        </div>
                        @show
                    </form>
                </div>
                @show
                <div id="presenceTacheAbsence-data-container" class="data-container">
                    @if($presenceTacheAbsence_viewType != "widgets")
                    @include("PkgAbsences::presenceTacheAbsence._$presenceTacheAbsence_viewType")
                    @endif
                </div>
                @section('presenceTacheAbsence-crud-bulk-actions')
                <div class="crud-bulk-action d-none align-items-center justify-content-between">
                    <span class="bulk-selected-count-container">
                        <strong><span class="bulk-selected-count">0</span> {{ __('élément(s) sélectionné(s)') }}</strong>
                    </span>
                    <span>
                    @can("edit-presenceTacheAbsence")
                    <button 
                        class="btn btn-sm btn-info bulkActionButton" 
                        data-action-type="modal"
                        data-url="{{ route('presenceTacheAbsences.bulkEdit') }}" 
                        data-method="GET">
                        <i class="fas fa-edit"></i> {{ __('Modifier') }}
                    </button>
                    @endcan
                    @can('destroy-presenceTacheAbsence')
                    <button 
                    class="btn btn-sm btn-outline-danger bulkActionButton" 
                    data-url="{{ route('presenceTacheAbsences.bulkDelete') }}" 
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
     <section id="presenceTacheAbsence-data-container-out" >
        @if($presenceTacheAbsence_viewType == "widgets")
        @include("PkgAbsences::presenceTacheAbsence._$presenceTacheAbsence_viewType")
        @endif
    </section>
    @show
</div>