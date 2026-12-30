<?php

namespace Modules\PkgCreationProjet\Services;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\Auth;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgCreationProjet\Services\Base\BaseLivrableService;

/**
 * Service métier Livrable — réservé aux personnalisations et règles du développeur.
 *
 * @gapp-version V3
 */
class LivrableService extends BaseLivrableService
{
    /**
     * Scopage multi-rôles stateless :
     * - Formateur : livrables de ses propres projets (via `parent::applyOwnershipScope`).
     * - Apprenant : livrables non masqués des projets qui lui sont affectés.
     */
    protected function applyOwnershipScope(Builder $query): Builder
    {
        if (!$this->shouldScopeByOwnership()) {
            return $query;
        }

        $user = Auth::user();
        $isAdmin = $user && method_exists($user, 'hasAnyRole') && $user->hasAnyRole([User::RESPONSABLE_FORMATION, 'root']);
        if (!$user || $isAdmin) {
            return $query;
        }

        if ($user->hasRole(Role::APPRENANT_ROLE) && !$user->hasRole(Role::FORMATEUR_ROLE)) {
            return $query
                ->where(static function (Builder $q) {
                    $q->whereNull('is_affichable_seulement_par_formateur')
                        ->orWhere('is_affichable_seulement_par_formateur', false);
                })
                ->whereHas('projet.affectationProjets.realisationProjets.apprenant', static function (Builder $q) use ($user) {
                    $q->where('user_id', $user->id);
                });
        }

        return parent::applyOwnershipScope($query);
    }
    /**
     * Hook appelé après la création d’un livrable.
     */
    public function afterCreateRules($livrable)
    {
        if (isset($livrable->projet)) {
            $livrable->projet->touch();
        }
    }

    /**
     * Hook appelé après la mise à jour d’un livrable.
     */
    public function afterUpdateRules($livrable)
    {
        if (isset($livrable->projet)) {
            $livrable->projet->touch();
        }
    }

    /**
     * Surcharge de la suppression pour mettre à jour la date du projet.
     */
    public function destroy($id)
    {
        $livrable = $this->find($id);
        $result = parent::destroy($id);

        if ($livrable && isset($livrable->projet)) {
            $livrable->projet->touch();
        }

        return $result;
    }
}
