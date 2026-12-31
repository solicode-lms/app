<?php

namespace Modules\PkgRealisationTache\Services\Traits\RealisationTache;

use Carbon\Carbon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Modules\Core\App\Exceptions\BlException;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgNotification\Enums\NotificationType;
use Modules\PkgNotification\Services\NotificationService;
use Modules\PkgRealisationTache\App\Enums\WorkflowTacheEnum;
use Modules\PkgRealisationTache\Models\EtatRealisationTache;
use Modules\PkgRealisationTache\Models\HistoriqueRealisationTache;
use Modules\PkgRealisationTache\Models\RealisationTache;
use Modules\PkgRealisationTache\Models\TacheAffectation;
use Modules\PkgRealisationTache\Services\TacheAffectationService;

/**
 * Trait dédié aux actions de pilotage W-03..W-06 sur RealisationTache :
 * - Demande volontaire d'aide BESOIN_AIDE & reprise libre vers IN_PROGRESS (Apprenant)
 * - Reprise directe ABSENT -> IN_PROGRESS
 * - Mise en évaluation TO_APPROVE -> EN_EVALUATION
 * - Validation du Live Coding collectif & propagation VALIDE_INTERMEDIAIRE + timer blocage par TacheAffectation
 */
trait RealisationTacheWidgetPilotageTrait
{
    public const HISTORIQUE_TAG_DEMANDE_APPRENANT = '[Demande Apprenant]';
    public const HISTORIQUE_TAG_AUTO_POST_LC = '[Auto post-Validation Live Coding]';

    /**
     * Transitionne une tâche vers BESOIN_AIDE suite à une demande volontaire d'aide.
     *
     * @throws AuthorizationException|BlException
     */
    public function demanderAideRemediation(int $realisationTacheId, $user): RealisationTache
    {
        $rt = $this->loadRealisationTacheForAction($realisationTacheId);
        $this->assertUserCanActOnTask($rt, $user, false);

        $currentCode = optional($rt->etatRealisationTache?->workflowTache)->code;
        if ($currentCode === WorkflowTacheEnum::BESOIN_AIDE->value) {
            $this->synchroniserRemediationApresUpdate($rt);
            return $rt;
        }
        if (in_array($currentCode, WorkflowTacheEnum::validatedValues(), true)) {
            throw new BlException(__("Impossible de demander de l'aide sur une tâche déjà validée."));
        }

        $etatBesoinAide = $this->resolveEtatByWorkflowCode($rt, WorkflowTacheEnum::BESOIN_AIDE->value);
        $this->update($rt->id, ['etat_realisation_tache_id' => $etatBesoinAide->id]);

        HistoriqueRealisationTache::create([
            'realisation_tache_id' => $rt->id,
            'dateModification' => now(),
            'changement' => self::HISTORIQUE_TAG_DEMANDE_APPRENANT . " Demande d'aide (Besoin d'aide) depuis le tableau de bord.",
            'user_id' => $user?->id,
            'isFeedback' => false,
        ]);

        $freshRt = $rt->fresh(['etatRealisationTache.workflowTache']) ?? $rt;
        $this->synchroniserRemediationApresUpdate(
            $freshRt,
            __('Demande d’aide volontaire déclenchée par l’apprenant depuis son tableau de bord.')
        );

        return $freshRt;
    }

    /**
     * Permet à l'apprenant (ou au formateur) de reprendre une tâche BESOIN_AIDE vers IN_PROGRESS
     * tout en conservant le suivi formateur ouvert (`est_traite = false`).
     *
     * @throws AuthorizationException|BlException
     */
    public function reprendreDepuisBesoinAide(int $realisationTacheId, $user): RealisationTache
    {
        $rt = $this->loadRealisationTacheForAction($realisationTacheId);
        $this->assertUserCanActOnTask($rt, $user, false);

        $currentCode = optional($rt->etatRealisationTache?->workflowTache)->code;
        if ($currentCode !== WorkflowTacheEnum::BESOIN_AIDE->value) {
            throw new BlException(__("Cette tâche n'est pas à l'état Besoin d'aide."));
        }

        $etatInProgress = $this->resolveEtatByWorkflowCode($rt, WorkflowTacheEnum::IN_PROGRESS->value);
        $this->update($rt->id, ['etat_realisation_tache_id' => $etatInProgress->id]);

        return $rt->fresh(['etatRealisationTache.workflowTache']);
    }

