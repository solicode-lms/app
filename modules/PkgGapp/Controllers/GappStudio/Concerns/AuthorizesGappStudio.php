<?php

namespace Modules\PkgGapp\Controllers\GappStudio\Concerns;

use Illuminate\Support\Facades\Auth;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgGapp\Services\GappStudio\StudioAccessService;

/**
 * Garde d'accès partagé pour les contrôleurs spécialisés de Gapp Studio.
 */
trait AuthorizesGappStudio
{
    protected function authorizedStudioUser(): ?User
    {
        $user = Auth::user();

        return ($user instanceof User && app(StudioAccessService::class)->canAccessStudio($user)) ? $user : null;
    }
}
