<?php

namespace Modules\PkgRealisationTache\Services\Traits\RealisationTache;

use Carbon\Carbon;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Modules\Core\App\Exceptions\BlException;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgRealisationProjets\Models\AffectationProjet;
use Modules\PkgRealisationTache\Models\EtatRealisationTache;
use Modules\PkgRealisationTache\Models\HistoriqueRealisationTache;
use Modules\PkgRealisationTache\Models\RealisationTache;
use Modules\PkgRealisationTache\Models\TacheAffectation;
use Modules\PkgRealisationTache\Services\TacheAffectationService;

/**
 * Trait dédié aux actions de pilotage W-03..W-06 sur RealisationTache :
 * - Demande volontaire d'aide BESOIN_AIDE & reprise libre vers IN_PROGRESS (Apprenant)
 * - Clôture explicite d'accompagnement par le Formateur (marquerAccompagnementTraite)
 * - Reprise directe ABSENT -> IN_PROGRESS
 * - Mise en évaluation TO_APPROVE -> EN_EVALUATION
 * - Validation du Live Coding collectif & propagation VALIDE_INTERMEDIAIRE + timer blocage par TacheAffectation
 */
trait RealisationTacheWidgetPilotageTrait
{
    public const HISTORIQUE_TAG_DEMANDE_APPRENANT = '[Demande Apprenant]';
    public const HISTORIQUE_TAG_AUTO_POST_LC = '[Auto post-Validation Live Coding]';
    public const HISTORIQUE_TAG_ACCOMPAGNEMENT_TRAITE = '[Accompagnement Traité]';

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
        if (in_array($currentCode, ['BESOIN_AIDE', 'EN_REMEDIATION'], true)) {
            $this->synchroniserRemediationApresUpdate($rt);
            return $rt;
        }
        if (in_array($currentCode, ['APPROVED', 'VALIDE_INTERMEDIAIRE'], true)) {
            throw new BlException(__("Impossible de demander de l'aide sur une tâche déjà validée."));
        }

        $etatBesoinAide = $this->resolveEtatByWorkflowCode($rt, 'BESOIN_AIDE');
        $this->update($rt->id, ['etat_realisation_tache_id' => $etatBesoinAide->id]);

        HistoriqueRealisationTache::create([
            'realisation_tache_id' => $rt->id,
            'dateModification' => now(),
            'changement' => self::HISTORIQUE_TAG_DEMANDE_APPRENANT . " Demande d'aide (Besoin d'aide) depuis le tableau de bord.",
            'user_id' => $user?->id,
            'isFeedback' => false,
        ]);

        return $rt->fresh(['etatRealisationTache.workflowTache']);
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
        if (!in_array($currentCode, ['BESOIN_AIDE', 'EN_REMEDIATION'], true)) {
            throw new BlException(__("Cette tâche n'est pas à l'état Besoin d'aide."));
        }

        $etatInProgress = $this->resolveEtatByWorkflowCode($rt, 'IN_PROGRESS');
        $this->update($rt->id, ['etat_realisation_tache_id' => $etatInProgress->id]);

