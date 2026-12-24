<?php


namespace Modules\PkgRealisationTache\Services;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Carbon;
use Modules\Core\Exceptions\BlException;
use Modules\PkgApprentissage\Models\RealisationCompetence;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgFormation\Services\AnneeFormationService;
use Modules\PkgRealisationTache\Models\EtatRealisationTache;
use Modules\PkgRealisationTache\Models\HistoriqueRealisationTache;
use Modules\PkgRealisationTache\Models\RealisationTache;
use Modules\PkgRealisationTache\Models\TacheAffectation;
use Modules\PkgRealisationTache\Services\Base\BaseTacheAffectationService;
use Modules\PkgRealisationTache\Services\Traits\TacheAffectation\TacheAffectationEncadrementWidgetTrait;

/**
 * Classe TacheAffectationService pour gérer la persistance de l'entité TacheAffectation.
 */
class TacheAffectationService extends BaseTacheAffectationService
{
    use TacheAffectationEncadrementWidgetTrait;
    /**
     * Met à jour le champ `pourcentage_realisation_cache` d’une TacheAffectation,
     * en fonction des tâches réellement réalisées par les apprenants.
     *
     * 🎯 Règle métier :
     * - États considérés comme "réalisés" : TO_APPROVE, APPROVED, READY_FOR_LIVE_CODING, IN_LIVE_CODING, VALIDE_INTERMEDIAIRE
     * - Les tâches en état PAUSED, NOT_VALIDATED ou ABSENT sont exclues du total (dénominateur).
     * - Si aucune tâche active (≠ PAUSED, NOT_VALIDATED, ABSENT) → 0%
     * - Calcul : (nombre de tâches réalisées / total des tâches actives non en pause/absentes) × 100
     *
     * @param TacheAffectation $tacheAffectation L’entité à mettre à jour
     * @return void
     */
    public function mettreAjourTacheProgression(TacheAffectation $tacheAffectation): void
    {
        $realisationTaches = $tacheAffectation->realisationTaches;

        if ($realisationTaches->isEmpty()) {
            $tacheAffectation->update(['pourcentage_realisation_cache' => 0]);
            return;
            /**
     * Met à jour le seuil Live Coding d'une TacheAffectation depuis le widget d'encadrement
     * puis recalcule la progression et lance le Live Coding si le seuil est atteint.
     *
     * @return array<string, mixed>
     */
    public function updateSeuilLiveCodingDepuisWidget(int $tacheAffectationId, int $seuil, $user): array
    {
        if (!$user) {
            throw new AuthorizationException(__('Authentification requise.'));
        }

        if ($seuil < 0 || $seuil > 100) {
            throw new BlException(__('Le seuil Live Coding doit être compris entre 0 et 100 %.'));
        }

        $ta = $this->model->newQuery()
            ->with(['tache', 'affectationProjet.projet', 'realisationTaches.etatRealisationTache.workflowTache'])
            ->find($tacheAffectationId);

        if (!$ta) {
            throw new BlException(__('Affectation de tâche introuvable.'));
        }

        $isAdmin = $user->hasAnyRole([Role::ADMIN_ROLE, 'root']);
        if (!$isAdmin) {
            $isFormateur = $user->hasAnyRole([Role::FORMATEUR_ROLE, Role::ADMIN_FORMATEUR_ROLE, Role::EVALUATEUR_ROLE]);
            $ownerFormateurId = $ta->affectationProjet?->projet?->formateur_id;
            if (!$isFormateur || ($ownerFormateurId && $user->formateur?->id !== $ownerFormateurId && !$user->hasRole(Role::EVALUATEUR_ROLE))) {
                throw new AuthorizationException(__("Vous n'êtes pas autorisé à modifier le seuil Live Coding de cette tâche."));
            }
        }

        if (!$ta->tache?->is_live_coding_task) {
            throw new BlException(__("Cette tâche n'est pas configurée pour le Live Coding."));
        }

        $ta->update(['seuil_live_coding' => $seuil]);
        $ta->setRelation('tache', $ta->tache);

        $this->mettreAjourTacheProgression($ta);
        $this->lancerLiveCodingSiEligible($ta);
        $ta->refresh();

        $isLaunched = $ta->realisationTaches()->where('is_live_coding', true)->exists();
        $selectedApprenant = is_array($ta->apprenant_live_coding_cache)
            ? ($ta->apprenant_live_coding_cache['apprenant'] ?? null)
            : null;

        return [
            'tache_affectation' => $ta,
            'seuil' => $ta->getSeuilLiveCoding(),
            'progression' => (float) ($ta->pourcentage_realisation_cache ?? 0),
            'live_coding_lance' => $isLaunched,
            'selected_apprenant' => $selectedApprenant,
        ];
    }

}

        $etatsExclus = ['PAUSED', 'NOT_VALIDATED', 'ABSENT'];
        $etatCodesRealises = ['TO_APPROVE', 'APPROVED', 'READY_FOR_LIVE_CODING', 'IN_LIVE_CODING', 'VALIDE_INTERMEDIAIRE'];

        // 🔍 Tâches actives (non exclues : apprenants présents et tâches non suspendues)
        $tachesActives = $realisationTaches->filter(function ($tache) use ($etatsExclus) {
            return !in_array(optional($tache->etatRealisationTache?->workflowTache)->code, $etatsExclus);
            /**
     * Met à jour le seuil Live Coding d'une TacheAffectation depuis le widget d'encadrement
     * puis recalcule la progression et lance le Live Coding si le seuil est atteint.
     *
     * @return array<string, mixed>
     */
    public function updateSeuilLiveCodingDepuisWidget(int $tacheAffectationId, int $seuil, $user): array
    {
        if (!$user) {
            throw new AuthorizationException(__('Authentification requise.'));
        }

        if ($seuil < 0 || $seuil > 100) {
            throw new BlException(__('Le seuil Live Coding doit être compris entre 0 et 100 %.'));
        }

        $ta = $this->model->newQuery()
            ->with(['tache', 'affectationProjet.projet', 'realisationTaches.etatRealisationTache.workflowTache'])
            ->find($tacheAffectationId);

        if (!$ta) {
            throw new BlException(__('Affectation de tâche introuvable.'));
        }

        $isAdmin = $user->hasAnyRole([Role::ADMIN_ROLE, 'root']);
        if (!$isAdmin) {
            $isFormateur = $user->hasAnyRole([Role::FORMATEUR_ROLE, Role::ADMIN_FORMATEUR_ROLE, Role::EVALUATEUR_ROLE]);
            $ownerFormateurId = $ta->affectationProjet?->projet?->formateur_id;
            if (!$isFormateur || ($ownerFormateurId && $user->formateur?->id !== $ownerFormateurId && !$user->hasRole(Role::EVALUATEUR_ROLE))) {
                throw new AuthorizationException(__("Vous n'êtes pas autorisé à modifier le seuil Live Coding de cette tâche."));
            }
        }

        if (!$ta->tache?->is_live_coding_task) {
            throw new BlException(__("Cette tâche n'est pas configurée pour le Live Coding."));
        }

        $ta->update(['seuil_live_coding' => $seuil]);
        $ta->setRelation('tache', $ta->tache);

        $this->mettreAjourTacheProgression($ta);
        $this->lancerLiveCodingSiEligible($ta);
        $ta->refresh();

        $isLaunched = $ta->realisationTaches()->where('is_live_coding', true)->exists();
        $selectedApprenant = is_array($ta->apprenant_live_coding_cache)
            ? ($ta->apprenant_live_coding_cache['apprenant'] ?? null)
            : null;

        return [
            'tache_affectation' => $ta,
            'seuil' => $ta->getSeuilLiveCoding(),
            'progression' => (float) ($ta->pourcentage_realisation_cache ?? 0),
            'live_coding_lance' => $isLaunched,
            'selected_apprenant' => $selectedApprenant,
        ];
    }

});

        if ($tachesActives->isEmpty()) {
            $tacheAffectation->update(['pourcentage_realisation_cache' => 0]);
            return;
            /**
     * Met à jour le seuil Live Coding d'une TacheAffectation depuis le widget d'encadrement
     * puis recalcule la progression et lance le Live Coding si le seuil est atteint.
     *
     * @return array<string, mixed>
     */
    public function updateSeuilLiveCodingDepuisWidget(int $tacheAffectationId, int $seuil, $user): array
    {
        if (!$user) {
            throw new AuthorizationException(__('Authentification requise.'));
        }

        if ($seuil < 0 || $seuil > 100) {
            throw new BlException(__('Le seuil Live Coding doit être compris entre 0 et 100 %.'));
        }

        $ta = $this->model->newQuery()
            ->with(['tache', 'affectationProjet.projet', 'realisationTaches.etatRealisationTache.workflowTache'])
            ->find($tacheAffectationId);

        if (!$ta) {
            throw new BlException(__('Affectation de tâche introuvable.'));
        }

        $isAdmin = $user->hasAnyRole([Role::ADMIN_ROLE, 'root']);
        if (!$isAdmin) {
            $isFormateur = $user->hasAnyRole([Role::FORMATEUR_ROLE, Role::ADMIN_FORMATEUR_ROLE, Role::EVALUATEUR_ROLE]);
            $ownerFormateurId = $ta->affectationProjet?->projet?->formateur_id;
            if (!$isFormateur || ($ownerFormateurId && $user->formateur?->id !== $ownerFormateurId && !$user->hasRole(Role::EVALUATEUR_ROLE))) {
                throw new AuthorizationException(__("Vous n'êtes pas autorisé à modifier le seuil Live Coding de cette tâche."));
            }
        }

        if (!$ta->tache?->is_live_coding_task) {
            throw new BlException(__("Cette tâche n'est pas configurée pour le Live Coding."));
        }

        $ta->update(['seuil_live_coding' => $seuil]);
        $ta->setRelation('tache', $ta->tache);

        $this->mettreAjourTacheProgression($ta);
        $this->lancerLiveCodingSiEligible($ta);
        $ta->refresh();

        $isLaunched = $ta->realisationTaches()->where('is_live_coding', true)->exists();
        $selectedApprenant = is_array($ta->apprenant_live_coding_cache)
            ? ($ta->apprenant_live_coding_cache['apprenant'] ?? null)
            : null;

        return [
            'tache_affectation' => $ta,
            'seuil' => $ta->getSeuilLiveCoding(),
            'progression' => (float) ($ta->pourcentage_realisation_cache ?? 0),
            'live_coding_lance' => $isLaunched,
            'selected_apprenant' => $selectedApprenant,
        ];
    }

}

        $realisees = $tachesActives->filter(function ($tache) use ($etatCodesRealises) {
            return in_array(optional($tache->etatRealisationTache?->workflowTache)->code, $etatCodesRealises);
            /**
     * Met à jour le seuil Live Coding d'une TacheAffectation depuis le widget d'encadrement
     * puis recalcule la progression et lance le Live Coding si le seuil est atteint.
     *
     * @return array<string, mixed>
     */
    public function updateSeuilLiveCodingDepuisWidget(int $tacheAffectationId, int $seuil, $user): array
    {
        if (!$user) {
            throw new AuthorizationException(__('Authentification requise.'));
        }

        if ($seuil < 0 || $seuil > 100) {
            throw new BlException(__('Le seuil Live Coding doit être compris entre 0 et 100 %.'));
        }

        $ta = $this->model->newQuery()
            ->with(['tache', 'affectationProjet.projet', 'realisationTaches.etatRealisationTache.workflowTache'])
            ->find($tacheAffectationId);

        if (!$ta) {
            throw new BlException(__('Affectation de tâche introuvable.'));
        }

        $isAdmin = $user->hasAnyRole([Role::ADMIN_ROLE, 'root']);
        if (!$isAdmin) {
            $isFormateur = $user->hasAnyRole([Role::FORMATEUR_ROLE, Role::ADMIN_FORMATEUR_ROLE, Role::EVALUATEUR_ROLE]);
            $ownerFormateurId = $ta->affectationProjet?->projet?->formateur_id;
            if (!$isFormateur || ($ownerFormateurId && $user->formateur?->id !== $ownerFormateurId && !$user->hasRole(Role::EVALUATEUR_ROLE))) {
                throw new AuthorizationException(__("Vous n'êtes pas autorisé à modifier le seuil Live Coding de cette tâche."));
            }
        }

        if (!$ta->tache?->is_live_coding_task) {
            throw new BlException(__("Cette tâche n'est pas configurée pour le Live Coding."));
        }

        $ta->update(['seuil_live_coding' => $seuil]);
        $ta->setRelation('tache', $ta->tache);

        $this->mettreAjourTacheProgression($ta);
        $this->lancerLiveCodingSiEligible($ta);
        $ta->refresh();

        $isLaunched = $ta->realisationTaches()->where('is_live_coding', true)->exists();
        $selectedApprenant = is_array($ta->apprenant_live_coding_cache)
            ? ($ta->apprenant_live_coding_cache['apprenant'] ?? null)
            : null;

        return [
            'tache_affectation' => $ta,
            'seuil' => $ta->getSeuilLiveCoding(),
            'progression' => (float) ($ta->pourcentage_realisation_cache ?? 0),
            'live_coding_lance' => $isLaunched,
            'selected_apprenant' => $selectedApprenant,
        ];
    }

})->count();

        $progression = round(($realisees / $tachesActives->count()) * 100, 2);

        $tacheAffectation->update(['pourcentage_realisation_cache' => $progression]);
        /**
     * Met à jour le seuil Live Coding d'une TacheAffectation depuis le widget d'encadrement
     * puis recalcule la progression et lance le Live Coding si le seuil est atteint.
     *
     * @return array<string, mixed>
     */
    public function updateSeuilLiveCodingDepuisWidget(int $tacheAffectationId, int $seuil, $user): array
    {
        if (!$user) {
            throw new AuthorizationException(__('Authentification requise.'));
        }

        if ($seuil < 0 || $seuil > 100) {
            throw new BlException(__('Le seuil Live Coding doit être compris entre 0 et 100 %.'));
        }

        $ta = $this->model->newQuery()
            ->with(['tache', 'affectationProjet.projet', 'realisationTaches.etatRealisationTache.workflowTache'])
            ->find($tacheAffectationId);

        if (!$ta) {
            throw new BlException(__('Affectation de tâche introuvable.'));
        }

        $isAdmin = $user->hasAnyRole([Role::ADMIN_ROLE, 'root']);
        if (!$isAdmin) {
            $isFormateur = $user->hasAnyRole([Role::FORMATEUR_ROLE, Role::ADMIN_FORMATEUR_ROLE, Role::EVALUATEUR_ROLE]);
            $ownerFormateurId = $ta->affectationProjet?->projet?->formateur_id;
            if (!$isFormateur || ($ownerFormateurId && $user->formateur?->id !== $ownerFormateurId && !$user->hasRole(Role::EVALUATEUR_ROLE))) {
                throw new AuthorizationException(__("Vous n'êtes pas autorisé à modifier le seuil Live Coding de cette tâche."));
            }
        }

        if (!$ta->tache?->is_live_coding_task) {
            throw new BlException(__("Cette tâche n'est pas configurée pour le Live Coding."));
        }

        $ta->update(['seuil_live_coding' => $seuil]);
        $ta->setRelation('tache', $ta->tache);

        $this->mettreAjourTacheProgression($ta);
        $this->lancerLiveCodingSiEligible($ta);
        $ta->refresh();

        $isLaunched = $ta->realisationTaches()->where('is_live_coding', true)->exists();
        $selectedApprenant = is_array($ta->apprenant_live_coding_cache)
            ? ($ta->apprenant_live_coding_cache['apprenant'] ?? null)
            : null;

        return [
            'tache_affectation' => $ta,
            'seuil' => $ta->getSeuilLiveCoding(),
            'progression' => (float) ($ta->pourcentage_realisation_cache ?? 0),
            'live_coding_lance' => $isLaunched,
            'selected_apprenant' => $selectedApprenant,
        ];
    }

}


