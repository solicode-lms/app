{{-- Ce fichier est maintenu par ESSARRAJ Fouad --}}

@section('tag-form')
<form 
    class="crud-form custom-form context-state container" 
    id="tagForm"
    action="{{ isset($bulkEdit) && $bulkEdit ? route('tags.bulkUpdate') : ($itemTag->id ? route('tags.update', $itemTag->id) : route('tags.store')) }}"
    method="POST"
    novalidate > 
    
    @csrf

    @if ($itemTag->id)
        <input type="hidden" name="id" value="{{ $itemTag->id }}">
        @method('PUT')
    @endif
    @if ($bulkEdit && !empty($tag_ids))
        @foreach ($tag_ids as $id)
            <input type="hidden" name="tag_ids[]" value="{{ $id }}">
        @endforeach
    @endif

    <div class="card-body">


  

  
    

    
    <div class="row">
        <x-form-field :defined_vars="get_defined_vars()" :entity="$itemTag" field="nom" :bulkEdit="$bulkEdit">

      <div class="form-group col-12 col-md-6">
          @if ($bulkEdit)
          <div class="bulk-check">
              <input 
              type="checkbox" 
              class="check-input" 
              name="fields_modifiables[]" 
              value="nom" 
              id="bulk_field_nom" 
              title="Appliquer ce champ à tous les éléments sélectionnés" data-toggle="tooltip">
          </div>
          @endif
          <label for="nom">
            {{ ucfirst(__('PkgBlog::tag.nom')) }}
            <span class="text-danger">*</span>
          </label>
           <input
                name="nom"
                type="input"
                class="form-control"
                required
                
                
                id="nom"
                placeholder="{{ __('PkgBlog::tag.nom') }}"
                value="{{ $itemTag ? $itemTag->nom : old('nom') }}">
          @error('nom')
            <div class="text-danger">{{ $message }}</div>
          @enderror
      </div>
  
</x-form-field>

<x-form-field :defined_vars="get_defined_vars()" :entity="$itemTag" field="description" :bulkEdit="$bulkEdit">

      <div class="form-group col-12 col-md-12">
          @if ($bulkEdit)
          <div class="bulk-check">
              <input 
              type="checkbox" 
              class="check-input" 
              name="fields_modifiables[]" 
              value="description" 
              id="bulk_field_description" 
              title="Appliquer ce champ à tous les éléments sélectionnés" data-toggle="tooltip">
          </div>
          @endif
          <label for="description">
            {{ ucfirst(__('PkgBlog::tag.description')) }}
            
          </label>
                      <textarea rows="" cols=""
                name="description"
                class="form-control richText"
                
                
                
                id="description">
                {!! \App\Helpers\TextHelper::sanitizeTextarea(old('description', $itemTag->description ?? '')) !!}
                </textarea>
          @error('description')
            <div class="text-danger">{{ $message }}</div>
          @enderror
      </div>
  
</x-form-field>

<x-form-field :defined_vars="get_defined_vars()" :entity="$itemTag" field="articles" :bulkEdit="$bulkEdit">

      <div class="form-group col-12 col-md-6">
          @if ($bulkEdit)
          <div class="bulk-check">
              <input 
              type="checkbox" 
              class="check-input" 
              name="fields_modifiables[]" 
              value="articles" 
              id="bulk_field_articles" 
              title="Appliquer ce champ à tous les éléments sélectionnés" data-toggle="tooltip">
          </div>
          @endif
          <label for="articles">
            {{ ucfirst(__('PkgBlog::article.plural')) }}
            
          </label>
                      <select
                id="articles"
                name="articles[]"
                class="form-control select2"
                
                
                multiple="multiple">
               
                @foreach ($articles as $article)
                    <option value="{{ $article->id }}" 
                        {{ (isset($itemTag) && $itemTag->articles && $itemTag->articles->contains('id', $article->id)) || (is_array(old('articles')) && in_array($article->id, old('articles'))) ? 'selected' : '' }}>
                        {{ $article }}
                    </option>
                @endforeach
            </select>
          @error('articles')
            <div class="text-danger">{{ $message }}</div>
          @enderror
      </div>
  
</x-form-field>


    </div>
  


    </div>

    <div class="card-footer">
        <a href="{{ route('tags.index') }}" class="btn btn-default form-cancel-button">{{ __('Core::msg.cancel') }}</a>
        <button type="submit" class="btn btn-info ml-2">{{ $itemTag->id ? __('Core::msg.edit') : __('Core::msg.add') }}</button>
    </div>
</form>
@show


<script>

</script>
<script>
    
    @if ($bulkEdit)
        window.modalTitle = '{{__("PkgBlog::tag.singular") }} : {{__("Core::msg.edition_en_masse") }}'
    @else
        window.modalTitle = '{{__("PkgBlog::tag.singular") }} : {{$itemTag}}'
    @endif
     window.contextState = @json($contextState);
     window.sessionState = @json($sessionState);
     window.viewState = @json($viewState);
</script>
