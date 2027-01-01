<?php

namespace Modules\PkgRealisationTache\Services\Traits\RealisationTache;

use Modules\PkgRealisationTache\App\Enums\WorkflowTacheEnum;
use Modules\PkgRealisationTache\Models\RealisationTache;

/**
 * Trait dédié aux règles et hooks du cycle de vie de mise à jour (beforeUpdateRules, afterEditRules, afterUpdateRules)
 * pour RealisationTache.
 */
trait RealisationTacheCrudTrait
{
    /**
     * Méthode contenant les règles métier appliquées avant l'édition/mise à jour.
     *
     * @param array $data
     * @param int|string $id
     * @return void
     */
    public function beforeUpdateRules(array &$data, $id = null)
    {
        $id = $id ?? ($data['id'] ?? null);
        $realisationTache = $this->find((int) $id);
        if (!$realisationTache) {
            return;
        }

        // 🔄 Aligner l'état cible sur les états du formateur du projet (notamment en édition de masse multi-formateurs)
        if (!empty($data['etat_realisation_tache_id'])) {
            $projetFormateurId = $realisationTache->realisationProjet?->affectationProjet?->projet?->formateur_id;
            if ($projetFormateurId) {
                $etatCibleBrut = \Modules\PkgRealisationTache\Models\EtatRealisationTache::with('workflowTache')
                    ->find($data['etat_realisation_tache_id']);
                if ($etatCibleBrut && (int) $etatCibleBrut->formateur_id !== (int) $projetFormateurId) {
                    $workflowCode = $etatCibleBrut->resolveWorkflowCode();
                    if ($workflowCode) {
                        $etatDuFormateurProjet = app(\Modules\PkgRealisationTache\Services\EtatRealisationTacheService::class)
                            ->findByFormateurIdAndWorkflowCode((int) $projetFormateurId, $workflowCode);
                        if ($etatDuFormateurProjet) {
                            $data['etat_realisation_tache_id'] = $etatDuFormateurProjet->id;
                        }
                    }
                }
            }
        }

        // 🔄 Sélection manuelle du candidat pour le Live Coding
        if (isset($data['is_live_coding']) && $data['is_live_coding'] == true && !$realisationTache->is_live_coding) {
            $tacheAffectation = $realisationTache->tacheAffectation;
            if ($tacheAffectation) {
                // Désélectionner les autres apprenants de la même tâche (sans les scopes globaux pour éviter l'erreur MySQL 1093)
                RealisationTache::withoutGlobalScopes()
                    ->where('tache_affectation_id', $tacheAffectation->id)
                    ->where('id', '!=', $realisationTache->id)
                    ->where('is_live_coding', true)
                    ->update(['is_live_coding' => false]);
                
                // Mettre à jour le cache sur TacheAffectation
                $tacheAffectation->update([
                    'apprenant_live_coding_cache' => [
                        'apprenant' => (string) $realisationTache->realisationProjet->apprenant,
                        'realisation_tache_id' => $realisationTache->id,
                        'date' => now()->toDateTimeString(),
                    ]
                ]);

                // S'assurer que le candidat passe en READY_FOR_LIVE_CODING
                if (!isset($data['etat_realisation_tache_id'])) {
                    $formateurId = $tacheAffectation?->affectationProjet?->projet?->formateur_id;
                    $etatLiveCoding = \Modules\PkgRealisationTache\Models\EtatRealisationTache::whereHas('workflowTache', fn($q) =>
                        $q->where('code', WorkflowTacheEnum::READY_FOR_LIVE_CODING->value)
                    )->where('formateur_id', $formateurId)->first();
                    
                    if ($etatLiveCoding) {
                        $data['etat_realisation_tache_id'] = $etatLiveCoding->id;
                    }
                }
            }
        }

        // 🛡️ Empêcher la modification directe de la note sur la tâche lorsque l'évaluation passe par les UA
        if (
            array_key_exists('note', $data)
            && !RealisationTacheNoteTrait::isNoteRedistributionSuppressed()
            && ($realisationTache->isPrototypeEvaluation() || $realisationTache->isProjetEvaluation())
        ) {
            $incomingNote = ($data['note'] === '' || $data['note'] === null) ? null : round((float) $data['note'], 2);
            $currentNote = $realisationTache->note !== null ? round((float) $realisationTache->note, 2) : null;
            if ($incomingNote !== $currentNote) {
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'note' => __('La note de cette tâche doit être saisie dans l’onglet d’évaluation UA.'),
                ]);
            }
        }

        // 🛡️ Empêcher la modification de la note si la tâche est en relation avec un projet d'origine note
        if (array_key_exists('note', $data) && $realisationTache->tache && !empty($realisationTache->tache->projet_origine_note_id)) {
            if ($data['note'] != $realisationTache->note) {
                $projetOrigineNom = $realisationTache->tache->projetOrigineNote?->titre ?? 'N/A';
                throw \Illuminate\Validation\ValidationException::withMessages([
                    'note' => "La note de cette tâche est liée au projet d'origine [{$projetOrigineNom}] et ne peut pas être modifiée directement."
                ]);
            }
        }

        // 🛡️ Plafonnement de la note par rapport au barème de la tâche
        if (isset($data['note'])) {
            $tache = $realisationTache->tache;
            if ($tache && $tache->note !== null && $data['note'] > $tache->note) {
                $data['note'] = $tache->note;
            }
        }

        $currentUser = \Illuminate\Support\Facades\Auth::user();
        if (
            $currentUser
            && array_key_exists('remarque_evaluateur', $data)
            && ($data['remarque_evaluateur'] ?? '') !== ($realisationTache->remarque_evaluateur ?? '')
            && !$currentUser->hasRole(\Modules\PkgAutorisation\Models\Role::EVALUATEUR_ROLE)
        ) {
            throw \Illuminate\Validation\ValidationException::withMessages([
                'remarque_evaluateur' => __('Seul un évaluateur peut modifier la remarque évaluateur.'),
            ]);
        }

        $isFormateur = $currentUser ? (
            $currentUser->hasRole(\Modules\PkgAutorisation\Models\Role::FORMATEUR_ROLE) ||
            $currentUser->hasRole(\Modules\PkgAutorisation\Models\Role::ADMIN_FORMATEUR_ROLE) ||
            $currentUser->hasRole('root')
        ) : true;

        // ❌ Bloquer l'état si la tâche a des livrables manquants
        if (
            !$isFormateur &&
            isset($data["etat_realisation_tache_id"]) &&
            ($etat = \Modules\PkgRealisationTache\Models\EtatRealisationTache::find($data["etat_realisation_tache_id"]))
        ) {
            $etatCode = $etat->workflowTache?->code;
            $etatsInterdits = [
                WorkflowTacheEnum::IN_PROGRESS->value,
                WorkflowTacheEnum::TO_APPROVE->value,
                WorkflowTacheEnum::APPROVED->value,
            ];
            $tache = $realisationTache->tache;
            $livrablesTache = $tache->livrables ?? collect();
            $livrablesManquantsTache = collect();

            if ($livrablesTache->isNotEmpty()) {
                $idsLivrables = $livrablesTache->pluck('id');
                $idsLivrablesDeposes = $realisationTache->realisationProjet
                    ->livrablesRealisations()
                    ->whereIn('livrable_id', $idsLivrables)
                    ->pluck('livrable_id');

                $livrablesManquantsTache = $livrablesTache
                    ->filter(fn($livrable) => !$idsLivrablesDeposes->contains($livrable->id))
                    ->map(fn($livrable) => "Tâche : " . ($livrable->titre ?? "Sans titre"));
            }

            if ($livrablesManquantsTache->isNotEmpty() && in_array($etatCode, $etatsInterdits)) {
                $listeManquants = $livrablesManquantsTache
                    ->map(fn($titre) => "• " . $titre)
                    ->join("\n");

                $message = "Impossible de passer à l’état « {$etat->nom} »,\nles livrables suivants sont requis mais non déposés :\n{$listeManquants}";

                throw \Illuminate\Validation\ValidationException::withMessages([
                    'etat_realisation_tache_id' => $message
                ]);
            }
        }

        // 🔄 Règle métier : Protection & automatisme `is_rattrapage` (Unitaire, Inline & Bulk)
        if (array_key_exists('is_rattrapage', $data) && !\Illuminate\Support\Facades\Schema::hasColumn('realisation_taches', 'is_rattrapage')) {
            unset($data['is_rattrapage']);
        }
        if (!$isFormateur && array_key_exists('is_rattrapage', $data)) {
            unset($data['is_rattrapage']);
        }

        if ($isFormateur && !empty($data['etat_realisation_tache_id'])) {
            $etatCibleFormateur = \Modules\PkgRealisationTache\Models\EtatRealisationTache::find($data['etat_realisation_tache_id']);
            if ($etatCibleFormateur?->resolveWorkflowEnum() === WorkflowTacheEnum::EN_RATTRAPAGE) {
                if (
                    \Illuminate\Support\Facades\Schema::hasColumn('realisation_taches', 'is_rattrapage')
                    && !array_key_exists('is_rattrapage', $data)
                ) {
                    $data['is_rattrapage'] = true;
                }
                if (!array_key_exists('note', $data) && $realisationTache->note !== null) {
                    $data['note'] = null;
                }
            }
        }

        // 🔄 Règle métier : Transition depuis l'état ABSENT (délégué au trait)
        $isAutoRedirectionVersRemediation = $this->gererReglesAbsenceAvantUpdate($realisationTache, $data, $isFormateur);

        if (!$isFormateur && !empty($data["etat_realisation_tache_id"])) {
            $etatFinalCible = \Modules\PkgRealisationTache\Models\EtatRealisationTache::find($data["etat_realisation_tache_id"]);
            $etatFinalCibleEnum = $etatFinalCible?->resolveWorkflowEnum();
            $codeFinalCible = $etatFinalCibleEnum?->value ?? optional($etatFinalCible?->workflowTache)->code;
            $etatActuelEnum = $realisationTache->etatRealisationTache?->resolveWorkflowEnum();
            $etatActuelCode = $etatActuelEnum?->value ?? optional($realisationTache->etatRealisationTache?->workflowTache)->code;
            $isDemandeRemediationVolontaire = $etatFinalCibleEnum === WorkflowTacheEnum::BESOIN_AIDE;
            $isLiveCodingPresenterTransition = (bool) $realisationTache->is_live_coding
                && in_array($codeFinalCible, [
                    WorkflowTacheEnum::IN_LIVE_CODING->value,
                    WorkflowTacheEnum::A_VALIDER_LIVE_CODING->value,
                ], true);

            // Règle stricte EN_RATTRAPAGE : l'apprenant peut passer uniquement à Prêt pour Live Coding (jamais En cours)
            $isSortieAutoriseeDepuisRattrapage = false;
            if (
                $etatActuelEnum === WorkflowTacheEnum::EN_RATTRAPAGE
                && $realisationTache->etat_realisation_tache_id != $data['etat_realisation_tache_id']
            ) {
                $allowedFromRattrapage = WorkflowTacheEnum::apprenantAllowedTransitionsFrom($etatActuelEnum) ?? [];
                if (!in_array($codeFinalCible, $allowedFromRattrapage, true)) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'etat_realisation_tache_id' => __('En état En rattrapage, vous pouvez uniquement passer la tâche à « Prêt pour Live Coding ».'),
                    ]);
                }
                $isSortieAutoriseeDepuisRattrapage = ($etatFinalCibleEnum === WorkflowTacheEnum::READY_FOR_LIVE_CODING);
            }

            // Vérifier les permissions formateur de l'état cible (hors demande volontaire BESOIN_AIDE, transitions présentateur LC et sortie rattrapage)
            if ($etatFinalCible) {
                if (
                    $etatFinalCible->is_editable_only_by_formateur
                    && !$isFormateur
                    && !$isAutoRedirectionVersRemediation
                    && !$isDemandeRemediationVolontaire
                    && !$isLiveCodingPresenterTransition
                    && !$isSortieAutoriseeDepuisRattrapage
                ) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'etat_realisation_tache_id' => "Seul un formateur peut affecter cet état de tâche."
                    ]);
                }
                // ✅ Vérifie le respect de la priorité selon le workflow
                if ($this->workflowExigeRespectDesPriorites($codeFinalCible)) {
                    $this->verifierTachesMoinsPrioritairesTerminees($realisationTache, $codeFinalCible);
                }
            }

            // Vérification si l'état actuel existe et est modifiable uniquement par un formateur
            if ($realisationTache->etatRealisationTache) {
                $isTransitionDepuisAbsent = ($etatActuelEnum === WorkflowTacheEnum::ABSENT);
                $isSortieAutoriseeDepuisAbsent = $isTransitionDepuisAbsent && ($isAutoRedirectionVersRemediation || $etatFinalCibleEnum === WorkflowTacheEnum::IN_PROGRESS);
                $isSortieLiveCodingPresenter = $isLiveCodingPresenterTransition
                    && in_array($etatActuelCode, WorkflowTacheEnum::liveCodingActiveValues(), true);
                if (
                    $realisationTache->etatRealisationTache->is_editable_only_by_formateur
                    && $realisationTache->etatRealisationTache->id != $data["etat_realisation_tache_id"]
                    && !$isFormateur
                    && !$isSortieAutoriseeDepuisAbsent
                    && !$isSortieLiveCodingPresenter
                    && !$isSortieAutoriseeDepuisRattrapage
                ) {
                    throw \Illuminate\Validation\ValidationException::withMessages([
                        'etat_realisation_tache_id' => "Cet état de projet doit être modifié par le formateur."
                    ]);
                }
            }
        }

        if ($currentUser && $currentUser->hasRole(\Modules\PkgAutorisation\Models\Role::FORMATEUR_ROLE)) {
            $user = $currentUser;
            $affectationProjet = $realisationTache->realisationProjet?->affectationProjet;
            $projetFormateurId = $affectationProjet?->projet?->formateur_id;
            $isProjectFormateur = $projetFormateurId !== null
                && $user->formateur !== null
                && (int) $projetFormateurId === (int) $user->formateur->id;
            $isAdminOrRoot = $user->hasAnyRole([
                \Modules\PkgAutorisation\Models\Role::ADMIN_FORMATEUR_ROLE,
                'root',
            ]);

            if (!$isProjectFormateur && !$isAdminOrRoot) {
                $evaluateurs = $affectationProjet?->evaluateurs?->pluck('id') ?? collect();

                if ($evaluateurs->isNotEmpty() && $evaluateurs->doesntContain($user->evaluateur?->id)) {
                    throw new \Modules\Core\App\Exceptions\BlException("Le formateur n'est pas parmi les évaluateurs de ce projet.");
                }
            }
        }

        // Historique des modifications
        $historiqueRealisationTacheService = new \Modules\PkgRealisationTache\Services\HistoriqueRealisationTacheService();
        $historiqueRealisationTacheService->enregistrerChangement($realisationTache, $data);
        $this->mettreAJourEtatRevisionSiRemarqueModifiee($realisationTache, $data);

        // Sprint 5 : Horodatage automatique entrée file & démarrage Live Coding (Tâches N2 Prototype)
        $isPrototypeN2 = $realisationTache->isPrototype() || optional($realisationTache->tache?->phaseEvaluation)->code === 'N2';
        if ($isPrototypeN2 && isset($data['etat_realisation_tache_id']) && $data['etat_realisation_tache_id'] != $realisationTache->etat_realisation_tache_id) {
            $nouvelEtat = \Modules\PkgRealisationTache\Models\EtatRealisationTache::find($data['etat_realisation_tache_id']);
            $nouveauWfCode = optional($nouvelEtat?->workflowTache)->code;
            if ($nouveauWfCode === WorkflowTacheEnum::READY_FOR_LIVE_CODING->value) {
                $data['cache_date_entree_file'] = now();
            } elseif ($nouveauWfCode === WorkflowTacheEnum::IN_LIVE_CODING->value) {
                $data['cache_date_debut_live_coding'] = now();
                $dateEntree = $realisationTache->cache_date_entree_file ?? $realisationTache->updated_at ?? now();
                $data['cache_delai_attente_minutes'] = max(0, (int) \Carbon\Carbon::parse($dateEntree)->diffInMinutes(now()));
            }
        }
    }

    /**
     * Affectation de dateDebut = now() lors de la première édition.
     *
     * @param mixed $realisationTache
     * @param int|string $id
     */
    public function afterEditRules($realisationTache, $id)
    {
        if (is_null($realisationTache->dateDebut)) {
            $realisationTache->dateDebut = now();
            $realisationTache->saveQuietly();
        }
    }

    /**
     * Règles appliquées après la mise à jour d'une RealisationTache.
     *
     * @param RealisationTache $realisationTache
     * @return void
     */
    public function afterUpdateRules(RealisationTache $realisationTache): void
    {
        if ($realisationTache->wasChanged('etat_realisation_tache_id')) {
            $realisationTache->load('etatRealisationTache.workflowTache', 'etatRealisationTache.sysColor');
        }

        if ($realisationTache->wasChanged('note') && !RealisationTacheNoteTrait::isNoteRedistributionSuppressed()) {
            $realisationTache->loadMissing('tache.phaseEvaluation');
            $this->syncRealisationPrototypeEtProjetAvecMobilisations($realisationTache);

            if ($realisationTache->isPrototypeEvaluation()) {
                $this->repartirNoteDansRealisationUaPrototypes($realisationTache);
            }
            if ($realisationTache->isProjetEvaluation()) {
                $this->repartirNoteDansRealisationUaProjets($realisationTache);
            }
        }

        // 🔄 Synchronisation automatique du suivi d'accompagnement dans la table suivi_accompagnements (délégué au trait)
        $this->synchroniserRemediationApresUpdate($realisationTache);

        // 🔄 Synchronisation post-Live Coding (sans jamais annuler les demandes volontaires BESOIN_AIDE)
        if ($realisationTache->wasChanged('etat_realisation_tache_id') || $realisationTache->wasChanged('is_live_coding')) {
            $formateurId = $realisationTache->realisationProjet?->affectationProjet?->projet?->formateur_id;
            if (method_exists($this, 'synchroniserRemediationPostLiveCoding')) {
                try {
                    $this->synchroniserRemediationPostLiveCoding($formateurId);
                } catch (\Throwable $e) {
                    // Éviter de bloquer l'enregistrement
                }
            }
        }

        // 🔄 Propagation automatique de l'absence, notifications apprenant et recalcul Live Coding
        $etatChanged = $realisationTache->wasChanged('etat_realisation_tache_id');
        $liveCodingSelected = $realisationTache->wasChanged('is_live_coding') && (bool) $realisationTache->is_live_coding;

        if ($etatChanged || $liveCodingSelected) {
            $wfCode = null;
            if ($etatChanged) {
                $nouvelEtat = \Modules\PkgRealisationTache\Models\EtatRealisationTache::with('workflowTache')->find($realisationTache->etat_realisation_tache_id);
                $wfCode = optional($nouvelEtat?->workflowTache)->code;
            }

            $realisationTache->loadMissing([
                'tache:id,titre',
                'realisationProjet.apprenant:id,nom,prenom,user_id',
                'realisationProjet.affectationProjet.projet.formateur:id,user_id',
            ]);
            $apprenant = $realisationTache->realisationProjet?->apprenant;
            $apprenantUserId = $apprenant?->user_id;
            $tacheTitre = (string) ($realisationTache->tache?->titre ?? __('Tâche'));
            $notifService = app(\Modules\PkgNotification\Services\NotificationService::class);

            if ($etatChanged && $wfCode === WorkflowTacheEnum::BESOIN_AIDE->value) {
                $trainerUserId = $realisationTache->realisationProjet?->affectationProjet?->projet?->formateur?->user_id
                    ?? $nouvelEtat?->formateur?->user_id;
                $apprenantNom = $apprenant
                    ? (trim(($apprenant->nom ?? '') . ' ' . ($apprenant->prenom ?? '')) ?: (string) $apprenant)
                    : __('Un apprenant');

                $notifService->notifyTrainerBesoinAideSafe(
                    $trainerUserId ? (int) $trainerUserId : null,
                    (int) ($realisationTache->tache_id ?? 0),
                    $tacheTitre,
                    (int) $realisationTache->id,
                    (int) ($apprenant?->id ?? 0),
                    $apprenantNom,
                    $realisationTache->realisationProjet?->affectation_projet_id
                        ? (int) $realisationTache->realisationProjet->affectation_projet_id
                        : null
                );
            }

            if ($apprenantUserId) {
                $taskLink = \Modules\PkgNotification\Services\NotificationService::realisationTacheLink((int) $realisationTache->id);

                if ($liveCodingSelected || in_array($wfCode, WorkflowTacheEnum::liveCodingActiveValues(), true)) {
                    $notifService->notifyLearnerSafe(
                        (int) $apprenantUserId,
                        __('Passage en Live Coding : :titre', ['titre' => $tacheTitre]),
                        $wfCode === WorkflowTacheEnum::IN_LIVE_CODING->value
                            ? __('Votre passage en Live Coding a démarré sur la tâche « :titre ».', ['titre' => $tacheTitre])
                            : __('Vous êtes appelé(e) pour passer en Live Coding sur la tâche « :titre ».', ['titre' => $tacheTitre]),
                        ['lien' => $taskLink, 'realisationTache' => (int) $realisationTache->id],
                        \Modules\PkgNotification\Enums\NotificationType::LIVE_CODING->value,
                        \Modules\PkgNotification\Services\NotificationService::PRIORITY_HIGH,
                        true,
                        "live_coding:{$realisationTache->id}"
                    );
                } elseif ($wfCode === WorkflowTacheEnum::NOT_VALIDATED->value) {
                    $notifService->notifyLearnerSafe(
                        (int) $apprenantUserId,
                        __('Tâche non validée : :titre', ['titre' => $tacheTitre]),
                        __('Votre tâche « :titre » a été marquée comme non validée. Consultez votre formateur ou le chat.', ['titre' => $tacheTitre]),
                        ['lien' => $taskLink, 'realisationTache' => (int) $realisationTache->id],
                        \Modules\PkgNotification\Enums\NotificationType::TACHE_REJETEE->value,
                        \Modules\PkgNotification\Services\NotificationService::PRIORITY_HIGH,
                        true,
                        'etat_alerte:' . $realisationTache->id . ':' . WorkflowTacheEnum::NOT_VALIDATED->value
                    );
                } elseif ($wfCode === WorkflowTacheEnum::REVISION_NECESSAIRE->value) {
                    $notifService->notifyLearnerSafe(
                        (int) $apprenantUserId,
                        __('Révision demandée : :titre', ['titre' => $tacheTitre]),
                        __('Des corrections sont demandées sur votre tâche « :titre ».', ['titre' => $tacheTitre]),
                        ['lien' => $taskLink, 'realisationTache' => (int) $realisationTache->id],
                        \Modules\PkgNotification\Enums\NotificationType::REVISION_TACHE->value,
                        \Modules\PkgNotification\Services\NotificationService::PRIORITY_HIGH,
                        true,
                        'etat_alerte:' . $realisationTache->id . ':' . WorkflowTacheEnum::REVISION_NECESSAIRE->value
                    );
                }
            }

            if ($etatChanged) {
                if ($wfCode === WorkflowTacheEnum::IN_PROGRESS->value) {
                    $this->propagerEtatAbsentPourTacheSuivante($realisationTache);
                }

                if ($realisationTache->tache_affectation_id) {
                    $ta = \Modules\PkgRealisationTache\Models\TacheAffectation::with([
                        'tache',
                        'affectationProjet.projet',
                        'realisationTaches.etatRealisationTache.workflowTache',
                    ])->find($realisationTache->tache_affectation_id);

                    if ($ta) {
                        $taService = app(\Modules\PkgRealisationTache\Services\TacheAffectationService::class);
                        $taService->mettreAjourTacheProgression($ta);
                        if (!in_array($wfCode, WorkflowTacheEnum::liveCodingValues(), true)) {
                            $ta->load(['tache', 'affectationProjet.projet', 'realisationTaches.etatRealisationTache.workflowTache']);
                            $taService->lancerLiveCodingSiEligible($ta);
                        }
                    }
                }
            }
        }
    }
}
