{{-- Ce fichier est maintenu par ESSARRAJ Fouad --}}

@section('seanceFormation-form')
<form 
    class="crud-form custom-form context-state container" 
    id="seanceFormationForm"
    action="{{ isset($bulkEdit) && $bulkEdit ? route('seanceFormations.bulkUpdate') : ($itemSeanceFormation->id ? route('seanceFormations.update', $itemSeanceFormation->id) : route('seanceFormations.store')) }}"
    method="POST"
    novalidate > 
    
    @csrf

    @if ($itemSeanceFormation->id)
        <input type="hidden" name="id" value="{{ $itemSeanceFormation->id }}">
        @method('PUT')
    @endif
    @if ($bulkEdit && !empty($seanceFormation_ids))
        @foreach ($seanceFormation_ids as $id)
            <input type="hidden" name="seanceFormation_ids[]" value="{{ $id }}">
        @endforeach
    @endif

    <div class="card-body">


  

  
    

    
    <div class="row">
        <x-form-field :defined_vars="get_defined_vars()" :entity="$itemSeanceFormation" field="seance_planning_id" :bulkEdit="$bulkEdit">

      <div class="form-group col-12 col-md-6">
          @if ($bulkEdit)
          <div class="bulk-check">
              <input 
              type="checkbox" 
              class="check-input" 
              name="fields_modifiables[]" 
              value="seance_planning_id" 
              id="bulk_field_seance_planning_id" 
              title="Appliquer ce champ à tous les éléments sélectionnés" data-toggle="tooltip">
          </div>
          @endif
          <label for="seance_planning_id">
            {{ ucfirst(__('PkgAbsences::seancePlanning.singular')) }}
            <span class="text-danger">*</span>
          </label>
                      <select 
            id="seance_planning_id" 
            required
            
            
            name="seance_planning_id" 
            class="form-control select2">
             <option value="">Sélectionnez une option</option>
                @foreach ($seancePlannings as $seancePlanning)
                    <option value="{{ $seancePlanning->id }}" 
                        {{ (isset($itemSeanceFormation) && $itemSeanceFormation->seance_planning_id == $seancePlanning->id) || (old('seance_planning_id>') == $seancePlanning->id) ? 'selected' : '' }}>
                        {{ $seancePlanning }}
                    </option>
                @endforeach
            </select>
          @error('seance_planning_id')
            <div class="text-danger">{{ $message }}</div>
          @enderror
      </div>
  
</x-form-field>

<x-form-field :defined_vars="get_defined_vars()" :entity="$itemSeanceFormation" field="date_seance" :bulkEdit="$bulkEdit">

      <div class="form-group col-12 col-md-6">
          @if ($bulkEdit)
          <div class="bulk-check">
              <input 
              type="checkbox" 
              class="check-input" 
              name="fields_modifiables[]" 
              value="date_seance" 
              id="bulk_field_date_seance" 
              title="Appliquer ce champ à tous les éléments sélectionnés" data-toggle="tooltip">
          </div>
          @endif
          <label for="date_seance">
            {{ ucfirst(__('PkgAbsences::seanceFormation.date_seance')) }}
            <span class="text-danger">*</span>
          </label>
                      <input
                name="date_seance"
                type="text"
                class="form-control datetimepicker"
                required
                
                
                id="date_seance"
                placeholder="{{ __('PkgAbsences::seanceFormation.date_seance') }}"
                value="{{ $itemSeanceFormation ? $itemSeanceFormation->date_seance : old('date_seance') }}">

          @error('date_seance')
            <div class="text-danger">{{ $message }}</div>
          @enderror
      </div>
  
</x-form-field>

<x-form-field :defined_vars="get_defined_vars()" :entity="$itemSeanceFormation" field="remarque" :bulkEdit="$bulkEdit">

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
            {{ ucfirst(__('PkgAbsences::seanceFormation.remarque')) }}
            
          </label>
                      <textarea rows="" cols=""
                name="remarque"
                class="form-control richText"
                
                
                
                id="remarque">
                {!! \App\Helpers\TextHelper::sanitizeTextarea(old('remarque', $itemSeanceFormation->remarque ?? '')) !!}
                </textarea>
          @error('remarque')
            <div class="text-danger">{{ $message }}</div>
          @enderror
      </div>
  
</x-form-field>

<x-form-field :defined_vars="get_defined_vars()" :entity="$itemSeanceFormation" field="est_cloturee" :bulkEdit="$bulkEdit">

      <div class="form-group col-12 col-md-6">
          @if ($bulkEdit)
          <div class="bulk-check">
              <input 
              type="checkbox" 
              class="check-input" 
              name="fields_modifiables[]" 
              value="est_cloturee" 
              id="bulk_field_est_cloturee" 
              title="Appliquer ce champ à tous les éléments sélectionnés" data-toggle="tooltip">
          </div>
          @endif
          <label for="est_cloturee">
            {{ ucfirst(__('PkgAbsences::seanceFormation.est_cloturee')) }}
            <span class="text-danger">*</span>
          </label>
                      <input type="hidden" name="est_cloturee" value="0">
            <input
                name="est_cloturee"
                type="checkbox"
                class="form-control d-block"
                required
                
                
                id="est_cloturee"
                value="1"
                {{ old('est_cloturee', $itemSeanceFormation ? $itemSeanceFormation->est_cloturee : 0) ? 'checked' : '' }}>
          @error('est_cloturee')
            <div class="text-danger">{{ $message }}</div>
          @enderror
      </div>
  
