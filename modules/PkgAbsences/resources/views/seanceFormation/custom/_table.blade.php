@extends('PkgAbsences::seanceFormation._table')

@section('seanceFormation-table')
@php
    $presenceServiceSummary = app(\Modules\PkgAbsences\Services\PresenceService::class);
    $seanceCatalog = collect(app(\Modules\PkgRealisationTache\Services\SeanceService::class)->getSeances())->keyBy('id');
@endphp
<div class="card-body p-0 crud-card-body" id="seanceFormations-crud-card-body">
    <table class="table table-hover text-nowrap" style="table-layout: fixed; width: 100%;">
        <thead>
            <tr>
                @php
                    $bulkEdit = $seanceFormations_permissions['edit-seanceFormation'] || $seanceFormations_permissions['destroy-seanceFormation'];
                @endphp
                <x-checkbox-header :bulkEdit="$bulkEdit" />
                <x-sortable-column :sortable="true" width="30" field="date_seance" modelname="seanceFormation" label="Séance" />
                <th style="width: 40%;">Répartition présences</th>
                <th style="width: 14%;">État</th>
                <th class="text-center" style="width: 16%;">{{ __('Core::msg.action') }}</th>
            </tr>
        </thead>
        <tbody>
            @section('seanceFormation-table-tbody')
            @foreach ($seanceFormations_data as $seanceFormation)
                @php
                    $counts = $presenceServiceSummary->getStatutCountsForSeance($seanceFormation->id);
                    $presents = (int) ($counts['PRESENT'] ?? 0);
                    $aVerifier = (int) ($counts['A_VERIFIER'] ?? 0);
                    $enAttente = (int) ($counts['EN_ATTENTE'] ?? 0);
                    $absents = (int) ($counts['ABSENT'] ?? 0);
                    $total = max(0, $presents + $aVerifier + $enAttente + $absents);
                    $pctPresent = $total > 0 ? round(($presents / $total) * 100, 1) : 0;
                    $pctAVerifier = $total > 0 ? round(($aVerifier / $total) * 100, 1) : 0;
                    $pctEnAttente = $total > 0 ? round(($enAttente / $total) * 100, 1) : 0;
                    $pctAbsent = $total > 0 ? round(($absents / $total) * 100, 1) : 0;

                    $planning = $seanceFormation->seancePlanning;
                    $codeSeance = $planning?->code_seance ?? '—';
                    $seanceMeta = $seanceCatalog->get($codeSeance);
                    $groupe = $planning?->groupe;
                    $formateur = $planning?->emploiTemps?->formateur;
                    $dateLabel = $seanceFormation->date_seance
                        ? \Carbon\Carbon::parse($seanceFormation->date_seance)->format('d/m/Y')
                        : '—';
                @endphp
                <tr id="seanceFormation-row-{{$seanceFormation->id}}" data-id="{{$seanceFormation->id}}">
                    <x-checkbox-row :item="$seanceFormation" :bulkEdit="$bulkEdit" />

                    <td class="text-wrap" style="white-space: normal;">
                        <div class="d-flex align-items-center flex-wrap mb-1" style="gap: 6px;">
                            <span class="badge badge-light border text-dark font-weight-bold">
                                <i class="far fa-clock text-muted mr-1"></i>{{ $codeSeance }}
                            </span>
                            <strong class="text-dark">{{ $dateLabel }}</strong>
                            @if(!empty($seanceMeta['debut']) && !empty($seanceMeta['fin']))
                                <small class="text-muted">{{ $seanceMeta['debut'] }}–{{ $seanceMeta['fin'] }}</small>
                            @endif
                            @if($seanceFormation->est_creee_automatiquement)
                                <span class="badge bg-white border text-muted font-weight-normal" title="Séance créée automatiquement">
                                    Auto
                                </span>
                            @endif
                        </div>
                        <div class="small text-muted d-flex flex-wrap align-items-center" style="gap: 8px;">
                            @if($groupe)
                                <span class="badge bg-white border text-secondary font-weight-normal">
                                    <i class="fas fa-users text-muted mr-1"></i>{{ $groupe->code ?? $groupe->nom }}
                                </span>
                            @endif
                            @if($formateur)
                                <span class="d-inline-block">
                                    <i class="fas fa-chalkboard-teacher mr-1"></i>{{ $formateur }}
                                </span>
                            @endif
                        </div>
                    </td>

                    <td class="text-wrap" style="white-space: normal;">
                        @if($total > 0)
                            <div class="progress mb-2 bg-light" style="height: 4px;" title="Total : {{ $total }} apprenant(s)">
                                <div class="progress-bar" role="progressbar" style="width: {{ $pctPresent }}%; background-color: #28a745;"></div>
                                <div class="progress-bar" role="progressbar" style="width: {{ $pctAVerifier }}%; background-color: #17a2b8;"></div>
                                <div class="progress-bar" role="progressbar" style="width: {{ $pctEnAttente }}%; background-color: #adb5bd;"></div>
                                <div class="progress-bar" role="progressbar" style="width: {{ $pctAbsent }}%; background-color: #dc3545;"></div>
                            </div>
                        @endif
                        <div class="d-flex flex-wrap align-items-center" style="gap: 4px;">
                            <span class="badge bg-white border text-dark font-weight-normal py-1 px-2">
                                <span class="d-inline-block rounded-circle mr-1" style="width: 7px; height: 7px; background-color: #28a745;"></span>Présents : <strong>{{ $presents }}</strong>
                            </span>
                            <span class="badge bg-white border text-dark font-weight-normal py-1 px-2">
                                <span class="d-inline-block rounded-circle mr-1" style="width: 7px; height: 7px; background-color: #17a2b8;"></span>À vérifier : <strong>{{ $aVerifier }}</strong>
                            </span>
                            <span class="badge bg-white border text-dark font-weight-normal py-1 px-2">
                                <span class="d-inline-block rounded-circle mr-1" style="width: 7px; height: 7px; background-color: #adb5bd;"></span>En attente : <strong>{{ $enAttente }}</strong>
                            </span>
                            <span class="badge bg-white border text-dark font-weight-normal py-1 px-2">
                                <span class="d-inline-block rounded-circle mr-1" style="width: 7px; height: 7px; background-color: #dc3545;"></span>Absents : <strong>{{ $absents }}</strong>
                            </span>
                            <small class="text-muted ml-1">({{ $total }})</small>
                        </div>
                    </td>

                    <td class="text-wrap" style="white-space: normal;">
                        @if($seanceFormation->est_cloturee)
                            <span class="badge bg-white border text-muted font-weight-normal py-1 px-2">
                                <span class="d-inline-block rounded-circle mr-1" style="width: 7px; height: 7px; background-color: #6c757d;"></span>
                                Clôturée
                            </span>
                        @else
                            <span class="badge bg-white border text-dark font-weight-normal py-1 px-2">
                                <span class="d-inline-block rounded-circle mr-1" style="width: 7px; height: 7px; background-color: #28a745;"></span>
                                Ouverte
                            </span>
                            @if($seanceFormation->forcer_confirmation_apprenant)
                                <div class="mt-1">
                                    <span class="badge bg-white border text-muted font-weight-normal">
                                        <i class="fas fa-bullhorn mr-1"></i>Confirm. forcée
                                    </span>
                                </div>
                            @endif
                        @endif
                    </td>

                    <td class="text-right wrappable" style="max-width: 220px;">
                        <div class="btn-group btn-group-sm" role="group">
                            <div class="actions-main-group d-flex align-items-center flex-wrap" style="gap: 4px;">
                                @if($seanceFormations_permissions['show-seanceFormation'] && $seanceFormations_permissionsByItem['view'][$seanceFormation->id])
                                    <a href="{{ route('seanceFormations.show', ['seanceFormation' => $seanceFormation->id]) }}"
                                       data-id="{{$seanceFormation->id}}"
                                       data-toggle="tooltip"
                                       title="Faire l'appel d'absence"
                                       class="btn btn-default border btn-sm context-state showEntity btn-action-main">
                                        <i class="fas fa-clipboard-check text-muted mr-1"></i>Appel
                                    </a>
                                @endif

                                @if(!$seanceFormation->est_cloturee && $aVerifier > 0)
                                    <button type="button"
                                        class="btn btn-sm btn-default border btn-seance-action"
                                        data-toggle="tooltip"
                                        title="Valider les confirmations apprenants"
                                        data-url="{{ route('seanceFormations.validerConfirmes', ['id' => $seanceFormation->id]) }}">
                                        <i class="fas fa-check-double text-muted"></i>
                                    </button>
                                @endif

                                @if(!$seanceFormation->est_cloturee)
                                    <button type="button"
                                        class="btn btn-sm btn-default border btn-seance-action"
                                        data-toggle="tooltip"
                                        title="Clôturer la séance"
                                        data-confirm="Clôturer cette séance (valider les confirmations et marquer les non-confirmés absents) ?"
                                        data-url="{{ route('seanceFormations.cloturer', ['id' => $seanceFormation->id]) }}">
                                        <i class="fas fa-lock text-muted"></i>
                                    </button>
                                @endif

                                @if($seanceFormations_permissions['edit-seanceFormation'] && $seanceFormations_permissionsByItem['update'][$seanceFormation->id])
                                    <a href="{{ route('seanceFormations.edit', ['seanceFormation' => $seanceFormation->id]) }}"
                                       data-id="{{$seanceFormation->id}}"
                                       data-toggle="tooltip"
                                       title="Modifier"
                                       class="btn btn-sm btn-default border context-state editEntity btn-action-main">
                                        <i class="fas fa-pen-square text-muted"></i>
                                    </a>
                                @endif

                                @if($seanceFormations_permissions['destroy-seanceFormation'] && $seanceFormations_permissionsByItem['delete'][$seanceFormation->id])
                                    <form class="context-state" action="{{ route('seanceFormations.destroy', ['seanceFormation' => $seanceFormation->id]) }}" method="POST" style="display: inline;">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-default border d-none d-lg-inline deleteEntity btn-action-delete text-muted" data-id="{{$seanceFormation->id}}" title="Supprimer">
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
        $(document).off('click.pkgabsencesSeanceTable', '.btn-seance-action').on('click.pkgabsencesSeanceTable', '.btn-seance-action', function (e) {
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
                    const sfMgr = window.crudModalManagers && window.crudModalManagers['seanceFormation-crud'];
                    const tableUI = sfMgr && (sfMgr.indexUI ? sfMgr.indexUI.tableUI : sfMgr.tableUI);
                    if (tableUI && tableUI.loadListAction) {
                        tableUI.loadListAction.loadEntities(undefined, {}, true);
                    }
                },
                error: function (xhr) {
                    const msg = (xhr.responseJSON && xhr.responseJSON.message) || 'Erreur lors de la mise à jour.';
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
