{{-- Ce fichier est maintenu par ESSARRAJ Fouad --}}

@section('article-form')
<form 
    class="crud-form custom-form context-state container" 
    id="articleForm"
    action="{{ isset($bulkEdit) && $bulkEdit ? route('articles.bulkUpdate') : ($itemArticle->id ? route('articles.update', $itemArticle->id) : route('articles.store')) }}"
    method="POST"
    novalidate > 
    
    @csrf

    @if ($itemArticle->id)
        <input type="hidden" name="id" value="{{ $itemArticle->id }}">
        @method('PUT')
    @endif
    @if ($bulkEdit && !empty($article_ids))
        @foreach ($article_ids as $id)
            <input type="hidden" name="article_ids[]" value="{{ $id }}">
        @endforeach
    @endif

    <div class="card-body">


  

  
    

    
    <div class="row">
        <x-form-field :defined_vars="get_defined_vars()" :entity="$itemArticle" field="titre" :bulkEdit="$bulkEdit">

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
            {{ ucfirst(__('PkgBlog::article.titre')) }}
            <span class="text-danger">*</span>
          </label>
           <input
                name="titre"
                type="input"
                class="form-control"
                required
                
                
                id="titre"
                placeholder="{{ __('PkgBlog::article.titre') }}"
                value="{{ $itemArticle ? $itemArticle->titre : old('titre') }}">
          @error('titre')
            <div class="text-danger">{{ $message }}</div>
          @enderror
      </div>
  
</x-form-field>

<x-form-field :defined_vars="get_defined_vars()" :entity="$itemArticle" field="contenu" :bulkEdit="$bulkEdit">

      <div class="form-group col-12 col-md-12">
          @if ($bulkEdit)
          <div class="bulk-check">
              <input 
              type="checkbox" 
              class="check-input" 
              name="fields_modifiables[]" 
              value="contenu" 
              id="bulk_field_contenu" 
              title="Appliquer ce champ à tous les éléments sélectionnés" data-toggle="tooltip">
          </div>
          @endif
          <label for="contenu">
            {{ ucfirst(__('PkgBlog::article.contenu')) }}
            
          </label>
                      <textarea rows="" cols=""
                name="contenu"
                class="form-control richText"
                
                
                
                id="contenu">
                {!! \App\Helpers\TextHelper::sanitizeTextarea(old('contenu', $itemArticle->contenu ?? '')) !!}
                </textarea>
          @error('contenu')
            <div class="text-danger">{{ $message }}</div>
          @enderror
      </div>
  
</x-form-field>

<x-form-field :defined_vars="get_defined_vars()" :entity="$itemArticle" field="est_publie" :bulkEdit="$bulkEdit">

      <div class="form-group col-12 col-md-6">
          @if ($bulkEdit)
          <div class="bulk-check">
              <input 
              type="checkbox" 
              class="check-input" 
              name="fields_modifiables[]" 
              value="est_publie" 
              id="bulk_field_est_publie" 
              title="Appliquer ce champ à tous les éléments sélectionnés" data-toggle="tooltip">
          </div>
          @endif
          <label for="est_publie">
            {{ ucfirst(__('PkgBlog::article.est_publie')) }}
            <span class="text-danger">*</span>
          </label>
                      <input type="hidden" name="est_publie" value="0">
            <input
                name="est_publie"
                type="checkbox"
                class="form-control d-block"
                required
                
                
                id="est_publie"
                value="1"
                {{ old('est_publie', $itemArticle ? $itemArticle->est_publie : 0) ? 'checked' : '' }}>
          @error('est_publie')
            <div class="text-danger">{{ $message }}</div>
          @enderror
      </div>
  
</x-form-field>

