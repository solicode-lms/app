<?php

namespace Modules\PkgGapp\Controllers\GappStudio;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\Core\App\Exceptions\BlException;
use Modules\PkgGapp\Controllers\GappStudio\Concerns\AuthorizesGappStudio;
use Modules\PkgGapp\Services\GappStudio\StudioMetadataService;
use Modules\PkgGapp\Services\GappStudio\StudioPendingChangesService;

/**
 * Contrôleur dédié à l'édition, la suppression et le suivi des directives non générées.
 */
class StudioMetadataController extends Controller
{
    use AuthorizesGappStudio;

    private StudioPendingChangesService $pendingChangesService;

    public function __construct(
        private readonly StudioMetadataService $metadataService,
        ?StudioPendingChangesService $pendingChangesService = null,
    ) {
        $this->pendingChangesService = $pendingChangesService ?? app(StudioPendingChangesService::class);
    }

    /**
     * @DynamicPermissionIgnore
     */
    public function toggle(Request $request): JsonResponse
    {
        if (!$this->authorizedStudioUser()) {
            return response()->json(['message' => __("Accès refusé.")], 403);
        }

        $validated = $request->validate([
            'definition_reference' => ['required', 'string', 'max:120'],
            'scope' => ['nullable', 'string', 'max:40'],
            'e_model_id' => ['nullable', 'integer', 'min:1'],
            'e_data_field_id' => ['nullable', 'integer', 'min:1'],
            'relation_key' => ['nullable', 'string', 'max:120'],
            'value' => ['present'],
        ]);

        try {
            return response()->json([
                'success' => true,
                'message' => __('Directive enregistrée dans le fichier YAML.'),
                'data' => $this->metadataService->toggleQuickMetadata($validated),
            ]);
        } catch (BlException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    /**
     * @DynamicPermissionIgnore
     */
    public function destroy(int $id): JsonResponse
    {
        if (!$this->authorizedStudioUser()) {
            return response()->json(['message' => __("Accès refusé.")], 403);
        }

        try {
            return response()->json([
                'success' => true,
                'message' => __('Directive supprimée du fichier YAML.'),
                'data' => $this->metadataService->deleteMetadata($id),
            ]);
        } catch (BlException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 404);
        }
    }

    /**
     * Liste toutes les directives modifiées et non encore régénérées.
     *
     * @DynamicPermissionIgnore
     */
    public function pendingChanges(): JsonResponse
    {
        if (!$this->authorizedStudioUser()) {
            return response()->json(['message' => __("Accès refusé.")], 403);
        }

        return response()->json([
            'success' => true,
            'pending_changes' => $this->pendingChangesService->getPendingSummary(),
        ]);
    }

    /**
     * Annule une modification en attente et restaure l'ancienne valeur dans le fichier YAML.
     *
     * @DynamicPermissionIgnore
     */
    public function revertPendingChange(Request $request): JsonResponse
    {
        if (!$this->authorizedStudioUser()) {
            return response()->json(['message' => __("Accès refusé.")], 403);
        }

        $validated = $request->validate([
            'change_key' => ['required', 'string', 'max:255'],
        ]);

        try {
            $pending = $this->pendingChangesService->revertChange((string) $validated['change_key']);

            return response()->json([
                'success' => true,
                'message' => __('Modification annulée dans le fichier YAML.'),
                'pending_changes' => $pending,
            ]);
        } catch (BlException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 404);
        }
    }

    /**
     * Vide manuellement la liste des directives en attente.
     *
     * @DynamicPermissionIgnore
     */
    public function clearPendingChanges(): JsonResponse
    {
        if (!$this->authorizedStudioUser()) {
            return response()->json(['message' => __("Accès refusé.")], 403);
        }

        $this->pendingChangesService->clearForModels(null);

        return response()->json([
            'success' => true,
            'message' => __('Liste des modifications en attente vidée.'),
            'pending_changes' => $this->pendingChangesService->getPendingSummary(),
        ]);
    }
}
