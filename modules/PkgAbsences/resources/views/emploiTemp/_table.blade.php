{{-- Ce fichier est maintenu par ESSARRAJ Fouad --}}

@section('emploiTemp-table')
<div class="card-body p-0 crud-card-body" id="emploiTemps-crud-card-body">
    <table class="table table-striped text-nowrap" style="table-layout: fixed; width: 100%;">
        <thead style="width: 100%">
            <tr>
                @php
                    $bulkEdit = $emploiTemps_permissions['edit-emploiTemp'] || $emploiTemps_permissions['destroy-emploiTemp'];
                @endphp
                <x-checkbox-header :bulkEdit="$bulkEdit" />
                <x-sortable-column :sortable="true" width="13.666666666666666"  field="titre" modelname="emploiTemp" label="{!!ucfirst(__('PkgAbsences::emploiTemp.titre'))!!}" />
                <x-sortable-column :sortable="true" width="13.666666666666666"  field="date_debut" modelname="emploiTemp" label="{!!ucfirst(__('PkgAbsences::emploiTemp.date_debut'))!!}" />
                <x-sortable-column :sortable="true" width="13.666666666666666"  field="date_fin" modelname="emploiTemp" label="{!!ucfirst(__('PkgAbsences::emploiTemp.date_fin'))!!}" />
                <x-sortable-column :sortable="true" width="13.666666666666666" field="formateur_id" modelname="emploiTemp" label="{!!ucfirst(__('PkgFormation::formateur.singular'))!!}" />
                <x-sortable-column :sortable="true" width="13.666666666666666" field="annee_formation_id" modelname="emploiTemp" label="{!!ucfirst(__('PkgFormation::anneeFormation.singular'))!!}" />
                <x-sortable-column :sortable="true" width="13.666666666666666"  field="est_actif" modelname="emploiTemp" label="{!!ucfirst(__('PkgAbsences::emploiTemp.est_actif'))!!}" />
                <th class="text-center crud-actions-header">{{ __('Core::msg.action') }}</th>
            </tr>
        </thead>
        <tbody>
            @section('emploiTemp-table-tbody')
            @foreach ($emploiTemps_data as $emploiTemp)
                @php
                    $isEditable = $emploiTemps_permissions['edit-emploiTemp'] && $emploiTemps_permissionsByItem['update'][$emploiTemp->id];
                @endphp
                <tr id="emploiTemp-row-{{$emploiTemp->id}}" data-id="{{$emploiTemp->id}}">
                    <x-checkbox-row :item="$emploiTemp" :bulkEdit="$bulkEdit" />
                    <td style="max-width: 13.666666666666666%;white-space: normal;" class="{{ $isEditable ? 'editable-cell' : '' }} text-truncate" data-id="{{$emploiTemp->id}}" data-field="titre">
                        {{ $emploiTemp->titre }}

                    </td>
                    <td style="max-width: 13.666666666666666%;white-space: normal;" class="{{ $isEditable ? 'editable-cell' : '' }} text-truncate" data-id="{{$emploiTemp->id}}" data-field="date_debut">
                        <x-deadline-display :value="$emploiTemp->date_debut" />
                    </td>
                    <td style="max-width: 13.666666666666666%;white-space: normal;" class="{{ $isEditable ? 'editable-cell' : '' }} text-truncate" data-id="{{$emploiTemp->id}}" data-field="date_fin">
                        <x-deadline-display :value="$emploiTemp->date_fin" />
                    </td>
                    <td style="max-width: 13.666666666666666%;white-space: normal;" class="{{ $isEditable ? 'editable-cell' : '' }} text-truncate" data-id="{{$emploiTemp->id}}" data-field="formateur_id">
                        {{  $emploiTemp->formateur }}

                    </td>
                    <td style="max-width: 13.666666666666666%;white-space: normal;" class="{{ $isEditable ? 'editable-cell' : '' }} text-truncate" data-id="{{$emploiTemp->id}}" data-field="annee_formation_id">
                        {{  $emploiTemp->anneeFormation }}

                    </td>
                    <td style="max-width: 13.666666666666666%;white-space: normal;" class="{{ $isEditable ? 'editable-cell' : '' }} text-truncate" data-id="{{$emploiTemp->id}}" data-field="est_actif">
                        <span class="{{ $emploiTemp->est_actif ? 'text-success' : 'text-danger' }}">
                            {{ $emploiTemp->est_actif ? 'Oui' : 'Non' }}
                        </span>

                    </td>
                    <td class="text-right wrappable crud-actions-cell" style="max-width: 15%;">
                        <div class="crud-actions-wrapper">
                        <div class="actions-secondary-group">

                        </div>

                        <div class="actions-main-group">
                        @if($emploiTemps_permissions['edit-emploiTemp'])
                        <x-action-button :entity="$emploiTemp" actionName="edit">
                        @if($emploiTemps_permissionsByItem['update'][$emploiTemp->id])
                            <a href="{{ route('emploiTemps.edit', ['emploiTemp' => $emploiTemp->id]) }}" data-id="{{$emploiTemp->id}}" class="btn btn-sm btn-default context-state editEntity btn-action-main">
                                <i class="fas fa-pen-square"></i>
                            </a>
                        @endif
                        </x-action-button>
                        @endif
                        @if($emploiTemps_permissions['show-emploiTemp'])
                        <x-action-button :entity="$emploiTemp" actionName="show">
                        @if($emploiTemps_permissionsByItem['view'][$emploiTemp->id])
                            <a href="{{ route('emploiTemps.show', ['emploiTemp' => $emploiTemp->id]) }}" data-id="{{$emploiTemp->id}}" class="btn btn-default btn-sm context-state showEntity btn-action-main">
                                <i class="fas fa-info-circle"></i>
                            </a>
                        @endif
                        </x-action-button>
                        @endif

                        <x-action-button :entity="$emploiTemp" actionName="delete">
                        @if($emploiTemps_permissions['destroy-emploiTemp'])
                        @if($emploiTemps_permissionsByItem['delete'][$emploiTemp->id])
                            <form class="context-state" action="{{ route('emploiTemps.destroy',['emploiTemp' => $emploiTemp->id]) }}" method="POST" style="display: inline;">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-danger d-none d-lg-inline deleteEntity btn-action-delete" data-id="{{$emploiTemp->id}}">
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
    @section('emploiTemp-crud-pagination')
    <ul class="pagination m-0 d-flex justify-content-center">
        {{ $emploiTemps_data->onEachSide(1)->links() }}
    </ul>
    @show
</div>
<script>
    window.viewState = @json($viewState);
</script>