    /**
     * Permet à l'apprenant (ou au formateur) de reprendre directement une tâche marquée ABSENT vers IN_PROGRESS.
     *
     * @throws AuthorizationException|BlException
     */
    public function reprendreDepuisAbsent(int $realisationTacheId, $user): RealisationTache
    {
        $rt = $this->loadRealisationTacheForAction($realisationTacheId);
        $this->assertUserCanActOnTask($rt, $user, false);

        $currentCode = optional($rt->etatRealisationTache?->workflowTache)->code;
        if ($currentCode !== WorkflowTacheEnum::ABSENT->value) {
            throw new BlException(__("Cette tâche n'est pas à l'état ABSENT."));
        }

        $etatInProgress = $this->resolveEtatByWorkflowCode($rt, WorkflowTacheEnum::IN_PROGRESS->value);
        $this->update($rt->id, ['etat_realisation_tache_id' => $etatInProgress->id]);

        return $rt->fresh(['etatRealisationTache.workflowTache']);
    }

    /**
     * Passe une tâche soumise (TO_APPROVE) en cours d'évaluation (EN_EVALUATION) par le formateur/évaluateur.
     *
     * @throws AuthorizationException|BlException
     */
    public function passerEnEvaluation(int $realisationTacheId, $user): RealisationTache
    {
        $rt = $this->loadRealisationTacheForAction($realisationTacheId);
        $this->assertUserCanActOnTask($rt, $user, true);

        $currentCode = optional($rt->etatRealisationTache?->workflowTache)->code;
        if ($currentCode === WorkflowTacheEnum::EN_EVALUATION->value) {
            return $rt;
        }

        $etatEnEval = $this->resolveEtatByWorkflowCode($rt, WorkflowTacheEnum::EN_EVALUATION->value);
        $this->update($rt->id, ['etat_realisation_tache_id' => $etatEnEval->id]);

        return $rt->fresh(['etatRealisationTache.workflowTache']);
    }

