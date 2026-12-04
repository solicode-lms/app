<?php

namespace Modules\PkgBlog\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Modules\Core\Controllers\Traits\CrudV3ControllerTrait;
use Modules\PkgBlog\App\Requests\CategorieRequest;
use Modules\PkgBlog\Controllers\Base\BaseCategorieController;
use Modules\PkgBlog\Services\CategorieService;
use Modules\PkgBlog\Services\TagService;

/**
 * Contrôleur Categorie V3 (Alpine.js + gapp-ui + iziModal sans ViewState),
 * incluant le support natif du `edit_has_many` récursif pour les Articles rattachés.
 */
class CategorieController extends BaseCategorieController
{
    use CrudV3ControllerTrait;

    /**
     * Injection supplémentaire de TagService pour alimenter les listes de sélection
     * du sous-CRUD Article imbriqué dans la modale Categorie en mode V3.
     *
     * Surchargée par rapport à BaseCategorieController::__construct() afin de fournir
     * `$tags` et `$categories` lors du rendu initial de l'index Categorie.
     */
    public function __construct(
        CategorieService $categorieService,
        protected TagService $tagService
    ) {
        parent::__construct($categorieService);
    }

    /**
     * Retourne la vue index AdminLTE V3 (HTML) ou les données paginées JSON stateless (`paginateV3`)
     * avec matrice de permissions par élément pour `dataGrid`.
     *
     * Surchargée par rapport à BaseCategorieController::index() pour supprimer la dépendance
     * à ViewState et supporter les requêtes JSON natives de `gapp-ui`.
     */
    public function index(Request $request)
    {
        $perPage = $this->extractV3PerPage($request);
        $params = [
            'search' => trim((string) $request->query('search', '')),
            'sort' => (string) $request->query('sort', 'updated_at'),
            'dir' => strtolower((string) $request->query('dir', 'desc')) === 'asc' ? 'asc' : 'desc',
        ];

        $paginator = $this->categorieService->paginateV3($params, $perPage);
        $items = $paginator->getCollection()
            ->map(static fn ($categorie) => [
                'id' => $categorie->id,
                'nom' => $categorie->nom,
                'label' => $categorie->nom,
                'description' => $categorie->description,
                'reference' => $categorie->reference,
                'updated_at' => $categorie->updated_at?->toISOString(),
            ])
            ->values();

        $meta = $this->buildV3PaginationMeta($paginator);
        $permissions = $this->buildV3EntityPermissions('categorie');
        $permissionsByItem = $this->buildV3PermissionsByItem($paginator->getCollection());

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'data' => $items,
                'meta' => $meta,
                'permissions' => $permissions,
                'permissionsByItem' => $permissionsByItem,
            ]);
        }

        $categorie_title = __('PkgBlog::categorie.plural');
        $categorie_instance = $this->categorieService->createInstance();
        $initialData = $items->all();
        $initialMeta = $meta;

        // Listes nécessaires au composant Article imbriqué en edit_has_many
        $categories = $this->categorieService->all();
        $tags = $this->tagService->all();
        $articlePermissions = $this->buildV3EntityPermissions('article');

        return view('PkgBlog::categorie.index', compact(
            'categorie_title',
            'categorie_instance',
            'initialData',
            'initialMeta',
            'permissions',
            'permissionsByItem',
            'categories',
            'tags',
            'articlePermissions'
        ));
    }

    /**
     * Retourne les données initiales d'une nouvelle catégorie en JSON pour `entityFormModal` V3.
     *
     * Surchargée par rapport à BaseCategorieController::create() pour fonctionner avec
     * les modales côté client Alpine.js au lieu d'un fragment HTML `ViewState`.
     */
    public function create()
    {
        $this->authorizeAction('create');

        return response()->json([
            'item' => [
                'nom' => '',
                'description' => '',
            ],
        ]);
    }

    /**
     * Crée une catégorie via CategorieService et renvoie l'entité JSON sérialisée afin que
     * `entityFormModal` puisse basculer en édition avec l'onglet Articles (`afterCreateAction: 'edit'`).
     *
     * Surchargée par rapport à BaseCategorieController::store() pour retourner un objet
     * JSON `item` complet au format `gapp-ui` sans redirection HTTP.
     */
    public function store(CategorieRequest $request)
    {
        $validated = $this->normalizeNullableFields($request->validated(), ['description']);
        $categorie = $this->categorieService->create($validated);

        return response()->json([
            'success' => true,
            'message' => __('Core::msg.addSuccess', [
                'entityToString' => $categorie,
                'modelName' => __('PkgBlog::categorie.singular'),
            ]),
            'item' => [
                'id' => $categorie->id,
                'nom' => $categorie->nom,
                'label' => $categorie->nom,
                'description' => $categorie->description,
                'reference' => $categorie->reference,
            ],
        ], 201);
    }

    /**
     * Retourne le détail d'une catégorie et le résumé de ses articles pour `entityDetailModal` V3.
     *
     * Surchargée par rapport à BaseCategorieController::show() pour fournir le JSON `item`,
     * `relations` (`articles_count`, `articles_preview`) et `permissions`.
     */
    public function show(string $id)
    {
        $categorie = $this->categorieService->edit($id);
        $this->authorize('view', $categorie);

        return response()->json([
            'item' => [
                'id' => $categorie->id,
                'nom' => $categorie->nom,
                'label' => $categorie->nom,
                'description' => $categorie->description,
                'reference' => $categorie->reference,
            ],
            'relations' => $this->categorieService->getRelationsSummary($categorie),
            'permissions' => [
                'update' => Gate::check('update', $categorie),
                'delete' => Gate::check('delete', $categorie),
            ],
        ]);
    }

    /**
     * Retourne les données JSON d'une catégorie pour l'ouverture directe de la modale Édition V3.
     *
     * Surchargée par rapport à BaseCategorieController::edit() pour éviter le rendu Blade V1
     * et exposer directement les attributs à `entityFormModal`.
     */
    public function edit(string $id)
    {
        $categorie = $this->categorieService->edit($id);
        $this->authorize('update', $categorie);

        return response()->json([
            'item' => [
                'id' => $categorie->id,
                'nom' => $categorie->nom,
                'label' => $categorie->nom,
                'description' => $categorie->description,
                'reference' => $categorie->reference,
            ],
        ]);
    }

    /**
     * Met à jour une catégorie via CategorieService et retourne la réponse JSON V3.
     *
     * Surchargée par rapport à BaseCategorieController::update() pour renvoyer `item`
     * directement au format attendu par `gapp-ui`.
     */
    public function update(CategorieRequest $request, string $id)
    {
        $validated = $this->normalizeNullableFields($request->validated(), ['description']);
        $categorie = $this->categorieService->update($id, $validated);

        return response()->json([
            'success' => true,
            'message' => __('Core::msg.updateSuccess', [
                'entityToString' => $categorie,
                'modelName' => __('PkgBlog::categorie.singular'),
            ]),
            'item' => [
                'id' => $categorie->id,
                'nom' => $categorie->nom,
                'label' => $categorie->nom,
                'description' => $categorie->description,
                'reference' => $categorie->reference,
            ],
        ]);
    }

    /**
     * Retourne les métadonnées d'édition en masse V3 sans passer par ViewState.
     *
     * Surchargée par rapport à BaseCategorieController::bulkEditForm() pour exposer
     * l'état JSON des champs éditables au modal Alpine.js.
     */
    public function bulkEditForm(Request $request)
    {
        $this->authorizeAction('update');

        return response()->json([
            'categorie_ids' => $request->input('ids', []),
            'editable_fields' => $this->categorieService->getFieldsEditable(),
        ]);
    }

    /**
     * Applique l'édition en masse V3 de manière synchrone et immédiate via CrudV3ControllerTrait.
     *
     * Surchargée par rapport à BaseCategorieController::bulkUpdate() afin d'éviter la mise
     * en file `BulkEditJob` et garantir un rafraîchissement instantané de la grille.
     */
    public function bulkUpdate(Request $request)
    {
        return $this->executeV3BulkUpdate(
            $request,
            $this->categorieService,
            'categorie_ids',
            CategorieRequest::class,
            ['description']
        );
    }

    /**
     * Supprime une catégorie via CategorieService et retourne une confirmation JSON V3.
     *
     * Surchargée par rapport à BaseCategorieController::destroy() pour répondre en JSON pur
     * à `dataGrid.deleteItem()` et `entityDetailModal.deleteCurrent()`.
     */
    public function destroy(Request $request, string $id)
    {
        $categorie = $this->categorieService->find($id);
        $this->authorize('delete', $categorie);
        $this->categorieService->destroy($id);

        return response()->json([
            'success' => true,
            'message' => __('Core::msg.deleteSuccess', [
                'entityToString' => $categorie,
                'modelName' => __('PkgBlog::categorie.singular'),
            ]),
        ]);
    }

    /**
     * Supprime un lot de catégories sélectionnées en V3 avec vérification unitaire Gate.
     *
     * Surchargée par rapport à BaseCategorieController::bulkDelete() pour valider les droits
     * par élément et répondre au payload `{ ids: [...] }` de `gapp-ui`.
     *
     * @DynamicPermissionIgnore
     */
    public function bulkDelete(Request $request)
    {
        return $this->executeV3BulkDelete(
            $request,
            $this->categorieService,
            'categorie_ids',
            'PkgBlog::categorie.plural'
        );
    }
}
