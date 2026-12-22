<?php

namespace Modules\Core\Controllers;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Modules\Core\Controllers\Base\AppController;
use Modules\Core\Services\ActiveRoleService;
use Modules\PkgAutorisation\Models\User;

class ActiveRoleController extends AppController
{
    /**
     * Bascule le rôle actif UI de l'utilisateur connecté (`null` / `''` / `'all'` = tous les rôles).
     *
     * @DynamicPermissionIgnore
     */
    public function switch(Request $request, ActiveRoleService $activeRoleService)
    {
        abort_unless(Auth::check(), 403);

        $validated = $request->validate([
            'role' => 'nullable|string|max:100',
        ]);

        /** @var User $user */
        $user = Auth::user();

        try {
            $activeRoleService->setActiveRole($user, $validated['role'] ?? null);
        } catch (AuthorizationException $e) {
            abort(403, $e->getMessage());
        }

        $activeRole = $activeRoleService->getActiveRole($user);

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'active_role' => $activeRole,
            ]);
        }

        $label = $activeRole !== null
            ? $activeRoleService->getRoleLabel($activeRole)
            : __('Tous mes rôles');

        return redirect()->back()->with('success', __('Rôle actif : :role', ['role' => $label]));
    }
}