        return $rt->fresh(['etatRealisationTache.workflowTache']);
    }

    /**
     * Clôture explicitement le suivi d'accompagnement par le Formateur (`est_traite = true`, `traite_le = now()`),
     * sans écraser l'état courant de la tâche.
     *
     * @throws AuthorizationException|BlException
     */
    public function marquerAccompagnementTraite(int $realisationTacheId, $user): array
    {
        $rt = $this->loadRealisationTacheForAction($realisationTacheId);
        $this->assertUserCanActOnTask($rt, $user, true);

        $now = now();
        $table = $this->getSuiviAccompagnementTable();

        if ($table) {
            $hasEstTraite = Schema::hasColumn($table, 'est_traite');
            $hasTraiteLe = Schema::hasColumn($table, 'traite_le');

            $update = [
                'est_resolu' => 1,
                'updated_at' => $now,
            ];
            if ($hasEstTraite) {
                $update['est_traite'] = 1;
            }
            if ($hasTraiteLe) {
                $update['traite_le'] = $now;
            }

            $exists = DB::table($table)->where('realisation_tache_id', $rt->id)->exists();
            if ($exists) {
                DB::table($table)
                    ->where('realisation_tache_id', $rt->id)
                    ->update($update);
            } else {
                $formateurId = $rt->realisationProjet?->affectationProjet?->projet?->formateur_id
                    ?? $rt->etatRealisationTache?->formateur_id
                    ?? $user?->formateur?->id
                    ?? 1;

                $insert = [
                    'realisation_tache_id' => $rt->id,
                    'formateur_id' => $formateurId,
                    'type_remediation' => 'INDIVIDUELLE',
                    'diagnostic' => "Accompagnement traité par le formateur",
                    'est_resolu' => 1,
                    'reference' => 'SUIVI_' . $rt->id . '_' . date('Ymd') . '_' . uniqid(),
                    'created_at' => $now,
                    'updated_at' => $now,
                ];
                if ($hasEstTraite) {
                    $insert['est_traite'] = 1;
                }
                if ($hasTraiteLe) {
                    $insert['traite_le'] = $now;
                }

                DB::table($table)->insert($insert);
            }
        }

        HistoriqueRealisationTache::create([
            'realisation_tache_id' => $rt->id,
            'dateModification' => $now,
            'changement' => self::HISTORIQUE_TAG_ACCOMPAGNEMENT_TRAITE . " Accompagnement marqué comme traité par le formateur.",
            'user_id' => $user?->id,
            'isFeedback' => false,
        ]);

        return [
            'realisation_tache' => $rt->fresh(['etatRealisationTache.workflowTache']),
            'est_traite' => true,
            'traite_le' => $now->toDateTimeString(),
        ];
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
        if ($currentCode !== 'ABSENT') {
            throw new BlException(__("Cette tâche n'est pas à l'état ABSENT."));
        }

        $etatInProgress = $this->resolveEtatByWorkflowCode($rt, 'IN_PROGRESS');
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
        if ($currentCode === 'EN_EVALUATION') {
            return $rt;
        }

        $etatEnEval = $this->resolveEtatByWorkflowCode($rt, 'EN_EVALUATION');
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

        $etatApproved = $this->resolveEtatByWorkflowCode($rt, 'APPROVED');
        $etatIntermediaire = $this->resolveEtatByWorkflowCode($rt, 'VALIDE_INTERMEDIAIRE');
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
                if (in_array($code, ['TO_APPROVE', 'EN_EVALUATION', 'READY_FOR_LIVE_CODING', 'IN_LIVE_CODING'], true)) {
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
        $etatsEligiblesAuto = ['IN_PROGRESS', 'PAUSED', 'REVISION_NECESSAIRE'];
        $hasTaDateCol = Schema::hasColumn('tache_affectations', 'date_fin_live_coding_collectif');
        $handledAffectationIds = [];

        if ($hasTaDateCol) {
            $taQuery = TacheAffectation::query()
                ->with(['affectationProjet.projet'])
                ->whereNotNull('date_fin_live_coding_collectif');

            if ($formateurId !== null) {
                $taQuery->whereHas('affectationProjet.projet', fn ($q) => $q->where('formateur_id', $formateurId));
            }

            foreach ($taQuery->get() as $ta) {
                $affectation = $ta->affectationProjet;
                if ($affectation) {
                    $handledAffectationIds[] = $affectation->id;
                }

                $seuilMinutes = (int) ($affectation?->seuil_blocage_minutes ?? 30);
                $declenchement = Carbon::parse($ta->date_fin_live_coding_collectif)->addMinutes($seuilMinutes);

                if (now()->lt($declenchement)) {
                    continue;
                }

                $tachesStagnantes = RealisationTache::query()
                    ->with(['etatRealisationTache.workflowTache', 'tache', 'realisationProjet.affectationProjet.projet'])
                    ->where('tache_affectation_id', $ta->id)
                    ->whereHas('etatRealisationTache.workflowTache', fn ($q) => $q->whereIn('code', $etatsEligiblesAuto))
                    ->get();

                $promotedCount += $this->promouvoirTachesStagnantesPostLiveCoding($tachesStagnantes, $seuilMinutes);
            }
        }

        // Fallback sécurisé si seule AffectationProjet.date_fin_live_coding_collectif est renseignée (aucune TA marquée)
        $affQuery = AffectationProjet::query()
            ->with(['projet'])
            ->whereNotNull('date_fin_live_coding_collectif');

        if (!empty($handledAffectationIds)) {
            $affQuery->whereNotIn('id', $handledAffectationIds);
        }
        if ($formateurId !== null) {
            $affQuery->whereHas('projet', fn ($q) => $q->where('formateur_id', $formateurId));
        }

        foreach ($affQuery->get() as $affectation) {
            $seuilMinutes = (int) ($affectation->seuil_blocage_minutes ?? 30);
            $declenchement = Carbon::parse($affectation->date_fin_live_coding_collectif)->addMinutes($seuilMinutes);

            if (now()->lt($declenchement)) {
                continue;
            }

            $tachesStagnantes = RealisationTache::query()
                ->with(['etatRealisationTache.workflowTache', 'tache', 'realisationProjet.affectationProjet.projet'])
                ->whereHas('realisationProjet', fn ($q) => $q->where('affectation_projet_id', $affectation->id))
                ->whereHas('tache', fn ($q) => $q->where('is_live_coding_task', true))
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
            $etatBesoinAide = $this->resolveEtatByWorkflowCode($rt, 'BESOIN_AIDE');
            $rt->forceFill(['etat_realisation_tache_id' => $etatBesoinAide->id])->saveQuietly();
            $this->synchroniserRemediationApresUpdate($rt);

            HistoriqueRealisationTache::create([
                'realisation_tache_id' => $rt->id,
                'dateModification' => now(),
                'changement' => self::HISTORIQUE_TAG_AUTO_POST_LC . " Délai de {$seuilMinutes} min dépassé après validation Live Coding.",
                'user_id' => null,
                'isFeedback' => false,
            ]);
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
            throw new BlException(__("État workflow « :code » introuvable.", ['code' => $workflowCode]));
        }

        return $etat;
    }

    protected function assertUserCanActOnTask(RealisationTache $rt, $user, bool $formateurOnly): void
    {
        if (!$user) {
            throw new AuthorizationException(__("Authentification requise."));
        }

        if ($user->hasAnyRole([Role::ADMIN_ROLE, 'root'])) {
            return;
        }

        $isFormateur = $user->hasAnyRole([Role::FORMATEUR_ROLE, Role::ADMIN_FORMATEUR_ROLE, Role::EVALUATEUR_ROLE]);
        if ($isFormateur) {
            $ownerFormateurId = $rt->realisationProjet?->affectationProjet?->projet?->formateur_id;
            if (!$ownerFormateurId || $user->formateur?->id === $ownerFormateurId || $user->hasRole(Role::EVALUATEUR_ROLE)) {
                return;
            }
        }

        if (!$formateurOnly && $user->hasRole(Role::APPRENANT_ROLE)) {
            $ownerUserId = $rt->realisationProjet?->apprenant?->user_id;
            if ($ownerUserId && (int) $ownerUserId === (int) $user->id) {
                return;
            }
        }

        throw new AuthorizationException(__("Vous n'êtes pas autorisé à effectuer cette action sur cette tâche."));
    }
}
