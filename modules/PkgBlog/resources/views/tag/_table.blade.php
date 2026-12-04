{{-- Ce fichier est maintenu par ESSARRAJ Fouad --}}

@section('tag-table')
<div class="card-body p-0 crud-card-body" id="tags-crud-card-body">
    <table class="table table-striped text-nowrap" style="table-layout: fixed; width: 100%;">
        <thead style="width: 100%">
            <tr>
                @php
                    $bulkEdit = $tags_permissions['edit-tag'] || $tags_permissions['destroy-tag'];
                @endphp
                <x-checkbox-header :bulkEdit="$bulkEdit" />
                <x-sortable-column :sortable="true" width="82"  field="nom" modelname="tag" label="{!!ucfirst(__('PkgBlog::tag.nom'))!!}" />
                <th class="text-center crud-actions-header">{{ __('Core::msg.action') }}</th>
            </tr>
        </thead>
        <tbody>
            @section('tag-table-tbody')
            @foreach ($tags_data as $tag)
                @php
                    $isEditable = $tags_permissions['edit-tag'] && $tags_permissionsByItem['update'][$tag->id];
                @endphp
                <tr id="tag-row-{{$tag->id}}" data-id="{{$tag->id}}">
                    <x-checkbox-row :item="$tag" :bulkEdit="$bulkEdit" />
                    <td style="max-width: 82%;white-space: normal;" class="{{ $isEditable ? 'editable-cell' : '' }} text-truncate" data-id="{{$tag->id}}" data-field="nom">
                        {{ $tag->nom }}

                    </td>
                    <td class="text-right wrappable crud-actions-cell" style="max-width: 15%;">
                        <div class="crud-actions-wrapper">
                        <div class="actions-secondary-group">

                        </div>

                        <div class="actions-main-group">
                        @if($tags_permissions['edit-tag'])
                        <x-action-button :entity="$tag" actionName="edit">
                        @if($tags_permissionsByItem['update'][$tag->id])
                            <a href="{{ route('tags.edit', ['tag' => $tag->id]) }}" data-id="{{$tag->id}}" class="btn btn-sm btn-default context-state editEntity btn-action-main">
                                <i class="fas fa-pen-square"></i>
                            </a>
                        @endif
                        </x-action-button>
                        @endif
                        @if($tags_permissions['show-tag'])
                        <x-action-button :entity="$tag" actionName="show">
                        @if($tags_permissionsByItem['view'][$tag->id])
                            <a href="{{ route('tags.show', ['tag' => $tag->id]) }}" data-id="{{$tag->id}}" class="btn btn-default btn-sm context-state showEntity btn-action-main">
                                <i class="fas fa-info-circle"></i>
                            </a>
                        @endif
                        </x-action-button>
                        @endif

                        <x-action-button :entity="$tag" actionName="delete">
                        @if($tags_permissions['destroy-tag'])
                        @if($tags_permissionsByItem['delete'][$tag->id])
                            <form class="context-state" action="{{ route('tags.destroy',['tag' => $tag->id]) }}" method="POST" style="display: inline;">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-danger d-none d-lg-inline deleteEntity btn-action-delete" data-id="{{$tag->id}}">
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
    @section('tag-crud-pagination')
    <ul class="pagination m-0 d-flex justify-content-center">
        {{ $tags_data->onEachSide(1)->links() }}
    </ul>
    @show
</div>
<script>
    window.viewState = @json($viewState);
</script>