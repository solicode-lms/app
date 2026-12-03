@php
    $apprenantStartup = Auth::user()?->apprenant;
    $presenceServiceStartup = app(\Modules\PkgAbsences\Services\PresenceService::class);
    if ($apprenantStartup) {
        app(\Modules\PkgAbsences\Services\SeanceFormationService::class)
            ->synchroniserSeancesAutomatiques(null, (int) $apprenantStartup->id);
    }
    $pendingPresenceStartup = $apprenantStartup
        ? $presenceServiceStartup->getPresenceAConfirmerPourApprenant((int) $apprenantStartup->id)
        : null;
    $pendingPayloadStartup = $pendingPresenceStartup
        ? $presenceServiceStartup->formatPresencePourModale($pendingPresenceStartup)
        : null;
@endphp

<div class="modal fade" id="presenceStartupModal" tabindex="-1" role="dialog" aria-labelledby="presenceStartupModalLabel" aria-hidden="true" data-backdrop="static" data-keyboard="false">
    <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content border-info">
            <div class="modal-header bg-info text-white">
                <h5 class="modal-title" id="presenceStartupModalLabel">
                    <i class="fas fa-user-check mr-2"></i> Confirmation de présence
                </h5>
            </div>
            <div class="modal-body">
                <p class="mb-3">Veuillez confirmer votre présence pour la séance de formation en cours :</p>
                <div class="card bg-light mb-2">
                    <div class="card-body py-2 px-3">
                        <div class="d-flex justify-content-between mb-1">
                            <span class="text-muted">Date :</span>
                            <strong id="presence-modal-date">{{ $pendingPayloadStartup['date_seance'] ?? '' }}</strong>
                        </div>
                        <div class="d-flex justify-content-between mb-1">
                            <span class="text-muted">Séance :</span>
                            <strong id="presence-modal-seance">{{ $pendingPayloadStartup['seance_nom'] ?? '' }}</strong>
                        </div>
                        <div class="d-flex justify-content-between mb-1">
                            <span class="text-muted">Groupe :</span>
                            <strong id="presence-modal-groupe">{{ $pendingPayloadStartup['groupe_nom'] ?? '' }}</strong>
                        </div>
                        <div class="d-flex justify-content-between">
                            <span class="text-muted">Formateur :</span>
                            <strong id="presence-modal-formateur">{{ $pendingPayloadStartup['formateur_nom'] ?? '' }}</strong>
                        </div>
                    </div>
                </div>
                <div id="presence-modal-error" class="alert alert-danger d-none mt-2 mb-0"></div>
            </div>
            <div class="modal-footer justify-content-between">
                <span class="text-muted small">
                    <i class="fas fa-info-circle mr-1"></i> Obligatoire à chaque séance (S1, S2, S3)
                </span>
                <button type="button" class="btn btn-success" id="btn-confirmer-ma-presence" data-presence-id="{{ $pendingPayloadStartup['id'] ?? '' }}">
                    <i class="fas fa-check mr-1"></i> Confirmer ma présence
                </button>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
    $(function () {
        const $modal = $('#presenceStartupModal');
        const $btn = $('#btn-confirmer-ma-presence');
        const $err = $('#presence-modal-error');
        const checkUrl = @json(route('presences.checkActive'));
        const confirmUrl = @json(route('presences.confirmerMaPresence'));
        const csrfToken = $('meta[name="csrf-token"]').attr('content');

        function afficherModalePresence(data) {
            if (!data || !data.id) {
                return;
            }
            $('#presence-modal-date').text(data.date_seance || '');
            $('#presence-modal-seance').text(data.seance_nom || data.code_seance || '');
            $('#presence-modal-groupe').text(data.groupe_nom || '');
            $('#presence-modal-formateur').text(data.formateur_nom || '');
            $btn.data('presence-id', data.id).attr('data-presence-id', data.id).prop('disabled', false);
            $err.addClass('d-none').text('');
            if (!$modal.hasClass('show')) {
                $modal.modal('show');
            }
        }

        @if($pendingPayloadStartup)
            afficherModalePresence(@json($pendingPayloadStartup));
        @endif

        $btn.on('click', function () {
            const presenceId = $btn.data('presence-id');
            if (!presenceId) {
                return;
            }
            $btn.prop('disabled', true);
            $err.addClass('d-none').text('');

            $.ajax({
                url: confirmUrl,
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' },
                data: { presence_id: presenceId },
                success: function (res) {
                    $modal.modal('hide');
                    if (window.toastr && res && res.message) {
                        window.toastr.success(res.message);
                    }
                },
                error: function (xhr) {
                    const msg = (xhr.responseJSON && xhr.responseJSON.message)
                        ? xhr.responseJSON.message
                        : 'Erreur lors de la confirmation de présence.';
                    $err.removeClass('d-none').text(msg);
                    $btn.prop('disabled', false);
                }
            });
        });

        // Vérification périodique pour détecter les nouvelles séances (S1 -> S2 -> S3) sans rechargement
        setInterval(function () {
            if ($modal.hasClass('show')) {
                return;
            }
            $.ajax({
                url: checkUrl,
                method: 'GET',
                headers: { 'Accept': 'application/json' },
                success: function (res) {
                    if (res && res.has_pending && res.presence) {
                        afficherModalePresence(res.presence);
                    }
                }
            });
        }, 120000);
    });
</script>
@endpush
