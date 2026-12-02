{{-- Ce fichier est maintenu par ESSARRAJ Fouad --}}

@section('seanceFormation-table')
<div class="card-body p-0 crud-card-body" id="seanceFormations-crud-card-body">
    <table class="table table-striped text-nowrap" style="table-layout: fixed; width: 100%;">
        <thead style="width: 100%">
            <tr>
                @php
                    $bulkEdit = $seanceFormations_permissions['edit-seanceFormation'] || $seanceFormations_permissions['destroy-seanceFormation'];
                @endphp
                <x-checkbox-header :bulkEdit="$bulkEdit" />
                <x-sortable-column :sortable="true" width="82" field="seance_planning_id" modelname="seanceFormation" label="{!!ucfirst(__('PkgAbsences::seancePlanning.singular'))!!}" />
                <th class="text-center crud-actions-header">{{ __('Core::msg.action') }}</th>
            </tr>
        </thead>
        <tbody>
            @section('seanceFormation-table-tbody')
            @foreach ($seanceFormations_data as $seanceFormation)
                @php
                    $isEditable = $seanceFormations_permissions['edit-seanceFormation'] && $seanceFormations_permissionsByItem['update'][$seanceFormation->id];
                @endphp
                <tr id="seanceFormation-row-{{$seanceFormation->id}}" data-id="{{$seanceFormation->id}}">
                    <x-checkbox-row :item="$seanceFormation" :bulkEdit="$bulkEdit" />
                    <td style="max-width: 82%;white-space: normal;" class="{{ $isEditable ? 'editable-cell' : '' }} text-truncate" data-id="{{$seanceFormation->id}}" data-field="seance_planning_id">
                        {{  $seanceFormation->seancePlanning }}

                    </td>
                    <td class="text-right wrappable crud-actions-cell" style="max-width: 15%;">
                        <div class="crud-actions-wrapper">
                        <div class="actions-secondary-group">

                        </div>

                        <div class="actions-main-group">
                        @if($seanceFormations_permissions['edit-seanceFormation'])
                        <x-action-button :entity="$seanceFormation" actionName="edit">
                        @if($seanceFormations_permissionsByItem['update'][$seanceFormation->id])
                            <a href="{{ route('seanceFormations.edit', ['seanceFormation' => $seanceFormation->id]) }}" data-id="{{$seanceFormation->id}}" class="btn btn-sm btn-default context-state editEntity btn-action-main">
                                <i class="fas fa-pen-square"></i>
                            </a>
                        @endif
                        </x-action-button>
                        @endif
                        @if($seanceFormations_permissions['show-seanceFormation'])
                        <x-action-button :entity="$seanceFormation" actionName="show">
                        @if($seanceFormations_permissionsByItem['view'][$seanceFormation->id])
                            <a href="{{ route('seanceFormations.show', ['seanceFormation' => $seanceFormation->id]) }}" data-id="{{$seanceFormation->id}}" class="btn btn-default btn-sm context-state showEntity btn-action-main">
                                <i class="fas fa-info-circle"></i>
                            </a>
                        @endif
                        </x-action-button>
                        @endif

                        <x-action-button :entity="$seanceFormation" actionName="delete">
                        @if($seanceFormations_permissions['destroy-seanceFormation'])
                        @if($seanceFormations_permissionsByItem['delete'][$seanceFormation->id])
                            <form class="context-state" action="{{ route('seanceFormations.destroy',['seanceFormation' => $seanceFormation->id]) }}" method="POST" style="display: inline;">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-danger d-none d-lg-inline deleteEntity btn-action-delete" data-id="{{$seanceFormation->id}}">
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
    @section('seanceFormation-crud-pagination')
    <ul class="pagination m-0 d-flex justify-content-center">
        {{ $seanceFormations_data->onEachSide(1)->links() }}
    </ul>
    @show
</div>
<script>
    window.viewState = @json($viewState);
</script>