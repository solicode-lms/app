<?php

namespace Modules\PkgCreationProjet\Services;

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
     * Retourne les unités d'apprentissage filtrées par la filière du projet si renseignée.
     *
     * @return \Illuminate\Database\Eloquent\Collection<int, UniteApprentissage>
     */
    public function getUniteApprentissagesForProjet(?int $projetId = null)
    {
        $uniteApprentissageService = app(UniteApprentissageService::class);
        $query = UniteApprentissage::query();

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
