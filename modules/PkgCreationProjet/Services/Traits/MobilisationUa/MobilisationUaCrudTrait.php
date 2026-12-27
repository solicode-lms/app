<?php

namespace Modules\PkgCreationProjet\Services\Traits\MobilisationUa;

use Modules\Core\App\Exceptions\BlException;
use Modules\PkgCompetences\Models\UniteApprentissage;
use Modules\PkgCreationProjet\Models\MobilisationUa;
use Modules\PkgCreationProjet\Services\ProjetService;
use Modules\PkgCreationTache\Models\Tache;
use Modules\PkgCreationTache\Services\TacheService;

trait MobilisationUaCrudTrait
{
    /**
     * Règles métier avant création.
     *
     * Règle 1 : Initialisation automatique des critères d'évaluation.
     * Règle 2 : Vérification de l'unicité (projet_id, unite_apprentissage_id).
     * Règle 3 : Repli des barèmes à 4 (Prototype N2) et 2 (Projet N3) si total <= 0.
     *
     * @param array<string, mixed> $data
     * @return array<string, mixed>
     */
    public function beforeCreateRules(array &$data): array
    {
        if (!empty($data['unite_apprentissage_id'])) {
            $ua = UniteApprentissage::with('critereEvaluations.phaseEvaluation')->find($data['unite_apprentissage_id']);
            if ($ua) {
                [$criteresPrototype, $baremePrototype] = $this->extractCriteresEtBareme($ua, 'N2');
                [$criteresProjet, $baremeProjet] = $this->extractCriteresEtBareme($ua, 'N3');

                if (empty($data['criteres_evaluation_prototype'])) {
                    $data['criteres_evaluation_prototype'] = $this->formatCriteres($criteresPrototype);
                }
                if (empty($data['criteres_evaluation_projet'])) {
                    $data['criteres_evaluation_projet'] = $this->formatCriteres($criteresProjet);
                }

                // Toujours forcer les barèmes depuis l'UA (avec repli 4 / 2 si total <= 0)
                if (((float) $baremePrototype + (float) $baremeProjet) <= 0) {
                    $baremePrototype = 4;
                    $baremeProjet = 2;
                }
                $data['bareme_evaluation_prototype'] = $baremePrototype;
                $data['bareme_evaluation_projet'] = $baremeProjet;
            }
        }

        // Vérification de l'unicité : interdire la mobilisation en double d'une UA pour un même projet
        if (!empty($data['projet_id']) && !empty($data['unite_apprentissage_id'])) {
            $exists = $this->model->where('projet_id', $data['projet_id'])
                ->where('unite_apprentissage_id', $data['unite_apprentissage_id'])
                ->exists();

            if ($exists) {
                $msg = "Cette Unité d'Apprentissage est déjà mobilisée dans ce projet.";
                $this->pushServiceMessage('danger', 'Erreur de Duplication', $msg);
                throw new BlException($msg);
            }
        }

        // Vérification de la validité du barème après enrichissement ou saisie manuelle.
        $totalBareme = (float) ($data['bareme_evaluation_prototype'] ?? 0)
            + (float) ($data['bareme_evaluation_projet'] ?? 0);

        if ($totalBareme <= 0) {
            $data['bareme_evaluation_prototype'] = 4;
            $data['bareme_evaluation_projet'] = 2;
        }

        return $data;
    }

    /**
     * Règles métier avant mise à jour : protège les barèmes (readOnly) depuis l'UA ou l'original.
     *
     * @param array<string, mixed> $data
     */
    public function beforeUpdateRules(array &$data, ?int $id = null): void
    {
        $original = $this->model->find($id ?? ($data['id'] ?? null));
        $uaId = !empty($data['unite_apprentissage_id'])
            ? (int) $data['unite_apprentissage_id']
            : ($original?->unite_apprentissage_id ? (int) $original->unite_apprentissage_id : null);

        if ($original && $uaId === (int) $original->unite_apprentissage_id) {
            $data['bareme_evaluation_prototype'] = $original->bareme_evaluation_prototype;
            $data['bareme_evaluation_projet'] = $original->bareme_evaluation_projet;
            return;
        }

        if ($uaId) {
            $ua = UniteApprentissage::with('critereEvaluations.phaseEvaluation')->find($uaId);
            if ($ua) {
                [, $baremePrototype] = $this->extractCriteresEtBareme($ua, 'N2');
                [, $baremeProjet] = $this->extractCriteresEtBareme($ua, 'N3');

                if (((float) $baremePrototype + (float) $baremeProjet) <= 0) {
                    $baremePrototype = 4;
                    $baremeProjet = 2;
                }
                $data['bareme_evaluation_prototype'] = $baremePrototype;
                $data['bareme_evaluation_projet'] = $baremeProjet;
            }
        }
    }

