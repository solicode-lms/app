<?php

namespace Modules\PkgCompetences\Services;

use Modules\Core\Services\Traits\V1CompatibilityTrait;
use Modules\PkgCompetences\Services\Base\BaseCritereEvaluationService;

/**
 * Service métier CritereEvaluation — architecture V3 (Base3Service + V1CompatibilityTrait).
 */
class CritereEvaluationService extends BaseCritereEvaluationService
{
    use V1CompatibilityTrait;

    public function __construct()
    {
        parent::__construct();
        $this->ordreGroupColumn = 'unite_apprentissage_id';
    }
}
