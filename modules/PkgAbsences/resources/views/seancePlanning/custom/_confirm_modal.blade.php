@php
    $formateurPlanningConfirm = Auth::user()?->formateur;
    $planningServiceConfirm = app(\Modules\PkgAbsences\Services\SeancePlanningService::class);
    $seancesConfigConfirm = collect(app(\Modules\PkgRealisationTache\Services\SeanceService::class)->getSeances())->keyBy('id');
    $nowConfirm = \Carbon\Carbon::now();

    $planningsEnAttente = $formateurPlanningConfirm
        ? $planningServiceConfirm->getPlanningsAConfirmerPourFormateur((int) $formateurPlanningConfirm->id, $nowConfirm)
        : collect();
@endphp

@if($planningsEnAttente->isNotEmpty())
<div class="modal fade" id="seancePlanningConfirmModal" tabindex="-1" role="dialog" aria-labelledby="seancePlanningConfirmModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
        <div class="modal-content border-primary">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title" id="seancePlanningConfirmModalLabel">
                    <i class="fas fa-calendar-check mr-2"></i> Séance(s) planifiée(s) à lancer ({{ $nowConfirm->format('d/m/Y') }})
                </h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Fermer">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                <p class="mb-3">Des séances prévues dans votre emploi du temps correspondent au créneau actuel. Confirmez leur lancement pour ouvrir la feuille de présence :</p>
                <div class="list-group" id="planning-confirm-list">
                    @foreach($planningsEnAttente as $planning)
                        @php
                            $seanceInfo = $seancesConfigConfirm->get($planning->code_seance);
                        @endphp
                        <div class="list-group-item d-flex justify-content-between align-items-center" id="planning-confirm-row-{{ $planning->id }}">
                            <div>
                                <span class="badge badge-info mr-2">{{ $planning->code_seance }}</span>
                                <strong>{{ $planning->groupe?->nom ?? $planning->groupe?->code }}</strong>
                                <div class="text-muted small">{{ $seanceInfo['nom'] ?? $planning->code_seance }}</div>
                            </div>
                            <button type="button"
                                class="btn btn-sm btn-success btn-confirmer-planning"
                                data-url="{{ route('seancePlannings.confirmer', ['id' => $planning->id]) }}"
                                data-id="{{ $planning->id }}">
                                <i class="fas fa-play mr-1"></i> Confirmer et lancer l'appel
                            </button>
                        </div>
                    @endforeach
                </div>
                <div id="planning-confirm-feedback" class="alert d-none mt-3 mb-0"></div>
            </div>
            <div class="modal-footer">
                <button type="button" class="btn btn-secondary" data-dismiss="modal">Plus tard</button>
            </div>
        </div>
    </div>
</div>

@push('scripts')
<script>
    $(function () {
        const $modal = $('#seancePlanningConfirmModal');
        const $feedback = $('#planning-confirm-feedback');
        const csrfToken = $('meta[name="csrf-token"]').attr('content');
        const sessionKey = 'pkgabsences_planning_prompt_dismissed_' + @json($nowConfirm->format('Y-m-d')) + '_' + @json($planningsEnAttente->pluck('id')->implode('-'));

        if (!sessionStorage.getItem(sessionKey)) {
            $modal.modal('show');
        }

        $modal.on('hidden.bs.modal', function () {
            sessionStorage.setItem(sessionKey, '1');
        });

        $('.btn-confirmer-planning').on('click', function () {
            const $btn = $(this);
            const url = $btn.data('url');
            const id = $btn.data('id');
            $btn.prop('disabled', true);
            $feedback.addClass('d-none').removeClass('alert-success alert-danger').text('');

            $.ajax({
                url: url,
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' },
                success: function (res) {
                    const $row = $('#planning-confirm-row-' + id);
                    $btn.removeClass('btn-success').addClass('btn-outline-success').html('<i class="fas fa-check mr-1"></i> Lancée');
                    if (res && res.redirect_url) {
                        const $link = $('<a>', {
                            href: res.redirect_url,
                            class: 'btn btn-sm btn-info ml-2',
                            text: 'Ouvrir la feuille'
                        });
                        $row.find('div').last().length ? $btn.after($link) : $row.append($link);
                    }
                    $feedback.removeClass('d-none alert-danger').addClass('alert-success')
                        .text((res && res.message) ? res.message : 'Séance lancée.');
                },
                error: function (xhr) {
                    const msg = (xhr.responseJSON && xhr.responseJSON.message)
                        ? xhr.responseJSON.message
                        : 'Erreur lors du lancement de la séance.';
                    $feedback.removeClass('d-none alert-success').addClass('alert-danger').text(msg);
                    $btn.prop('disabled', false);
                }
            });
        });
    });
</script>
@endpush
@endif
