<?php

namespace Modules\PkgApprentissage\Controllers;

use Modules\PkgApprentissage\Controllers\Base\BaseRealisationChapitreController;
use Modules\PkgApprentissage\Models\EtatRealisationChapitre;

/**
 * Contrôleur applicatif RealisationChapitre — allégé pour éviter les requêtes massives `allForSelect()`.
 *
 * @gapp-version V3
 */
class RealisationChapitreController extends BaseRealisationChapitreController
{
    protected function indexViewData(): array
    {
        return [
            'chapitres' => $this->chapitreService->allForSelect(),
            'etatRealisationChapitres' => EtatRealisationChapitre::with('sysColor')->orderBy('ordre')->get(),
            'realisationUas' => collect(),
            'realisationTaches' => collect(),
        ];
    }
}
