<?php

namespace Modules\PkgBlog\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Modules\Core\Controllers\Traits\JsonCrudControllerTrait;
use Modules\PkgBlog\App\Requests\ArticleRequest;
use Modules\PkgBlog\Controllers\Base\BaseArticleController;

/**
 * Contrôleur Article V3 (Alpine.js + gapp-ui + iziModal sans ViewState),
 * utilisable en mode autonome (`/admin/PkgBlog/articles`) et en mode `edit_has_many` imbriqué.
 */
class ArticleController extends BaseArticleController
{
    use JsonCrudControllerTrait;

    /**
     * Retourne la vue index AdminLTE (HTML) ou la réponse paginée JSON stateless (`paginateStateless`)
     * filtrable par `categorie_id`, `tag_id` et `est_publie`.
     *
     * Surchargée par rapport à BaseArticleController::index() pour fonctionner sans `ViewState`
     * autant en CRUD autonome qu'en sous-grille `hasMany` dans Categorie.
     */
    public function index(Request $request)
    {
        $perPage = $this->extractPerPage($request);

        $filters = is_array($request->query('filters')) ? $request->query('filters') : [];
        foreach (['categorie_id', 'tag_id', 'est_publie'] as $filterKey) {
            if ($request->query->has($filterKey) && $request->query($filterKey) !== '' && $request->query($filterKey) !== null) {
                $filters[$filterKey] = $request->query($filterKey);
            }
        }

        $params = [
            'search' => trim((string) $request->query('search', '')),
            'sort' => (string) $request->query('sort', 'updated_at'),
            'dir' => strtolower((string) $request->query('dir', 'desc')) === 'asc' ? 'asc' : 'desc',
            'filters' => $filters,
        ];

        $paginator = $this->articleService->paginateStateless($params, $perPage);
        $items = $paginator->getCollection()
            ->map(fn ($article) => $this->articleService->serializeItem($article))
            ->values();

        $meta = $this->buildPaginationMeta($paginator);
        $permissions = $this->buildEntityPermissions('article');
        $permissionsByItem = $this->buildPermissionsByItem($paginator->getCollection());

        if ($request->wantsJson() || $request->ajax()) {
            return response()->json([
                'data' => $items,
                'meta' => $meta,
                'permissions' => $permissions,
                'permissionsByItem' => $permissionsByItem,
            ]);
        }

        $article_title = __('PkgBlog::article.plural');
        $article_instance = $this->articleService->createInstance();
        $initialData = $items->all();
        $initialMeta = $meta;
        $categories = $this->categorieService->all();
        $tags = $this->tagService->all();

        return view('PkgBlog::article.index', compact(
            'article_title',
            'article_instance',
            'initialData',
            'initialMeta',
            'permissions',
            'permissionsByItem',
            'categories',
            'tags'
        ));
    }

    /**
     * Retourne les valeurs par défaut d'un nouvel article en JSON pour `entityFormModal` V3.
     *
     * Surchargée par rapport à BaseArticleController::create() pour éviter le rendu Blade V1
     * et exposer la structure attendue par le modal Alpine.js.
     */
    public function create()
    {
        $this->authorizeAction('create');

        return response()->json([
            'item' => [
                'titre' => '',
                'contenu' => '',
                'est_publie' => false,
                'date_publication' => '',
                'categorie_id' => '',
                'tags' => [],
            ],
        ]);
    }

    /**
     * Crée un article (y compris la synchronisation des tags ManyToMany) via ArticleService
     * et retourne l'article formaté JSON V3.
     *
     * Surchargée par rapport à BaseArticleController::store() pour normaliser les champs
     * nullables (`date_publication`, `contenu`) et renvoyer `item` au format `gapp-ui`.
     */
    public function store(ArticleRequest $request)
    {
        $validated = $this->normalizeNullableFields($request->validated(), ['contenu', 'date_publication']);
        $validated['est_publie'] = (bool) ($validated['est_publie'] ?? false);

        $article = $this->articleService->create($validated);

        return response()->json([
            'success' => true,
            'message' => __('Core::msg.addSuccess', [
                'entityToString' => $article,
                'modelName' => __('PkgBlog::article.singular'),
            ]),
            'item' => $this->articleService->serializeItem($article),
        ], 201);
    }

