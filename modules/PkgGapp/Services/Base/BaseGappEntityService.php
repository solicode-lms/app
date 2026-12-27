<?php
// Gapp v3



namespace Modules\PkgGapp\Services\Base;

use Modules\Core\Services\YamlBase3Service;

/**
 * Service de base généré par Gapp pour l'entité GappEntity.
 *
 * @gapp-version V3
 */
class BaseGappEntityService extends YamlBase3Service
{
    protected string $storageFile = 'gapp/entities';
    public string $modelName = 'gappEntity';
    public ?string $moduleName = 'PkgGapp';
    protected array $yamlFields = ['name', 'package_name', 'table_name', 'generation', 'storage_driver', 'icon', 'directives_count', 'reference'];

    /**
     * Colonnes recherchables et éditables par défaut pour GappEntity.
     *
     * @var array<int, string>
     */
    protected array $fieldsSearchable = [
        'name',
        'package_name',
        'table_name',
        'generation',
        'storage_driver',
        'icon',
        'directives_count',
        'reference',
    ];

    protected string $labelAttribute = 'name';

    protected array $inlineEditableFields = [
        'name',
        'package_name',
        'table_name',
        'generation',
        'storage_driver',
    ];

    protected array $inlineFieldTypes = [
        'name' => 'string',
        'package_name' => 'string',
        'table_name' => 'string',
        'generation' => 'string',
        'storage_driver' => 'string',
    ];

    /**
     * Constructeur de BaseGappEntityService (mode stateless sans ViewStateService).
     */
    public function __construct()
    {
        parent::__construct();
        $this->title = __('PkgGapp::gappEntity.plural');
    }

    /**
     * Initialise les définitions de filtres relationnels via FilterTrait (stateless V3).
     */
    public function initFieldsFilterable(): void
    {
        $this->fieldsFilterable = [];

        $this->fieldsFilterable[] = [
            'label' => ucfirst(__('PkgGapp::gappEntity.package_name')),
            'field' => 'package_name',
            'type' => 'String',
            'options' => [],
        ];

        $this->fieldsFilterable[] = [
            'label' => ucfirst(__('PkgGapp::gappEntity.generation')),
            'field' => 'generation',
            'type' => 'String',
            'options' => [],
        ];

        $this->fieldsFilterable[] = [
            'label' => ucfirst(__('PkgGapp::gappEntity.storage_driver')),
            'field' => 'storage_driver',
            'type' => 'String',
            'options' => [],
        ];
    }
}
