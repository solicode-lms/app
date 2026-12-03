{{-- Ce fichier est maintenu par ESSARRAJ Fouad --}}

<script>
    window.editWithTabPanelManagersConfig = window.editWithTabPanelManagersConfig || [];
    window.editWithTabPanelManagersConfig.push({
        entity_name: 'anneeFormation',
        contextKey: 'anneeFormation.edit_{{ $itemAnneeFormation->id}}',
        cardTabSelector: '#card-tab-anneeFormation', 
        formSelector: '#anneeFormationForm',
        editUrl: '{{ route('anneeFormations.edit',  ['anneeFormation' => ':id']) }}',
        indexUrl: '{{ route('anneeFormations.index') }}',
        csrfToken: '{{ csrf_token() }}', // Jeton CSRF pour Laravel
        edit_title: '{{__("Core::msg.edit") . " : " . __("PkgFormation::anneeFormation.singular") }} - {{ $itemAnneeFormation }}',
    });
</script>
<script>
    window.modalTitle = '{{ $itemAnneeFormation }}';
    window.contextState = @json($contextState);
    window.viewState = @json($viewState);
</script>

@section('content')
    <section class="content">
        <div class="container-fluid">
            <div class="row">
                <div class="col-md-12">
                <div id="card-tab-anneeFormation" class="card card-info card-tabs card-workflow">
                    <div class="card-header d-flex justify-content-between p-0 pt-1">
                        <ul class="nav nav-tabs mr-auto" id="edit-anneeFormation-tab" role="tablist">
                        <li class="pt-2 px-3">
                            <h3 class="card-title">
                                <i class="nav-icon fas fa-calendar-plus"></i>
                            </h3>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link active" id="anneeFormation-hasmany-tabs-home-tab" data-toggle="pill" href="#anneeFormation-hasmany-tabs-home" role="tab" aria-controls="anneeFormation-hasmany-tabs-home" aria-selected="true">{{__('PkgFormation::anneeFormation.singular')}}</a>
                        </li>

                         @if($itemAnneeFormation->affectationProjets?->count() > 0 || auth()->user()?->can('create-affectationProjet'))
                        <li class="nav-item">
                            <a class="nav-link" id="anneeFormation-hasmany-tabs-affectationProjet-tab" data-toggle="pill" href="#anneeFormation-hasmany-tabs-affectationProjet" role="tab" aria-controls="anneeFormation-hasmany-tabs-affectationProjet" aria-selected="false">
                                <i class="nav-icon fas fa-calendar-check"></i>
                                {{ucfirst(__('PkgRealisationProjets::affectationProjet.plural'))}}
                            </a>
                        </li>
                        @endif
                         @if($itemAnneeFormation->bordereauxOfficiels?->count() > 0 || auth()->user()?->can('create-bordereauxOfficiel'))
                        <li class="nav-item">
                            <a class="nav-link" id="anneeFormation-hasmany-tabs-bordereauxOfficiel-tab" data-toggle="pill" href="#anneeFormation-hasmany-tabs-bordereauxOfficiel" role="tab" aria-controls="anneeFormation-hasmany-tabs-bordereauxOfficiel" aria-selected="false">
                                <i class="nav-icon fas fa-table"></i>
                                {{ucfirst(__('PkgTableauBord::bordereauxOfficiel.plural'))}}
                            </a>
                        </li>
                        @endif
                         @if($itemAnneeFormation->groupes?->count() > 0 || auth()->user()?->can('create-groupe'))
                        <li class="nav-item">
                            <a class="nav-link" id="anneeFormation-hasmany-tabs-groupe-tab" data-toggle="pill" href="#anneeFormation-hasmany-tabs-groupe" role="tab" aria-controls="anneeFormation-hasmany-tabs-groupe" aria-selected="false">
                                <i class="nav-icon fas fa-users"></i>
                                {{ucfirst(__('PkgApprenants::groupe.plural'))}}
                            </a>
                        </li>
                        @endif
                         @if($itemAnneeFormation->emploiTemps?->count() > 0 || auth()->user()?->can('create-emploiTemp'))
                        <li class="nav-item">
                            <a class="nav-link" id="anneeFormation-hasmany-tabs-emploiTemp-tab" data-toggle="pill" href="#anneeFormation-hasmany-tabs-emploiTemp" role="tab" aria-controls="anneeFormation-hasmany-tabs-emploiTemp" aria-selected="false">
                                <i class="nav-icon fas fa-calendar-alt"></i>
                                {{ucfirst(__('PkgAbsences::emploiTemp.plural'))}}
                            </a>
                        </li>
                        @endif
                         @if($itemAnneeFormation->sessionFormations?->count() > 0 || auth()->user()?->can('create-sessionFormation'))
                        <li class="nav-item">
                            <a class="nav-link" id="anneeFormation-hasmany-tabs-sessionFormation-tab" data-toggle="pill" href="#anneeFormation-hasmany-tabs-sessionFormation" role="tab" aria-controls="anneeFormation-hasmany-tabs-sessionFormation" aria-selected="false">
                                <i class="nav-icon fas fa-map"></i>
                                {{ucfirst(__('PkgSessions::sessionFormation.plural'))}}
                            </a>
                        </li>
                        @endif

                       
                        </ul>
                    </div>
                    <div class="card-body">
                        <div class="tab-content" id="edit-anneeFormation-tabContent">
                            <div class="tab-pane fade show active" id="anneeFormation-hasmany-tabs-home" role="tabpanel" aria-labelledby="anneeFormation-hasmany-tabs-home-tab">
                                @include('PkgFormation::anneeFormation._fields')
                            </div>

                            @if($itemAnneeFormation->affectationProjets?->count() > 0 || auth()->user()?->can('create-affectationProjet'))
                            <div class="tab-pane fade" id="anneeFormation-hasmany-tabs-affectationProjet" role="tabpanel" aria-labelledby="anneeFormation-hasmany-tabs-affectationProjet-tab">
                                @include('PkgRealisationProjets::affectationProjet._index',['isMany' => true, "edit_has_many" => false,"contextKey" => 'anneeFormation.edit_' . $itemAnneeFormation->id])
                            </div>
                            @endif
                            @if($itemAnneeFormation->bordereauxOfficiels?->count() > 0 || auth()->user()?->can('create-bordereauxOfficiel'))
                            <div class="tab-pane fade" id="anneeFormation-hasmany-tabs-bordereauxOfficiel" role="tabpanel" aria-labelledby="anneeFormation-hasmany-tabs-bordereauxOfficiel-tab">
                                @include('PkgTableauBord::bordereauxOfficiel._index',['isMany' => true, "edit_has_many" => false,"contextKey" => 'anneeFormation.edit_' . $itemAnneeFormation->id])
                            </div>
                            @endif
                            @if($itemAnneeFormation->groupes?->count() > 0 || auth()->user()?->can('create-groupe'))
                            <div class="tab-pane fade" id="anneeFormation-hasmany-tabs-groupe" role="tabpanel" aria-labelledby="anneeFormation-hasmany-tabs-groupe-tab">
                                @include('PkgApprenants::groupe._index',['isMany' => true, "edit_has_many" => false,"contextKey" => 'anneeFormation.edit_' . $itemAnneeFormation->id])
                            </div>
                            @endif
                            @if($itemAnneeFormation->emploiTemps?->count() > 0 || auth()->user()?->can('create-emploiTemp'))
                            <div class="tab-pane fade" id="anneeFormation-hasmany-tabs-emploiTemp" role="tabpanel" aria-labelledby="anneeFormation-hasmany-tabs-emploiTemp-tab">
                                @include('PkgAbsences::emploiTemp._index',['isMany' => true, "edit_has_many" => false,"contextKey" => 'anneeFormation.edit_' . $itemAnneeFormation->id])
                            </div>
                            @endif
                            @if($itemAnneeFormation->sessionFormations?->count() > 0 || auth()->user()?->can('create-sessionFormation'))
                            <div class="tab-pane fade" id="anneeFormation-hasmany-tabs-sessionFormation" role="tabpanel" aria-labelledby="anneeFormation-hasmany-tabs-sessionFormation-tab">
                                @include('PkgSessions::sessionFormation._index',['isMany' => true, "edit_has_many" => false,"contextKey" => 'anneeFormation.edit_' . $itemAnneeFormation->id])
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
