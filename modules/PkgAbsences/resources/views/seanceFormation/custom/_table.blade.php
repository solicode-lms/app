@extends('PkgAbsences::seanceFormation._table')

@section('seanceFormation-table')
@php
    $presenceServiceSummary = app(\Modules\PkgAbsences\Services\PresenceService::class);
    $seanceCatalog = collect(app(\Modules\PkgRealisationTache\Services\SeanceService::class)->getSeances())->keyBy('id');
@endphp
<div class="card-body p-0 crud-card-body" id="seanceFormations-crud-card-body">
    <table class="table table-striped table-hover text-nowrap" style="table-layout: fixed; width: 100%;">
        <thead>
            <tr>
                @php
                    $bulkEdit = $seanceFormations_permissions['edit-seanceFormation'] || $seanceFormations_permissions['destroy-seanceFormation'];
                @endphp
                <x-checkbox-header :bulkEdit="$bulkEdit" />
                <x-sortable-column :sortable="true" width="32" field="date_seance" modelname="seanceFormation" label="Séance" />
                <th style="width: 40%;">Répartition présences</th>
                <th style="width: 14%;">État</th>
                <th class="text-center" style="width: 14%;">{{ __('Core::msg.action') }}</th>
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
                        <div class="d-flex align-items-center flex-wrap mb-1">
                            <span class="badge badge-dark mr-2">
                                <i class="far fa-clock mr-1"></i>{{ $codeSeance }}
                            </span>
                            <strong class="mr-2">{{ $dateLabel }}</strong>
                            @if(!empty($seanceMeta['heure_debut']) && !empty($seanceMeta['heure_fin']))
                                <small class="text-muted">{{ $seanceMeta['heure_debut'] }}–{{ $seanceMeta['heure_fin'] }}</small>
                            @endif
                        </div>
                        <div class="small text-muted">
                            @if($groupe)
                                <span class="badge badge-light border mr-1">
                                    <i class="fas fa-users mr-1 text-primary"></i>{{ $groupe->code ?? $groupe->nom }}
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
                            <div class="progress mb-2" style="height: 8px;" title="Total : {{ $total }} apprenant(s)">
                                <div class="progress-bar bg-success" role="progressbar" style="width: {{ $pctPresent }}%"></div>
                                <div class="progress-bar bg-info" role="progressbar" style="width: {{ $pctAVerifier }}%"></div>
                                <div class="progress-bar bg-warning" role="progressbar" style="width: {{ $pctEnAttente }}%"></div>
                                <div class="progress-bar bg-danger" role="progressbar" style="width: {{ $pctAbsent }}%"></div>
                            </div>
                        @endif
                        <div class="d-flex flex-wrap align-items-center" style="gap: 4px;">
                            <span class="badge badge-success">
                                <i class="fas fa-check-circle mr-1"></i>Présents : {{ $presents }}
                            </span>
                            <span class="badge badge-info">
                                <i class="fas fa-clock mr-1"></i>À vérifier : {{ $aVerifier }}
                            </span>
                            <span class="badge badge-warning">
                                <i class="fas fa-hourglass-half mr-1"></i>En attente : {{ $enAttente }}
                            </span>
                            <span class="badge badge-danger">
                                <i class="fas fa-times-circle mr-1"></i>Absents : {{ $absents }}
                            </span>
                            <small class="text-muted ml-1">({{ $total }})</small>
                        </div>
                    </td>

                    <td class="text-wrap" style="white-space: normal;">
                        @if($seanceFormation->est_cloturee)
                            <span class="badge badge-secondary">
                                <i class="fas fa-lock mr-1"></i>Clôturée
                            </span>
                        @else
                            <span class="badge badge-success">
                                <i class="fas fa-unlock mr-1"></i>Ouverte
                            </span>
                            @if($seanceFormation->forcer_confirmation_apprenant)
                                <div class="mt-1">
                                    <span class="badge badge-info">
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
                                        <i class="fas fa-clipboard-check text-primary mr-1"></i>Appel
                                    </a>
                                @endif

                                @if(!$seanceFormation->est_cloturee && $aVerifier > 0)
                                    <button type="button"
                                        class="btn btn-sm btn-default border btn-seance-action"
                                        data-toggle="tooltip"
                                        title="Valider les confirmations apprenants"
                                        data-url="{{ route('seanceFormations.validerConfirmes', ['id' => $seanceFormation->id]) }}">
                                        <i class="fas fa-check-double text-info"></i>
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
                                       class="btn btn-sm btn-default context-state editEntity btn-action-main">
                                        <i class="fas fa-pen-square"></i>
                                    </a>
                                @endif

                                @if($seanceFormations_permissions['destroy-seanceFormation'] && $seanceFormations_permissionsByItem['delete'][$seanceFormation->id])
                                    <form class="context-state" action="{{ route('seanceFormations.destroy', ['seanceFormation' => $seanceFormation->id]) }}" method="POST" style="display: inline;">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-danger d-none d-lg-inline deleteEntity btn-action-delete" data-id="{{$seanceFormation->id}}" title="Supprimer">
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
