@extends('PkgAbsences::seanceFormation._show')

@section('seanceFormation-show')
<div id="seanceFormation-crud-show">
    <div class="card-body">
        <div class="d-flex flex-wrap justify-content-between align-items-center mb-3">
            <div>
                <span class="badge badge-success mr-1">Présents : {{ $statutCounts['PRESENT'] ?? 0 }}</span>
                <span class="badge badge-info mr-1">À vérifier : {{ $statutCounts['A_VERIFIER'] ?? 0 }}</span>
                <span class="badge badge-warning mr-1">En attente : {{ $statutCounts['EN_ATTENTE'] ?? 0 }}</span>
                <span class="badge badge-danger">Absents : {{ $statutCounts['ABSENT'] ?? 0 }}</span>
            </div>
            <div>
                @if(!$itemSeanceFormation->est_cloturee)
                    @if(($statutCounts['A_VERIFIER'] ?? 0) > 0)
                        <button type="button"
                            class="btn btn-sm btn-info mr-1 btn-seance-show-action"
                            data-url="{{ route('seanceFormations.validerConfirmes', ['id' => $itemSeanceFormation->id]) }}">
                            <i class="fas fa-check-double mr-1"></i> Valider tous les "À vérifier"
                        </button>
                    @endif
                    <button type="button"
                        class="btn btn-sm btn-warning btn-seance-show-action"
                        data-url="{{ route('seanceFormations.cloturer', ['id' => $itemSeanceFormation->id]) }}">
                        <i class="fas fa-lock mr-1"></i> Clôturer la séance
                    </button>
                @else
                    <span class="badge badge-secondary p-2">
                        <i class="fas fa-lock mr-1"></i> Séance clôturée
                    </span>
                @endif
            </div>
        </div>

        @if(!$itemSeanceFormation->est_cloturee && !($estSeanceEnCours ?? false))
            @if(!($itemSeanceFormation->forcer_confirmation_apprenant ?? false))
                <div class="alert alert-warning d-flex flex-wrap justify-content-between align-items-center mb-3">
                    <div class="mr-2">
                        <i class="fas fa-exclamation-triangle mr-1"></i>
                        <strong>{{ !empty($estSeancePassee) ? 'Séance déjà passée' : 'Séance hors créneau en cours' }} :</strong>
                        les apprenants ne recevront pas de demande de confirmation de présence, sauf si vous forcez la demande.
                    </div>
                    <button type="button"
                        class="btn btn-sm btn-outline-dark mt-2 mt-md-0 btn-seance-show-action"
                        data-url="{{ route('seanceFormations.forcerConfirmation', ['id' => $itemSeanceFormation->id, 'forcer' => 1]) }}">
                        <i class="fas fa-paper-plane mr-1"></i> Forcer la demande aux apprenants
                    </button>
                </div>
            @else
                <div class="alert alert-info d-flex flex-wrap justify-content-between align-items-center mb-3">
                    <div class="mr-2">
                        <i class="fas fa-paper-plane mr-1"></i>
                        <strong>Demande de confirmation forcée :</strong>
                        les apprenants peuvent confirmer leur présence pour cette séance tant qu'elle reste ouverte.
                    </div>
                    <button type="button"
                        class="btn btn-sm btn-outline-light mt-2 mt-md-0 btn-seance-show-action"
                        data-url="{{ route('seanceFormations.forcerConfirmation', ['id' => $itemSeanceFormation->id, 'forcer' => 0]) }}">
                        <i class="fas fa-ban mr-1"></i> Désactiver le forçage
                    </button>
                </div>
            @endif
        @endif

        <div class="row no-gutters mb-4">
            <div class="show_group col-12 col-md-4 mb-3 px-2">
                <div class="border rounded p-2 h-100">
                    <small class="text-muted d-block">Séance planifiée</small>
                    <strong>{{ $itemSeanceFormation->seancePlanning ?? '—' }}</strong>
                </div>
            </div>
            <div class="show_group col-12 col-md-4 mb-3 px-2">
                <div class="border rounded p-2 h-100">
                    <small class="text-muted d-block">Date de séance</small>
                    <strong>{{ $itemSeanceFormation->date_seance?->format('d/m/Y') ?? '—' }}</strong>
                </div>
            </div>
            <div class="show_group col-12 col-md-4 mb-3 px-2">
                <div class="border rounded p-2 h-100">
                    <small class="text-muted d-block">Formateur</small>
                    <strong>{{ $itemSeanceFormation->formateur ?? '—' }}</strong>
                </div>
            </div>

            <div class="show_group col-12 mb-3 px-2">
                <div class="border rounded p-2 h-100">
                    <small class="text-muted d-block">Remarque</small>
                    @if(!is_null($itemSeanceFormation->remarque) && $itemSeanceFormation->remarque !== '')
                        {!! $itemSeanceFormation->remarque !!}
                    @else
                        <span class="text-muted">—</span>
                    @endif
                </div>
            </div>

            @if(
                (auth()->user()?->can('show-presence') && $itemSeanceFormation->presences->isNotEmpty())
                || auth()->user()?->can('create-presence')
                || (auth()->user()?->can('edit-presence') && $itemSeanceFormation->presences->isNotEmpty())
            )
            <div class="col-12 col-md-12 mb-3 px-2 show-has-many">
                <div class="border rounded p-2 h-100">
                    <small class="text-muted d-block">Feuille de présence</small>
                    <div class="pt-2">
                        @include('PkgAbsences::presence._index', ['isMany' => true, 'edit_has_many' => false, 'contextKey' => 'seanceFormation.show_' . $itemSeanceFormation->id])
                    </div>
                </div>
            </div>
            @endif
        </div>
    </div>
    <div class="card-footer">
        <a href="{{ route('seanceFormations.index') }}" class="btn btn-default form-cancel-button">{{ __('Core::msg.cancel') }}</a>
        @can('edit-seanceFormation')
            @can('update', $itemSeanceFormation)
                <a href="{{ route('seanceFormations.edit', ['seanceFormation' => $itemSeanceFormation->id]) }}" data-id="{{$itemSeanceFormation->id}}" class="btn btn-info ml-2 editEntity">
                    <i class="fas fa-pen-square"></i>
                </a>
            @endcan
        @endcan
    </div>
</div>
<script>
    window.modalTitle   = '{{ __("PkgAbsences::seanceFormation.singular") }} : {{ $itemSeanceFormation }}';
    window.showUIId     = 'seanceFormation-crud-show';
    window.contextState = @json($contextState);
    window.sessionState = @json($sessionState);
    window.viewState    = @json($viewState);

    $(function () {
        $(document).off('click.pkgabsencesShowAction', '.btn-seance-show-action').on('click.pkgabsencesShowAction', '.btn-seance-show-action', function () {
            const $btn = $(this);
            const csrfToken = $('meta[name="csrf-token"]').attr('content');
            $btn.prop('disabled', true);

            $.ajax({
                url: $btn.data('url'),
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' },
                success: function (res) {
                    if (window.toastr && res && res.message) {
                        window.toastr.success(res.message);
                    }
                    window.location.reload();
                },
                error: function (xhr) {
                    const msg = (xhr.responseJSON && xhr.responseJSON.message) ? xhr.responseJSON.message : 'Erreur lors de l’action.';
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
