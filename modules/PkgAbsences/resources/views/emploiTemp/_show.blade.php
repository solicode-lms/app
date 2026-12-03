{{-- Ce fichier est maintenu par ESSARRAJ Fouad --}}

@section('emploiTemp-show')
<div id="emploiTemp-crud-show">
        <div class="card-body">
            <div class="row no-gutters mb-4">
            <div class="show_group col-12 col-md-6 col-lg-6 mb-3 px-2 ">
                <div class="border rounded p-2 h-100">
                  <small class="text-muted d-block">{{ ucfirst(__('PkgAbsences::emploiTemp.titre')) }}</small>
    {{-- Affichage texte par défaut --}}
    @if(!is_null($itemEmploiTemp->titre) && $itemEmploiTemp->titre !== '')
        {{ $itemEmploiTemp->titre }}
    @else
        <span class="text-muted">—</span>
    @endif
                </div>
            </div>
            <div class="show_group col-12 col-md-6 col-lg-6 mb-3 px-2 ">
                <div class="border rounded p-2 h-100">
                  <small class="text-muted d-block">{{ ucfirst(__('PkgAbsences::emploiTemp.date_debut')) }}</small>
                  <span>
                    @if ($itemEmploiTemp->date_debut)
                    {{ \Carbon\Carbon::parse($itemEmploiTemp->date_debut)->isoFormat('LLL') }}
                    @else
                    —
                    @endif
                  </span>                </div>
            </div>
            <div class="show_group col-12 col-md-6 col-lg-6 mb-3 px-2 ">
                <div class="border rounded p-2 h-100">
                  <small class="text-muted d-block">{{ ucfirst(__('PkgAbsences::emploiTemp.date_fin')) }}</small>
                  <span>
                    @if ($itemEmploiTemp->date_fin)
                    {{ \Carbon\Carbon::parse($itemEmploiTemp->date_fin)->isoFormat('LLL') }}
                    @else
                    —
                    @endif
                  </span>                </div>
            </div>
            <div class="show_group col-12 col-md-6 col-lg-6 mb-3 px-2 ">
                <div class="border rounded p-2 h-100">
                  <small class="text-muted d-block">{{ ucfirst(__('PkgFormation::formateur.singular')) }}</small>

                {{-- Affichage texte classique --}}
                @if($itemEmploiTemp->formateur)
                  {{ $itemEmploiTemp->formateur }}
                @else
                  <span class="text-muted">—</span>
                @endif
                </div>
            </div>
            <div class="show_group col-12 col-md-6 col-lg-6 mb-3 px-2 ">
                <div class="border rounded p-2 h-100">
                  <small class="text-muted d-block">{{ ucfirst(__('PkgFormation::anneeFormation.singular')) }}</small>

                {{-- Affichage texte classique --}}
                @if($itemEmploiTemp->anneeFormation)
                  {{ $itemEmploiTemp->anneeFormation }}
                @else
                  <span class="text-muted">—</span>
                @endif
                </div>
            </div>
            <div class="show_group col-12 col-md-12 col-lg-12 mb-3 px-2 ">
                <div class="border rounded p-2 h-100">
                  <small class="text-muted d-block">{{ ucfirst(__('PkgAbsences::emploiTemp.remarque')) }}</small>
                  <!-- Valeur avec sauts de ligne -->
                  @if(! is_null($itemEmploiTemp->remarque) && $itemEmploiTemp->remarque !== '')
                    {!! $itemEmploiTemp->remarque !!}
                  @else
                    <span class="text-muted">—</span>
                  @endif                </div>
            </div>
            <div class="show_group col-12 col-md-6 col-lg-6 mb-3 px-2 ">
                <div class="border rounded p-2 h-100">
                  <small class="text-muted d-block">{{ ucfirst(__('PkgAbsences::emploiTemp.est_actif')) }}</small>
                  @if($itemEmploiTemp->est_actif)
                  <span class="badge badge-success">{{ __('Oui') }}</span>
                  @else
                  <span class="badge badge-secondary">{{ __('Non') }}</span>
                  @endif                </div>
            </div>
            <div class="show_group col-12 col-md-6 col-lg-6 mb-3 px-2 ">
                <div class="border rounded p-2 h-100">
                  <small class="text-muted d-block">{{ ucfirst(__('PkgAbsences::emploiTemp.gestion_automatique_absence')) }}</small>
                  @if($itemEmploiTemp->gestion_automatique_absence)
                  <span class="badge badge-success">{{ __('Oui') }}</span>
                  @else
                  <span class="badge badge-secondary">{{ __('Non') }}</span>
                  @endif                </div>
            </div>
            @if(
                  (auth()->user()?->can('show-seancePlanning') && $itemEmploiTemp->seancePlannings->isNotEmpty())  
                  || auth()->user()?->can('create-seancePlanning')
                  || (auth()->user()?->can('edit-seancePlanning')  && $itemEmploiTemp->seancePlannings->isNotEmpty() )
                  )
            <div class="col-12 col-md-12 mb-3 px-2 show-has-many">
                  <div class="border rounded p-2 h-100 " >
                  <small class="text-muted d-block">  {{ ucfirst(__('PkgAbsences::seancePlanning.plural')) }}</small>
                  <div class="pt-2">
                        @include('PkgAbsences::seancePlanning._index',['isMany' => true, "edit_has_many" => false,"contextKey" => 'emploiTemp.show_' . $itemEmploiTemp->id])
                  </div>
                  </div>
            </div>
            @endif

            </div>
        </div>
        <div class="card-footer">
          <a href="{{ route('emploiTemps.index') }}" class="btn btn-default form-cancel-button">{{ __('Core::msg.cancel') }}</a>
       
          @can('edit-emploiTemp')
          <x-action-button :entity="$itemEmploiTemp" actionName="edit">
          @can('update', $itemEmploiTemp)
              <a href="{{ route('emploiTemps.edit', ['emploiTemp' => $itemEmploiTemp->id]) }}" data-id="{{$itemEmploiTemp->id}}" class="btn btn-info ml-2 editEntity">
                  <i class="fas fa-pen-square"></i>
              </a>
          @endcan
          </x-action-button>
          @endcan

        </div>
</div>
<script>
    window.modalTitle   = '{{ __("PkgAbsences::emploiTemp.singular") }} : {{ $itemEmploiTemp }}';
    window.showUIId = 'emploiTemp-crud-show';
    window.contextState = @json($contextState);
    window.sessionState = @json($sessionState);
    window.viewState    = @json($viewState);
</script>
@show