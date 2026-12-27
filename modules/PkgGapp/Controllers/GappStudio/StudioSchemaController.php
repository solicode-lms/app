<?php

namespace Modules\PkgGapp\Controllers\GappStudio;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Modules\Core\App\Exceptions\BlException;
use Modules\PkgGapp\Controllers\GappStudio\Concerns\AuthorizesGappStudio;
use Modules\PkgGapp\Services\GappStudio\StudioSchemaService;

/**
 * Contrôleur dédié à l'édition structurelle des modèles, champs SQL et ordre displayOrder.
 */
class StudioSchemaController extends Controller
{
    use AuthorizesGappStudio;

    public function __construct(
        private readonly StudioSchemaService $schemaService,
    ) {
    }

    /**
     * @DynamicPermissionIgnore
     */
    public function saveEntity(Request $request, int $id): JsonResponse
    {
        if (!$this->authorizedStudioUser()) {
            return response()->json(['message' => __("Accès refusé.")], 403);
        }

        $validated = $request->validate([
            'generation_mode' => ['nullable', 'string', 'max:50'],
            'icon_model' => ['nullable', 'string', 'max:100'],
            'is_pivot_table' => ['nullable', 'boolean'],
            'description' => ['nullable', 'string', 'max:2000'],
        ]);

        try {
            return response()->json([
                'success' => true,
                'message' => __('Entité enregistrée dans le fichier YAML.'),
                'data' => $this->schemaService->saveModelAttributes($id, $validated),
            ]);
        } catch (BlException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    /**
     * @DynamicPermissionIgnore
     */
    public function saveField(Request $request, int $id): JsonResponse
    {
        if (!$this->authorizedStudioUser()) {
            return response()->json(['message' => __("Accès refusé.")], 403);
        }

        $validated = $request->validate([
            'name' => ['sometimes', 'required', 'string', 'max:120'],
            'data_type' => ['sometimes', 'required', 'string', 'max:60'],
            'default_value' => ['nullable', 'string', 'max:255'],
            'db_nullable' => ['nullable', 'boolean'],
            'db_unique' => ['nullable', 'boolean'],
            'calculable' => ['nullable', 'boolean'],
            'calculable_sql' => ['nullable', 'string', 'max:2000'],
            'description' => ['nullable', 'string', 'max:2000'],
        ]);

        try {
            return response()->json([
                'success' => true,
                'message' => __('Champ enregistré dans le schéma YAML.'),
                'data' => $this->schemaService->saveFieldAttributes($id, $validated),
            ]);
        } catch (BlException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    /**
     * @DynamicPermissionIgnore
     */
    public function createField(Request $request, int $modelId): JsonResponse
    {
        if (!$this->authorizedStudioUser()) {
            return response()->json(['message' => __("Accès refusé.")], 403);
        }

        $validated = $request->validate([
            'name' => ['required', 'string', 'max:120'],
            'column_name' => ['nullable', 'string', 'max:120'],
            'data_type' => ['required', 'string', 'max:60'],
            'default_value' => ['nullable', 'string', 'max:255'],
            'db_nullable' => ['nullable', 'boolean'],
            'db_unique' => ['nullable', 'boolean'],
            'calculable' => ['nullable', 'boolean'],
            'calculable_sql' => ['nullable', 'string', 'max:2000'],
            'description' => ['nullable', 'string', 'max:2000'],
            'table_visible' => ['nullable', 'boolean'],
            'in_form' => ['nullable', 'boolean'],
            'displayInTable' => ['nullable', 'boolean'],
            'displayInForm' => ['nullable', 'boolean'],
            'required' => ['nullable', 'boolean'],
        ]);

        try {
            return response()->json([
                'success' => true,
                'message' => __('Champ créé avec succès dans les fichiers YAML.'),
                'data' => $this->schemaService->createField($modelId, $validated),
            ]);
        } catch (BlException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    /**
     * @DynamicPermissionIgnore
     */
    public function reorderField(Request $request): JsonResponse
    {
        if (!$this->authorizedStudioUser()) {
            return response()->json(['message' => __("Accès refusé.")], 403);
        }

        $validated = $request->validate([
            'id' => ['required', 'integer', 'min:1'],
            'ordre' => ['required', 'integer', 'min:1'],
        ]);

        try {
            $result = $this->schemaService->reorderField((int) $validated['id'], (int) $validated['ordre']);

            return response()->json([
                'success' => true,
                'message' => __('Ordre du champ mis à jour.'),
                'e_model_id' => $result['e_model_id'],
                'pending_changes' => $result['pending_changes'] ?? null,
            ]);
        } catch (BlException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }
}
