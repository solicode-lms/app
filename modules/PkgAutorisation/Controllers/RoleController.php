<?php

namespace Modules\PkgAutorisation\Controllers;

use Modules\Core\Models\SysModule;
use Modules\PkgAutorisation\Controllers\Base\BaseRoleController;

/**
 * Contrôleur applicatif Role — réservé aux personnalisations métier du développeur.
 *
 * @gapp-version V3
 */
class RoleController extends BaseRoleController
{
    /**
     * Fournit les modules avec leurs domaines/fonctionnalités ainsi que les utilisateurs pour la modale V3.
     *
     * @return array<string, mixed>
     */
    protected function indexViewData(): array
    {
        return array_merge(parent::indexViewData(), [
            'sysModules' => SysModule::with(['sysColor', 'featureDomains.features.permissions'])
                ->orderBy('ordre')
                ->get(),
            'users' => $this->userService->all(),
        ]);
    }
}
