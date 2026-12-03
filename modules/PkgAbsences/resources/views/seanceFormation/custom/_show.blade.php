@extends('PkgAbsences::seanceFormation._show')

@section('seanceFormation-show')
@php
    $planning = $itemSeanceFormation->seancePlanning;
    $groupe = $planning?->groupe;
    $formateur = $planning?->emploiTemps?->formateur;
    $dateSeanceLabel = $itemSeanceFormation->date_seance
        ? \Carbon\Carbon::parse($itemSeanceFormation->date_seance)->format('d/m/Y')
        : '—';
    $presents = (int) ($statutCounts['PRESENT'] ?? 0);
    $aVerifier = (int) ($statutCounts['A_VERIFIER'] ?? 0);
    $enAttente = (int) ($statutCounts['EN_ATTENTE'] ?? 0);
    $absents = (int) ($statutCounts['ABSENT'] ?? 0);
    $presenceRefreshMs = app(\Modules\PkgAbsences\Services\PresenceService::class)->getTableRefreshInterval();
@endphp

<div id="seanceFormation-crud-show" data-seance-formation-id="{{ $itemSeanceFormation->id }}">
    <div class="card border mb-3">
        <div class="card-body py-2 px-3">
            <div class="d-flex flex-wrap justify-content-between align-items-center mb-2" style="gap: 8px;">
                <div class="d-flex flex-wrap align-items-center" style="gap: 8px;">
                    <span class="badge badge-dark">{{ $planning?->code_seance ?? '—' }}</span>
                    <strong>{{ $dateSeanceLabel }}</strong>
                    @if($groupe)
                        <span class="badge badge-light border">
                            <i class="fas fa-users mr-1 text-primary"></i>{{ $groupe->code ?? $groupe->nom }}
                        </span>
                    @endif
                    @if($formateur)
                        <span class="text-muted small">
                            <i class="fas fa-chalkboard-teacher mr-1"></i>{{ $formateur }}
                        </span>
                    @endif
                    @if($itemSeanceFormation->est_cloturee)
                        <span class="badge badge-secondary"><i class="fas fa-lock mr-1"></i>Séance clôturée</span>
                    @else
                        <span class="badge badge-success"><i class="fas fa-unlock mr-1"></i>Séance ouverte</span>
                    @endif
                </div>

                <div class="d-flex flex-wrap align-items-center" style="gap: 6px;">
                    <span class="badge badge-success">
                        <i class="fas fa-check-circle mr-1"></i>Présents : <span data-sf-stat="PRESENT">{{ $presents }}</span>
                    </span>
                    <span class="badge badge-info">
                        <i class="fas fa-clock mr-1"></i>À vérifier : <span data-sf-stat="A_VERIFIER">{{ $aVerifier }}</span>
                    </span>
                    <span class="badge badge-warning">
                        <i class="fas fa-hourglass-half mr-1"></i>En attente : <span data-sf-stat="EN_ATTENTE">{{ $enAttente }}</span>
                    </span>
                    <span class="badge badge-danger">
                        <i class="fas fa-times-circle mr-1"></i>Absents : <span data-sf-stat="ABSENT">{{ $absents }}</span>
                    </span>
                </div>
            </div>

            @if(!$itemSeanceFormation->est_cloturee && !$estSeanceEnCours && !($itemSeanceFormation->forcer_confirmation_apprenant ?? false))
                <div class="alert alert-warning py-2 px-3 mb-2">
                    <i class="fas fa-exclamation-triangle mr-1"></i>
                    Cette séance est déjà passée (hors créneau en cours) : la demande de confirmation apprenant est inactive tant que vous ne la forcez pas.
                </div>
            @endif

            <div class="d-flex flex-wrap align-items-center" style="gap: 6px;">
                @if(!$itemSeanceFormation->est_cloturee)
                    <button type="button"
                        id="btn-sf-valider-confirmes"
                        class="btn btn-sm btn-info btn-seance-show-action"
                        @disabled($aVerifier === 0)
                        data-url="{{ route('seanceFormations.validerConfirmes', ['id' => $itemSeanceFormation->id]) }}">
                        <i class="fas fa-check-double mr-1"></i>
                        Valider les apprenants ayant confirmé (<span data-sf-stat="A_VERIFIER">{{ $aVerifier }}</span>)
                    </button>

                    <button type="button"
                        id="btn-sf-marquer-presents"
                        class="btn btn-sm btn-success btn-seance-show-action"
                        @disabled($enAttente === 0)
                        data-confirm="Marquer présents tous les apprenants encore « En attente » ?"
                        data-url="{{ route('seanceFormations.marquerTousPresents', ['id' => $itemSeanceFormation->id]) }}">
                        <i class="fas fa-user-check mr-1"></i>
                        Marquer les « En attente » Présents (<span data-sf-stat="EN_ATTENTE">{{ $enAttente }}</span>)
                    </button>

                    <button type="button"
                        id="btn-sf-marquer-absents"
                        class="btn btn-sm btn-outline-danger btn-seance-show-action"
                        @disabled($enAttente === 0)
                        data-confirm="Marquer absents tous les apprenants encore « En attente » sans clôturer la séance ?"
                        data-url="{{ route('seanceFormations.marquerTousAbsents', ['id' => $itemSeanceFormation->id]) }}">
                        <i class="fas fa-user-times mr-1"></i>
                        Marquer les « En attente » Absents (<span data-sf-stat="EN_ATTENTE">{{ $enAttente }}</span>)
                    </button>

                    @if($itemSeanceFormation->forcer_confirmation_apprenant)
                        <button type="button"
                            class="btn btn-sm btn-outline-secondary btn-seance-show-action"
                            data-url="{{ route('seanceFormations.forcerConfirmation', ['id' => $itemSeanceFormation->id, 'forcer' => 0]) }}">
                            <i class="fas fa-ban mr-1"></i>Désactiver forçage confirmation
                        </button>
                    @else
                        <button type="button"
                            class="btn btn-sm btn-outline-primary btn-seance-show-action"
                            data-url="{{ route('seanceFormations.forcerConfirmation', ['id' => $itemSeanceFormation->id, 'forcer' => 1]) }}">
                            <i class="fas fa-bullhorn mr-1"></i>Forcer confirmation apprenant
                        </button>
                    @endif

                    <button type="button"
                        class="btn btn-sm btn-warning btn-seance-show-action"
                        data-confirm="Clôturer la séance ? Les apprenants ayant confirmé seront validés présents et les autres marqués absents."
                        data-url="{{ route('seanceFormations.cloturer', ['id' => $itemSeanceFormation->id]) }}">
                        <i class="fas fa-lock mr-1"></i>Clôturer la séance
                    </button>
                @else
                    <button type="button"
                        class="btn btn-sm btn-outline-warning btn-seance-show-action"
                        data-confirm="Réouvrir cette séance pour permettre la reprise de l'appel ?"
                        data-url="{{ route('seanceFormations.reouvrir', ['id' => $itemSeanceFormation->id]) }}">
                        <i class="fas fa-lock-open mr-1"></i>Réouvrir la séance
                    </button>
                @endif

                @can('export-presence')
                    <a href="{{ route('presences.export', ['format' => 'xlsx']) }}"
                       class="btn btn-sm btn-default">
                        <i class="fas fa-file-excel mr-1 text-success"></i>Exporter
                    </a>
                @endcan
            </div>
        </div>
    </div>

    <div class="mt-2">
        @include('PkgAbsences::presence._index', [
            'isMany' => true,
            'edit_has_many' => false,
            'contextKey' => 'seanceFormation.show_' . $itemSeanceFormation->id,
        ])
    </div>
