<?php

namespace Modules\PkgAbsences\Controllers;

use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Modules\Core\App\Exceptions\BlException;
use Modules\PkgAbsences\Controllers\Base\BaseSeancePlanningController;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgRealisationTache\Services\SeanceService;

class SeancePlanningController extends BaseSeancePlanningController
{
    /**
     * Retourne les séances planifiées du créneau courant à confirmer par le formateur connecté.
     *
     * @DynamicPermissionIgnore
     */
    public function aConfirmer(): JsonResponse
    {
        $user = Auth::user();
        if (!$user || !$user->hasAnyRole([Role::FORMATEUR_ROLE, Role::ADMIN_FORMATEUR_ROLE]) || !$user->formateur) {
            return response()->json(['has_pending' => false, 'plannings' => []]);
        }

        $now = Carbon::now();
        $plannings = $this->seancePlanningService->getPlanningsAConfirmerPourFormateur(
            (int) $user->formateur->id,
            $now
        );

        if ($plannings->isEmpty()) {
            return response()->json(['has_pending' => false, 'plannings' => []]);
        }

        $seances = collect(app(SeanceService::class)->getSeances())->keyBy('id');

        $payload = $plannings->map(function ($planning) use ($seances, $now) {
            $seanceConfig = $seances->get($planning->code_seance);
            return [
                'id' => $planning->id,
                'groupe_nom' => $planning->groupe?->nom ?? ($planning->groupe?->code ?? ''),
                'code_seance' => $planning->code_seance,
                'seance_nom' => $seanceConfig['nom'] ?? $planning->code_seance,
                'date_seance' => $now->format('d/m/Y'),
            ];
        })->values();

        return response()->json([
            'has_pending' => true,
            'plannings' => $payload,
        ]);
    }

    /**
     * Confirme une séance planning et lance automatiquement la SeanceFormation et les présences associées.
     *
     * @DynamicPermissionIgnore
     */
    public function confirmer(Request $request, int $id): JsonResponse
    {
        $user = Auth::user();
        $isAdmin = $user && $user->hasAnyRole([Role::ADMIN_ROLE, 'root']);
        $isFormateur = $user && $user->hasAnyRole([Role::FORMATEUR_ROLE, Role::ADMIN_FORMATEUR_ROLE]);

        if (!$isAdmin && !$isFormateur) {
            abort(403, 'Accès réservé aux formateurs et administrateurs.');
        }

        $planning = $this->seancePlanningService->find($id);
        if (!$planning) {
            return response()->json(['success' => false, 'message' => __('Séance planning introuvable.')], 404);
        }

        if (!$isAdmin) {
            $planning->loadMissing('emploiTemps');
            $formateurId = (int) ($user->formateur?->id ?? 0);
            if ($formateurId === 0 || (int) ($planning->emploiTemps?->formateur_id ?? 0) !== $formateurId) {
                abort(403, "Vous n'êtes pas autorisé à confirmer cette séance planning.");
            }
        }

        try {
            $seanceFormation = $this->seancePlanningService->confirmerEtCreerSeanceFormation(
                $id,
                $request->input('date_seance'),
                $request->input('remarque')
            );

            return response()->json([
                'success' => true,
                'seance_formation_id' => $seanceFormation->id,
                'redirect_url' => route('seanceFormations.show', ['seanceFormation' => $seanceFormation->id]),
                'message' => __('Séance de formation lancée : la feuille de présence a été générée.'),
            ]);
        } catch (BlException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }
}
