<?php

namespace Modules\PkgGapp\Controllers;

use App\Http\Controllers\Controller;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Modules\Core\App\Exceptions\BlException;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgGapp\Services\EDataFieldService;
use Modules\PkgGapp\Services\GappStudioService;
use Modules\PkgGapp\Services\MetadataGuideService;

/**
 * Contrôleur orchestrateur de Gapp Studio (espace unifié Package -> Modèle).
 */
class GappStudioController extends Controller
{
    public function __construct(
        private readonly GappStudioService $studioService,
        private readonly MetadataGuideService $guideService,
    ) {
    }

    /**
     * Affiche la vue 3 volets de Gapp Studio.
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
            'metadataGuides' => $this->guideService->getAllGuidesKeyedByDefinitionId(),
            'canExecuteCli' => $this->studioService->canExecuteCli($user) && app()->environment(['local', 'testing']),
            'isLocalEnv' => app()->environment(['local', 'testing']),
            'allowedGenerationModes' => GappStudioService::ALLOWED_GENERATION_MODES,
        ]);
    }

    /**
     * Retourne le payload consolidé d'un EModel au changement de sélection.
     *
     * @DynamicPermissionIgnore
     */
    public function workspace(int $id): JsonResponse
    {
        $user = Auth::user();
        if (!$user instanceof User || !$this->studioService->canAccessStudio($user)) {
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
     * Bascule ou met à jour une métadonnée rapide sans exécuter make:crud à chaque clic.
     *
     * @DynamicPermissionIgnore
     */
    public function toggleMetadata(Request $request): JsonResponse
    {
        $user = Auth::user();
        if (!$user instanceof User || !$this->studioService->canAccessStudio($user)) {
            return response()->json(['message' => __("Accès refusé.")], 403);
        }

        $validated = $request->validate([
            'definition_reference' => ['required', 'string', 'max:120'],
            'e_model_id' => ['nullable', 'integer', 'exists:e_models,id'],
            'e_data_field_id' => ['nullable', 'integer', 'exists:e_data_fields,id'],
            'value' => ['present'],
        ]);

        try {
            $result = $this->studioService->toggleQuickMetadata($validated);

            return response()->json([
                'success' => true,
                'message' => __('Métadonnée enregistrée (export Gapp en attente).'),
                'data' => $result,
            ]);
        } catch (BlException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    /**
     * Réordonne displayOrder d'un champ depuis le Studio sans régénération bloquante.
     *
     * @DynamicPermissionIgnore
     */
    public function reorderField(Request $request): JsonResponse
    {
        $user = Auth::user();
        if (!$user instanceof User || !$this->studioService->canAccessStudio($user)) {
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
     * Exécute une commande CLI Gapp blanche (meta:status, meta:export, make:crud) en environnement local.
     *
     * @DynamicPermissionIgnore
     */
    public function runCommand(Request $request): JsonResponse
    {
        $user = Auth::user();
        if (!$user instanceof User || !$this->studioService->canAccessStudio($user)) {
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
                    : __('Échec de :cmd.', ['cmd' => $result['command']]),
            ], $result['success'] ? 200 : 422);
        } catch (AuthorizationException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 403);
        } catch (BlException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }
}
