<?php
// Gapp v3



namespace Modules\PkgGapp\Services\Base;

use Modules\Core\Services\YamlBase3Service;

/**
 * Service de base généré par Gapp pour l'entité GappMixin.
 *
 * @gapp-version V3
 */
class BaseGappMixinService extends YamlBase3Service
{
    protected string $storageFile = 'gapp/mixins';
    public string $modelName = 'gappMixin';
    public ?string $moduleName = 'PkgGapp';
    protected array $yamlFields = ['slug', 'description', 'used_by_count', 'yaml_content', 'reference'];

    /**
     * Colonnes recherchables et éditables par défaut pour GappMixin.
     *
     * @var array<int, string>
     */
    protected array $fieldsSearchable = [
        'slug',
        'description',
        'used_by_count',
        'yaml_content',
        'reference',
    ];

    protected string $labelAttribute = 'slug';

    protected array $inlineEditableFields = [
        'slug',
        'description',
    ];

    protected array $inlineFieldTypes = [
        'slug' => 'string',
        'description' => 'string',
    ];

    /**
     * Constructeur de BaseGappMixinService (mode stateless sans ViewStateService).
     */
    public function __construct()
    {
        parent::__construct();
        $this->title = __('PkgGapp::gappMixin.plural');
    }
}