    public function lancerLiveCodingSiEligible(TacheAffectation $tacheAffectation): void
    {


        // 🚫 Ne rien faire si la tâche n’est pas prévue pour le live coding
        if (!$tacheAffectation->tache?->is_live_coding_task) {
            return;
            /**
     * Met à jour le seuil Live Coding d'une TacheAffectation depuis le widget d'encadrement
     * puis recalcule la progression et lance le Live Coding si le seuil est atteint.
     *
     * @return array<string, mixed>
     */
    public function updateSeuilLiveCodingDepuisWidget(int $tacheAffectationId, int $seuil, $user): array
    {
        if (!$user) {
            throw new AuthorizationException(__('Authentification requise.'));
        }

        if ($seuil < 0 || $seuil > 100) {
            throw new BlException(__('Le seuil Live Coding doit être compris entre 0 et 100 %.'));
        }

        $ta = $this->model->newQuery()
            ->with(['tache', 'affectationProjet.projet', 'realisationTaches.etatRealisationTache.workflowTache'])
            ->find($tacheAffectationId);

        if (!$ta) {
            throw new BlException(__('Affectation de tâche introuvable.'));
        }

        $isAdmin = $user->hasAnyRole([Role::ADMIN_ROLE, 'root']);
        if (!$isAdmin) {
            $isFormateur = $user->hasAnyRole([Role::FORMATEUR_ROLE, Role::ADMIN_FORMATEUR_ROLE, Role::EVALUATEUR_ROLE]);
            $ownerFormateurId = $ta->affectationProjet?->projet?->formateur_id;
            if (!$isFormateur || ($ownerFormateurId && $user->formateur?->id !== $ownerFormateurId && !$user->hasRole(Role::EVALUATEUR_ROLE))) {
                throw new AuthorizationException(__("Vous n'êtes pas autorisé à modifier le seuil Live Coding de cette tâche."));
            }
        }

        if (!$ta->tache?->is_live_coding_task) {
            throw new BlException(__("Cette tâche n'est pas configurée pour le Live Coding."));
        }

        $ta->update(['seuil_live_coding' => $seuil]);
        $ta->setRelation('tache', $ta->tache);

        $this->mettreAjourTacheProgression($ta);
        $this->lancerLiveCodingSiEligible($ta);
        $ta->refresh();

        $isLaunched = $ta->realisationTaches()->where('is_live_coding', true)->exists();
        $selectedApprenant = is_array($ta->apprenant_live_coding_cache)
            ? ($ta->apprenant_live_coding_cache['apprenant'] ?? null)
            : null;

        return [
            'tache_affectation' => $ta,
            'seuil' => $ta->getSeuilLiveCoding(),
            'progression' => (float) ($ta->pourcentage_realisation_cache ?? 0),
            'live_coding_lance' => $isLaunched,
            'selected_apprenant' => $selectedApprenant,
        ];
    }

}


        // ⛔ Ne rien faire si un live coding est déjà en cours pour cette tâche
        if ($tacheAffectation->realisationTaches()->where('is_live_coding', true)->exists()) {
            return;
            /**
     * Met à jour le seuil Live Coding d'une TacheAffectation depuis le widget d'encadrement
     * puis recalcule la progression et lance le Live Coding si le seuil est atteint.
     *
     * @return array<string, mixed>
     */
    public function updateSeuilLiveCodingDepuisWidget(int $tacheAffectationId, int $seuil, $user): array
    {
        if (!$user) {
            throw new AuthorizationException(__('Authentification requise.'));
        }

        if ($seuil < 0 || $seuil > 100) {
            throw new BlException(__('Le seuil Live Coding doit être compris entre 0 et 100 %.'));
        }

        $ta = $this->model->newQuery()
            ->with(['tache', 'affectationProjet.projet', 'realisationTaches.etatRealisationTache.workflowTache'])
            ->find($tacheAffectationId);

        if (!$ta) {
            throw new BlException(__('Affectation de tâche introuvable.'));
        }

        $isAdmin = $user->hasAnyRole([Role::ADMIN_ROLE, 'root']);
        if (!$isAdmin) {
            $isFormateur = $user->hasAnyRole([Role::FORMATEUR_ROLE, Role::ADMIN_FORMATEUR_ROLE, Role::EVALUATEUR_ROLE]);
            $ownerFormateurId = $ta->affectationProjet?->projet?->formateur_id;
            if (!$isFormateur || ($ownerFormateurId && $user->formateur?->id !== $ownerFormateurId && !$user->hasRole(Role::EVALUATEUR_ROLE))) {
                throw new AuthorizationException(__("Vous n'êtes pas autorisé à modifier le seuil Live Coding de cette tâche."));
            }
        }

        if (!$ta->tache?->is_live_coding_task) {
            throw new BlException(__("Cette tâche n'est pas configurée pour le Live Coding."));
        }

        $ta->update(['seuil_live_coding' => $seuil]);
        $ta->setRelation('tache', $ta->tache);

        $this->mettreAjourTacheProgression($ta);
        $this->lancerLiveCodingSiEligible($ta);
        $ta->refresh();

        $isLaunched = $ta->realisationTaches()->where('is_live_coding', true)->exists();
        $selectedApprenant = is_array($ta->apprenant_live_coding_cache)
            ? ($ta->apprenant_live_coding_cache['apprenant'] ?? null)
            : null;

        return [
            'tache_affectation' => $ta,
            'seuil' => $ta->getSeuilLiveCoding(),
            'progression' => (float) ($ta->pourcentage_realisation_cache ?? 0),
            'live_coding_lance' => $isLaunched,
            'selected_apprenant' => $selectedApprenant,
        ];
    }

}



        $seuilRequis = $tacheAffectation->getSeuilLiveCoding();

        if (($tacheAffectation->pourcentage_realisation_cache ?? 0) < $seuilRequis)
            return;

        $codesValides = ['TO_APPROVE', 'APPROVED'];

        $tachesEligibles = $tacheAffectation->realisationTaches()
            ->with([
                'etatRealisationTache.workflowTache',
                'realisationProjet.apprenant',
                'tacheAffectation.affectationProjet.projet.formateur'
            ])
            ->get()
            ->filter(function ($tache) use ($codesValides) {
                return in_array(optional($tache->etatRealisationTache?->workflowTache)->code, $codesValides)
                    && !$tache->is_live_coding
                    && $tache->realisationProjet?->apprenant_id; // sécurité
                /**
     * Met à jour le seuil Live Coding d'une TacheAffectation depuis le widget d'encadrement
     * puis recalcule la progression et lance le Live Coding si le seuil est atteint.
     *
     * @return array<string, mixed>
     */
    public function updateSeuilLiveCodingDepuisWidget(int $tacheAffectationId, int $seuil, $user): array
    {
        if (!$user) {
            throw new AuthorizationException(__('Authentification requise.'));
        }

        if ($seuil < 0 || $seuil > 100) {
            throw new BlException(__('Le seuil Live Coding doit être compris entre 0 et 100 %.'));
        }

        $ta = $this->model->newQuery()
            ->with(['tache', 'affectationProjet.projet', 'realisationTaches.etatRealisationTache.workflowTache'])
            ->find($tacheAffectationId);

        if (!$ta) {
            throw new BlException(__('Affectation de tâche introuvable.'));
        }

        $isAdmin = $user->hasAnyRole([Role::ADMIN_ROLE, 'root']);
        if (!$isAdmin) {
            $isFormateur = $user->hasAnyRole([Role::FORMATEUR_ROLE, Role::ADMIN_FORMATEUR_ROLE, Role::EVALUATEUR_ROLE]);
            $ownerFormateurId = $ta->affectationProjet?->projet?->formateur_id;
            if (!$isFormateur || ($ownerFormateurId && $user->formateur?->id !== $ownerFormateurId && !$user->hasRole(Role::EVALUATEUR_ROLE))) {
                throw new AuthorizationException(__("Vous n'êtes pas autorisé à modifier le seuil Live Coding de cette tâche."));
            }
        }

        if (!$ta->tache?->is_live_coding_task) {
            throw new BlException(__("Cette tâche n'est pas configurée pour le Live Coding."));
        }

        $ta->update(['seuil_live_coding' => $seuil]);
        $ta->setRelation('tache', $ta->tache);

        $this->mettreAjourTacheProgression($ta);
        $this->lancerLiveCodingSiEligible($ta);
        $ta->refresh();

        $isLaunched = $ta->realisationTaches()->where('is_live_coding', true)->exists();
        $selectedApprenant = is_array($ta->apprenant_live_coding_cache)
            ? ($ta->apprenant_live_coding_cache['apprenant'] ?? null)
            : null;

        return [
            'tache_affectation' => $ta,
            'seuil' => $ta->getSeuilLiveCoding(),
            'progression' => (float) ($ta->pourcentage_realisation_cache ?? 0),
            'live_coding_lance' => $isLaunched,
            'selected_apprenant' => $selectedApprenant,
        ];
    }

});

        if ($tachesEligibles->isEmpty())
            return;

        // 📅 Année scolaire en cours
        $anneeDebut = (new AnneeFormationService())
            ->getCurrentAnneeFormation()
                ?->date_debut ?? now()->startOfYear();

        // 🔁 Tri par nombre de live coding faits par apprenant cette année
        $apprenantSelectionne_realisation_tache = $tachesEligibles->sortBy(function ($tache) use ($anneeDebut) {
            $apprenantId = $tache->realisationProjet->apprenant_id;

            return RealisationTache::whereHas('realisationProjet', fn($q) =>
                $q->where('apprenant_id', $apprenantId))
                ->where('is_live_coding', true)
                ->where('updated_at', '>=', $anneeDebut)
                ->count();
            /**
     * Met à jour le seuil Live Coding d'une TacheAffectation depuis le widget d'encadrement
     * puis recalcule la progression et lance le Live Coding si le seuil est atteint.
     *
     * @return array<string, mixed>
     */
    public function updateSeuilLiveCodingDepuisWidget(int $tacheAffectationId, int $seuil, $user): array
    {
        if (!$user) {
            throw new AuthorizationException(__('Authentification requise.'));
        }

        if ($seuil < 0 || $seuil > 100) {
            throw new BlException(__('Le seuil Live Coding doit être compris entre 0 et 100 %.'));
        }

        $ta = $this->model->newQuery()
            ->with(['tache', 'affectationProjet.projet', 'realisationTaches.etatRealisationTache.workflowTache'])
            ->find($tacheAffectationId);

        if (!$ta) {
            throw new BlException(__('Affectation de tâche introuvable.'));
        }

        $isAdmin = $user->hasAnyRole([Role::ADMIN_ROLE, 'root']);
        if (!$isAdmin) {
            $isFormateur = $user->hasAnyRole([Role::FORMATEUR_ROLE, Role::ADMIN_FORMATEUR_ROLE, Role::EVALUATEUR_ROLE]);
            $ownerFormateurId = $ta->affectationProjet?->projet?->formateur_id;
            if (!$isFormateur || ($ownerFormateurId && $user->formateur?->id !== $ownerFormateurId && !$user->hasRole(Role::EVALUATEUR_ROLE))) {
                throw new AuthorizationException(__("Vous n'êtes pas autorisé à modifier le seuil Live Coding de cette tâche."));
            }
        }

        if (!$ta->tache?->is_live_coding_task) {
            throw new BlException(__("Cette tâche n'est pas configurée pour le Live Coding."));
        }

        $ta->update(['seuil_live_coding' => $seuil]);
        $ta->setRelation('tache', $ta->tache);

        $this->mettreAjourTacheProgression($ta);
        $this->lancerLiveCodingSiEligible($ta);
        $ta->refresh();

        $isLaunched = $ta->realisationTaches()->where('is_live_coding', true)->exists();
        $selectedApprenant = is_array($ta->apprenant_live_coding_cache)
            ? ($ta->apprenant_live_coding_cache['apprenant'] ?? null)
            : null;

        return [
            'tache_affectation' => $ta,
            'seuil' => $ta->getSeuilLiveCoding(),
            'progression' => (float) ($ta->pourcentage_realisation_cache ?? 0),
            'live_coding_lance' => $isLaunched,
            'selected_apprenant' => $selectedApprenant,
        ];
    }

})->first();

        if (!$apprenantSelectionne_realisation_tache)
            return;

        // 🎯 Récupérer l’état "IN_LIVE_CODING"
        $formateurId = $tacheAffectation?->affectationProjet
            ?->projet
                ?->formateur_id;

        $etatLiveCoding = EtatRealisationTache::whereHas('workflowTache', fn($q) =>
            $q->where('code', 'READY_FOR_LIVE_CODING'))
            ->where('formateur_id', $formateurId)
            ->first();

        if (!$etatLiveCoding)
            return;

        // ✅ Mettre à jour l’état et is_live_coding
        $apprenantSelectionne_realisation_tache->update([
            'is_live_coding' => true,
            'etat_realisation_tache_id' => $etatLiveCoding->id,
        ]);

        // ✅ Sauvegarder l’apprenant dans le champ JSON
        $tacheAffectation->update([
            'apprenant_live_coding_cache' => [
                'apprenant' => (string) $apprenantSelectionne_realisation_tache->realisationProjet->apprenant,
                'realisation_tache_id' => $apprenantSelectionne_realisation_tache->id,
                'date' => now()->toDateTimeString(),
            ]
        ]);
        /**
     * Met à jour le seuil Live Coding d'une TacheAffectation depuis le widget d'encadrement
     * puis recalcule la progression et lance le Live Coding si le seuil est atteint.
     *
     * @return array<string, mixed>
     */
    public function updateSeuilLiveCodingDepuisWidget(int $tacheAffectationId, int $seuil, $user): array
    {
        if (!$user) {
            throw new AuthorizationException(__('Authentification requise.'));
        }

        if ($seuil < 0 || $seuil > 100) {
            throw new BlException(__('Le seuil Live Coding doit être compris entre 0 et 100 %.'));
        }

        $ta = $this->model->newQuery()
            ->with(['tache', 'affectationProjet.projet', 'realisationTaches.etatRealisationTache.workflowTache'])
            ->find($tacheAffectationId);

        if (!$ta) {
            throw new BlException(__('Affectation de tâche introuvable.'));
        }

        $isAdmin = $user->hasAnyRole([Role::ADMIN_ROLE, 'root']);
        if (!$isAdmin) {
            $isFormateur = $user->hasAnyRole([Role::FORMATEUR_ROLE, Role::ADMIN_FORMATEUR_ROLE, Role::EVALUATEUR_ROLE]);
            $ownerFormateurId = $ta->affectationProjet?->projet?->formateur_id;
            if (!$isFormateur || ($ownerFormateurId && $user->formateur?->id !== $ownerFormateurId && !$user->hasRole(Role::EVALUATEUR_ROLE))) {
                throw new AuthorizationException(__("Vous n'êtes pas autorisé à modifier le seuil Live Coding de cette tâche."));
            }
        }

        if (!$ta->tache?->is_live_coding_task) {
            throw new BlException(__("Cette tâche n'est pas configurée pour le Live Coding."));
        }

        $ta->update(['seuil_live_coding' => $seuil]);
        $ta->setRelation('tache', $ta->tache);

        $this->mettreAjourTacheProgression($ta);
        $this->lancerLiveCodingSiEligible($ta);
        $ta->refresh();

        $isLaunched = $ta->realisationTaches()->where('is_live_coding', true)->exists();
        $selectedApprenant = is_array($ta->apprenant_live_coding_cache)
            ? ($ta->apprenant_live_coding_cache['apprenant'] ?? null)
            : null;

        return [
            'tache_affectation' => $ta,
            'seuil' => $ta->getSeuilLiveCoding(),
            'progression' => (float) ($ta->pourcentage_realisation_cache ?? 0),
            'live_coding_lance' => $isLaunched,
            'selected_apprenant' => $selectedApprenant,
        ];
    }

}


