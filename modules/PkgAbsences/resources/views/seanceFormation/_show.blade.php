{{-- Ce fichier est maintenu par ESSARRAJ Fouad --}}

@section('seanceFormation-show')
<div id="seanceFormation-crud-show">
        <div class="card-body">
            <div class="row no-gutters mb-4">
            <div class="show_group col-12 col-md-6 col-lg-6 mb-3 px-2 ">
                <div class="border rounded p-2 h-100">
                  <small class="text-muted d-block">{{ ucfirst(__('PkgAbsences::seancePlanning.singular')) }}</small>

                {{-- Affichage texte classique --}}
                @if($itemSeanceFormation->seancePlanning)
                  {{ $itemSeanceFormation->seancePlanning }}
                @else
                  <span class="text-muted">—</span>
                @endif
                </div>
            </div>
            <div class="show_group col-12 col-md-6 col-lg-6 mb-3 px-2 ">
                <div class="border rounded p-2 h-100">
                  <small class="text-muted d-block">{{ ucfirst(__('PkgAbsences::seanceFormation.date_seance')) }}</small>
                  <span>
                    @if ($itemSeanceFormation->date_seance)
                    {{ \Carbon\Carbon::parse($itemSeanceFormation->date_seance)->isoFormat('LLL') }}
                    @else
                    —
                    @endif
                  </span>                </div>
            </div>
            <div class="show_group col-12 col-md-12 col-lg-12 mb-3 px-2 ">
                <div class="border rounded p-2 h-100">
                  <small class="text-muted d-block">{{ ucfirst(__('PkgAbsences::seanceFormation.remarque')) }}</small>
                  <!-- Valeur avec sauts de ligne -->
                  @if(! is_null($itemSeanceFormation->remarque) && $itemSeanceFormation->remarque !== '')
                    {!! $itemSeanceFormation->remarque !!}
                  @else
                    <span class="text-muted">—</span>
                  @endif                </div>
            </div>
            <div class="show_group col-12 col-md-6 col-lg-6 mb-3 px-2 ">
                <div class="border rounded p-2 h-100">
                  <small class="text-muted d-block">{{ ucfirst(__('PkgAbsences::seanceFormation.est_cloturee')) }}</small>
                  @if($itemSeanceFormation->est_cloturee)
                  <span class="badge badge-success">{{ __('Oui') }}</span>
                  @else
                  <span class="badge badge-secondary">{{ __('Non') }}</span>
                  @endif                </div>
            </div>
            <div class="show_group col-12 col-md-6 col-lg-6 mb-3 px-2 ">
                <div class="border rounded p-2 h-100">
                  <small class="text-muted d-block">{{ ucfirst(__('PkgAbsences::seanceFormation.forcer_confirmation_apprenant')) }}</small>
                  @if($itemSeanceFormation->forcer_confirmation_apprenant)
                  <span class="badge badge-success">{{ __('Oui') }}</span>
                  @else
                  <span class="badge badge-secondary">{{ __('Non') }}</span>
                  @endif                </div>
            </div>
            <div class="show_group col-12 col-md-6 col-lg-6 mb-3 px-2 ">
                <div class="border rounded p-2 h-100">
                  <small class="text-muted d-block">{{ ucfirst(__('PkgAbsences::seanceFormation.est_creee_automatiquement')) }}</small>
                  @if($itemSeanceFormation->est_creee_automatiquement)
                  <span class="badge badge-success">{{ __('Oui') }}</span>
                  @else
                  <span class="badge badge-secondary">{{ __('Non') }}</span>
                  @endif                </div>
            </div>
            @if(
                  (auth()->user()?->can('show-presence') && $itemSeanceFormation->presences->isNotEmpty())  
                  || auth()->user()?->can('create-presence')
                  || (auth()->user()?->can('edit-presence')  && $itemSeanceFormation->presences->isNotEmpty() )
                  )
            <div class="col-12 col-md-12 mb-3 px-2 show-has-many">
                  <div class="border rounded p-2 h-100 " >
                  <small class="text-muted d-block">  {{ ucfirst(__('PkgAbsences::presence.plural')) }}</small>
                  <div class="pt-2">
                        @include('PkgAbsences::presence._index',['isMany' => true, "edit_has_many" => false,"contextKey" => 'seanceFormation.show_' . $itemSeanceFormation->id])
                  </div>
                  </div>
            </div>
            @endif

            </div>
        </div>
        <div class="card-footer">
          <a href="{{ route('seanceFormations.index') }}" class="btn btn-default form-cancel-button">{{ __('Core::msg.cancel') }}</a>
       
          @can('edit-seanceFormation')
          <x-action-button :entity="$itemSeanceFormation" actionName="edit">
          @can('update', $itemSeanceFormation)
              <a href="{{ route('seanceFormations.edit', ['seanceFormation' => $itemSeanceFormation->id]) }}" data-id="{{$itemSeanceFormation->id}}" class="btn btn-info ml-2 editEntity">
                  <i class="fas fa-pen-square"></i>
              </a>
          @endcan
          </x-action-button>
          @endcan

        </div>
</div>
<script>
    window.modalTitle   = '{{ __("PkgAbsences::seanceFormation.singular") }} : {{ $itemSeanceFormation }}';
    window.showUIId = 'seanceFormation-crud-show';
    window.contextState = @json($contextState);
    window.sessionState = @json($sessionState);
    window.viewState    = @json($viewState);
</script>
@show