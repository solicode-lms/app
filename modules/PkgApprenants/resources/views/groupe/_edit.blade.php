{{-- Ce fichier est maintenu par ESSARRAJ Fouad --}}

<script>
    window.editWithTabPanelManagersConfig = window.editWithTabPanelManagersConfig || [];
    window.editWithTabPanelManagersConfig.push({
        entity_name: 'groupe',
        contextKey: 'groupe.edit_{{ $itemGroupe->id}}',
        cardTabSelector: '#card-tab-groupe', 
        formSelector: '#groupeForm',
        editUrl: '{{ route('groupes.edit',  ['groupe' => ':id']) }}',
        indexUrl: '{{ route('groupes.index') }}',
        csrfToken: '{{ csrf_token() }}', // Jeton CSRF pour Laravel
        edit_title: '{{__("Core::msg.edit") . " : " . __("PkgApprenants::groupe.singular") }} - {{ $itemGroupe }}',
    });
</script>
<script>
    window.modalTitle = '{{ $itemGroupe }}';
    window.contextState = @json($contextState);
    window.viewState = @json($viewState);
</script>

@section('content')
    <section class="content">
        <div class="container-fluid">
            <div class="row">
                <div class="col-md-12">
                <div id="card-tab-groupe" class="card card-info card-tabs card-workflow">
                    <div class="card-header d-flex justify-content-between p-0 pt-1">
                        <ul class="nav nav-tabs mr-auto" id="edit-groupe-tab" role="tablist">
                        <li class="pt-2 px-3">
                            <h3 class="card-title">
                                <i class="nav-icon fas fa-users"></i>
                            </h3>
                        </li>
                        <li class="nav-item">
                            <a class="nav-link active" id="groupe-hasmany-tabs-home-tab" data-toggle="pill" href="#groupe-hasmany-tabs-home" role="tab" aria-controls="groupe-hasmany-tabs-home" aria-selected="true">{{__('PkgApprenants::groupe.singular')}}</a>
                        </li>

                         @if($itemGroupe->affectationProjets?->count() > 0 || auth()->user()?->can('create-affectationProjet'))
                        <li class="nav-item">
                            <a class="nav-link" id="groupe-hasmany-tabs-affectationProjet-tab" data-toggle="pill" href="#groupe-hasmany-tabs-affectationProjet" role="tab" aria-controls="groupe-hasmany-tabs-affectationProjet" aria-selected="false">
                                <i class="nav-icon fas fa-calendar-check"></i>
                                {{ucfirst(__('PkgRealisationProjets::affectationProjet.plural'))}}
                            </a>
                        </li>
                        @endif
                         @if($itemGroupe->bordereauxOfficiels?->count() > 0 || auth()->user()?->can('create-bordereauxOfficiel'))
                        <li class="nav-item">
                            <a class="nav-link" id="groupe-hasmany-tabs-bordereauxOfficiel-tab" data-toggle="pill" href="#groupe-hasmany-tabs-bordereauxOfficiel" role="tab" aria-controls="groupe-hasmany-tabs-bordereauxOfficiel" aria-selected="false">
                                <i class="nav-icon fas fa-table"></i>
                                {{ucfirst(__('PkgTableauBord::bordereauxOfficiel.plural'))}}
                            </a>
                        </li>
                        @endif
                         @if($itemGroupe->projets?->count() > 0 || auth()->user()?->can('create-projet'))
                        <li class="nav-item">
                            <a class="nav-link" id="groupe-hasmany-tabs-projet-tab" data-toggle="pill" href="#groupe-hasmany-tabs-projet" role="tab" aria-controls="groupe-hasmany-tabs-projet" aria-selected="false">
                                <i class="nav-icon fas fa-rocket"></i>
                                {{ucfirst(__('PkgCreationProjet::projet.plural'))}}
                            </a>
                        </li>
                        @endif
                         @if($itemGroupe->sousGroupes?->count() > 0 || auth()->user()?->can('create-sousGroupe'))
                        <li class="nav-item">
                            <a class="nav-link" id="groupe-hasmany-tabs-sousGroupe-tab" data-toggle="pill" href="#groupe-hasmany-tabs-sousGroupe" role="tab" aria-controls="groupe-hasmany-tabs-sousGroupe" aria-selected="false">
                                <i class="nav-icon fas fa-user-friends"></i>
                                {{ucfirst(__('PkgApprenants::sousGroupe.plural'))}}
                            </a>
                        </li>
                        @endif
                         @if($itemGroupe->seancePlannings?->count() > 0 || auth()->user()?->can('create-seancePlanning'))
                        <li class="nav-item">
                            <a class="nav-link" id="groupe-hasmany-tabs-seancePlanning-tab" data-toggle="pill" href="#groupe-hasmany-tabs-seancePlanning" role="tab" aria-controls="groupe-hasmany-tabs-seancePlanning" aria-selected="false">
                                <i class="nav-icon fas fa-clock"></i>
                                {{ucfirst(__('PkgAbsences::seancePlanning.plural'))}}
                            </a>
                        </li>
                        @endif

                       
                        </ul>
                    </div>
                    <div class="card-body">
                        <div class="tab-content" id="edit-groupe-tabContent">
                            <div class="tab-pane fade show active" id="groupe-hasmany-tabs-home" role="tabpanel" aria-labelledby="groupe-hasmany-tabs-home-tab">
                                @include('PkgApprenants::groupe._fields')
                            </div>

                            @if($itemGroupe->affectationProjets?->count() > 0 || auth()->user()?->can('create-affectationProjet'))
                            <div class="tab-pane fade" id="groupe-hasmany-tabs-affectationProjet" role="tabpanel" aria-labelledby="groupe-hasmany-tabs-affectationProjet-tab">
                                @include('PkgRealisationProjets::affectationProjet._index',['isMany' => true, "edit_has_many" => false,"contextKey" => 'groupe.edit_' . $itemGroupe->id])
                            </div>
                            @endif
                            @if($itemGroupe->bordereauxOfficiels?->count() > 0 || auth()->user()?->can('create-bordereauxOfficiel'))
                            <div class="tab-pane fade" id="groupe-hasmany-tabs-bordereauxOfficiel" role="tabpanel" aria-labelledby="groupe-hasmany-tabs-bordereauxOfficiel-tab">
                                @include('PkgTableauBord::bordereauxOfficiel._index',['isMany' => true, "edit_has_many" => false,"contextKey" => 'groupe.edit_' . $itemGroupe->id])
                            </div>
                            @endif
                            @if($itemGroupe->projets?->count() > 0 || auth()->user()?->can('create-projet'))
                            <div class="tab-pane fade" id="groupe-hasmany-tabs-projet" role="tabpanel" aria-labelledby="groupe-hasmany-tabs-projet-tab">
                                @include('PkgCreationProjet::projet._index',['isMany' => true, "edit_has_many" => false,"contextKey" => 'groupe.edit_' . $itemGroupe->id])
                            </div>
                            @endif
                            @if($itemGroupe->sousGroupes?->count() > 0 || auth()->user()?->can('create-sousGroupe'))
                            <div class="tab-pane fade" id="groupe-hasmany-tabs-sousGroupe" role="tabpanel" aria-labelledby="groupe-hasmany-tabs-sousGroupe-tab">
                                @include('PkgApprenants::sousGroupe._index',['isMany' => true, "edit_has_many" => false,"contextKey" => 'groupe.edit_' . $itemGroupe->id])
                            </div>
                            @endif
                            @if($itemGroupe->seancePlannings?->count() > 0 || auth()->user()?->can('create-seancePlanning'))
                            <div class="tab-pane fade" id="groupe-hasmany-tabs-seancePlanning" role="tabpanel" aria-labelledby="groupe-hasmany-tabs-seancePlanning-tab">
                                @include('PkgAbsences::seancePlanning._index',['isMany' => true, "edit_has_many" => false,"contextKey" => 'groupe.edit_' . $itemGroupe->id])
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
