<?php

namespace Modules\PkgRealisationProjets\Controllers;

use Illuminate\Support\Facades\Auth;
use Modules\Core\Services\ActiveRoleService;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgRealisationProjets\Controllers\Base\BaseRealisationProjetController;

/**
 * Contrôleur applicatif RealisationProjet — architecture V3 stateless (`CrudController`).
 *
 * @gapp-version V3
 */
class RealisationProjetController extends BaseRealisationProjetController
{
    /**
     * Expose les permissions d'accès vers `RealisationTache` et `LivrablesRealisation`.
     *
     * @return array<string, bool>
     */
    protected function buildEntityPermissions(string $entitySlug): array
    {
        $permissions = parent::buildEntityPermissions($entitySlug);
        $user = Auth::user();
        $activeRoleService = app(ActiveRoleService::class);

        $permissions['voirRealisationTaches'] = $user instanceof User
            && $activeRoleService->uiCan($user, 'index-realisationTache')
            && $user->can('index-realisationTache');
        $permissions['manageLivrables'] = $user instanceof User
            && $activeRoleService->uiCan($user, 'index-livrablesRealisation')
            && $user->can('index-livrablesRealisation');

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
