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
    protected array $filterableFields = [
        'seance_formation_id',
        'apprenant_id',
        'date_debut',
        'date_fin',
        'seanceFormation.seancePlanning.code_seance',
        'seanceFormation.seancePlanning.groupe_id',
        'seanceFormation.seancePlanning.emploiTemps.formateur_id',
        'statut_calcule',
    ];

    /**
     * Exclut `date_debut` et `date_fin` (rendus en `<input type="date">` dans `custom/_secondary_actions.blade.php`).
     *
     * @return array<string, mixed>
     */
    protected function indexViewData(): array
    {
        $viewData = parent::indexViewData();
        $viewData['filters'] = collect($this->presenceService->getFieldsFilterable())
            ->reject(static fn (array $f) => in_array($f['field'] ?? '', ['date_debut', 'date_fin'], true))
            ->values()
            ->all();

        return $viewData;
    }

    /**
     * Ajoute les compteurs de la séance lorsque la liste JSON est filtrée sur `seance_formation_id`.
     */
    public function index(Request $request)
    {
        $response = parent::index($request);

        if (($request->wantsJson() || $request->ajax()) && $response instanceof JsonResponse) {
            $filters = $this->extractIndexFilters($request);
            $seanceFormationId = (int) ($filters['seance_formation_id'] ?? 0);
            if ($seanceFormationId > 0) {
                $payload = $response->getData(true);
                if (is_array($payload)) {
                    $payload['seance_statut_counts'] = $this->presenceService->getStatutCountsForSeance($seanceFormationId);
                    $response->setData($payload);
                }
            }
        }

        return $response;
    }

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
        $isAdmin = $user && $user->hasAnyRole([Role::RESPONSABLE_FORMATION_ROLE, 'root']);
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
