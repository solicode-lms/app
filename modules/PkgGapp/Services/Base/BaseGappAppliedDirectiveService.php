<?php
// Gapp v3



namespace Modules\PkgGapp\Services\Base;

use Modules\Core\Services\YamlBase3Service;
use Modules\PkgGapp\Services\CatalogueDirectiveService;
use Modules\PkgGapp\Services\GappEntityService;

/**
 * Service de base généré par Gapp pour l'entité GappAppliedDirective.
 *
 * @gapp-version V3
 */
class BaseGappAppliedDirectiveService extends YamlBase3Service
{
    protected string $storageFile = 'gapp/entities';
    public string $modelName = 'gappAppliedDirective';
    public ?string $moduleName = 'PkgGapp';
    protected array $yamlFields = ['scope', 'gapp_entity_id', 'target_key', 'catalogue_directive_id', 'value', 'is_implemented', 'reference'];

    /**
     * Colonnes recherchables et éditables par défaut pour GappAppliedDirective.
     *
     * @var array<int, string>
     */
    protected array $fieldsSearchable = [
        'scope',
        'gapp_entity_id',
        'target_key',
        'catalogue_directive_id',
        'value',
        'is_implemented',
        'reference',
    ];

    protected array $index_with_relations = ['gappEntity', 'catalogueDirective'];
    protected array $booleanFields = ['is_implemented'];
    protected array $manyToOneMeta = ['gappEntity' => 'name', 'catalogueDirective' => 'slug'];
    protected string $labelAttribute = 'reference';

    protected array $inlineEditableFields = [
        'scope',
        'gapp_entity_id',
        'target_key',
        'catalogue_directive_id',
        'value',
    ];

    protected array $inlineFieldTypes = [
        'scope' => 'string',
        'gapp_entity_id' => 'select',
        'target_key' => 'string',
        'catalogue_directive_id' => 'select',
        'value' => 'text',
    ];

    /**
     * Constructeur de BaseGappAppliedDirectiveService (mode stateless sans ViewStateService).
     */
    public function __construct()
    {
        parent::__construct();
        $this->title = __('PkgGapp::gappAppliedDirective.plural');
    }

    /**
     * Initialise les définitions de filtres relationnels via FilterTrait (stateless V3).
     */
    public function initFieldsFilterable(): void
    {
        $this->fieldsFilterable = [];

        $this->fieldsFilterable[] = [
            'label' => ucfirst(__('PkgGapp::gappAppliedDirective.scope')),
            'field' => 'scope',
            'type' => 'String',
            'options' => [],
        ];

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

        $catalogueDirectiveService = new CatalogueDirectiveService();
        $catalogueDirectiveIds = $this->getAvailableFilterValues('catalogue_directive_id');
        $catalogueDirectives = $catalogueDirectiveService->getByIds($catalogueDirectiveIds);

        $this->fieldsFilterable[] = $this->generateManyToOneFilter(
            __('PkgGapp::catalogueDirective.plural'),
            'catalogue_directive_id',
            null,
            'slug',
            $catalogueDirectives
        );

        $this->fieldsFilterable[] = [
            'label' => ucfirst(__('PkgGapp::gappAppliedDirective.is_implemented')),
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
