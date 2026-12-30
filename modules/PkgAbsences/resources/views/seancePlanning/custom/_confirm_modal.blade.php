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

    $isForceShowPageConfirm = request()->routeIs('seancePlannings.*', 'presences.*', 'seanceFormations.*');
@endphp

@if($formateurPlanningConfirm)
<script>
window.auiSeancePlanningConfirmModal = window.auiSeancePlanningConfirmModal || function (cfg) {
    const isForceShowPage = Boolean(cfg?.isForceShowPage);
    return {
        open: false,
        payload: null,
        selectedGroupeId: '',
        busyId: null,
        creating: false,
        launchedUrls: {},
        createdRedirectUrl: null,
        feedbackMessage: '',
        feedbackType: 'success',
        currentKey: null,
        dismissedInPage: {},
        _timer: null,
        get titleText() {
            const d = this.payload?.seance?.date_seance || '';
            if (this.payload?.mode === 'confirm') return `Séance planifiée à confirmer (${d})`;
            if (this.payload?.mode === 'create') return `Nouvelle séance planning à créer (${d})`;
            return `Séance du créneau actuel (${d})`;
        },
        get slotLabel() {
            const s = this.payload?.seance || {};
            return `${s.jour_semaine_label || ''} — ${s.seance_nom || s.code_seance || ''}`;
        },
        init() {
            if (cfg?.initial?.mode) {
                this.renderPayload(cfg.initial, true);
            }
            this._timer = window.setInterval(() => {
                if (this.open || !cfg?.checkUrl) return;
                this.verifier();
            }, 120000);
        },
        destroy() {
            if (this._timer) window.clearInterval(this._timer);
        },
        buildKey(payload) {
            const s = payload?.seance || {};
            return `pkgabsences_planning_prompt_${s.date_seance_iso || ''}_${s.code_seance || ''}_${payload?.mode || ''}`;
        },
        renderPayload(payload, respectDismiss) {
            if (!payload || !payload.mode) return;
            const key = this.buildKey(payload);
            const dismissed = isForceShowPage ? Boolean(this.dismissedInPage[key]) : Boolean(window.sessionStorage.getItem(key));
            if (respectDismiss && dismissed) return;

            this.currentKey = key;
            this.payload = payload;
            this.feedbackMessage = '';
            const groupes = Array.isArray(payload.groupes) ? payload.groupes : [];
            if (payload.mode === 'create') {
                this.selectedGroupeId = groupes.length === 1 ? String(groupes[0].id) : '';
                if (groupes.length === 0) {
                    this.feedbackType = 'danger';
                    this.feedbackMessage = "Aucun groupe n'est rattaché à votre profil formateur.";
                }
            }
            this.open = true;
        },
        dismiss() {
            this.open = false;
            if (this.currentKey) {
                this.dismissedInPage[this.currentKey] = true;
                try { window.sessionStorage.setItem(this.currentKey, '1'); } catch (_) {}
            }
        },
        async verifier() {
            try {
                const res = await fetch(cfg.checkUrl, {
                    headers: { 'Accept': 'application/json', 'X-Requested-With': 'XMLHttpRequest' },
                });
                if (!res.ok) return;
                const payload = await res.json();
                if (payload?.mode) this.renderPayload(payload, true);
            } catch (_) {}
        },
        async confirmerPlanning(planning) {
            if (!planning?.id || this.busyId) return;
            this.busyId = planning.id;
            this.feedbackMessage = '';
            const url = cfg.confirmerUrlTemplate.replace('__ID__', planning.id);
            const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            try {
                const res = await fetch(url, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN': csrf,
                    },
                    body: JSON.stringify({}),
                });
                const payload = await res.json().catch(() => ({}));
                if (!res.ok || payload.success === false) {
                    throw new Error(payload.message || 'Erreur lors du lancement de la séance.');
                }
                if (payload.redirect_url) this.launchedUrls[planning.id] = payload.redirect_url;
                this.feedbackType = 'success';
                this.feedbackMessage = payload.message || 'Séance lancée.';
            } catch (err) {
                this.feedbackType = 'danger';
                this.feedbackMessage = err.message || 'Erreur lors du lancement de la séance.';
            } finally {
                this.busyId = null;
            }
        },
        async creerEtConfirmer() {
            if (!this.selectedGroupeId) {
                this.feedbackType = 'danger';
                this.feedbackMessage = 'Veuillez sélectionner un groupe.';
                return;
            }
            this.creating = true;
            this.feedbackMessage = '';
            const csrf = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content') || '';
            try {
                const res = await fetch(cfg.createConfirmUrl, {
                    method: 'POST',
                    headers: {
                        'Content-Type': 'application/json',
                        'Accept': 'application/json',
                        'X-Requested-With': 'XMLHttpRequest',
                        'X-CSRF-TOKEN': csrf,
                    },
                    body: JSON.stringify({ groupe_id: Number(this.selectedGroupeId) }),
                });
                const payload = await res.json().catch(() => ({}));
                if (!res.ok || payload.success === false) {
                    throw new Error(payload.message || 'Erreur lors de la création de la séance planning.');
                }
                if (payload.redirect_url) this.createdRedirectUrl = payload.redirect_url;
                this.feedbackType = 'success';
                this.feedbackMessage = payload.message || 'Séance planning créée et lancée.';
            } catch (err) {
                this.feedbackType = 'danger';
                this.feedbackMessage = err.message || 'Erreur lors de la création de la séance planning.';
            } finally {
                this.creating = false;
            }
        },
    };
};
</script>

