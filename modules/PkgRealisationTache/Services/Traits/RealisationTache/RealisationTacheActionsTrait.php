<?php

namespace Modules\PkgRealisationTache\Services\Traits\RealisationTache;

use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgRealisationTache\App\Enums\WorkflowTacheEnum;
use Modules\PkgRealisationTache\Models\EtatRealisationTache;
use Modules\PkgRealisationTache\Models\RealisationTache;
use Modules\PkgRealisationTache\Services\WorkflowTacheService;

/**
 * Trait dédié aux actions manuelles, initialisation de tâche et gestion des remarques formateur.
 */
trait RealisationTacheActionsTrait
{
    /**
     * Initialise une RealisationTache pour un apprenant et crée les évaluations liées si nécessaire.
     * 
     * @param \Modules\PkgCreationTache\Models\Tache $tache
     * @param \Modules\PkgRealisationProjets\Models\RealisationProjet $realisationProjet
     * @param \Modules\PkgRealisationTache\Models\EtatRealisationTache|null $etatInitial
     * @return RealisationTache|null
     */
    public function initialiserRealisationTache($tache, $realisationProjet, $etatInitial = null)
    {
        // 1. Vérification d'existence
        if ($this->existsForTacheAndProject($tache->id, $realisationProjet->id)) {
            return null;
        }

        // 2. Création de la RealisationTache
        $realisationTache = $this->create([
            'tache_id' => $tache->id,
            'realisation_projet_id' => $realisationProjet->id,
            'etat_realisation_tache_id' => $etatInitial?->id,
            'dateDebut' => $tache->dateDebut,
            'dateFin' => $tache->dateFin,
        ]);

        if (!$realisationTache) {
            return null;
        }

        // 3. Création des Évaluations liées (si évaluateurs assignés)
        $affectation = $realisationProjet->affectationProjet;
        if ($affectation && $affectation->evaluateurs && $affectation->evaluateurs->isNotEmpty()) {
            $evaluationTacheService = app(\Modules\PkgEvaluateurs\Services\EvaluationRealisationTacheService::class);
            foreach ($affectation->evaluateurs as $evaluateur) {
                $evaluationProjet = \Modules\PkgEvaluateurs\Models\EvaluationRealisationProjet::firstWhere([
                    'realisation_projet_id' => $realisationProjet->id,
                    'evaluateur_id' => $evaluateur->id,
                ]);

                if ($evaluationProjet) {
                    $evaluationTacheService->create([
                        'realisation_tache_id' => $realisationTache->id,
                        'evaluateur_id' => $evaluateur->id,
                        'evaluation_realisation_projet_id' => $evaluationProjet->id,
                    ]);
                }
            }
        }

        return $realisationTache;
    }

    /**
     * Liste des codes de workflows imposant une validation de priorité après la modification.
     */
    protected function workflowExigeRespectDesPriorites(?string $workflowCode): bool
    {
        if (!$workflowCode) {
            return false;
        }

        $workflowsBloquants = [
            WorkflowTacheEnum::IN_PROGRESS->value,
            WorkflowTacheEnum::TO_APPROVE->value,
            WorkflowTacheEnum::APPROVED->value,
        ];

        return in_array($workflowCode, $workflowsBloquants, true);
    }

    /**
     * Vérifie que toutes les tâches de priorité inférieure soient terminées.
     */
    protected function verifierTachesMoinsPrioritairesTerminees(RealisationTache $realisationTache, $workflowCode): void
    {
        if (!$this->workflowExigeRespectDesPriorites($workflowCode)) {
            return;
        }

        $realisationTache->loadMissing('etatRealisationTache.workflowTache', 'tache');

        $projetId = $realisationTache->realisation_projet_id;
        $prioriteActuelle = $realisationTache->tache?->priorite ?? null;

        if ($prioriteActuelle === null) {
            return;
        }

        $etatsFinaux = [
            WorkflowTacheEnum::APPROVED->value,
            WorkflowTacheEnum::TO_APPROVE->value,
            WorkflowTacheEnum::READY_FOR_LIVE_CODING->value,
            WorkflowTacheEnum::NOT_VALIDATED->value,
            WorkflowTacheEnum::VALIDE_INTERMEDIAIRE->value,
        ];

        $tachesBloquantes = RealisationTache::where('realisation_projet_id', $projetId)
            ->whereHas('tache', function ($query) use ($prioriteActuelle) {
                $query->whereNotNull('priorite')->where('priorite', '<', $prioriteActuelle);
            })
            ->where(function ($query) use ($etatsFinaux) {
                $query->whereDoesntHave('etatRealisationTache')
                    ->orWhereHas('etatRealisationTache.workflowTache', function ($q) use ($etatsFinaux) {
                        $q->whereNotIn('code', $etatsFinaux);
                    });
            })
            ->with('tache')
            ->get();

        if ($tachesBloquantes->isNotEmpty()) {
            $nomsTaches = $tachesBloquantes->pluck('tache.titre')->filter()->map(fn($nom) => "<li>" . e($nom) . "</li>")->join('');

            throw ValidationException::withMessages([
                'etat_realisation_tache_id' => "<p>Impossible de passer à cet état : les tâches plus prioritaires suivantes ne sont pas encore terminées</p><ul>$nomsTaches</ul>"
            ]);
        }
    }

