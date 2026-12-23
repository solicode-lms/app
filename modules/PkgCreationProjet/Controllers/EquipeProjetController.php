<?php

namespace Modules\PkgCreationProjet\Controllers;

use Illuminate\Http\Request;
use Modules\PkgCreationProjet\Controllers\Base\BaseEquipeProjetController;

/**
 * Contrôleur applicatif EquipeProjet — réservé aux personnalisations métier du développeur.
 *
 * @gapp-version V3
 */
class EquipeProjetController extends BaseEquipeProjetController
{
    /**
     * Retourne les apprenants du groupe associé au projet sélectionné.
     *
     * @DynamicPermissionIgnore
     */
    public function apprenantsByProjet(Request $request)
    {
        if (!auth()->user()?->canAny([
            'index-equipeProjet',
            'show-equipeProjet',
            'create-equipeProjet',
            'edit-equipeProjet',
            'update-equipeProjet',
        ])) {
            abort(403, 'Permission refusée.');
        }

        $projetId = $request->query('projet_id');
        $projetId = is_numeric($projetId) ? (int) $projetId : null;

        $apprenants = $this->equipeProjetService
            ->getApprenantsForProjet($projetId)
            ->map(static fn ($apprenant) => [
                'id' => (int) $apprenant->id,
                'label' => (string) $apprenant,
            ])
            ->values();

        return response()->json([
            'apprenants' => $apprenants,
        ]);
    }
}
