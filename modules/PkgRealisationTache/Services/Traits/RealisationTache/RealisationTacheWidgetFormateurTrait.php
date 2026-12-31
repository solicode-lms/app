<?php

namespace Modules\PkgRealisationTache\Services\Traits\RealisationTache;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Modules\Core\App\Exceptions\BlException;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgNotification\Enums\NotificationType;
use Modules\PkgNotification\Services\NotificationService;
use Modules\PkgRealisationTache\Models\HistoriqueRealisationTache;
use Modules\PkgRealisationTache\Models\RealisationTache;
use Modules\PkgRealisationTache\Models\TacheAffectation;
use Modules\PkgRealisationTache\Services\TacheAffectationService;

/**
 * Trait dédié aux actions Formateur de l'Itération 3 sur RealisationTache :
 * - Mise en pause depuis le widget d'encadrement (PAUSED)
 * - Validation des pairs post-Live Coding (Priorité 1 -> VALIDE_INTERMEDIAIRE)
 * - Passage des pairs en VALIDE_INTERMEDIAIRE sur même Tache et même Groupe (Priorité 2)
 */
trait RealisationTacheWidgetFormateurTrait
{
    /**
     * Passe une tâche en état PAUSED depuis le widget Formateur, journalise et recalcule la progression.
     *
     * @throws AuthorizationException|BlException
     */
    public function mettreEnPauseDepuisWidget(int $realisationTacheId, $user): RealisationTache
    {
        $rt = $this->loadRealisationTacheForAction($realisationTacheId);
        $this->assertUserCanActOnTask($rt, $user, true);

        $currentCode = optional($rt->etatRealisationTache?->workflowTache)->code;
        if ($currentCode === 'PAUSED') {
            return $rt;
        }
        if (in_array($currentCode, ['APPROVED', 'VALIDE_INTERMEDIAIRE'], true)) {
            throw new BlException(__("Impossible de mettre en pause une tâche déjà validée."));
        }

        $etatPaused = $this->resolveEtatByWorkflowCode($rt, 'PAUSED');

        DB::transaction(function () use ($rt, $etatPaused, $user) {
            $this->update($rt->id, [
                'etat_realisation_tache_id' => $etatPaused->id,
            ]);

            HistoriqueRealisationTache::create([
                'realisation_tache_id' => $rt->id,
                'dateModification' => now(),
                'changement' => '[Pause Formateur Widget] Tâche mise en pause depuis le tableau de bord Formateur.',
                'user_id' => $user?->id,
                'isFeedback' => false,
            ]);
        });

        if ($rt->tacheAffectation) {
            app(TacheAffectationService::class)->mettreAjourTacheProgression(
                $rt->tacheAffectation->fresh('realisationTaches.etatRealisationTache.workflowTache')
            );
        }

        $apprenantUserId = $rt->realisationProjet?->apprenant?->user_id;
        if ($apprenantUserId) {
            $tacheTitre = (string) ($rt->tache?->titre ?? __('Tâche'));
            app(NotificationService::class)->notifyLearnerSafe(
                (int) $apprenantUserId,
                __('Tâche mise en pause : :titre', ['titre' => $tacheTitre]),
                __('Votre formateur a mis votre tâche « :titre » en pause.', ['titre' => $tacheTitre]),
                ['lien' => NotificationService::realisationTacheLink((int) $rt->id), 'realisationTache' => (int) $rt->id],
                NotificationType::TACHE_EN_PAUSE->value,
                NotificationService::PRIORITY_NORMAL,
                false,
                "tache_pause:{$rt->id}"
            );
        }

        return $rt->fresh(['etatRealisationTache.workflowTache']);
    }

