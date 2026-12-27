<?php

namespace Modules\PkgGapp\Controllers\GappStudio;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\Core\App\Exceptions\BlException;
use Modules\PkgGapp\Controllers\GappStudio\Concerns\AuthorizesGappStudio;
use Modules\PkgGapp\Services\GappStudio\StudioMetadataService;

/**
 * Contrôleur dédié à l'édition et la suppression différée des 97 métadonnées.
 */
class StudioMetadataController extends Controller
{
    use AuthorizesGappStudio;

    public function __construct(
        private readonly StudioMetadataService $metadataService,
    ) {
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
}
