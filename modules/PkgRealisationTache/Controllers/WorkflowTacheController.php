<?php

namespace Modules\PkgRealisationTache\Controllers;

use Illuminate\Http\Request;
use Modules\Core\App\Helpers\JsonResponseHelper;
use Modules\PkgRealisationTache\Controllers\Base\BaseWorkflowTacheController;

/**
 * Contrôleur applicatif WorkflowTache — réservé aux personnalisations métier du développeur.
 *
 * @gapp-version V3
 */
class WorkflowTacheController extends BaseWorkflowTacheController
{
    /**
     * @DynamicPermissionIgnore
     * Resynchronise tous les états de réalisation des tâches des formateurs depuis les workflows.
     */
    public function resyncEtatsFormateurs(Request $request)
    {
        $user = auth()->user();
        $authorized = $user && (
            $user->hasRole('root')
            || $user->can('create-workflowTache')
            || $user->can('edit-workflowTache')
        );

        if (!$authorized) {
            abort(403, 'Permission refusée : create-workflowTache ou edit-workflowTache.');
        }

        $total = $this->workflowTacheService->resyncEtatsFormateurs();

        $message = "Synchronisation terminée : {$total} état(s) mis à jour.";

        if ($request->wantsJson() || $request->ajax()) {
            return JsonResponseHelper::success($message, ['total' => $total]);
        }

        return redirect()->route('workflowTaches.index')->with(
            'success',
            $message
        );
    }
}

