<?php

namespace Modules\PkgGapp\Controllers;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Modules\Core\App\Exceptions\BlException;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgGapp\Controllers\Base\BaseGappEntityController;
use Modules\PkgGapp\Services\CrudCustomizationAnalyzerService;
use Modules\PkgGapp\Services\GappStudio\StudioAccessService;
use Modules\PkgGapp\Services\GappStudio\StudioCliService;
use Modules\PkgGapp\Services\GappStudio\StudioPendingChangesService;
use Modules\PkgGapp\Services\GappStudio\YamlGappRepository;

/**
 * Contrôleur applicatif GappEntity — expose les actions CLI, Audit Custom et Pending Changes
 * pour le Studio Gapp natif en réutilisant intégralement les services de `PkgGapp`.
 *
 * @gapp-custom-validated: 2026-12-28 | Endpoints natifs CLI, Audit Custom & Pending Changes (DRY sur Studio*Services)
 * @gapp-version V3
 */
class GappEntityController extends BaseGappEntityController
{
    /**
     * Transmet les capacités CLI et les modifications en attente aux slots de la vue index.
     *
     * @return array<string, mixed>
     */
    protected function indexViewData(): array
    {
        $user = Auth::user();
        $canExecuteCli = $user instanceof User
            && app(StudioAccessService::class)->canExecuteCli($user);

        return array_merge(parent::indexViewData(), [
            'canExecuteCli' => $canExecuteCli,
            'initialPendingChanges' => app(StudioPendingChangesService::class)->getPendingSummary(),
        ]);
    }

    /**
     * Retourne l'audit des verrous et customisations d'une entité pour le `custom_block` du formulaire.
     *
     * @DynamicPermissionIgnore
     */
    public function auditSummary(int $id): JsonResponse
    {
        $this->authorizeAction('show');
        $model = app(YamlGappRepository::class)->findModelById($id);
        if (!$model) {
            return response()->json(['success' => false, 'message' => __('Entité introuvable.')], 404);
        }

        $audit = app(CrudCustomizationAnalyzerService::class)->inspectModel($model);

        return response()->json([
            'success' => true,
            'entity' => [
                'id' => (int) $model['id'],
                'name' => (string) $model['name'],
                'package_name' => (string) $model['package_name'],
                'storage_driver' => (string) ($model['storage_driver'] ?? 'sql'),
            ],
            'audit' => $audit,
        ]);
    }

    /**
     * Déclenche `gapp make:crud <Entity> .` depuis une ligne du CRUD `GappEntity`.
     *
     * @DynamicPermissionIgnore
     */
    public function runMakeCrud(int $id): JsonResponse
    {
        $user = Auth::user();
        if (!$user instanceof User) {
            return response()->json(['success' => false, 'message' => __('Non authentifié.')], 401);
        }

        try {
            $res = app(StudioCliService::class)->executeCliAction('make:crud', $id, $user);

            return response()->json($res, !empty($res['success']) ? 200 : 422);
        } catch (AuthorizationException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 403);
        } catch (BlException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    /**
     * Déclenche une commande CLI globale (`sync`, `check:version`, `module:status`) ou un lot `make:crud`.
     *
     * @DynamicPermissionIgnore
     */
    public function runCliAction(Request $request): JsonResponse
    {
        $user = Auth::user();
        if (!$user instanceof User) {
            return response()->json(['success' => false, 'message' => __('Non authentifié.')], 401);
        }

        $action = trim((string) $request->input('action', ''));
        $cliService = app(StudioCliService::class);

        try {
            if ($action === 'batch') {
                $ids = is_array($request->input('model_ids')) ? $request->input('model_ids') : [];
                $syncBefore = filter_var($request->input('sync_before', false), FILTER_VALIDATE_BOOLEAN);
                $res = $cliService->executeBatchGenerate($ids, $syncBefore, $user);

                return response()->json($res, !empty($res['success']) ? 200 : 422);
            }

            $modelId = $request->filled('model_id') ? (int) $request->input('model_id') : null;
            $res = $cliService->executeCliAction($action, $modelId, $user);

            return response()->json($res, !empty($res['success']) ? 200 : 422);
        } catch (AuthorizationException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 403);
        } catch (BlException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    /**
     * Retourne le récapitulatif des modifications en attente de régénération.
     *
     * @DynamicPermissionIgnore
     */
    public function pendingChanges(): JsonResponse
    {
        $this->authorizeAction('index');

        return response()->json([
            'success' => true,
            'pending_changes' => app(StudioPendingChangesService::class)->getPendingSummary(),
        ]);
    }

    /**
     * Annule une modification en attente (`revert`) et restaure la valeur YAML initiale.
     *
     * @DynamicPermissionIgnore
     */
    public function revertPendingChange(Request $request): JsonResponse
    {
        $this->authorizeAction('update');
        $changeKey = trim((string) $request->input('change_key', ''));
        if ($changeKey === '') {
            return response()->json(['success' => false, 'message' => __('Clé de changement manquante.')], 422);
        }

        try {
            $summary = app(StudioPendingChangesService::class)->revertChange($changeKey);

            return response()->json([
                'success' => true,
                'pending_changes' => $summary,
            ]);
        } catch (BlException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }
}
