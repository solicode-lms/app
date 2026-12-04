{{-- Ce fichier est maintenu par ESSARRAJ Fouad --}}

@section('categorie-show')
<div id="categorie-crud-show">
        <div class="card-body">
            <div class="row no-gutters mb-4">
            <div class="show_group col-12 col-md-6 col-lg-6 mb-3 px-2 ">
                <div class="border rounded p-2 h-100">
                  <small class="text-muted d-block">{{ ucfirst(__('PkgBlog::categorie.nom')) }}</small>
    {{-- Affichage texte par défaut --}}
    @if(!is_null($itemCategorie->nom) && $itemCategorie->nom !== '')
        {{ $itemCategorie->nom }}
    @else
        <span class="text-muted">—</span>
    @endif
                </div>
            </div>
            <div class="show_group col-12 col-md-12 col-lg-12 mb-3 px-2 ">
                <div class="border rounded p-2 h-100">
                  <small class="text-muted d-block">{{ ucfirst(__('PkgBlog::categorie.description')) }}</small>
                  <!-- Valeur avec sauts de ligne -->
                  @if(! is_null($itemCategorie->description) && $itemCategorie->description !== '')
                    {!! $itemCategorie->description !!}
                  @else
                    <span class="text-muted">—</span>
                  @endif                </div>
            </div>
            @if(
                  (auth()->user()?->can('show-article') && $itemCategorie->articles->isNotEmpty())  
                  || auth()->user()?->can('create-article')
                  || (auth()->user()?->can('edit-article')  && $itemCategorie->articles->isNotEmpty() )
                  )
            <div class="col-12 col-md-12 mb-3 px-2 show-has-many">
                  <div class="border rounded p-2 h-100 " >
                  <small class="text-muted d-block">  {{ ucfirst(__('PkgBlog::article.plural')) }}</small>
                  <div class="pt-2">
                        @include('PkgBlog::article._index',['isMany' => true, "edit_has_many" => false,"contextKey" => 'categorie.show_' . $itemCategorie->id])
                  </div>
                  </div>
            </div>
            @endif

            </div>
        </div>
        <div class="card-footer">
          <a href="{{ route('categories.index') }}" class="btn btn-default form-cancel-button">{{ __('Core::msg.cancel') }}</a>
       
          @can('edit-categorie')
          <x-action-button :entity="$itemCategorie" actionName="edit">
          @can('update', $itemCategorie)
              <a href="{{ route('categories.edit', ['categorie' => $itemCategorie->id]) }}" data-id="{{$itemCategorie->id}}" class="btn btn-info ml-2 editEntity">
                  <i class="fas fa-pen-square"></i>
              </a>
          @endcan
          </x-action-button>
          @endcan

        </div>
</div>
<script>
    window.modalTitle   = '{{ __("PkgBlog::categorie.singular") }} : {{ $itemCategorie }}';
    window.showUIId = 'categorie-crud-show';
    window.contextState = @json($contextState);
    window.sessionState = @json($sessionState);
    window.viewState    = @json($viewState);
</script>
@show