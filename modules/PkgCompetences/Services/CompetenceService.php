<?php

namespace Modules\PkgCompetences\Services;

use Modules\Core\Services\Traits\V1CompatibilityTrait;
use Modules\PkgCompetences\Services\Base\BaseCompetenceService;

/**
 * Service métier Competence — architecture V3 (Base3Service + V1CompatibilityTrait).
 */
class CompetenceService extends BaseCompetenceService
{
    use V1CompatibilityTrait;

    protected array $index_with_relations = [
        'module.filiere',
        'module.filiere.groupes.formateurs',
        'module.filiere.groupes.apprenants',
    ];
}
