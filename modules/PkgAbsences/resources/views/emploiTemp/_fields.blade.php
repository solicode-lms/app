{{-- Ce fichier est maintenu par ESSARRAJ Fouad --}}

@section('emploiTemp-form')
<form 
    class="crud-form custom-form context-state container" 
    id="emploiTempForm"
    action="{{ isset($bulkEdit) && $bulkEdit ? route('emploiTemps.bulkUpdate') : ($itemEmploiTemp->id ? route('emploiTemps.update', $itemEmploiTemp->id) : route('emploiTemps.store')) }}"
    method="POST"
    novalidate > 
    
    @csrf

    @if ($itemEmploiTemp->id)
        <input type="hidden" name="id" value="{{ $itemEmploiTemp->id }}">
        @method('PUT')
    @endif
    @if ($bulkEdit && !empty($emploiTemp_ids))
        @foreach ($emploiTemp_ids as $id)
            <input type="hidden" name="emploiTemp_ids[]" value="{{ $id }}">
        @endforeach
    @endif

    <div class="card-body">


  

  
    

    
    <div class="row">
        <x-form-field :defined_vars="get_defined_vars()" :entity="$itemEmploiTemp" field="titre" :bulkEdit="$bulkEdit">

      <div class="form-group col-12 col-md-6">
          @if ($bulkEdit)
          <div class="bulk-check">
              <input 
              type="checkbox" 
              class="check-input" 
              name="fields_modifiables[]" 
              value="titre" 
              id="bulk_field_titre" 
              title="Appliquer ce champ à tous les éléments sélectionnés" data-toggle="tooltip">
          </div>
          @endif
          <label for="titre">
            {{ ucfirst(__('PkgAbsences::emploiTemp.titre')) }}
            <span class="text-danger">*</span>
          </label>
           <input
                name="titre"
                type="input"
                class="form-control"
                required
                
                
                id="titre"
                placeholder="{{ __('PkgAbsences::emploiTemp.titre') }}"
                value="{{ $itemEmploiTemp ? $itemEmploiTemp->titre : old('titre') }}">
          @error('titre')
            <div class="text-danger">{{ $message }}</div>
          @enderror
      </div>
  
</x-form-field>

<x-form-field :defined_vars="get_defined_vars()" :entity="$itemEmploiTemp" field="date_debut" :bulkEdit="$bulkEdit">

      <div class="form-group col-12 col-md-6">
          @if ($bulkEdit)
          <div class="bulk-check">
              <input 
              type="checkbox" 
              class="check-input" 
              name="fields_modifiables[]" 
              value="date_debut" 
              id="bulk_field_date_debut" 
              title="Appliquer ce champ à tous les éléments sélectionnés" data-toggle="tooltip">
          </div>
          @endif
          <label for="date_debut">
            {{ ucfirst(__('PkgAbsences::emploiTemp.date_debut')) }}
            <span class="text-danger">*</span>
          </label>
                      <input
                name="date_debut"
                type="text"
                class="form-control datetimepicker"
                required
                
                
                id="date_debut"
                placeholder="{{ __('PkgAbsences::emploiTemp.date_debut') }}"
                value="{{ $itemEmploiTemp ? $itemEmploiTemp->date_debut : old('date_debut') }}">

          @error('date_debut')
            <div class="text-danger">{{ $message }}</div>
          @enderror
      </div>
  
</x-form-field>

<x-form-field :defined_vars="get_defined_vars()" :entity="$itemEmploiTemp" field="date_fin" :bulkEdit="$bulkEdit">

      <div class="form-group col-12 col-md-6">
          @if ($bulkEdit)
          <div class="bulk-check">
              <input 
              type="checkbox" 
              class="check-input" 
              name="fields_modifiables[]" 
              value="date_fin" 
              id="bulk_field_date_fin" 
              title="Appliquer ce champ à tous les éléments sélectionnés" data-toggle="tooltip">
          </div>
          @endif
          <label for="date_fin">
            {{ ucfirst(__('PkgAbsences::emploiTemp.date_fin')) }}
            <span class="text-danger">*</span>
          </label>
                      <input
                name="date_fin"
                type="text"
                class="form-control datetimepicker"
                required
                
                
                id="date_fin"
                placeholder="{{ __('PkgAbsences::emploiTemp.date_fin') }}"
                value="{{ $itemEmploiTemp ? $itemEmploiTemp->date_fin : old('date_fin') }}">

          @error('date_fin')
            <div class="text-danger">{{ $message }}</div>
          @enderror
      </div>
  
</x-form-field>

<x-form-field :defined_vars="get_defined_vars()" :entity="$itemEmploiTemp" field="formateur_id" :bulkEdit="$bulkEdit">

      <div class="form-group col-12 col-md-6">
          @if ($bulkEdit)
          <div class="bulk-check">
              <input 
              type="checkbox" 
              class="check-input" 
              name="fields_modifiables[]" 
              value="formateur_id" 
              id="bulk_field_formateur_id" 
              title="Appliquer ce champ à tous les éléments sélectionnés" data-toggle="tooltip">
          </div>
          @endif
          <label for="formateur_id">
            {{ ucfirst(__('PkgFormation::formateur.singular')) }}
            <span class="text-danger">*</span>
          </label>
                      <select 
            id="formateur_id" 
            required
            
            
            name="formateur_id" 
            class="form-control select2">
             <option value="">Sélectionnez une option</option>
                @foreach ($formateurs as $formateur)
                    <option value="{{ $formateur->id }}" 
                        {{ (isset($itemEmploiTemp) && $itemEmploiTemp->formateur_id == $formateur->id) || (old('formateur_id>') == $formateur->id) ? 'selected' : '' }}>
                        {{ $formateur }}
                    </option>
                @endforeach
            </select>
          @error('formateur_id')
            <div class="text-danger">{{ $message }}</div>
          @enderror
      </div>
  
