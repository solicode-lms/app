<?php

namespace Modules\PkgGapp\Controllers\GappStudio;

use App\Http\Controllers\Controller;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\Core\App\Exceptions\BlException;
use Modules\PkgGapp\Controllers\GappStudio\Concerns\AuthorizesGappStudio;
use Modules\PkgGapp\Services\GappStudio\StudioCliService;

/**
 * Contrôleur dédié à l'exécution sécurisée des commandes CLI Gapp (unitaire & batch).
 */
class StudioCliController extends Controller
{
    use AuthorizesGappStudio;

    public function __construct(
        private readonly StudioCliService $cliService,
    ) {
    }

    /**
     * @DynamicPermissionIgnore
     */
    public function runCommand(Request $request): JsonResponse
    {
        $user = $this->authorizedStudioUser();
        if (!$user) {
            return response()->json(['message' => __("Accès refusé.")], 403);
        }

        $validated = $request->validate([
            'action' => ['required', 'string', 'max:50'],
            'e_model_id' => ['nullable', 'integer', 'min:1'],
        ]);

        try {
            $result = $this->cliService->executeCliAction(
                $validated['action'],
                isset($validated['e_model_id']) ? (int) $validated['e_model_id'] : null,
                $user
            );

            return response()->json([
                'success' => $result['success'],
                'result' => $result,
                'message' => $result['success']
                    ? __('Commande :cmd exécutée.', ['cmd' => $result['command']])
                    : __('Commande :cmd terminée (code :code).', ['cmd' => $result['command'], 'code' => $result['exit_code']]),
            ], 200);
        } catch (AuthorizationException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 403);
        } catch (BlException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    /**
     * @DynamicPermissionIgnore
     */
    public function runBatch(Request $request): JsonResponse
    {
        $user = $this->authorizedStudioUser();
        if (!$user) {
            return response()->json(['message' => __("Accès refusé.")], 403);
        }

        $validated = $request->validate([
            'e_model_ids' => ['required', 'array', 'min:1'],
            'e_model_ids.*' => ['integer', 'min:1'],
            'export_after' => ['nullable', 'boolean'],
            'sync_before' => ['nullable', 'boolean'],
        ]);

        try {
            $result = $this->cliService->executeBatchGenerate(
                $validated['e_model_ids'],
                (bool) ($validated['sync_before'] ?? false),
                $user
            );

            return response()->json([
                'success' => $result['success'],
                'result' => $result,
                'message' => $result['success']
                    ? __('Génération par lot terminée (:cmd).', ['cmd' => $result['command']])
                    : __('Génération par lot terminée avec erreurs.'),
            ], 200);
        } catch (AuthorizationException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 403);
        } catch (BlException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }
}
