<?php
// Gapp v3



namespace Modules\PkgGapp\Services\Base;

use Modules\Core\Services\YamlBase3Service;
use Modules\PkgGapp\Services\GappEntityService;

/**
 * Service de base généré par Gapp pour l'entité GappRelation.
 *
 * @gapp-version V3
 */
class BaseGappRelationService extends YamlBase3Service
{
    protected string $storageFile = 'gapp/schemas';
    public string $modelName = 'gappRelation';
    public ?string $moduleName = 'PkgGapp';
    protected array $yamlFields = ['gapp_entity_id', 'key', 'type', 'target', 'column_name', 'through', 'display', 'directives_count', 'reference'];

    /**
     * Colonnes recherchables et éditables par défaut pour GappRelation.
     *
     * @var array<int, string>
     */
    protected array $fieldsSearchable = [
        'gapp_entity_id',
        'key',
        'type',
        'target',
        'column_name',
        'through',
        'display',
        'directives_count',
        'reference',
    ];

    protected array $index_with_relations = ['gappEntity'];
    protected array $manyToOneMeta = ['gappEntity' => 'name'];
    protected string $labelAttribute = 'key';
    protected array $immutableOnEditFields = ['key', 'type', 'target', 'column_name', 'through'];

    protected array $inlineEditableFields = [
        'gapp_entity_id',
        'display',
    ];

    protected array $inlineFieldTypes = [
        'gapp_entity_id' => 'select',
        'display' => 'string',
    ];

    /**
     * Constructeur de BaseGappRelationService (mode stateless sans ViewStateService).
     */
    public function __construct()
    {
        parent::__construct();
        $this->title = __('PkgGapp::gappRelation.plural');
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
            'label' => ucfirst(__('PkgGapp::gappRelation.type')),
            'field' => 'type',
            'type' => 'String',
            'options' => [],
        ];

        $this->fieldsFilterable[] = [
            'label' => ucfirst(__('PkgGapp::gappRelation.display')),
            'field' => 'display',
            'type' => 'String',
            'options' => [],
        ];
    }
}
