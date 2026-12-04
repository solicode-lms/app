{{-- Ce fichier est maintenu par ESSARRAJ Fouad --}}

@section('categorie-table')
<div class="card-body p-0 crud-card-body" id="categories-crud-card-body">
    <table class="table table-striped text-nowrap" style="table-layout: fixed; width: 100%;">
        <thead style="width: 100%">
            <tr>
                @php
                    $bulkEdit = $categories_permissions['edit-categorie'] || $categories_permissions['destroy-categorie'];
                @endphp
                <x-checkbox-header :bulkEdit="$bulkEdit" />
                <x-sortable-column :sortable="true" width="82"  field="nom" modelname="categorie" label="{!!ucfirst(__('PkgBlog::categorie.nom'))!!}" />
                <th class="text-center crud-actions-header">{{ __('Core::msg.action') }}</th>
            </tr>
        </thead>
        <tbody>
            @section('categorie-table-tbody')
            @foreach ($categories_data as $categorie)
                @php
                    $isEditable = $categories_permissions['edit-categorie'] && $categories_permissionsByItem['update'][$categorie->id];
                @endphp
                <tr id="categorie-row-{{$categorie->id}}" data-id="{{$categorie->id}}">
                    <x-checkbox-row :item="$categorie" :bulkEdit="$bulkEdit" />
                    <td style="max-width: 82%;white-space: normal;" class="{{ $isEditable ? 'editable-cell' : '' }} text-truncate" data-id="{{$categorie->id}}" data-field="nom">
                        {{ $categorie->nom }}

                    </td>
                    <td class="text-right wrappable crud-actions-cell" style="max-width: 15%;">
                        <div class="crud-actions-wrapper">
                        <div class="actions-secondary-group">

                        </div>

                        <div class="actions-main-group">
                        @if($categories_permissions['edit-categorie'])
                        <x-action-button :entity="$categorie" actionName="edit">
                        @if($categories_permissionsByItem['update'][$categorie->id])
                            <a href="{{ route('categories.edit', ['categorie' => $categorie->id]) }}" data-id="{{$categorie->id}}" class="btn btn-sm btn-default context-state editEntity btn-action-main">
                                <i class="fas fa-pen-square"></i>
                            </a>
                        @endif
                        </x-action-button>
                        @endif
                        @if($categories_permissions['show-categorie'])
                        <x-action-button :entity="$categorie" actionName="show">
                        @if($categories_permissionsByItem['view'][$categorie->id])
                            <a href="{{ route('categories.show', ['categorie' => $categorie->id]) }}" data-id="{{$categorie->id}}" class="btn btn-default btn-sm context-state showEntity btn-action-main">
                                <i class="fas fa-info-circle"></i>
                            </a>
                        @endif
                        </x-action-button>
                        @endif

                        <x-action-button :entity="$categorie" actionName="delete">
                        @if($categories_permissions['destroy-categorie'])
                        @if($categories_permissionsByItem['delete'][$categorie->id])
                            <form class="context-state" action="{{ route('categories.destroy',['categorie' => $categorie->id]) }}" method="POST" style="display: inline;">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-danger d-none d-lg-inline deleteEntity btn-action-delete" data-id="{{$categorie->id}}">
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
    @section('categorie-crud-pagination')
    <ul class="pagination m-0 d-flex justify-content-center">
        {{ $categories_data->onEachSide(1)->links() }}
    </ul>
    @show
</div>
<script>
    window.viewState = @json($viewState);
</script>