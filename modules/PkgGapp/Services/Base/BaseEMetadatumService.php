<?php
// Gapp v3



namespace Modules\PkgGapp\Services\Base;

use Modules\Core\Services\Base3Service;
use Modules\PkgGapp\Models\EDataField;
use Modules\PkgGapp\Models\EMetadataDefinition;
use Modules\PkgGapp\Models\EMetadatum;
use Modules\PkgGapp\Models\EModel;
use Modules\PkgGapp\Services\EDataFieldService;
use Modules\PkgGapp\Services\EMetadataDefinitionService;
use Modules\PkgGapp\Services\EModelService;

/**
 * Service de base généré par Gapp pour l'entité EMetadatum.
 *
 * @gapp-version V3
 */
class BaseEMetadatumService extends Base3Service
{
    /**
     * Colonnes recherchables et éditables par défaut pour EMetadatum.
     *
     * @var array<int, string>
     */
    protected array $fieldsSearchable = [
        'reference',
        'value_boolean',
        'value_string',
        'value_integer',
        'value_float',
        'value_date',
        'value_datetime',
        'value_enum',
        'value_json',
        'value_text',
        'e_model_id',
        'e_data_field_id',
        'e_metadata_definition_id',
    ];

    protected array $index_with_relations = ['eModel', 'eDataField', 'eMetadataDefinition'];
    protected array $booleanFields = ['value_boolean'];
    protected array $dateTimeFields = ['value_date', 'value_datetime'];
    protected array $manyToOneMeta = ['eModel' => 'name', 'eDataField' => 'name', 'eMetadataDefinition' => 'name'];
    protected string $labelAttribute = 'id';

    protected array $inlineEditableFields = [
        'e_model_id',
        'e_data_field_id',
        'e_metadata_definition_id',
    ];

    protected array $inlineFieldTypes = [
        'e_model_id' => 'select',
        'e_data_field_id' => 'select',
        'e_metadata_definition_id' => 'select',
    ];

    /**
     * Constructeur de BaseEMetadatumService (mode stateless sans ViewStateService).
     */
    public function __construct()
    {
        parent::__construct(new EMetadatum());
        $this->title = __('PkgGapp::eMetadatum.plural');
    }

    /**
     * Initialise les définitions de filtres relationnels via FilterTrait (stateless V3).
     */
    public function initFieldsFilterable(): void
    {
        $this->fieldsFilterable = [];

        $eModelService = new EModelService();
        $eModelIds = $this->getAvailableFilterValues('e_model_id');
        $eModels = $eModelService->getByIds($eModelIds);

        $this->fieldsFilterable[] = $this->generateManyToOneFilter(
            __('PkgGapp::eModel.plural'),
            'e_model_id',
            EModel::class,
            'name',
            $eModels
        );

        $eDataFieldService = new EDataFieldService();
        $eDataFieldIds = $this->getAvailableFilterValues('e_data_field_id');
        $eDataFields = $eDataFieldService->getByIds($eDataFieldIds);

        $this->fieldsFilterable[] = $this->generateManyToOneFilter(
            __('PkgGapp::eDataField.plural'),
            'e_data_field_id',
            EDataField::class,
            'name',
            $eDataFields
        );

        $eMetadataDefinitionService = new EMetadataDefinitionService();
        $eMetadataDefinitionIds = $this->getAvailableFilterValues('e_metadata_definition_id');
        $eMetadataDefinitions = $eMetadataDefinitionService->getByIds($eMetadataDefinitionIds);

        $this->fieldsFilterable[] = $this->generateManyToOneFilter(
            __('PkgGapp::eMetadataDefinition.plural'),
            'e_metadata_definition_id',
            EMetadataDefinition::class,
            'name',
            $eMetadataDefinitions
        );
    }
}