    /**
     * Valide la tâche de l'apprenant choisi pour le Live Coding, passe les pairs soumis
     * de la même TacheAffectation en VALIDE_INTERMEDIAIRE et démarre le timer collectif sur la TacheAffectation.
     *
     * @throws AuthorizationException|BlException
     */
    public function validerLiveCodingTutoriel(int $realisationTacheId, $user): array
    {
        $rt = $this->loadRealisationTacheForAction($realisationTacheId);
        $this->assertUserCanActOnTask($rt, $user, true);

        $ta = $rt->tacheAffectation;
        if (!$ta) {
            throw new BlException(__("Aucune affectation de tâche associée pour ce Live Coding."));
        }

        $etatApproved = $this->resolveEtatByWorkflowCode($rt, WorkflowTacheEnum::APPROVED->value);
        $etatIntermediaire = $this->resolveEtatByWorkflowCode($rt, WorkflowTacheEnum::VALIDE_INTERMEDIAIRE->value);
        $now = now();
        $validesIntermediaires = 0;

        DB::transaction(function () use ($rt, $ta, $etatApproved, $etatIntermediaire, $now, &$validesIntermediaires) {
            $this->update($rt->id, [
                'etat_realisation_tache_id' => $etatApproved->id,
                'is_live_coding' => true,
                'dateFin' => $rt->dateFin ?? $now,
            ]);

            $siblings = RealisationTache::query()
                ->with(['etatRealisationTache.workflowTache'])
                ->where('tache_affectation_id', $ta->id)
                ->where('id', '!=', $rt->id)
                ->get();

            foreach ($siblings as $sibling) {
                $code = optional($sibling->etatRealisationTache?->workflowTache)->code;
                if (in_array($code, [
                    WorkflowTacheEnum::TO_APPROVE->value,
                    WorkflowTacheEnum::EN_EVALUATION->value,
                    WorkflowTacheEnum::READY_FOR_LIVE_CODING->value,
                    WorkflowTacheEnum::IN_LIVE_CODING->value,
                    WorkflowTacheEnum::A_VALIDER_LIVE_CODING->value,
                ], true)) {
                    $this->update($sibling->id, [
                        'etat_realisation_tache_id' => $etatIntermediaire->id,
                    ]);
                    $validesIntermediaires++;
                }
            }

            if (Schema::hasColumn('tache_affectations', 'date_fin_live_coding_collectif')) {
                $ta->update([
                    'date_fin_live_coding_collectif' => $now,
                ]);
            }

            if ($ta->affectationProjet) {
                $ta->affectationProjet->update([
                    'date_fin_live_coding_collectif' => $now,
                ]);
            }
        });

        app(TacheAffectationService::class)->mettreAjourTacheProgression($ta->fresh('realisationTaches.etatRealisationTache.workflowTache'));

        return [
            'realisation_tache' => $rt->fresh(['etatRealisationTache.workflowTache']),
            'valides_intermediaires_count' => $validesIntermediaires,
            'date_fin_live_coding_collectif' => $now->toDateTimeString(),
        ];
    }

    /**
     * Promeut vers BESOIN_AIDE les tâches actives (IN_PROGRESS, PAUSED, REVISION_NECESSAIRE) de la TacheAffectation
     * ayant dépassé le délai post-Validation Live Coding, sans toucher aux tâches TODO ni aux autres étapes.
     */
    public function synchroniserRemediationPostLiveCoding(?int $formateurId = null): int
    {
        $promotedCount = 0;
        $etatsEligiblesAuto = [
            WorkflowTacheEnum::IN_PROGRESS->value,
            WorkflowTacheEnum::PAUSED->value,
            WorkflowTacheEnum::REVISION_NECESSAIRE->value,
        ];

        if (!Schema::hasColumn('tache_affectations', 'date_fin_live_coding_collectif')) {
            return 0;
        }

        $taQuery = TacheAffectation::query()
            ->with(['affectationProjet.projet'])
            ->whereNotNull('date_fin_live_coding_collectif');

        if ($formateurId !== null) {
            $taQuery->whereHas('affectationProjet.projet', fn ($q) => $q->where('formateur_id', $formateurId));
        }

        $suiviTable = $this->getSuiviAccompagnementTable();
        $alreadyTrackedRtIds = $suiviTable
            ? DB::table($suiviTable)->distinct()->pluck('realisation_tache_id')->map(static fn ($id): int => (int) $id)->all()
            : [];

        foreach ($taQuery->get() as $ta) {
            $affectation = $ta->affectationProjet;
            $seuilMinutes = (int) ($affectation?->seuil_blocage_minutes ?? 30);
            $declenchement = Carbon::parse($ta->date_fin_live_coding_collectif)->addMinutes($seuilMinutes);

            if (now()->lt($declenchement)) {
                continue;
            }

            // Ne jamais ré-écraser une tâche déjà prise en charge ou clôturée par le formateur (`suivi_accompagnements` existant)
            $tachesStagnantes = RealisationTache::query()
                ->with(['etatRealisationTache.workflowTache', 'tache', 'realisationProjet.affectationProjet.projet'])
                ->where('tache_affectation_id', $ta->id)
                ->when(!empty($alreadyTrackedRtIds), fn ($q) => $q->whereNotIn('id', $alreadyTrackedRtIds))
                ->whereHas('etatRealisationTache.workflowTache', fn ($q) => $q->whereIn('code', $etatsEligiblesAuto))
                ->get();

            $promotedCount += $this->promouvoirTachesStagnantesPostLiveCoding($tachesStagnantes, $seuilMinutes);
        }

        return $promotedCount;
    }

