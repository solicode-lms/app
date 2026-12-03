@extends('PkgAbsences::emploiTemp._table')

@section('emploiTemp-table')
<div class="card-body p-0 crud-card-body" id="emploiTemps-crud-card-body">
    <table class="table table-striped text-nowrap" style="table-layout: fixed; width: 100%;">
        <thead style="width: 100%">
            <tr>
                @php
                    $bulkEdit = $emploiTemps_permissions['edit-emploiTemp'] || $emploiTemps_permissions['destroy-emploiTemp'];
                @endphp
                <x-checkbox-header :bulkEdit="$bulkEdit" />
                <x-sortable-column :sortable="true" width="24" field="titre" modelname="emploiTemp" label="Titre" />
                <x-sortable-column :sortable="true" width="12" field="date_debut" modelname="emploiTemp" label="Début" />
                <x-sortable-column :sortable="true" width="12" field="date_fin" modelname="emploiTemp" label="Fin" />
                <x-sortable-column :sortable="true" width="18" field="formateur_id" modelname="emploiTemp" label="Formateur" />
                <th style="width: 11%;">Séances générées</th>
                <th style="width: 11%;">Gestion auto</th>
                <x-sortable-column :sortable="true" width="8" field="est_actif" modelname="emploiTemp" label="Actif" />
                <th class="text-center crud-actions-header">{{ __('Core::msg.action') }}</th>
            </tr>
        </thead>
        <tbody>
            @section('emploiTemp-table-tbody')
            @php
                $emploiTempServiceTable = app(\Modules\PkgAbsences\Services\EmploiTempService::class);
            @endphp
            @foreach ($emploiTemps_data as $emploiTemp)
                @php
                    $autoActive = $emploiTempServiceTable->estGestionAutomatiqueActive($emploiTemp);
                @endphp
                <tr id="emploiTemp-row-{{$emploiTemp->id}}" data-id="{{$emploiTemp->id}}">
                    <x-checkbox-row :item="$emploiTemp" :bulkEdit="$bulkEdit" />
                    <td style="white-space: normal;"><strong>{{ $emploiTemp->titre }}</strong></td>
                    <td style="white-space: normal;">{{ $emploiTemp->date_debut?->format('d/m/Y') ?? '—' }}</td>
                    <td style="white-space: normal;">{{ $emploiTemp->date_fin?->format('d/m/Y') ?? '—' }}</td>
                    <td style="white-space: normal;">{{ $emploiTemp->formateur ?? '—' }}</td>
                    <td style="white-space: normal;">
                        <span class="badge bg-white border text-dark">{{ $emploiTemp->seancePlannings()->count() }}</span>
                    </td>
                    <td style="white-space: normal;">
                        <span class="badge bg-white border {{ $autoActive ? 'text-dark' : 'text-muted' }} font-weight-normal">
                            <span class="d-inline-block rounded-circle mr-1" style="width: 7px; height: 7px; background-color: {{ $autoActive ? '#28a745' : '#adb5bd' }};"></span>
                            {{ $autoActive ? 'Active' : 'Manuelle' }}
                        </span>
                    </td>
                    <td style="white-space: normal;">
                        <span class="badge badge-{{ $emploiTemp->est_actif ? 'success' : 'secondary' }}">
                            {{ $emploiTemp->est_actif ? 'Oui' : 'Non' }}
                        </span>
                    </td>
                    <td class="text-right wrappable crud-actions-cell" style="max-width: 15%;">
                        <div class="crud-actions-wrapper">
                            <div class="actions-secondary-group">
                                @can('create-emploiTemp')
                                    <a
                                        data-toggle="tooltip"
                                        title="Cloner cet emploi du temps (création inactive)"
                                        href="{{ route('emploiTemps.cloner', ['id' => $emploiTemp->id]) }}"
                                        data-id="{{ $emploiTemp->id }}"
                                        data-url="{{ route('emploiTemps.cloner', ['id' => $emploiTemp->id]) }}"
                                        data-action-type="confirm"
                                        class="btn btn-default btn-sm context-state actionEntity btn-action-secondary mr-1">
                                        <i class="fas fa-clone"></i>
                                    </a>
                                @endcan
                            </div>
                            <div class="actions-main-group">
                                @if($emploiTemps_permissions['edit-emploiTemp'] && $emploiTemps_permissionsByItem['update'][$emploiTemp->id])
                                    <a href="{{ route('emploiTemps.edit', ['emploiTemp' => $emploiTemp->id]) }}" data-id="{{$emploiTemp->id}}" class="btn btn-sm btn-default context-state editEntity btn-action-main">
                                        <i class="fas fa-pen-square"></i>
                                    </a>
                                @endif
                                @if($emploiTemps_permissions['show-emploiTemp'] && $emploiTemps_permissionsByItem['view'][$emploiTemp->id])
                                    <a href="{{ route('emploiTemps.show', ['emploiTemp' => $emploiTemp->id]) }}" data-id="{{$emploiTemp->id}}" class="btn btn-default btn-sm context-state showEntity btn-action-main">
                                        <i class="fas fa-info-circle"></i>
                                    </a>
                                @endif
                                @if($emploiTemps_permissions['destroy-emploiTemp'] && $emploiTemps_permissionsByItem['delete'][$emploiTemp->id])
                                    <form class="context-state" action="{{ route('emploiTemps.destroy',['emploiTemp' => $emploiTemp->id]) }}" method="POST" style="display: inline;">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-danger d-none d-lg-inline deleteEntity btn-action-delete" data-id="{{$emploiTemp->id}}">
                                            <i class="fas fa-trash"></i>
                                        </button>
                                    </form>
                                @endif
                            </div>
                        </div>
                    </td>
                </tr>
            @endforeach
            @show
        </tbody>
    </table>
</div>
@endsection