    /**
     * Helper pour normaliser une remarque.
     */
    public function normalizeRemarque(?string $value): ?string
    {
        if ($value === null) {
            return null;
        }

        $clean = trim(strip_tags($value));
        return $clean === '' ? null : $value;
    }

    /**
     * Met à jour l’état de la tâche si une remarque formateur est ajoutée ou modifiée.
     */
    public function mettreAJourEtatRevisionSiRemarqueModifiee(RealisationTache $record, array &$data): void
    {
        if (!Auth::user()?->hasRole(Role::FORMATEUR_ROLE)) {
            return;
        }

        if (!array_key_exists('remarques_formateur', $data)) {
            return;
        }

        $current = $this->normalizeRemarque($record->remarques_formateur);
        $incoming = $this->normalizeRemarque($data['remarques_formateur'] ?? null);
        if ($current === $incoming) {
            return;
        }

        // 🔒 Ne pas modifier si le formateur a explicitement changé l'état
        if (array_key_exists('etat_realisation_tache_id', $data)) {
            $etatActuelId = (string) ($record->etat_realisation_tache_id ?? '');
            $nouvelEtatId = trim((string) ($data['etat_realisation_tache_id'] ?? ''));

            if ($nouvelEtatId !== '' && $nouvelEtatId != $etatActuelId) {
                return;
            }
        }

        // Ne pas modifier si la tâche est déjà en révision
        if ($record->etatRealisationTache?->workflowTache->code === WorkflowTacheEnum::REVISION_NECESSAIRE->value) {
            return;
        }

        // Ne pas modifier si la tâche est déjà dans un état final
        if (in_array($record->etatRealisationTache?->workflowTache->code, WorkflowTacheEnum::finalValues(), true)) {
            return;
        }

        $formateurId = $record->realisationProjet?->affectationProjet?->projet?->formateur_id
            ?? Auth::user()?->formateur?->id;

        $etatRevision = $this->resolveOrCreateEtatRevision($formateurId ? (int) $formateurId : null);

        $data['etat_realisation_tache_id'] = $etatRevision->id;
    }

    /**
     * Résout ou crée l'état « Révision nécessaire » (`REVISION_NECESSAIRE`) pour un formateur donné.
     */
    public function resolveOrCreateEtatRevision(?int $formateurId = null): EtatRealisationTache
    {
        $wk = (new WorkflowTacheService())->getOrCreateWorkflowRevision();
        $resolvedFormateurId = $formateurId ?: Auth::user()?->formateur?->id;

        $query = EtatRealisationTache::query()->where('workflow_tache_id', $wk->id);
        if ($resolvedFormateurId) {
            return EtatRealisationTache::firstOrCreate([
                'workflow_tache_id' => $wk->id,
                'formateur_id' => (int) $resolvedFormateurId,
            ], [
                'nom' => $wk->titre,
                'description' => $wk->description,
                'is_editable_only_by_formateur' => false,
                'sys_color_id' => $wk->sys_color_id,
            ]);
        }

        return $query->first() ?? EtatRealisationTache::create([
            'workflow_tache_id' => $wk->id,
            'nom' => $wk->titre,
            'description' => $wk->description,
            'is_editable_only_by_formateur' => false,
            'sys_color_id' => $wk->sys_color_id,
            'reference' => 'ETAT-REV-' . $wk->id,
        ]);
    }

