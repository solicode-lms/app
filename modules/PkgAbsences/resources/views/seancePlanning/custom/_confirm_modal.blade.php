@php
    $formateurPlanningConfirm = Auth::user()?->formateur;
    $planningServiceConfirm = app(\Modules\PkgAbsences\Services\SeancePlanningService::class);
    $nowConfirm = \Carbon\Carbon::now();

    $etatConfirm = $formateurPlanningConfirm
        ? $planningServiceConfirm->getEtatConfirmationCourante((int) $formateurPlanningConfirm->id, $nowConfirm)
        : null;

    $initialPayload = null;
    if ($etatConfirm && !empty($etatConfirm['mode'])) {
        $seancesConfigConfirm = collect(app(\Modules\PkgRealisationTache\Services\SeanceService::class)->getSeances())->keyBy('id');
        $initialPayload = [
            'has_pending' => $etatConfirm['mode'] === 'confirm',
            'needs_creation' => $etatConfirm['mode'] === 'create',
            'mode' => $etatConfirm['mode'],
            'has_emploi_temp' => $etatConfirm['has_emploi_temp'],
            'seance' => $etatConfirm['seance'],
            'plannings' => $etatConfirm['plannings']->map(function ($planning) use ($seancesConfigConfirm, $nowConfirm) {
                $seanceInfo = $seancesConfigConfirm->get($planning->code_seance);
                return [
                    'id' => $planning->id,
                    'groupe_nom' => $planning->groupe?->nom ?? ($planning->groupe?->code ?? ''),
                    'code_seance' => $planning->code_seance,
                    'seance_nom' => $seanceInfo['nom'] ?? $planning->code_seance,
                    'date_seance' => $nowConfirm->format('d/m/Y'),
                ];
            })->values()->all(),
            'groupes' => $etatConfirm['groupes']->map(fn ($g) => [
                'id' => $g->id,
                'code' => $g->code ?? $g->nom,
                'nom' => $g->nom ?? $g->code,
            ])->values()->all(),
        ];
    }
@endphp

