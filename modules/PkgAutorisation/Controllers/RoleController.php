<?php

namespace Modules\PkgAutorisation\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Modules\Core\Models\SysModule;
use Modules\PkgAutorisation\Controllers\Base\BaseRoleController;
use Modules\PkgAutorisation\Models\Role;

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

    /**
     * Affiche l'interface matricielle Droits & Permissions par Acteur.
     *
     * @DynamicPermissionIgnore
     */
    public function permissionsMatrix(Request $request)
    {
        if ($redirect = $this->enforceMatrixAccess($request, false)) {
            return $redirect;
        }

        $catalog = $this->roleService->getPermissionsMatrixCatalog();
        $initialRoleId = $request->query('role_id') ? (int) $request->query('role_id') : null;
        $user = Auth::user();
        $canEdit = $user && ($user->hasRole('root') || $user->can('edit-role'));

        return view('PkgAutorisation::role.custom.permissions_matrix', [
            'catalog' => $catalog,
            'initialRoleId' => $initialRoleId,
            'canEdit' => $canEdit,
        ]);
    }

    /**
     * Retourne les permissions actuelles d'un rôle pour la matrice.
     *
     * @DynamicPermissionIgnore
     */
    public function showPermissionsMatrix(Request $request, Role $role)
    {
        if ($redirect = $this->enforceMatrixAccess($request, false)) {
            return $redirect;
        }

        $role->loadMissing('permissions:id')->loadCount('users');

        return response()->json([
            'role' => [
                'id' => (int) $role->id,
                'name' => (string) $role->name,
                'guard_name' => (string) $role->guard_name,
                'users_count' => (int) $role->users_count,
                'permission_ids' => $role->permissions
                    ->pluck('id')
                    ->map(static fn ($id) => (int) $id)
                    ->values()
                    ->all(),
            ],
        ]);
    }

    /**
     * Enregistre les permissions atomiques d'un rôle depuis la matrice.
     *
     * @DynamicPermissionIgnore
     */
    public function updatePermissionsMatrix(Request $request, Role $role)
    {
        if ($redirect = $this->enforceMatrixAccess($request, true)) {
            return $redirect;
        }

        $validated = $request->validate([
            'permission_ids' => 'present|array',
            'permission_ids.*' => 'integer|exists:permissions,id',
        ]);

        $updated = $this->roleService->syncDirectPermissions($role, $validated['permission_ids']);

        return response()->json([
            'success' => true,
            'message' => __('Permissions mises à jour pour le rôle :role.', ['role' => $updated->name]),
            'role' => [
                'id' => (int) $updated->id,
                'name' => (string) $updated->name,
                'permission_ids' => $updated->permissions
                    ->pluck('id')
                    ->map(static fn ($id) => (int) $id)
                    ->values()
                    ->all(),
            ],
        ]);
    }

    /**
     * Applique la garde `must_change_password` et les permissions sur les routes custom de la matrice.
     */
    protected function enforceMatrixAccess(Request $request, bool $requireWrite): ?RedirectResponse
    {
        $user = Auth::user();

        if ($user && !session()->has('impersonated_by_id') && $user->must_change_password) {
            if ($request->wantsJson() || $request->ajax()) {
                abort(403, 'Vous devez changer votre mot de passe avant d’accéder à l’application.');
            }

            $profile = $user->profile;
            $params = $profile ? ['modal' => 'edit', 'id' => $profile->id] : [];

            return redirect()->route('profiles.index', $params);
        }

        $allowed = $requireWrite
            ? ($user && ($user->hasRole('root') || $user->can('edit-role')))
            : ($user && ($user->hasRole('root') || $user->can('edit-role') || $user->can('index-role')));

        if (!$allowed) {
            abort(403, 'Access Denied - Insufficient Permissions');
        }

        return null;
    }
}
