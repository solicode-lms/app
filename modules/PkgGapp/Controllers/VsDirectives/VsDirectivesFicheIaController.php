<?php

namespace Modules\PkgGapp\Controllers\VsDirectives;

use App\Http\Controllers\Controller;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Modules\Core\App\Exceptions\BlException;
use Modules\PkgAutorisation\Models\User;
use Modules\PkgGapp\Services\FicheIaDirectiveService;
use Modules\PkgGapp\Services\GappEntityService;
use Modules\PkgGapp\Services\VsDirectives\GappCliRunnerService;
use Modules\PkgGapp\Services\VsDirectives\IaDirectiveProcessorService;

/**
 * Contrôleur dédié au panneau droit `Fiches IA Directives` dans VS Directives.
 * Accès strictement réservé aux rôles `gapp` et `root` ; délègue toute persistance à `FicheIaDirectiveService`.
 */
class VsDirectivesFicheIaController extends Controller
{
    public function __construct(
        private readonly FicheIaDirectiveService $ficheService,
        private readonly GappEntityService $entityService,
        private readonly IaDirectiveProcessorService $iaProcessor,
        private readonly GappCliRunnerService $cliRunner,
    ) {
    }

    protected function authorized(): bool
    {
        $user = Auth::user();

        return $user instanceof User && $this->cliRunner->canAccess($user);
    }

    /**
     * @DynamicPermissionIgnore
     */
    public function index(): JsonResponse
    {
        if (!$this->authorized()) {
            return response()->json(['message' => __('Accès réservé aux rôles gapp et root.')], 403);
        }

        return response()->json(['success' => true, 'fiches' => $this->serializedFiches()]);
    }

    /**
     * @DynamicPermissionIgnore
     */
    public function store(Request $request): JsonResponse
    {
        if (!$this->authorized()) {
            return response()->json(['message' => __('Accès réservé aux rôles gapp et root.')], 403);
        }

        $validated = $request->validate([
            'gapp_entity_id' => ['nullable', 'integer'],
            'scope' => ['nullable', 'string', 'in:project,entity,attribute,relation'],
            'target_key' => ['nullable', 'string', 'max:120'],
            'type_demande' => ['nullable', 'string', 'in:directives,custom_ui,mixte'],
            'demande_concepteur' => ['required', 'string', 'min:3'],
        ]);

        try {
            $created = $this->ficheService->create($validated);

            return response()->json([
                'success' => true,
                'fiche' => $this->serializeOne($created->toArray()),
                'fiches' => $this->serializedFiches(),
            ], 201);
        } catch (BlException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    /**
     * @DynamicPermissionIgnore
     */
    public function update(Request $request, int $id): JsonResponse
    {
        if (!$this->authorized()) {
            return response()->json(['message' => __('Accès réservé aux rôles gapp et root.')], 403);
        }

        try {
            $data = $request->only(['demande_concepteur', 'type_demande', 'reponse_ia', 'statut']);
            if ($request->has('approvals_map')) {
                $data['custom_work_approvals'] = json_encode($request->input('approvals_map'), JSON_UNESCAPED_UNICODE);
            }
            $updated = $this->ficheService->update($id, $data);

            return response()->json([
                'success' => true,
                'fiche' => $this->serializeOne($updated->toArray()),
                'fiches' => $this->serializedFiches(),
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
        if (!$this->authorized()) {
            return response()->json(['message' => __('Accès réservé aux rôles gapp et root.')], 403);
        }

        $deleted = $this->ficheService->destroy($id);
        if (!$deleted) {
            return response()->json(['success' => false, 'message' => __('Fiche IA introuvable.')], 404);
        }

        return response()->json([
            'success' => true,
            'fiches' => $this->serializedFiches(),
        ]);
    }

    /**
     * @DynamicPermissionIgnore
     */
    public function apply(int $id): JsonResponse
    {
        if (!$this->authorized()) {
            return response()->json(['message' => __('Accès réservé aux rôles gapp et root.')], 403);
        }

        try {
            $result = $this->iaProcessor->applyFicheResponse($id, $this->ficheService);

            return response()->json(array_merge(['success' => true], $result, [
                'fiches' => $this->serializedFiches(),
            ]));
        } catch (BlException $e) {
            return response()->json(['success' => false, 'message' => $e->getMessage()], 422);
        }
    }

    /**
     * @return array<int, array<string, mixed>>
     */
    protected function serializedFiches(): array
    {
        $entitiesById = $this->entityService->all()->keyBy('id');

        return $this->ficheService->all()
            ->map(fn ($f) => $this->serializeOne($f->toArray(), $entitiesById))
            ->values()
            ->all();
    }

    /**
     * @param array<string, mixed> $arr
     * @return array<string, mixed>
     */
    protected function serializeOne(array $arr, $entitiesById = null): array
    {
        $ent = null;
        if (!empty($arr['gapp_entity_id'])) {
            $ent = $entitiesById
                ? $entitiesById->get((int) $arr['gapp_entity_id'])
                : $this->entityService->find((int) $arr['gapp_entity_id']);
        }
        $arr['entity_name'] = $ent ? (string) $ent['name'] : 'Projet';
        $arr['parsed_response'] = $this->iaProcessor->parseResponse((string) ($arr['reponse_ia'] ?? ''));
        $arr['approvals_map'] = json_decode((string) ($arr['custom_work_approvals'] ?? ''), true) ?: [];

        return $arr;
    }
}
