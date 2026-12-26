<?php

namespace Modules\PkgApprentissage\Controllers;

use Modules\PkgApprentissage\Controllers\Base\BaseRealisationUaPrototypeController;

/**
 * Contrôleur applicatif RealisationUaPrototype — allégé sans préchargement massif des sélecteurs transactionnels.
 *
 * @gapp-version V3
 */
class RealisationUaPrototypeController extends BaseRealisationUaPrototypeController
{
    protected function indexViewData(): array
    {
        return [
            'realisationTaches' => collect(),
            'realisationUas' => collect(),
            'reponseQcms' => collect(),
        ];
    }
}