    protected function promouvoirTachesStagnantesPostLiveCoding($tachesStagnantes, int $seuilMinutes): int
    {
        $count = 0;

        foreach ($tachesStagnantes as $rt) {
            $etatBesoinAide = $this->resolveEtatByWorkflowCode($rt, WorkflowTacheEnum::BESOIN_AIDE->value);
            $rt->forceFill(['etat_realisation_tache_id' => $etatBesoinAide->id])->saveQuietly();
            $cause = __('Dépassement du délai de :min min après validation du Live Coding collectif sans passage à l’étape suivante.', ['min' => $seuilMinutes]);
            $this->synchroniserRemediationApresUpdate($rt, $cause);

            HistoriqueRealisationTache::create([
                'realisation_tache_id' => $rt->id,
                'dateModification' => now(),
                'changement' => self::HISTORIQUE_TAG_AUTO_POST_LC . " Délai de {$seuilMinutes} min dépassé après validation Live Coding.",
                'user_id' => null,
                'isFeedback' => false,
            ]);

            $rt->loadMissing(['tache:id,titre', 'realisationProjet.apprenant:id,user_id']);
            $apprenantUserId = $rt->realisationProjet?->apprenant?->user_id;
            if ($apprenantUserId) {
                $tacheTitre = (string) ($rt->tache?->titre ?? __('Tâche'));
                app(NotificationService::class)->notifyLearnerSafe(
                    (int) $apprenantUserId,
                    __("Besoin d'aide ouvert : :titre", ['titre' => $tacheTitre]),
                    __('Délai post-Live Coding (:min min) dépassé sur « :titre ». Un accompagnement formateur a été ouvert.', [
                        'min' => $seuilMinutes,
                        'titre' => $tacheTitre,
                    ]),
                    ['lien' => NotificationService::realisationTacheLink((int) $rt->id), 'realisationTache' => (int) $rt->id],
                    NotificationType::ACCOMPAGNEMENT_TRAITE->value,
                    NotificationService::PRIORITY_HIGH,
                    true,
                    "post_lc_besoin_aide:{$rt->id}"
                );
            }
            $count++;
        }

        return $count;
    }

    protected function loadRealisationTacheForAction(int $id): RealisationTache
    {
        $rt = RealisationTache::with([
            'etatRealisationTache.workflowTache',
            'tache',
            'tacheAffectation.affectationProjet.projet',
            'realisationProjet.apprenant',
            'realisationProjet.affectationProjet.projet',
        ])->find($id);

        if (!$rt) {
            throw new BlException(__("Réalisation de tâche introuvable."));
        }

        return $rt;
    }

