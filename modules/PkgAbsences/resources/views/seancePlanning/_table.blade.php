{{-- Ce fichier est maintenu par ESSARRAJ Fouad --}}

@section('seancePlanning-table')
<div class="card-body p-0 crud-card-body" id="seancePlannings-crud-card-body">
    <table class="table table-striped text-nowrap" style="table-layout: fixed; width: 100%;">
        <thead style="width: 100%">
            <tr>
                @php
                    $bulkEdit = $seancePlannings_permissions['edit-seancePlanning'] || $seancePlannings_permissions['destroy-seancePlanning'];
                @endphp
                <x-checkbox-header :bulkEdit="$bulkEdit" />
                <x-sortable-column :sortable="true" width="41" field="emploi_temps_id" modelname="seancePlanning" label="{!!ucfirst(__('PkgAbsences::emploiTemp.singular'))!!}" />
                <x-sortable-column :sortable="true" width="41" field="groupe_id" modelname="seancePlanning" label="{!!ucfirst(__('PkgApprenants::groupe.singular'))!!}" />
                <th class="text-center crud-actions-header">{{ __('Core::msg.action') }}</th>
            </tr>
        </thead>
        <tbody>
            @section('seancePlanning-table-tbody')
            @foreach ($seancePlannings_data as $seancePlanning)
                @php
                    $isEditable = $seancePlannings_permissions['edit-seancePlanning'] && $seancePlannings_permissionsByItem['update'][$seancePlanning->id];
                @endphp
                <tr id="seancePlanning-row-{{$seancePlanning->id}}" data-id="{{$seancePlanning->id}}">
                    <x-checkbox-row :item="$seancePlanning" :bulkEdit="$bulkEdit" />
                    <td style="max-width: 41%;white-space: normal;" class="{{ $isEditable ? 'editable-cell' : '' }} text-truncate" data-id="{{$seancePlanning->id}}" data-field="emploi_temps_id">
                        {{  $seancePlanning->emploiTemps }}

                    </td>
                    <td style="max-width: 41%;white-space: normal;" class="{{ $isEditable ? 'editable-cell' : '' }} text-truncate" data-id="{{$seancePlanning->id}}" data-field="groupe_id">
                        {{  $seancePlanning->groupe }}

                    </td>
                    <td class="text-right wrappable crud-actions-cell" style="max-width: 15%;">
                        <div class="crud-actions-wrapper">
                        <div class="actions-secondary-group">

                        </div>

                        <div class="actions-main-group">
                        @if($seancePlannings_permissions['edit-seancePlanning'])
                        <x-action-button :entity="$seancePlanning" actionName="edit">
                        @if($seancePlannings_permissionsByItem['update'][$seancePlanning->id])
                            <a href="{{ route('seancePlannings.edit', ['seancePlanning' => $seancePlanning->id]) }}" data-id="{{$seancePlanning->id}}" class="btn btn-sm btn-default context-state editEntity btn-action-main">
                                <i class="fas fa-pen-square"></i>
                            </a>
                        @endif
                        </x-action-button>
                        @endif
                        @if($seancePlannings_permissions['show-seancePlanning'])
                        <x-action-button :entity="$seancePlanning" actionName="show">
                        @if($seancePlannings_permissionsByItem['view'][$seancePlanning->id])
                            <a href="{{ route('seancePlannings.show', ['seancePlanning' => $seancePlanning->id]) }}" data-id="{{$seancePlanning->id}}" class="btn btn-default btn-sm context-state showEntity btn-action-main">
                                <i class="fas fa-info-circle"></i>
                            </a>
                        @endif
                        </x-action-button>
                        @endif

                        <x-action-button :entity="$seancePlanning" actionName="delete">
                        @if($seancePlannings_permissions['destroy-seancePlanning'])
                        @if($seancePlannings_permissionsByItem['delete'][$seancePlanning->id])
                            <form class="context-state" action="{{ route('seancePlannings.destroy',['seancePlanning' => $seancePlanning->id]) }}" method="POST" style="display: inline;">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-danger d-none d-lg-inline deleteEntity btn-action-delete" data-id="{{$seancePlanning->id}}">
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
    @section('seancePlanning-crud-pagination')
    <ul class="pagination m-0 d-flex justify-content-center">
        {{ $seancePlannings_data->onEachSide(1)->links() }}
    </ul>
    @show
</div>
<script>
    window.viewState = @json($viewState);
</script>