<div id="seancePlanningConfirmModal"
     x-data="auiSeancePlanningConfirmModal({
         initial: @js($initialPayload),
         isForceShowPage: @js($isForceShowPageConfirm),
         checkUrl: @js(route('seancePlannings.aConfirmer')),
         createConfirmUrl: @js(route('seancePlannings.creerEtConfirmer')),
         confirmerUrlTemplate: @js(route('seancePlannings.confirmer', ['id' => '__ID__']))
     })"
     x-show="open"
     x-cloak
     class="fixed inset-0 flex items-center justify-center p-4"
     style="display: none; z-index: calc(var(--aui-z-modal-base, 50) + 35); background-color: var(--aui-backdrop);"
     role="dialog"
     aria-modal="true"
     aria-labelledby="seancePlanningConfirmModalLabel">
    <div class="aui-card w-full max-w-2xl overflow-hidden"
         style="background-color: var(--aui-surface); border-color: var(--aui-border-strong); box-shadow: var(--aui-shadow-lg);">
        <div class="flex items-center justify-between px-4 py-3 border-b"
             style="background-color: var(--aui-brand); color: var(--aui-brand-contrast, #ffffff); border-color: var(--aui-border);">
            <h3 id="seancePlanningConfirmModalLabel" class="text-sm font-semibold flex items-center gap-2">
                <i class="fas fa-calendar-check"></i>
                <span id="planning-modal-title-text" x-text="titleText">{{ __('Séance du créneau actuel') }} ({{ $nowConfirm->format('d/m/Y') }})</span>
            </h3>
            <button type="button" class="opacity-80 hover:opacity-100 text-sm" @click="dismiss()" aria-label="{{ __('Fermer') }}">
                <i class="fas fa-times"></i>
            </button>
        </div>

        <div class="p-4 space-y-3">
            <div id="planning-confirm-section" x-show="payload?.mode === 'confirm'" x-cloak class="space-y-2.5">
                <p class="text-sm" style="color: var(--aui-text);">
                    {{ __('Première confirmation de ce créneau dans votre emploi du temps : les séances et feuilles d’absence suivantes se lanceront automatiquement.') }}
                </p>
                <div class="divide-y rounded-lg border overflow-hidden" style="border-color: var(--aui-border);" id="planning-confirm-list">
                    <template x-for="planning in (payload?.plannings || [])" :key="planning.id">
                        <div :id="'planning-confirm-row-' + planning.id"
                             class="flex flex-wrap items-center justify-between gap-2 p-3"
                             style="background-color: var(--aui-surface);">
                            <div>
                                <div class="flex items-center gap-2">
                                    <span class="aui-badge aui-badge-info" x-text="planning.code_seance"></span>
                                    <strong class="text-sm" style="color: var(--aui-text);" x-text="planning.groupe_nom || ''"></strong>
                                </div>
                                <div class="text-xs mt-0.5" style="color: var(--aui-text-muted);" x-text="planning.seance_nom || planning.code_seance"></div>
                            </div>
                            <div class="flex items-center gap-2">
                                <button type="button"
                                        class="aui-btn aui-btn-sm btn-confirmer-planning"
                                        :class="launchedUrls[planning.id] ? 'aui-btn-secondary' : 'aui-btn-success'"
                                        :disabled="busyId === planning.id || Boolean(launchedUrls[planning.id])"
                                        @click="confirmerPlanning(planning)">
                                    <i class="fas" :class="launchedUrls[planning.id] ? 'fa-check' : 'fa-play'"></i>
                                    <span x-text="launchedUrls[planning.id] ? @js(__('Lancée')) : @js(__("Confirmer et lancer l'appel"))"></span>
                                </button>
                                <template x-if="launchedUrls[planning.id]">
                                    <a :href="launchedUrls[planning.id]" class="aui-btn aui-btn-primary aui-btn-sm">
                                        {{ __('Ouvrir la feuille') }}
                                    </a>
                                </template>
                            </div>
                        </div>
                    </template>
                </div>
            </div>

            <div id="planning-create-section" x-show="payload?.mode === 'create'" x-cloak class="space-y-3">
                <div class="aui-alert aui-alert-info text-xs">
                    <i class="fas fa-info-circle mt-0.5 shrink-0"></i>
                    <div>
                        <div>
                            {{ __("Aucune séance planning n'est encore enregistrée pour") }}
                            <strong id="planning-create-slot-label" x-text="slotLabel"></strong>.
                            {{ __('Cette confirmation n’est demandée qu’une seule fois : les semaines suivantes se lanceront automatiquement.') }}
                        </div>
                        <div id="planning-create-emploi-notice" x-show="!payload?.has_emploi_temp" class="mt-1 opacity-90">
                            {{ __('Aucun emploi du temps actif ne couvre cette date : un nouvel emploi du temps (fin au 31/07) sera créé automatiquement avec cette séance uniquement.') }}
                        </div>
                    </div>
                </div>

                <div>
                    <label for="planning-create-groupe-id" class="aui-label">
                        <span>{{ __('Groupe concerné par cette séance') }}</span>
                        <span style="color: var(--aui-status-danger);">*</span>
                    </label>
                    <select id="planning-create-groupe-id" class="aui-select" x-model="selectedGroupeId">
                        <option value="">{{ __('Sélectionnez un groupe') }}</option>
                        <template x-for="g in (payload?.groupes || [])" :key="g.id">
                            <option :value="String(g.id)" x-text="(g.code ? g.code + ' — ' : '') + (g.nom || '')"></option>
                        </template>
                    </select>
                </div>

                <div class="flex flex-wrap items-center justify-end gap-2">
                    <button type="button"
                            id="btn-creer-confirmer-planning"
                            class="aui-btn aui-btn-sm"
                            :class="createdRedirectUrl ? 'aui-btn-secondary' : 'aui-btn-success'"
                            :disabled="creating || (payload?.groupes || []).length === 0 || Boolean(createdRedirectUrl)"
                            @click="creerEtConfirmer()">
                        <i class="fas" :class="createdRedirectUrl ? 'fa-check' : 'fa-plus-circle'"></i>
                        <span x-text="createdRedirectUrl ? @js(__('Créée et lancée')) : @js(__("Créer la séance planning et lancer l'appel"))"></span>
                    </button>
                    <template x-if="createdRedirectUrl">
                        <a :href="createdRedirectUrl" class="aui-btn aui-btn-primary aui-btn-sm">
                            {{ __('Ouvrir la feuille') }}
                        </a>
                    </template>
                </div>
            </div>

            <div id="planning-confirm-feedback"
                 x-show="feedbackMessage"
                 x-cloak
                 class="aui-alert text-xs"
                 :class="feedbackType === 'success' ? 'aui-alert-success' : 'aui-alert-danger'"
                 x-text="feedbackMessage"></div>
        </div>

        <div class="flex justify-end px-4 py-3 border-t" style="border-color: var(--aui-border); background-color: var(--aui-surface-subtle);">
            <button type="button" class="aui-btn aui-btn-secondary aui-btn-sm" @click="dismiss()">{{ __('Plus tard') }}</button>
        </div>
    </div>
</div>

@endif
