<?php

namespace Modules\PkgGapp\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Modules\Core\App\Exceptions\BlException;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgGapp\App\Enums\FieldTypeEnum;
use Modules\PkgGapp\Services\EDataFieldService;
use Modules\PkgGapp\Services\GappStudioService;
use Modules\PkgGapp\Services\MetadataGuideService;

/**
 * Contrôleur orchestrateur de Gapp Studio V2 (espace unifié Package -> Modèle, 97 métadonnées et CLI).
 */
class GappStudioController extends Controller
{
    public function __construct(
        private readonly GappStudioService $studioService,
        private readonly MetadataGuideService $guideService,
    ) {
    }

    /**
     * Affiche l'interface unifiée Gapp Studio.
     *
     * @DynamicPermissionIgnore
     */
    public function index(Request $request)
    {
        $user = Auth::user();
        if (!$user instanceof User || !$this->studioService->canAccessStudio($user)) {
            abort(403, __("Accès réservé aux rôles Gapp, Root ou Administrateur."));
        }

        $catalog = $this->studioService->getCatalogTree();
        $initialModelId = (int) ($request->query('e_model_id') ?: ($catalog[0]['models'][0]['id'] ?? 0));
        $initialWorkspace = $initialModelId > 0 ? $this->studioService->getModelWorkspace($initialModelId) : null;

        return view('PkgGapp::gappStudio.index', [
            'catalog' => $catalog,
            'initialWorkspace' => $initialWorkspace,
            'definitionsCatalog' => $this->studioService->getDefinitionsCatalog(),
            'uiTabsConfig' => $this->studioService->getUiTabsConfig(),
            'metadataGuides' => $this->guideService->getAllGuidesKeyedByDefinitionId(),
            'canExecuteCli' => $this->studioService->canExecuteCli($user),
            'appEnv' => (string) app()->environment(),
            'allowedGenerationModes' => GappStudioService::ALLOWED_GENERATION_MODES,
            'fieldTypes' => FieldTypeEnum::values(),
        ]);
    }

