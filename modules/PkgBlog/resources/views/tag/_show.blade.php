{{-- Ce fichier est maintenu par ESSARRAJ Fouad --}}

@section('tag-show')
<div id="tag-crud-show">
        <div class="card-body">
            <div class="row no-gutters mb-4">
            <div class="show_group col-12 col-md-6 col-lg-6 mb-3 px-2 ">
                <div class="border rounded p-2 h-100">
                  <small class="text-muted d-block">{{ ucfirst(__('PkgBlog::tag.nom')) }}</small>
    {{-- Affichage texte par défaut --}}
    @if(!is_null($itemTag->nom) && $itemTag->nom !== '')
        {{ $itemTag->nom }}
    @else
        <span class="text-muted">—</span>
    @endif
                </div>
            </div>
            <div class="show_group col-12 col-md-12 col-lg-12 mb-3 px-2 ">
                <div class="border rounded p-2 h-100">
                  <small class="text-muted d-block">{{ ucfirst(__('PkgBlog::tag.description')) }}</small>
                  <!-- Valeur avec sauts de ligne -->
                  @if(! is_null($itemTag->description) && $itemTag->description !== '')
                    {!! $itemTag->description !!}
                  @else
                    <span class="text-muted">—</span>
                  @endif                </div>
            </div>
            <div class="show_group col-12 col-md-6 col-lg-6 mb-3 px-2 ">
                <div class="border rounded p-2 h-100">
                  <small class="text-muted d-block">{{ ucfirst(__('PkgBlog::article.plural')) }}</small>
                  <!-- Valeurs many-to-many -->
                  @if($itemTag->articles->isNotEmpty())
                  <div>
                    @foreach($itemTag->articles as $article)
                      <span class="badge badge-info mr-1">
                        {{ $article }}
                      </span>
                    @endforeach
                  </div>
                  @else
                  <span class="text-muted">—</span>
                  @endif                </div>
            </div>
            </div>
        </div>
        <div class="card-footer">
          <a href="{{ route('tags.index') }}" class="btn btn-default form-cancel-button">{{ __('Core::msg.cancel') }}</a>
       
          @can('edit-tag')
          <x-action-button :entity="$itemTag" actionName="edit">
          @can('update', $itemTag)
              <a href="{{ route('tags.edit', ['tag' => $itemTag->id]) }}" data-id="{{$itemTag->id}}" class="btn btn-info ml-2 editEntity">
                  <i class="fas fa-pen-square"></i>
              </a>
          @endcan
          </x-action-button>
          @endcan

        </div>
</div>
<script>
    window.modalTitle   = '{{ __("PkgBlog::tag.singular") }} : {{ $itemTag }}';
    window.showUIId = 'tag-crud-show';
    window.contextState = @json($contextState);
    window.sessionState = @json($sessionState);
    window.viewState    = @json($viewState);
</script>
@show