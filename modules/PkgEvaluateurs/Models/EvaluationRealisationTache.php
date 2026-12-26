<?php

namespace Modules\PkgEvaluateurs\Models;

use Modules\PkgEvaluateurs\Models\Base\BaseEvaluationRealisationTache;

class EvaluationRealisationTache extends BaseEvaluationRealisationTache
{
    /**
     * Barème max pour la note = note de la tâche liée.
     */
    public function getMaxNote(): ?float
    {
        return $this->realisationTache?->tache?->note !== null
            ? round((float) $this->realisationTache->tache->note, 2)
            : null;
    }

    public function generateReference(): string
    {
        $rtRef = $this->realisationTache?->reference ?? ('rt-' . ($this->realisation_tache_id ?? 0));
        $evRef = $this->evaluateur?->reference ?? ('ev-' . ($this->evaluateur_id ?? 0));

        return $rtRef . '-' . $evRef;
    }
}
