<?php
// Gapp v3

namespace Modules\PkgBlog\Services\Base;

use Modules\Core\Services\Base3Service;
use Modules\PkgBlog\Models\Article;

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
}
