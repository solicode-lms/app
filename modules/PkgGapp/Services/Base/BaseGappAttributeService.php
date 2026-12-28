<?php
// Gapp v3



namespace Modules\PkgGapp\Services\Base;

use Modules\Core\Services\YamlBase3Service;
use Modules\PkgGapp\Services\GappEntityService;

/**
 * Service de base généré par Gapp pour l'entité GappAttribute.
 *
 * @gapp-version V3
 */
class BaseGappAttributeService extends YamlBase3Service
{
    protected string $storageFile = 'gapp/schemas';
    public string $modelName = 'gappAttribute';
    public ?string $moduleName = 'PkgGapp';
    protected array $yamlFields = ['gapp_entity_id', 'ordre', 'name', 'data_type', 'table_visible', 'in_form', 'sortable', 'filterable', 'required', 'db_nullable', 'calculable', 'calculable_sql', 'description', 'directives_count', 'reference'];

    /**
     * Colonnes recherchables et éditables par défaut pour GappAttribute.
     *
     * @var array<int, string>
     */
    protected array $fieldsSearchable = [
        'gapp_entity_id',
        'ordre',
        'name',
        'data_type',
        'table_visible',
        'in_form',
        'sortable',
        'filterable',
        'required',
        'db_nullable',
        'calculable',
        'calculable_sql',
        'description',
        'directives_count',
        'reference',
    ];

    protected array $index_with_relations = ['gappEntity'];
    protected array $booleanFields = ['table_visible', 'in_form', 'sortable', 'filterable', 'required', 'db_nullable', 'calculable'];
    protected array $manyToOneMeta = ['gappEntity' => 'name'];
    protected string $labelAttribute = 'name';

    protected array $inlineEditableFields = [
        'gapp_entity_id',
        'ordre',
        'name',
        'data_type',
        'table_visible',
        'in_form',
        'sortable',
        'filterable',
        'required',
    ];

    protected array $inlineFieldTypes = [
        'gapp_entity_id' => 'select',
        'ordre' => 'number',
        'name' => 'string',
        'data_type' => 'string',
        'table_visible' => 'boolean',
        'in_form' => 'boolean',
        'sortable' => 'boolean',
        'filterable' => 'boolean',
        'required' => 'boolean',
    ];

    /**
     * Constructeur de BaseGappAttributeService (mode stateless sans ViewStateService).
     */
    public function __construct()
    {
        parent::__construct();
        $this->title = __('PkgGapp::gappAttribute.plural');
    }

    /**
     * Initialise les définitions de filtres relationnels via FilterTrait (stateless V3).
     */
    public function initFieldsFilterable(): void
    {
        $this->fieldsFilterable = [];

        $gappEntityService = new GappEntityService();
        $gappEntityIds = $this->getAvailableFilterValues('gapp_entity_id');
        $gappEntities = $gappEntityService->getByIds($gappEntityIds);

        $this->fieldsFilterable[] = $this->generateManyToOneFilter(
            __('PkgGapp::gappEntity.plural'),
            'gapp_entity_id',
            null,
            'name',
            $gappEntities
        );

        $this->fieldsFilterable[] = [
            'label' => ucfirst(__('PkgGapp::gappAttribute.data_type')),
            'field' => 'data_type',
            'type' => 'String',
            'options' => [],
        ];

        $this->fieldsFilterable[] = [
            'label' => ucfirst(__('PkgGapp::gappAttribute.table_visible')),
            'field' => 'table_visible',
            'type' => 'Boolean',
            'placeholder' => __('Tous statuts'),
            'options' => [
                ['id' => '1', 'label' => __('Oui')],
                ['id' => '0', 'label' => __('Non')],
            ],
        ];

        $this->fieldsFilterable[] = [
            'label' => ucfirst(__('PkgGapp::gappAttribute.calculable')),
            'field' => 'calculable',
            'type' => 'Boolean',
            'placeholder' => __('Tous statuts'),
            'options' => [
                ['id' => '1', 'label' => __('Oui')],
                ['id' => '0', 'label' => __('Non')],
            ],
        ];
    }
}
