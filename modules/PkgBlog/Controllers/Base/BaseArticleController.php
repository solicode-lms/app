<?php
// Gapp v3

namespace Modules\PkgBlog\Controllers\Base;

use Modules\Core\Controllers\Base\Admin3Controller;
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
class BaseArticleController extends Admin3Controller
{
    protected string $entitySlug = 'article';
    protected string $viewPrefix = 'PkgBlog::article';
    protected string $routePrefix = 'articles';
    protected string $bulkIdsKey = 'article_ids';
    protected string $formRequestClass = ArticleRequest::class;
    protected string $singularTranslationKey = 'PkgBlog::article.singular';
    protected string $pluralTranslationKey = 'PkgBlog::article.plural';

    protected array $filterableFields = ['categorie_id', 'tag_id', 'est_publie'];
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
    protected TagService $tagService;
    protected CategorieService $categorieService;

    /**
     * Initialise les services nécessaires à l'entité Article et à ses sélecteurs relationnels.
     */
    public function __construct(
        ArticleService $articleService,
        TagService $tagService,
        CategorieService $categorieService
    ) {
        parent::__construct();
        $this->service = $articleService;
        $this->articleService = $articleService;
        $this->tagService = $tagService;
        $this->categorieService = $categorieService;
    }

    /**
     * Crée un article validé par `ArticleRequest` via `Admin3Controller::handleStore()`.
     */
    public function store(ArticleRequest $request)
    {
        return $this->handleStore($request->validated());
    }

    /**
     * Met à jour un article validé par `ArticleRequest` via `Admin3Controller::handleUpdate()`.
     */
    public function update(ArticleRequest $request, string $id)
    {
        return $this->handleUpdate($request->validated(), $id);
    }

    /**
     * Fournit les collections relationnelles nécessaires aux filtres Select2 et modales d'Article.
     *
     * @return array<string, mixed>
     */
    protected function indexViewData(): array
    {
        return [
            'categories' => $this->categorieService->all(),
            'tags' => $this->tagService->all(),
        ];
    }
}
