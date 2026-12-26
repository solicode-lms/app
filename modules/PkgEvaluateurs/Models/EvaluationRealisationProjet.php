<?php

namespace Modules\PkgEvaluateurs\Models;

use Modules\PkgEvaluateurs\Models\Base\BaseEvaluationRealisationProjet;

class EvaluationRealisationProjet extends BaseEvaluationRealisationProjet
{
    public function generateReference(): string
    {
        $rpRef = $this->realisationProjet?->reference ?? ('RP-' . ($this->realisation_projet_id ?? '0'));
        $evalRef = $this->evaluateur?->reference ?? ('EVAL-' . ($this->evaluateur_id ?? '0'));

        return $rpRef . '-' . $evalRef;
    }
}
