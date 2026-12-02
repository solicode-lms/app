{{-- Ce fichier est maintenu par ESSARRAJ Fouad --}}

@section('presence-form')
<form 
    class="crud-form custom-form context-state container" 
    id="presenceForm"
    action="{{ isset($bulkEdit) && $bulkEdit ? route('presences.bulkUpdate') : ($itemPresence->id ? route('presences.update', $itemPresence->id) : route('presences.store')) }}"
    method="POST"
    novalidate > 
    
    @csrf

    @if ($itemPresence->id)
        <input type="hidden" name="id" value="{{ $itemPresence->id }}">
        @method('PUT')
    @endif
    @if ($bulkEdit && !empty($presence_ids))
        @foreach ($presence_ids as $id)
            <input type="hidden" name="presence_ids[]" value="{{ $id }}">
        @endforeach
    @endif

    <div class="card-body">


  

  
    

    
    <div class="row">
        <x-form-field :defined_vars="get_defined_vars()" :entity="$itemPresence" field="seance_formation_id" :bulkEdit="$bulkEdit">

      <div class="form-group col-12 col-md-6">
          @if ($bulkEdit)
          <div class="bulk-check">
              <input 
              type="checkbox" 
              class="check-input" 
              name="fields_modifiables[]" 
              value="seance_formation_id" 
              id="bulk_field_seance_formation_id" 
              title="Appliquer ce champ à tous les éléments sélectionnés" data-toggle="tooltip">
          </div>
          @endif
          <label for="seance_formation_id">
            {{ ucfirst(__('PkgAbsences::seanceFormation.singular')) }}
            <span class="text-danger">*</span>
          </label>
                      <select 
            id="seance_formation_id" 
            required
            
            
            name="seance_formation_id" 
            class="form-control select2">
             <option value="">Sélectionnez une option</option>
                @foreach ($seanceFormations as $seanceFormation)
                    <option value="{{ $seanceFormation->id }}" 
                        {{ (isset($itemPresence) && $itemPresence->seance_formation_id == $seanceFormation->id) || (old('seance_formation_id>') == $seanceFormation->id) ? 'selected' : '' }}>
                        {{ $seanceFormation }}
                    </option>
                @endforeach
            </select>
          @error('seance_formation_id')
            <div class="text-danger">{{ $message }}</div>
          @enderror
      </div>
  
</x-form-field>

<x-form-field :defined_vars="get_defined_vars()" :entity="$itemPresence" field="apprenant_id" :bulkEdit="$bulkEdit">

      <div class="form-group col-12 col-md-6">
          @if ($bulkEdit)
          <div class="bulk-check">
              <input 
              type="checkbox" 
              class="check-input" 
              name="fields_modifiables[]" 
              value="apprenant_id" 
              id="bulk_field_apprenant_id" 
              title="Appliquer ce champ à tous les éléments sélectionnés" data-toggle="tooltip">
          </div>
          @endif
          <label for="apprenant_id">
            {{ ucfirst(__('PkgApprenants::apprenant.singular')) }}
            <span class="text-danger">*</span>
          </label>
                      <select 
            id="apprenant_id" 
            required
            
            
            name="apprenant_id" 
            class="form-control select2">
             <option value="">Sélectionnez une option</option>
                @foreach ($apprenants as $apprenant)
                    <option value="{{ $apprenant->id }}" 
                        {{ (isset($itemPresence) && $itemPresence->apprenant_id == $apprenant->id) || (old('apprenant_id>') == $apprenant->id) ? 'selected' : '' }}>
                        {{ $apprenant }}
                    </option>
                @endforeach
            </select>
          @error('apprenant_id')
            <div class="text-danger">{{ $message }}</div>
          @enderror
      </div>
  
</x-form-field>

