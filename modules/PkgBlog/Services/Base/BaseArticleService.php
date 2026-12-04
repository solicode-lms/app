<?php
// Gapp v3

namespace Modules\PkgBlog\Services\Base;

use Modules\Core\Services\Base3Service;
use Modules\PkgBlog\Models\Article;
use Modules\PkgBlog\Models\Categorie;
use Modules\PkgBlog\Models\Tag;
use Modules\PkgBlog\Services\CategorieService;
use Modules\PkgBlog\Services\TagService;

/**
 * Service de base généré par Gapp pour l'entité Article.
 *
 * @gapp-version V3
 */
class BaseArticleService extends Base3Service
{
    /**
     * Colonnes recherchables et éditables par défaut pour Article.
     *
     * @var array<int, string>
     */
    protected array $fieldsSearchable = [
        'titre',
        'contenu',
        'est_publie',
        'date_publication',
        'categorie_id',
        'reference',
    ];

    protected array $index_with_relations = ['categorie', 'tags'];
    protected array $manyToManyFields = ['tags'];
    protected array $booleanFields = ['est_publie'];
    protected array $dateTimeFields = ['date_publication'];
    protected array $manyToOneMeta = ['categorie' => 'nom'];
    protected array $manyToManyMeta = ['tags' => 'nom'];
    protected string $labelAttribute = 'titre';

    /**
     * Constructeur de BaseArticleService (mode stateless sans ViewStateService).
     */
    public function __construct()
    {
        parent::__construct(new Article());
        $this->title = __('PkgBlog::article.plural');
    }

    /**
     * Initialise les définitions de filtres relationnels via FilterTrait (compatible V1/V3).
     */
    public function initFieldsFilterable(): void
    {
        $scopeVariables = $this->viewState->getScopeVariables('article');
        $this->fieldsFilterable = [];

        if (!array_key_exists('categorie_id', $scopeVariables)) {
            $categorieService = new CategorieService();
            $categorieIds = $this->getAvailableFilterValues('categorie_id');
            $categories = $categorieService->getByIds($categorieIds);

            $this->fieldsFilterable[] = $this->generateManyToOneFilter(
                __('PkgBlog::categorie.plural'),
                'categorie_id',
                Categorie::class,
                'nom',
                $categories
            );
        }

        if (!array_key_exists('tag_id', $scopeVariables)) {
            $tagService = new TagService();
            $tagIds = $this->getAvailableFilterValues('tags.id');
            $tags = $tagService->getByIds($tagIds);

            $this->fieldsFilterable[] = $this->generateManyToManyFilter(
                __('PkgBlog::tag.plural'),
                'tag_id',
                Tag::class,
                'nom',
                $tags
            );
        }
    }
}
