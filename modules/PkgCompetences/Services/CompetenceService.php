<?php

namespace Modules\PkgCompetences\Services;

use Modules\PkgCompetences\Services\Base\BaseCompetenceService;

/**
 * Service métier Competence — architecture V3 (Base3Service).
 */
class CompetenceService extends BaseCompetenceService
{
    protected array $index_with_relations = [
        'module.filiere',
        'module.filiere.groupes.formateurs',
        'module.filiere.groupes.apprenants',
    ];
}
