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
        entity_name: 'presence',
        contextKey: '{{ isset($contextKey) ? $contextKey : 'presence.index' }}', 
        filterFormSelector: '#presence-crud-filter-form',
        crudSelector: '#presence-crud',
        tableSelector: '#presence-data-container',
        formSelector: '#presenceForm',
        indexUrl: '{{ route('presences.index') }}', 
        getUserNotificationsUrl: '{{route('notifications.getUserNotifications')}}',
        createUrl: '{{ route('presences.create') }}',
        editUrl: '{{ route('presences.edit',  ['presence' => ':id']) }}',
        fieldMetaUrl: '{{ route('presences.field.meta',  ['id' => ':id', 'field' => ':field']) }}',
        patchInlineUrl: '{{ route('presences.patchInline',  ['id' => ':id']) }}',
        showUrl: '{{ route('presences.show',  ['presence' => ':id']) }}',
        getEntityUrl: '{{ route("presences.getById", ["id" => ":id"]) }}',
        storeUrl: '{{ route('presences.store') }}', 
        updateAttributesUrl: '{{ route('presences.updateAttributes') }}', 
        deleteUrl: '{{ route('presences.destroy',  ['presence' => ':id']) }}', 
        canEdit: @json(Auth::user()->can('edit-presence')),
        calculationUrl:  '{{ route('presences.dataCalcul') }}', 
        csrfToken: '{{ csrf_token() }}', // Jeton CSRF pour Laravel
        create_title: '{{__("Core::msg.add") . " : " . __("PkgAbsences::presence.singular") }}',
        edit_title: '{{__("Core::msg.edit") . " : " . __("PkgAbsences::presence.singular") }}',
    });
</script>
<script>
    if(!{{ isset($isMany) && $isMany ? 'true' : 'false' }}){
        window.modalTitle = '{{ $presence_title }}'
    }
    window.contextState = @json($contextState);
    window.sessionState = @json($sessionState);
    window.viewState = @json($viewState);
</script>
<div id="presence-crud" class="crud">
    @section('presence-crud-header')
    @php
        $package = __("PkgAbsences::PkgAbsences.name");
       $titre = __("PkgAbsences::presence.singular");
    @endphp
    <x-crud-header 
        id="presence-crud-header" icon="fas fa-user-check"  
        iconColor="text-info"
        title="{{ $presence_title }}"
        :breadcrumbs="[
            ['label' => $package, 'url' => '#'],
            ['label' => $titre]
        ]"
    />
    @show
    @section('presence-crud-table')
    <section id="presence-crud-table" class="content crud-table">
        <div class="container-fluid">
            <div class="card card-outline card-info " id="card_crud">
                @section('presence-crud-stats-bar')
                <div class="card-header">
                    <div class="row">
                        <!-- Statistiques et Actions -->
                        <div class="col-sm-8">
                            <x-crud-stats-summary
                                icon="fas fa-chart-bar text-info"
                                :stats="$presences_stats"
                            />
                            <x-crud-context-badges :scopeVariables="$scopeVariables ?? []" />
                        </div>
                        <div class="col-sm-4">
                            <div class="d-flex align-items-center justify-content-end">
                        
                                <div class="actions d-flex align-items-center crud-action">
                                </div>
                                <x-crud-actions
                                    :instanceItem="$presence_instance"
                                    :createPermission="'create-presence'"
                                    :createRoute="route('presences.create')"
                                    :createText="__('Ajouter')"
                                    :importPermission="'import-presence'"
                                    :importRoute="route('presences.import')"
                                    :importText="__('Importer')"
                                    :exportPermission="'export-presence'"
                                    :exportXlsxRoute="route('presences.export', ['format' => 'xlsx'])"
                                    :exportCsvRoute="route('presences.export', ['format' => 'csv']) "
                                    :exportText="__('Exporter')"
                                    :viewTypes="$presence_viewTypes"
                                    :viewType="$presence_viewType"
                                    :total="$presences_total"
                                />
                            </div>


                        
                        </div>
                    </div>
                </div>
                @show
                @section('presence-crud-filters')
                <div class="card-header">
                    <form id="presence-crud-filter-form" method="GET" class="row">
                        <x-filter-group count="{{count($presences_filters ?? [])}}">
                            <!-- Filtres spécifiques -->
                            @foreach ($presences_filters as $filter)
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
                        @section('presence-crud-search-bar')
                        <div id="presence-crud-search-bar"
                            class="{{ count($presences_filters) > 0 ? 'col-md-2' : 'col-md-6 mx-auto' }} text-md-right text-left">
                            <x-search-bar
                                :search="request('presences_search')"
                                name="presences_search"
                                id="presences_search"
                                placeholder="Recherche ..."
                            />
                        </div>
                        @show
                    </form>
                </div>
                @show
                <div id="presence-data-container" class="data-container">
                    @if($presence_viewType != "widgets")
                    @include("PkgAbsences::presence._$presence_viewType")
                    @endif
                </div>
                @section('presence-crud-bulk-actions')
                <div class="crud-bulk-action d-none align-items-center justify-content-between">
                    <span class="bulk-selected-count-container">
                        <strong><span class="bulk-selected-count">0</span> {{ __('élément(s) sélectionné(s)') }}</strong>
                    </span>
                    <span>
                    @can("edit-presence")
                    <button 
                        class="btn btn-sm btn-info bulkActionButton" 
                        data-action-type="modal"
                        data-url="{{ route('presences.bulkEdit') }}" 
                        data-method="GET">
                        <i class="fas fa-edit"></i> {{ __('Modifier') }}
                    </button>
                    @endcan
                    @can('destroy-presence')
                    <button 
                    class="btn btn-sm btn-outline-danger bulkActionButton" 
                    data-url="{{ route('presences.bulkDelete') }}" 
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
     <section id="presence-data-container-out" >
        @if($presence_viewType == "widgets")
        @include("PkgAbsences::presence._$presence_viewType")
        @endif
    </section>
    @show
</div>