<?php

namespace Modules\PkgAbsences\Controllers;

use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Modules\Core\App\Exceptions\BlException;
use Modules\Core\App\Helpers\JsonResponseHelper;
use Modules\PkgAbsences\App\Requests\EmploiTempRequest;
use Modules\PkgAbsences\Controllers\Base\BaseEmploiTempController;
use Modules\PkgAutorisation\Models\Role;

class EmploiTempController extends BaseEmploiTempController
{
    /**
     * Restreint la liste des formateurs au seul formateur connecté et pré-remplit les valeurs par défaut.
     */
    protected function dataForCreateView(): array
    {
        $viewData = parent::dataForCreateView();
        $formateurConnecte = $this->getFormateurConnecteNonAdmin();

        if ($formateurConnecte) {
            $viewData['formateurs'] = collect([$formateurConnecte]);
            $viewData['isFormateurRestreint'] = true;
        } else {
            $viewData['isFormateurRestreint'] = false;
        }

        $viewData['itemEmploiTemp'] = $this->emploiTempService->dataCalcul(
            $viewData['itemEmploiTemp']->getAttributes()
        );

        return $viewData;
    }

    /**
     * Restreint le sélecteur formateur au formateur connecté lors de l'édition.
     */
    protected function dataForEditView(string $id): array
    {
        $viewData = parent::dataForEditView($id);
        $formateurConnecte = $this->getFormateurConnecteNonAdmin();

        if ($formateurConnecte) {
            $viewData['formateurs'] = collect([$formateurConnecte]);
            $viewData['itemEmploiTemp']->formateur_id = $formateurConnecte->id;
            $viewData['isFormateurRestreint'] = true;
        } else {
            $viewData['isFormateurRestreint'] = false;
        }

        return $viewData;
    }

    private function getFormateurConnecteNonAdmin()
    {
        $user = Auth::user();
        if (
            $user
            && !$user->hasAnyRole(['root', Role::ADMIN_ROLE])
            && $user->hasAnyRole([Role::FORMATEUR_ROLE, Role::ADMIN_FORMATEUR_ROLE])
        ) {
            return $user->formateur;
        }

        return null;
    }

    /**
     * Après création (hors AJAX), redirige vers la fiche détaillée pour ajouter les créneaux.
     */
    public function store(EmploiTempRequest $request)
    {
        $response = parent::store($request);

        if (!$request->ajax() && $response instanceof RedirectResponse) {
            $targetUrl = $response->getTargetUrl();
            if (preg_match('#/emploiTemps/(\d+)/edit#', $targetUrl, $matches)) {
                return redirect()
                    ->route('emploiTemps.show', ['emploiTemp' => (int) $matches[1]])
                    ->with('success', session('success'));
            }
        }

        return $response;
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
        $isAdmin = $user && $user->hasAnyRole([Role::ADMIN_ROLE, 'root']);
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
     * Clone un emploi du temps existant en un nouvel emploi inactif (est_actif = false).
     *
     * @DynamicPermissionIgnore
     */
    public function cloner(Request $request, int $id)
    {
        $this->authorizeAction('create');

        $source = $this->emploiTempService->find($id);
        if (!$source) {
            return $request->ajax()
                ? response()->json(['success' => false, 'message' => __('Emploi du temps introuvable.')], 404)
                : redirect()->route('emploiTemps.index')->with('error', __('Emploi du temps introuvable.'));
        }

        $user = Auth::user();
        $isAdmin = $user && $user->hasAnyRole([Role::ADMIN_ROLE, 'root']);
        if (!$isAdmin) {
            $formateurId = (int) ($user?->formateur?->id ?? session('formateur_id') ?? 0);
            if ($formateurId === 0 || (int) $source->formateur_id !== $formateurId) {
                abort(403, "Vous n'êtes pas autorisé à cloner cet emploi du temps.");
            }
        }

        try {
            $nouveau = $this->emploiTempService->clonerEmploiTemp($id);
            $message = __("L'emploi du temps a été cloné (état inactif). Activez-le lorsqu'il est prêt.");

            if ($request->ajax()) {
                return JsonResponseHelper::success($message, ['entity_id' => $nouveau->id]);
            }

            return redirect()->route('emploiTemps.index')->with('success', $message);
        } catch (BlException $e) {
            if ($request->ajax()) {
                return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
            }

            return redirect()->route('emploiTemps.index')->with('error', $e->getMessage());
        }
    }
}