    /**
     * Passe une tâche en état NOT_VALIDATED (« Non valide ») depuis le widget d'encadrement Formateur
     * lors d'un Live Coding N1 (apprenant non assis avec le présentateur devant l'écran).
     *
     * @throws AuthorizationException|BlException
     */
    public function mettreEnNonValideDepuisWidget(int $realisationTacheId, $user): RealisationTache
    {
        $rt = $this->loadRealisationTacheForAction($realisationTacheId);
        $this->assertUserCanActOnTask($rt, $user, true);

        $currentCode = optional($rt->etatRealisationTache?->workflowTache)->code;
        if ($currentCode === 'NOT_VALIDATED') {
            return $rt;
        }
        if (in_array($currentCode, ['APPROVED', 'VALIDE_INTERMEDIAIRE'], true)) {
            throw new BlException(__("Impossible de mettre en Non valide une tâche déjà validée."));
        }

        $etatNotValidated = $this->resolveEtatByWorkflowCode($rt, 'NOT_VALIDATED');

        DB::transaction(function () use ($rt, $etatNotValidated, $user) {
            $payload = [
                'etat_realisation_tache_id' => $etatNotValidated->id,
            ];
            if ((bool) $rt->is_live_coding) {
                $payload['is_live_coding'] = false;
            }

            $this->update($rt->id, $payload);

            if ($rt->tacheAffectation) {
                $cache = is_array($rt->tacheAffectation->apprenant_live_coding_cache)
                    ? $rt->tacheAffectation->apprenant_live_coding_cache
                    : [];
                if ((int) ($cache['realisation_tache_id'] ?? 0) === (int) $rt->id) {
                    $rt->tacheAffectation->update(['apprenant_live_coding_cache' => null]);
                }
            }

            HistoriqueRealisationTache::create([
                'realisation_tache_id' => $rt->id,
                'dateModification' => now(),
                'changement' => "[Non valide Formateur Widget] Tâche mise en Non valide depuis le tableau de bord Formateur : l'apprenant n'est pas assis avec le présentateur de Live Coding devant l'écran.",
                'user_id' => $user?->id,
                'isFeedback' => false,
            ]);
        });

        if ($rt->tacheAffectation) {
            $freshTa = $rt->tacheAffectation->fresh('realisationTaches.etatRealisationTache.workflowTache', 'affectationProjet');
            if ($freshTa) {
                app(TacheAffectationService::class)->mettreAjourTacheProgression($freshTa);
                app(\Modules\PkgStatistiques\Services\StatVersionResolver::class)->bumpForModel($freshTa);
            }
        }

        TacheAffectationService::flushWidgetMemoCache();

        return $rt->fresh(['etatRealisationTache.workflowTache']);
    }

    /**
     * Priorité 1 : Passe les pairs soumis/en évaluation d'une TacheAffectation vers VALIDE_INTERMEDIAIRE.
     *
     * @throws AuthorizationException|BlException
     */
    public function validerPairsPostLiveCoding(int $tacheAffectationId, $user): int
    {
        $ta = TacheAffectation::with([
            'affectationProjet.projet',
            'realisationTaches.etatRealisationTache.workflowTache',
            'realisationTaches.realisationProjet.affectationProjet.projet',
        ])->find($tacheAffectationId);

        if (!$ta) {
            throw new BlException(__("Affectation de tâche introuvable."));
        }

        $ownerFormateurId = $ta->affectationProjet?->projet?->formateur_id;
        $this->assertUserCanActOnFormateurScope($ownerFormateurId, $user);

        $siblings = $ta->realisationTaches->filter(function (RealisationTache $rt) {
            $code = optional($rt->etatRealisationTache?->workflowTache)->code;
            return in_array($code, ['TO_APPROVE', 'EN_EVALUATION'], true);
        });

        if ($siblings->isEmpty()) {
            return 0;
        }

        $firstRt = $siblings->first();
        $etatIntermediaire = $this->resolveEtatByWorkflowCode($firstRt, 'VALIDE_INTERMEDIAIRE');
        $updatedCount = 0;

        DB::transaction(function () use ($siblings, $etatIntermediaire, $user, &$updatedCount) {
            foreach ($siblings as $rt) {
                $this->update($rt->id, [
                    'etat_realisation_tache_id' => $etatIntermediaire->id,
                ]);
                HistoriqueRealisationTache::create([
                    'realisation_tache_id' => $rt->id,
                    'dateModification' => now(),
                    'changement' => '[Validation Pairs Post-LC] Passage à VALIDE_INTERMEDIAIRE.',
                    'user_id' => $user?->id,
                    'isFeedback' => false,
                ]);
                $updatedCount++;
            }
        });

        app(TacheAffectationService::class)->mettreAjourTacheProgression(
            $ta->fresh('realisationTaches.etatRealisationTache.workflowTache')
        );

        return $updatedCount;
    }

