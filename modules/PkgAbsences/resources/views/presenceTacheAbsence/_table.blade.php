{{-- Ce fichier est maintenu par ESSARRAJ Fouad --}}

@section('presenceTacheAbsence-table')
<div class="card-body p-0 crud-card-body" id="presenceTacheAbsences-crud-card-body">
    <table class="table table-striped text-nowrap" style="table-layout: fixed; width: 100%;">
        <thead style="width: 100%">
            <tr>
                @php
                    $bulkEdit = $presenceTacheAbsences_permissions['edit-presenceTacheAbsence'] || $presenceTacheAbsences_permissions['destroy-presenceTacheAbsence'];
                @endphp
                <x-checkbox-header :bulkEdit="$bulkEdit" />
                <x-sortable-column :sortable="true" width="27.333333333333332" field="presence_id" modelname="presenceTacheAbsence" label="{!!ucfirst(__('PkgAbsences::presence.singular'))!!}" />
                <x-sortable-column :sortable="true" width="27.333333333333332" field="realisation_tache_id" modelname="presenceTacheAbsence" label="{!!ucfirst(__('PkgRealisationTache::realisationTache.singular'))!!}" />
                <x-sortable-column :sortable="true" width="27.333333333333332" field="ancien_etat_realisation_tache_id" modelname="presenceTacheAbsence" label="{!!ucfirst(__('PkgRealisationTache::etatRealisationTache.singular'))!!}" />
                <th class="text-center crud-actions-header">{{ __('Core::msg.action') }}</th>
            </tr>
        </thead>
        <tbody>
            @section('presenceTacheAbsence-table-tbody')
            @foreach ($presenceTacheAbsences_data as $presenceTacheAbsence)
                @php
                    $isEditable = $presenceTacheAbsences_permissions['edit-presenceTacheAbsence'] && $presenceTacheAbsences_permissionsByItem['update'][$presenceTacheAbsence->id];
                @endphp
                <tr id="presenceTacheAbsence-row-{{$presenceTacheAbsence->id}}" data-id="{{$presenceTacheAbsence->id}}">
                    <x-checkbox-row :item="$presenceTacheAbsence" :bulkEdit="$bulkEdit" />
                    <td style="max-width: 27.333333333333332%;white-space: normal;" class="{{ $isEditable ? 'editable-cell' : '' }} text-truncate" data-id="{{$presenceTacheAbsence->id}}" data-field="presence_id">
                        {{  $presenceTacheAbsence->presence }}

                    </td>
                    <td style="max-width: 27.333333333333332%;white-space: normal;" class="{{ $isEditable ? 'editable-cell' : '' }} text-truncate" data-id="{{$presenceTacheAbsence->id}}" data-field="realisation_tache_id">
                        {{  $presenceTacheAbsence->realisationTache }}

                    </td>
                    <td style="max-width: 27.333333333333332%;white-space: normal;" class="{{ $isEditable ? 'editable-cell' : '' }} text-truncate" data-id="{{$presenceTacheAbsence->id}}" data-field="ancien_etat_realisation_tache_id">
                        @if(!empty($presenceTacheAbsence->ancienEtatRealisationTache))
                        <x-badge 
                        :text="$presenceTacheAbsence->ancienEtatRealisationTache" 
                        :background="$presenceTacheAbsence->ancienEtatRealisationTache->sysColor->hex ?? '#6c757d'" 
                        />
                        @endif

                    </td>
                    <td class="text-right wrappable crud-actions-cell" style="max-width: 15%;">
                        <div class="crud-actions-wrapper">
                        <div class="actions-secondary-group">

                        </div>

                        <div class="actions-main-group">
                        @if($presenceTacheAbsences_permissions['edit-presenceTacheAbsence'])
                        <x-action-button :entity="$presenceTacheAbsence" actionName="edit">
                        @if($presenceTacheAbsences_permissionsByItem['update'][$presenceTacheAbsence->id])
                            <a href="{{ route('presenceTacheAbsences.edit', ['presenceTacheAbsence' => $presenceTacheAbsence->id]) }}" data-id="{{$presenceTacheAbsence->id}}" class="btn btn-sm btn-default context-state editEntity btn-action-main">
                                <i class="fas fa-pen-square"></i>
                            </a>
                        @endif
                        </x-action-button>
                        @endif
                        @if($presenceTacheAbsences_permissions['show-presenceTacheAbsence'])
                        <x-action-button :entity="$presenceTacheAbsence" actionName="show">
                        @if($presenceTacheAbsences_permissionsByItem['view'][$presenceTacheAbsence->id])
                            <a href="{{ route('presenceTacheAbsences.show', ['presenceTacheAbsence' => $presenceTacheAbsence->id]) }}" data-id="{{$presenceTacheAbsence->id}}" class="btn btn-default btn-sm context-state showEntity btn-action-main">
                                <i class="fas fa-info-circle"></i>
                            </a>
                        @endif
                        </x-action-button>
                        @endif

                        <x-action-button :entity="$presenceTacheAbsence" actionName="delete">
                        @if($presenceTacheAbsences_permissions['destroy-presenceTacheAbsence'])
                        @if($presenceTacheAbsences_permissionsByItem['delete'][$presenceTacheAbsence->id])
                            <form class="context-state" action="{{ route('presenceTacheAbsences.destroy',['presenceTacheAbsence' => $presenceTacheAbsence->id]) }}" method="POST" style="display: inline;">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-danger d-none d-lg-inline deleteEntity btn-action-delete" data-id="{{$presenceTacheAbsence->id}}">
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
    @section('presenceTacheAbsence-crud-pagination')
    <ul class="pagination m-0 d-flex justify-content-center">
        {{ $presenceTacheAbsences_data->onEachSide(1)->links() }}
    </ul>
    @show
</div>
<script>
    window.viewState = @json($viewState);
</script>