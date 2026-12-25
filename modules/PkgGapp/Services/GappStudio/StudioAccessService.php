<?php

namespace Modules\PkgGapp\Services\GappStudio;

use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;

/**
 * Contrôle d'accès et autorisations CLI pour Gapp Studio.
 */
class StudioAccessService
{
    public function canAccessStudio(User $user): bool
    {
        return $user->hasAnyRole(['root', Role::GAPP_ROLE, Role::ADMIN_ROLE]);
    }

    public function canExecuteCli(User $user): bool
    {
        return $user->hasAnyRole(['root', Role::GAPP_ROLE]);
    }
}