    /**
     * Priorité 2 : Passe les pairs en attente (TO_APPROVE, EN_EVALUATION) à VALIDE_INTERMEDIAIRE
     * strictement sur la même Tache et le même Groupe.
     *
     * @throws AuthorizationException|BlException
     */
    public function passerPairsEnValideIntermediaire(
        int $tacheId,
        int $groupeId,
        $user,
        string $targetCode = 'VALIDE_INTERMEDIAIRE'
    ): int {
        if (!in_array($targetCode, ['APPROVED', 'VALIDE_INTERMEDIAIRE'], true)) {
            throw new BlException(__("État cible invalide pour les pairs."));
        }
        $this->assertUserCanActOnFormateurScope(null, $user, true);

        $candidates = RealisationTache::query()
            ->with([
                'etatRealisationTache.workflowTache',
                'realisationProjet.affectationProjet.projet',
                'tacheAffectation',
            ])
            ->where('tache_id', $tacheId)
            ->whereHas('realisationProjet.affectationProjet', fn ($q) => $q->where('groupe_id', $groupeId))
            ->whereHas('etatRealisationTache.workflowTache', fn ($q) => $q->whereIn('code', ['TO_APPROVE', 'EN_EVALUATION']))
            ->get();

        if ($candidates->isEmpty()) {
            return 0;
        }

        $isAdmin = $user->hasRole('root');
        if (!$isAdmin) {
            $userFormateurId = $user->formateur?->id;
            foreach ($candidates as $rt) {
                $ownerId = $rt->realisationProjet?->affectationProjet?->projet?->formateur_id;
                if (!$ownerId || (int) $ownerId !== (int) $userFormateurId) {
                    throw new AuthorizationException(__("Vous n'êtes pas autorisé à valider les pairs de ce groupe."));
                }
            }
        }

        $etatIntermediaire = $this->resolveEtatByWorkflowCode($candidates->first(), $targetCode);
        $updatedCount = 0;
        $tacheAffectations = [];

        DB::transaction(function () use ($candidates, $etatIntermediaire, $targetCode, $user, &$updatedCount, &$tacheAffectations) {
            foreach ($candidates as $rt) {
                $this->update($rt->id, [
                    'etat_realisation_tache_id' => $etatIntermediaire->id,
                ]);
                HistoriqueRealisationTache::create([
                    'realisation_tache_id' => $rt->id,
                    'dateModification' => now(),
                    'changement' => '[Validation Masse] Passage à ' . $targetCode . ' (même tâche & groupe).',
                    'user_id' => $user?->id,
                    'isFeedback' => false,
                ]);
                if ($rt->tacheAffectation) {
                    $tacheAffectations[$rt->tacheAffectation->id] = $rt->tacheAffectation;
                }
                $updatedCount++;
            }
        });

        $taService = app(TacheAffectationService::class);
        foreach ($tacheAffectations as $ta) {
            $taService->mettreAjourTacheProgression(
                $ta->fresh('realisationTaches.etatRealisationTache.workflowTache')
            );
        }

        return $updatedCount;
    }

    /**
     * Valide une tâche depuis la file d'évaluation (APPROVED ou VALIDE_INTERMEDIAIRE)
     * et passe éventuellement les pairs en attente (même Tache et Groupe) à VALIDE_INTERMEDIAIRE.
     *
     * @throws AuthorizationException|BlException
     */
    public function validerTacheDepuisWidget(
        int $realisationTacheId,
        $user,
        string $targetCode = 'APPROVED',
        bool $avecPairs = false,
        string $pairsTargetCode = 'VALIDE_INTERMEDIAIRE'
    ): array {
        if (!in_array($targetCode, ['APPROVED', 'VALIDE_INTERMEDIAIRE'], true)) {
            throw new BlException(__("État cible de validation invalide."));
        }

        $rt = $this->loadRealisationTacheForAction($realisationTacheId);
        $this->assertUserCanActOnTask($rt, $user, true);

        $etatCible = $this->resolveEtatByWorkflowCode($rt, $targetCode);
        DB::transaction(function () use ($rt, $etatCible, $targetCode, $user) {
            $this->update($rt->id, [
                'etat_realisation_tache_id' => $etatCible->id,
            ]);
            HistoriqueRealisationTache::create([
                'realisation_tache_id' => $rt->id,
                'dateModification' => now(),
                'changement' => '[Validation Widget] Passage à ' . $targetCode . '.',
                'user_id' => $user?->id,
                'isFeedback' => false,
            ]);
        });

        $pairsUpdated = 0;
        if ($avecPairs && $rt->tache_id && $rt->realisationProjet?->affectationProjet?->groupe_id) {
            $pairsUpdated = $this->passerPairsEnValideIntermediaire(
                (int) $rt->tache_id,
                (int) $rt->realisationProjet->affectationProjet->groupe_id,
                $user,
                $pairsTargetCode
            );
        } elseif ($rt->tacheAffectation) {
            app(TacheAffectationService::class)->mettreAjourTacheProgression(
                $rt->tacheAffectation->fresh('realisationTaches.etatRealisationTache.workflowTache')
            );
        }

        return [
            'workflow_code' => $targetCode,
            'pairs_updated' => $pairsUpdated,
        ];
    }

