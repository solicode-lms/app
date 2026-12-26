<?php

namespace Modules\PkgApprentissage\Controllers;

use Modules\PkgApprentissage\Controllers\Base\BaseRealisationUaProjetController;

/**
 * Contrôleur applicatif RealisationUaProjet — allégé sans préchargement massif des sélecteurs transactionnels.
 *
 * @gapp-version V3
 */
class RealisationUaProjetController extends BaseRealisationUaProjetController
{
    protected function indexViewData(): array
    {
        return [
            'realisationTaches' => collect(),
            'realisationUas' => collect(),
        ];
    }
}
