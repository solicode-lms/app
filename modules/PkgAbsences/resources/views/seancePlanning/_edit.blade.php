{{-- Ce fichier est maintenu par ESSARRAJ Fouad --}}

<script>
    window.editWithTabPanelManagersConfig = window.editWithTabPanelManagersConfig || [];
    window.editWithTabPanelManagersConfig.push({
        entity_name: 'seancePlanning',
        contextKey: 'seancePlanning.edit_{{ $itemSeancePlanning->id}}',
        cardTabSelector: '#card-tab-seancePlanning', 
        formSelector: '#seancePlanningForm',
        editUrl: '{{ route('seancePlannings.edit',  ['seancePlanning' => ':id']) }}',
        indexUrl: '{{ route('seancePlannings.index') }}',
        csrfToken: '{{ csrf_token() }}', // Jeton CSRF pour Laravel
        edit_title: '{{__("Core::msg.edit") . " : " . __("PkgAbsences::seancePlanning.singular") }} - {{ $itemSeancePlanning }}',
    });
</script>
<script>
    window.modalTitle = '{{ $itemSeancePlanning }}';
    window.contextState = @json($contextState);
    window.viewState = @json($viewState);
</script>

@section('content')
    <section class="content">
        <div class="container-fluid">
            <div class="row">
                <div class="col-md-12">
                <div id="card-tab-seancePlanning" class="card card-info card-tabs card-workflow">
                    <div class="card-header d-flex justify-content-between p-0 pt-1">
                        <ul class="nav nav-tabs mr-auto" id="edit-seancePlanning-tab" role="tablist">
                        <li class="pt-2 px-3">
                            <h3 class="card-title">
                                <i class="nav-icon fas fa-clock"></i>
                            </h3>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link active" id="seancePlanning-hasmany-tabs-home-tab" data-toggle="pill" href="#seancePlanning-hasmany-tabs-home" role="tab" aria-controls="seancePlanning-hasmany-tabs-home" aria-selected="true">{{__('PkgAbsences::seancePlanning.singular')}}</a>
                        </li>

                         @if($itemSeancePlanning->seanceFormations?->count() > 0 || auth()->user()?->can('create-seanceFormation'))
                        <li class="nav-item">
                            <a class="nav-link" id="seancePlanning-hasmany-tabs-seanceFormation-tab" data-toggle="pill" href="#seancePlanning-hasmany-tabs-seanceFormation" role="tab" aria-controls="seancePlanning-hasmany-tabs-seanceFormation" aria-selected="false">
                                <i class="nav-icon fas fa-chalkboard-teacher"></i>
                                {{ucfirst(__('PkgAbsences::seanceFormation.plural'))}}
                            </a>
                        </li>
                        @endif

                       
                        </ul>
                    </div>
                    <div class="card-body">
                        <div class="tab-content" id="edit-seancePlanning-tabContent">
                            <div class="tab-pane fade show active" id="seancePlanning-hasmany-tabs-home" role="tabpanel" aria-labelledby="seancePlanning-hasmany-tabs-home-tab">
                                @include('PkgAbsences::seancePlanning._fields')
                            </div>

                            @if($itemSeancePlanning->seanceFormations?->count() > 0 || auth()->user()?->can('create-seanceFormation'))
                            <div class="tab-pane fade" id="seancePlanning-hasmany-tabs-seanceFormation" role="tabpanel" aria-labelledby="seancePlanning-hasmany-tabs-seanceFormation-tab">
                                @include('PkgAbsences::seanceFormation._index',['isMany' => true, "edit_has_many" => false,"contextKey" => 'seancePlanning.edit_' . $itemSeancePlanning->id])
                            </div>
                            @endif

                           
                        </div>
                    </div>
                    <!-- /.card-body -->
                </div>
                </div>
            </div>
        </div>
    </section>
@show
