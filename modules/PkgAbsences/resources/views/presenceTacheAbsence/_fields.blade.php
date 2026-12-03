{{-- Ce fichier est maintenu par ESSARRAJ Fouad --}}

@section('presenceTacheAbsence-form')
<form 
    class="crud-form custom-form context-state container" 
    id="presenceTacheAbsenceForm"
    action="{{ isset($bulkEdit) && $bulkEdit ? route('presenceTacheAbsences.bulkUpdate') : ($itemPresenceTacheAbsence->id ? route('presenceTacheAbsences.update', $itemPresenceTacheAbsence->id) : route('presenceTacheAbsences.store')) }}"
    method="POST"
    novalidate > 
    
    @csrf

    @if ($itemPresenceTacheAbsence->id)
        <input type="hidden" name="id" value="{{ $itemPresenceTacheAbsence->id }}">
        @method('PUT')
    @endif
    @if ($bulkEdit && !empty($presenceTacheAbsence_ids))
        @foreach ($presenceTacheAbsence_ids as $id)
            <input type="hidden" name="presenceTacheAbsence_ids[]" value="{{ $id }}">
        @endforeach
    @endif

    <div class="card-body">


  

  
    

    
    <div class="row">
        <x-form-field :defined_vars="get_defined_vars()" :entity="$itemPresenceTacheAbsence" field="presence_id" :bulkEdit="$bulkEdit">

      <div class="form-group col-12 col-md-6">
          @if ($bulkEdit)
          <div class="bulk-check">
              <input 
              type="checkbox" 
              class="check-input" 
              name="fields_modifiables[]" 
              value="presence_id" 
              id="bulk_field_presence_id" 
              title="Appliquer ce champ à tous les éléments sélectionnés" data-toggle="tooltip">
          </div>
          @endif
          <label for="presence_id">
            {{ ucfirst(__('PkgAbsences::presence.singular')) }}
            <span class="text-danger">*</span>
          </label>
                      <select 
            id="presence_id" 
            required
            
            
            name="presence_id" 
            class="form-control select2">
             <option value="">Sélectionnez une option</option>
                @foreach ($presences as $presence)
                    <option value="{{ $presence->id }}" 
                        {{ (isset($itemPresenceTacheAbsence) && $itemPresenceTacheAbsence->presence_id == $presence->id) || (old('presence_id>') == $presence->id) ? 'selected' : '' }}>
                        {{ $presence }}
                    </option>
                @endforeach
            </select>
          @error('presence_id')
            <div class="text-danger">{{ $message }}</div>
          @enderror
      </div>
  
</x-form-field>

<x-form-field :defined_vars="get_defined_vars()" :entity="$itemPresenceTacheAbsence" field="realisation_tache_id" :bulkEdit="$bulkEdit">

      <div class="form-group col-12 col-md-6">
          @if ($bulkEdit)
          <div class="bulk-check">
              <input 
              type="checkbox" 
              class="check-input" 
              name="fields_modifiables[]" 
              value="realisation_tache_id" 
              id="bulk_field_realisation_tache_id" 
              title="Appliquer ce champ à tous les éléments sélectionnés" data-toggle="tooltip">
          </div>
          @endif
          <label for="realisation_tache_id">
            {{ ucfirst(__('PkgRealisationTache::realisationTache.singular')) }}
            <span class="text-danger">*</span>
          </label>
                      <select 
            id="realisation_tache_id" 
            required
            
            
            name="realisation_tache_id" 
            class="form-control select2">
             <option value="">Sélectionnez une option</option>
                @foreach ($realisationTaches as $realisationTache)
                    <option value="{{ $realisationTache->id }}" 
                        {{ (isset($itemPresenceTacheAbsence) && $itemPresenceTacheAbsence->realisation_tache_id == $realisationTache->id) || (old('realisation_tache_id>') == $realisationTache->id) ? 'selected' : '' }}>
                        {{ $realisationTache }}
                    </option>
                @endforeach
            </select>
          @error('realisation_tache_id')
            <div class="text-danger">{{ $message }}</div>
          @enderror
      </div>
  
</x-form-field>

<x-form-field :defined_vars="get_defined_vars()" :entity="$itemPresenceTacheAbsence" field="ancien_etat_realisation_tache_id" :bulkEdit="$bulkEdit">

      <div class="form-group col-12 col-md-6">
          @if ($bulkEdit)
          <div class="bulk-check">
              <input 
              type="checkbox" 
              class="check-input" 
              name="fields_modifiables[]" 
              value="ancien_etat_realisation_tache_id" 
              id="bulk_field_ancien_etat_realisation_tache_id" 
              title="Appliquer ce champ à tous les éléments sélectionnés" data-toggle="tooltip">
          </div>
          @endif
          <label for="ancien_etat_realisation_tache_id">
            {{ ucfirst(__('PkgRealisationTache::etatRealisationTache.singular')) }}
            <span class="text-danger">*</span>
          </label>
                      <select 
            id="ancien_etat_realisation_tache_id" 
            required
            
            
            name="ancien_etat_realisation_tache_id" 
            class="form-control select2">
             <option value="">Sélectionnez une option</option>
                @foreach ($ancienEtatRealisationTaches as $etatRealisationTache)
                    <option value="{{ $etatRealisationTache->id }}" data-color="{{ $etatRealisationTache->sysColor?->hex }}" 
                        {{ (isset($itemPresenceTacheAbsence) && $itemPresenceTacheAbsence->ancien_etat_realisation_tache_id == $etatRealisationTache->id) || (old('ancien_etat_realisation_tache_id>') == $etatRealisationTache->id) ? 'selected' : '' }}>
                        {{ $etatRealisationTache }}
                    </option>
                @endforeach
            </select>
          @error('ancien_etat_realisation_tache_id')
            <div class="text-danger">{{ $message }}</div>
          @enderror
      </div>
  
</x-form-field>


    </div>
  


    </div>

    <div class="card-footer">
        <a href="{{ route('presenceTacheAbsences.index') }}" class="btn btn-default form-cancel-button">{{ __('Core::msg.cancel') }}</a>
        <button type="submit" class="btn btn-info ml-2">{{ $itemPresenceTacheAbsence->id ? __('Core::msg.edit') : __('Core::msg.add') }}</button>
    </div>
</form>
@show


<script>

</script>
<script>
    
    @if ($bulkEdit)
        window.modalTitle = '{{__("PkgAbsences::presenceTacheAbsence.singular") }} : {{__("Core::msg.edition_en_masse") }}'
    @else
        window.modalTitle = '{{__("PkgAbsences::presenceTacheAbsence.singular") }} : {{$itemPresenceTacheAbsence}}'
    @endif
     window.contextState = @json($contextState);
     window.sessionState = @json($sessionState);
     window.viewState = @json($viewState);
</script>
