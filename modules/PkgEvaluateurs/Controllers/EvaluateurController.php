<?php

namespace Modules\PkgEvaluateurs\Controllers;

use Illuminate\Http\Request;
use Modules\Core\App\Helpers\JsonResponseHelper;
use Modules\PkgEvaluateurs\Controllers\Base\BaseEvaluateurController;

/**
 * Contrôleur applicatif Evaluateur — réinitialisation de mot de passe JSON/HTML.
 *
 * @gapp-version V3
 */
class EvaluateurController extends BaseEvaluateurController
{
    public function initPassword(Request $request, string $id)
    {
        $updated = $this->evaluateurService->initPassword((int) $id);
        abort_if(!$updated, 404);

        $message = 'Le mot de passe a été réinitialisé avec succès.';
        if ($request->wantsJson() || $request->ajax()) {
            return JsonResponseHelper::success($message);
        }

        return redirect()->route('evaluateurs.index')->with('success', $message);
    }
}
