<?php

namespace Modules\PkgCreationTache\Services\Traits\Tache;

use Modules\PkgCompetences\App\Enums\TypeChapitreEnum;
use Modules\PkgCreationTache\Models\PhaseProjet;
use Modules\PkgCreationTache\Models\Tache;

/**
 * Trait TacheActionsTrait
 * 
 * Actions métier spécifiques et helpers de génération.
 */
trait TacheActionsTrait
{
    /**
     * Crée les tâches de type Tutoriel (N1) associées aux chapitres d'une UA.
     * 
     * Cette méthode génère automatiquement une tâche N1 pour chaque chapitre de l'UA fournie.
     * Les tâches sont créées dans la phase APPRENTISSAGE avec la phase d'évaluation N1.
     * 
     * @param int $projetId L'identifiant du projet.
     * @param mixed $ua L'Unité d'Apprentissage (objet ou ID).
     * @return void
     */
    public function createN1TutorielsTasksFromUa($projetId, $ua)
    {
        if (is_numeric($ua)) {
            $ua = \Modules\PkgCompetences\Models\UniteApprentissage::with('chapitres')->find($ua);
        }

        if (!$ua || $ua->chapitres->isEmpty())
            return;

        $phaseN1Id = \Modules\PkgCompetences\Models\PhaseEvaluation::where('code', 'N1')->value('id');
        $phaseApprentissage = PhaseProjet::where('reference', 'APPRENTISSAGE')->first();
        $phaseProjetId = $phaseApprentissage ? $phaseApprentissage->id : null;

        $ordre = 1;
        $maxOrdrePhase = 0;

        if ($phaseProjetId) {
            $maxOrdrePhase = Tache::where('projet_id', $projetId)
                ->where('phase_projet_id', $phaseProjetId)->max('ordre');
        }

        if ($maxOrdrePhase) {
            $ordre = $maxOrdrePhase + 1;
        } else {
            $maxOrdrePrecedent = 0;
            if ($phaseApprentissage) {
                $previousPhaseIds = PhaseProjet::where('ordre', '<', $phaseApprentissage->ordre)->pluck('id');
                if ($previousPhaseIds->isNotEmpty()) {
                    $maxOrdrePrecedent = Tache::where('projet_id', $projetId)
                        ->whereIn('phase_projet_id', $previousPhaseIds)->max('ordre');
                }
            }
            $ordre = $maxOrdrePrecedent ? $maxOrdrePrecedent + 1 : 1;
        }

        $chapitres = $ua->chapitres()
            ->orderByRaw('CASE WHEN etape IS NOT NULL THEN 0 ELSE 1 END ASC')
            ->orderBy('etape', 'asc')
            ->orderBy('ordre', 'asc')
            ->orderBy('id', 'asc')
            ->get();

        foreach ($chapitres as $chapitre) {
            if ($chapitre->is_imitation_ua) {
                continue;
            }
            $typeEnum = TypeChapitreEnum::tryFrom((string) ($chapitre->type_chapitre ?? TypeChapitreEnum::DEFAULT))
                ?? TypeChapitreEnum::TUTO_ISOLE;
            $titreTache = Tache::formatDisplayTitle($chapitre->nom, $typeEnum->label());
            $legacyPrefixedTitle = $typeEnum->label() . ' : ' . $chapitre->nom;

            $exists = Tache::where('projet_id', $projetId)
                ->where(function ($q) use ($chapitre, $titreTache, $legacyPrefixedTitle) {
                    $q->where('chapitre_id', $chapitre->id)
                      ->orWhere('titre', $titreTache)
                      ->orWhere('titre', $legacyPrefixedTitle)
                      ->orWhere('titre', 'Tutoriel : ' . $chapitre->nom);
                })
                ->exists();

            if (!$exists) {
                $this->create([
                    'projet_id' => $projetId,
                    'titre' => $titreTache,
                    'description' => "",
                    'phase_evaluation_id' => $phaseN1Id,
                    'priorite' => $ordre,
                    'ordre' => $ordre,
                    'chapitre_id' => $chapitre->id,
                    'phase_projet_id' => $phaseProjetId
                ]);
                $ordre++;
            }
        }
    }

