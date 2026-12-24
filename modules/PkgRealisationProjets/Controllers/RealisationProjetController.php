<?php

namespace Modules\PkgRealisationProjets\Controllers;

use Illuminate\Support\Facades\Auth;
use Modules\PkgRealisationProjets\Controllers\Base\BaseRealisationProjetController;

/**
 * Contrôleur applicatif RealisationProjet — architecture V3 stateless (`CrudController`).
 *
 * @gapp-version V3
 */
class RealisationProjetController extends BaseRealisationProjetController
{
    /**
     * Expose la permission d'accès vers `RealisationTache` (restée en V1 hors périmètre).
     *
     * @return array<string, bool>
     */
    protected function buildEntityPermissions(string $entitySlug): array
    {
        $permissions = parent::buildEntityPermissions($entitySlug);
        $user = Auth::user();
        $permissions['voirRealisationTaches'] = (bool) ($user && $user->can('index-realisationTache'));

        return $permissions;
    }

    /**
     * Scope les collections `affectationProjets` et `apprenants` selon le rôle connecté.
     *
     * @return array<string, mixed>
     */
    protected function indexViewData(): array
    {
        $base = parent::indexViewData();
        $scoped = $this->realisationProjetService->getScopedSelectCollections();

        return array_merge($base, [
            'affectationProjets' => $scoped['affectationProjets'],
            'apprenants' => $scoped['apprenants'],
        ]);
    }
}
