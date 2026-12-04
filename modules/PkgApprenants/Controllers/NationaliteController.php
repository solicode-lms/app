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

        $paginator = $this->nationaliteService->paginateV3([
            'search' => $request->query('search', ''),
            'sort' => $request->query('sort'),
            'dir' => $request->query('dir', 'desc'),
        ], $perPage, ['apprenants']);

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
                'item' => $this->serializeNationalite($nationalite->loadCount('apprenants')),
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
            $itemNationalite->loadCount('apprenants');
            $apprenantsPreview = $itemNationalite->apprenants()
                ->select(['id', 'matricule', 'nom', 'prenom', 'nationalite_id'])
                ->orderBy('nom')
                ->limit(10)
                ->get()
                ->map(fn ($apprenant) => [
                    'id' => $apprenant->id,
                    'matricule' => $apprenant->matricule,
                    'nom_complet' => trim(($apprenant->nom ?? '') . ' ' . ($apprenant->prenom ?? '')),
                ]);

            return response()->json([
                'item' => $this->serializeNationalite($itemNationalite),
                'relations' => [
                    'apprenants_count' => $itemNationalite->apprenants_count,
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
                'item' => $this->serializeNationalite($nationalite->loadCount('apprenants')),
            ]);
        }

        return redirect()->route('nationalites.index')->with('success', $message);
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
