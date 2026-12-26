@extends('PkgAbsences::emploiTemp._table')

@section('emploiTemp-table')
@php
    $emploiTempServiceTable = app(\Modules\PkgAbsences\Services\EmploiTempService::class);
@endphp
<div class="card-body p-0 crud-card-body" id="emploiTemps-crud-card-body">
    <table class="table table-hover text-nowrap" style="table-layout: fixed; width: 100%;">
        <thead style="width: 100%">
            <tr>
                @php
                    $bulkEdit = $emploiTemps_permissions['edit-emploiTemp'] || $emploiTemps_permissions['destroy-emploiTemp'];
                @endphp
                <x-checkbox-header :bulkEdit="$bulkEdit" />
                <x-sortable-column :sortable="true" width="42" field="titre" modelname="emploiTemp" label="Emploi du temps" />
                <x-sortable-column :sortable="true" width="34" field="est_actif" modelname="emploiTemp" label="Statut & Automatisation" />
                <th class="text-center" style="width: 24%;">{{ __('Core::msg.action') }}</th>
            </tr>
        </thead>
        <tbody>
            @section('emploiTemp-table-tbody')
            @foreach ($emploiTemps_data as $emploiTemp)
                @php
                    $autoActive = $emploiTempServiceTable->estGestionAutomatiqueActive($emploiTemp);
                    $plannings = $emploiTemp->seancePlannings ?? collect();
                    $nbCreneaux = $plannings->count();
                    $resumeGroupes = $plannings
                        ->groupBy(fn ($sp) => $sp->groupe?->code ?? $sp->groupe?->nom ?? 'Groupe')
                        ->map(fn ($items, $grp) => $grp . ' (' . $items->pluck('code_seance')->unique()->sort()->implode(', ') . ')')
                        ->values()
                        ->take(3)
                        ->implode(' · ');
                @endphp
                <tr id="emploiTemp-row-{{$emploiTemp->id}}" data-id="{{$emploiTemp->id}}">
                    <x-checkbox-row :item="$emploiTemp" :bulkEdit="$bulkEdit" />

                    <td class="text-wrap" style="white-space: normal;">
                        <div class="d-flex align-items-center flex-wrap mb-1" style="gap: 6px;">
                            <strong class="text-dark">{{ $emploiTemp->titre }}</strong>
                            <span class="badge bg-white border text-dark font-weight-normal">
                                {{ $nbCreneaux }} créneau{{ $nbCreneaux > 1 ? 'x' : '' }}
                            </span>
                            @if($emploiTemp->anneeFormation)
                                <span class="badge bg-white border text-muted font-weight-normal">
                                    {{ $emploiTemp->anneeFormation }}
                                </span>
                            @endif
                        </div>
                        <div class="small text-muted d-flex flex-wrap align-items-center" style="gap: 10px;">
                            <span>
                                <i class="far fa-calendar-alt mr-1"></i>Du {{ $emploiTemp->date_debut?->format('d/m/Y') ?? '—' }} au {{ $emploiTemp->date_fin?->format('d/m/Y') ?? '—' }}
                            </span>
                            @if($emploiTemp->formateur)
                                <span>
                                    <i class="fas fa-chalkboard-teacher mr-1"></i>{{ $emploiTemp->formateur }}
                                </span>
                            @endif
                        </div>
                    </td>

                    <td class="text-wrap" style="white-space: normal;">
                        <div class="d-flex flex-wrap align-items-center mb-1" style="gap: 6px;">
                            <span class="badge bg-white border {{ $emploiTemp->est_actif ? 'text-dark' : 'text-muted' }} font-weight-normal py-1 px-2">
                                <span class="d-inline-block rounded-circle mr-1" style="width: 7px; height: 7px; background-color: {{ $emploiTemp->est_actif ? '#28a745' : '#adb5bd' }};"></span>
                                {{ $emploiTemp->est_actif ? 'Actif' : 'Inactif' }}
                            </span>
                            <span class="badge bg-white border {{ $autoActive ? 'text-dark' : 'text-muted' }} font-weight-normal py-1 px-2">
                                <span class="d-inline-block rounded-circle mr-1" style="width: 7px; height: 7px; background-color: {{ $autoActive ? '#28a745' : '#adb5bd' }};"></span>
                                Absence auto : {{ $autoActive ? 'Active' : 'Manuelle' }}
                            </span>
                        </div>
                        <div class="small text-muted">
                            @if($resumeGroupes !== '')
                                <i class="far fa-clock mr-1"></i>{{ $resumeGroupes }}
                            @else
                                <span>Aucun créneau planifié</span>
                            @endif
                        </div>
                    </td>

                    <td class="text-right wrappable" style="max-width: 240px;">
                        <div class="btn-group btn-group-sm" role="group">
                            <div class="actions-main-group d-flex align-items-center flex-wrap" style="gap: 4px;">
                                @if($emploiTemps_permissions['show-emploiTemp'] && $emploiTemps_permissionsByItem['view'][$emploiTemp->id])
                                    <a href="{{ route('emploiTemps.show', ['emploiTemp' => $emploiTemp->id]) }}"
                                       data-id="{{$emploiTemp->id}}"
                                       data-toggle="tooltip"
                                       title="Voir et gérer les créneaux planifiés"
                                       class="btn btn-default border btn-sm context-state showEntity btn-action-main">
                                        <i class="fas fa-calendar-week text-muted mr-1"></i>Créneaux
                                    </a>
                                @endif

                                @if(!$emploiTemp->est_actif && $emploiTemps_permissions['edit-emploiTemp'] && $emploiTemps_permissionsByItem['update'][$emploiTemp->id])
                                    <button type="button"
                                        class="btn btn-sm btn-default border btn-emploitemp-action"
                                        data-toggle="tooltip"
                                        title="Activer cet emploi du temps (clôture l'ancien actif)"
                                        data-confirm="Activer cet emploi du temps ? L'ancien emploi du temps actif sera automatiquement clôturé."
                                        data-url="{{ route('emploiTemps.activer', ['id' => $emploiTemp->id]) }}">
                                        <i class="fas fa-power-off text-muted"></i>
                                    </button>
                                @endif

                                @can('create-emploiTemp')
                                    <a
                                        data-toggle="tooltip"
                                        title="Cloner cet emploi du temps (création inactive)"
                                        href="{{ route('emploiTemps.cloner', ['id' => $emploiTemp->id]) }}"
                                        data-id="{{ $emploiTemp->id }}"
                                        data-url="{{ route('emploiTemps.cloner', ['id' => $emploiTemp->id]) }}"
                                        data-action-type="confirm"
                                        class="btn btn-default border btn-sm context-state actionEntity btn-action-secondary">
                                        <i class="fas fa-clone text-muted"></i>
                                    </a>
                                @endcan

                                @if($emploiTemps_permissions['edit-emploiTemp'] && $emploiTemps_permissionsByItem['update'][$emploiTemp->id])
                                    <a href="{{ route('emploiTemps.edit', ['emploiTemp' => $emploiTemp->id]) }}"
                                       data-id="{{$emploiTemp->id}}"
                                       data-toggle="tooltip"
                                       title="Modifier"
                                       class="btn btn-sm btn-default border context-state editEntity btn-action-main">
                                        <i class="fas fa-pen-square text-muted"></i>
                                    </a>
                                @endif

                                @if($emploiTemps_permissions['destroy-emploiTemp'] && $emploiTemps_permissionsByItem['delete'][$emploiTemp->id])
                                    <form class="context-state" action="{{ route('emploiTemps.destroy',['emploiTemp' => $emploiTemp->id]) }}" method="POST" style="display: inline;">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit"
                                                class="btn btn-sm btn-default border d-none d-lg-inline deleteEntity btn-action-delete text-muted"
                                                data-id="{{$emploiTemp->id}}"
                                                title="Supprimer">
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