<x-form-field :defined_vars="get_defined_vars()" :entity="$itemPresence" field="confirme_apprenant_at" :bulkEdit="$bulkEdit">

      <div class="form-group col-12 col-md-6">
          @if ($bulkEdit)
          <div class="bulk-check">
              <input 
              type="checkbox" 
              class="check-input" 
              name="fields_modifiables[]" 
              value="confirme_apprenant_at" 
              id="bulk_field_confirme_apprenant_at" 
              title="Appliquer ce champ à tous les éléments sélectionnés" data-toggle="tooltip">
          </div>
          @endif
          <label for="confirme_apprenant_at">
            {{ ucfirst(__('PkgAbsences::presence.confirme_apprenant_at')) }}
            
          </label>
                      <input
                name="confirme_apprenant_at"
                type="text"
                class="form-control datetimepicker"
                
                
                
                id="confirme_apprenant_at"
                placeholder="{{ __('PkgAbsences::presence.confirme_apprenant_at') }}"
                value="{{ $itemPresence ? $itemPresence->confirme_apprenant_at : old('confirme_apprenant_at') }}">

          @error('confirme_apprenant_at')
            <div class="text-danger">{{ $message }}</div>
          @enderror
      </div>
  
</x-form-field>

<x-form-field :defined_vars="get_defined_vars()" :entity="$itemPresence" field="est_present" :bulkEdit="$bulkEdit">

      <div class="form-group col-12 col-md-6">
          @if ($bulkEdit)
          <div class="bulk-check">
              <input 
              type="checkbox" 
              class="check-input" 
              name="fields_modifiables[]" 
              value="est_present" 
              id="bulk_field_est_present" 
              title="Appliquer ce champ à tous les éléments sélectionnés" data-toggle="tooltip">
          </div>
          @endif
          <label for="est_present">
            {{ ucfirst(__('PkgAbsences::presence.est_present')) }}
            
          </label>
                      <input type="hidden" name="est_present" value="0">
            <input
                name="est_present"
                type="checkbox"
                class="form-control d-block"
                
                
                
                id="est_present"
                value="1"
                {{ old('est_present', $itemPresence ? $itemPresence->est_present : 0) ? 'checked' : '' }}>
          @error('est_present')
            <div class="text-danger">{{ $message }}</div>
          @enderror
      </div>
  
</x-form-field>

<x-form-field :defined_vars="get_defined_vars()" :entity="$itemPresence" field="remarque" :bulkEdit="$bulkEdit">

      <div class="form-group col-12 col-md-12">
          @if ($bulkEdit)
          <div class="bulk-check">
              <input 
              type="checkbox" 
              class="check-input" 
              name="fields_modifiables[]" 
              value="remarque" 
              id="bulk_field_remarque" 
              title="Appliquer ce champ à tous les éléments sélectionnés" data-toggle="tooltip">
          </div>
          @endif
          <label for="remarque">
            {{ ucfirst(__('PkgAbsences::presence.remarque')) }}
            
          </label>
                      <textarea rows="" cols=""
                name="remarque"
                class="form-control richText"
                
                
                
                id="remarque">
                {!! \App\Helpers\TextHelper::sanitizeTextarea(old('remarque', $itemPresence->remarque ?? '')) !!}
                </textarea>
          @error('remarque')
            <div class="text-danger">{{ $message }}</div>
          @enderror
      </div>
  
</x-form-field>


    </div>
  


    </div>

    <div class="card-footer">
        <a href="{{ route('presences.index') }}" class="btn btn-default form-cancel-button">{{ __('Core::msg.cancel') }}</a>
        <button type="submit" class="btn btn-info ml-2">{{ $itemPresence->id ? __('Core::msg.edit') : __('Core::msg.add') }}</button>
    </div>
</form>
@show


<script>

</script>
<script>
    
    @if ($bulkEdit)
        window.modalTitle = '{{__("PkgAbsences::presence.singular") }} : {{__("Core::msg.edition_en_masse") }}'
    @else
        window.modalTitle = '{{__("PkgAbsences::presence.singular") }} : {{$itemPresence}}'
    @endif
     window.contextState = @json($contextState);
     window.sessionState = @json($sessionState);
     window.viewState = @json($viewState);
</script>
