<?php
// Gapp v3



namespace Modules\PkgBlog\Services\Base;

use Modules\Core\Services\Base3Service;
use Modules\PkgBlog\Models\Tag;

/**
 * Service de base généré par Gapp pour l'entité Tag.
 *
 * @gapp-version V3
 */
class BaseTagService extends Base3Service
{
    /**
     * Colonnes recherchables et éditables par défaut pour Tag.
     *
     * @var array<int, string>
     */
    protected array $fieldsSearchable = [
        'nom',
        'description',
        'reference',
    ];

    protected array $index_with_relations = ['articles'];
    protected array $manyToManyFields = ['articles'];
    protected array $manyToManyMeta = ['articles' => 'titre'];
    protected string $labelAttribute = 'nom';

    protected array $inlineEditableFields = [
        'nom',
    ];

    protected array $inlineFieldTypes = [
        'nom' => 'string',
    ];

    /**
     * Constructeur de BaseTagService (mode stateless sans ViewStateService).
     */
    public function __construct()
    {
        parent::__construct(new Tag());
        $this->title = __('PkgBlog::tag.plural');
    }
}
