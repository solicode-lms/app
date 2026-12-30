<?php

namespace Modules\PkgAbsences\Controllers;

use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Modules\Core\App\Exceptions\BlException;
use Modules\Core\App\Helpers\JsonResponseHelper;
use Modules\PkgAbsences\App\Requests\EmploiTempRequest;
use Modules\PkgAbsences\Controllers\Base\BaseEmploiTempController;
use Modules\PkgAutorisation\Models\Role;

class EmploiTempController extends BaseEmploiTempController
{
    protected array $filterableFields = [
        'formateur_id',
        'annee_formation_id',
        'etat_actif',
        'gestion_auto',
    ];

    /**
     * Restreint la liste des formateurs au seul formateur connecté pour les modales V3.
     *
     * @return array<string, mixed>
     */
    protected function indexViewData(): array
    {
        $viewData = parent::indexViewData();
        $formateurConnecte = $this->getFormateurConnecteNonAdmin();

        if ($formateurConnecte) {
            $viewData['formateurs'] = collect([$formateurConnecte]);
            $viewData['groupes'] = $formateurConnecte->groupes()->orderBy('nom')->get();
            $viewData['isFormateurRestreint'] = true;
        } else {
            $viewData['isFormateurRestreint'] = false;
        }

        return $viewData;
    }

    /**
     * Pré-remplit les champs calculés (`titre`, `date_debut`, `date_fin` 31/07, `est_actif`, `gestion_automatique_absence`).
     */
    public function create()
    {
        $this->authorizeAction('create');
        $owned = $this->resolveOwnedFormConfig();
        $defaults = array_merge($this->defaultFormFields(), $owned['defaults']);

        return response()->json([
            'item' => $this->emploiTempService->dataCalcul($defaults),
            'lockedFields' => $owned['lockedFields'],
        ]);
    }

    /**
     * Après création (hors AJAX), redirige vers la fiche détaillée pour ajouter les créneaux.
     */
    public function store(EmploiTempRequest $request)
    {
        $response = parent::store($request);

        if (!$request->wantsJson() && !$request->ajax() && $response instanceof JsonResponse) {
            $payload = $response->getData(true);
            $createdId = $payload['item']['id'] ?? null;
            if ($createdId) {
                return redirect()
                    ->route('emploiTemps.show', ['emploiTemp' => (int) $createdId])
                    ->with('success', $payload['message'] ?? __('Création réussie.'));
            }
        }

        return $response;
    }

    /**
     * Retourne JSON en AJAX ou rend la fiche détaillée des créneaux ActiveUI en navigation directe.
     */
    public function show(string $id)
    {
        $request = request();
        if ($request->wantsJson() || $request->ajax()) {
            return parent::show($id);
        }

        $emploiTemp = $this->emploiTempService->edit((int) $id);
        abort_if(!$emploiTemp, 404);
        $this->authorize('view', $emploiTemp);

        $emploiTemp->loadMissing(['formateur', 'anneeFormation', 'seancePlannings']);

        return view('PkgAbsences::emploiTemp.custom.show', array_merge([
            'itemEmploiTemp' => $emploiTemp,
            'permissions' => $this->buildEntityPermissions('emploiTemp'),
            'seancePlanningPermissions' => $this->buildEntityPermissions('seancePlanning'),
        ], $this->indexViewData()));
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
     * Active un emploi du temps existant en un clic.
     *
     * @DynamicPermissionIgnore
     */
    public function activer(Request $request, int $id)
    {
        $this->authorizeAction('update');

        $emploiTemp = $this->emploiTempService->find($id);
        if (!$emploiTemp) {
            return response()->json(['success' => false, 'message' => __('Emploi du temps introuvable.')], 404);
        }

        $user = Auth::user();
        $isAdmin = $user && $user->hasAnyRole([Role::RESPONSABLE_FORMATION_ROLE, 'root']);
        if (!$isAdmin) {
            $formateurId = (int) ($user?->formateur?->id ?? session('formateur_id') ?? 0);
            if ($formateurId === 0 || (int) $emploiTemp->formateur_id !== $formateurId) {
                abort(403, "Vous n'êtes pas autorisé à activer cet emploi du temps.");
            }
        }

        try {
            $active = $this->emploiTempService->activerEmploiTemp($id);

            return response()->json([
                'success' => true,
                'entity_id' => $active->id,
                'message' => __("L'emploi du temps est désormais actif."),
            ]);
        } catch (BlException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    /**
     * Clone un emploi du temps existant en un nouvel emploi inactif (`est_actif = false`).
     *
     * @DynamicPermissionIgnore
     */
    public function cloner(Request $request, int $id)
    {
        $this->authorizeAction('create');

        $source = $this->emploiTempService->find($id);
        if (!$source) {
            return $request->wantsJson() || $request->ajax()
                ? response()->json(['success' => false, 'message' => __('Emploi du temps introuvable.')], 404)
                : redirect()->route('emploiTemps.index')->with('error', __('Emploi du temps introuvable.'));
        }

        $user = Auth::user();
        $isAdmin = $user && $user->hasAnyRole([Role::RESPONSABLE_FORMATION_ROLE, 'root']);
        if (!$isAdmin) {
            $formateurId = (int) ($user?->formateur?->id ?? session('formateur_id') ?? 0);
            if ($formateurId === 0 || (int) $source->formateur_id !== $formateurId) {
                abort(403, "Vous n'êtes pas autorisé à cloner cet emploi du temps.");
            }
        }

        try {
            $nouveau = $this->emploiTempService->clonerEmploiTemp($id);
            $message = __("L'emploi du temps a été cloné (état inactif). Activez-le lorsqu'il est prêt.");

            if ($request->wantsJson() || $request->ajax()) {
                return JsonResponseHelper::success($message, ['entity_id' => $nouveau->id]);
            }

            return redirect()->route('emploiTemps.index')->with('success', $message);
        } catch (BlException $e) {
            if ($request->wantsJson() || $request->ajax()) {
                return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
            }

            return redirect()->route('emploiTemps.index')->with('error', $e->getMessage());
        }
    }
}
