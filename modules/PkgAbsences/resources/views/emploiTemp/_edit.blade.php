{{-- Ce fichier est maintenu par ESSARRAJ Fouad --}}

<script>
    window.editWithTabPanelManagersConfig = window.editWithTabPanelManagersConfig || [];
    window.editWithTabPanelManagersConfig.push({
        entity_name: 'emploiTemp',
        contextKey: 'emploiTemp.edit_{{ $itemEmploiTemp->id}}',
        cardTabSelector: '#card-tab-emploiTemp', 
        formSelector: '#emploiTempForm',
        editUrl: '{{ route('emploiTemps.edit',  ['emploiTemp' => ':id']) }}',
        indexUrl: '{{ route('emploiTemps.index') }}',
        csrfToken: '{{ csrf_token() }}', // Jeton CSRF pour Laravel
        edit_title: '{{__("Core::msg.edit") . " : " . __("PkgAbsences::emploiTemp.singular") }} - {{ $itemEmploiTemp }}',
    });
</script>
<script>
    window.modalTitle = '{{ $itemEmploiTemp }}';
    window.contextState = @json($contextState);
    window.viewState = @json($viewState);
</script>

@section('content')
    <section class="content">
        <div class="container-fluid">
            <div class="row">
                <div class="col-md-12">
                <div id="card-tab-emploiTemp" class="card card-info card-tabs card-workflow">
                    <div class="card-header d-flex justify-content-between p-0 pt-1">
                        <ul class="nav nav-tabs mr-auto" id="edit-emploiTemp-tab" role="tablist">
                        <li class="pt-2 px-3">
                            <h3 class="card-title">
                                <i class="nav-icon fas fa-calendar-alt"></i>
                            </h3>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link active" id="emploiTemp-hasmany-tabs-home-tab" data-toggle="pill" href="#emploiTemp-hasmany-tabs-home" role="tab" aria-controls="emploiTemp-hasmany-tabs-home" aria-selected="true">{{__('PkgAbsences::emploiTemp.singular')}}</a>
                        </li>

                         @if($itemEmploiTemp->seancePlannings?->count() > 0 || auth()->user()?->can('create-seancePlanning'))
                        <li class="nav-item">
                            <a class="nav-link" id="emploiTemp-hasmany-tabs-seancePlanning-tab" data-toggle="pill" href="#emploiTemp-hasmany-tabs-seancePlanning" role="tab" aria-controls="emploiTemp-hasmany-tabs-seancePlanning" aria-selected="false">
                                <i class="nav-icon fas fa-table"></i>
                                {{ucfirst(__('PkgAbsences::seancePlanning.plural'))}}
                            </a>
                        </li>
                        @endif

                       
                        </ul>
                    </div>
                    <div class="card-body">
                        <div class="tab-content" id="edit-emploiTemp-tabContent">
                            <div class="tab-pane fade show active" id="emploiTemp-hasmany-tabs-home" role="tabpanel" aria-labelledby="emploiTemp-hasmany-tabs-home-tab">
                                @include('PkgAbsences::emploiTemp._fields')
                            </div>

                            @if($itemEmploiTemp->seancePlannings?->count() > 0 || auth()->user()?->can('create-seancePlanning'))
                            <div class="tab-pane fade" id="emploiTemp-hasmany-tabs-seancePlanning" role="tabpanel" aria-labelledby="emploiTemp-hasmany-tabs-seancePlanning-tab">
                                @include('PkgAbsences::seancePlanning._index',['isMany' => true, "edit_has_many" => false,"contextKey" => 'emploiTemp.edit_' . $itemEmploiTemp->id])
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