    /**
     * Actions après création :
     * 1. Crée les tâches N1 (tutoriels ou imitation) et N2/N3.
     * 2. Met à jour le timestamp du projet parent (`touch`).
     * 3. Synchronise les tâches N2/N3 avec les UA mobilisées.
     */
    public function afterCreateRules($item): void
    {
        if ($item instanceof MobilisationUa) {
            $tacheService = new TacheService();
            if ($item->projet && $item->projet->is_auto_insert_chapitres) {
                $tacheService->createN1TutorielsTasksFromUa($item->projet_id, $item->unite_apprentissage_id);
            } else {
                $tacheService->createN1ImitationTaskFromUa($item->projet_id, $item->unite_apprentissage_id);
            }

            $tacheService->createN2N3EvaluationTasksFromUa($item->projet_id, $item->unite_apprentissage_id);

            if (isset($item->projet)) {
                $item->projet->touch();
            }

            $this->syncN2N3TasksWithMobilisedUa($item->projet_id);
            if ($item->projet_id) {
                app(ProjetService::class)->reorderTasksByPhase((int) $item->projet_id);
            }
        }
    }

    /**
     * Actions après mise à jour.
     */
    public function afterUpdateRules($item): void
    {
        if ($item instanceof MobilisationUa && isset($item->projet)) {
            $item->projet->touch();
            $this->syncN2N3TasksWithMobilisedUa($item->projet_id);
            if ($item->projet_id) {
                app(ProjetService::class)->reorderTasksByPhase((int) $item->projet_id);
            }
        }
    }

    /**
     * Surcharge de la suppression pour nettoyer les tâches N1 et synchroniser le projet parent.
     */
    public function destroy($id)
    {
        $mobilisation = $this->find($id);
        $projetId = $mobilisation?->projet_id;

        if ($mobilisation) {
            $this->deleteAssociatedTasks($mobilisation);
        }

        $result = parent::destroy($id);

        if ($mobilisation) {
            if (isset($mobilisation->projet)) {
                $mobilisation->projet->touch();
            }

            $this->syncN2N3TasksWithMobilisedUa($projetId);
            if ($projetId) {
                app(ProjetService::class)->reorderTasksByPhase((int) $projetId);
            }
        }

        return $result;
    }

    /**
     * Supprime les tâches N1 associées à la mobilisation.
     */
    protected function deleteAssociatedTasks(MobilisationUa $mobilisation): void
    {
        $ua = UniteApprentissage::with('chapitres')->find($mobilisation->unite_apprentissage_id);

        if ($ua && $ua->chapitres->isNotEmpty()) {
            $chapitreIds = $ua->chapitres->pluck('id');

            $tachesToDelete = Tache::where('projet_id', $mobilisation->projet_id)
                ->whereIn('chapitre_id', $chapitreIds)
                ->pluck('id');

            $tacheService = new TacheService();
            foreach ($tachesToDelete as $tacheId) {
                $tacheService->destroy($tacheId);
            }
        }
    }

    /**
     * Enrichit les données avec les critères et barèmes extraits de l'UA.
     *
     * @param array<string, mixed> $data
     */
    protected function enrichDataWithUaCriteriaAndBareme(array &$data): void
    {
        $ua = UniteApprentissage::with('critereEvaluations.phaseEvaluation')->find($data['unite_apprentissage_id']);

        if ($ua) {
            [$criteresPrototype, $baremePrototype] = $this->extractCriteresEtBareme($ua, 'N2');
            [$criteresProjet, $baremeProjet] = $this->extractCriteresEtBareme($ua, 'N3');

            $data['criteres_evaluation_prototype'] = $this->formatCriteres($criteresPrototype);
            $data['criteres_evaluation_projet'] = $this->formatCriteres($criteresProjet);
            $data['bareme_evaluation_prototype'] = $baremePrototype;
            $data['bareme_evaluation_projet'] = $baremeProjet;
        }
    }

    /**
     * Extrait les critères et le barème depuis une UA pour un niveau donné.
     *
     * @return array{0: array<int, string>, 1: int|float}
     */
    protected function extractCriteresEtBareme(UniteApprentissage $ua, string $niveau): array
    {
        $criteres = $ua->critereEvaluations
            ->filter(static fn ($critere) => optional($critere->phaseEvaluation)->code === $niveau)
            ->pluck('intitule')
            ->toArray();

        $bareme = $ua->critereEvaluations
            ->filter(static fn ($critere) => optional($critere->phaseEvaluation)->code === $niveau)
            ->sum('bareme');

        return [$criteres, $bareme];
    }

    /**
     * Formate une liste de critères en HTML.
     *
     * @param array<int, string> $criteres
     */
    protected function formatCriteres(array $criteres): string
    {
        if (empty($criteres)) {
            return '';
        }

        return '<ul><li>' . implode('</li><li>', $criteres) . '</li></ul>';
    }
}
