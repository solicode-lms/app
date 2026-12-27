<?php

namespace Modules\PkgGapp\Controllers\GappStudio;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\Core\App\Exceptions\BlException;
use Modules\PkgGapp\App\Enums\FieldTypeEnum;
use Modules\PkgGapp\Controllers\GappStudio\Concerns\AuthorizesGappStudio;
use Modules\PkgGapp\Services\GappStudio\StudioAccessService;
use Modules\PkgGapp\Services\GappStudio\StudioAuditFileService;
use Modules\PkgGapp\Services\GappStudio\StudioCatalogService;
use Modules\PkgGapp\Services\GappStudio\StudioMetadataService;
use Modules\PkgGapp\Services\GappStudio\StudioPendingChangesService;
use Modules\PkgGapp\Services\MetadataGuideService;

/**
 * Contrôleur principal d'ouverture et de chargement du workspace Gapp Studio.
 */
class StudioWorkspaceController extends Controller
{
    use AuthorizesGappStudio;

    private StudioPendingChangesService $pendingChangesService;

    public function __construct(
        private readonly StudioCatalogService $catalogService,
        private readonly StudioAccessService $accessService,
        private readonly StudioAuditFileService $auditFileService,
        private readonly MetadataGuideService $guideService,
        ?StudioPendingChangesService $pendingChangesService = null,
    ) {
        $this->pendingChangesService = $pendingChangesService ?? app(StudioPendingChangesService::class);
    }

    /**
     * @DynamicPermissionIgnore
     */
    public function index(Request $request)
    {
        $user = $this->authorizedStudioUser();
        if (!$user) {
            abort(403, __("Accès réservé aux rôles Gapp, Root ou Administrateur."));
        }

        $catalog = $this->catalogService->getCatalogTree();
        $initialModelId = (int) ($request->query('e_model_id') ?: ($catalog[0]['models'][0]['id'] ?? 0));
        $initialWorkspace = $initialModelId > 0 ? $this->catalogService->getModelWorkspace($initialModelId) : null;

        return view('PkgGapp::gappStudio.index', [
            'catalog' => $catalog,
            'initialWorkspace' => $initialWorkspace,
            'initialPendingChanges' => $this->pendingChangesService->getPendingSummary(),
            'projectMetadata' => $this->catalogService->getProjectDirectives(),
            'definitionsCatalog' => $this->catalogService->getDefinitionsCatalog(),
            'uiTabsConfig' => $this->catalogService->getUiTabsConfig(),
            'metadataGuides' => $this->guideService->getAllGuidesKeyedByDefinitionId(),
            'canExecuteCli' => $this->accessService->canExecuteCli($user),
            'appEnv' => (string) app()->environment(),
            'allowedGenerationModes' => StudioMetadataService::ALLOWED_GENERATION_MODES,
            'fieldTypes' => FieldTypeEnum::values(),
        ]);
    }

    /**
     * @DynamicPermissionIgnore
     */
    public function workspace(int $id): JsonResponse
    {
        if (!$this->authorizedStudioUser()) {
            return response()->json(['message' => __("Accès refusé.")], 403);
        }

        try {
            return response()->json([
                'success' => true,
                'workspace' => $this->catalogService->getModelWorkspace($id),
                'pending_changes' => $this->pendingChangesService->getPendingSummary(),
            ]);
        } catch (BlException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 404);
        }
    }

    /**
     * Lit en lecture seule un fichier custom/déverrouillé audité du modèle (liste blanche stricte).
     *
     * @DynamicPermissionIgnore
     */
    public function auditFile(Request $request, int $id): JsonResponse
    {
        if (!$this->authorizedStudioUser()) {
            return response()->json(['message' => __("Accès refusé.")], 403);
        }

        $validated = $request->validate([
            'path' => ['required', 'string', 'max:255'],
        ]);

        try {
            return response()->json([
                'success' => true,
                'file' => $this->auditFileService->readModelAuditFile($id, (string) $validated['path']),
            ]);
        } catch (BlException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 404);
        }
    }
}
