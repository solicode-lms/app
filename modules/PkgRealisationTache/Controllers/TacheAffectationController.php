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

    /**
     * Planifie l'heure/minute de passage en Live Coding, lance le Live Coding ou désigne un apprenant.
     *
     * @DynamicPermissionIgnore
     */
    public function liveCodingAction(Request $request, int $id): JsonResponse
    {
        $validated = $request->validate([
            'heure_minute' => ['nullable', 'regex:/^\d{2}:\d{2}$/'],
            'clear_schedule' => ['nullable', 'boolean'],
            'lancer_maintenant' => ['nullable', 'boolean'],
            'realisation_tache_id' => ['nullable', 'integer'],
        ]);

        try {
            $result = $this->tacheAffectationService->planifierOuLancerLiveCodingDepuisWidget(
                $id,
                array_key_exists('heure_minute', $validated) ? $validated['heure_minute'] : null,
                (bool) ($validated['clear_schedule'] ?? false),
                (bool) ($validated['lancer_maintenant'] ?? false),
                isset($validated['realisation_tache_id']) ? (int) $validated['realisation_tache_id'] : null,
                Auth::user()
            );

            return response()->json([
                'success' => true,
                'message' => $result['message'],
                'date_live_coding_planifiee_hhmm' => $result['date_live_coding_planifiee_hhmm'],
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