    /**
     * Récupère ou crée une TacheAffectation.
     *
     * @param \Modules\PkgCreationTache\Models\Tache $tache
     * @param \Modules\PkgRealisationProjets\Models\AffectationProjet $affectationProjet
     * @return TacheAffectation
     */
    public function getOrCreateTacheAffectation(\Modules\PkgCreationTache\Models\Tache $tache, \Modules\PkgRealisationProjets\Models\AffectationProjet $affectationProjet): TacheAffectation
    {
        $tacheAffectation = $this->model->where('tache_id', $tache->id)
            ->where('affectation_projet_id', $affectationProjet->id)
            ->first();

        if (!$tacheAffectation) {
            $seuil = $tache->seuil_live_coding ?? $affectationProjet->seuil_live_coding ?? 50;
            $tacheAffectation = $this->create([
                'tache_id' => $tache->id,
                'affectation_projet_id' => $affectationProjet->id,
                'seuil_live_coding' => $seuil,
                'date_debut' => $tache->dateDebut ?? now(),
                'date_fin' => $tache->dateFin ?? now()->addWeek(),
            ]);
            /**
     * Met à jour le seuil Live Coding d'une TacheAffectation depuis le widget d'encadrement
     * puis recalcule la progression et lance le Live Coding si le seuil est atteint.
     *
     * @return array<string, mixed>
     */
    public function updateSeuilLiveCodingDepuisWidget(int $tacheAffectationId, int $seuil, $user): array
    {
        if (!$user) {
            throw new AuthorizationException(__('Authentification requise.'));
        }

        if ($seuil < 0 || $seuil > 100) {
            throw new BlException(__('Le seuil Live Coding doit être compris entre 0 et 100 %.'));
        }

        $ta = $this->model->newQuery()
            ->with(['tache', 'affectationProjet.projet', 'realisationTaches.etatRealisationTache.workflowTache'])
            ->find($tacheAffectationId);

        if (!$ta) {
            throw new BlException(__('Affectation de tâche introuvable.'));
        }

        $isAdmin = $user->hasAnyRole([Role::ADMIN_ROLE, 'root']);
        if (!$isAdmin) {
            $isFormateur = $user->hasAnyRole([Role::FORMATEUR_ROLE, Role::ADMIN_FORMATEUR_ROLE, Role::EVALUATEUR_ROLE]);
            $ownerFormateurId = $ta->affectationProjet?->projet?->formateur_id;
            if (!$isFormateur || ($ownerFormateurId && $user->formateur?->id !== $ownerFormateurId && !$user->hasRole(Role::EVALUATEUR_ROLE))) {
                throw new AuthorizationException(__("Vous n'êtes pas autorisé à modifier le seuil Live Coding de cette tâche."));
            }
        }

        if (!$ta->tache?->is_live_coding_task) {
            throw new BlException(__("Cette tâche n'est pas configurée pour le Live Coding."));
        }

        $ta->update(['seuil_live_coding' => $seuil]);
        $ta->setRelation('tache', $ta->tache);

        $this->mettreAjourTacheProgression($ta);
        $this->lancerLiveCodingSiEligible($ta);
        $ta->refresh();

        $isLaunched = $ta->realisationTaches()->where('is_live_coding', true)->exists();
        $selectedApprenant = is_array($ta->apprenant_live_coding_cache)
            ? ($ta->apprenant_live_coding_cache['apprenant'] ?? null)
            : null;

        return [
            'tache_affectation' => $ta,
            'seuil' => $ta->getSeuilLiveCoding(),
            'progression' => (float) ($ta->pourcentage_realisation_cache ?? 0),
            'live_coding_lance' => $isLaunched,
            'selected_apprenant' => $selectedApprenant,
        ];
    }

}

        return $tacheAffectation;
        /**
     * Met à jour le seuil Live Coding d'une TacheAffectation depuis le widget d'encadrement
     * puis recalcule la progression et lance le Live Coding si le seuil est atteint.
     *
     * @return array<string, mixed>
     */
    public function updateSeuilLiveCodingDepuisWidget(int $tacheAffectationId, int $seuil, $user): array
    {
        if (!$user) {
            throw new AuthorizationException(__('Authentification requise.'));
        }

        if ($seuil < 0 || $seuil > 100) {
            throw new BlException(__('Le seuil Live Coding doit être compris entre 0 et 100 %.'));
        }

        $ta = $this->model->newQuery()
            ->with(['tache', 'affectationProjet.projet', 'realisationTaches.etatRealisationTache.workflowTache'])
            ->find($tacheAffectationId);

        if (!$ta) {
            throw new BlException(__('Affectation de tâche introuvable.'));
        }

        $isAdmin = $user->hasAnyRole([Role::ADMIN_ROLE, 'root']);
        if (!$isAdmin) {
            $isFormateur = $user->hasAnyRole([Role::FORMATEUR_ROLE, Role::ADMIN_FORMATEUR_ROLE, Role::EVALUATEUR_ROLE]);
            $ownerFormateurId = $ta->affectationProjet?->projet?->formateur_id;
            if (!$isFormateur || ($ownerFormateurId && $user->formateur?->id !== $ownerFormateurId && !$user->hasRole(Role::EVALUATEUR_ROLE))) {
                throw new AuthorizationException(__("Vous n'êtes pas autorisé à modifier le seuil Live Coding de cette tâche."));
            }
        }

        if (!$ta->tache?->is_live_coding_task) {
            throw new BlException(__("Cette tâche n'est pas configurée pour le Live Coding."));
        }

        $ta->update(['seuil_live_coding' => $seuil]);
        $ta->setRelation('tache', $ta->tache);

        $this->mettreAjourTacheProgression($ta);
        $this->lancerLiveCodingSiEligible($ta);
        $ta->refresh();

        $isLaunched = $ta->realisationTaches()->where('is_live_coding', true)->exists();
        $selectedApprenant = is_array($ta->apprenant_live_coding_cache)
            ? ($ta->apprenant_live_coding_cache['apprenant'] ?? null)
            : null;

        return [
            'tache_affectation' => $ta,
            'seuil' => $ta->getSeuilLiveCoding(),
            'progression' => (float) ($ta->pourcentage_realisation_cache ?? 0),
            'live_coding_lance' => $isLaunched,
            'selected_apprenant' => $selectedApprenant,
        ];
    }

}

