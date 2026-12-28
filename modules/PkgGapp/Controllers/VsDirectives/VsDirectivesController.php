<?php

namespace Modules\PkgGapp\Controllers\VsDirectives;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Modules\Core\App\Exceptions\BlException;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgGapp\Services\CatalogueDirectiveService;
use Modules\PkgGapp\Services\FicheIaDirectiveService;
use Modules\PkgGapp\Services\GappAppliedDirectiveService;
use Modules\PkgGapp\Services\GappAttributeService;
use Modules\PkgGapp\Services\GappEntityService;
use Modules\PkgGapp\Services\GappMixinService;
use Modules\PkgGapp\Services\GappPackageService;
use Modules\PkgGapp\Services\GappRelationService;
use Modules\PkgGapp\Services\VsDirectives\CrudCustomizationAuditService;
use Modules\PkgGapp\Services\VsDirectives\DirectiveValidationService;
use Modules\PkgGapp\Services\VsDirectives\GappCliRunnerService;
use Modules\PkgGapp\Services\VsDirectives\IaDirectiveProcessorService;
use Modules\PkgGapp\Services\VsDirectives\PendingGenerationService;

/**
 * Contrôleur Workbench `VS Directives` (Option W1).
 * Accès exclusivement réservé aux rôles `gapp` et `root`. Consomme uniquement la Couche Services CRUD Native.
 */
class VsDirectivesController extends Controller
{
    public function __construct(
        private readonly GappPackageService $packageService,
        private readonly GappEntityService $entityService,
        private readonly GappAttributeService $attributeService,
        private readonly GappRelationService $relationService,
        private readonly GappAppliedDirectiveService $appliedDirectiveService,
        private readonly GappMixinService $mixinService,
        private readonly CatalogueDirectiveService $catalogueService,
        private readonly FicheIaDirectiveService $ficheIaService,
        private readonly DirectiveValidationService $validationService,
        private readonly PendingGenerationService $pendingService,
        private readonly GappCliRunnerService $cliRunner,
        private readonly CrudCustomizationAuditService $auditService,
        private readonly IaDirectiveProcessorService $iaProcessor,
    ) {
    }

    protected function requireAuthorizedUser(): ?User
    {
        $user = Auth::user();

        return ($user instanceof User && $this->cliRunner->canAccess($user)) ? $user : null;
    }

    /**
     * @DynamicPermissionIgnore
     */
    public function index(Request $request)
    {
        $user = $this->requireAuthorizedUser();
        if (!$user) {
            abort(403, __('Accès à VS Directives réservé exclusivement aux rôles gapp et root.'));
        }

        $packages = $this->packageService->all()->map->toArray()->values()->all();
        $entities = $this->entityService->all()->map->toArray()->values()->all();
        $mixins = $this->mixinService->all()->map->toArray()->values()->all();
        $initialEntityId = (int) ($request->query('entity_id') ?: ($entities[0]['id'] ?? 0));
        $initialSnapshot = $initialEntityId > 0 ? $this->buildEntitySnapshot($initialEntityId) : null;

        return view('PkgGapp::vsDirectives.index', [
            'bootConfig' => [
                'packages' => $packages,
                'entities' => $entities,
                'mixins' => $mixins,
                'catalogue' => $this->validationService->getEnrichedCatalogue($initialEntityId ?: null),
                'initialEntityId' => $initialEntityId,
                'initialSnapshot' => $initialSnapshot,
                'projectDirectives' => $this->appliedDirectiveService->all()
                    ->filter(static fn ($d) => ($d['scope'] ?? '') === 'project')
                    ->map->toArray()->values()->all(),
                'pendingChanges' => $this->pendingService->getSummary(),
                'fichesIa' => $this->formatFichesList(),
                'appEnv' => (string) app()->environment(),
                'urls' => [
                    'snapshot' => route('vsDirectives.entitySnapshot', ['id' => ':id']),
                    'auditFile' => route('vsDirectives.auditFile', ['id' => ':id']),
                    'saveDirective' => route('vsDirectives.saveDirective'),
                    'deleteDirective' => route('vsDirectives.deleteDirective', ['id' => ':id']),
                    'createAttribute' => route('vsDirectives.createAttribute'),
                    'toggleAttribute' => route('vsDirectives.toggleAttribute', ['id' => ':id']),
                    'reorderAttributes' => route('vsDirectives.reorderAttributes'),
                    'updateRelationDisplay' => route('vsDirectives.updateRelationDisplay', ['id' => ':id']),
                    'revertPending' => route('vsDirectives.pending.revert'),
                    'runCli' => route('vsDirectives.cli.run'),
                    'fichesIndex' => route('vsDirectives.fichesIa.index'),
                    'fichesStore' => route('vsDirectives.fichesIa.store'),
                    'fichesUpdate' => route('vsDirectives.fichesIa.update', ['id' => ':id']),
                    'fichesDestroy' => route('vsDirectives.fichesIa.destroy', ['id' => ':id']),
                    'fichesApply' => route('vsDirectives.fichesIa.apply', ['id' => ':id']),
                ],
            ],
        ]);
    }

