<?php

namespace Modules\PkgCreationProjet\Controllers;

use Illuminate\Http\Request;
use Modules\PkgCreationProjet\Controllers\Base\BaseMobilisationUaController;

/**
 * Contrôleur applicatif MobilisationUa — réservé aux personnalisations métier du développeur.
 *
 * @gapp-version V3
 */
class MobilisationUaController extends BaseMobilisationUaController
{
    /**
     * Retourne les unités d'apprentissage filtrées par la filière du projet sélectionné.
     *
     * @DynamicPermissionIgnore
     */
    public function uniteApprentissagesByProjet(Request $request)
    {
        if (!auth()->user()?->canAny([
            'index-mobilisationUa',
            'show-mobilisationUa',
            'create-mobilisationUa',
            'edit-mobilisationUa',
            'update-mobilisationUa',
        ])) {
            abort(403, 'Permission refusée.');
        }

        $projetId = $request->query('projet_id');
        $projetId = is_numeric($projetId) ? (int) $projetId : null;

        $uniteApprentissages = $this->mobilisationUaService
            ->getUniteApprentissagesForProjet($projetId)
            ->map(function ($ua) {
                return array_merge([
                    'id' => (int) $ua->id,
                    'label' => (string) $ua,
                ], $this->mobilisationUaService->buildUaDefaultsPayload($ua));
            })
            ->values();

        return response()->json([
            'uniteApprentissages' => $uniteApprentissages,
        ]);
    }
}
