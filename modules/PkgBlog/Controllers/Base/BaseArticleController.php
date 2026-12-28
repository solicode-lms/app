<?php
// Gapp v3



namespace Modules\PkgBlog\Controllers\Base;

use Modules\Core\Controllers\Base\CrudController;
use Modules\PkgBlog\App\Exports\ArticleExport;
use Modules\PkgBlog\App\Imports\ArticleImport;
use Modules\PkgBlog\App\Requests\ArticleRequest;
use Modules\PkgBlog\Services\ArticleService;
use Modules\PkgBlog\Services\CategorieService;
use Modules\PkgBlog\Services\TagService;

/**
 * Contrôleur de base généré par Gapp pour l'entité Article.
 *
 * @gapp-version V3
 */
class BaseArticleController extends CrudController
{
    public const GAPP_GENERATION_MODE = 'full_crud';

    protected string $entitySlug = 'article';
    protected string $viewPrefix = 'PkgBlog::article';
    protected string $routePrefix = 'articles';
    protected string $bulkIdsKey = 'article_ids';
    protected string $formRequestClass = ArticleRequest::class;
    protected string $singularTranslationKey = 'PkgBlog::article.singular';
    protected string $pluralTranslationKey = 'PkgBlog::article.plural';

    protected array $filterableFields = ['titre', 'categorie_id'];
    protected array $nullableFields = ['contenu', 'date_publication'];
    protected array $booleanFields = ['est_publie'];
    protected array $defaultFormValues = [
        'titre' => '',
        'contenu' => '',
        'est_publie' => false,
        'date_publication' => '',
        'categorie_id' => '',
        'tags' => [],
    ];

    protected ?string $exportClass = ArticleExport::class;
    protected ?string $importClass = ArticleImport::class;

    protected ArticleService $articleService;
    protected CategorieService $categorieService;
    protected TagService $tagService;

    /**
     * Initialise les services nécessaires à l'entité Article et à ses sélecteurs relationnels.
     */
    public function __construct(
        ArticleService $articleService,
        CategorieService $categorieService,
        TagService $tagService
    ) {
        parent::__construct();
        $this->service = $articleService;
        $this->articleService = $articleService;
        $this->categorieService = $categorieService;
        $this->tagService = $tagService;
    }

    /**
     * Crée un(e) article validé(e) par `ArticleRequest` via `CrudController::handleStore()`.
     */
    public function store(ArticleRequest $request)
    {
        return $this->handleStore($request->validated());
    }

    /**
     * Met à jour un(e) article validé(e) par `ArticleRequest` via `CrudController::handleUpdate()`.
     */
    public function update(ArticleRequest $request, string $id)
    {
        return $this->handleUpdate($request->validated(), $id);
    }

    /**
     * Fournit les collections relationnelles nécessaires aux filtres Select2 et modales.
     *
     * @return array<string, mixed>
     */
    protected function indexViewData(): array
    {
        return [
            'categories' => $this->categorieService->allForSelect(),
            'tags' => $this->tagService->allForSelect(),
        ];
    }
}
