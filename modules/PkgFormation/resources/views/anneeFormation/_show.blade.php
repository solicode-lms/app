{{-- Ce fichier est maintenu par ESSARRAJ Fouad --}}

@section('anneeFormation-show')
<div id="anneeFormation-crud-show">
        <div class="card-body">
            <div class="row no-gutters mb-4">
            <div class="show_group col-12 col-md-6 col-lg-6 mb-3 px-2 ">
                <div class="border rounded p-2 h-100">
                  <small class="text-muted d-block">{{ ucfirst(__('PkgFormation::anneeFormation.titre')) }}</small>
    {{-- Affichage texte par défaut --}}
    @if(!is_null($itemAnneeFormation->titre) && $itemAnneeFormation->titre !== '')
        {{ $itemAnneeFormation->titre }}
    @else
        <span class="text-muted">—</span>
    @endif
                </div>
            </div>
            <div class="show_group col-12 col-md-6 col-lg-6 mb-3 px-2 ">
                <div class="border rounded p-2 h-100">
                  <small class="text-muted d-block">{{ ucfirst(__('PkgFormation::anneeFormation.date_debut')) }}</small>
                  <span>
                    @if ($itemAnneeFormation->date_debut)
                    {{ \Carbon\Carbon::parse($itemAnneeFormation->date_debut)->isoFormat('LLL') }}
                    @else
                    —
                    @endif
                  </span>                </div>
            </div>
            <div class="show_group col-12 col-md-6 col-lg-6 mb-3 px-2 ">
                <div class="border rounded p-2 h-100">
                  <small class="text-muted d-block">{{ ucfirst(__('PkgFormation::anneeFormation.date_fin')) }}</small>
                  <span>
                    @if ($itemAnneeFormation->date_fin)
                    {{ \Carbon\Carbon::parse($itemAnneeFormation->date_fin)->isoFormat('LLL') }}
                    @else
                    —
                    @endif
                  </span>                </div>
            </div>
            @if(
                  (auth()->user()?->can('show-affectationProjet') && $itemAnneeFormation->affectationProjets->isNotEmpty())  
                  || auth()->user()?->can('create-affectationProjet')
                  || (auth()->user()?->can('edit-affectationProjet')  && $itemAnneeFormation->affectationProjets->isNotEmpty() )
                  )
            <div class="col-12 col-md-6 mb-3 px-2 show-has-many">
                  <div class="border rounded p-2 h-100 " >
                  <small class="text-muted d-block">  {{ ucfirst(__('PkgRealisationProjets::affectationProjet.plural')) }}</small>
                  <div class="pt-2">
                        @include('PkgRealisationProjets::affectationProjet._index',['isMany' => true, "edit_has_many" => false,"contextKey" => 'anneeFormation.show_' . $itemAnneeFormation->id])
                  </div>
                  </div>
            </div>
            @endif

            @if(
                  (auth()->user()?->can('show-bordereauxOfficiel') && $itemAnneeFormation->bordereauxOfficiels->isNotEmpty())  
                  || auth()->user()?->can('create-bordereauxOfficiel')
                  || (auth()->user()?->can('edit-bordereauxOfficiel')  && $itemAnneeFormation->bordereauxOfficiels->isNotEmpty() )
                  )
            <div class="col-12 col-md-12 mb-3 px-2 show-has-many">
                  <div class="border rounded p-2 h-100 " >
                  <small class="text-muted d-block">  {{ ucfirst(__('PkgTableauBord::bordereauxOfficiel.plural')) }}</small>
                  <div class="pt-2">
                        @include('PkgTableauBord::bordereauxOfficiel._index',['isMany' => true, "edit_has_many" => false,"contextKey" => 'anneeFormation.show_' . $itemAnneeFormation->id])
                  </div>
                  </div>
            </div>
            @endif

            @if(
                  (auth()->user()?->can('show-groupe') && $itemAnneeFormation->groupes->isNotEmpty())  
                  || auth()->user()?->can('create-groupe')
                  || (auth()->user()?->can('edit-groupe')  && $itemAnneeFormation->groupes->isNotEmpty() )
                  )
            <div class="col-12 col-md-6 mb-3 px-2 show-has-many">
                  <div class="border rounded p-2 h-100 " >
                  <small class="text-muted d-block">  {{ ucfirst(__('PkgApprenants::groupe.plural')) }}</small>
                  <div class="pt-2">
                        @include('PkgApprenants::groupe._index',['isMany' => true, "edit_has_many" => false,"contextKey" => 'anneeFormation.show_' . $itemAnneeFormation->id])
                  </div>
                  </div>
            </div>
            @endif

            @if(
                  (auth()->user()?->can('show-emploiTemp') && $itemAnneeFormation->emploiTemps->isNotEmpty())  
                  || auth()->user()?->can('create-emploiTemp')
                  || (auth()->user()?->can('edit-emploiTemp')  && $itemAnneeFormation->emploiTemps->isNotEmpty() )
                  )
            <div class="col-12 col-md-12 mb-3 px-2 show-has-many">
                  <div class="border rounded p-2 h-100 " >
                  <small class="text-muted d-block">  {{ ucfirst(__('PkgAbsences::emploiTemp.plural')) }}</small>
                  <div class="pt-2">
                        @include('PkgAbsences::emploiTemp._index',['isMany' => true, "edit_has_many" => false,"contextKey" => 'anneeFormation.show_' . $itemAnneeFormation->id])
                  </div>
                  </div>
            </div>
            @endif

            @if(
                  (auth()->user()?->can('show-sessionFormation') && $itemAnneeFormation->sessionFormations->isNotEmpty())  
                  || auth()->user()?->can('create-sessionFormation')
                  || (auth()->user()?->can('edit-sessionFormation')  && $itemAnneeFormation->sessionFormations->isNotEmpty() )
                  )
            <div class="col-12 col-md-6 mb-3 px-2 show-has-many">
                  <div class="border rounded p-2 h-100 " >
                  <small class="text-muted d-block">  {{ ucfirst(__('PkgSessions::sessionFormation.plural')) }}</small>
                  <div class="pt-2">
                        @include('PkgSessions::sessionFormation._index',['isMany' => true, "edit_has_many" => false,"contextKey" => 'anneeFormation.show_' . $itemAnneeFormation->id])
                  </div>
                  </div>
            </div>
            @endif

            </div>
        </div>
        <div class="card-footer">
          <a href="{{ route('anneeFormations.index') }}" class="btn btn-default form-cancel-button">{{ __('Core::msg.cancel') }}</a>
       
          @can('edit-anneeFormation')
          <x-action-button :entity="$itemAnneeFormation" actionName="edit">
          @can('update', $itemAnneeFormation)
              <a href="{{ route('anneeFormations.edit', ['anneeFormation' => $itemAnneeFormation->id]) }}" data-id="{{$itemAnneeFormation->id}}" class="btn btn-info ml-2 editEntity">
                  <i class="fas fa-pen-square"></i>
              </a>
          @endcan
          </x-action-button>
          @endcan

        </div>
</div>
<script>
    window.modalTitle   = '{{ __("PkgFormation::anneeFormation.singular") }} : {{ $itemAnneeFormation }}';
    window.showUIId = 'anneeFormation-crud-show';
    window.contextState = @json($contextState);
    window.sessionState = @json($sessionState);
    window.viewState    = @json($viewState);
</script>
@show