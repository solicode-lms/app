{{-- Ce fichier est maintenu par ESSARRAJ Fouad --}}

@section('presence-show')
<div id="presence-crud-show">
        <div class="card-body">
            <div class="row no-gutters mb-4">
            <div class="show_group col-12 col-md-6 col-lg-6 mb-3 px-2 ">
                <div class="border rounded p-2 h-100">
                  <small class="text-muted d-block">{{ ucfirst(__('PkgAbsences::seanceFormation.singular')) }}</small>

                {{-- Affichage texte classique --}}
                @if($itemPresence->seanceFormation)
                  {{ $itemPresence->seanceFormation }}
                @else
                  <span class="text-muted">—</span>
                @endif
                </div>
            </div>
            <div class="show_group col-12 col-md-6 col-lg-6 mb-3 px-2 ">
                <div class="border rounded p-2 h-100">
                  <small class="text-muted d-block">{{ ucfirst(__('PkgApprenants::apprenant.singular')) }}</small>

                {{-- Affichage texte classique --}}
                @if($itemPresence->apprenant)
                  {{ $itemPresence->apprenant }}
                @else
                  <span class="text-muted">—</span>
                @endif
                </div>
            </div>
            <div class="show_group col-12 col-md-6 col-lg-6 mb-3 px-2 ">
                <div class="border rounded p-2 h-100">
                  <small class="text-muted d-block">{{ ucfirst(__('PkgAbsences::presence.confirme_apprenant_at')) }}</small>
                  <span>
                    @if ($itemPresence->confirme_apprenant_at)
                    {{ \Carbon\Carbon::parse($itemPresence->confirme_apprenant_at)->isoFormat('LLL') }}
                    @else
                    —
                    @endif
                  </span>                </div>
            </div>
            <div class="show_group col-12 col-md-6 col-lg-6 mb-3 px-2 ">
                <div class="border rounded p-2 h-100">
                  <small class="text-muted d-block">{{ ucfirst(__('PkgAbsences::presence.est_present')) }}</small>
                  @if($itemPresence->est_present)
                  <span class="badge badge-success">{{ __('Oui') }}</span>
                  @else
                  <span class="badge badge-secondary">{{ __('Non') }}</span>
                  @endif                </div>
            </div>
            <div class="show_group col-12 col-md-12 col-lg-12 mb-3 px-2 ">
                <div class="border rounded p-2 h-100">
                  <small class="text-muted d-block">{{ ucfirst(__('PkgAbsences::presence.remarque')) }}</small>
                  <!-- Valeur avec sauts de ligne -->
                  @if(! is_null($itemPresence->remarque) && $itemPresence->remarque !== '')
                    {!! $itemPresence->remarque !!}
                  @else
                    <span class="text-muted">—</span>
                  @endif                </div>
            </div>
            @if(
                  (auth()->user()?->can('show-presenceTacheAbsence') && $itemPresence->presenceTacheAbsences->isNotEmpty())  
                  || auth()->user()?->can('create-presenceTacheAbsence')
                  || (auth()->user()?->can('edit-presenceTacheAbsence')  && $itemPresence->presenceTacheAbsences->isNotEmpty() )
                  )
            <div class="col-12 col-md-12 mb-3 px-2 show-has-many">
                  <div class="border rounded p-2 h-100 " >
                  <small class="text-muted d-block">  {{ ucfirst(__('PkgAbsences::presenceTacheAbsence.plural')) }}</small>
                  <div class="pt-2">
                        @include('PkgAbsences::presenceTacheAbsence._index',['isMany' => true, "edit_has_many" => false,"contextKey" => 'presence.show_' . $itemPresence->id])
                  </div>
                  </div>
            </div>
            @endif

            </div>
        </div>
        <div class="card-footer">
          <a href="{{ route('presences.index') }}" class="btn btn-default form-cancel-button">{{ __('Core::msg.cancel') }}</a>
       
          @can('edit-presence')
          <x-action-button :entity="$itemPresence" actionName="edit">
          @can('update', $itemPresence)
              <a href="{{ route('presences.edit', ['presence' => $itemPresence->id]) }}" data-id="{{$itemPresence->id}}" class="btn btn-info ml-2 editEntity">
                  <i class="fas fa-pen-square"></i>
              </a>
          @endcan
          </x-action-button>
          @endcan

        </div>
</div>
<script>
    window.modalTitle   = '{{ __("PkgAbsences::presence.singular") }} : {{ $itemPresence }}';
    window.showUIId = 'presence-crud-show';
    window.contextState = @json($contextState);
    window.sessionState = @json($sessionState);
    window.viewState    = @json($viewState);
</script>
@show