    /**
     * Retourne l'état du Live Coding collectif / tutoriel pour l'encadrement Formateur (Kpi + W-03/W-05).
     * Calcule la progression en excluant PAUSED, NOT_VALIDATED et ABSENT du dénominateur,
     * inclut les tâches en cours d'encadrement même à 0%, et liste les apprenants IN_PROGRESS triés par début.
     */
    public function getLiveCodingTutorielActif(?int $formateurId = null, ?int $apprenantId = null, array $scopeFilters = [], bool $includeRunning = true): array
    {
        $query = $this->model->newQuery()
            ->with([
                'tache.chapitre',
                'affectationProjet.projet.formateur',
                'affectationProjet.groupe',
                'realisationTaches.etatRealisationTache.workflowTache',
                'realisationTaches.realisationProjet.apprenant',
                'realisationTaches.realisationProjet.realisationTaches.etatRealisationTache.workflowTache',
            ])
            ->whereHas('tache', fn ($q) => $q->where('is_live_coding_task', true))
            ->whereHas('affectationProjet.realisationProjets', function ($q) {
                $q->where(function ($sub) {
                    $sub->whereNull('etats_realisation_projet_id')
                        ->orWhereHas('etatsRealisationProjet', fn ($eq) => $eq->where('code', '!=', 'DONE'));
                    /**
     * Met à jour le seuil Live Coding d'une TacheAffectation depuis le widget d'encadrement
     * puis recalcule la progression et lance le Live Coding si le seuil est atteint.
     *
     * @return array<string, mixed>
     */
    public function updateSeuilLiveCodingDepuisWidget(int $tacheAffectationId, int $seuil, $user): array
    {
        if (!$user) {
            throw new AuthorizationException(__('Authentification requise.'));
        }

        if ($seuil < 0 || $seuil > 100) {
            throw new BlException(__('Le seuil Live Coding doit être compris entre 0 et 100 %.'));
        }

        $ta = $this->model->newQuery()
            ->with(['tache', 'affectationProjet.projet', 'realisationTaches.etatRealisationTache.workflowTache'])
            ->find($tacheAffectationId);

        if (!$ta) {
            throw new BlException(__('Affectation de tâche introuvable.'));
        }

        $isAdmin = $user->hasAnyRole([Role::ADMIN_ROLE, 'root']);
        if (!$isAdmin) {
            $isFormateur = $user->hasAnyRole([Role::FORMATEUR_ROLE, Role::ADMIN_FORMATEUR_ROLE, Role::EVALUATEUR_ROLE]);
            $ownerFormateurId = $ta->affectationProjet?->projet?->formateur_id;
            if (!$isFormateur || ($ownerFormateurId && $user->formateur?->id !== $ownerFormateurId && !$user->hasRole(Role::EVALUATEUR_ROLE))) {
                throw new AuthorizationException(__("Vous n'êtes pas autorisé à modifier le seuil Live Coding de cette tâche."));
            }
        }

        if (!$ta->tache?->is_live_coding_task) {
            throw new BlException(__("Cette tâche n'est pas configurée pour le Live Coding."));
        }

        $ta->update(['seuil_live_coding' => $seuil]);
        $ta->setRelation('tache', $ta->tache);

        $this->mettreAjourTacheProgression($ta);
        $this->lancerLiveCodingSiEligible($ta);
        $ta->refresh();

        $isLaunched = $ta->realisationTaches()->where('is_live_coding', true)->exists();
        $selectedApprenant = is_array($ta->apprenant_live_coding_cache)
            ? ($ta->apprenant_live_coding_cache['apprenant'] ?? null)
            : null;

        return [
            'tache_affectation' => $ta,
            'seuil' => $ta->getSeuilLiveCoding(),
            'progression' => (float) ($ta->pourcentage_realisation_cache ?? 0),
            'live_coding_lance' => $isLaunched,
            'selected_apprenant' => $selectedApprenant,
        ];
    }

});
                /**
     * Met à jour le seuil Live Coding d'une TacheAffectation depuis le widget d'encadrement
     * puis recalcule la progression et lance le Live Coding si le seuil est atteint.
     *
     * @return array<string, mixed>
     */
    public function updateSeuilLiveCodingDepuisWidget(int $tacheAffectationId, int $seuil, $user): array
    {
        if (!$user) {
            throw new AuthorizationException(__('Authentification requise.'));
        }

        if ($seuil < 0 || $seuil > 100) {
            throw new BlException(__('Le seuil Live Coding doit être compris entre 0 et 100 %.'));
        }

        $ta = $this->model->newQuery()
            ->with(['tache', 'affectationProjet.projet', 'realisationTaches.etatRealisationTache.workflowTache'])
            ->find($tacheAffectationId);

        if (!$ta) {
            throw new BlException(__('Affectation de tâche introuvable.'));
        }

        $isAdmin = $user->hasAnyRole([Role::ADMIN_ROLE, 'root']);
        if (!$isAdmin) {
            $isFormateur = $user->hasAnyRole([Role::FORMATEUR_ROLE, Role::ADMIN_FORMATEUR_ROLE, Role::EVALUATEUR_ROLE]);
            $ownerFormateurId = $ta->affectationProjet?->projet?->formateur_id;
            if (!$isFormateur || ($ownerFormateurId && $user->formateur?->id !== $ownerFormateurId && !$user->hasRole(Role::EVALUATEUR_ROLE))) {
                throw new AuthorizationException(__("Vous n'êtes pas autorisé à modifier le seuil Live Coding de cette tâche."));
            }
        }

        if (!$ta->tache?->is_live_coding_task) {
            throw new BlException(__("Cette tâche n'est pas configurée pour le Live Coding."));
        }

        $ta->update(['seuil_live_coding' => $seuil]);
        $ta->setRelation('tache', $ta->tache);

        $this->mettreAjourTacheProgression($ta);
        $this->lancerLiveCodingSiEligible($ta);
        $ta->refresh();

        $isLaunched = $ta->realisationTaches()->where('is_live_coding', true)->exists();
        $selectedApprenant = is_array($ta->apprenant_live_coding_cache)
            ? ($ta->apprenant_live_coding_cache['apprenant'] ?? null)
            : null;

        return [
            'tache_affectation' => $ta,
            'seuil' => $ta->getSeuilLiveCoding(),
            'progression' => (float) ($ta->pourcentage_realisation_cache ?? 0),
            'live_coding_lance' => $isLaunched,
            'selected_apprenant' => $selectedApprenant,
        ];
    }

});

        if ($formateurId !== null) {
            $query->whereHas('affectationProjet.projet', fn ($q) => $q->where('formateur_id', $formateurId));
            /**
     * Met à jour le seuil Live Coding d'une TacheAffectation depuis le widget d'encadrement
     * puis recalcule la progression et lance le Live Coding si le seuil est atteint.
     *
     * @return array<string, mixed>
     */
    public function updateSeuilLiveCodingDepuisWidget(int $tacheAffectationId, int $seuil, $user): array
    {
        if (!$user) {
            throw new AuthorizationException(__('Authentification requise.'));
        }

        if ($seuil < 0 || $seuil > 100) {
            throw new BlException(__('Le seuil Live Coding doit être compris entre 0 et 100 %.'));
        }

        $ta = $this->model->newQuery()
            ->with(['tache', 'affectationProjet.projet', 'realisationTaches.etatRealisationTache.workflowTache'])
            ->find($tacheAffectationId);

        if (!$ta) {
            throw new BlException(__('Affectation de tâche introuvable.'));
        }

        $isAdmin = $user->hasAnyRole([Role::ADMIN_ROLE, 'root']);
        if (!$isAdmin) {
            $isFormateur = $user->hasAnyRole([Role::FORMATEUR_ROLE, Role::ADMIN_FORMATEUR_ROLE, Role::EVALUATEUR_ROLE]);
            $ownerFormateurId = $ta->affectationProjet?->projet?->formateur_id;
            if (!$isFormateur || ($ownerFormateurId && $user->formateur?->id !== $ownerFormateurId && !$user->hasRole(Role::EVALUATEUR_ROLE))) {
                throw new AuthorizationException(__("Vous n'êtes pas autorisé à modifier le seuil Live Coding de cette tâche."));
            }
        }

        if (!$ta->tache?->is_live_coding_task) {
            throw new BlException(__("Cette tâche n'est pas configurée pour le Live Coding."));
        }

        $ta->update(['seuil_live_coding' => $seuil]);
        $ta->setRelation('tache', $ta->tache);

        $this->mettreAjourTacheProgression($ta);
        $this->lancerLiveCodingSiEligible($ta);
        $ta->refresh();

        $isLaunched = $ta->realisationTaches()->where('is_live_coding', true)->exists();
        $selectedApprenant = is_array($ta->apprenant_live_coding_cache)
            ? ($ta->apprenant_live_coding_cache['apprenant'] ?? null)
            : null;

        return [
            'tache_affectation' => $ta,
            'seuil' => $ta->getSeuilLiveCoding(),
            'progression' => (float) ($ta->pourcentage_realisation_cache ?? 0),
            'live_coding_lance' => $isLaunched,
            'selected_apprenant' => $selectedApprenant,
        ];
    }

}

        if ($apprenantId !== null) {
            $query->whereHas('realisationTaches.realisationProjet', fn ($q) => $q->where('apprenant_id', $apprenantId));
            /**
     * Met à jour le seuil Live Coding d'une TacheAffectation depuis le widget d'encadrement
     * puis recalcule la progression et lance le Live Coding si le seuil est atteint.
     *
     * @return array<string, mixed>
     */
    public function updateSeuilLiveCodingDepuisWidget(int $tacheAffectationId, int $seuil, $user): array
    {
        if (!$user) {
            throw new AuthorizationException(__('Authentification requise.'));
        }

        if ($seuil < 0 || $seuil > 100) {
            throw new BlException(__('Le seuil Live Coding doit être compris entre 0 et 100 %.'));
        }

        $ta = $this->model->newQuery()
            ->with(['tache', 'affectationProjet.projet', 'realisationTaches.etatRealisationTache.workflowTache'])
            ->find($tacheAffectationId);

        if (!$ta) {
            throw new BlException(__('Affectation de tâche introuvable.'));
        }

        $isAdmin = $user->hasAnyRole([Role::ADMIN_ROLE, 'root']);
        if (!$isAdmin) {
            $isFormateur = $user->hasAnyRole([Role::FORMATEUR_ROLE, Role::ADMIN_FORMATEUR_ROLE, Role::EVALUATEUR_ROLE]);
            $ownerFormateurId = $ta->affectationProjet?->projet?->formateur_id;
            if (!$isFormateur || ($ownerFormateurId && $user->formateur?->id !== $ownerFormateurId && !$user->hasRole(Role::EVALUATEUR_ROLE))) {
                throw new AuthorizationException(__("Vous n'êtes pas autorisé à modifier le seuil Live Coding de cette tâche."));
            }
        }

        if (!$ta->tache?->is_live_coding_task) {
            throw new BlException(__("Cette tâche n'est pas configurée pour le Live Coding."));
        }

        $ta->update(['seuil_live_coding' => $seuil]);
        $ta->setRelation('tache', $ta->tache);

        $this->mettreAjourTacheProgression($ta);
        $this->lancerLiveCodingSiEligible($ta);
        $ta->refresh();

        $isLaunched = $ta->realisationTaches()->where('is_live_coding', true)->exists();
        $selectedApprenant = is_array($ta->apprenant_live_coding_cache)
            ? ($ta->apprenant_live_coding_cache['apprenant'] ?? null)
            : null;

        return [
            'tache_affectation' => $ta,
            'seuil' => $ta->getSeuilLiveCoding(),
            'progression' => (float) ($ta->pourcentage_realisation_cache ?? 0),
            'live_coding_lance' => $isLaunched,
            'selected_apprenant' => $selectedApprenant,
        ];
    }

}

        if (!empty($scopeFilters['groupe_ids'])) {
            $query->whereHas('affectationProjet', fn ($q) => $q->whereIn('groupe_id', $scopeFilters['groupe_ids']));
            /**
     * Met à jour le seuil Live Coding d'une TacheAffectation depuis le widget d'encadrement
     * puis recalcule la progression et lance le Live Coding si le seuil est atteint.
     *
     * @return array<string, mixed>
     */
    public function updateSeuilLiveCodingDepuisWidget(int $tacheAffectationId, int $seuil, $user): array
    {
        if (!$user) {
            throw new AuthorizationException(__('Authentification requise.'));
        }

        if ($seuil < 0 || $seuil > 100) {
            throw new BlException(__('Le seuil Live Coding doit être compris entre 0 et 100 %.'));
        }

        $ta = $this->model->newQuery()
            ->with(['tache', 'affectationProjet.projet', 'realisationTaches.etatRealisationTache.workflowTache'])
            ->find($tacheAffectationId);

        if (!$ta) {
            throw new BlException(__('Affectation de tâche introuvable.'));
        }

        $isAdmin = $user->hasAnyRole([Role::ADMIN_ROLE, 'root']);
        if (!$isAdmin) {
            $isFormateur = $user->hasAnyRole([Role::FORMATEUR_ROLE, Role::ADMIN_FORMATEUR_ROLE, Role::EVALUATEUR_ROLE]);
            $ownerFormateurId = $ta->affectationProjet?->projet?->formateur_id;
            if (!$isFormateur || ($ownerFormateurId && $user->formateur?->id !== $ownerFormateurId && !$user->hasRole(Role::EVALUATEUR_ROLE))) {
                throw new AuthorizationException(__("Vous n'êtes pas autorisé à modifier le seuil Live Coding de cette tâche."));
            }
        }

        if (!$ta->tache?->is_live_coding_task) {
            throw new BlException(__("Cette tâche n'est pas configurée pour le Live Coding."));
        }

        $ta->update(['seuil_live_coding' => $seuil]);
        $ta->setRelation('tache', $ta->tache);

        $this->mettreAjourTacheProgression($ta);
        $this->lancerLiveCodingSiEligible($ta);
        $ta->refresh();

        $isLaunched = $ta->realisationTaches()->where('is_live_coding', true)->exists();
        $selectedApprenant = is_array($ta->apprenant_live_coding_cache)
            ? ($ta->apprenant_live_coding_cache['apprenant'] ?? null)
            : null;

        return [
            'tache_affectation' => $ta,
            'seuil' => $ta->getSeuilLiveCoding(),
            'progression' => (float) ($ta->pourcentage_realisation_cache ?? 0),
            'live_coding_lance' => $isLaunched,
            'selected_apprenant' => $selectedApprenant,
        ];
    }

}
        if (!empty($scopeFilters['projet_ids'])) {
            $query->whereHas('affectationProjet', fn ($q) => $q->whereIn('projet_id', $scopeFilters['projet_ids']));
            /**
     * Met à jour le seuil Live Coding d'une TacheAffectation depuis le widget d'encadrement
     * puis recalcule la progression et lance le Live Coding si le seuil est atteint.
     *
     * @return array<string, mixed>
     */
    public function updateSeuilLiveCodingDepuisWidget(int $tacheAffectationId, int $seuil, $user): array
    {
        if (!$user) {
            throw new AuthorizationException(__('Authentification requise.'));
        }

        if ($seuil < 0 || $seuil > 100) {
            throw new BlException(__('Le seuil Live Coding doit être compris entre 0 et 100 %.'));
        }

        $ta = $this->model->newQuery()
            ->with(['tache', 'affectationProjet.projet', 'realisationTaches.etatRealisationTache.workflowTache'])
            ->find($tacheAffectationId);

        if (!$ta) {
            throw new BlException(__('Affectation de tâche introuvable.'));
        }

        $isAdmin = $user->hasAnyRole([Role::ADMIN_ROLE, 'root']);
        if (!$isAdmin) {
            $isFormateur = $user->hasAnyRole([Role::FORMATEUR_ROLE, Role::ADMIN_FORMATEUR_ROLE, Role::EVALUATEUR_ROLE]);
            $ownerFormateurId = $ta->affectationProjet?->projet?->formateur_id;
            if (!$isFormateur || ($ownerFormateurId && $user->formateur?->id !== $ownerFormateurId && !$user->hasRole(Role::EVALUATEUR_ROLE))) {
                throw new AuthorizationException(__("Vous n'êtes pas autorisé à modifier le seuil Live Coding de cette tâche."));
            }
        }

        if (!$ta->tache?->is_live_coding_task) {
            throw new BlException(__("Cette tâche n'est pas configurée pour le Live Coding."));
        }

        $ta->update(['seuil_live_coding' => $seuil]);
        $ta->setRelation('tache', $ta->tache);

        $this->mettreAjourTacheProgression($ta);
        $this->lancerLiveCodingSiEligible($ta);
        $ta->refresh();

        $isLaunched = $ta->realisationTaches()->where('is_live_coding', true)->exists();
        $selectedApprenant = is_array($ta->apprenant_live_coding_cache)
            ? ($ta->apprenant_live_coding_cache['apprenant'] ?? null)
            : null;

        return [
            'tache_affectation' => $ta,
            'seuil' => $ta->getSeuilLiveCoding(),
            'progression' => (float) ($ta->pourcentage_realisation_cache ?? 0),
            'live_coding_lance' => $isLaunched,
            'selected_apprenant' => $selectedApprenant,
        ];
    }

}

        $tacheAffectations = $query->orderByDesc('id')->get();
        if ($tacheAffectations->isEmpty()) {
            return [
                'has_live_coding_tasks' => false,
                'active_count' => 0,
                'seuil_atteint_count' => 0,
                'items' => [],
            ];
            /**
     * Met à jour le seuil Live Coding d'une TacheAffectation depuis le widget d'encadrement
     * puis recalcule la progression et lance le Live Coding si le seuil est atteint.
     *
     * @return array<string, mixed>
     */
    public function updateSeuilLiveCodingDepuisWidget(int $tacheAffectationId, int $seuil, $user): array
    {
        if (!$user) {
            throw new AuthorizationException(__('Authentification requise.'));
        }

        if ($seuil < 0 || $seuil > 100) {
            throw new BlException(__('Le seuil Live Coding doit être compris entre 0 et 100 %.'));
        }

        $ta = $this->model->newQuery()
            ->with(['tache', 'affectationProjet.projet', 'realisationTaches.etatRealisationTache.workflowTache'])
            ->find($tacheAffectationId);

        if (!$ta) {
            throw new BlException(__('Affectation de tâche introuvable.'));
        }

        $isAdmin = $user->hasAnyRole([Role::ADMIN_ROLE, 'root']);
        if (!$isAdmin) {
            $isFormateur = $user->hasAnyRole([Role::FORMATEUR_ROLE, Role::ADMIN_FORMATEUR_ROLE, Role::EVALUATEUR_ROLE]);
            $ownerFormateurId = $ta->affectationProjet?->projet?->formateur_id;
            if (!$isFormateur || ($ownerFormateurId && $user->formateur?->id !== $ownerFormateurId && !$user->hasRole(Role::EVALUATEUR_ROLE))) {
                throw new AuthorizationException(__("Vous n'êtes pas autorisé à modifier le seuil Live Coding de cette tâche."));
            }
        }

        if (!$ta->tache?->is_live_coding_task) {
            throw new BlException(__("Cette tâche n'est pas configurée pour le Live Coding."));
        }

        $ta->update(['seuil_live_coding' => $seuil]);
        $ta->setRelation('tache', $ta->tache);

        $this->mettreAjourTacheProgression($ta);
        $this->lancerLiveCodingSiEligible($ta);
        $ta->refresh();

        $isLaunched = $ta->realisationTaches()->where('is_live_coding', true)->exists();
        $selectedApprenant = is_array($ta->apprenant_live_coding_cache)
            ? ($ta->apprenant_live_coding_cache['apprenant'] ?? null)
            : null;

        return [
            'tache_affectation' => $ta,
            'seuil' => $ta->getSeuilLiveCoding(),
            'progression' => (float) ($ta->pourcentage_realisation_cache ?? 0),
            'live_coding_lance' => $isLaunched,
            'selected_apprenant' => $selectedApprenant,
        ];
    }

}

        $allApprenantIds = $tacheAffectations
            ->flatMap(fn ($ta) => $ta->realisationTaches->map(fn ($rt) => $rt->realisationProjet?->apprenant_id))
            ->filter()
            ->unique()
            ->values();

        $competencesPctByApprenant = $allApprenantIds->isNotEmpty()
            ? RealisationCompetence::query()
                ->whereIn('apprenant_id', $allApprenantIds)
                ->selectRaw('apprenant_id, AVG(COALESCE(progression_cache, 0)) as avg_pct')
                ->groupBy('apprenant_id')
                ->pluck('avg_pct', 'apprenant_id')
            : collect();

        $allRtIds = $tacheAffectations->flatMap(fn ($ta) => $ta->realisationTaches->pluck('id'))->values();
        $firstInProgressHist = $allRtIds->isNotEmpty()
            ? HistoriqueRealisationTache::query()
                ->whereIn('realisation_tache_id', $allRtIds)
                ->whereNotNull('dateModification')
                ->orderBy('dateModification', 'asc')
                ->get()
                ->groupBy('realisation_tache_id')
                ->map(fn ($rows) => $rows->first()?->dateModification)
            : collect();

        $etatsExclus = ['PAUSED', 'NOT_VALIDATED', 'ABSENT'];
        $etatsRealises = ['TO_APPROVE', 'EN_EVALUATION', 'APPROVED', 'READY_FOR_LIVE_CODING', 'IN_LIVE_CODING', 'VALIDE_INTERMEDIAIRE'];
        $etatsValidesProjet = ['APPROVED', 'VALIDE_INTERMEDIAIRE'];
        $items = [];
        $activeCount = 0;
        $seuilAtteintCount = 0;

        $slot1ByAffectation = [];
        $slot2ByAffectation = [];

        foreach ($tacheAffectations as $ta) {
            $realisationTaches = $ta->realisationTaches;
            $actives = $realisationTaches->filter(
                fn ($rt) => !in_array(optional($rt->etatRealisationTache?->workflowTache)->code, $etatsExclus, true)
            );
            $realisees = $actives->filter(
                fn ($rt) => in_array(optional($rt->etatRealisationTache?->workflowTache)->code, $etatsRealises, true)
            );

            $activesCount = $actives->count();
            $realiseesCount = $realisees->count();
            $progression = $activesCount > 0 ? round(($realiseesCount / $activesCount) * 100, 1) : 0.0;
            $seuil = $ta->getSeuilLiveCoding();
            $seuilAtteint = $activesCount > 0 && $progression >= $seuil;

            $selectedRt = $realisationTaches->first(function ($rt) {
                $code = optional($rt->etatRealisationTache?->workflowTache)->code;
                return in_array($code, ['READY_FOR_LIVE_CODING', 'IN_LIVE_CODING'], true);
                /**
     * Met à jour le seuil Live Coding d'une TacheAffectation depuis le widget d'encadrement
     * puis recalcule la progression et lance le Live Coding si le seuil est atteint.
     *
     * @return array<string, mixed>
     */
    public function updateSeuilLiveCodingDepuisWidget(int $tacheAffectationId, int $seuil, $user): array
    {
        if (!$user) {
            throw new AuthorizationException(__('Authentification requise.'));
        }

        if ($seuil < 0 || $seuil > 100) {
            throw new BlException(__('Le seuil Live Coding doit être compris entre 0 et 100 %.'));
        }

        $ta = $this->model->newQuery()
            ->with(['tache', 'affectationProjet.projet', 'realisationTaches.etatRealisationTache.workflowTache'])
            ->find($tacheAffectationId);

        if (!$ta) {
            throw new BlException(__('Affectation de tâche introuvable.'));
        }

        $isAdmin = $user->hasAnyRole([Role::ADMIN_ROLE, 'root']);
        if (!$isAdmin) {
            $isFormateur = $user->hasAnyRole([Role::FORMATEUR_ROLE, Role::ADMIN_FORMATEUR_ROLE, Role::EVALUATEUR_ROLE]);
            $ownerFormateurId = $ta->affectationProjet?->projet?->formateur_id;
            if (!$isFormateur || ($ownerFormateurId && $user->formateur?->id !== $ownerFormateurId && !$user->hasRole(Role::EVALUATEUR_ROLE))) {
                throw new AuthorizationException(__("Vous n'êtes pas autorisé à modifier le seuil Live Coding de cette tâche."));
            }
        }

        if (!$ta->tache?->is_live_coding_task) {
            throw new BlException(__("Cette tâche n'est pas configurée pour le Live Coding."));
        }

        $ta->update(['seuil_live_coding' => $seuil]);
        $ta->setRelation('tache', $ta->tache);

        $this->mettreAjourTacheProgression($ta);
        $this->lancerLiveCodingSiEligible($ta);
        $ta->refresh();

        $isLaunched = $ta->realisationTaches()->where('is_live_coding', true)->exists();
        $selectedApprenant = is_array($ta->apprenant_live_coding_cache)
            ? ($ta->apprenant_live_coding_cache['apprenant'] ?? null)
            : null;

        return [
            'tache_affectation' => $ta,
            'seuil' => $ta->getSeuilLiveCoding(),
            'progression' => (float) ($ta->pourcentage_realisation_cache ?? 0),
            'live_coding_lance' => $isLaunched,
            'selected_apprenant' => $selectedApprenant,
        ];
    }

}) ?? $realisationTaches->first(fn ($rt) => (bool) $rt->is_live_coding);

            $selectedCode = optional($selectedRt?->etatRealisationTache?->workflowTache)->code;
            $isRunning = in_array($selectedCode, ['READY_FOR_LIVE_CODING', 'IN_LIVE_CODING'], true);
            $isCollectifValide = (bool) ($ta->affectationProjet?->date_fin_live_coding_collectif);
            $hasLiveCoding = $realisationTaches->contains(fn ($rt) => (bool) $rt->is_live_coding);
            $estTerminee = $activesCount === 0 || $realiseesCount >= $activesCount;

            if ((!$includeRunning && $isRunning) || (!$isRunning && ($hasLiveCoding || $estTerminee || $isCollectifValide))) {
                continue;
                /**
     * Met à jour le seuil Live Coding d'une TacheAffectation depuis le widget d'encadrement
     * puis recalcule la progression et lance le Live Coding si le seuil est atteint.
     *
     * @return array<string, mixed>
     */
    public function updateSeuilLiveCodingDepuisWidget(int $tacheAffectationId, int $seuil, $user): array
    {
        if (!$user) {
            throw new AuthorizationException(__('Authentification requise.'));
        }

        if ($seuil < 0 || $seuil > 100) {
            throw new BlException(__('Le seuil Live Coding doit être compris entre 0 et 100 %.'));
        }

        $ta = $this->model->newQuery()
            ->with(['tache', 'affectationProjet.projet', 'realisationTaches.etatRealisationTache.workflowTache'])
            ->find($tacheAffectationId);

        if (!$ta) {
            throw new BlException(__('Affectation de tâche introuvable.'));
        }

        $isAdmin = $user->hasAnyRole([Role::ADMIN_ROLE, 'root']);
        if (!$isAdmin) {
            $isFormateur = $user->hasAnyRole([Role::FORMATEUR_ROLE, Role::ADMIN_FORMATEUR_ROLE, Role::EVALUATEUR_ROLE]);
            $ownerFormateurId = $ta->affectationProjet?->projet?->formateur_id;
            if (!$isFormateur || ($ownerFormateurId && $user->formateur?->id !== $ownerFormateurId && !$user->hasRole(Role::EVALUATEUR_ROLE))) {
                throw new AuthorizationException(__("Vous n'êtes pas autorisé à modifier le seuil Live Coding de cette tâche."));
            }
        }

        if (!$ta->tache?->is_live_coding_task) {
            throw new BlException(__("Cette tâche n'est pas configurée pour le Live Coding."));
        }

        $ta->update(['seuil_live_coding' => $seuil]);
        $ta->setRelation('tache', $ta->tache);

        $this->mettreAjourTacheProgression($ta);
        $this->lancerLiveCodingSiEligible($ta);
        $ta->refresh();

        $isLaunched = $ta->realisationTaches()->where('is_live_coding', true)->exists();
        $selectedApprenant = is_array($ta->apprenant_live_coding_cache)
            ? ($ta->apprenant_live_coding_cache['apprenant'] ?? null)
            : null;

        return [
            'tache_affectation' => $ta,
            'seuil' => $ta->getSeuilLiveCoding(),
            'progression' => (float) ($ta->pourcentage_realisation_cache ?? 0),
            'live_coding_lance' => $isLaunched,
            'selected_apprenant' => $selectedApprenant,
        ];
    }

}

            $prioVal = $ta->tache?->priorite;
            $rank = [
                is_numeric($prioVal) ? (int) $prioVal : PHP_INT_MAX,
                (int) ($ta->tache?->ordre ?? PHP_INT_MAX),
                (int) $ta->id,
            ];

            $entryData = [
                'rank' => $rank,
                'ta' => $ta,
                'activesCount' => $activesCount,
                'realiseesCount' => $realiseesCount,
                'progression' => $progression,
                'seuil' => $seuil,
                'seuilAtteint' => $seuilAtteint,
                'selectedRt' => $selectedRt,
                'selectedCode' => $selectedCode,
                'isRunning' => $isRunning,
                'isCollectifValide' => $isCollectifValide,
            ];

            $affId = (int) $ta->affectation_projet_id;
            if ($isRunning) {
                if (!isset($slot1ByAffectation[$affId]) || $rank < $slot1ByAffectation[$affId]['rank']) {
                    $slot1ByAffectation[$affId] = $entryData;
                    /**
     * Met à jour le seuil Live Coding d'une TacheAffectation depuis le widget d'encadrement
     * puis recalcule la progression et lance le Live Coding si le seuil est atteint.
     *
     * @return array<string, mixed>
     */
    public function updateSeuilLiveCodingDepuisWidget(int $tacheAffectationId, int $seuil, $user): array
    {
        if (!$user) {
            throw new AuthorizationException(__('Authentification requise.'));
        }

        if ($seuil < 0 || $seuil > 100) {
            throw new BlException(__('Le seuil Live Coding doit être compris entre 0 et 100 %.'));
        }

        $ta = $this->model->newQuery()
            ->with(['tache', 'affectationProjet.projet', 'realisationTaches.etatRealisationTache.workflowTache'])
            ->find($tacheAffectationId);

        if (!$ta) {
            throw new BlException(__('Affectation de tâche introuvable.'));
        }

        $isAdmin = $user->hasAnyRole([Role::ADMIN_ROLE, 'root']);
        if (!$isAdmin) {
            $isFormateur = $user->hasAnyRole([Role::FORMATEUR_ROLE, Role::ADMIN_FORMATEUR_ROLE, Role::EVALUATEUR_ROLE]);
            $ownerFormateurId = $ta->affectationProjet?->projet?->formateur_id;
            if (!$isFormateur || ($ownerFormateurId && $user->formateur?->id !== $ownerFormateurId && !$user->hasRole(Role::EVALUATEUR_ROLE))) {
                throw new AuthorizationException(__("Vous n'êtes pas autorisé à modifier le seuil Live Coding de cette tâche."));
            }
        }

        if (!$ta->tache?->is_live_coding_task) {
            throw new BlException(__("Cette tâche n'est pas configurée pour le Live Coding."));
        }

        $ta->update(['seuil_live_coding' => $seuil]);
        $ta->setRelation('tache', $ta->tache);

        $this->mettreAjourTacheProgression($ta);
        $this->lancerLiveCodingSiEligible($ta);
        $ta->refresh();

        $isLaunched = $ta->realisationTaches()->where('is_live_coding', true)->exists();
        $selectedApprenant = is_array($ta->apprenant_live_coding_cache)
            ? ($ta->apprenant_live_coding_cache['apprenant'] ?? null)
            : null;

        return [
            'tache_affectation' => $ta,
            'seuil' => $ta->getSeuilLiveCoding(),
            'progression' => (float) ($ta->pourcentage_realisation_cache ?? 0),
            'live_coding_lance' => $isLaunched,
            'selected_apprenant' => $selectedApprenant,
        ];
    }

}
                /**
     * Met à jour le seuil Live Coding d'une TacheAffectation depuis le widget d'encadrement
     * puis recalcule la progression et lance le Live Coding si le seuil est atteint.
     *
     * @return array<string, mixed>
     */
    public function updateSeuilLiveCodingDepuisWidget(int $tacheAffectationId, int $seuil, $user): array
    {
        if (!$user) {
            throw new AuthorizationException(__('Authentification requise.'));
        }

        if ($seuil < 0 || $seuil > 100) {
            throw new BlException(__('Le seuil Live Coding doit être compris entre 0 et 100 %.'));
        }

        $ta = $this->model->newQuery()
            ->with(['tache', 'affectationProjet.projet', 'realisationTaches.etatRealisationTache.workflowTache'])
            ->find($tacheAffectationId);

        if (!$ta) {
            throw new BlException(__('Affectation de tâche introuvable.'));
        }

        $isAdmin = $user->hasAnyRole([Role::ADMIN_ROLE, 'root']);
        if (!$isAdmin) {
            $isFormateur = $user->hasAnyRole([Role::FORMATEUR_ROLE, Role::ADMIN_FORMATEUR_ROLE, Role::EVALUATEUR_ROLE]);
            $ownerFormateurId = $ta->affectationProjet?->projet?->formateur_id;
            if (!$isFormateur || ($ownerFormateurId && $user->formateur?->id !== $ownerFormateurId && !$user->hasRole(Role::EVALUATEUR_ROLE))) {
                throw new AuthorizationException(__("Vous n'êtes pas autorisé à modifier le seuil Live Coding de cette tâche."));
            }
        }

        if (!$ta->tache?->is_live_coding_task) {
            throw new BlException(__("Cette tâche n'est pas configurée pour le Live Coding."));
        }

        $ta->update(['seuil_live_coding' => $seuil]);
        $ta->setRelation('tache', $ta->tache);

        $this->mettreAjourTacheProgression($ta);
        $this->lancerLiveCodingSiEligible($ta);
        $ta->refresh();

        $isLaunched = $ta->realisationTaches()->where('is_live_coding', true)->exists();
        $selectedApprenant = is_array($ta->apprenant_live_coding_cache)
            ? ($ta->apprenant_live_coding_cache['apprenant'] ?? null)
            : null;

        return [
            'tache_affectation' => $ta,
            'seuil' => $ta->getSeuilLiveCoding(),
            'progression' => (float) ($ta->pourcentage_realisation_cache ?? 0),
            'live_coding_lance' => $isLaunched,
            'selected_apprenant' => $selectedApprenant,
        ];
    }

} else {
                if (!isset($slot2ByAffectation[$affId]) || $rank < $slot2ByAffectation[$affId]['rank']) {
                    $slot2ByAffectation[$affId] = $entryData;
                    /**
     * Met à jour le seuil Live Coding d'une TacheAffectation depuis le widget d'encadrement
     * puis recalcule la progression et lance le Live Coding si le seuil est atteint.
     *
     * @return array<string, mixed>
     */
    public function updateSeuilLiveCodingDepuisWidget(int $tacheAffectationId, int $seuil, $user): array
    {
        if (!$user) {
            throw new AuthorizationException(__('Authentification requise.'));
        }

        if ($seuil < 0 || $seuil > 100) {
            throw new BlException(__('Le seuil Live Coding doit être compris entre 0 et 100 %.'));
        }

        $ta = $this->model->newQuery()
            ->with(['tache', 'affectationProjet.projet', 'realisationTaches.etatRealisationTache.workflowTache'])
            ->find($tacheAffectationId);

        if (!$ta) {
            throw new BlException(__('Affectation de tâche introuvable.'));
        }

        $isAdmin = $user->hasAnyRole([Role::ADMIN_ROLE, 'root']);
        if (!$isAdmin) {
            $isFormateur = $user->hasAnyRole([Role::FORMATEUR_ROLE, Role::ADMIN_FORMATEUR_ROLE, Role::EVALUATEUR_ROLE]);
            $ownerFormateurId = $ta->affectationProjet?->projet?->formateur_id;
            if (!$isFormateur || ($ownerFormateurId && $user->formateur?->id !== $ownerFormateurId && !$user->hasRole(Role::EVALUATEUR_ROLE))) {
                throw new AuthorizationException(__("Vous n'êtes pas autorisé à modifier le seuil Live Coding de cette tâche."));
            }
        }

        if (!$ta->tache?->is_live_coding_task) {
            throw new BlException(__("Cette tâche n'est pas configurée pour le Live Coding."));
        }

        $ta->update(['seuil_live_coding' => $seuil]);
        $ta->setRelation('tache', $ta->tache);

        $this->mettreAjourTacheProgression($ta);
        $this->lancerLiveCodingSiEligible($ta);
        $ta->refresh();

        $isLaunched = $ta->realisationTaches()->where('is_live_coding', true)->exists();
        $selectedApprenant = is_array($ta->apprenant_live_coding_cache)
            ? ($ta->apprenant_live_coding_cache['apprenant'] ?? null)
            : null;

        return [
            'tache_affectation' => $ta,
            'seuil' => $ta->getSeuilLiveCoding(),
            'progression' => (float) ($ta->pourcentage_realisation_cache ?? 0),
            'live_coding_lance' => $isLaunched,
            'selected_apprenant' => $selectedApprenant,
        ];
    }

}
                /**
     * Met à jour le seuil Live Coding d'une TacheAffectation depuis le widget d'encadrement
     * puis recalcule la progression et lance le Live Coding si le seuil est atteint.
     *
     * @return array<string, mixed>
     */
    public function updateSeuilLiveCodingDepuisWidget(int $tacheAffectationId, int $seuil, $user): array
    {
        if (!$user) {
            throw new AuthorizationException(__('Authentification requise.'));
        }

        if ($seuil < 0 || $seuil > 100) {
            throw new BlException(__('Le seuil Live Coding doit être compris entre 0 et 100 %.'));
        }

        $ta = $this->model->newQuery()
            ->with(['tache', 'affectationProjet.projet', 'realisationTaches.etatRealisationTache.workflowTache'])
            ->find($tacheAffectationId);

        if (!$ta) {
            throw new BlException(__('Affectation de tâche introuvable.'));
        }

        $isAdmin = $user->hasAnyRole([Role::ADMIN_ROLE, 'root']);
        if (!$isAdmin) {
            $isFormateur = $user->hasAnyRole([Role::FORMATEUR_ROLE, Role::ADMIN_FORMATEUR_ROLE, Role::EVALUATEUR_ROLE]);
            $ownerFormateurId = $ta->affectationProjet?->projet?->formateur_id;
            if (!$isFormateur || ($ownerFormateurId && $user->formateur?->id !== $ownerFormateurId && !$user->hasRole(Role::EVALUATEUR_ROLE))) {
                throw new AuthorizationException(__("Vous n'êtes pas autorisé à modifier le seuil Live Coding de cette tâche."));
            }
        }

        if (!$ta->tache?->is_live_coding_task) {
            throw new BlException(__("Cette tâche n'est pas configurée pour le Live Coding."));
        }

        $ta->update(['seuil_live_coding' => $seuil]);
        $ta->setRelation('tache', $ta->tache);

        $this->mettreAjourTacheProgression($ta);
        $this->lancerLiveCodingSiEligible($ta);
        $ta->refresh();

        $isLaunched = $ta->realisationTaches()->where('is_live_coding', true)->exists();
        $selectedApprenant = is_array($ta->apprenant_live_coding_cache)
            ? ($ta->apprenant_live_coding_cache['apprenant'] ?? null)
            : null;

        return [
            'tache_affectation' => $ta,
            'seuil' => $ta->getSeuilLiveCoding(),
            'progression' => (float) ($ta->pourcentage_realisation_cache ?? 0),
            'live_coding_lance' => $isLaunched,
            'selected_apprenant' => $selectedApprenant,
        ];
    }

}
            /**
     * Met à jour le seuil Live Coding d'une TacheAffectation depuis le widget d'encadrement
     * puis recalcule la progression et lance le Live Coding si le seuil est atteint.
     *
     * @return array<string, mixed>
     */
    public function updateSeuilLiveCodingDepuisWidget(int $tacheAffectationId, int $seuil, $user): array
    {
        if (!$user) {
            throw new AuthorizationException(__('Authentification requise.'));
        }

        if ($seuil < 0 || $seuil > 100) {
            throw new BlException(__('Le seuil Live Coding doit être compris entre 0 et 100 %.'));
        }

        $ta = $this->model->newQuery()
            ->with(['tache', 'affectationProjet.projet', 'realisationTaches.etatRealisationTache.workflowTache'])
            ->find($tacheAffectationId);

        if (!$ta) {
            throw new BlException(__('Affectation de tâche introuvable.'));
        }

        $isAdmin = $user->hasAnyRole([Role::ADMIN_ROLE, 'root']);
        if (!$isAdmin) {
            $isFormateur = $user->hasAnyRole([Role::FORMATEUR_ROLE, Role::ADMIN_FORMATEUR_ROLE, Role::EVALUATEUR_ROLE]);
            $ownerFormateurId = $ta->affectationProjet?->projet?->formateur_id;
            if (!$isFormateur || ($ownerFormateurId && $user->formateur?->id !== $ownerFormateurId && !$user->hasRole(Role::EVALUATEUR_ROLE))) {
                throw new AuthorizationException(__("Vous n'êtes pas autorisé à modifier le seuil Live Coding de cette tâche."));
            }
        }

        if (!$ta->tache?->is_live_coding_task) {
            throw new BlException(__("Cette tâche n'est pas configurée pour le Live Coding."));
        }

        $ta->update(['seuil_live_coding' => $seuil]);
        $ta->setRelation('tache', $ta->tache);

        $this->mettreAjourTacheProgression($ta);
        $this->lancerLiveCodingSiEligible($ta);
        $ta->refresh();

        $isLaunched = $ta->realisationTaches()->where('is_live_coding', true)->exists();
        $selectedApprenant = is_array($ta->apprenant_live_coding_cache)
            ? ($ta->apprenant_live_coding_cache['apprenant'] ?? null)
            : null;

        return [
            'tache_affectation' => $ta,
            'seuil' => $ta->getSeuilLiveCoding(),
            'progression' => (float) ($ta->pourcentage_realisation_cache ?? 0),
            'live_coding_lance' => $isLaunched,
            'selected_apprenant' => $selectedApprenant,
        ];
    }

}

        $selectedEntries = [];
        $allAffIds = array_unique(array_merge(array_keys($slot1ByAffectation), array_keys($slot2ByAffectation)));
        foreach ($allAffIds as $affId) {
            if (isset($slot1ByAffectation[$affId])) {
                $selectedEntries[] = $slot1ByAffectation[$affId];
                /**
     * Met à jour le seuil Live Coding d'une TacheAffectation depuis le widget d'encadrement
     * puis recalcule la progression et lance le Live Coding si le seuil est atteint.
     *
     * @return array<string, mixed>
     */
    public function updateSeuilLiveCodingDepuisWidget(int $tacheAffectationId, int $seuil, $user): array
    {
        if (!$user) {
            throw new AuthorizationException(__('Authentification requise.'));
        }

        if ($seuil < 0 || $seuil > 100) {
            throw new BlException(__('Le seuil Live Coding doit être compris entre 0 et 100 %.'));
        }

        $ta = $this->model->newQuery()
            ->with(['tache', 'affectationProjet.projet', 'realisationTaches.etatRealisationTache.workflowTache'])
            ->find($tacheAffectationId);

        if (!$ta) {
            throw new BlException(__('Affectation de tâche introuvable.'));
        }

        $isAdmin = $user->hasAnyRole([Role::ADMIN_ROLE, 'root']);
        if (!$isAdmin) {
            $isFormateur = $user->hasAnyRole([Role::FORMATEUR_ROLE, Role::ADMIN_FORMATEUR_ROLE, Role::EVALUATEUR_ROLE]);
            $ownerFormateurId = $ta->affectationProjet?->projet?->formateur_id;
            if (!$isFormateur || ($ownerFormateurId && $user->formateur?->id !== $ownerFormateurId && !$user->hasRole(Role::EVALUATEUR_ROLE))) {
                throw new AuthorizationException(__("Vous n'êtes pas autorisé à modifier le seuil Live Coding de cette tâche."));
            }
        }

        if (!$ta->tache?->is_live_coding_task) {
            throw new BlException(__("Cette tâche n'est pas configurée pour le Live Coding."));
        }

        $ta->update(['seuil_live_coding' => $seuil]);
        $ta->setRelation('tache', $ta->tache);

        $this->mettreAjourTacheProgression($ta);
        $this->lancerLiveCodingSiEligible($ta);
        $ta->refresh();

        $isLaunched = $ta->realisationTaches()->where('is_live_coding', true)->exists();
        $selectedApprenant = is_array($ta->apprenant_live_coding_cache)
            ? ($ta->apprenant_live_coding_cache['apprenant'] ?? null)
            : null;

        return [
            'tache_affectation' => $ta,
            'seuil' => $ta->getSeuilLiveCoding(),
            'progression' => (float) ($ta->pourcentage_realisation_cache ?? 0),
            'live_coding_lance' => $isLaunched,
            'selected_apprenant' => $selectedApprenant,
        ];
    }

}
            if (isset($slot2ByAffectation[$affId])) {
                $selectedEntries[] = $slot2ByAffectation[$affId];
                /**
     * Met à jour le seuil Live Coding d'une TacheAffectation depuis le widget d'encadrement
     * puis recalcule la progression et lance le Live Coding si le seuil est atteint.
     *
     * @return array<string, mixed>
     */
    public function updateSeuilLiveCodingDepuisWidget(int $tacheAffectationId, int $seuil, $user): array
    {
        if (!$user) {
            throw new AuthorizationException(__('Authentification requise.'));
        }

        if ($seuil < 0 || $seuil > 100) {
            throw new BlException(__('Le seuil Live Coding doit être compris entre 0 et 100 %.'));
        }

        $ta = $this->model->newQuery()
            ->with(['tache', 'affectationProjet.projet', 'realisationTaches.etatRealisationTache.workflowTache'])
            ->find($tacheAffectationId);

        if (!$ta) {
            throw new BlException(__('Affectation de tâche introuvable.'));
        }

        $isAdmin = $user->hasAnyRole([Role::ADMIN_ROLE, 'root']);
        if (!$isAdmin) {
            $isFormateur = $user->hasAnyRole([Role::FORMATEUR_ROLE, Role::ADMIN_FORMATEUR_ROLE, Role::EVALUATEUR_ROLE]);
            $ownerFormateurId = $ta->affectationProjet?->projet?->formateur_id;
            if (!$isFormateur || ($ownerFormateurId && $user->formateur?->id !== $ownerFormateurId && !$user->hasRole(Role::EVALUATEUR_ROLE))) {
                throw new AuthorizationException(__("Vous n'êtes pas autorisé à modifier le seuil Live Coding de cette tâche."));
            }
        }

        if (!$ta->tache?->is_live_coding_task) {
            throw new BlException(__("Cette tâche n'est pas configurée pour le Live Coding."));
        }

        $ta->update(['seuil_live_coding' => $seuil]);
        $ta->setRelation('tache', $ta->tache);

        $this->mettreAjourTacheProgression($ta);
        $this->lancerLiveCodingSiEligible($ta);
        $ta->refresh();

        $isLaunched = $ta->realisationTaches()->where('is_live_coding', true)->exists();
        $selectedApprenant = is_array($ta->apprenant_live_coding_cache)
            ? ($ta->apprenant_live_coding_cache['apprenant'] ?? null)
            : null;

        return [
            'tache_affectation' => $ta,
            'seuil' => $ta->getSeuilLiveCoding(),
            'progression' => (float) ($ta->pourcentage_realisation_cache ?? 0),
            'live_coding_lance' => $isLaunched,
            'selected_apprenant' => $selectedApprenant,
        ];
    }

}
            /**
     * Met à jour le seuil Live Coding d'une TacheAffectation depuis le widget d'encadrement
     * puis recalcule la progression et lance le Live Coding si le seuil est atteint.
     *
     * @return array<string, mixed>
     */
    public function updateSeuilLiveCodingDepuisWidget(int $tacheAffectationId, int $seuil, $user): array
    {
        if (!$user) {
            throw new AuthorizationException(__('Authentification requise.'));
        }

        if ($seuil < 0 || $seuil > 100) {
            throw new BlException(__('Le seuil Live Coding doit être compris entre 0 et 100 %.'));
        }

        $ta = $this->model->newQuery()
            ->with(['tache', 'affectationProjet.projet', 'realisationTaches.etatRealisationTache.workflowTache'])
            ->find($tacheAffectationId);

        if (!$ta) {
            throw new BlException(__('Affectation de tâche introuvable.'));
        }

        $isAdmin = $user->hasAnyRole([Role::ADMIN_ROLE, 'root']);
        if (!$isAdmin) {
            $isFormateur = $user->hasAnyRole([Role::FORMATEUR_ROLE, Role::ADMIN_FORMATEUR_ROLE, Role::EVALUATEUR_ROLE]);
            $ownerFormateurId = $ta->affectationProjet?->projet?->formateur_id;
            if (!$isFormateur || ($ownerFormateurId && $user->formateur?->id !== $ownerFormateurId && !$user->hasRole(Role::EVALUATEUR_ROLE))) {
                throw new AuthorizationException(__("Vous n'êtes pas autorisé à modifier le seuil Live Coding de cette tâche."));
            }
        }

        if (!$ta->tache?->is_live_coding_task) {
            throw new BlException(__("Cette tâche n'est pas configurée pour le Live Coding."));
        }

        $ta->update(['seuil_live_coding' => $seuil]);
        $ta->setRelation('tache', $ta->tache);

        $this->mettreAjourTacheProgression($ta);
        $this->lancerLiveCodingSiEligible($ta);
        $ta->refresh();

        $isLaunched = $ta->realisationTaches()->where('is_live_coding', true)->exists();
        $selectedApprenant = is_array($ta->apprenant_live_coding_cache)
            ? ($ta->apprenant_live_coding_cache['apprenant'] ?? null)
            : null;

        return [
            'tache_affectation' => $ta,
            'seuil' => $ta->getSeuilLiveCoding(),
            'progression' => (float) ($ta->pourcentage_realisation_cache ?? 0),
            'live_coding_lance' => $isLaunched,
            'selected_apprenant' => $selectedApprenant,
        ];
    }

}

        foreach ($selectedEntries as $entry) {
            $ta = $entry['ta'];
            $realisationTaches = $ta->realisationTaches;
            $activesCount = $entry['activesCount'];
            $realiseesCount = $entry['realiseesCount'];
            $progression = $entry['progression'];
            $seuil = $entry['seuil'];
            $seuilAtteint = $entry['seuilAtteint'];
            $selectedRt = $entry['selectedRt'];
            $selectedCode = $entry['selectedCode'];
            $isRunning = $entry['isRunning'];
            $isCollectifValide = $entry['isCollectifValide'];

            if ($isRunning || ($seuilAtteint && !$isCollectifValide)) {
                $activeCount++;
                /**
     * Met à jour le seuil Live Coding d'une TacheAffectation depuis le widget d'encadrement
     * puis recalcule la progression et lance le Live Coding si le seuil est atteint.
     *
     * @return array<string, mixed>
     */
    public function updateSeuilLiveCodingDepuisWidget(int $tacheAffectationId, int $seuil, $user): array
    {
        if (!$user) {
            throw new AuthorizationException(__('Authentification requise.'));
        }

        if ($seuil < 0 || $seuil > 100) {
            throw new BlException(__('Le seuil Live Coding doit être compris entre 0 et 100 %.'));
        }

        $ta = $this->model->newQuery()
            ->with(['tache', 'affectationProjet.projet', 'realisationTaches.etatRealisationTache.workflowTache'])
            ->find($tacheAffectationId);

        if (!$ta) {
            throw new BlException(__('Affectation de tâche introuvable.'));
        }

        $isAdmin = $user->hasAnyRole([Role::ADMIN_ROLE, 'root']);
        if (!$isAdmin) {
            $isFormateur = $user->hasAnyRole([Role::FORMATEUR_ROLE, Role::ADMIN_FORMATEUR_ROLE, Role::EVALUATEUR_ROLE]);
            $ownerFormateurId = $ta->affectationProjet?->projet?->formateur_id;
            if (!$isFormateur || ($ownerFormateurId && $user->formateur?->id !== $ownerFormateurId && !$user->hasRole(Role::EVALUATEUR_ROLE))) {
                throw new AuthorizationException(__("Vous n'êtes pas autorisé à modifier le seuil Live Coding de cette tâche."));
            }
        }

        if (!$ta->tache?->is_live_coding_task) {
            throw new BlException(__("Cette tâche n'est pas configurée pour le Live Coding."));
        }

        $ta->update(['seuil_live_coding' => $seuil]);
        $ta->setRelation('tache', $ta->tache);

        $this->mettreAjourTacheProgression($ta);
        $this->lancerLiveCodingSiEligible($ta);
        $ta->refresh();

        $isLaunched = $ta->realisationTaches()->where('is_live_coding', true)->exists();
        $selectedApprenant = is_array($ta->apprenant_live_coding_cache)
            ? ($ta->apprenant_live_coding_cache['apprenant'] ?? null)
            : null;

        return [
            'tache_affectation' => $ta,
            'seuil' => $ta->getSeuilLiveCoding(),
            'progression' => (float) ($ta->pourcentage_realisation_cache ?? 0),
            'live_coding_lance' => $isLaunched,
            'selected_apprenant' => $selectedApprenant,
        ];
    }

}
            if ($seuilAtteint) {
                $seuilAtteintCount++;
                /**
     * Met à jour le seuil Live Coding d'une TacheAffectation depuis le widget d'encadrement
     * puis recalcule la progression et lance le Live Coding si le seuil est atteint.
     *
     * @return array<string, mixed>
     */
    public function updateSeuilLiveCodingDepuisWidget(int $tacheAffectationId, int $seuil, $user): array
    {
        if (!$user) {
            throw new AuthorizationException(__('Authentification requise.'));
        }

        if ($seuil < 0 || $seuil > 100) {
            throw new BlException(__('Le seuil Live Coding doit être compris entre 0 et 100 %.'));
        }

        $ta = $this->model->newQuery()
            ->with(['tache', 'affectationProjet.projet', 'realisationTaches.etatRealisationTache.workflowTache'])
            ->find($tacheAffectationId);

        if (!$ta) {
            throw new BlException(__('Affectation de tâche introuvable.'));
        }

        $isAdmin = $user->hasAnyRole([Role::ADMIN_ROLE, 'root']);
        if (!$isAdmin) {
            $isFormateur = $user->hasAnyRole([Role::FORMATEUR_ROLE, Role::ADMIN_FORMATEUR_ROLE, Role::EVALUATEUR_ROLE]);
            $ownerFormateurId = $ta->affectationProjet?->projet?->formateur_id;
            if (!$isFormateur || ($ownerFormateurId && $user->formateur?->id !== $ownerFormateurId && !$user->hasRole(Role::EVALUATEUR_ROLE))) {
                throw new AuthorizationException(__("Vous n'êtes pas autorisé à modifier le seuil Live Coding de cette tâche."));
            }
        }

        if (!$ta->tache?->is_live_coding_task) {
            throw new BlException(__("Cette tâche n'est pas configurée pour le Live Coding."));
        }

        $ta->update(['seuil_live_coding' => $seuil]);
        $ta->setRelation('tache', $ta->tache);

        $this->mettreAjourTacheProgression($ta);
        $this->lancerLiveCodingSiEligible($ta);
        $ta->refresh();

        $isLaunched = $ta->realisationTaches()->where('is_live_coding', true)->exists();
        $selectedApprenant = is_array($ta->apprenant_live_coding_cache)
            ? ($ta->apprenant_live_coding_cache['apprenant'] ?? null)
            : null;

        return [
            'tache_affectation' => $ta,
            'seuil' => $ta->getSeuilLiveCoding(),
            'progression' => (float) ($ta->pourcentage_realisation_cache ?? 0),
            'live_coding_lance' => $isLaunched,
            'selected_apprenant' => $selectedApprenant,
        ];
    }

}

            $selectedApprenant = $selectedRt?->realisationProjet?->apprenant;
            $selectedNom = $selectedApprenant
                ? (trim(($selectedApprenant->nom ?? '') . ' ' . ($selectedApprenant->prenom ?? '')) ?: (string) $selectedApprenant)
                : ($ta->apprenant_live_coding_cache['apprenant'] ?? null);

            $apprenantsEnCours = [];
            $realisationsTache = [];
            foreach ($realisationTaches as $rt) {
                $code = optional($rt->etatRealisationTache?->workflowTache)->code ?? 'TODO';
                $etatNom = $rt->etatRealisationTache?->nom ?? $code;
                $app = $rt->realisationProjet?->apprenant;
                $aid = $app?->id;
                $debutRaw = $rt->dateDebut ?? $firstInProgressHist->get($rt->id) ?? $rt->created_at;
                $debutCarbon = $debutRaw ? Carbon::parse($debutRaw) : null;

                $rpTaches = $rt->realisationProjet?->realisationTaches ?? collect();
                $totalProjetTaches = $rpTaches->count();
                $validesProjetTaches = $rpTaches->filter(
                    fn ($prt) => in_array(optional($prt->etatRealisationTache?->workflowTache)->code, $etatsValidesProjet, true)
                )->count();

                $compPct = ($aid && $competencesPctByApprenant->has($aid))
                    ? (int) round((float) $competencesPctByApprenant->get($aid))
                    : null;

                $etatOrder = match ($code) {
                    'IN_PROGRESS' => 0,
                    'TODO' => 1,
                    'PAUSED', 'ABSENT', 'EN_REMEDIATION' => 2,
                    default => 3,
                    /**
     * Met à jour le seuil Live Coding d'une TacheAffectation depuis le widget d'encadrement
     * puis recalcule la progression et lance le Live Coding si le seuil est atteint.
     *
     * @return array<string, mixed>
     */
    public function updateSeuilLiveCodingDepuisWidget(int $tacheAffectationId, int $seuil, $user): array
    {
        if (!$user) {
            throw new AuthorizationException(__('Authentification requise.'));
        }

        if ($seuil < 0 || $seuil > 100) {
            throw new BlException(__('Le seuil Live Coding doit être compris entre 0 et 100 %.'));
        }

        $ta = $this->model->newQuery()
            ->with(['tache', 'affectationProjet.projet', 'realisationTaches.etatRealisationTache.workflowTache'])
            ->find($tacheAffectationId);

        if (!$ta) {
            throw new BlException(__('Affectation de tâche introuvable.'));
        }

        $isAdmin = $user->hasAnyRole([Role::ADMIN_ROLE, 'root']);
        if (!$isAdmin) {
            $isFormateur = $user->hasAnyRole([Role::FORMATEUR_ROLE, Role::ADMIN_FORMATEUR_ROLE, Role::EVALUATEUR_ROLE]);
            $ownerFormateurId = $ta->affectationProjet?->projet?->formateur_id;
            if (!$isFormateur || ($ownerFormateurId && $user->formateur?->id !== $ownerFormateurId && !$user->hasRole(Role::EVALUATEUR_ROLE))) {
                throw new AuthorizationException(__("Vous n'êtes pas autorisé à modifier le seuil Live Coding de cette tâche."));
            }
        }

        if (!$ta->tache?->is_live_coding_task) {
            throw new BlException(__("Cette tâche n'est pas configurée pour le Live Coding."));
        }

        $ta->update(['seuil_live_coding' => $seuil]);
        $ta->setRelation('tache', $ta->tache);

        $this->mettreAjourTacheProgression($ta);
        $this->lancerLiveCodingSiEligible($ta);
        $ta->refresh();

        $isLaunched = $ta->realisationTaches()->where('is_live_coding', true)->exists();
        $selectedApprenant = is_array($ta->apprenant_live_coding_cache)
            ? ($ta->apprenant_live_coding_cache['apprenant'] ?? null)
            : null;

        return [
            'tache_affectation' => $ta,
            'seuil' => $ta->getSeuilLiveCoding(),
            'progression' => (float) ($ta->pourcentage_realisation_cache ?? 0),
            'live_coding_lance' => $isLaunched,
            'selected_apprenant' => $selectedApprenant,
        ];
    }

};

                $rowItem = [
                    'realisation_tache_id' => $rt->id,
                    'apprenant_id' => $aid,
                    'apprenant_nom' => $app
                        ? (trim(($app->nom ?? '') . ' ' . ($app->prenom ?? '')) ?: (string) $app)
                        : 'Apprenant',
                    'etat_code' => $code,
                    'etat_nom' => $etatNom,
                    'etat_order' => $etatOrder,
                    'date_debut_ts' => $debutCarbon?->timestamp ?? PHP_INT_MAX,
                    'date_debut_label' => $debutCarbon ? $debutCarbon->format('d/m H:i') : '—',
                    'taches_validees_projet' => $validesProjetTaches . ' / ' . $totalProjetTaches,
                    'progression_competence_pct' => $compPct,
                ];

                $realisationsTache[] = $rowItem;
                if ($code === 'IN_PROGRESS') {
                    $apprenantsEnCours[] = $rowItem;
                    /**
     * Met à jour le seuil Live Coding d'une TacheAffectation depuis le widget d'encadrement
     * puis recalcule la progression et lance le Live Coding si le seuil est atteint.
     *
     * @return array<string, mixed>
     */
    public function updateSeuilLiveCodingDepuisWidget(int $tacheAffectationId, int $seuil, $user): array
    {
        if (!$user) {
            throw new AuthorizationException(__('Authentification requise.'));
        }

        if ($seuil < 0 || $seuil > 100) {
            throw new BlException(__('Le seuil Live Coding doit être compris entre 0 et 100 %.'));
        }

        $ta = $this->model->newQuery()
            ->with(['tache', 'affectationProjet.projet', 'realisationTaches.etatRealisationTache.workflowTache'])
            ->find($tacheAffectationId);

        if (!$ta) {
            throw new BlException(__('Affectation de tâche introuvable.'));
        }

        $isAdmin = $user->hasAnyRole([Role::ADMIN_ROLE, 'root']);
        if (!$isAdmin) {
            $isFormateur = $user->hasAnyRole([Role::FORMATEUR_ROLE, Role::ADMIN_FORMATEUR_ROLE, Role::EVALUATEUR_ROLE]);
            $ownerFormateurId = $ta->affectationProjet?->projet?->formateur_id;
            if (!$isFormateur || ($ownerFormateurId && $user->formateur?->id !== $ownerFormateurId && !$user->hasRole(Role::EVALUATEUR_ROLE))) {
                throw new AuthorizationException(__("Vous n'êtes pas autorisé à modifier le seuil Live Coding de cette tâche."));
            }
        }

        if (!$ta->tache?->is_live_coding_task) {
            throw new BlException(__("Cette tâche n'est pas configurée pour le Live Coding."));
        }

        $ta->update(['seuil_live_coding' => $seuil]);
        $ta->setRelation('tache', $ta->tache);

        $this->mettreAjourTacheProgression($ta);
        $this->lancerLiveCodingSiEligible($ta);
        $ta->refresh();

        $isLaunched = $ta->realisationTaches()->where('is_live_coding', true)->exists();
        $selectedApprenant = is_array($ta->apprenant_live_coding_cache)
            ? ($ta->apprenant_live_coding_cache['apprenant'] ?? null)
            : null;

        return [
            'tache_affectation' => $ta,
            'seuil' => $ta->getSeuilLiveCoding(),
            'progression' => (float) ($ta->pourcentage_realisation_cache ?? 0),
            'live_coding_lance' => $isLaunched,
            'selected_apprenant' => $selectedApprenant,
        ];
    }

}
                /**
     * Met à jour le seuil Live Coding d'une TacheAffectation depuis le widget d'encadrement
     * puis recalcule la progression et lance le Live Coding si le seuil est atteint.
     *
     * @return array<string, mixed>
     */
    public function updateSeuilLiveCodingDepuisWidget(int $tacheAffectationId, int $seuil, $user): array
    {
        if (!$user) {
            throw new AuthorizationException(__('Authentification requise.'));
        }

        if ($seuil < 0 || $seuil > 100) {
            throw new BlException(__('Le seuil Live Coding doit être compris entre 0 et 100 %.'));
        }

        $ta = $this->model->newQuery()
            ->with(['tache', 'affectationProjet.projet', 'realisationTaches.etatRealisationTache.workflowTache'])
            ->find($tacheAffectationId);

        if (!$ta) {
            throw new BlException(__('Affectation de tâche introuvable.'));
        }

        $isAdmin = $user->hasAnyRole([Role::ADMIN_ROLE, 'root']);
        if (!$isAdmin) {
            $isFormateur = $user->hasAnyRole([Role::FORMATEUR_ROLE, Role::ADMIN_FORMATEUR_ROLE, Role::EVALUATEUR_ROLE]);
            $ownerFormateurId = $ta->affectationProjet?->projet?->formateur_id;
            if (!$isFormateur || ($ownerFormateurId && $user->formateur?->id !== $ownerFormateurId && !$user->hasRole(Role::EVALUATEUR_ROLE))) {
                throw new AuthorizationException(__("Vous n'êtes pas autorisé à modifier le seuil Live Coding de cette tâche."));
            }
        }

        if (!$ta->tache?->is_live_coding_task) {
            throw new BlException(__("Cette tâche n'est pas configurée pour le Live Coding."));
        }

        $ta->update(['seuil_live_coding' => $seuil]);
        $ta->setRelation('tache', $ta->tache);

        $this->mettreAjourTacheProgression($ta);
        $this->lancerLiveCodingSiEligible($ta);
        $ta->refresh();

        $isLaunched = $ta->realisationTaches()->where('is_live_coding', true)->exists();
        $selectedApprenant = is_array($ta->apprenant_live_coding_cache)
            ? ($ta->apprenant_live_coding_cache['apprenant'] ?? null)
            : null;

        return [
            'tache_affectation' => $ta,
            'seuil' => $ta->getSeuilLiveCoding(),
            'progression' => (float) ($ta->pourcentage_realisation_cache ?? 0),
            'live_coding_lance' => $isLaunched,
            'selected_apprenant' => $selectedApprenant,
        ];
    }

}

            usort($apprenantsEnCours, fn (array $a, array $b) => $a['date_debut_ts'] <=> $b['date_debut_ts']);
            usort($realisationsTache, function (array $a, array $b) {
                if ($a['etat_order'] !== $b['etat_order']) {
                    return $a['etat_order'] <=> $b['etat_order'];
                    /**
     * Met à jour le seuil Live Coding d'une TacheAffectation depuis le widget d'encadrement
     * puis recalcule la progression et lance le Live Coding si le seuil est atteint.
     *
     * @return array<string, mixed>
     */
    public function updateSeuilLiveCodingDepuisWidget(int $tacheAffectationId, int $seuil, $user): array
    {
        if (!$user) {
            throw new AuthorizationException(__('Authentification requise.'));
        }

        if ($seuil < 0 || $seuil > 100) {
            throw new BlException(__('Le seuil Live Coding doit être compris entre 0 et 100 %.'));
        }

        $ta = $this->model->newQuery()
            ->with(['tache', 'affectationProjet.projet', 'realisationTaches.etatRealisationTache.workflowTache'])
            ->find($tacheAffectationId);

        if (!$ta) {
            throw new BlException(__('Affectation de tâche introuvable.'));
        }

        $isAdmin = $user->hasAnyRole([Role::ADMIN_ROLE, 'root']);
        if (!$isAdmin) {
            $isFormateur = $user->hasAnyRole([Role::FORMATEUR_ROLE, Role::ADMIN_FORMATEUR_ROLE, Role::EVALUATEUR_ROLE]);
            $ownerFormateurId = $ta->affectationProjet?->projet?->formateur_id;
            if (!$isFormateur || ($ownerFormateurId && $user->formateur?->id !== $ownerFormateurId && !$user->hasRole(Role::EVALUATEUR_ROLE))) {
                throw new AuthorizationException(__("Vous n'êtes pas autorisé à modifier le seuil Live Coding de cette tâche."));
            }
        }

        if (!$ta->tache?->is_live_coding_task) {
            throw new BlException(__("Cette tâche n'est pas configurée pour le Live Coding."));
        }

        $ta->update(['seuil_live_coding' => $seuil]);
        $ta->setRelation('tache', $ta->tache);

        $this->mettreAjourTacheProgression($ta);
        $this->lancerLiveCodingSiEligible($ta);
        $ta->refresh();

        $isLaunched = $ta->realisationTaches()->where('is_live_coding', true)->exists();
        $selectedApprenant = is_array($ta->apprenant_live_coding_cache)
            ? ($ta->apprenant_live_coding_cache['apprenant'] ?? null)
            : null;

        return [
            'tache_affectation' => $ta,
            'seuil' => $ta->getSeuilLiveCoding(),
            'progression' => (float) ($ta->pourcentage_realisation_cache ?? 0),
            'live_coding_lance' => $isLaunched,
            'selected_apprenant' => $selectedApprenant,
        ];
    }

}
                return $a['date_debut_ts'] <=> $b['date_debut_ts'];
                /**
     * Met à jour le seuil Live Coding d'une TacheAffectation depuis le widget d'encadrement
     * puis recalcule la progression et lance le Live Coding si le seuil est atteint.
     *
     * @return array<string, mixed>
     */
    public function updateSeuilLiveCodingDepuisWidget(int $tacheAffectationId, int $seuil, $user): array
    {
        if (!$user) {
            throw new AuthorizationException(__('Authentification requise.'));
        }

        if ($seuil < 0 || $seuil > 100) {
            throw new BlException(__('Le seuil Live Coding doit être compris entre 0 et 100 %.'));
        }

        $ta = $this->model->newQuery()
            ->with(['tache', 'affectationProjet.projet', 'realisationTaches.etatRealisationTache.workflowTache'])
            ->find($tacheAffectationId);

        if (!$ta) {
            throw new BlException(__('Affectation de tâche introuvable.'));
        }

        $isAdmin = $user->hasAnyRole([Role::ADMIN_ROLE, 'root']);
        if (!$isAdmin) {
            $isFormateur = $user->hasAnyRole([Role::FORMATEUR_ROLE, Role::ADMIN_FORMATEUR_ROLE, Role::EVALUATEUR_ROLE]);
            $ownerFormateurId = $ta->affectationProjet?->projet?->formateur_id;
            if (!$isFormateur || ($ownerFormateurId && $user->formateur?->id !== $ownerFormateurId && !$user->hasRole(Role::EVALUATEUR_ROLE))) {
                throw new AuthorizationException(__("Vous n'êtes pas autorisé à modifier le seuil Live Coding de cette tâche."));
            }
        }

        if (!$ta->tache?->is_live_coding_task) {
            throw new BlException(__("Cette tâche n'est pas configurée pour le Live Coding."));
        }

        $ta->update(['seuil_live_coding' => $seuil]);
        $ta->setRelation('tache', $ta->tache);

        $this->mettreAjourTacheProgression($ta);
        $this->lancerLiveCodingSiEligible($ta);
        $ta->refresh();

        $isLaunched = $ta->realisationTaches()->where('is_live_coding', true)->exists();
        $selectedApprenant = is_array($ta->apprenant_live_coding_cache)
            ? ($ta->apprenant_live_coding_cache['apprenant'] ?? null)
            : null;

        return [
            'tache_affectation' => $ta,
            'seuil' => $ta->getSeuilLiveCoding(),
            'progression' => (float) ($ta->pourcentage_realisation_cache ?? 0),
            'live_coding_lance' => $isLaunched,
            'selected_apprenant' => $selectedApprenant,
        ];
    }

});

            $requisPourSeuil = $activesCount > 0 ? (int) ceil(($seuil * $activesCount) / 100) : 0;
            $manquantsPourSeuil = max(0, $requisPourSeuil - $realiseesCount);

            $items[] = [
                'tache_affectation_id' => $ta->id,
                'affectation_projet_id' => $ta->affectation_projet_id,
                'tache_id' => $ta->tache_id,
                'tache_titre' => $ta->tache?->titre ?? 'Tâche Live Coding',
                'tuto_url' => $ta->tache?->chapitre?->lien ?: null,
                'projet_id' => $ta->affectationProjet?->projet_id,
                'projet_titre' => $ta->affectationProjet?->projet?->titre ?? '-',
                'groupe_id' => $ta->affectationProjet?->groupe_id,
                'groupe_nom' => $ta->affectationProjet?->groupe?->code ?? ($ta->affectationProjet?->groupe?->nom ?? '-'),
                'actives_count' => $activesCount,
                'realisees_count' => $realiseesCount,
                'progression' => $progression,
                'seuil' => $seuil,
                'seuil_atteint' => $seuilAtteint,
                'manquants_pour_seuil' => $manquantsPourSeuil,
                'is_running' => $isRunning,
                'is_collectif_valide' => $isCollectifValide,
                'selected_realisation_tache_id' => $selectedRt?->id,
                'selected_apprenant_nom' => $selectedNom,
                'selected_statut_code' => $selectedCode,
                'apprenants_en_cours' => $apprenantsEnCours,
                'realisations_tache' => $realisationsTache,
            ];
            /**
     * Met à jour le seuil Live Coding d'une TacheAffectation depuis le widget d'encadrement
     * puis recalcule la progression et lance le Live Coding si le seuil est atteint.
     *
     * @return array<string, mixed>
     */
    public function updateSeuilLiveCodingDepuisWidget(int $tacheAffectationId, int $seuil, $user): array
    {
        if (!$user) {
            throw new AuthorizationException(__('Authentification requise.'));
        }

        if ($seuil < 0 || $seuil > 100) {
            throw new BlException(__('Le seuil Live Coding doit être compris entre 0 et 100 %.'));
        }

        $ta = $this->model->newQuery()
            ->with(['tache', 'affectationProjet.projet', 'realisationTaches.etatRealisationTache.workflowTache'])
            ->find($tacheAffectationId);

        if (!$ta) {
            throw new BlException(__('Affectation de tâche introuvable.'));
        }

        $isAdmin = $user->hasAnyRole([Role::ADMIN_ROLE, 'root']);
        if (!$isAdmin) {
            $isFormateur = $user->hasAnyRole([Role::FORMATEUR_ROLE, Role::ADMIN_FORMATEUR_ROLE, Role::EVALUATEUR_ROLE]);
            $ownerFormateurId = $ta->affectationProjet?->projet?->formateur_id;
            if (!$isFormateur || ($ownerFormateurId && $user->formateur?->id !== $ownerFormateurId && !$user->hasRole(Role::EVALUATEUR_ROLE))) {
                throw new AuthorizationException(__("Vous n'êtes pas autorisé à modifier le seuil Live Coding de cette tâche."));
            }
        }

        if (!$ta->tache?->is_live_coding_task) {
            throw new BlException(__("Cette tâche n'est pas configurée pour le Live Coding."));
        }

        $ta->update(['seuil_live_coding' => $seuil]);
        $ta->setRelation('tache', $ta->tache);

        $this->mettreAjourTacheProgression($ta);
        $this->lancerLiveCodingSiEligible($ta);
        $ta->refresh();

        $isLaunched = $ta->realisationTaches()->where('is_live_coding', true)->exists();
        $selectedApprenant = is_array($ta->apprenant_live_coding_cache)
            ? ($ta->apprenant_live_coding_cache['apprenant'] ?? null)
            : null;

        return [
            'tache_affectation' => $ta,
            'seuil' => $ta->getSeuilLiveCoding(),
            'progression' => (float) ($ta->pourcentage_realisation_cache ?? 0),
            'live_coding_lance' => $isLaunched,
            'selected_apprenant' => $selectedApprenant,
        ];
    }

}

        return [
            'has_live_coding_tasks' => true,
            'active_count' => $activeCount,
            'seuil_atteint_count' => $seuilAtteintCount,
            'items' => $items,
        ];
        /**
     * Met à jour le seuil Live Coding d'une TacheAffectation depuis le widget d'encadrement
     * puis recalcule la progression et lance le Live Coding si le seuil est atteint.
     *
     * @return array<string, mixed>
     */
    public function updateSeuilLiveCodingDepuisWidget(int $tacheAffectationId, int $seuil, $user): array
    {
        if (!$user) {
            throw new AuthorizationException(__('Authentification requise.'));
        }

        if ($seuil < 0 || $seuil > 100) {
            throw new BlException(__('Le seuil Live Coding doit être compris entre 0 et 100 %.'));
        }

        $ta = $this->model->newQuery()
            ->with(['tache', 'affectationProjet.projet', 'realisationTaches.etatRealisationTache.workflowTache'])
            ->find($tacheAffectationId);

        if (!$ta) {
            throw new BlException(__('Affectation de tâche introuvable.'));
        }

        $isAdmin = $user->hasAnyRole([Role::ADMIN_ROLE, 'root']);
        if (!$isAdmin) {
            $isFormateur = $user->hasAnyRole([Role::FORMATEUR_ROLE, Role::ADMIN_FORMATEUR_ROLE, Role::EVALUATEUR_ROLE]);
            $ownerFormateurId = $ta->affectationProjet?->projet?->formateur_id;
            if (!$isFormateur || ($ownerFormateurId && $user->formateur?->id !== $ownerFormateurId && !$user->hasRole(Role::EVALUATEUR_ROLE))) {
                throw new AuthorizationException(__("Vous n'êtes pas autorisé à modifier le seuil Live Coding de cette tâche."));
            }
        }

        if (!$ta->tache?->is_live_coding_task) {
            throw new BlException(__("Cette tâche n'est pas configurée pour le Live Coding."));
        }

        $ta->update(['seuil_live_coding' => $seuil]);
        $ta->setRelation('tache', $ta->tache);

        $this->mettreAjourTacheProgression($ta);
        $this->lancerLiveCodingSiEligible($ta);
        $ta->refresh();

        $isLaunched = $ta->realisationTaches()->where('is_live_coding', true)->exists();
        $selectedApprenant = is_array($ta->apprenant_live_coding_cache)
            ? ($ta->apprenant_live_coding_cache['apprenant'] ?? null)
            : null;

        return [
            'tache_affectation' => $ta,
            'seuil' => $ta->getSeuilLiveCoding(),
            'progression' => (float) ($ta->pourcentage_realisation_cache ?? 0),
            'live_coding_lance' => $isLaunched,
            'selected_apprenant' => $selectedApprenant,
        ];
    }

}

