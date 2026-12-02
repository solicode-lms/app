{{-- Ce fichier est maintenu par ESSARRAJ Fouad --}}

@section('presence-table')
<div class="card-body p-0 crud-card-body" id="presences-crud-card-body">
    <table class="table table-striped text-nowrap" style="table-layout: fixed; width: 100%;">
        <thead style="width: 100%">
            <tr>
                @php
                    $bulkEdit = $presences_permissions['edit-presence'] || $presences_permissions['destroy-presence'];
                @endphp
                <x-checkbox-header :bulkEdit="$bulkEdit" />
                <x-sortable-column :sortable="true" width="41" field="seance_formation_id" modelname="presence" label="{!!ucfirst(__('PkgAbsences::seanceFormation.singular'))!!}" />
                <x-sortable-column :sortable="true" width="41" field="apprenant_id" modelname="presence" label="{!!ucfirst(__('PkgApprenants::apprenant.singular'))!!}" />
                <th class="text-center crud-actions-header">{{ __('Core::msg.action') }}</th>
            </tr>
        </thead>
        <tbody>
            @section('presence-table-tbody')
            @foreach ($presences_data as $presence)
                @php
                    $isEditable = $presences_permissions['edit-presence'] && $presences_permissionsByItem['update'][$presence->id];
                @endphp
                <tr id="presence-row-{{$presence->id}}" data-id="{{$presence->id}}">
                    <x-checkbox-row :item="$presence" :bulkEdit="$bulkEdit" />
                    <td style="max-width: 41%;white-space: normal;" class="{{ $isEditable ? 'editable-cell' : '' }} text-truncate" data-id="{{$presence->id}}" data-field="seance_formation_id">
                        {{  $presence->seanceFormation }}

                    </td>
                    <td style="max-width: 41%;white-space: normal;" class="{{ $isEditable ? 'editable-cell' : '' }} text-truncate" data-id="{{$presence->id}}" data-field="apprenant_id">
                        {{  $presence->apprenant }}

                    </td>
                    <td class="text-right wrappable crud-actions-cell" style="max-width: 15%;">
                        <div class="crud-actions-wrapper">
                        <div class="actions-secondary-group">

                        </div>

                        <div class="actions-main-group">
                        @if($presences_permissions['edit-presence'])
                        <x-action-button :entity="$presence" actionName="edit">
                        @if($presences_permissionsByItem['update'][$presence->id])
                            <a href="{{ route('presences.edit', ['presence' => $presence->id]) }}" data-id="{{$presence->id}}" class="btn btn-sm btn-default context-state editEntity btn-action-main">
                                <i class="fas fa-pen-square"></i>
                            </a>
                        @endif
                        </x-action-button>
                        @endif
                        @if($presences_permissions['show-presence'])
                        <x-action-button :entity="$presence" actionName="show">
                        @if($presences_permissionsByItem['view'][$presence->id])
                            <a href="{{ route('presences.show', ['presence' => $presence->id]) }}" data-id="{{$presence->id}}" class="btn btn-default btn-sm context-state showEntity btn-action-main">
                                <i class="fas fa-info-circle"></i>
                            </a>
                        @endif
                        </x-action-button>
                        @endif

                        <x-action-button :entity="$presence" actionName="delete">
                        @if($presences_permissions['destroy-presence'])
                        @if($presences_permissionsByItem['delete'][$presence->id])
                            <form class="context-state" action="{{ route('presences.destroy',['presence' => $presence->id]) }}" method="POST" style="display: inline;">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-danger d-none d-lg-inline deleteEntity btn-action-delete" data-id="{{$presence->id}}">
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
    @section('presence-crud-pagination')
    <ul class="pagination m-0 d-flex justify-content-center">
        {{ $presences_data->onEachSide(1)->links() }}
    </ul>
    @show
</div>
<script>
    window.viewState = @json($viewState);
</script>