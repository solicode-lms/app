<?php

namespace Modules\PkgAbsences\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Modules\Core\App\Exceptions\BlException;
use Modules\Core\App\Helpers\JsonResponseHelper;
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
