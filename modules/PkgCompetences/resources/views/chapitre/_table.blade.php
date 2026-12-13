{{-- Ce fichier est maintenu par ESSARRAJ Fouad --}}

@section('chapitre-table')
<div class="card-body p-0 crud-card-body" id="chapitres-crud-card-body">
    <table class="table table-striped text-nowrap" style="table-layout: fixed; width: 100%;">
        <thead style="width: 100%">
            <tr>
                @php
                    $bulkEdit = $chapitres_permissions['edit-chapitre'] || $chapitres_permissions['destroy-chapitre'];
                @endphp
                <x-checkbox-header :bulkEdit="$bulkEdit" />
                <x-sortable-column :sortable="true" width="4"  field="ordre" modelname="chapitre" label="{!!ucfirst(__('PkgCompetences::chapitre.ordre'))!!}" />
                <x-sortable-column :sortable="true" width="6"  field="code" modelname="chapitre" label="{!!ucfirst(__('PkgCompetences::chapitre.code'))!!}" />
                <x-sortable-column :sortable="true" width="10" field="type_chapitre" modelname="chapitre" label="{!!ucfirst(__('PkgCompetences::chapitre.type_chapitre'))!!}" />
                <x-sortable-column :sortable="true" width="24"  field="nom" modelname="chapitre" label="{!!ucfirst(__('PkgCompetences::chapitre.nom'))!!}" />
                <x-sortable-column :sortable="true" width="25" field="unite_apprentissage_id" modelname="chapitre" label="{!!ucfirst(__('PkgCompetences::uniteApprentissage.singular'))!!}" />
                <x-sortable-column :sortable="true" width="7"  field="lien" modelname="chapitre" label="{!!ucfirst(__('PkgCompetences::chapitre.lien'))!!}" />
                <th class="text-center crud-actions-header">{{ __('Core::msg.action') }}</th>
            </tr>
        </thead>
        <tbody>
            @section('chapitre-table-tbody')
            @foreach ($chapitres_data as $chapitre)
                @php
                    $isEditable = $chapitres_permissions['edit-chapitre'] && $chapitres_permissionsByItem['update'][$chapitre->id];
                @endphp
                <tr id="chapitre-row-{{$chapitre->id}}" data-id="{{$chapitre->id}}">
                    <x-checkbox-row :item="$chapitre" :bulkEdit="$bulkEdit" />
                    <td style="max-width: 4%;white-space: normal;" class="{{ $isEditable ? 'editable-cell' : '' }} text-truncate" data-id="{{$chapitre->id}}" data-field="ordre">
                            <div class="sortable-button d-flex justify-content-left align-items-center" style="height: 100%;  min-height: 26px;">
                            <i class="fas fa-th-list" title="{{ $chapitre->ordre }}"  data-toggle="tooltip" ></i>  
                        </div>

                    </td>
                    <td style="max-width: 6%;white-space: normal;" class="{{ $isEditable ? 'editable-cell' : '' }} text-truncate" data-id="{{$chapitre->id}}" data-field="code">
                        {{ $chapitre->code }}

                    </td>
                    <td style="max-width: 10%;white-space: normal;" class="text-truncate" data-id="{{$chapitre->id}}" data-field="type_chapitre">
                        @php $typeChapitreEnum = \Modules\PkgCompetences\App\Enums\TypeChapitreEnum::tryFrom((string) $chapitre->type_chapitre); @endphp
                        @if($typeChapitreEnum)
                            <span class="badge {{ $typeChapitreEnum->badgeClass() }}">{{ $typeChapitreEnum->value }}</span>
                        @else
                            <span class="text-muted">{{ $chapitre->type_chapitre ?? '—' }}</span>
                        @endif
                    </td>
                    <td style="max-width: 24%;white-space: normal;" class="{{ $isEditable ? 'editable-cell' : '' }} text-truncate" data-id="{{$chapitre->id}}" data-field="nom">
                        {{ $chapitre->nom }}

                    </td>
                    <td style="max-width: 25%;white-space: normal;" class="{{ $isEditable ? 'editable-cell' : '' }} text-truncate" data-id="{{$chapitre->id}}" data-field="unite_apprentissage_id">
                        {{  $chapitre->uniteApprentissage }}

                    </td>
                    <td style="max-width: 7%;white-space: normal;" class="{{ $isEditable ? 'editable-cell' : '' }} text-truncate" data-id="{{$chapitre->id}}" data-field="lien">
     @if($chapitre->lien)
    <a href="{{ $chapitre->lien }}" target="_blank">
        <i class="fas fa-link"></i>
    </a>
    @else
    —
    @endif


                    </td>
                    <td class="text-right wrappable crud-actions-cell" style="max-width: 15%;">
                        <div class="crud-actions-wrapper">
                        <div class="actions-secondary-group">

                        </div>

                        <div class="actions-main-group">
                        @if($chapitres_permissions['edit-chapitre'])
                        <x-action-button :entity="$chapitre" actionName="edit">
                        @if($chapitres_permissionsByItem['update'][$chapitre->id])
                            <a href="{{ route('chapitres.edit', ['chapitre' => $chapitre->id]) }}" data-id="{{$chapitre->id}}" class="btn btn-sm btn-default context-state editEntity btn-action-main">
                                <i class="fas fa-pen-square"></i>
                            </a>
                        @endif
                        </x-action-button>
                        @endif
                        @if($chapitres_permissions['show-chapitre'])
                        <x-action-button :entity="$chapitre" actionName="show">
                        @if($chapitres_permissionsByItem['view'][$chapitre->id])
                            <a href="{{ route('chapitres.show', ['chapitre' => $chapitre->id]) }}" data-id="{{$chapitre->id}}" class="btn btn-default btn-sm context-state showEntity btn-action-main">
                                <i class="fas fa-info-circle"></i>
                            </a>
                        @endif
                        </x-action-button>
                        @endif

                        <x-action-button :entity="$chapitre" actionName="delete">
                        @if($chapitres_permissions['destroy-chapitre'])
                        @if($chapitres_permissionsByItem['delete'][$chapitre->id])
                            <form class="context-state" action="{{ route('chapitres.destroy',['chapitre' => $chapitre->id]) }}" method="POST" style="display: inline;">
                                @csrf
                                @method('DELETE')
                                <button type="submit" class="btn btn-sm btn-danger d-none d-lg-inline deleteEntity btn-action-delete" data-id="{{$chapitre->id}}">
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
    @section('chapitre-crud-pagination')
    <ul class="pagination m-0 d-flex justify-content-center">
        {{ $chapitres_data->onEachSide(1)->links() }}
    </ul>
    @show
</div>
<script>
    window.viewState = @json($viewState);
</script>