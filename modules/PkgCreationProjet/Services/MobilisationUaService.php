<?php

namespace Modules\PkgCreationProjet\Services;

use Illuminate\Database\Eloquent\Model;
use Modules\PkgCompetences\Models\UniteApprentissage;
use Modules\PkgCompetences\Services\UniteApprentissageService;
use Modules\PkgCreationProjet\Models\Projet;
use Modules\PkgCreationProjet\Services\Base\BaseMobilisationUaService;

/**
 * Classe MobilisationUaService pour gérer la persistance de l'entité MobilisationUa.
 *
 * Architecture modulaire via Traits :
 * @uses Traits\MobilisationUa\MobilisationUaCrudTrait Gestion du cycle de vie CRUD et Règles Métier (Cascade Delete).
 * @uses Traits\MobilisationUa\MobilisationUaRelationsTrait Gestion des synchronisations complexes (Tâches, Réalisations).
 * @uses Traits\MobilisationUa\MobilisationUaDataCalculTrait Gestion des calculs de données et enrichissement (Critères).
 */
class MobilisationUaService extends BaseMobilisationUaService
{
    use Traits\MobilisationUa\MobilisationUaCrudTrait;
    use Traits\MobilisationUa\MobilisationUaRelationsTrait;
    use Traits\MobilisationUa\MobilisationUaDataCalculTrait;

    /**
     * Affiche `__toString()` (`Code-Nom`) dans le filtre `unite_apprentissage_id`.
     */
    public function initFieldsFilterable(): void
    {
        parent::initFieldsFilterable();

        foreach ($this->fieldsFilterable as &$filter) {
            if (($filter['field'] ?? null) === 'unite_apprentissage_id' && isset($filter['options']) && is_array($filter['options'])) {
                $filter['options'] = array_map(static function (array $opt): array {
                    $opt['label'] = (string) ($opt['label'] ?? '');

                    return $opt;
                }, $filter['options']);
            }
        }
        unset($filter);
    }

    /**
     * Enrichit la sérialisation avec le nom, le libellé complet (`Code-Nom`) et les barèmes de l'UA.
     *
     * @return array<string, mixed>
     */
    public function serializeItem(Model $item): array
    {
        $item->loadMissing('uniteApprentissage');
        $data = parent::serializeItem($item);
        $ua = $item->uniteApprentissage;

        $data['uniteApprentissage_nom'] = $ua?->nom;
        $data['uniteApprentissage_toString'] = $ua ? (string) $ua : null;
        $data['bareme_evaluation_prototype'] = $item->bareme_evaluation_prototype;
        $data['bareme_evaluation_projet'] = $item->bareme_evaluation_projet;

        return $data;
    }

    /**
     * Retourne les unités d'apprentissage filtrées par la filière du projet si renseignée.
     *
     * @return \Illuminate\Database\Eloquent\Collection<int, UniteApprentissage>
     */
    public function getUniteApprentissagesForProjet(?int $projetId = null)
    {
        $uniteApprentissageService = app(UniteApprentissageService::class);
        $query = UniteApprentissage::with('critereEvaluations.phaseEvaluation');

        if ($projetId) {
            $filiereId = Projet::where('id', $projetId)->value('filiere_id');
            if ($filiereId) {
                $query->whereHas('microCompetence.competence.module', static function ($q) use ($filiereId) {
                    $q->where('filiere_id', $filiereId);
                });
            }
        }

        return $uniteApprentissageService->defaultSort($query)->get();
    }

    /**
     * Calcule les valeurs par défaut (barèmes N2/N3 et critères) d'une UA pour pré-remplissage V3.
     * Applique le repli 4 (prototype) / 2 (projet) si aucun barème n'est défini sur l'UA.
     *
     * @return array<string, mixed>
     */
    public function buildUaDefaultsPayload(UniteApprentissage $ua): array
    {
        $ua->loadMissing('critereEvaluations.phaseEvaluation');

        [$criteresPrototype, $baremePrototype] = $this->extractCriteresEtBareme($ua, 'N2');
        [$criteresProjet, $baremeProjet] = $this->extractCriteresEtBareme($ua, 'N3');

        if (((float) $baremePrototype + (float) $baremeProjet) <= 0) {
            $baremePrototype = 4;
            $baremeProjet = 2;
        }

        return [
            'criteres_evaluation_prototype' => $this->formatCriteres($criteresPrototype),
            'criteres_evaluation_projet' => $this->formatCriteres($criteresProjet),
            'bareme_evaluation_prototype' => $baremePrototype,
            'bareme_evaluation_projet' => $baremeProjet,
        ];
    }

    /**
     * Enrichit les données relationnelles en contexte V1 parent (ex: `projet._edit`) sans ViewState métier.
     *
     * @param array<string, mixed> $params
     * @return array<string, mixed>
     */
    public function prepareDataForIndexView(array $params = []): array
    {
        $result = parent::prepareDataForIndexView($params);
        $scope = $result['mobilisationUa_compact_value']['mobilisationUa_scope'] ?? [];
        $projetId = isset($scope['projet_id']) && $scope['projet_id'] !== '' ? (int) $scope['projet_id'] : null;

        $result['mobilisationUa_compact_value']['mobilisationUa_relationData']['uniteApprentissages'] =
            $this->getUniteApprentissagesForProjet($projetId);

        return $result;
    }
}