    /**
     * Crée la tâche d'imitation (N1) associée au chapitre d'imitation d'une UA.
     * 
     * @param int $projetId L'identifiant du projet.
     * @param mixed $ua L'Unité d'Apprentissage (objet ou ID).
     * @return void
     */
    public function createN1ImitationTaskFromUa($projetId, $ua)
    {
        if (is_numeric($ua)) {
            $ua = \Modules\PkgCompetences\Models\UniteApprentissage::find($ua);
        }

        if (!$ua) return;

        $chapitreService = new \Modules\PkgCompetences\Services\ChapitreService();
        $chapitreImitation = $chapitreService->getOrCreateImitationChapitre($ua->id);

        $phaseN1Id = \Modules\PkgCompetences\Models\PhaseEvaluation::where('code', 'N1')->value('id');
        $phaseApprentissage = PhaseProjet::where('reference', 'APPRENTISSAGE')->first();
        $phaseProjetId = $phaseApprentissage ? $phaseApprentissage->id : null;

        $ordre = 1;
        $maxOrdrePhase = 0;

        if ($phaseProjetId) {
            $maxOrdrePhase = Tache::where('projet_id', $projetId)
                ->where('phase_projet_id', $phaseProjetId)->max('ordre');
        }

        if ($maxOrdrePhase) {
            $ordre = $maxOrdrePhase + 1;
        } else {
            $maxOrdrePrecedent = 0;
            if ($phaseApprentissage) {
                $previousPhaseIds = PhaseProjet::where('ordre', '<', $phaseApprentissage->ordre)->pluck('id');
                if ($previousPhaseIds->isNotEmpty()) {
                    $maxOrdrePrecedent = Tache::where('projet_id', $projetId)
                        ->whereIn('phase_projet_id', $previousPhaseIds)->max('ordre');
                }
            }
            $ordre = $maxOrdrePrecedent ? $maxOrdrePrecedent + 1 : 1;
        }

        $titreImitation = 'Tutoriel ' . $ua->code . ' : ' . $ua->nom;
        $exists = Tache::where('projet_id', $projetId)
            ->where('titre', $titreImitation)->exists();

        if (!$exists) {
            $this->create([
                'projet_id' => $projetId,
                'titre' => $titreImitation,
                'description' => "Cette tâche d'imitation est ajoutée pour les apprenants n'ayant pas encore terminé ce chapitre. Veuillez créer l'imitation pour cette Unité d'Apprentissage.",
                'phase_evaluation_id' => $phaseN1Id,
                'priorite' => $ordre,
                'ordre' => $ordre,
                'chapitre_id' => $chapitreImitation->id,
                'phase_projet_id' => $phaseProjetId
            ]);
        }
    }

    /**
     * Crée automatiquement deux tâches d'évaluation N2 et N3 lorsqu'une UA est mobilisée.
     * N2 : Live coding
     * N3 : Réalisation et présentation
     */
    public function createN2N3EvaluationTasksFromUa($projetId, $ua)
    {
        if (is_numeric($ua)) {
            $ua = \Modules\PkgCompetences\Models\UniteApprentissage::find($ua);
        }

        if (!$ua) return;

        $phaseN2Id = \Modules\PkgCompetences\Models\PhaseEvaluation::where('code', 'N2')->value('id');
        $phaseN3Id = \Modules\PkgCompetences\Models\PhaseEvaluation::where('code', 'N3')->value('id');

        $phaseLiveCoding = PhaseProjet::where('reference', 'LIVE_CODING')->first();
        $phaseRealisation = PhaseProjet::where('reference', 'REALISATION')->first();

        // --- Tâche N2 (Live coding) ---
        $titreN2 = 'Live coding';
        if (!Tache::where('projet_id', $projetId)->where('phase_evaluation_id', $phaseN2Id)->exists()) {
            
            $ordreN2 = 1;
            if ($phaseLiveCoding) {
                $maxO = Tache::where('projet_id', $projetId)->where('phase_projet_id', $phaseLiveCoding->id)->max('ordre');
                if ($maxO) { $ordreN2 = $maxO + 1; }
                else {
                    $prevIds = PhaseProjet::where('ordre', '<', $phaseLiveCoding->ordre)->pluck('id');
                    $maxP = Tache::where('projet_id', $projetId)->whereIn('phase_projet_id', $prevIds)->max('ordre');
                    $ordreN2 = $maxP ? $maxP + 1 : 1;
                }
            }

            $this->create([
                'projet_id' => $projetId,
                'titre' => $titreN2,
                'description' => "Évaluation N2 : Session de Live coding sur le prototype.",
                'phase_evaluation_id' => $phaseN2Id,
                'priorite' => $ordreN2,
                'ordre' => $ordreN2,
                'phase_projet_id' => $phaseLiveCoding ? $phaseLiveCoding->id : null
            ]);
        }

        // --- Tâche N3 (Réalisation et présentation) ---
        $titreN3 = 'Réalisation et présentation';
        if (!Tache::where('projet_id', $projetId)->where('phase_evaluation_id', $phaseN3Id)->exists()) {
            
            $ordreN3 = 1;
            if ($phaseRealisation) {
                $maxO = Tache::where('projet_id', $projetId)->where('phase_projet_id', $phaseRealisation->id)->max('ordre');
                if ($maxO) { $ordreN3 = $maxO + 1; }
                else {
                    $prevIds = PhaseProjet::where('ordre', '<', $phaseRealisation->ordre)->pluck('id');
                    $maxP = Tache::where('projet_id', $projetId)->whereIn('phase_projet_id', $prevIds)->max('ordre');
                    $ordreN3 = $maxP ? $maxP + 1 : 1;
                }
            }

            $this->create([
                'projet_id' => $projetId,
                'titre' => $titreN3,
                'description' => "Évaluation N3 : Réalisation finale et présentation du projet.",
                'phase_evaluation_id' => $phaseN3Id,
                'priorite' => $ordreN3,
                'ordre' => $ordreN3,
                'phase_projet_id' => $phaseRealisation ? $phaseRealisation->id : null
            ]);
        }
    }
}
