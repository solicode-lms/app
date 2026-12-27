<?php
// Gapp v3



namespace Modules\PkgGapp\Services\Base;

use Modules\Core\Services\YamlBase3Service;

/**
 * Service de base généré par Gapp pour l'entité CatalogueDirective.
 *
 * @gapp-version V3
 */
class BaseCatalogueDirectiveService extends YamlBase3Service
{
    protected string $storageFile = 'gapp/catalogue-directives';
    public string $modelName = 'catalogueDirective';
    public ?string $moduleName = 'PkgGapp';
    protected array $yamlFields = ['slug', 'scope', 'category', 'title_fr', 'type', 'is_implemented', 'description', 'default_value', 'example_value', 'reference'];

    /**
     * Colonnes recherchables et éditables par défaut pour CatalogueDirective.
     *
     * @var array<int, string>
     */
    protected array $fieldsSearchable = [
        'slug',
        'scope',
        'category',
        'title_fr',
        'type',
        'is_implemented',
        'description',
        'default_value',
        'example_value',
        'reference',
    ];

    protected array $booleanFields = ['is_implemented'];
    protected string $labelAttribute = 'slug';

    protected array $inlineEditableFields = [
        'slug',
        'scope',
        'category',
        'title_fr',
        'type',
        'is_implemented',
    ];

    protected array $inlineFieldTypes = [
        'slug' => 'string',
        'scope' => 'string',
        'category' => 'string',
        'title_fr' => 'string',
        'type' => 'string',
        'is_implemented' => 'boolean',
    ];

    /**
     * Constructeur de BaseCatalogueDirectiveService (mode stateless sans ViewStateService).
     */
    public function __construct()
    {
        parent::__construct();
        $this->title = __('PkgGapp::catalogueDirective.plural');
    }

    /**
     * Initialise les définitions de filtres relationnels via FilterTrait (stateless V3).
     */
    public function initFieldsFilterable(): void
    {
        $this->fieldsFilterable = [];

        $this->fieldsFilterable[] = [
            'label' => ucfirst(__('PkgGapp::catalogueDirective.scope')),
            'field' => 'scope',
            'type' => 'String',
            'options' => [],
        ];

        $this->fieldsFilterable[] = [
            'label' => ucfirst(__('PkgGapp::catalogueDirective.category')),
            'field' => 'category',
            'type' => 'String',
            'options' => [],
        ];

        $this->fieldsFilterable[] = [
            'label' => ucfirst(__('PkgGapp::catalogueDirective.type')),
            'field' => 'type',
            'type' => 'String',
            'options' => [],
        ];

        $this->fieldsFilterable[] = [
            'label' => ucfirst(__('PkgGapp::catalogueDirective.is_implemented')),
            'field' => 'is_implemented',
            'type' => 'Boolean',
            'placeholder' => __('Tous statuts'),
            'options' => [
                ['id' => '1', 'label' => __('Oui')],
                ['id' => '0', 'label' => __('Non')],
            ],
        ];
    }
}