    /**
     * Retourne le payload consolidé d'un EModel au changement de sélection.
     *
     * @DynamicPermissionIgnore
     */
    public function workspace(int $id): JsonResponse
    {
        $user = $this->authorizedUser();
        if (!$user) {
            return response()->json(['message' => __("Accès refusé.")], 403);
        }

        try {
            return response()->json([
                'success' => true,
                'workspace' => $this->studioService->getModelWorkspace($id),
            ]);
        } catch (BlException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 404);
        }
    }

    /**
     * Bascule ou enregistre une des 97 métadonnées sans exécuter make:crud à chaque clic.
     *
     * @DynamicPermissionIgnore
     */
    public function toggleMetadata(Request $request): JsonResponse
    {
        if (!$this->authorizedUser()) {
            return response()->json(['message' => __("Accès refusé.")], 403);
        }

        $validated = $request->validate([
            'definition_reference' => ['required', 'string', 'max:120'],
            'e_model_id' => ['nullable', 'integer', 'exists:e_models,id'],
            'e_data_field_id' => ['nullable', 'integer', 'exists:e_data_fields,id'],
            'value' => ['present'],
        ]);

        try {
            return response()->json([
                'success' => true,
                'message' => __('Métadonnée enregistrée (export Gapp en attente).'),
                'data' => $this->studioService->toggleQuickMetadata($validated),
            ]);
        } catch (BlException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    /**
     * Supprime une EMetadatum active depuis Studio (bouton Effacer).
     *
     * @DynamicPermissionIgnore
     */
    public function deleteMetadata(int $id): JsonResponse
    {
        if (!$this->authorizedUser()) {
            return response()->json(['message' => __("Accès refusé.")], 403);
        }

        try {
            return response()->json([
                'success' => true,
                'message' => __('Métadonnée supprimée (export Gapp en attente).'),
                'data' => $this->studioService->deleteMetadata($id),
            ]);
        } catch (BlException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 404);
        }
    }

    /**
     * Enregistre les propriétés d'un EModel (generationMode, iconModel, is_pivot_table, description).
     *
     * @DynamicPermissionIgnore
     */
    public function saveEntity(Request $request, int $id): JsonResponse
    {
        if (!$this->authorizedUser()) {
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
                'message' => __('Entité mise à jour (export Gapp en attente).'),
                'data' => $this->studioService->saveModelAttributes($id, $validated),
            ]);
        } catch (BlException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    /**
     * Enregistre les attributs SQL / Eloquent d'un EDataField existant.
     *
     * @DynamicPermissionIgnore
     */
    public function saveField(Request $request, int $id): JsonResponse
    {
        if (!$this->authorizedUser()) {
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
                'message' => __('Champ mis à jour (export Gapp en attente).'),
                'data' => $this->studioService->saveFieldAttributes($id, $validated),
            ]);
        } catch (BlException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    /**
     * Ajoute un nouveau EDataField sur le modèle actif.
     *
     * @DynamicPermissionIgnore
     */
    public function createField(Request $request, int $modelId): JsonResponse
    {
        if (!$this->authorizedUser()) {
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
            'displayInTable' => ['nullable', 'boolean'],
            'displayInForm' => ['nullable', 'boolean'],
            'required' => ['nullable', 'boolean'],
        ]);

        try {
            return response()->json([
                'success' => true,
                'message' => __('Champ créé avec succès (export Gapp en attente).'),
                'data' => $this->studioService->createField($modelId, $validated),
            ]);
        } catch (BlException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    /**
     * Réordonne displayOrder d'un champ depuis le Drag & Drop sans régénération bloquante.
     *
     * @DynamicPermissionIgnore
     */
    public function reorderField(Request $request): JsonResponse
    {
        if (!$this->authorizedUser()) {
            return response()->json(['message' => __("Accès refusé.")], 403);
        }

        $validated = $request->validate([
            'id' => ['required', 'integer', 'exists:e_data_fields,id'],
            'ordre' => ['required', 'integer', 'min:1'],
        ]);

        try {
            $updated = EDataFieldService::withoutGappCommands(
                fn () => app(EDataFieldService::class)->updateOnlyExistanteAttribute(
                    (int) $validated['id'],
                    ['ordre' => (int) $validated['ordre']]
                )
            );

            return response()->json([
                'success' => true,
                'message' => __('Ordre du champ mis à jour.'),
                'e_model_id' => $updated?->e_model_id,
            ]);
        } catch (BlException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    /**
     * Exécute une commande CLI Gapp blanche (meta:status, meta:export, make:crud).
     *
     * @DynamicPermissionIgnore
     */
    public function runCommand(Request $request): JsonResponse
    {
        $user = $this->authorizedUser();
        if (!$user) {
            return response()->json(['message' => __("Accès refusé.")], 403);
        }

        $validated = $request->validate([
            'action' => ['required', 'string', 'max:50'],
            'e_model_id' => ['nullable', 'integer', 'exists:e_models,id'],
        ]);

        try {
            $result = $this->studioService->executeCliAction(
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
     * Génère plusieurs modèles en lot via make:crud avec option meta:export final.
     *
     * @DynamicPermissionIgnore
     */
    public function runBatch(Request $request): JsonResponse
    {
        $user = $this->authorizedUser();
        if (!$user) {
            return response()->json(['message' => __("Accès refusé.")], 403);
        }

        $validated = $request->validate([
            'e_model_ids' => ['required', 'array', 'min:1'],
            'e_model_ids.*' => ['integer', 'exists:e_models,id'],
            'export_after' => ['nullable', 'boolean'],
        ]);

        try {
            $result = $this->studioService->executeBatchGenerate(
                $validated['e_model_ids'],
                (bool) ($validated['export_after'] ?? false),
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

    protected function authorizedUser(): ?User
    {
        $user = Auth::user();

        return ($user instanceof User && $this->studioService->canAccessStudio($user)) ? $user : null;
    }
}
