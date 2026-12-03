{{-- Ce fichier est maintenu par ESSARRAJ Fouad --}}

<script>
    window.editWithTabPanelManagersConfig = window.editWithTabPanelManagersConfig || [];
    window.editWithTabPanelManagersConfig.push({
        entity_name: 'seanceFormation',
        contextKey: 'seanceFormation.edit_{{ $itemSeanceFormation->id}}',
        cardTabSelector: '#card-tab-seanceFormation', 
        formSelector: '#seanceFormationForm',
        editUrl: '{{ route('seanceFormations.edit',  ['seanceFormation' => ':id']) }}',
        indexUrl: '{{ route('seanceFormations.index') }}',
        csrfToken: '{{ csrf_token() }}', // Jeton CSRF pour Laravel
        edit_title: '{{__("Core::msg.edit") . " : " . __("PkgAbsences::seanceFormation.singular") }} - {{ $itemSeanceFormation }}',
    });
</script>
<script>
    window.modalTitle = '{{ $itemSeanceFormation }}';
    window.contextState = @json($contextState);
    window.viewState = @json($viewState);
</script>

@section('content')
    <section class="content">
        <div class="container-fluid">
            <div class="row">
                <div class="col-md-12">
                <div id="card-tab-seanceFormation" class="card card-info card-tabs card-workflow">
                    <div class="card-header d-flex justify-content-between p-0 pt-1">
                        <ul class="nav nav-tabs mr-auto" id="edit-seanceFormation-tab" role="tablist">
                        <li class="pt-2 px-3">
                            <h3 class="card-title">
                                <i class="nav-icon fas fa-chalkboard-teacher"></i>
                            </h3>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link active" id="seanceFormation-hasmany-tabs-home-tab" data-toggle="pill" href="#seanceFormation-hasmany-tabs-home" role="tab" aria-controls="seanceFormation-hasmany-tabs-home" aria-selected="true">{{__('PkgAbsences::seanceFormation.singular')}}</a>
                        </li>

                         @if($itemSeanceFormation->presences?->count() > 0 || auth()->user()?->can('create-presence'))
                        <li class="nav-item">
                            <a class="nav-link" id="seanceFormation-hasmany-tabs-presence-tab" data-toggle="pill" href="#seanceFormation-hasmany-tabs-presence" role="tab" aria-controls="seanceFormation-hasmany-tabs-presence" aria-selected="false">
                                <i class="nav-icon fas fa-user-check"></i>
                                {{ucfirst(__('PkgAbsences::presence.plural'))}}
                            </a>
                        </li>
                        @endif

                       
                        </ul>
                    </div>
                    <div class="card-body">
                        <div class="tab-content" id="edit-seanceFormation-tabContent">
                            <div class="tab-pane fade show active" id="seanceFormation-hasmany-tabs-home" role="tabpanel" aria-labelledby="seanceFormation-hasmany-tabs-home-tab">
                                @include('PkgAbsences::seanceFormation._fields')
                            </div>

                            @if($itemSeanceFormation->presences?->count() > 0 || auth()->user()?->can('create-presence'))
                            <div class="tab-pane fade" id="seanceFormation-hasmany-tabs-presence" role="tabpanel" aria-labelledby="seanceFormation-hasmany-tabs-presence-tab">
                                @include('PkgAbsences::presence._index',['isMany' => true, "edit_has_many" => false,"contextKey" => 'seanceFormation.edit_' . $itemSeanceFormation->id])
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
