<?php

namespace Modules\PkgAbsences\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Modules\Core\App\Exceptions\BlException;
use Modules\PkgAbsences\App\Requests\SeanceFormationRequest;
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
     * Après création (hors AJAX), redirige directement vers la feuille d'appel (show).
     */
    public function store(SeanceFormationRequest $request)
    {
        $response = parent::store($request);

        if (!$request->ajax() && $response instanceof RedirectResponse) {
            $targetUrl = $response->getTargetUrl();
            if (preg_match('#/seanceFormations/(\d+)/edit#', $targetUrl, $matches)) {
                return redirect()
                    ->route('seanceFormations.show', ['seanceFormation' => (int) $matches[1]])
                    ->with('success', session('success'));
            }
        }

        return $response;
    }

    /**
     * Enrichit la vue de détail d'une séance avec les compteurs des 4 états calculés
     * et l'état temporel du créneau (en cours vs déjà passé).
     */
    protected function dataForShowView(string $id): array
    {
        $viewData = parent::dataForShowView($id);
        $statutCounts = app(PresenceService::class)->getStatutCountsForSeance((int) $id);
        $seanceFormation = $viewData['itemSeanceFormation'] ?? null;

        $estSeanceEnCours = $seanceFormation
            ? $this->seanceFormationService->estSeanceEnCours($seanceFormation)
            : false;
        $estSeancePassee = $seanceFormation
            ? $this->seanceFormationService->estSeancePassee($seanceFormation)
            : false;

        return array_merge($viewData, compact('statutCounts', 'estSeanceEnCours', 'estSeancePassee'));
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
     * Marque en lot comme présents tous les apprenants « En attente » d'une séance ouverte.
     *
     * @DynamicPermissionIgnore
     */
    public function marquerTousPresents(int $id): JsonResponse
    {
        $formateurId = $this->autoriserFormateurOuAdmin();

        try {
            $count = app(PresenceService::class)->marquerTousEnAttentePresents($id, $formateurId);

            return response()->json([
                'success' => true,
                'updated_count' => $count,
                'message' => __("{$count} apprenant(s) « En attente » marqué(s) présent(s)."),
            ]);
        } catch (BlException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Marque en lot comme absents tous les apprenants « En attente » d'une séance ouverte.
     *
     * @DynamicPermissionIgnore
     */
    public function marquerTousAbsents(int $id): JsonResponse
    {
        $formateurId = $this->autoriserFormateurOuAdmin();

        try {
            $count = app(PresenceService::class)->marquerTousEnAttenteAbsents($id, $formateurId);

            return response()->json([
                'success' => true,
                'updated_count' => $count,
                'message' => __("{$count} apprenant(s) « En attente » marqué(s) absent(s)."),
            ]);
        } catch (BlException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Active ou désactive le forçage de demande de confirmation côté apprenants.
     *
     * @DynamicPermissionIgnore
     */
    public function forcerConfirmation(Request $request, int $id): JsonResponse
    {
        $formateurId = $this->autoriserFormateurOuAdmin();
        if (!$this->verifierAccesSeance($id, $formateurId)) {
            return response()->json(['success' => false, 'message' => __('Séance de formation introuvable.')], 404);
        }

        $forcer = $request->has('forcer') ? $request->boolean('forcer') : true;

        try {
            $seance = $this->seanceFormationService->forcerConfirmationApprenant($id, $forcer);

            return response()->json([
                'success' => true,
                'forcer_confirmation_apprenant' => (bool) $seance->forcer_confirmation_apprenant,
                'message' => $seance->forcer_confirmation_apprenant
                    ? __('La demande de confirmation de présence est désormais forcée pour les apprenants.')
                    : __('Le forçage de confirmation apprenant a été désactivé.'),
            ]);
        } catch (BlException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Clôture la séance de formation : valide les confirmations apprenants puis marque les non-confirmés absents.
     *
     * @DynamicPermissionIgnore
     */
    public function cloturer(int $id): JsonResponse
    {
        $formateurId = $this->autoriserFormateurOuAdmin();
        if (!$this->verifierAccesSeance($id, $formateurId)) {
            return response()->json(['success' => false, 'message' => __('Séance de formation introuvable.')], 404);
        }

        try {
            $this->seanceFormationService->cloturerSeance($id);

            return response()->json([
                'success' => true,
                'message' => __('La séance a été clôturée : les apprenants ayant confirmé ont été validés présents et les autres marqués absents.'),
            ]);
        } catch (BlException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    /**
     * Réouvre une séance clôturée pour reprendre ou corriger l'appel.
     *
     * @DynamicPermissionIgnore
     */
    public function reouvrir(int $id): JsonResponse
    {
        $formateurId = $this->autoriserFormateurOuAdmin();
        if (!$this->verifierAccesSeance($id, $formateurId)) {
            return response()->json(['success' => false, 'message' => __('Séance de formation introuvable.')], 404);
        }

        try {
            $this->seanceFormationService->reouvrirSeance($id);

            return response()->json([
                'success' => true,
                'message' => __('La séance a été réouverte pour la reprise de l’appel.'),
            ]);
        } catch (BlException $e) {
            return response()->json([
                'success' => false,
                'message' => $e->getMessage(),
            ], 422);
        }
    }

    private function verifierAccesSeance(int $id, ?int $formateurId): bool
    {
        $seanceFormation = $this->seanceFormationService->find($id);
        if (!$seanceFormation) {
            return false;
        }

        if ($formateurId !== null) {
            $seanceFormation->loadMissing('seancePlanning.emploiTemps');
            if ((int) ($seanceFormation->seancePlanning?->emploiTemps?->formateur_id ?? 0) !== $formateurId) {
                abort(403, "Vous n'êtes pas autorisé à modifier cette séance.");
            }
        }

        return true;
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
