<?php
namespace Modules\PkgApprenants\Controllers;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Gate;
use Modules\Core\App\Exceptions\BlException;
use Modules\PkgApprenants\App\Requests\NationaliteRequest;
use Modules\PkgApprenants\Controllers\Base\BaseNationaliteController;
use Modules\PkgApprenants\Models\Nationalite;

class NationaliteController extends BaseNationaliteController
{
    /**
     * Surchargée pour le mode V3 (gapp-ui / Alpine.js) :
     * - Évite l'appel à ViewStateService et prepareDataForIndexView() de BaseNationaliteController.
     * - Retourne soit la vue AdminLTE V3 (résolue via custom/index.blade.php),
     *   soit une réponse JSON paginée stateless lorsque la requête attend du JSON.
     */
    public function index(Request $request)
    {
        $perPage = (int) $request->integer('per_page', 25);
        $perPage = in_array($perPage, [10, 25, 50, 100], true) ? $perPage : 25;

        $paginator = $this->nationaliteService->paginateStateless([
            'search' => $request->query('search', ''),
            'sort' => $request->query('sort'),
            'dir' => $request->query('dir', 'desc'),
        ], $perPage);

        $permissions = $this->resolveCrudPermissions();
        $permissionsByItem = $this->resolvePermissionsByItem($paginator->getCollection());

        if ($request->wantsJson()) {
            return response()->json([
                'data' => $paginator->getCollection()->map(fn (Nationalite $item) => $this->serializeNationalite($item))->values(),
                'meta' => [
                    'current_page' => $paginator->currentPage(),
                    'last_page' => $paginator->lastPage(),
                    'per_page' => $paginator->perPage(),
                    'total' => $paginator->total(),
                    'from' => $paginator->firstItem() ?? 0,
                    'to' => $paginator->lastItem() ?? 0,
                ],
                'permissions' => $permissions,
                'permissionsByItem' => $permissionsByItem,
            ]);
        }

        return view('PkgApprenants::nationalite.index', [
            'nationalite_title' => __('PkgApprenants::nationalite.plural'),
            'nationalite_instance' => $this->nationaliteService->createInstance(),
            'nationalites_total' => $paginator->total(),
            'initialData' => $paginator->getCollection()->map(fn (Nationalite $item) => $this->serializeNationalite($item))->values(),
            'initialMeta' => [
                'current_page' => $paginator->currentPage(),
                'last_page' => $paginator->lastPage(),
                'per_page' => $paginator->perPage(),
                'total' => $paginator->total(),
                'from' => $paginator->firstItem() ?? 0,
                'to' => $paginator->lastItem() ?? 0,
            ],
            'permissions' => $permissions,
            'permissionsByItem' => $permissionsByItem,
        ]);
    }

    /**
     * Surchargée pour le mode V3 :
     * Empêche l'ouverture de l'ancienne vue Blade V1 (iziModal/ViewState) lors d'un accès direct
     * à la route resource `nationalites.create` et redirige vers l'index V3 avec ouverture
     * automatique de la modale de création Alpine/iziModal.
     */
    public function create()
    {
        return redirect()->route('nationalites.index', ['modal' => 'create']);
    }