    /**
     * Autorise une tâche en cours à rester active en parallèle sans déclencher l'alerte « Grands problèmes » (W-03).
     *
     * @throws AuthorizationException|BlException
     */
    public function autoriserTacheEnParallele(int $realisationTacheId, $user): RealisationTache
    {
        if (!\Illuminate\Support\Facades\Schema::hasColumn('realisation_taches', 'is_parallel_allowed')) {
            throw new BlException(__("La colonne is_parallel_allowed n'est pas encore migrée (exécutez php artisan migrate)."));
        }

        $rt = $this->loadRealisationTacheForAction($realisationTacheId);
        $this->assertUserCanActOnTask($rt, $user, true);

        if ((bool) ($rt->is_parallel_allowed ?? false)) {
            return $rt;
        }

        DB::transaction(function () use ($rt, $user) {
            $rt->forceFill(['is_parallel_allowed' => true])->save();

            HistoriqueRealisationTache::create([
                'realisation_tache_id' => $rt->id,
                'dateModification' => now(),
                'changement' => '[Autorisation Formateur Widget] Tâche autorisée en parallèle par le formateur.',
                'user_id' => $user?->id,
                'isFeedback' => false,
            ]);
        });

        return $rt->fresh(['etatRealisationTache.workflowTache']);
    }

    /**
     * Passe une tâche en état NOT_VALIDATED (« Non valide ») depuis le widget d'encadrement Formateur
     * lors d'un Live Coding N1 (apprenant non assis avec le présentateur devant l'écran).
     *
     * @throws AuthorizationException|BlException
     */
    public function mettreEnNonValideDepuisWidget(int $realisationTacheId, $user): RealisationTache
    {
        $rt = $this->loadRealisationTacheForAction($realisationTacheId);
        $this->assertUserCanActOnTask($rt, $user, true);

        $currentCode = optional($rt->etatRealisationTache?->workflowTache)->code;
        if ($currentCode === 'NOT_VALIDATED') {
            return $rt;
        }
        if (in_array($currentCode, ['APPROVED', 'VALIDE_INTERMEDIAIRE'], true)) {
            throw new BlException(__("Impossible de mettre en Non valide une tâche déjà validée."));
        }

        $etatNotValidated = $this->resolveEtatByWorkflowCode($rt, 'NOT_VALIDATED');

        DB::transaction(function () use ($rt, $etatNotValidated, $user) {
            $payload = [
                'etat_realisation_tache_id' => $etatNotValidated->id,
            ];
            if ((bool) $rt->is_live_coding) {
                $payload['is_live_coding'] = false;
            }

            $this->update($rt->id, $payload);

            if ($rt->tacheAffectation) {
                $cache = is_array($rt->tacheAffectation->apprenant_live_coding_cache)
                    ? $rt->tacheAffectation->apprenant_live_coding_cache
                    : [];
                if ((int) ($cache['realisation_tache_id'] ?? 0) === (int) $rt->id) {
                    $rt->tacheAffectation->update(['apprenant_live_coding_cache' => null]);
                }
            }

            HistoriqueRealisationTache::create([
                'realisation_tache_id' => $rt->id,
                'dateModification' => now(),
                'changement' => "[Non valide Formateur Widget] Tâche mise en Non valide depuis le tableau de bord Formateur : l'apprenant n'est pas assis avec le présentateur de Live Coding devant l'écran.",
                'user_id' => $user?->id,
                'isFeedback' => false,
            ]);
        });

        if ($rt->tacheAffectation) {
            $freshTa = $rt->tacheAffectation->fresh('realisationTaches.etatRealisationTache.workflowTache', 'affectationProjet');
            if ($freshTa) {
                app(TacheAffectationService::class)->mettreAjourTacheProgression($freshTa);
                app(\Modules\PkgStatistiques\Services\StatVersionResolver::class)->bumpForModel($freshTa);
            }
        }

        TacheAffectationService::flushWidgetMemoCache();

        return $rt->fresh(['etatRealisationTache.workflowTache']);
    }

    /**
     * Vérifie que l'utilisateur est admin/root ou formateur propriétaire du périmètre.
     *
     * @throws AuthorizationException
     */
    protected function assertUserCanActOnFormateurScope(?int $ownerFormateurId, $user, bool $allowGlobalCheckOnly = false): void
    {
        if (!$user) {
            throw new AuthorizationException(__("Authentification requise."));
        }
        if ($user->hasRole('root')) {
            return;
        }

        if (!$user->can('edit-realisationTache') || !$user->can('edit-etatRealisationTache')) {
            throw new AuthorizationException(__("Vous n'êtes pas autorisé à effectuer cette action."));
        }

        $scope = app(\Modules\PkgWidgets\Services\WidgetActionAuthorizer::class)->resolveDataScope($user);
        if ($scope['mode'] === 'apprenant') {
            throw new AuthorizationException(__("Vous n'êtes pas autorisé à effectuer cette action."));
        }

        if ($scope['mode'] === 'formateur') {
            if (!$scope['formateur_id']) {
                throw new AuthorizationException(__("Vous n'êtes pas autorisé à effectuer cette action."));
            }
            if ($allowGlobalCheckOnly || !$ownerFormateurId || (int) $scope['formateur_id'] === (int) $ownerFormateurId) {
                return;
            }
            throw new AuthorizationException(__("Vous n'êtes pas autorisé à effectuer cette action."));
        }
    }
}
