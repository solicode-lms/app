<?php

namespace Modules\PkgRealisationTache\Controllers;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Modules\Core\App\Exceptions\BlException;
use Modules\PkgRealisationTache\Controllers\Base\BaseTacheAffectationController;

/**
 * Contrôleur applicatif TacheAffectation — architecture V3 stateless (`CrudController`).
 *
 * @gapp-version V3
 */
class TacheAffectationController extends BaseTacheAffectationController
{
    /**
     * Met à jour le seuil Live Coding depuis le widget d'encadrement Formateur et déclenche si éligible.
     *
     * @DynamicPermissionIgnore
     */
    public function updateSeuilLiveCoding(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'seuil_live_coding' => 'required|integer|min:0|max:100',
        ]);

        try {
            $result = $this->tacheAffectationService->updateSeuilLiveCodingDepuisWidget(
                $id,
                (int) $validated['seuil_live_coding'],
                Auth::user()
            );

            $message = !empty($result['live_coding_lance']) && !empty($result['selected_apprenant'])
                ? __('Seuil mis à jour (:seuil %) : Live Coding lancé pour :apprenant.', [
                    'seuil' => $result['seuil'],
                    'apprenant' => $result['selected_apprenant'],
                ])
                : __('Seuil Live Coding mis à jour (:seuil %).', ['seuil' => $result['seuil']]);

            return response()->json([
                'success' => true,
                'message' => $message,
                'seuil' => $result['seuil'],
                'progression' => $result['progression'],
                'live_coding_lance' => $result['live_coding_lance'],
                'selected_apprenant' => $result['selected_apprenant'],
            ]);
        } catch (AuthorizationException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 403);
        } catch (BlException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }
}