    /**
     * Synchronise les objets de réalisation de compétences (RealisationUaPrototype/Projet) pour cette tâche.
     *
     * @param RealisationTache $realisationTache
     * @return void
     */
    public function syncRealisationPrototypeEtProjetAvecMobilisations(RealisationTache $realisationTache): void
    {
        $realisationTache->loadMissing([
            'tache.phaseEvaluation',
            'realisationProjet.affectationProjet.projet.mobilisationUas',
            'realisationProjet.apprenant'
        ]);

        $tache = $realisationTache->tache;
        if (!$tache) {
            return;
        }

        $code = $tache->phaseEvaluation?->code;
        $isPrototypeEval = $code === 'N2' || (bool) ($tache->is_live_coding_task ?? false);
        $isProjetEval = $code === 'N3';
        if (!$isPrototypeEval && !$isProjetEval) {
            return;
        }

        $mobilisations = $realisationTache->realisationProjet?->affectationProjet?->projet?->mobilisationUas ?? collect();
        $validUaIds = $mobilisations->pluck('unite_apprentissage_id')->toArray();

        $realisationUaService = app(\Modules\PkgApprentissage\Services\RealisationUaService::class);
        $realisationUaProjetService = app(\Modules\PkgApprentissage\Services\RealisationUaProjetService::class);
        $realisationUaPrototypeService = app(\Modules\PkgApprentissage\Services\RealisationUaPrototypeService::class);

        // A. NETTOYAGE : Supprimer les ponts vers des UA qui ne sont plus mobilisées
        if ($isPrototypeEval) {
            \Modules\PkgApprentissage\Models\RealisationUaPrototype::where('realisation_tache_id', $realisationTache->id)
                ->whereHas('realisationUa', function ($q) use ($validUaIds) {
                    $q->whereNotIn('unite_apprentissage_id', $validUaIds);
                })->delete();
        }
        if ($isProjetEval) {
            \Modules\PkgApprentissage\Models\RealisationUaProjet::where('realisation_tache_id', $realisationTache->id)
                ->whereHas('realisationUa', function ($q) use ($validUaIds) {
                    $q->whereNotIn('unite_apprentissage_id', $validUaIds);
                })->delete();
        }

        // B. AJOUT / MISE À JOUR BARÈME : Créer les ponts manquants en préchargeant par lot (zéro N+1)
        $apprenantId = $realisationTache->realisationProjet?->apprenant_id;
        if (!$apprenantId || $mobilisations->isEmpty()) {
            return;
        }

        $existingUas = \Modules\PkgApprentissage\Models\RealisationUa::query()
            ->whereIn('unite_apprentissage_id', $validUaIds)
            ->whereHas('realisationMicroCompetence', static fn ($q) => $q->where('apprenant_id', $apprenantId))
            ->get(['id', 'unite_apprentissage_id'])
            ->keyBy('unite_apprentissage_id');

        $existingProtos = $isPrototypeEval
            ? \Modules\PkgApprentissage\Models\RealisationUaPrototype::query()
                ->where('realisation_tache_id', $realisationTache->id)
                ->get(['id', 'realisation_ua_id', 'bareme'])
                ->keyBy('realisation_ua_id')
            : collect();

        $existingProjets = $isProjetEval
            ? \Modules\PkgApprentissage\Models\RealisationUaProjet::query()
                ->where('realisation_tache_id', $realisationTache->id)
                ->get(['id', 'realisation_ua_id', 'bareme'])
                ->keyBy('realisation_ua_id')
            : collect();

        foreach ($mobilisations as $mobilisation) {
            $realisationUA = $existingUas->get($mobilisation->unite_apprentissage_id)
                ?? $realisationUaService->getOrCreateApprenant(
                    $apprenantId,
                    $mobilisation->unite_apprentissage_id
                );

            if ($isPrototypeEval) {
                $existingProto = $existingProtos->get($realisationUA->id);
                $targetBaremeProto = $mobilisation->bareme_evaluation_prototype ?? 0;

                if (!$existingProto) {
                    $realisationUaPrototypeService->create([
                        'realisation_tache_id' => $realisationTache->id,
                        'realisation_ua_id' => $realisationUA->id,
                        'bareme' => $targetBaremeProto,
                    ]);
                } elseif ((float) ($existingProto->bareme ?? 0) <= 0 && (float) $targetBaremeProto > 0) {
                    $existingProto->bareme = $targetBaremeProto;
                    $existingProto->saveQuietly();
                }
            }
            if ($isProjetEval) {
                $existingProjet = $existingProjets->get($realisationUA->id);
                $targetBaremeProjet = $mobilisation->bareme_evaluation_projet ?? 0;

                if (!$existingProjet) {
                    $realisationUaProjetService->create([
                        'realisation_tache_id' => $realisationTache->id,
                        'realisation_ua_id' => $realisationUA->id,
                        'bareme' => $targetBaremeProjet,
                    ]);
                } elseif ((float) ($existingProjet->bareme ?? 0) <= 0 && (float) $targetBaremeProjet > 0) {
                    $existingProjet->bareme = $targetBaremeProjet;
                    $existingProjet->saveQuietly();
                }
            }
        }
    }
}