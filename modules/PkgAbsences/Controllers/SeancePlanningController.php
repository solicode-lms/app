<?php

namespace Modules\PkgAbsences\Controllers;

use Carbon\Carbon;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Modules\Core\App\Exceptions\BlException;
use Modules\PkgAbsences\Controllers\Base\BaseSeancePlanningController;
use Modules\PkgAbsences\Services\SeanceFormationService;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgRealisationTache\Services\SeanceService;

class SeancePlanningController extends BaseSeancePlanningController
{
    protected array $booleanFields = ['est_confirmee'];
    protected array $defaultFormValues = [
        'emploi_temps_id' => '',
        'groupe_id' => '',
        'jour_semaine' => '',
        'code_seance' => '',
        'est_confirmee' => false,
        'remarque' => '',
    ];

    /**
     * Restreint les groupes affichés aux groupes du formateur connecté pour les modales V3.
     *
     * @return array<string, mixed>
     */
    protected function indexViewData(): array
    {
        $viewData = parent::indexViewData();
        $formateur = $this->getFormateurConnecteNonAdmin();

        if ($formateur) {
            $viewData['groupes'] = $formateur->groupes()->orderBy('nom')->get();
        }

        return $viewData;
    }

    /**
     * Pré-sélectionne le groupe s'il n'en possède qu'un seul pour le formateur connecté.
     */
    public function create()
    {
        $this->authorizeAction('create');
        $owned = $this->resolveOwnedFormConfig();
        $defaults = array_merge($this->defaultFormFields(), $owned['defaults']);

        $formateur = $this->getFormateurConnecteNonAdmin();
        if ($formateur) {
            $groupes = $formateur->groupes()->orderBy('nom')->get();
            if ($groupes->count() === 1 && empty($defaults['groupe_id'])) {
                $defaults['groupe_id'] = (int) $groupes->first()->id;
            }
        }

        return response()->json([
            'item' => $defaults,
            'lockedFields' => $owned['lockedFields'],
        ]);
    }

    private function getFormateurConnecteNonAdmin()
    {
        $user = Auth::user();
        if (
            $user
            && !$user->hasAnyRole(['root', Role::RESPONSABLE_FORMATION_ROLE])
            && $user->hasAnyRole([Role::FORMATEUR_ROLE, Role::ADMIN_FORMATEUR_ROLE])
        ) {
            return $user->formateur;
        }

        return null;
    }

    /**
     * Retourne l'état du créneau horaire actuel pour le formateur connecté :
     * - séance(s) planifiée(s) à confirmer (mode = 'confirm'),
     * - ou proposition de création d'une nouvelle séance planning (mode = 'create').
     *
     * @DynamicPermissionIgnore
     */
    public function aConfirmer(): JsonResponse
    {
        $user = Auth::user();
        if (!$user || !$user->hasAnyRole([Role::FORMATEUR_ROLE, Role::ADMIN_FORMATEUR_ROLE]) || !$user->formateur) {
            return response()->json([
                'has_pending' => false,
                'needs_creation' => false,
                'mode' => null,
                'plannings' => [],
                'groupes' => [],
            ]);
        }

        $now = Carbon::now();
        app(SeanceFormationService::class)->synchroniserSeancesAutomatiques($now, null, (int) $user->formateur->id);
        $etat = $this->seancePlanningService->getEtatConfirmationCourante((int) $user->formateur->id, $now, null, false);

        $seances = collect(app(SeanceService::class)->getSeances())->keyBy('id');
        $plannings = $etat['plannings']->map(function ($planning) use ($seances, $now) {
            $seanceConfig = $seances->get($planning->code_seance);

            return [
                'id' => $planning->id,
                'groupe_nom' => $planning->groupe?->nom ?? ($planning->groupe?->code ?? ''),
                'code_seance' => $planning->code_seance,
                'seance_nom' => $seanceConfig['nom'] ?? $planning->code_seance,
                'date_seance' => $now->format('d/m/Y'),
            ];
        })->values();

        $groupes = $etat['groupes']->map(fn ($groupe) => [
            'id' => $groupe->id,
            'code' => $groupe->code ?? $groupe->nom,
            'nom' => $groupe->nom ?? $groupe->code,
        ])->values();

        return response()->json([
            'has_pending' => $etat['mode'] === 'confirm',
            'needs_creation' => $etat['mode'] === 'create',
            'mode' => $etat['mode'],
            'already_launched' => $etat['already_launched'],
            'has_emploi_temp' => $etat['has_emploi_temp'],
            'seance' => $etat['seance'],
            'plannings' => $plannings,
            'groupes' => $groupes,
        ]);
    }

    /**
     * Crée (si besoin) l'emploi du temps jusqu'au 31/07, crée uniquement la séance planning
     * du créneau horaire actuel, la confirme et lance la feuille de présence.
     *
     * @DynamicPermissionIgnore
     */
    public function creerEtConfirmer(Request $request): JsonResponse
    {
        $user = Auth::user();
        if (!$user || !$user->hasAnyRole([Role::FORMATEUR_ROLE, Role::ADMIN_FORMATEUR_ROLE]) || !$user->formateur) {
            abort(403, 'Accès réservé aux formateurs.');
        }

        $validated = $request->validate([
            'groupe_id' => 'required|integer|exists:groupes,id',
            'remarque' => 'nullable|string',
        ]);

        try {
            $result = $this->seancePlanningService->creerEtConfirmerSeanceCourante(
                (int) $user->formateur->id,
                (int) $validated['groupe_id'],
                Carbon::now(),
                null,
                $validated['remarque'] ?? null
            );

            $seanceFormation = $result['seance_formation'];
            $planning = $result['seance_planning'];

            return response()->json([
                'success' => true,
                'emploi_temp_id' => $result['emploi_temp']->id,
                'seance_planning_id' => $planning->id,
                'seance_formation_id' => $seanceFormation->id,
                'redirect_url' => route('seanceFormations.show', ['seanceFormation' => $seanceFormation->id]),
                'message' => __('Séance planning créée et confirmée : la feuille de présence a été générée.'),
            ]);
        } catch (BlException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    /**
     * Confirme une séance planning et lance automatiquement la SeanceFormation et les présences associées.
     *
     * @DynamicPermissionIgnore
     */
    public function confirmer(Request $request, int $id): JsonResponse
    {
        $user = Auth::user();
        $isAdmin = $user && $user->hasAnyRole([Role::RESPONSABLE_FORMATION_ROLE, 'root']);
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
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }
}
