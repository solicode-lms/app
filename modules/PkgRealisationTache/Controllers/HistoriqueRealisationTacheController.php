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
     * Vérifie le droit d'accès sur la RealisationTache parente avant d'exposer le détail d'une entrée.
     */
    public function show(string $id)
    {
        $entity = $this->service->find((int) $id);
        abort_if(!$entity, 404);
        abort_unless($this->historiqueRealisationTacheService->canAccessItem($entity), 403);

        return parent::show($id);
    }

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
