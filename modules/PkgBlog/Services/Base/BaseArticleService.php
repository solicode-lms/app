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

    protected array $inlineEditableFields = [
        'titre',
        'est_publie',
        'date_publication',
        'categorie_id',
    ];

    protected array $inlineFieldTypes = [
        'titre' => 'string',
        'est_publie' => 'boolean',
        'date_publication' => 'datetime',
        'categorie_id' => 'select',
    ];

    /**
     * Constructeur de BaseArticleService (mode stateless sans ViewStateService).
     */
    public function __construct()
    {
        parent::__construct(new Article());
        $this->title = __('PkgBlog::article.plural');
    }

    /**
     * Initialise les définitions de filtres relationnels via FilterTrait (stateless V3).
     */
    public function initFieldsFilterable(): void
    {
        $this->fieldsFilterable = [];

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

        $this->fieldsFilterable[] = [
            'label' => ucfirst(__('PkgBlog::article.est_publie')),
            'field' => 'est_publie',
            'type' => 'Boolean',
            'placeholder' => __('Tous statuts'),
            'options' => [
                ['id' => '1', 'label' => __('Publié')],
                ['id' => '0', 'label' => __('Brouillon')],
            ],
        ];
    }

    /**
     * Retourne le total global et la répartition du nombre d'articles par catégorie.
     *
     * @return array<int, array<string, mixed>>
     */
    public function getIndexStats(): array
    {
        $stats = parent::getIndexStats();

        $categories = Categorie::query()
            ->withCount('articles')
            ->orderByDesc('articles_count')
            ->orderBy('nom')
            ->get(['id', 'nom']);

        foreach ($categories as $categorie) {
            if ((int) $categorie->articles_count <= 0) {
                continue;
            }

            $stats[] = [
                'icon' => 'fas fa-folder',
                'label' => $categorie->nom,
                'code' => 'categorie_' . $categorie->id,
                'value' => (int) $categorie->articles_count,
                'filterField' => 'categorie_id',
                'filterValue' => (string) $categorie->id,
            ];
        }

        return $stats;
    }
}
