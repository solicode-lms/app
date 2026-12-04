{{-- Ce fichier est maintenu par ESSARRAJ Fouad --}}

@section('article-show')
<div id="article-crud-show">
        <div class="card-body">
            <div class="row no-gutters mb-4">
            <div class="show_group col-12 col-md-6 col-lg-6 mb-3 px-2 ">
                <div class="border rounded p-2 h-100">
                  <small class="text-muted d-block">{{ ucfirst(__('PkgBlog::article.titre')) }}</small>
    {{-- Affichage texte par défaut --}}
    @if(!is_null($itemArticle->titre) && $itemArticle->titre !== '')
        {{ $itemArticle->titre }}
    @else
        <span class="text-muted">—</span>
    @endif
                </div>
            </div>
            <div class="show_group col-12 col-md-12 col-lg-12 mb-3 px-2 ">
                <div class="border rounded p-2 h-100">
                  <small class="text-muted d-block">{{ ucfirst(__('PkgBlog::article.contenu')) }}</small>
                  <!-- Valeur avec sauts de ligne -->
                  @if(! is_null($itemArticle->contenu) && $itemArticle->contenu !== '')
                    {!! $itemArticle->contenu !!}
                  @else
                    <span class="text-muted">—</span>
                  @endif                </div>
            </div>
            <div class="show_group col-12 col-md-6 col-lg-6 mb-3 px-2 ">
                <div class="border rounded p-2 h-100">
                  <small class="text-muted d-block">{{ ucfirst(__('PkgBlog::article.est_publie')) }}</small>
                  @if($itemArticle->est_publie)
                  <span class="badge badge-success">{{ __('Oui') }}</span>
                  @else
                  <span class="badge badge-secondary">{{ __('Non') }}</span>
                  @endif                </div>
            </div>
            <div class="show_group col-12 col-md-6 col-lg-6 mb-3 px-2 ">
                <div class="border rounded p-2 h-100">
                  <small class="text-muted d-block">{{ ucfirst(__('PkgBlog::article.date_publication')) }}</small>
                  <span>
                    @if ($itemArticle->date_publication)
                    {{ \Carbon\Carbon::parse($itemArticle->date_publication)->isoFormat('LLL') }}
                    @else
                    —
                    @endif
                  </span>                </div>
            </div>
            <div class="show_group col-12 col-md-6 col-lg-6 mb-3 px-2 ">
                <div class="border rounded p-2 h-100">
                  <small class="text-muted d-block">{{ ucfirst(__('PkgBlog::categorie.singular')) }}</small>

                {{-- Affichage texte classique --}}
                @if($itemArticle->categorie)
                  {{ $itemArticle->categorie }}
                @else
                  <span class="text-muted">—</span>
                @endif
                </div>
            </div>
            <div class="show_group col-12 col-md-6 col-lg-6 mb-3 px-2 ">
                <div class="border rounded p-2 h-100">
                  <small class="text-muted d-block">{{ ucfirst(__('PkgBlog::tag.plural')) }}</small>
                  <!-- Valeurs many-to-many -->
                  @if($itemArticle->tags->isNotEmpty())
                  <div>
                    @foreach($itemArticle->tags as $tag)
                      <span class="badge badge-info mr-1">
                        {{ $tag }}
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
          <a href="{{ route('articles.index') }}" class="btn btn-default form-cancel-button">{{ __('Core::msg.cancel') }}</a>
       
          @can('edit-article')
          <x-action-button :entity="$itemArticle" actionName="edit">
          @can('update', $itemArticle)
              <a href="{{ route('articles.edit', ['article' => $itemArticle->id]) }}" data-id="{{$itemArticle->id}}" class="btn btn-info ml-2 editEntity">
                  <i class="fas fa-pen-square"></i>
              </a>
          @endcan
          </x-action-button>
          @endcan

        </div>
</div>
<script>
    window.modalTitle   = '{{ __("PkgBlog::article.singular") }} : {{ $itemArticle }}';
    window.showUIId = 'article-crud-show';
    window.contextState = @json($contextState);
    window.sessionState = @json($sessionState);
    window.viewState    = @json($viewState);
</script>
@show