<script>
    (function ($) {
        $(document).off('click.pkgabsencesEmploiTempTable', '.btn-emploitemp-action').on('click.pkgabsencesEmploiTempTable', '.btn-emploitemp-action', function (e) {
            e.preventDefault();
            const $btn = $(this);
            const url = $btn.data('url');
            const confirmMsg = $btn.data('confirm');
            if (!url) return;
            if (confirmMsg && !window.confirm(confirmMsg)) return;

            $btn.prop('disabled', true);
            $.ajax({
                url: url,
                type: 'POST',
                data: { _token: $('meta[name="csrf-token"]').attr('content') },
                success: function (res) {
                    if (window.toastr && res && res.message) {
                        window.toastr.success(res.message);
                    }
                    const etMgr = window.crudModalManagers && window.crudModalManagers['emploiTemp-crud'];
                    const tableUI = etMgr && (etMgr.indexUI ? etMgr.indexUI.tableUI : etMgr.tableUI);
                    if (tableUI && tableUI.loadListAction) {
                        tableUI.loadListAction.loadEntities(undefined, {}, true);
                    }
                },
                error: function (xhr) {
                    const msg = (xhr.responseJSON && xhr.responseJSON.message) || 'Erreur lors de l’activation.';
                    if (window.toastr) {
                        window.toastr.error(msg);
                    } else {
                        alert(msg);
                    }
                    $btn.prop('disabled', false);
                }
            });
        });
    })(jQuery);
</script>
@endsection