    /**
     * Retourne les détails complets d'un article (catégorie et tags inclus) en JSON V3.
     *
     * Surchargée par rapport à BaseArticleController::show() pour alimenter `entityDetailModal`
     * et `entityFormModal` lors d'un accès direct par URL (`?modal=edit&id=...`).
     */
    public function show(string $id)
    {
        $article = $this->articleService->edit($id);
        $this->authorize('view', $article);

        return response()->json([
            'item' => $this->articleService->serializeItem($article),
            'relations' => [],
            'permissions' => [
                'update' => Gate::check('update', $article),
                'delete' => Gate::check('delete', $article),
            ],
        ]);
    }

    /**
     * Retourne les données JSON d'un article pour la modale d'édition V3.
     *
     * Surchargée par rapport à BaseArticleController::edit() afin d'alimenter
     * directement `entityFormModal` sans vue partielle V1.
     */
    public function edit(string $id)
    {
        $article = $this->articleService->edit($id);
        $this->authorize('update', $article);

        return response()->json([
            'item' => $this->articleService->serializeItem($article),
        ]);
    }

    /**
     * Met à jour un article (et synchronise ses `tags[]`) via ArticleService en JSON V3.
     *
     * Surchargée par rapport à BaseArticleController::update() pour normaliser `date_publication`
     * et renvoyer `item` sérialisé à `entityFormModal`.
     */
    public function update(ArticleRequest $request, string $id)
    {
        $validated = $this->normalizeNullableFields($request->validated(), ['contenu', 'date_publication']);
        $validated['est_publie'] = (bool) ($validated['est_publie'] ?? false);

        $article = $this->articleService->update($id, $validated);

        return response()->json([
            'success' => true,
            'message' => __('Core::msg.updateSuccess', [
                'entityToString' => $article,
                'modelName' => __('PkgBlog::article.singular'),
            ]),
            'item' => $this->articleService->serializeItem($article),
        ]);
    }

    /**
     * Retourne les métadonnées d'édition en masse V3 sans `ViewState`.
     *
     * Surchargée par rapport à BaseArticleController::bulkEditForm() pour exposer les champs
     * modifiables en JSON.
     */
    public function bulkEditForm(Request $request)
    {
        $this->authorizeAction('update');

        return response()->json([
            'article_ids' => $request->input('ids', []),
            'editable_fields' => $this->articleService->getFieldsEditable(),
        ]);
    }

    /**
     * Applique la mise à jour en masse V3 d'articles de manière synchrone (y compris `tags`).
     *
     * Surchargée par rapport à BaseArticleController::bulkUpdate() pour éviter `BulkEditJob`
     * asynchrone et refléter immédiatement les changements dans la grille (autonome ou imbriquée).
     */
    public function bulkUpdate(Request $request)
    {
        return $this->executeBulkUpdate(
            $request,
            $this->articleService,
            'article_ids',
            ArticleRequest::class,
            ['contenu', 'date_publication']
        );
    }

    /**
     * Supprime un article via ArticleService et répond en JSON V3.
     *
     * Surchargée par rapport à BaseArticleController::destroy() pour l'intégration
     * directe avec `dataGrid.deleteItem()` et `entityDetailModal.deleteCurrent()`.
     */
    public function destroy(Request $request, string $id)
    {
        $article = $this->articleService->find($id);
        $this->authorize('delete', $article);
        $this->articleService->destroy($id);

        return response()->json([
            'success' => true,
            'message' => __('Core::msg.deleteSuccess', [
                'entityToString' => $article,
                'modelName' => __('PkgBlog::article.singular'),
            ]),
        ]);
    }

    /**
     * Supprime en masse les articles sélectionnés en V3 avec contrôle Gate individuel.
     *
     * Surchargée par rapport à BaseArticleController::bulkDelete() pour appliquer
     * `$this->authorize('delete', ...)` sur chaque article et retourner un JSON V3.
     *
     * @DynamicPermissionIgnore
     */
    public function bulkDelete(Request $request)
    {
        return $this->executeBulkDelete(
            $request,
            $this->articleService,
            'article_ids',
            'PkgBlog::article.plural'
        );
    }
}
