{{-- Ce fichier est maintenu par ESSARRAJ Fouad --}}

@section('presenceTacheAbsence-show')
<div id="presenceTacheAbsence-crud-show">
        <div class="card-body">
            <div class="row no-gutters mb-4">
            <div class="show_group col-12 col-md-6 col-lg-6 mb-3 px-2 ">
                <div class="border rounded p-2 h-100">
                  <small class="text-muted d-block">{{ ucfirst(__('PkgAbsences::presence.singular')) }}</small>

                {{-- Affichage texte classique --}}
                @if($itemPresenceTacheAbsence->presence)
                  {{ $itemPresenceTacheAbsence->presence }}
                @else
                  <span class="text-muted">—</span>
                @endif
                </div>
            </div>
            <div class="show_group col-12 col-md-6 col-lg-6 mb-3 px-2 ">
                <div class="border rounded p-2 h-100">
                  <small class="text-muted d-block">{{ ucfirst(__('PkgRealisationTache::realisationTache.singular')) }}</small>

                {{-- Affichage texte classique --}}
                @if($itemPresenceTacheAbsence->realisationTache)
                  {{ $itemPresenceTacheAbsence->realisationTache }}
                @else
                  <span class="text-muted">—</span>
                @endif
                </div>
            </div>
            <div class="show_group col-12 col-md-6 col-lg-6 mb-3 px-2 ">
                <div class="border rounded p-2 h-100">
                  <small class="text-muted d-block">{{ ucfirst(__('PkgRealisationTache::etatRealisationTache.singular')) }}</small>

                {{-- Affichage sous forme de badge --}}
                @if($itemPresenceTacheAbsence->ancienEtatRealisationTache)
                  <x-badge 
                    :text="$itemPresenceTacheAbsence->ancienEtatRealisationTache" 
                    :background="$itemPresenceTacheAbsence->ancienEtatRealisationTache->sysColor->hex ?? '#6c757d'" 
                  />
                @else
                  <span class="text-muted">—</span>
                @endif
                </div>
            </div>
            </div>
        </div>
        <div class="card-footer">
          <a href="{{ route('presenceTacheAbsences.index') }}" class="btn btn-default form-cancel-button">{{ __('Core::msg.cancel') }}</a>
       
          @can('edit-presenceTacheAbsence')
          <x-action-button :entity="$itemPresenceTacheAbsence" actionName="edit">
          @can('update', $itemPresenceTacheAbsence)
              <a href="{{ route('presenceTacheAbsences.edit', ['presenceTacheAbsence' => $itemPresenceTacheAbsence->id]) }}" data-id="{{$itemPresenceTacheAbsence->id}}" class="btn btn-info ml-2 editEntity">
                  <i class="fas fa-pen-square"></i>
              </a>
          @endcan
          </x-action-button>
          @endcan

        </div>
</div>
<script>
    window.modalTitle   = '{{ __("PkgAbsences::presenceTacheAbsence.singular") }} : {{ $itemPresenceTacheAbsence }}';
    window.showUIId = 'presenceTacheAbsence-crud-show';
    window.contextState = @json($contextState);
    window.sessionState = @json($sessionState);
    window.viewState    = @json($viewState);
</script>
@show