    /**
     * Surchargée pour le mode V3 :
     * Conserve la validation via NationaliteRequest et la persistance via NationaliteService,
     * mais retourne un JSON structuré (201 + item sérialisé) pour la mise à jour réactive
     * du tableau Alpine.js sans dépendre de JsonResponseHelper/ViewState V1.
     */
    public function store(NationaliteRequest $request)
    {
        $validatedData = $request->validated();

        try {
            $nationalite = $this->nationaliteService->create($validatedData);
        } catch (BlException $e) {
            if ($request->wantsJson()) {
                return response()->json(['message' => $e->getMessage()], 422);
            }
            throw $e;
        }

        $message = __('Core::msg.addSuccess', [
            'entityToString' => $nationalite,
            'modelName' => __('PkgApprenants::nationalite.singular'),
        ]);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => $message,
                'item' => $this->serializeNationalite($nationalite),
            ], 201);
        }

        return redirect()->route('nationalites.index')->with('success', $message);
    }

    /**
     * Surchargée pour le mode V3 :
     * Évite le chargement du sous-CRUD imbriqué V1 `PkgApprenants::apprenant._index` (dépendant
     * de ViewState et CrudModalManager) et retourne une fiche JSON complète incluant un résumé
     * en lecture seule des apprenants rattachés pour la modale detail V3.
     */
    public function show(string $id)
    {
        $itemNationalite = $this->nationaliteService->find((int) $id);
        if (!$itemNationalite) {
            if (request()->wantsJson()) {
                return response()->json(['message' => 'Nationalité introuvable.'], 404);
            }
            abort(404);
        }

        if (Gate::denies('view', $itemNationalite)) {
            abort(403, 'Accès refusé.');
        }

        if (request()->wantsJson()) {
            $apprenantsCount = $itemNationalite->apprenants()->without(['user', 'groupes'])->toBase()->count();
            $apprenantsPreview = $itemNationalite->apprenants()
                ->without(['user', 'groupes'])
                ->select(['id', 'matricule', 'nom', 'prenom', 'nationalite_id'])
                ->orderBy('nom')
                ->limit(10)
                ->get()
                ->map(fn ($apprenant) => [
                    'id' => $apprenant->id,
                    'matricule' => $apprenant->matricule,
                    'nom_complet' => trim(($apprenant->nom ?? '') . ' ' . ($apprenant->prenom ?? '')),
                ]);

            $serialized = $this->serializeNationalite($itemNationalite);
            $serialized['apprenants_count'] = $apprenantsCount;

            return response()->json([
                'item' => $serialized,
                'relations' => [
                    'apprenants_count' => $apprenantsCount,
                    'apprenants_preview' => $apprenantsPreview,
                ],
                'permissions' => [
                    'update' => Auth::user()?->can('edit-nationalite') && Gate::check('update', $itemNationalite),
                    'delete' => Auth::user()?->can('destroy-nationalite') && Gate::check('delete', $itemNationalite),
                ],
            ]);
        }

        return redirect()->route('nationalites.index', ['modal' => 'show', 'id' => $itemNationalite->id]);
    }

    /**
     * Surchargée pour le mode V3 :
     * Empêche l'ouverture de l'ancienne vue Blade V1 `_edit` (tab panel + ViewState) lors d'un
     * accès direct à `nationalites.edit` et redirige vers l'index V3 avec la modale d'édition ouverte.
     */
    public function edit(string $id)
    {
        return redirect()->route('nationalites.index', ['modal' => 'edit', 'id' => $id]);
    }

    /**
     * Surchargée pour le mode V3 :
     * Conserve NationaliteRequest et NationaliteService::update() mais retourne un contrat JSON
     * standard V3 (`200` + `item` sérialisé, ou `422` en cas de BlException) pour Alpine.js.
     */
    public function update(NationaliteRequest $request, string $id)
    {
        $existing = $this->nationaliteService->find((int) $id);
        if (!$existing) {
            if ($request->wantsJson()) {
                return response()->json(['message' => 'Nationalité introuvable.'], 404);
            }
            abort(404);
        }

        if (Gate::denies('update', $existing)) {
            abort(403, 'Accès refusé.');
        }

        $validatedData = $request->validated();

        try {
            $nationalite = $this->nationaliteService->update((int) $id, $validatedData);
        } catch (BlException $e) {
            if ($request->wantsJson()) {
                return response()->json(['message' => $e->getMessage()], 422);
            }
            throw $e;
        }

        $message = __('Core::msg.updateSuccess', [
            'entityToString' => $nationalite,
            'modelName' => __('PkgApprenants::nationalite.singular'),
        ]);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => $message,
                'item' => $this->serializeNationalite($nationalite),
            ]);
        }

        return redirect()->route('nationalites.index')->with('success', $message);
    }

    /**
     * Surchargée pour le mode V3 :
     * Empêche le rendu de la vue HTML V1 `bulk-edit` lors d'un accès direct GET et redirige
     * vers l'index V3, l'édition en masse étant gérée côté client dans la modale Alpine/iziModal.
     */
    public function bulkEditForm(Request $request)
    {
        return redirect()->route('nationalites.index');
    }

    /**
     * Surchargée pour le mode V3 :
     * Contrairement à BaseNationaliteController::bulkUpdate() qui délègue à BulkEditJob
     * (asynchrone si QUEUE_CONNECTION=database), cette surcharge exécute la mise à jour en masse
     * de façon synchrone dans une transaction tout en conservant NationaliteRequest,
     * sanitizePayloadByRoles(), Gate::authorize() et updateOnlyExistanteAttribute() afin que
     * le tableau Alpine.js reflète immédiatement les modifications.
     */
    public function bulkUpdate(Request $request)
    {
        $this->authorizeAction('update');

        $request->validate([
            'nationalite_ids' => ['required', 'array', 'min:1'],
            'nationalite_ids.*' => ['integer'],
            'fields_modifiables' => ['required', 'array', 'min:1'],
        ]);

        $ids = $request->input('nationalite_ids', []);
        $champsCoches = $request->input('fields_modifiables', []);

        $updatableFields = $this->service->getFieldsEditable();
        $requestedFields = array_values(array_intersect($champsCoches, $updatableFields));
        if (empty($requestedFields)) {
            return response()->json(['message' => 'Aucun champ sélectionné valide.'], 422);
        }

        $valeursChamps = [];
        foreach ($requestedFields as $field) {
            $valeursChamps[$field] = $request->input($field);
        }

        $form = new NationaliteRequest();
        $fullRules = $form->rules();
        $fullMessages = method_exists($form, 'messages') ? $form->messages() : [];

        $allowedAcrossAll = $requestedFields;
        $models = [];
        foreach ($ids as $id) {
            $model = $this->nationaliteService->find((int) $id);
            if (!$model) {
                continue;
            }
            if (Gate::denies('update', $model)) {
                throw new AuthorizationException('Modification non autorisée pour un élément sélectionné.');
            }
            $models[] = $model;

            [, $kept] = $this->service->sanitizePayloadByRoles(
                $valeursChamps,
                $model,
                $request->user()
            );

            $allowedAcrossAll = array_values(array_intersect($allowedAcrossAll, $kept));
            if (empty($allowedAcrossAll)) {
                break;
            }
        }

        if (empty($allowedAcrossAll)) {
            return response()->json([
                'message' => 'Aucun des champs sélectionnés n’est autorisé à être modifié pour les éléments choisis.',
            ], 403);
        }

        $finalPayload = [];
        foreach ($allowedAcrossAll as $field) {
            $value = $valeursChamps[$field] ?? null;
            $rule = $fullRules[$field] ?? null;
            $isNullable = (is_string($rule) && str_contains($rule, 'nullable'))
                || (is_array($rule) && in_array('nullable', $rule, true));
            if ($isNullable && $value === '') {
                $value = null;
            }
            $finalPayload[$field] = $value;
        }

        $finalRules = array_intersect_key($fullRules, array_flip($allowedAcrossAll));
        \Illuminate\Support\Facades\Validator::make($finalPayload, $finalRules, $fullMessages)->validate();

        try {
            \Illuminate\Support\Facades\DB::transaction(function () use ($models, $finalPayload) {
                foreach ($models as $model) {
                    $this->nationaliteService->updateOnlyExistanteAttribute($model->id, $finalPayload);
                }
            });
        } catch (BlException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json([
            'success' => true,
            'message' => 'Mise à jour en masse effectuée avec succès (' . count($models) . ' élément(s)).',
        ]);
    }

    /**
     * Surchargée pour le mode V3 :
     * Conserve NationaliteService::destroy() et gère proprement les exceptions métier
     * BlException ainsi que les 404/403 au format JSON attendu par gapp-ui.
     */
    public function destroy(Request $request, string $id)
    {
        $existing = $this->nationaliteService->find((int) $id);
        if (!$existing) {
            if ($request->wantsJson()) {
                return response()->json(['message' => 'Nationalité introuvable.'], 404);
            }
            abort(404);
        }

        if (Gate::denies('delete', $existing)) {
            abort(403, 'Accès refusé.');
        }

        try {
            $nationalite = $this->nationaliteService->destroy((int) $id);
        } catch (BlException $e) {
            if ($request->wantsJson()) {
                return response()->json(['message' => $e->getMessage()], 422);
            }
            throw $e;
        }

        $message = __('Core::msg.deleteSuccess', [
            'entityToString' => $nationalite,
            'modelName' => __('PkgApprenants::nationalite.singular'),
        ]);

        if ($request->wantsJson()) {
            return response()->json([
                'success' => true,
                'message' => $message,
            ]);
        }

        return redirect()->route('nationalites.index')->with('success', $message);
    }

    /**
     * Surchargée pour le mode V3 :
     * Valide le tableau `ids[]`, contrôle les autorisations par élément et capture BlException
     * pour renvoyer un JSON structuré propre à l'action groupée Alpine.js.
     */
    public function bulkDelete(Request $request)
    {
        $this->authorizeAction('destroy');

        $validated = $request->validate([
            'ids' => ['required', 'array', 'min:1'],
            'ids.*' => ['integer'],
        ]);

        $ids = $validated['ids'];

        try {
            foreach ($ids as $id) {
                $entity = $this->nationaliteService->find((int) $id);
                if (!$entity) {
                    continue;
                }
                if (Gate::denies('delete', $entity)) {
                    throw new AuthorizationException('Suppression non autorisée pour un élément sélectionné.');
                }
                $this->nationaliteService->destroy((int) $id);
            }
        } catch (BlException $e) {
            return response()->json(['message' => $e->getMessage()], 422);
        }

        return response()->json([
            'success' => true,
            'message' => __('Core::msg.deleteSuccess', [
                'entityToString' => count($ids) . ' éléments',
                'modelName' => __('PkgApprenants::nationalite.plural'),
            ]),
        ]);
    }

    /**
     * Sérialise une instance Nationalite selon le contrat JSON V3.
     */
    protected function serializeNationalite(Nationalite $item): array
    {
        return [
            'id' => $item->id,
            'code' => $item->code,
            'nom' => $item->nom,
            'description' => $item->description,
            'reference' => $item->reference,
            'label' => (string) $item,
            'apprenants_count' => $item->apprenants_count ?? null,
            'created_at' => optional($item->created_at)->toIso8601String(),
            'updated_at' => optional($item->updated_at)->toIso8601String(),
        ];
    }

    /**
     * Résout les permissions globales du module pour l'utilisateur courant.
     */
    protected function resolveCrudPermissions(): array
    {
        $user = Auth::user();

        return [
            'create' => (bool) $user?->can('create-nationalite'),
            'edit' => (bool) $user?->can('edit-nationalite'),
            'destroy' => (bool) $user?->can('destroy-nationalite'),
            'show' => (bool) $user?->can('show-nationalite'),
            'import' => (bool) $user?->can('import-nationalite'),
            'export' => (bool) $user?->can('export-nationalite'),
        ];
    }

    /**
     * Résout les autorisations par ligne via NationalitePolicy.
     */
    protected function resolvePermissionsByItem($collection): array
    {
        $abilities = ['update', 'delete', 'view'];
        $permissionsByItem = ['update' => [], 'delete' => [], 'view' => []];

        foreach ($collection as $item) {
            foreach ($abilities as $ability) {
                $permissionsByItem[$ability][$item->id] = Gate::check($ability, $item);
            }
        }

        return $permissionsByItem;
    }
}