@if($formateurPlanningConfirm)
<div class="modal fade" id="seancePlanningConfirmModal" tabindex="-1" role="dialog" aria-labelledby="seancePlanningConfirmModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
        <div class="modal-content border-primary">
            <div class="modal-header bg-primary text-white">
                <h5 class="modal-title" id="seancePlanningConfirmModalLabel">
                    <i class="fas fa-calendar-check mr-2"></i>
                    <span id="planning-modal-title-text">Séance du créneau actuel ({{ $nowConfirm->format('d/m/Y') }})</span>
                </h5>
                <button type="button" class="close text-white" data-dismiss="modal" aria-label="Fermer">
                    <span aria-hidden="true">&times;</span>
                </button>
            </div>
            <div class="modal-body">
                {{-- Mode confirmation : la séance planning existe pour le créneau actuel --}}
                <div id="planning-confirm-section" class="d-none">
                    <p class="mb-3">Confirmez la séance planifiée correspondant au créneau actuel pour ouvrir la feuille de présence :</p>
                    <div class="list-group" id="planning-confirm-list"></div>
                </div>

                {{-- Mode création : aucune séance planning pour le créneau actuel --}}
                <div id="planning-create-section" class="d-none">
                    <div class="alert alert-info py-2 px-3 mb-3">
                        <i class="fas fa-info-circle mr-1"></i>
                        Aucune séance planning n'est enregistrée pour <strong id="planning-create-slot-label"></strong>.
                        <span id="planning-create-emploi-notice" class="d-none d-block mt-1 small">
                            Aucun emploi du temps actif ne couvre cette date : un nouvel emploi du temps (fin au 31/07) sera créé automatiquement avec cette séance uniquement.
                        </span>
                    </div>
                    <div class="form-group mb-3">
                        <label for="planning-create-groupe-id">Groupe concerné par cette séance <span class="text-danger">*</span></label>
                        <select id="planning-create-groupe-id" class="form-control">
                            <option value="">Sélectionnez un groupe</option>
                        </select>
                    </div>
                    <div class="text-right">
                        <button type="button" class="btn btn-success" id="btn-creer-confirmer-planning">
                            <i class="fas fa-plus-circle mr-1"></i> Créer la séance planning et lancer l'appel
                        </button>
                    </div>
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
        const $confirmSection = $('#planning-confirm-section');
        const $confirmList = $('#planning-confirm-list');
        const $createSection = $('#planning-create-section');
        const $createSlotLabel = $('#planning-create-slot-label');
        const $createEmploiNotice = $('#planning-create-emploi-notice');
        const $createGroupeSelect = $('#planning-create-groupe-id');
        const $createBtn = $('#btn-creer-confirmer-planning');
        const $feedback = $('#planning-confirm-feedback');
        const $titleText = $('#planning-modal-title-text');

        const csrfToken = $('meta[name="csrf-token"]').attr('content');
        const checkUrl = @json(route('seancePlannings.aConfirmer'));
        const createConfirmUrl = @json(route('seancePlannings.creerEtConfirmer'));
        const confirmerUrlTemplate = @json(route('seancePlannings.confirmer', ['id' => '__ID__']));
        const isForceShowPage = @json(request()->routeIs('seancePlannings.*', 'presences.*', 'seanceFormations.*'))
            || /\/admin\/PkgAbsences\/(seancePlannings|presences|seanceFormations)(\/|$)/.test(window.location.pathname);
        let currentSessionKey = null;
        const dismissedInPage = {};

        function buildSessionKey(payload) {
            const seance = payload.seance || {};
            const dateIso = seance.date_seance_iso || '';
            const code = seance.code_seance || '';
            return 'pkgabsences_planning_prompt_' + dateIso + '_' + code + '_' + (payload.mode || '');
        }

        function renderPlanningModal(payload, respectDismiss) {
            if (!payload || !payload.mode) {
                return;
            }

            const key = buildSessionKey(payload);
            const isDismissed = isForceShowPage
                ? !!dismissedInPage[key]
                : !!sessionStorage.getItem(key);

            if (respectDismiss && isDismissed) {
                return;
            }
            currentSessionKey = key;

            $feedback.addClass('d-none').removeClass('alert-success alert-danger').empty();
            const seance = payload.seance || {};
            const dateLabel = seance.date_seance || '';

            if (payload.mode === 'confirm' && Array.isArray(payload.plannings) && payload.plannings.length > 0) {
                $titleText.text('Séance planifiée à confirmer (' + dateLabel + ')');
                $createSection.addClass('d-none');
                $confirmSection.removeClass('d-none');
                $confirmList.empty();

                payload.plannings.forEach(function (planning) {
                    const confirmUrl = confirmerUrlTemplate.replace('__ID__', planning.id);
                    const $item = $('<div>', {
                        class: 'list-group-item d-flex justify-content-between align-items-center',
                        id: 'planning-confirm-row-' + planning.id
                    });
                    const $info = $('<div>')
                        .append($('<span>', { class: 'badge badge-info mr-2', text: planning.code_seance }))
                        .append($('<strong>', { text: planning.groupe_nom || '' }))
                        .append($('<div>', { class: 'text-muted small', text: planning.seance_nom || planning.code_seance }));
                    const $btn = $('<button>', {
                        type: 'button',
                        class: 'btn btn-sm btn-success btn-confirmer-planning',
                        'data-url': confirmUrl,
                        'data-id': planning.id
                    }).html('<i class="fas fa-play mr-1"></i> Confirmer et lancer l\'appel');

                    $item.append($info, $btn);
                    $confirmList.append($item);
                });

                if (!$modal.hasClass('show')) {
                    $modal.modal('show');
                }
                return;
            }

            if (payload.mode === 'create') {
                $titleText.text('Nouvelle séance planning à créer (' + dateLabel + ')');
                $confirmSection.addClass('d-none');
                $createSection.removeClass('d-none');

                const slotText = (seance.jour_semaine_label || '') + ' — ' + (seance.seance_nom || seance.code_seance || '');
                $createSlotLabel.text(slotText);
                $createEmploiNotice.toggleClass('d-none', !!payload.has_emploi_temp);

                $createGroupeSelect.empty().append($('<option>', { value: '', text: 'Sélectionnez un groupe' }));
                const groupes = Array.isArray(payload.groupes) ? payload.groupes : [];
                groupes.forEach(function (g) {
                    $createGroupeSelect.append($('<option>', {
                        value: g.id,
                        text: (g.code ? g.code + ' — ' : '') + (g.nom || '')
                    }));
                });
                if (groupes.length === 1) {
                    $createGroupeSelect.val(String(groupes[0].id));
                }

                $createBtn.prop('disabled', groupes.length === 0)
                    .removeClass('btn-outline-success')
                    .addClass('btn-success')
                    .html('<i class="fas fa-plus-circle mr-1"></i> Créer la séance planning et lancer l\'appel');

                if (groupes.length === 0) {
                    $feedback.removeClass('d-none alert-success').addClass('alert-danger')
                        .text('Aucun groupe n\'est rattaché à votre profil formateur.');
                }

                if (!$modal.hasClass('show')) {
                    $modal.modal('show');
                }
            }
        }

        const initialPayload = @json($initialPayload);
        if (initialPayload) {
            renderPlanningModal(initialPayload, true);
        }

        $modal.on('hidden.bs.modal', function () {
            if (currentSessionKey) {
                dismissedInPage[currentSessionKey] = true;
                sessionStorage.setItem(currentSessionKey, '1');
            }
        });

        $modal.on('click', '.btn-confirmer-planning', function () {
            const $btn = $(this);
            const url = $btn.data('url');
            const id = $btn.data('id');
            $btn.prop('disabled', true);
            $feedback.addClass('d-none').removeClass('alert-success alert-danger').empty();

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

        $createBtn.on('click', function () {
            const groupeId = $createGroupeSelect.val();
            if (!groupeId) {
                $feedback.removeClass('d-none alert-success').addClass('alert-danger')
                    .text('Veuillez sélectionner un groupe.');
                return;
            }

            $createBtn.prop('disabled', true);
            $feedback.addClass('d-none').removeClass('alert-success alert-danger').empty();

            $.ajax({
                url: createConfirmUrl,
                method: 'POST',
                headers: { 'X-CSRF-TOKEN': csrfToken, 'Accept': 'application/json' },
                data: { groupe_id: groupeId },
                success: function (res) {
                    $createBtn.removeClass('btn-success').addClass('btn-outline-success')
                        .html('<i class="fas fa-check mr-1"></i> Créée et lancée');
                    $feedback.removeClass('d-none alert-danger').addClass('alert-success')
                        .text((res && res.message) ? res.message : 'Séance planning créée et lancée.');
                    if (res && res.redirect_url) {
                        const $link = $('<a>', {
                            href: res.redirect_url,
                            class: 'btn btn-sm btn-info ml-2',
                            text: 'Ouvrir la feuille'
                        });
                        $createBtn.after($link);
                    }
                },
                error: function (xhr) {
                    const msg = (xhr.responseJSON && xhr.responseJSON.message)
                        ? xhr.responseJSON.message
                        : 'Erreur lors de la création de la séance planning.';
                    $feedback.removeClass('d-none alert-success').addClass('alert-danger').text(msg);
                    $createBtn.prop('disabled', false);
                }
            });
        });

        // Détection périodique du passage vers la séance suivante (S1 -> S2 -> S3)
        setInterval(function () {
            if ($modal.hasClass('show')) {
                return;
            }
            $.ajax({
                url: checkUrl,
                method: 'GET',
                headers: { 'Accept': 'application/json' },
                success: function (res) {
                    if (res && res.mode) {
                        renderPlanningModal(res, true);
                    }
                }
            });
        }, 120000);
    });
</script>
@endpush
@endif
