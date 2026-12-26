<?php

namespace Modules\PkgEvaluateurs\Controllers;

use Modules\PkgEvaluateurs\Controllers\Base\BaseEvaluationRealisationProjetController;

/**
 * Contrôleur applicatif EvaluationRealisationProjet — étend les filtres relationnels V3.
 *
 * @gapp-version V3
 */
class EvaluationRealisationProjetController extends BaseEvaluationRealisationProjetController
{
    protected array $filterableFields = [
        'realisation_projet_id',
        'evaluateur_id',
        'etat_evaluation_projet_id',
        'RealisationProjet.AffectationProjet.Groupe_id',
        'RealisationProjet.Affectation_projet_id',
        'RealisationProjet.Apprenant_id',
    ];
}