    /**
     * Met à jour le seuil Live Coding d'une TacheAffectation depuis le widget d'encadrement
     * puis recalcule la progression et lance le Live Coding si le seuil est atteint.
     *
     * @return array<string, mixed>
     */
    public function updateSeuilLiveCodingDepuisWidget(int $tacheAffectationId, int $seuil, $user): array
    {
        if (!$user) {
            throw new AuthorizationException(__('Authentification requise.'));
        }

        if ($seuil < 0 || $seuil > 100) {
            throw new BlException(__('Le seuil Live Coding doit être compris entre 0 et 100 %.'));
        }

        $ta = $this->model->newQuery()
            ->with(['tache', 'affectationProjet.projet', 'realisationTaches.etatRealisationTache.workflowTache'])
            ->find($tacheAffectationId);

        if (!$ta) {
            throw new BlException(__('Affectation de tâche introuvable.'));
        }

        $isAdmin = $user->hasAnyRole([Role::ADMIN_ROLE, 'root']);
        if (!$isAdmin) {
            $isFormateur = $user->hasAnyRole([Role::FORMATEUR_ROLE, Role::ADMIN_FORMATEUR_ROLE, Role::EVALUATEUR_ROLE]);
            $ownerFormateurId = $ta->affectationProjet?->projet?->formateur_id;
            if (!$isFormateur || ($ownerFormateurId && $user->formateur?->id !== $ownerFormateurId && !$user->hasRole(Role::EVALUATEUR_ROLE))) {
                throw new AuthorizationException(__("Vous n'êtes pas autorisé à modifier le seuil Live Coding de cette tâche."));
            }
        }

        if (!$ta->tache?->is_live_coding_task) {
            throw new BlException(__("Cette tâche n'est pas configurée pour le Live Coding."));
        }

        $ta->update(['seuil_live_coding' => $seuil]);
        $ta->setRelation('tache', $ta->tache);

        $this->mettreAjourTacheProgression($ta);
        $this->lancerLiveCodingSiEligible($ta);
        $ta->refresh();

        $isLaunched = $ta->realisationTaches()->where('is_live_coding', true)->exists();
        $selectedApprenant = is_array($ta->apprenant_live_coding_cache)
            ? ($ta->apprenant_live_coding_cache['apprenant'] ?? null)
            : null;

        return [
            'tache_affectation' => $ta,
            'seuil' => $ta->getSeuilLiveCoding(),
            'progression' => (float) ($ta->pourcentage_realisation_cache ?? 0),
            'live_coding_lance' => $isLaunched,
            'selected_apprenant' => $selectedApprenant,
        ];
    }

}