</x-form-field>

<x-form-field :defined_vars="get_defined_vars()" :entity="$itemEmploiTemp" field="annee_formation_id" :bulkEdit="$bulkEdit">

      <div class="form-group col-12 col-md-6">
          @if ($bulkEdit)
          <div class="bulk-check">
              <input 
              type="checkbox" 
              class="check-input" 
              name="fields_modifiables[]" 
              value="annee_formation_id" 
              id="bulk_field_annee_formation_id" 
              title="Appliquer ce champ à tous les éléments sélectionnés" data-toggle="tooltip">
          </div>
          @endif
          <label for="annee_formation_id">
            {{ ucfirst(__('PkgFormation::anneeFormation.singular')) }}
            
          </label>
                      <select 
            id="annee_formation_id" 
            
            
            
            name="annee_formation_id" 
            class="form-control select2">
             <option value="">Sélectionnez une option</option>
                @foreach ($anneeFormations as $anneeFormation)
                    <option value="{{ $anneeFormation->id }}" 
                        {{ (isset($itemEmploiTemp) && $itemEmploiTemp->annee_formation_id == $anneeFormation->id) || (old('annee_formation_id>') == $anneeFormation->id) ? 'selected' : '' }}>
                        {{ $anneeFormation }}
                    </option>
                @endforeach
            </select>
          @error('annee_formation_id')
            <div class="text-danger">{{ $message }}</div>
          @enderror
      </div>
  
</x-form-field>

<x-form-field :defined_vars="get_defined_vars()" :entity="$itemEmploiTemp" field="remarque" :bulkEdit="$bulkEdit">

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
            {{ ucfirst(__('PkgAbsences::emploiTemp.remarque')) }}
            
          </label>
                      <textarea rows="" cols=""
                name="remarque"
                class="form-control richText"
                
                
                
                id="remarque">
                {!! \App\Helpers\TextHelper::sanitizeTextarea(old('remarque', $itemEmploiTemp->remarque ?? '')) !!}
                </textarea>
          @error('remarque')
            <div class="text-danger">{{ $message }}</div>
          @enderror
      </div>
  
</x-form-field>

<x-form-field :defined_vars="get_defined_vars()" :entity="$itemEmploiTemp" field="est_actif" :bulkEdit="$bulkEdit">

      <div class="form-group col-12 col-md-6">
          @if ($bulkEdit)
          <div class="bulk-check">
              <input 
              type="checkbox" 
              class="check-input" 
              name="fields_modifiables[]" 
              value="est_actif" 
              id="bulk_field_est_actif" 
              title="Appliquer ce champ à tous les éléments sélectionnés" data-toggle="tooltip">
          </div>
          @endif
          <label for="est_actif">
            {{ ucfirst(__('PkgAbsences::emploiTemp.est_actif')) }}
            
          </label>
                      <input type="hidden" name="est_actif" value="0">
            <input
                name="est_actif"
                type="checkbox"
                class="form-control d-block"
                
                
                
                id="est_actif"
                value="1"
                {{ old('est_actif', $itemEmploiTemp ? $itemEmploiTemp->est_actif : 0) ? 'checked' : '' }}>
          @error('est_actif')
            <div class="text-danger">{{ $message }}</div>
          @enderror
      </div>
  
</x-form-field>

<x-form-field :defined_vars="get_defined_vars()" :entity="$itemEmploiTemp" field="gestion_automatique_absence" :bulkEdit="$bulkEdit">

      <div class="form-group col-12 col-md-6">
          @if ($bulkEdit)
          <div class="bulk-check">
              <input 
              type="checkbox" 
              class="check-input" 
              name="fields_modifiables[]" 
              value="gestion_automatique_absence" 
              id="bulk_field_gestion_automatique_absence" 
              title="Appliquer ce champ à tous les éléments sélectionnés" data-toggle="tooltip">
          </div>
          @endif
          <label for="gestion_automatique_absence">
            {{ ucfirst(__('PkgAbsences::emploiTemp.gestion_automatique_absence')) }}
            
          </label>
                      <input type="hidden" name="gestion_automatique_absence" value="0">
            <input
                name="gestion_automatique_absence"
                type="checkbox"
                class="form-control d-block"
                
                
                
                id="gestion_automatique_absence"
                value="1"
                {{ old('gestion_automatique_absence', $itemEmploiTemp ? $itemEmploiTemp->gestion_automatique_absence : 0) ? 'checked' : '' }}>
          @error('gestion_automatique_absence')
            <div class="text-danger">{{ $message }}</div>
          @enderror
      </div>
  
</x-form-field>


    </div>
  


    </div>

    <div class="card-footer">
        <a href="{{ route('emploiTemps.index') }}" class="btn btn-default form-cancel-button">{{ __('Core::msg.cancel') }}</a>
        <button type="submit" class="btn btn-info ml-2">{{ $itemEmploiTemp->id ? __('Core::msg.edit') : __('Core::msg.add') }}</button>
    </div>
</form>
@show


<script>

</script>
<script>
    
    @if ($bulkEdit)
        window.modalTitle = '{{__("PkgAbsences::emploiTemp.singular") }} : {{__("Core::msg.edition_en_masse") }}'
    @else
        window.modalTitle = '{{__("PkgAbsences::emploiTemp.singular") }} : {{$itemEmploiTemp}}'
    @endif
     window.contextState = @json($contextState);
     window.sessionState = @json($sessionState);
     window.viewState = @json($viewState);
</script>
