<?php

namespace Modules\PkgRealisationTache\Controllers;

use Modules\PkgRealisationTache\Controllers\Base\BaseHistoriqueRealisationTacheController;

/**
 * Contrôleur applicatif HistoriqueRealisationTache — réservé aux personnalisations métier du développeur.
 *
 * @gapp-version V3
 */
class HistoriqueRealisationTacheController extends BaseHistoriqueRealisationTacheController
{
    /**
     * Évite le chargement massif des tâches et utilisateurs lors du rendu de la vue index.
     *
     * @return array<string, mixed>
     */
    protected function indexViewData(): array
    {
        return [
            'realisationTaches' => collect(),
            'users' => collect(),
        ];
    }
}