</x-form-field>

<x-form-field :defined_vars="get_defined_vars()" :entity="$itemSeanceFormation" field="forcer_confirmation_apprenant" :bulkEdit="$bulkEdit">

      <div class="form-group col-12 col-md-6">
          @if ($bulkEdit)
          <div class="bulk-check">
              <input 
              type="checkbox" 
              class="check-input" 
              name="fields_modifiables[]" 
              value="forcer_confirmation_apprenant" 
              id="bulk_field_forcer_confirmation_apprenant" 
              title="Appliquer ce champ à tous les éléments sélectionnés" data-toggle="tooltip">
          </div>
          @endif
          <label for="forcer_confirmation_apprenant">
            {{ ucfirst(__('PkgAbsences::seanceFormation.forcer_confirmation_apprenant')) }}
            <span class="text-danger">*</span>
          </label>
                      <input type="hidden" name="forcer_confirmation_apprenant" value="0">
            <input
                name="forcer_confirmation_apprenant"
                type="checkbox"
                class="form-control d-block"
                required
                
                
                id="forcer_confirmation_apprenant"
                value="1"
                {{ old('forcer_confirmation_apprenant', $itemSeanceFormation ? $itemSeanceFormation->forcer_confirmation_apprenant : 0) ? 'checked' : '' }}>
          @error('forcer_confirmation_apprenant')
            <div class="text-danger">{{ $message }}</div>
          @enderror
      </div>
  
</x-form-field>

<x-form-field :defined_vars="get_defined_vars()" :entity="$itemSeanceFormation" field="est_creee_automatiquement" :bulkEdit="$bulkEdit">

      <div class="form-group col-12 col-md-6">
          @if ($bulkEdit)
          <div class="bulk-check">
              <input 
              type="checkbox" 
              class="check-input" 
              name="fields_modifiables[]" 
              value="est_creee_automatiquement" 
              id="bulk_field_est_creee_automatiquement" 
              title="Appliquer ce champ à tous les éléments sélectionnés" data-toggle="tooltip">
          </div>
          @endif
          <label for="est_creee_automatiquement">
            {{ ucfirst(__('PkgAbsences::seanceFormation.est_creee_automatiquement')) }}
            <span class="text-danger">*</span>
          </label>
                      <input type="hidden" name="est_creee_automatiquement" value="0">
            <input
                name="est_creee_automatiquement"
                type="checkbox"
                class="form-control d-block"
                required
                
                
                id="est_creee_automatiquement"
                value="1"
                {{ old('est_creee_automatiquement', $itemSeanceFormation ? $itemSeanceFormation->est_creee_automatiquement : 0) ? 'checked' : '' }}>
          @error('est_creee_automatiquement')
            <div class="text-danger">{{ $message }}</div>
          @enderror
      </div>
  
</x-form-field>


@if($itemSeanceFormation->id)
@if(
  (auth()->user()?->can('show-presence') && $itemSeanceFormation->presences->isNotEmpty())  
  || auth()->user()?->can('create-presence')
  || (auth()->user()?->can('edit-presence')  && $itemSeanceFormation->presences->isNotEmpty() )
  )
@if (empty($bulkEdit))
<div class="col-12 col-md-12">
   <label for="Presence">
            {{ ucfirst(__('PkgAbsences::presence.plural')) }}
            
    </label>

  @include('PkgAbsences::presence._index',['isMany' => true, "edit_has_many" => false, "data_calcul" => false ,"parent_manager_id" => "seanceFormation-crud","contextKey" => 'seanceFormation.edit_' . $itemSeanceFormation->id])
</div>
@endif
@endif
@endif


    </div>
  


    </div>

    <div class="card-footer">
        <a href="{{ route('seanceFormations.index') }}" class="btn btn-default form-cancel-button">{{ __('Core::msg.cancel') }}</a>
        <button type="submit" class="btn btn-info ml-2">{{ $itemSeanceFormation->id ? __('Core::msg.edit') : __('Core::msg.add') }}</button>
    </div>
</form>
@show


<script>

</script>
<script>
    
    @if ($bulkEdit)
        window.modalTitle = '{{__("PkgAbsences::seanceFormation.singular") }} : {{__("Core::msg.edition_en_masse") }}'
    @else
        window.modalTitle = '{{__("PkgAbsences::seanceFormation.singular") }} : {{$itemSeanceFormation}}'
    @endif
     window.contextState = @json($contextState);
     window.sessionState = @json($sessionState);
     window.viewState = @json($viewState);
</script>
