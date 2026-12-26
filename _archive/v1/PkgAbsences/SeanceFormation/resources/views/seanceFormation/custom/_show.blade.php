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
    <div id="seanceFormation-show-header-card" class="card border mb-3">
        <div class="card-body py-2 px-3">
            <div class="d-flex flex-wrap justify-content-between align-items-center mb-2" style="gap: 8px;">
                <div class="d-flex flex-wrap align-items-center" style="gap: 8px;">
                    <span class="badge badge-light border text-dark font-weight-bold">{{ $planning?->code_seance ?? '—' }}</span>
                    <strong>{{ $dateSeanceLabel }}</strong>
                    @if($groupe)
                        <span class="badge bg-white border text-secondary font-weight-normal">
                            <i class="fas fa-users text-muted mr-1"></i>{{ $groupe->code ?? $groupe->nom }}
                        </span>
                    @endif
                    @if($formateur)
                        <span class="text-muted small">
                            <i class="fas fa-chalkboard-teacher mr-1"></i>{{ $formateur }}
                        </span>
                    @endif
                    @if($itemSeanceFormation->est_cloturee)
                        <span class="badge bg-white border text-muted font-weight-normal py-1 px-2">
                            <span class="d-inline-block rounded-circle mr-1" style="width: 7px; height: 7px; background-color: #6c757d;"></span>Séance clôturée
                        </span>
                    @else
                        <span class="badge bg-white border text-dark font-weight-normal py-1 px-2">
                            <span class="d-inline-block rounded-circle mr-1" style="width: 7px; height: 7px; background-color: #28a745;"></span>Séance ouverte
                        </span>
                    @endif
                </div>

                <div class="d-flex flex-wrap align-items-center" style="gap: 6px;">
                    <span class="badge bg-white border text-dark font-weight-normal py-1 px-2">
                        <span class="d-inline-block rounded-circle mr-1" style="width: 7px; height: 7px; background-color: #28a745;"></span>Présents : <strong data-sf-stat="PRESENT">{{ $presents }}</strong>
                    </span>
                    <span class="badge bg-white border text-dark font-weight-normal py-1 px-2">
                        <span class="d-inline-block rounded-circle mr-1" style="width: 7px; height: 7px; background-color: #17a2b8;"></span>À vérifier : <strong data-sf-stat="A_VERIFIER">{{ $aVerifier }}</strong>
                    </span>
                    <span class="badge bg-white border text-dark font-weight-normal py-1 px-2">
                        <span class="d-inline-block rounded-circle mr-1" style="width: 7px; height: 7px; background-color: #adb5bd;"></span>En attente : <strong data-sf-stat="EN_ATTENTE">{{ $enAttente }}</strong>
                    </span>
                    <span class="badge bg-white border text-dark font-weight-normal py-1 px-2">
                        <span class="d-inline-block rounded-circle mr-1" style="width: 7px; height: 7px; background-color: #dc3545;"></span>Absents : <strong data-sf-stat="ABSENT">{{ $absents }}</strong>
                    </span>
                </div>
            </div>

            @if(!$itemSeanceFormation->est_cloturee && !$estSeanceEnCours && !($itemSeanceFormation->forcer_confirmation_apprenant ?? false))
                <div class="alert alert-warning py-2 px-3 mb-2">
                    <i class="fas fa-exclamation-triangle mr-1"></i>
                    Cette séance est déjà passée (hors créneau en cours) : la demande de confirmation apprenant est inactive tant que vous ne la forcez pas.
                </div>
            @endif

            <div class="d-flex flex-wrap align-items-center justify-content-between border-top pt-2 mt-1" style="gap: 8px;">
                <div class="d-flex flex-wrap align-items-center" style="gap: 6px;">
                    @if(!$itemSeanceFormation->est_cloturee)
                        <button type="button"
                            id="btn-sf-valider-confirmes"
                            class="btn btn-sm btn-default border btn-seance-show-action"
                            title="Valider les apprenants ayant confirmé"
                            @disabled($aVerifier === 0)
                            data-url="{{ route('seanceFormations.validerConfirmes', ['id' => $itemSeanceFormation->id]) }}">
                            <i class="fas fa-check-double text-info mr-1"></i>
                            Valider confirmés (<span data-sf-stat="A_VERIFIER">{{ $aVerifier }}</span>)
                        </button>

                        <div class="btn-group btn-group-sm">
                            <button type="button"
                                id="btn-sf-appel-groupe"
                                class="btn btn-sm btn-default border dropdown-toggle"
                                data-toggle="dropdown"
                                aria-haspopup="true"
                                aria-expanded="false"
                                @disabled($enAttente === 0)>
                                <i class="fas fa-users-cog text-muted mr-1"></i>
                                Appel groupé (<span data-sf-stat="EN_ATTENTE">{{ $enAttente }}</span>)
                            </button>
                            <div class="dropdown-menu">
                                <button type="button"
                                    id="btn-sf-marquer-presents"
                                    class="dropdown-item btn-seance-show-action"
                                    data-confirm="Marquer présents tous les apprenants encore « En attente » ?"
                                    data-url="{{ route('seanceFormations.marquerTousPresents', ['id' => $itemSeanceFormation->id]) }}">
                                    <i class="fas fa-user-check text-success mr-2"></i>
                                    Marquer les « En attente » Présents
                                </button>
                                <button type="button"
                                    id="btn-sf-marquer-absents"
                                    class="dropdown-item btn-seance-show-action"
                                    data-confirm="Marquer absents tous les apprenants encore « En attente » sans clôturer la séance ?"
                                    data-url="{{ route('seanceFormations.marquerTousAbsents', ['id' => $itemSeanceFormation->id]) }}">
                                    <i class="fas fa-user-times text-danger mr-2"></i>
                                    Marquer les « En attente » Absents
                                </button>
                            </div>
                        </div>

                        @if($itemSeanceFormation->forcer_confirmation_apprenant)
                            <button type="button"
                                class="btn btn-sm btn-default border btn-seance-show-action"
                                title="Désactiver le forçage de demande de confirmation"
                                data-url="{{ route('seanceFormations.forcerConfirmation', ['id' => $itemSeanceFormation->id, 'forcer' => 0]) }}">
                                <i class="fas fa-ban text-muted mr-1"></i>Désactiver forçage
                            </button>
                        @else
                            <button type="button"
                                class="btn btn-sm btn-default border btn-seance-show-action"
                                title="Forcer la demande de confirmation aux apprenants"
                                data-url="{{ route('seanceFormations.forcerConfirmation', ['id' => $itemSeanceFormation->id, 'forcer' => 1]) }}">
                                <i class="fas fa-bullhorn text-muted mr-1"></i>Forcer confirmation apprenant
                            </button>
                        @endif
                    @endif
                </div>

                <div>
                    @if(!$itemSeanceFormation->est_cloturee)
                        <button type="button"
                            class="btn btn-sm btn-outline-secondary btn-seance-show-action"
                            data-confirm="Clôturer la séance ? Les apprenants ayant confirmé seront validés présents et les autres marqués absents."
                            data-url="{{ route('seanceFormations.cloturer', ['id' => $itemSeanceFormation->id]) }}">
                            <i class="fas fa-lock text-muted mr-1"></i>Clôturer la séance
                        </button>
                    @else
                        <button type="button"
                            class="btn btn-sm btn-outline-secondary btn-seance-show-action"
                            data-confirm="Réouvrir cette séance pour permettre la reprise de l'appel ?"
                            data-url="{{ route('seanceFormations.reouvrir', ['id' => $itemSeanceFormation->id]) }}">
                            <i class="fas fa-lock-open text-muted mr-1"></i>Réouvrir la séance
                        </button>
                    @endif
                </div>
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
        const showUrl = @json(route('seanceFormations.show', ['seanceFormation' => $itemSeanceFormation->id]));

        function refreshShowAndList() {
            const sfMgr = window.crudModalManagers && window.crudModalManagers['seanceFormation-crud'];
            const sfTable = sfMgr && (sfMgr.indexUI ? sfMgr.indexUI.tableUI : sfMgr.tableUI);
            if (sfTable && sfTable.loadListAction) {
                sfTable.loadListAction.loadEntities(undefined, {}, true);
            }

            const presenceMgr = window.crudModalManagers && window.crudModalManagers['presence-crud'];
            const presenceTable = presenceMgr && (presenceMgr.indexUI ? presenceMgr.indexUI.tableUI : presenceMgr.tableUI);
            if (presenceTable && presenceTable.loadListAction) {
                presenceTable.loadListAction.loadEntities(undefined, {}, true);
            }

            $.ajax({
                url: showUrl,
                type: 'GET',
                cache: false,
                success: function (html) {
                    const $parsed = $('<div>').html(html);
                    const $nextHeaderCard = $parsed.find('#seanceFormation-show-header-card');
                    const $currentHeaderCard = $('#seanceFormation-crud-show #seanceFormation-show-header-card');
                    if ($nextHeaderCard.length && $currentHeaderCard.length) {
                        $currentHeaderCard.replaceWith($nextHeaderCard);
                    }
                }
            });
        }

        $(document).off('click.pkgabsencesSeanceShow', '.btn-seance-show-action').on('click.pkgabsencesSeanceShow', '.btn-seance-show-action', function (e) {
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
