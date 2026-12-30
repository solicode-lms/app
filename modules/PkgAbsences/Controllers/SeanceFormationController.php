<?php

namespace Modules\PkgAbsences\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Modules\Core\App\Exceptions\BlException;
use Modules\PkgAbsences\App\Requests\SeanceFormationRequest;
use Modules\PkgAbsences\Controllers\Base\BaseSeanceFormationController;
use Modules\PkgAbsences\Services\PresenceService;
use Modules\PkgAutorisation\Models\Role;
use Modules\PkgWidgets\Services\WidgetActionAuthorizer;

class SeanceFormationController extends BaseSeanceFormationController
{
    protected array $filterableFields = [
        'seance_planning_id',
        'date_seance',
        'date_debut',
        'date_fin',
        'seancePlanning.code_seance',
        'seancePlanning.groupe_id',
        'seancePlanning.emploiTemps.formateur_id',
        'etat_seance',
        'mode_creation',
    ];

    /**
     * Exclut les filtres Date/DateRange gérés par `custom/_secondary_actions.blade.php` de la liste `<select>`.
     *
     * @return array<string, mixed>
     */
    protected function indexViewData(): array
    {
        $viewData = parent::indexViewData();
        $viewData['filters'] = collect($this->seanceFormationService->getFieldsFilterable())
            ->reject(static fn (array $f) => in_array($f['field'] ?? '', ['date_seance', 'date_debut', 'date_fin'], true))
            ->values()
            ->all();

        return $viewData;
    }

    /**
     * Synchronise les séances automatiques du formateur connecté avant le rendu initial.
     */
    public function index(Request $request)
    {
        $user = Auth::user();
        if (
            !$request->wantsJson()
            && !$request->ajax()
            && $user
            && !$user->hasAnyRole(['root', Role::RESPONSABLE_FORMATION_ROLE])
            && $user->hasAnyRole([Role::FORMATEUR_ROLE, Role::ADMIN_FORMATEUR_ROLE])
            && $user->formateur
        ) {
            $this->seanceFormationService->synchroniserSeancesAutomatiques(null, null, (int) $user->formateur->id);
        }

        return parent::index($request);
    }

    /**
     * Pré-remplit les champs calculés (`date_seance`, `groupe_label`, `creneau_label`, `code_seance_calcule`).
     */
    public function create()
    {
        $this->authorizeAction('create');
        $owned = $this->resolveOwnedFormConfig();
        $defaults = array_merge($this->defaultFormFields(), $owned['defaults']);

        return response()->json([
            'item' => $this->seanceFormationService->dataCalcul($defaults),
            'lockedFields' => $owned['lockedFields'],
        ]);
    }

    /**
     * Après création (hors AJAX), redirige directement vers la feuille d'appel (`show`).
     */
    public function store(SeanceFormationRequest $request)
    {
        $response = parent::store($request);

        if (!$request->wantsJson() && !$request->ajax() && $response instanceof JsonResponse) {
            $payload = $response->getData(true);
            $createdId = $payload['item']['id'] ?? null;
            if ($createdId) {
                return redirect()
                    ->route('seanceFormations.show', ['seanceFormation' => (int) $createdId])
                    ->with('success', $payload['message'] ?? __('Création réussie.'));
            }
        }

        return $response;
    }

    /**
     * Retourne les données JSON en AJAX ou rend la page Feuille d'appel ActiveUI en navigation directe.
     */
    public function show(string $id)
    {
        $request = request();
        if ($request->wantsJson() || $request->ajax()) {
            $response = parent::show($id);
            if ($response instanceof JsonResponse) {
                $payload = $response->getData(true);
                $entity = $this->seanceFormationService->edit((int) $id);
                if (is_array($payload) && $entity) {
                    $payload['statutCounts'] = app(PresenceService::class)->getStatutCountsForSeance((int) $id);
                    $payload['estSeanceEnCours'] = $this->seanceFormationService->estSeanceEnCours($entity);
                    $payload['estSeancePassee'] = $this->seanceFormationService->estSeancePassee($entity);
                    $response->setData($payload);
                }
            }

            return $response;
        }

        $seanceFormation = $this->seanceFormationService->edit((int) $id);
        abort_if(!$seanceFormation, 404);
        $this->authorize('view', $seanceFormation);

        $seanceFormation->loadMissing([
            'seancePlanning.groupe',
            'seancePlanning.emploiTemps.formateur',
        ]);

        return view('PkgAbsences::seanceFormation.custom.show', array_merge([
            'itemSeanceFormation' => $seanceFormation,
            'statutCounts' => app(PresenceService::class)->getStatutCountsForSeance((int) $id),
            'estSeanceEnCours' => $this->seanceFormationService->estSeanceEnCours($seanceFormation),
            'estSeancePassee' => $this->seanceFormationService->estSeancePassee($seanceFormation),
            'permissions' => $this->buildEntityPermissions('seanceFormation'),
            'presencePermissions' => $this->buildEntityPermissions('presence'),
        ], $this->indexViewData()));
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
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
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
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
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
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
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
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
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
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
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
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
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
        if (!$user || (!$user->hasRole('root') && !$user->can('edit-seanceFormation'))) {
            abort(403, 'Accès refusé — permission edit-seanceFormation requise.');
        }

        $scope = app(WidgetActionAuthorizer::class)->resolveDataScope($user);
        if ($scope['mode'] === 'apprenant') {
            abort(403, 'Accès réservé à l’équipe pédagogique.');
        }

        if ($scope['mode'] === 'formateur') {
            if (!$scope['formateur_id']) {
                abort(403, 'Profil formateur introuvable.');
            }

            return $scope['formateur_id'];
        }

        return null;
    }
}
