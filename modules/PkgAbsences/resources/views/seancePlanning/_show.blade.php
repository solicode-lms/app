{{-- Ce fichier est maintenu par ESSARRAJ Fouad --}}

@section('seancePlanning-show')
<div id="seancePlanning-crud-show">
        <div class="card-body">
            <div class="row no-gutters mb-4">
            <div class="show_group col-12 col-md-6 col-lg-6 mb-3 px-2 ">
                <div class="border rounded p-2 h-100">
                  <small class="text-muted d-block">{{ ucfirst(__('PkgAbsences::emploiTemp.singular')) }}</small>

                {{-- Affichage texte classique --}}
                @if($itemSeancePlanning->emploiTemps)
                  {{ $itemSeancePlanning->emploiTemps }}
                @else
                  <span class="text-muted">—</span>
                @endif
                </div>
            </div>
            <div class="show_group col-12 col-md-6 col-lg-6 mb-3 px-2 ">
                <div class="border rounded p-2 h-100">
                  <small class="text-muted d-block">{{ ucfirst(__('PkgApprenants::groupe.singular')) }}</small>

                {{-- Affichage texte classique --}}
                @if($itemSeancePlanning->groupe)
                  {{ $itemSeancePlanning->groupe }}
                @else
                  <span class="text-muted">—</span>
                @endif
                </div>
            </div>
            <div class="show_group col-12 col-md-6 col-lg-6 mb-3 px-2 ">
                <div class="border rounded p-2 h-100">
                  <small class="text-muted d-block">{{ ucfirst(__('PkgAbsences::seancePlanning.jour_semaine')) }}</small>
                  @if($itemSeancePlanning->jour_semaine)
                  <span class="badge badge-success">{{ __('Oui') }}</span>
                  @else
                  <span class="badge badge-secondary">{{ __('Non') }}</span>
                  @endif                </div>
            </div>
            <div class="show_group col-12 col-md-6 col-lg-6 mb-3 px-2 ">
                <div class="border rounded p-2 h-100">
                  <small class="text-muted d-block">{{ ucfirst(__('PkgAbsences::seancePlanning.code_seance')) }}</small>
    {{-- Affichage texte par défaut --}}
    @if(!is_null($itemSeancePlanning->code_seance) && $itemSeancePlanning->code_seance !== '')
        {{ $itemSeancePlanning->code_seance }}
    @else
        <span class="text-muted">—</span>
    @endif
                </div>
            </div>
            <div class="show_group col-12 col-md-6 col-lg-6 mb-3 px-2 ">
                <div class="border rounded p-2 h-100">
                  <small class="text-muted d-block">{{ ucfirst(__('PkgAbsences::seancePlanning.est_confirmee')) }}</small>
                  @if($itemSeancePlanning->est_confirmee)
                  <span class="badge badge-success">{{ __('Oui') }}</span>
                  @else
                  <span class="badge badge-secondary">{{ __('Non') }}</span>
                  @endif                </div>
            </div>
            <div class="show_group col-12 col-md-12 col-lg-12 mb-3 px-2 ">
                <div class="border rounded p-2 h-100">
                  <small class="text-muted d-block">{{ ucfirst(__('PkgAbsences::seancePlanning.remarque')) }}</small>
                  <!-- Valeur avec sauts de ligne -->
                  @if(! is_null($itemSeancePlanning->remarque) && $itemSeancePlanning->remarque !== '')
                    {!! $itemSeancePlanning->remarque !!}
                  @else
                    <span class="text-muted">—</span>
                  @endif                </div>
            </div>
            @if(
                  (auth()->user()?->can('show-seanceFormation') && $itemSeancePlanning->seanceFormations->isNotEmpty())  
                  || auth()->user()?->can('create-seanceFormation')
                  || (auth()->user()?->can('edit-seanceFormation')  && $itemSeancePlanning->seanceFormations->isNotEmpty() )
                  )
            <div class="col-12 col-md-12 mb-3 px-2 show-has-many">
                  <div class="border rounded p-2 h-100 " >
                  <small class="text-muted d-block">  {{ ucfirst(__('PkgAbsences::seanceFormation.plural')) }}</small>
                  <div class="pt-2">
                        @include('PkgAbsences::seanceFormation._index',['isMany' => true, "edit_has_many" => false,"contextKey" => 'seancePlanning.show_' . $itemSeancePlanning->id])
                  </div>
                  </div>
            </div>
            @endif

            </div>
        </div>
        <div class="card-footer">
          <a href="{{ route('seancePlannings.index') }}" class="btn btn-default form-cancel-button">{{ __('Core::msg.cancel') }}</a>
       
          @can('edit-seancePlanning')
          <x-action-button :entity="$itemSeancePlanning" actionName="edit">
          @can('update', $itemSeancePlanning)
              <a href="{{ route('seancePlannings.edit', ['seancePlanning' => $itemSeancePlanning->id]) }}" data-id="{{$itemSeancePlanning->id}}" class="btn btn-info ml-2 editEntity">
                  <i class="fas fa-pen-square"></i>
              </a>
          @endcan
          </x-action-button>
          @endcan

        </div>
</div>
<script>
    window.modalTitle   = '{{ __("PkgAbsences::seancePlanning.singular") }} : {{ $itemSeancePlanning }}';
    window.showUIId = 'seancePlanning-crud-show';
    window.contextState = @json($contextState);
    window.sessionState = @json($sessionState);
    window.viewState    = @json($viewState);
</script>
@show