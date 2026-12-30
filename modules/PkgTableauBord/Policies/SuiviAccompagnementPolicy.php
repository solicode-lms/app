<?php

namespace Modules\PkgTableauBord\Policies;

use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgTableauBord\Models\SuiviAccompagnement;

/**
 * Policy métier stricte pour SuiviAccompagnement :
 * - formateur : R/W uniquement sur ses propres suivis (formateur_id === user.formateur.id)
 * - admin : lecture seule globale (aucune création, modification ni suppression)
 * - root : lecture globale
 * - admin-formateur : non concerné (refusé)
 */
class SuiviAccompagnementPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->hasAnyRole([Role::FORMATEUR_ROLE, Role::RESPONSABLE_FORMATION_ROLE, 'root']);
    }

    public function view(User $user, SuiviAccompagnement $suivi): bool
    {
        if ($user->hasAnyRole([Role::RESPONSABLE_FORMATION_ROLE, 'root'])) {
            return true;
        }

        return $this->isOwnerFormateur($user, $suivi);
    }

    public function create(User $user, $model = null): bool
    {
        return $user->hasRole(Role::FORMATEUR_ROLE) && (bool) $user->formateur?->id;
    }

    public function edit(User $user, SuiviAccompagnement $suivi): bool
    {
        return $this->isOwnerFormateur($user, $suivi);
    }

    public function update(User $user, SuiviAccompagnement $suivi): bool
    {
        return $this->isOwnerFormateur($user, $suivi);
    }

    public function delete(User $user, SuiviAccompagnement $suivi): bool
    {
        return $this->isOwnerFormateur($user, $suivi);
    }

    protected function isOwnerFormateur(User $user, SuiviAccompagnement $suivi): bool
    {
        if (!$user->hasRole(Role::FORMATEUR_ROLE)) {
            return false;
        }

        $formateurId = $user->formateur?->id;

        return $formateurId !== null && (int) $suivi->formateur_id === (int) $formateurId;
    }
}
