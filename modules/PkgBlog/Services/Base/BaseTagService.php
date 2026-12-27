<?php
// Gapp v3



namespace Modules\PkgBlog\Services\Base;

use Modules\Core\Services\YamlBase3Service;

/**
 * Service de base généré par Gapp pour l'entité Tag.
 *
 * @gapp-version V3
 */
class BaseTagService extends YamlBase3Service
{
    protected string $storageFile = 'modules/PkgBlog/Database/data/tags.yaml';
    public string $modelName = 'tag';
    public ?string $moduleName = 'PkgBlog';
    protected array $yamlFields = ['nom', 'description', 'reference'];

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

    protected string $labelAttribute = 'nom';

    protected array $inlineEditableFields = [
        'nom',
        'description',
    ];

    protected array $inlineFieldTypes = [
        'nom' => 'string',
        'description' => 'text',
    ];

    /**
     * Constructeur de BaseTagService (mode stateless sans ViewStateService).
     */
    public function __construct()
    {
        parent::__construct();
        $this->title = __('PkgBlog::tag.plural');
    }
}