    /**
     * @DynamicPermissionIgnore
     */
    public function entitySnapshot(int $id): JsonResponse
    {
        if (!$this->requireAuthorizedUser()) {
            return response()->json(['message' => __('Accès refusé.')], 403);
        }

        try {
            return response()->json([
                'success' => true,
                'snapshot' => $this->buildEntitySnapshot($id),
                'catalogue' => $this->validationService->getEnrichedCatalogue($id),
                'pending_changes' => $this->pendingService->getSummary(),
            ]);
        } catch (BlException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 404);
        }
    }

    /**
     * @DynamicPermissionIgnore
     */
    public function auditFile(Request $request, int $id): JsonResponse
    {
        if (!$this->requireAuthorizedUser()) {
            return response()->json(['message' => __('Accès refusé.')], 403);
        }

        $validated = $request->validate(['path' => ['required', 'string', 'max:255']]);

        try {
            return response()->json([
                'success' => true,
                'file' => $this->auditService->readAuditFile($id, (string) $validated['path']),
            ]);
        } catch (BlException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 404);
        }
    }

    /**
     * @DynamicPermissionIgnore
     */
    public function saveDirective(Request $request): JsonResponse
    {
        if (!$this->requireAuthorizedUser()) {
            return response()->json(['message' => __('Accès refusé.')], 403);
        }

        $validated = $request->validate([
            'scope' => ['required', 'string', 'in:project,entity,attribute,relation'],
            'gapp_entity_id' => ['nullable', 'integer'],
            'target_key' => ['nullable', 'string', 'max:120'],
            'catalogue_directive_id' => ['required', 'integer'],
            'value' => ['nullable'],
        ]);

        try {
            $entityId = !empty($validated['gapp_entity_id']) ? (int) $validated['gapp_entity_id'] : null;
            $scope = (string) $validated['scope'];
            $targetKey = (string) ($validated['target_key'] ?? '');
            $catId = (int) $validated['catalogue_directive_id'];

            $def = $this->catalogueService->find($catId);
            if (!$def) {
                throw new BlException(__('Directive catalogue introuvable.'));
            }

            $validVal = $this->validationService->validateValue($catId, $validated['value'] ?? null, $entityId);
            $storedVal = is_array($validVal) ? json_encode($validVal, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) : $validVal;

            $existing = $this->appliedDirectiveService->all()->first(static fn ($d) => ($d['scope'] ?? '') === $scope
                && (int) ($d['gapp_entity_id'] ?? 0) === (int) ($entityId ?? 0)
                && (string) ($d['target_key'] ?? '') === $targetKey
                && (int) ($d['catalogue_directive_id'] ?? 0) === $catId);

            $payload = [
                'scope' => $scope,
                'gapp_entity_id' => $scope === 'project' ? null : $entityId,
                'target_key' => $targetKey,
                'catalogue_directive_id' => $catId,
                'value' => $storedVal,
            ];

            $saved = $existing
                ? $this->appliedDirectiveService->update((int) $existing['id'], $payload)
                : $this->appliedDirectiveService->create($payload);

            $entity = $entityId ? $this->entityService->find($entityId) : null;
            $this->pendingService->recordMutation([
                'entity_id' => $scope === 'project' ? null : $entityId,
                'entity_name' => $entity ? (string) $entity['name'] : 'Projet',
                'package_name' => $entity ? (string) ($entity['package_name'] ?? '') : '',
                'scope' => $scope,
                'target_key' => $targetKey,
                'slug' => (string) $def['slug'],
                'catalogue_directive_id' => $catId,
                'had_old_value' => $existing !== null,
                'old_value' => $existing ? ($existing['value'] ?? null) : null,
                'has_new_value' => true,
                'new_value' => $storedVal,
            ]);

            return response()->json([
                'success' => true,
                'directive' => $saved->toArray(),
                'pending_changes' => $this->pendingService->getSummary(),
            ]);
        } catch (ValidationException $e) {
            return response()->json(['success' => false, 'message' => collect($e->errors())->flatten()->first(), 'errors' => $e->errors()], 422);
        } catch (BlException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    /**
     * @DynamicPermissionIgnore
     */
    public function deleteDirective(int $id): JsonResponse
    {
        if (!$this->requireAuthorizedUser()) {
            return response()->json(['message' => __('Accès refusé.')], 403);
        }

        $existing = $this->appliedDirectiveService->find($id);
        if (!$existing) {
            return response()->json(['success' => false, 'message' => __('Directive introuvable.')], 404);
        }

        $catDef = $this->catalogueService->find((int) ($existing['catalogue_directive_id'] ?? 0));
        $entityId = !empty($existing['gapp_entity_id']) ? (int) $existing['gapp_entity_id'] : null;
        $entity = $entityId ? $this->entityService->find($entityId) : null;

        $this->appliedDirectiveService->destroy($id);
        $this->pendingService->recordMutation([
            'entity_id' => $entityId,
            'entity_name' => $entity ? (string) $entity['name'] : 'Projet',
            'package_name' => $entity ? (string) ($entity['package_name'] ?? '') : '',
            'scope' => (string) ($existing['scope'] ?? 'entity'),
            'target_key' => (string) ($existing['target_key'] ?? ''),
            'slug' => (string) ($catDef['slug'] ?? $existing['reference'] ?? ''),
            'catalogue_directive_id' => (int) ($existing['catalogue_directive_id'] ?? 0),
            'had_old_value' => true,
            'old_value' => $existing['value'] ?? null,
            'has_new_value' => false,
            'new_value' => null,
        ]);

        return response()->json(['success' => true, 'pending_changes' => $this->pendingService->getSummary()]);
    }

    /**
     * @DynamicPermissionIgnore
     */
    public function createAttribute(Request $request): JsonResponse
    {
        if (!$this->requireAuthorizedUser()) {
            return response()->json(['message' => __('Accès refusé.')], 403);
        }

        try {
            $created = $this->attributeService->create($request->all());
            return response()->json(['success' => true, 'attribute' => $created->toArray()], 201);
        } catch (BlException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    /**
     * @DynamicPermissionIgnore
     */
    public function toggleAttribute(Request $request, int $id): JsonResponse
    {
        if (!$this->requireAuthorizedUser()) {
            return response()->json(['message' => __('Accès refusé.')], 403);
        }

        $validated = $request->validate([
            'flag' => ['required', 'string', 'in:table_visible,in_form,sortable,filterable,required'],
            'value' => ['required', 'boolean'],
        ]);

        try {
            $updated = $this->attributeService->update($id, [$validated['flag'] => (bool) $validated['value']]);
            return response()->json(['success' => true, 'attribute' => $updated->toArray(), 'pending_changes' => $this->pendingService->getSummary()]);
        } catch (BlException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    /**
     * @DynamicPermissionIgnore
     */
    public function reorderAttributes(Request $request): JsonResponse
    {
        if (!$this->requireAuthorizedUser()) {
            return response()->json(['message' => __('Accès refusé.')], 403);
        }

        $validated = $request->validate(['ordered_ids' => ['required', 'array'], 'ordered_ids.*' => ['integer']]);
        try {
            foreach (array_values($validated['ordered_ids']) as $idx => $attrId) {
                $this->attributeService->update((int) $attrId, ['ordre' => $idx + 1]);
            }
            return response()->json(['success' => true]);
        } catch (BlException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    /**
     * @DynamicPermissionIgnore
     */
    public function updateRelationDisplay(Request $request, int $id): JsonResponse
    {
        if (!$this->requireAuthorizedUser()) {
            return response()->json(['message' => __('Accès refusé.')], 403);
        }

        try {
            $updated = $this->relationService->update($id, ['display' => (string) $request->input('display', '')]);
            return response()->json(['success' => true, 'relation' => $updated->toArray(), 'pending_changes' => $this->pendingService->getSummary()]);
        } catch (BlException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    /**
     * @DynamicPermissionIgnore
     */
    public function revertPending(Request $request): JsonResponse
    {
        if (!$this->requireAuthorizedUser()) {
            return response()->json(['message' => __('Accès refusé.')], 403);
        }

        $key = trim((string) $request->input('change_key', ''));
        try {
            return response()->json(['success' => true, 'pending_changes' => $this->pendingService->revertChange($key)]);
        } catch (BlException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    /**
     * @DynamicPermissionIgnore
     */
    public function runCli(Request $request): JsonResponse
    {
        $user = $this->requireAuthorizedUser();
        if (!$user) {
            return response()->json(['message' => __('Accès réservé aux rôles gapp et root.')], 403);
        }

        try {
            $res = $this->cliRunner->execute((string) $request->input('action', ''), $request->all(), $user);
            return response()->json($res, !empty($res['success']) ? 200 : 422);
        } catch (BlException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    /**
     * @return array<string, mixed>
     */
    protected function buildEntitySnapshot(int $entityId): array
    {
        $entity = $this->entityService->find($entityId);
        if (!$entity) {
            throw new BlException(__('Entité introuvable (:id).', ['id' => $entityId]));
        }

        return [
            'entity' => $entity->toArray(),
            'attributes' => $this->attributeService->all()
                ->filter(static fn ($a) => (int) ($a['gapp_entity_id'] ?? 0) === $entityId)
                ->sortBy('ordre')->map->toArray()->values()->all(),
            'relations' => $this->relationService->all()
                ->filter(static fn ($r) => (int) ($r['gapp_entity_id'] ?? 0) === $entityId)
                ->map->toArray()->values()->all(),
            'directives' => $this->appliedDirectiveService->all()
                ->filter(static fn ($d) => (int) ($d['gapp_entity_id'] ?? 0) === $entityId)
                ->map->toArray()->values()->all(),
            'audit' => $this->auditService->inspectEntity($entityId),
        ];
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    protected function formatFichesList(): array
    {
        $entitiesById = $this->entityService->all()->keyBy('id');

        return $this->ficheIaService->all()->map(function ($f) use ($entitiesById) {
            $arr = $f->toArray();
            $ent = !empty($arr['gapp_entity_id']) ? $entitiesById->get((int) $arr['gapp_entity_id']) : null;
            $arr['entity_name'] = $ent ? (string) $ent['name'] : 'Projet';
            $arr['parsed_response'] = $this->iaProcessor->parseResponse((string) ($arr['reponse_ia'] ?? ''));
            $arr['approvals_map'] = json_decode((string) ($arr['custom_work_approvals'] ?? ''), true) ?: [];

            return $arr;
        })->values()->all();
    }
}
