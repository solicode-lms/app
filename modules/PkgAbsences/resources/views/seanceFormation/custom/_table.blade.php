@extends('PkgAbsences::seanceFormation._table')

@section('seanceFormation-table')
@php
    $presenceServiceSummary = app(\Modules\PkgAbsences\Services\PresenceService::class);
    $seanceFormationServiceSummary = app(\Modules\PkgAbsences\Services\SeanceFormationService::class);
@endphp
<div class="card-body p-0 crud-card-body" id="seanceFormations-crud-card-body">
    <table class="table table-striped text-nowrap" style="table-layout: fixed; width: 100%;">
        <thead style="width: 100%">
            <tr>
                @php
                    $bulkEdit = $seanceFormations_permissions['edit-seanceFormation'] || $seanceFormations_permissions['destroy-seanceFormation'];
                @endphp
                <x-checkbox-header :bulkEdit="$bulkEdit" />
                <x-sortable-column :sortable="true" width="14" field="date_seance" modelname="seanceFormation" label="Date" />
                <th style="width: 10%;">Séance</th>
                <th style="width: 14%;">Groupe</th>
                <th style="width: 16%;">Formateur</th>
                <th style="width: 24%;">Répartition présences</th>
                <th style="width: 10%;">État</th>
                <th class="text-center crud-actions-header">{{ __('Core::msg.action') }}</th>
            </tr>
        </thead>
        <tbody>
            @section('seanceFormation-table-tbody')
            @foreach ($seanceFormations_data as $seanceFormation)
                @php
                    $planning = $seanceFormation->seancePlanning;
                    $counts = $presenceServiceSummary->getStatutCountsForSeance($seanceFormation->id);
                @endphp
                <tr id="seanceFormation-row-{{$seanceFormation->id}}" data-id="{{$seanceFormation->id}}">
                    <x-checkbox-row :item="$seanceFormation" :bulkEdit="$bulkEdit" />
                    <td style="white-space: normal;">
                        <strong>{{ $seanceFormation->date_seance?->format('d/m/Y') ?? '—' }}</strong>
                    </td>
                    <td style="white-space: normal;">
                        <span class="badge badge-primary">{{ $planning?->code_seance ?? '—' }}</span>
                    </td>
                    <td style="white-space: normal;">
                        {{ $planning?->groupe?->code ?? $planning?->groupe?->nom ?? '—' }}
                    </td>
                    <td style="white-space: normal;">
                        {{ $planning?->emploiTemps?->formateur ?? '—' }}
                    </td>
                    <td style="white-space: normal;">
                        <span class="badge badge-success mr-1" title="Présents">P: {{ $counts['PRESENT'] ?? 0 }}</span>
                        <span class="badge badge-info mr-1" title="À vérifier">ÀV: {{ $counts['A_VERIFIER'] ?? 0 }}</span>
                        <span class="badge badge-warning mr-1" title="En attente">EA: {{ $counts['EN_ATTENTE'] ?? 0 }}</span>
                        <span class="badge badge-danger" title="Absents">A: {{ $counts['ABSENT'] ?? 0 }}</span>
                    </td>
                    <td style="white-space: normal;">
                        @if($seanceFormation->est_cloturee)
                            <span class="badge badge-secondary">Clôturée</span>
                        @else
                            <span class="badge badge-success">Ouverte</span>
                            @if($seanceFormation->forcer_confirmation_apprenant ?? false)
                                <span class="badge badge-info d-block mt-1" title="Demande de confirmation forcée aux apprenants">Demande forcée</span>
                            @elseif($seanceFormationServiceSummary->estSeancePassee($seanceFormation))
                                <span class="badge badge-warning d-block mt-1" title="Séance déjà passée : aucune demande envoyée aux apprenants">Sans demande apprenant</span>
                            @endif
                        @endif
                    </td>
                    <td class="text-right wrappable crud-actions-cell" style="max-width: 15%;">
                        <div class="crud-actions-wrapper">
                            <div class="actions-secondary-group">
                                @if(!$seanceFormation->est_cloturee && ($counts['A_VERIFIER'] ?? 0) > 0)
                                    <button type="button"
                                        class="btn btn-xs btn-info btn-seance-action mr-1"
                                        data-url="{{ route('seanceFormations.validerConfirmes', ['id' => $seanceFormation->id]) }}"
                                        title="Valider tous les À vérifier">
                                        <i class="fas fa-check-double"></i>
                                    </button>
                                @endif
                                @if(!$seanceFormation->est_cloturee)
                                    <button type="button"
                                        class="btn btn-xs btn-warning btn-seance-action mr-1"
                                        data-url="{{ route('seanceFormations.cloturer', ['id' => $seanceFormation->id]) }}"
                                        title="Clôturer la séance">
                                        <i class="fas fa-lock"></i>
                                    </button>
                                @endif
                            </div>

                            <div class="actions-main-group">
                                @if($seanceFormations_permissions['edit-seanceFormation'] && $seanceFormations_permissionsByItem['update'][$seanceFormation->id])
                                    <a href="{{ route('seanceFormations.edit', ['seanceFormation' => $seanceFormation->id]) }}" data-id="{{$seanceFormation->id}}" class="btn btn-sm btn-default context-state editEntity btn-action-main">
                                        <i class="fas fa-pen-square"></i>
                                    </a>
                                @endif
                                @if($seanceFormations_permissions['show-seanceFormation'] && $seanceFormations_permissionsByItem['view'][$seanceFormation->id])
                                    <a href="{{ route('seanceFormations.show', ['seanceFormation' => $seanceFormation->id]) }}" data-id="{{$seanceFormation->id}}" class="btn btn-default btn-sm context-state showEntity btn-action-main">
                                        <i class="fas fa-info-circle"></i>
                                    </a>
                                @endif
                                @if($seanceFormations_permissions['destroy-seanceFormation'] && $seanceFormations_permissionsByItem['delete'][$seanceFormation->id])
                                    <form class="context-state" action="{{ route('seanceFormations.destroy',['seanceFormation' => $seanceFormation->id]) }}" method="POST" style="display: inline;">
                                        @csrf
                                        @method('DELETE')
                                        <button type="submit" class="btn btn-sm btn-danger d-none d-lg-inline deleteEntity btn-action-delete" data-id="{{$seanceFormation->id}}">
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
    $(function () {
        $(document).off('click.pkgabsencesSeanceAction', '.btn-seance-action').on('click.pkgabsencesSeanceAction', '.btn-seance-action', function () {
            const $btn = $(this);
            const url = $btn.data('url');
            const csrfToken = $('meta[name="csrf-token"]').attr('content');
            $btn.prop('disabled', true);

            $.ajax({
                url: url,
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' },
                success: function (res) {
                    if (window.toastr && res && res.message) {
                        window.toastr.success(res.message);
                    }
                    const $filterForm = $('#seanceFormation-crud-filter-form');
                    if ($filterForm.length) {
                        $filterForm.trigger('submit');
                    } else {
                        window.location.reload();
                    }
                },
                error: function (xhr) {
                    const msg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Erreur lors de l’opération.';
                    if (window.toastr) {
                        window.toastr.error(msg);
                    }
                    $btn.prop('disabled', false);
                }
            });
        });
    });
</script>
@endsection