</div>

<script>
    window.modalTitle   = '{{ __("PkgAbsences::seanceFormation.singular") }} : {{ $itemSeanceFormation }}';
    window.contextState = @json($contextState);
    window.sessionState = @json($sessionState);
    window.viewState    = @json($viewState);

    (function ($) {
        const list = window.crudModalManagersConfig || [];
        list.filter(cfg => cfg && cfg.entity_name === 'presence').forEach(cfg => {
            cfg.tableRefreshInterval = @json($presenceRefreshMs);
        });

        const seanceId = {{ (int) $itemSeanceFormation->id }};

        function refreshShowAndList() {
            const sfMgr = window.crudModalManagers && window.crudModalManagers['seanceFormation-crud'];
            const tableUI = sfMgr && (sfMgr.indexUI ? sfMgr.indexUI.tableUI : sfMgr.tableUI);
            if (tableUI && tableUI.loadListAction) {
                tableUI.loadListAction.loadEntities(undefined, {}, true);
            }
            if ($('#crudModal').hasClass('show') && tableUI && tableUI.entityViewer) {
                tableUI.entityViewer.showEntity(seanceId);
            } else {
                window.location.reload();
            }
        }

        $(document).off('click.pkgabsencesSeanceShow', '.btn-seance-show-action').on('click.pkgabsencesSeanceShow', '.btn-seance-show-action', function () {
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
                    refreshShowAndList();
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