    protected function resolveEtatByWorkflowCode(RealisationTache $rt, string $workflowCode): EtatRealisationTache
    {
        $formateurId = $rt->realisationProjet?->affectationProjet?->projet?->formateur_id
            ?? $rt->etatRealisationTache?->formateur_id;

        $etat = EtatRealisationTache::query()
            ->whereHas('workflowTache', fn ($q) => $q->where('code', $workflowCode))
            ->when($formateurId, fn ($q) => $q->where('formateur_id', $formateurId))
            ->first();

        if (!$etat) {
            $etat = EtatRealisationTache::query()
                ->whereHas('workflowTache', fn ($q) => $q->where('code', $workflowCode))
                ->first();
        }

        if (!$etat) {
            $wk = \Modules\PkgRealisationTache\Models\WorkflowTache::query()->where('code', $workflowCode)->first();
            if ($wk) {
                if ($formateurId) {
                    $etat = EtatRealisationTache::firstOrCreate([
                        'workflow_tache_id' => $wk->id,
                        'formateur_id' => (int) $formateurId,
                    ], [
                        'ordre' => $wk->ordre ?? 99,
                        'nom' => $wk->titre,
                        'description' => $wk->description,
                        'is_editable_only_by_formateur' => (bool) ($wk->is_editable_only_by_formateur ?? false),
                        'sys_color_id' => $wk->sys_color_id,
                        'reference' => 'ETAT-' . $wk->code . '-F' . (int) $formateurId,
                    ]);
                } else {
                    $etat = EtatRealisationTache::create([
                        'workflow_tache_id' => $wk->id,
                        'ordre' => $wk->ordre ?? 99,
                        'nom' => $wk->titre,
                        'description' => $wk->description,
                        'is_editable_only_by_formateur' => (bool) ($wk->is_editable_only_by_formateur ?? false),
                        'sys_color_id' => $wk->sys_color_id,
                        'reference' => 'ETAT-' . $wk->code . '-' . uniqid(),
                    ]);
                }
            }
        }

        if (!$etat) {
            throw new BlException(__("État workflow « :code » introuvable.", ['code' => $workflowCode]));
        }

        return $etat;
    }

    protected function assertUserCanActOnTask(RealisationTache $rt, $user, bool $formateurOnly, array $requiredPermissions = []): void
    {
        if (!$user) {
            throw new AuthorizationException(__("Authentification requise."));
        }

        if ($user->hasRole('root')) {
            return;
        }

        $scope = app(\Modules\PkgWidgets\Services\WidgetActionAuthorizer::class)->resolveDataScope($user);

        if ($formateurOnly) {
            if ($scope['mode'] === 'apprenant') {
                throw new AuthorizationException(__("Vous n'êtes pas autorisé à effectuer cette action sur cette tâche."));
            }

            $permsToCheck = !empty($requiredPermissions) ? $requiredPermissions : ['edit-realisationTache'];
            foreach ($permsToCheck as $perm) {
                if (!$user->can($perm)) {
                    throw new AuthorizationException(__("Permission CRUD requise : :perm.", ['perm' => $perm]));
                }
            }

            if (empty($requiredPermissions) && !$user->can('edit-etatRealisationTache') && !$user->can('edit-tacheAffectation') && !$user->can('edit-suiviAccompagnement')) {
                throw new AuthorizationException(__("Permission CRUD d'encadrement requise pour cette action."));
            }

            if ($scope['mode'] === 'formateur') {
                $ownerFormateurId = $rt->realisationProjet?->affectationProjet?->projet?->formateur_id;
                if (!$scope['formateur_id'] || ($ownerFormateurId && (int) $scope['formateur_id'] !== (int) $ownerFormateurId)) {
                    throw new AuthorizationException(__("Vous n'êtes pas autorisé à effectuer cette action sur cette tâche."));
                }
            }

            return;
        }

        if (!$user->can('edit-realisationTache')) {
            throw new AuthorizationException(__("Permission CRUD requise : edit-realisationTache."));
        }

        if ($scope['mode'] === 'apprenant') {
            $ownerUserId = $rt->realisationProjet?->apprenant?->user_id;
            if ($ownerUserId && (int) $ownerUserId === (int) $user->id) {
                return;
            }

            throw new AuthorizationException(__("Vous n'êtes pas autorisé à effectuer cette action sur cette tâche."));
        }

        if ($scope['mode'] === 'formateur') {
            $ownerFormateurId = $rt->realisationProjet?->affectationProjet?->projet?->formateur_id;
            if (!$scope['formateur_id'] || ($ownerFormateurId && (int) $scope['formateur_id'] !== (int) $ownerFormateurId)) {
                throw new AuthorizationException(__("Vous n'êtes pas autorisé à effectuer cette action sur cette tâche."));
            }
        }
    }
}
