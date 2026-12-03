<?php

namespace Modules\PkgAbsences\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Auth;
use Modules\Core\App\Exceptions\BlException;
use Modules\PkgAbsences\Controllers\Base\BaseSeanceFormationController;
use Modules\PkgAbsences\Services\PresenceService;
use Modules\PkgApprenants\Services\GroupeService;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgRealisationTache\Services\SeanceService;

class SeanceFormationController extends BaseSeanceFormationController
{
    /**
     * Enrichit les données du formulaire de création avec les groupes et les créneaux S1-S3
     * pour permettre la création automatique de la SeancePlanning.
     */
    protected function dataForCreateView(): array
    {
        $viewData = parent::dataForCreateView();

        $user = Auth::user();
        $groupes = ($user && $user->hasRole(Role::FORMATEUR_ROLE) && !$user->hasAnyRole([Role::ADMIN_ROLE, 'root']) && $user->formateur)
            ? $user->formateur->groupes()->orderBy('nom')->get()
            : app(GroupeService::class)->all();

        $seancesOptions = app(SeanceService::class)->getSeances();

        return array_merge($viewData, compact('groupes', 'seancesOptions'));
    }

    /**
     * Enrichit la vue de détail d'une séance avec les compteurs des 4 états calculés.
     */
    protected function dataForShowView(string $id): array
    {
        $viewData = parent::dataForShowView($id);
        $statutCounts = app(PresenceService::class)->getStatutCountsForSeance((int) $id);

        return array_merge($viewData, compact('statutCounts'));
    }

    /**
     * Valide en lot toutes les présences en état A_VERIFIER d'une séance de formation.
     *
     * @DynamicPermissionIgnore
     */
    public function validerConfirmes(int $id): JsonResponse
    {
        $formateurId = $this->autoriserFormateurOuAdmin();

        try {
            $count = app(PresenceService::class)->validerToutesConfirmationsSeance($id, $formateurId);

            return response()->json([
                'success' => true,
                'validated_count' => $count,
                'message' => __("{$count} présence(s) validée(s)."),
            ]);
        } catch (BlException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Clôture la séance de formation et bascule les apprenants non confirmés en Absent.
     *
     * @DynamicPermissionIgnore
     */
    public function cloturer(int $id): JsonResponse
    {
        $formateurId = $this->autoriserFormateurOuAdmin();

        $seanceFormation = $this->seanceFormationService->find($id);
        if (!$seanceFormation) {
            return response()->json(['success' => false, 'message' => __('Séance de formation introuvable.')], 404);
        }

        if ($formateurId !== null) {
            $seanceFormation->loadMissing('seancePlanning.emploiTemps');
            if ((int) ($seanceFormation->seancePlanning?->emploiTemps?->formateur_id ?? 0) !== $formateurId) {
                abort(403, "Vous n'êtes pas autorisé à clôturer cette séance.");
            }
        }

        try {
            $this->seanceFormationService->cloturerSeance($id);

            return response()->json([
                'success' => true,
                'message' => __('La séance a été clôturée : les apprenants non confirmés ont été marqués absents.'),
            ]);
        } catch (BlException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    private function autoriserFormateurOuAdmin(): ?int
    {
        $user = Auth::user();
        $isAdmin = $user && $user->hasAnyRole([Role::ADMIN_ROLE, 'root']);
        $isFormateur = $user && $user->hasAnyRole([Role::FORMATEUR_ROLE, Role::ADMIN_FORMATEUR_ROLE]);

        if (!$isAdmin && !$isFormateur) {
            abort(403, 'Accès réservé aux formateurs et administrateurs.');
        }

        if ($isAdmin) {
            return null;
        }

        $formateurId = $user->formateur?->id;
        if (!$formateurId) {
            abort(403, 'Profil formateur introuvable.');
        }

        return (int) $formateurId;
    }
}