<x-form-field :defined_vars="get_defined_vars()" :entity="$itemArticle" field="date_publication" :bulkEdit="$bulkEdit">

      <div class="form-group col-12 col-md-6">
          @if ($bulkEdit)
          <div class="bulk-check">
              <input 
              type="checkbox" 
              class="check-input" 
              name="fields_modifiables[]" 
              value="date_publication" 
              id="bulk_field_date_publication" 
              title="Appliquer ce champ à tous les éléments sélectionnés" data-toggle="tooltip">
          </div>
          @endif
          <label for="date_publication">
            {{ ucfirst(__('PkgBlog::article.date_publication')) }}
            
          </label>
                      <input
                name="date_publication"
                type="text"
                class="form-control datetimepicker"
                
                
                
                id="date_publication"
                placeholder="{{ __('PkgBlog::article.date_publication') }}"
                value="{{ $itemArticle ? $itemArticle->date_publication : old('date_publication') }}">

          @error('date_publication')
            <div class="text-danger">{{ $message }}</div>
          @enderror
      </div>
  
</x-form-field>

<x-form-field :defined_vars="get_defined_vars()" :entity="$itemArticle" field="categorie_id" :bulkEdit="$bulkEdit">

      <div class="form-group col-12 col-md-6">
          @if ($bulkEdit)
          <div class="bulk-check">
              <input 
              type="checkbox" 
              class="check-input" 
              name="fields_modifiables[]" 
              value="categorie_id" 
              id="bulk_field_categorie_id" 
              title="Appliquer ce champ à tous les éléments sélectionnés" data-toggle="tooltip">
          </div>
          @endif
          <label for="categorie_id">
            {{ ucfirst(__('PkgBlog::categorie.singular')) }}
            <span class="text-danger">*</span>
          </label>
                      <select 
            id="categorie_id" 
            required
            
            
            name="categorie_id" 
            class="form-control select2">
             <option value="">Sélectionnez une option</option>
                @foreach ($categories as $categorie)
                    <option value="{{ $categorie->id }}" 
                        {{ (isset($itemArticle) && $itemArticle->categorie_id == $categorie->id) || (old('categorie_id>') == $categorie->id) ? 'selected' : '' }}>
                        {{ $categorie }}
                    </option>
                @endforeach
            </select>
          @error('categorie_id')
            <div class="text-danger">{{ $message }}</div>
          @enderror
      </div>
  
</x-form-field>

<x-form-field :defined_vars="get_defined_vars()" :entity="$itemArticle" field="tags" :bulkEdit="$bulkEdit">

      <div class="form-group col-12 col-md-6">
          @if ($bulkEdit)
          <div class="bulk-check">
              <input 
              type="checkbox" 
              class="check-input" 
              name="fields_modifiables[]" 
              value="tags" 
              id="bulk_field_tags" 
              title="Appliquer ce champ à tous les éléments sélectionnés" data-toggle="tooltip">
          </div>
          @endif
          <label for="tags">
            {{ ucfirst(__('PkgBlog::tag.plural')) }}
            
          </label>
                      <select
                id="tags"
                name="tags[]"
                class="form-control select2"
                
                
                multiple="multiple">
               
                @foreach ($tags as $tag)
                    <option value="{{ $tag->id }}" 
                        {{ (isset($itemArticle) && $itemArticle->tags && $itemArticle->tags->contains('id', $tag->id)) || (is_array(old('tags')) && in_array($tag->id, old('tags'))) ? 'selected' : '' }}>
                        {{ $tag }}
                    </option>
                @endforeach
            </select>
          @error('tags')
            <div class="text-danger">{{ $message }}</div>
          @enderror
      </div>
  
</x-form-field>


    </div>
  


    </div>

    <div class="card-footer">
        <a href="{{ route('articles.index') }}" class="btn btn-default form-cancel-button">{{ __('Core::msg.cancel') }}</a>
        <button type="submit" class="btn btn-info ml-2">{{ $itemArticle->id ? __('Core::msg.edit') : __('Core::msg.add') }}</button>
    </div>
</form>
@show


<script>

</script>
<script>
    
    @if ($bulkEdit)
        window.modalTitle = '{{__("PkgBlog::article.singular") }} : {{__("Core::msg.edition_en_masse") }}'
    @else
        window.modalTitle = '{{__("PkgBlog::article.singular") }} : {{$itemArticle}}'
    @endif
     window.contextState = @json($contextState);
     window.sessionState = @json($sessionState);
     window.viewState = @json($viewState);
</script>
