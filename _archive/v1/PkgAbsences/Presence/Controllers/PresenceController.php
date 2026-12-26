<?php

namespace Modules\PkgAbsences\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Modules\Core\App\Exceptions\BlException;
use Modules\PkgAbsences\Controllers\Base\BasePresenceController;
use Modules\PkgAbsences\Services\SeanceFormationService;
use Modules\PkgAutorisation\Models\Role;

class PresenceController extends BasePresenceController
{
    /**
     * Vérifie si l'apprenant connecté a une séance active en attente de confirmation.
     *
     * @DynamicPermissionIgnore
     */
    public function checkActive(): JsonResponse
    {
        $user = Auth::user();
        if (!$user || !$user->hasRole(Role::APPRENANT_ROLE) || !$user->apprenant) {
            return response()->json(['has_pending' => false, 'presence' => null]);
        }

        app(SeanceFormationService::class)->synchroniserSeancesAutomatiques(null, (int) $user->apprenant->id);

        $presence = $this->presenceService->getPresenceAConfirmerPourApprenant((int) $user->apprenant->id);

        if (!$presence) {
            return response()->json(['has_pending' => false, 'presence' => null]);
        }

        return response()->json([
            'has_pending' => true,
            'presence' => $this->presenceService->formatPresencePourModale($presence),
        ]);
    }

    /**
     * Enregistre la confirmation de présence de l'apprenant connecté pour sa séance active.
     *
     * @DynamicPermissionIgnore
     */
    public function confirmerMaPresence(Request $request): JsonResponse
    {
        $user = Auth::user();
        if (!$user || !$user->hasRole(Role::APPRENANT_ROLE) || !$user->apprenant) {
            abort(403, 'Accès réservé aux apprenants.');
        }

        $validated = $request->validate([
            'presence_id' => 'required|integer',
        ]);

        try {
            $presence = $this->presenceService->confirmerPresenceApprenant(
                (int) $validated['presence_id'],
                (int) $user->apprenant->id
            );

            return response()->json([
                'success' => true,
                'statut' => $this->presenceService->getStatut($presence),
                'message' => __('Votre présence a été enregistrée (en attente de vérification par le formateur).'),
            ]);
        } catch (BlException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Permet au formateur (ou administrateur) de marquer un apprenant Présent ou Absent.
     *
     * @DynamicPermissionIgnore
     */
    public function changerStatut(Request $request, int $id): JsonResponse
    {
        $user = Auth::user();
        $isAdmin = $user && $user->hasAnyRole([Role::ADMIN_ROLE, 'root']);
        $isFormateur = $user && $user->hasAnyRole([Role::FORMATEUR_ROLE, Role::ADMIN_FORMATEUR_ROLE]);

        if (!$isAdmin && !$isFormateur) {
            abort(403, 'Accès réservé aux formateurs et administrateurs.');
        }

        $formateurId = null;
        if (!$isAdmin) {
            $formateurId = $user->formateur?->id;
            if (!$formateurId) {
                abort(403, 'Profil formateur introuvable.');
            }
        }

        $validated = $request->validate([
            'est_present' => 'required|boolean',
        ]);

        try {
            $presence = $this->presenceService->validerPresence(
                $id,
                (bool) $validated['est_present'],
                $formateurId
            );

            return response()->json([
                'success' => true,
                'statut' => $this->presenceService->getStatut($presence),
                'message' => __('Statut de présence mis à jour.'),
            ]);
        } catch (BlException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }
}
