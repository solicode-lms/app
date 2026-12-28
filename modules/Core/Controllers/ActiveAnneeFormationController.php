<?php

namespace Modules\Core\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Modules\Core\Services\ActiveAnneeFormationService;
use Modules\PkgAutorisation\Models\User;

class ActiveAnneeFormationController extends Controller
{
    public function __construct(
        protected ActiveAnneeFormationService $activeAnneeFormationService
    ) {
    }

    /**
     * Bascule l'année de formation active de l'utilisateur connecté.
     *
     * @DynamicPermissionIgnore
     */
    public function switch(Request $request): JsonResponse|RedirectResponse
    {
        $validated = $request->validate([
            'annee_formation_id' => ['required', 'integer', 'exists:annee_formations,id'],
        ]);

        /** @var User|null $user */
        $user = $request->user();
        if ($user === null) {
            abort(403);
        }

        if (!$this->activeAnneeFormationService->canSwitchAnneeFormation($user)) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => __("L'apprenant ne peut pas changer l'année de formation."),
                ], 403);
            }

            abort(403, __("L'apprenant ne peut pas changer l'année de formation."));
        }

        $annee = $this->activeAnneeFormationService->setActiveAnneeFormation(
            $user,
            (int) $validated['annee_formation_id']
        );

        if ($request->expectsJson()) {
            return response()->json([
                'success' => true,
                'active_annee_formation' => [
                    'id' => (int) $annee->id,
                    'reference' => (string) ($annee->reference ?? ''),
                    'titre' => (string) ($annee->titre ?? $annee->reference ?? ''),
                ],
            ]);
        }

        return redirect()->back();
    }
}
