{{-- Ce fichier est maintenu par ESSARRAJ Fouad --}}

@section('article-table')
<div class="card-body p-0 crud-card-body" id="articles-crud-card-body">
    <table class="table table-striped text-nowrap" style="table-layout: fixed; width: 100%;">
        <thead style="width: 100%">
            <tr>
                @php
                    $bulkEdit = $articles_permissions['edit-article'] || $articles_permissions['destroy-article'];
                @endphp
                <x-checkbox-header :bulkEdit="$bulkEdit" />
                <x-sortable-column :sortable="true" width="27.333333333333332"  field="titre" modelname="article" label="{!!ucfirst(__('PkgBlog::article.titre'))!!}" />
                <x-sortable-column :sortable="true" width="27.333333333333332"  field="est_publie" modelname="article" label="{!!ucfirst(__('PkgBlog::article.est_publie'))!!}" />
                <x-sortable-column :sortable="true" width="27.333333333333332" field="categorie_id" modelname="article" label="{!!ucfirst(__('PkgBlog::categorie.singular'))!!}" />
                <th class="text-center crud-actions-header">{{ __('Core::msg.action') }}</th>
            </tr>
        </thead>
        <tbody>
            @section('article-table-tbody')
            @foreach ($articles_data as $article)
                @php
                    $isEditable = $articles_permissions['edit-article'] && $articles_permissionsByItem['update'][$article->id];
                @endphp
                <tr id="article-row-{{$article->id}}" data-id="{{$article->id}}">
                    <x-checkbox-row :item="$article" :bulkEdit="$bulkEdit" />
                    <td style="max-width: 27.333333333333332%;white-space: normal;" class="{{ $isEditable ? 'editable-cell' : '' }} text-truncate" data-id="{{$article->id}}" data-field="titre">
                        {{ $article->titre }}

                    </td>
                    <td style="max-width: 27.333333333333332%;white-space: normal;" class="{{ $isEditable ? 'editable-cell' : '' }} text-truncate" data-id="{{$article->id}}" data-field="est_publie">
                        <span class="{{ $article->est_publie ? 'text-success' : 'text-danger' }}">
                            {{ $article->est_publie ? 'Oui' : 'Non' }}
                        </span>

                    </td>
                    <td style="max-width: 27.333333333333332%;white-space: normal;" class="{{ $isEditable ? 'editable-cell' : '' }} text-truncate" data-id="{{$article->id}}" data-field="categorie_id">
                        {{  $article->categorie }}

                    </td>
                    <td class="text-right wrappable crud-actions-cell" style="max-width: 15%;">
                        <div class="crud-actions-wrapper">
                        <div class="actions-secondary-group">

                        </div>

                        <div class="actions-main-group">
                        @if($articles_permissions['edit-article'])
                        <x-action-button :entity="$article" actionName="edit">
                        @if($articles_permissionsByItem['update'][$article->id])
                            <a href="{{ route('articles.edit', ['article' => $article->id]) }}" data-id="{{$article->id}}" class="btn btn-sm btn-default context-state editEntity btn-action-main">
                                <i class="fas fa-pen-square"></i>
                            </a>
                        @endif
                        </x-action-button>
                        @endif
                        @if($articles_permissions['show-article'])
                        <x-action-button :entity="$article" actionName="show">
                        @if($articles_permissionsByItem['view'][$article->id])
                            <a href="{{ route('articles.show', ['article' => $article->id]) }}" data-id="{{$article->id}}" class="btn btn-default btn-sm context-state showEntity btn-action-main">
                                <i class="fas fa-info-circle"></i>
                            </a>
                        @endif
                        </x-action-button>
                        @endif

                        <x-action-button :entity="$article" actionName="delete">
                        @if($articles_permissions['destroy-article'])
                        @if($articles_permissionsByItem['delete'][$article->id])
                            <form class="context-state" action="{{ route('articles.destroy',['article' => $article->id]) }}" method="POST" style="display: inline;">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-danger d-none d-lg-inline deleteEntity btn-action-delete" data-id="{{$article->id}}">
                                    <i class="fas fa-trash"></i>
                                </button>
                            </form>
                        @endif
                        @endif
                        </x-action-button>
                        </div>
                        </div>
                    </td>
                </tr>
            @endforeach
            @show
        </tbody>
    </table>
</div>
@show

<div class="card-footer">
    @section('article-crud-pagination')
    <ul class="pagination m-0 d-flex justify-content-center">
        {{ $articles_data->onEachSide(1)->links() }}
    </ul>
    @show
</div>
<script>
    window.viewState = @json($viewState);
</script>