<?php

namespace Modules\PkgCompetences\Services;

use Modules\PkgCompetences\Services\Base\BaseCritereEvaluationService;

/**
 * Service métier CritereEvaluation — architecture V3 (Base3Service).
 */
class CritereEvaluationService extends BaseCritereEvaluationService
{
    public function __construct()
    {
        parent::__construct();
        $this->ordreGroupColumn = 'unite_apprentissage_id';
    }
}
